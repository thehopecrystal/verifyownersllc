<?php

namespace App\Http\Controllers;

use App\Models\InspectionSchedule;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InspectionController extends Controller
{
    public function index(): View
    {
        $inspections = InspectionSchedule::with(['verificationRequest.asset', 'verificationRequest.requester'])
            ->where('inspector_id', auth()->id())
            ->orderByDesc('scheduled_at')
            ->get();

        return view('inspections.index', compact('inspections'));
    }

    public function complete(Request $request, InspectionSchedule $schedule): RedirectResponse
    {
        // Ensure the authenticated user is the assigned inspector
        abort_if($schedule->inspector_id !== auth()->id(), 403);
        abort_if($schedule->status === 'completed', 403, 'This inspection is already completed.');

        $request->validate([
            'report' => ['required', 'string', 'min:50'],
        ], [
            'report.min' => 'The inspection report must be at least 50 characters.',
        ]);

        $schedule->update([
            'report'       => $request->report,
            'status'       => 'completed',
            'completed_at' => now(),
        ]);

        // Advance the verification stage if it is still at field_inspection
        $verification = $schedule->verificationRequest;
        if ($verification && $verification->current_stage === 'field_inspection') {
            $verification->update([
                'current_stage' => 'government_verification',
                'stage_order'   => 4,
                'status'        => 'government_review',
            ]);
        }

        return back()->with('success', 'Inspection report submitted successfully.');
    }
}
