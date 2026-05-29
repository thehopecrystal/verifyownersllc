<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\FraudAlert;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FraudController extends Controller
{
    /**
     * Paginated list of fraud alerts with filters.
     */
    public function index(Request $request): View
    {
        $query = FraudAlert::with(['user', 'asset', 'resolver'])
            ->orderByRaw('is_resolved ASC')
            ->orderByDesc('created_at');

        if ($request->filled('severity')) {
            $query->where('severity', $request->severity);
        }

        if ($request->filled('status')) {
            $query->where('is_resolved', $request->status === 'resolved');
        }

        if ($request->filled('alert_type')) {
            $query->where('alert_type', $request->alert_type);
        }

        $alerts = $query->paginate(20)->withQueryString();

        $severities  = ['low', 'medium', 'high', 'critical'];
        $alertTypes  = ['duplicate_document', 'suspicious_activity', 'rapid_transfers'];

        return view('admin.fraud.index', compact('alerts', 'severities', 'alertTypes'));
    }

    /**
     * Detail view of a single fraud alert.
     */
    public function show(FraudAlert $alert): View
    {
        $alert->load(['user', 'asset.vehicle', 'asset.landProperty', 'asset.electronics', 'asset.building', 'resolver']);

        return view('admin.fraud.show', compact('alert'));
    }

    /**
     * Resolve a fraud alert with optional notes.
     */
    public function resolve(Request $request, FraudAlert $alert): RedirectResponse
    {
        $request->validate([
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $alert->update([
            'is_resolved' => true,
            'resolved_by' => auth()->id(),
            'resolved_at' => now(),
            'description' => $alert->description . ($request->filled('notes') ? "\n\nResolution notes: " . $request->notes : ''),
        ]);

        return redirect()->route('admin.fraud.index')
            ->with('success', 'Fraud alert has been marked as resolved.');
    }
}
