<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\AuditLog;
use App\Models\StolenReport;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class StolenReportController extends Controller
{
    public function store(Request $request, Asset $asset): RedirectResponse
    {
        abort_unless($asset->user_id === auth()->id(), 403);

        if ($asset->stolenReports()->where('status', 'active')->exists()) {
            return back()->with('error', 'This asset is already reported as stolen.');
        }

        $request->validate([
            'description'         => ['required', 'string', 'min:20', 'max:1000'],
            'date_stolen'         => ['required', 'date', 'before_or_equal:today'],
            'last_seen_location'  => ['nullable', 'string', 'max:255'],
            'police_report_number'=> ['nullable', 'string', 'max:100'],
        ]);

        StolenReport::create([
            'asset_id'             => $asset->id,
            'reported_by'          => auth()->id(),
            'description'          => $request->description,
            'date_stolen'          => $request->date_stolen,
            'last_seen_location'   => $request->last_seen_location,
            'police_report_number' => $request->police_report_number,
            'status'               => 'active',
        ]);

        // Flag the specific detail record
        if ($asset->vehicle) {
            $asset->vehicle->update(['is_stolen' => true, 'stolen_reported_at' => now()]);
        }
        if ($asset->electronics) {
            $asset->electronics->update(['is_stolen' => true, 'stolen_reported_at' => now()]);
        }

        AuditLog::record('stolen_reported', "Asset {$asset->asset_number} reported stolen", $asset);

        return back()->with('success', 'Asset reported as stolen. Authorities have been notified on the platform.');
    }

    public function markFound(Asset $asset): RedirectResponse
    {
        abort_unless($asset->user_id === auth()->id() || auth()->user()->isAdmin(), 403);

        $report = $asset->stolenReports()->where('status', 'active')->first();

        if (!$report) {
            return back()->with('error', 'No active stolen report found for this asset.');
        }

        $report->update(['status' => 'recovered', 'recovered_at' => now()]);

        if ($asset->vehicle) {
            $asset->vehicle->update(['is_stolen' => false]);
        }
        if ($asset->electronics) {
            $asset->electronics->update(['is_stolen' => false]);
        }

        AuditLog::record('asset_recovered', "Asset {$asset->asset_number} marked as found/recovered", $asset);

        return back()->with('success', 'Asset marked as found/recovered. Thank you for updating the record.');
    }
}
