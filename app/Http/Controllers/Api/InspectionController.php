<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\InspectionSchedule;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class InspectionController extends Controller
{
    /**
     * Inspections assigned to the authenticated inspector.
     */
    public function index(Request $request): JsonResponse
    {
        $inspections = InspectionSchedule::with(['verificationRequest.asset'])
            ->where('inspector_id', $request->user()->id)
            ->orderByDesc('scheduled_at')
            ->get()
            ->map(fn (InspectionSchedule $schedule) => [
                'id'           => $schedule->id,
                'status'       => $schedule->status,
                'scheduled_at' => $schedule->scheduled_at?->toISOString(),
                'location'     => $schedule->location ?? null,
                'report'       => $schedule->report,
                'completed_at' => $schedule->completed_at?->toISOString(),
                'verification' => $schedule->verificationRequest ? [
                    'reference'    => $schedule->verificationRequest->reference,
                    'asset'        => $schedule->verificationRequest->asset?->title,
                    'asset_number' => $schedule->verificationRequest->asset?->asset_number,
                ] : null,
            ]);

        return response()->json(['data' => $inspections]);
    }

    /**
     * Submit an inspection report and advance the verification stage.
     */
    public function complete(Request $request, InspectionSchedule $schedule): JsonResponse
    {
        abort_if($schedule->inspector_id !== $request->user()->id, 403);
        abort_if($schedule->status === 'completed', 403, 'This inspection is already completed.');

        $validated = $request->validate([
            'report' => ['required', 'string', 'min:50'],
        ], [
            'report.min' => 'The inspection report must be at least 50 characters.',
        ]);

        $schedule->update([
            'report'       => $validated['report'],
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

        return response()->json(['message' => 'Inspection report submitted successfully.']);
    }
}
