<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Certificate;
use App\Models\VerificationRequest;
use App\Models\VerificationStageLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class VerificationController extends Controller
{
    public function index(Request $request): View
    {
        $query = VerificationRequest::with(['asset', 'requester', 'assignedTo']);

        // Filter by asset category
        if ($request->filled('asset_type')) {
            $query->whereHas('asset', fn($q) => $q->where('asset_type', $request->asset_type));
        }

        // Filter by verification stage
        if ($request->filled('stage')) {
            $query->where('current_stage', $request->stage);
        }

        // Filter by status
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        // Filter by assigned to (me or unassigned)
        if ($request->filled('assigned')) {
            if ($request->assigned === 'me') {
                $query->where('assigned_to', auth()->id());
            } elseif ($request->assigned === 'unassigned') {
                $query->whereNull('assigned_to');
            }
        }

        // Search by reference or asset title
        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('reference', 'like', "%{$request->search}%")
                  ->orWhereHas('asset', fn($aq) => $aq->where('title', 'like', "%{$request->search}%")
                      ->orWhere('asset_number', 'like', "%{$request->search}%"));
            });
        }

        // Date range filter
        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }
        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        $verifications = $query->latest()->paginate(15)->withQueryString();

        // Counts for filter badges
        $counts = [
            'all' => VerificationRequest::count(),
            'pending' => VerificationRequest::where('status', 'pending')->count(),
            'in_review' => VerificationRequest::where('status', 'in_review')->count(),
            'approved' => VerificationRequest::where('status', 'approved')->count(),
            'rejected' => VerificationRequest::where('status', 'rejected')->count(),
        ];

        $stages = VerificationRequest::$stages;
        $statuses = VerificationRequest::$statuses;

        return view('admin.verifications.index', compact('verifications', 'counts', 'stages', 'statuses'));
    }

    public function show(VerificationRequest $verification): View
    {
        $verification->load([
            'asset.vehicle', 'asset.electronics', 'asset.landProperty',
            'asset.building', 'asset.documents', 'asset.owner',
            'requester', 'assignedTo', 'stageLogs.user',
            'inspectionSchedules.inspector',
        ]);

        $admins = \App\Models\User::where('role', '!=', 'user')->get();

        return view('admin.verifications.show', compact('verification', 'admins'));
    }

    public function updateStatus(Request $request, VerificationRequest $verification): RedirectResponse
    {
        $request->validate([
            'status' => ['required', 'in:pending,in_review,inspection_scheduled,government_review,approved,rejected'],
            'stage' => ['nullable', 'string'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'rejection_reason' => ['required_if:status,rejected', 'nullable', 'string'],
            'assigned_to' => ['nullable', 'exists:users,id'],
        ]);

        $oldStatus = $verification->status;

        $updateData = [
            'status' => $request->status,
            'notes' => $request->notes,
        ];

        if ($request->filled('stage')) {
            $updateData['current_stage'] = $request->stage;
            $updateData['stage_order'] = VerificationRequest::$stages[$request->stage]['order'] ?? $verification->stage_order;
        }

        if ($request->filled('assigned_to')) {
            $updateData['assigned_to'] = $request->assigned_to;
        }

        if ($request->status === 'rejected') {
            $updateData['rejection_reason'] = $request->rejection_reason;
            $verification->asset->update(['status' => 'rejected', 'rejection_reason' => $request->rejection_reason]);
        }

        if ($request->status === 'approved') {
            $updateData['approved_at'] = now();
            $updateData['approved_by'] = auth()->id();
            $updateData['reviewed_at'] = now();
            $verification->asset->update(['status' => 'approved', 'approved_at' => now(), 'approved_by' => auth()->id()]);

            // Generate certificate
            $this->generateCertificate($verification);
        }

        $verification->update($updateData);

        // Log the stage change
        VerificationStageLog::create([
            'verification_request_id' => $verification->id,
            'user_id' => auth()->id(),
            'stage' => $verification->current_stage,
            'action' => "Status changed from {$oldStatus} to {$request->status}",
            'notes' => $request->notes,
        ]);

        AuditLog::record('verification_status_updated', "Verification {$verification->reference} status: {$oldStatus} → {$request->status}", $verification);

        return back()->with('success', 'Verification status updated successfully.');
    }

    public function assign(Request $request, VerificationRequest $verification): RedirectResponse
    {
        $request->validate(['assigned_to' => ['required', 'exists:users,id']]);
        $verification->update(['assigned_to' => $request->assigned_to, 'status' => 'in_review']);

        AuditLog::record('verification_assigned', "Verification {$verification->reference} assigned", $verification);

        return back()->with('success', 'Verification assigned successfully.');
    }

    private function generateCertificate(VerificationRequest $verification): void
    {
        $certNumber = 'VO-' . strtoupper(\Illuminate\Support\Str::random(12));
        $hash = hash('sha256', $certNumber . $verification->asset_id . now()->timestamp);

        Certificate::create([
            'asset_id' => $verification->asset_id,
            'user_id' => $verification->requested_by,
            'certificate_number' => $certNumber,
            'hash' => $hash,
            'issued_by' => auth()->id(),
            'issued_at' => now(),
            'expires_at' => now()->addYears(2),
        ]);
    }
}
