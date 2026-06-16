<?php

namespace App\Http\Controllers;

use App\Models\AgentClient;
use App\Models\Asset;
use App\Models\User;
use App\Models\WalletTransaction;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AgentController extends Controller
{
    /**
     * Agent dashboard with key stats.
     */
    public function dashboard(): View
    {
        $agent = auth()->user();
        abort_unless(
            $agent->role === 'agent' || $agent->isAdmin() || in_array('agent', $agent->sub_roles ?? []),
            403,
            'Agent portal access requires an agent account.'
        );

        $clientIds = AgentClient::where('agent_id', $agent->id)
            ->where('status', 'active')
            ->pluck('client_id');

        $clientCount   = $clientIds->count();
        $totalAssets   = Asset::whereIn('user_id', $clientIds)->count();

        // Pending commissions: sum of credit wallet transactions referencing this agent
        // (simplified: count debit WalletTransactions for clients where description contains agent ref)
        $pendingCommissions = WalletTransaction::where('user_id', $agent->id)
            ->where('type', 'credit')
            ->whereNull('transactionable_id')  // adjust to your commission model
            ->sum('amount');

        $stats = compact('clientCount', 'totalAssets', 'pendingCommissions');

        $clients = AgentClient::where('agent_id', $agent->id)
            ->with(['client.assets'])
            ->latest()
            ->paginate(20);

        return view('agent.dashboard', compact('stats', 'clients', 'agent'));
    }

    /**
     * List all clients of the agent.
     */
    public function clients(): View
    {
        $agent = auth()->user();
        abort_unless(
            $agent->role === 'agent' || $agent->isAdmin() || in_array('agent', $agent->sub_roles ?? []),
            403,
            'Agent portal access requires an agent account.'
        );

        $clients = AgentClient::where('agent_id', $agent->id)
            ->with(['client.assets'])
            ->latest()
            ->paginate(20);

        return view('agent.clients', compact('clients'));
    }

    /**
     * Find user by email and create an AgentClient relationship.
     */
    public function addClient(Request $request): RedirectResponse
    {
        $agent = auth()->user();
        abort_unless(
            $agent->role === 'agent' || $agent->isAdmin() || in_array('agent', $agent->sub_roles ?? []),
            403,
            'Agent portal access requires an agent account.'
        );

        $validated = $request->validate([
            'email'           => ['required', 'email'],
            'commission_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'notes'           => ['nullable', 'string', 'max:500'],
        ]);

        $client = User::where('email', $validated['email'])->first();

        if (!$client) {
            return back()->withErrors(['email' => 'No user found with that email address.']);
        }

        if ($client->id === $agent->id) {
            return back()->withErrors(['email' => 'You cannot add yourself as a client.']);
        }

        $existing = AgentClient::where('agent_id', $agent->id)
            ->where('client_id', $client->id)
            ->first();

        if ($existing) {
            return back()->with('error', "{$client->name} is already in your client list.");
        }

        AgentClient::create([
            'agent_id'        => $agent->id,
            'client_id'       => $client->id,
            'status'          => 'active',
            'commission_rate' => $validated['commission_rate'] ?? 0,
            'notes'           => $validated['notes'] ?? null,
        ]);

        return back()->with('success', "{$client->name} has been added as your client.");
    }

    /**
     * Remove a client relationship.
     */
    public function removeClient(AgentClient $relation): RedirectResponse
    {
        if ($relation->agent_id !== auth()->id()) {
            abort(403);
        }

        $name = $relation->client->name ?? 'Client';
        $relation->delete();

        return back()->with('success', "{$name} has been removed from your client list.");
    }
}
