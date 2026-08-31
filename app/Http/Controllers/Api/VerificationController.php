<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\VerificationRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class VerificationController extends Controller
{
    /**
     * List the authenticated user's verification requests.
     */
    public function index(Request $request): JsonResponse
    {
        $verifications = VerificationRequest::where('requested_by', $request->user()->id)
            ->with('asset')
            ->latest()
            ->paginate(min((int) $request->input('per_page', 15), 100));

        return response()->json([
            'data' => collect($verifications->items())->map(fn (VerificationRequest $v) => $this->format($v)),
            'pagination' => [
                'current_page' => $verifications->currentPage(),
                'last_page'    => $verifications->lastPage(),
                'per_page'     => $verifications->perPage(),
                'total'        => $verifications->total(),
            ],
        ]);
    }

    /**
     * Show a single verification request with its stage history.
     */
    public function show(Request $request, VerificationRequest $verification): JsonResponse
    {
        abort_unless(
            $verification->requested_by === $request->user()->id || $request->user()->isAdmin(),
            403
        );

        $verification->load([
            'asset.vehicle', 'asset.electronics', 'asset.landProperty',
            'requester', 'assignedTo', 'stageLogs.user',
            'inspectionSchedules.inspector',
        ]);

        return response()->json([
            'data' => array_merge($this->format($verification), [
                'notes'            => $verification->notes,
                'rejection_reason' => $verification->rejection_reason,
                'fraud_score'      => $verification->fraud_score,
                'stage_logs'       => $verification->stageLogs->map(fn ($log) => [
                    'stage'      => $log->stage,
                    'status'     => $log->status,
                    'user'       => $log->user?->name,
                    'comment'    => $log->comment,
                    'created_at' => $log->created_at->toISOString(),
                ]),
                'inspections'      => $verification->inspectionSchedules->map(fn ($schedule) => [
                    'id'           => $schedule->id,
                    'status'       => $schedule->status,
                    'scheduled_at' => $schedule->scheduled_at?->toISOString(),
                    'inspector'    => $schedule->inspector?->name,
                ]),
            ]),
        ]);
    }

    private function format(VerificationRequest $v): array
    {
        return [
            'id'             => $v->id,
            'reference'      => $v->reference,
            'status'         => $v->status,
            'current_stage'  => $v->current_stage,
            'stage_order'    => $v->stage_order,
            'asset'          => $v->asset ? [
                'asset_number' => $v->asset->asset_number,
                'title'        => $v->asset->title,
                'status'       => $v->asset->status,
            ] : null,
            'submitted_at'   => $v->submitted_at?->toISOString(),
            'reviewed_at'    => $v->reviewed_at?->toISOString(),
            'approved_at'    => $v->approved_at?->toISOString(),
            'created_at'     => $v->created_at->toISOString(),
        ];
    }
}
