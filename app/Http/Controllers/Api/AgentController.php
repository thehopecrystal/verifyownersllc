<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AgentClient;
use App\Models\Asset;
use App\Models\User;
use App\Models\WalletTransaction;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AgentController extends Controller
{
    /**
     * Agent dashboard with key stats and the client list.
     */
    public function dashboard(Request $request): JsonResponse
    {
        $this->authorizeAgent($request);

        $agent = $request->user();

        $clientIds = AgentClient::where('agent_id', $agent->id)
            ->where('status', 'active')
            ->pluck('client_id');

        $clients = AgentClient::where('agent_id', $agent->id)
            ->with('client')
            ->latest()
            ->paginate(min((int) $request->input('per_page', 20), 100));

        return response()->json([
            'stats' => [
                'client_count'       => $clientIds->count(),
                'total_client_assets' => Asset::whereIn('user_id', $clientIds)->count(),
                'pending_commissions' => (float) WalletTransaction::where('user_id', $agent->id)
                    ->where('type', 'credit')
                    ->whereNull('transactionable_id')
                    ->sum('amount'),
            ],
            'data' => collect($clients->items())->map(fn (AgentClient $relation) => $this->format($relation)),
            'pagination' => [
                'current_page' => $clients->currentPage(),
                'last_page'    => $clients->lastPage(),
                'per_page'     => $clients->perPage(),
                'total'        => $clients->total(),
            ],
        ]);
    }

    /**
     * List all clients of the agent.
     */
    public function clients(Request $request): JsonResponse
    {
        $this->authorizeAgent($request);

        $clients = AgentClient::where('agent_id', $request->user()->id)
            ->with('client')
            ->latest()
            ->paginate(min((int) $request->input('per_page', 20), 100));

        return response()->json([
            'data' => collect($clients->items())->map(fn (AgentClient $relation) => $this->format($relation)),
            'pagination' => [
                'current_page' => $clients->currentPage(),
                'last_page'    => $clients->lastPage(),
                'per_page'     => $clients->perPage(),
                'total'        => $clients->total(),
            ],
        ]);
    }

    /**
     * Add a user as a client (found by email).
     */
    public function addClient(Request $request): JsonResponse
    {
        $this->authorizeAgent($request);

        $agent     = $request->user();
        $validated = $request->validate([
            'email'           => ['required', 'email'],
            'commission_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'notes'           => ['nullable', 'string', 'max:500'],
        ]);

        $client = User::where('email', $validated['email'])->first();

        if (!$client) {
            return response()->json(['message' => 'No user found with that email address.'], 422);
        }

        if ($client->id === $agent->id) {
            return response()->json(['message' => 'You cannot add yourself as a client.'], 422);
        }

        $existing = AgentClient::where('agent_id', $agent->id)
            ->where('client_id', $client->id)
            ->exists();

        if ($existing) {
            return response()->json(['message' => "{$client->name} is already in your client list."], 409);
        }

        $relation = AgentClient::create([
            'agent_id'        => $agent->id,
            'client_id'       => $client->id,
            'status'          => 'active',
            'commission_rate' => $validated['commission_rate'] ?? 0,
            'notes'           => $validated['notes'] ?? null,
        ]);

        return response()->json([
            'message' => "{$client->name} has been added as your client.",
            'data'    => $this->format($relation),
        ], 201);
    }

    /**
     * Remove a client relationship.
     */
    public function removeClient(Request $request, AgentClient $relation): JsonResponse
    {
        abort_unless($relation->agent_id === $request->user()->id, 403);

        $name = $relation->client->name ?? 'Client';
        $relation->delete();

        return response()->json(['message' => "{$name} has been removed from your client list."]);
    }

    private function authorizeAgent(Request $request): void
    {
        $agent = $request->user();

        abort_unless(
            $agent->role === 'agent' || $agent->isAdmin() || in_array('agent', $agent->sub_roles ?? []),
            403,
            'Agent portal access requires an agent account.'
        );
    }

    private function format(AgentClient $relation): array
    {
        return [
            'id'              => $relation->id,
            'status'          => $relation->status,
            'commission_rate' => (float) $relation->commission_rate,
            'notes'           => $relation->notes,
            'client'          => $relation->client ? [
                'id'    => $relation->client->id,
                'name'  => $relation->client->name,
                'email' => $relation->client->email,
            ] : null,
            'created_at'      => $relation->created_at->toISOString(),
        ];
    }
}
