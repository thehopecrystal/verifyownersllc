<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\InspectionSchedule;
use App\Models\User;
use App\Models\VerificationRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InspectionController extends Controller
{
    public function index(Request $request): View
    {
        $inspections = InspectionSchedule::with(['verificationRequest.asset', 'inspector'])
            ->when($request->status, fn ($q) => $q->where('status', $request->status))
            ->orderByDesc('scheduled_at')
            ->paginate(15)
            ->withQueryString();

        return view('admin.inspections.index', compact('inspections'));
    }

    public function schedule(Request $request, VerificationRequest $verification): RedirectResponse
    {
        $request->validate([
            'inspector_id' => ['required', 'exists:users,id'],
            'scheduled_at' => ['required', 'date', 'after:now'],
            'location'     => ['required', 'string', 'max:255'],
            'notes'        => ['nullable', 'string', 'max:1000'],
        ]);

        InspectionSchedule::create([
            'verification_request_id' => $verification->id,
            'inspector_id'            => $request->inspector_id,
            'scheduled_at'            => $request->scheduled_at,
            'location'                => $request->location,
            'notes'                   => $request->notes,
            'status'                  => 'scheduled',
        ]);

        // Update the verification status
        $verification->update([
            'status'        => 'inspection_scheduled',
            'current_stage' => 'field_inspection',
            'stage_order'   => 3,
        ]);

        return back()->with('success', 'Inspection scheduled successfully.');
    }

    public function show(InspectionSchedule $schedule): View
    {
        $schedule->load(['verificationRequest.asset', 'verificationRequest.requester', 'inspector']);

        return view('admin.inspections.show', compact('schedule'));
    }
}
