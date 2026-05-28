<?php

namespace App\Http\Controllers;

use App\Models\VerificationRequest;
use Illuminate\View\View;

class VerificationController extends Controller
{
    public function index(): View
    {
        $verifications = VerificationRequest::where('requested_by', auth()->id())
            ->with('asset')
            ->latest()
            ->paginate(10);

        return view('verifications.index', compact('verifications'));
    }

    public function show(VerificationRequest $verification): View
    {
        abort_unless(
            $verification->requested_by === auth()->id() || auth()->user()->isAdmin(),
            403
        );

        $verification->load([
            'asset.vehicle', 'asset.electronics', 'asset.landProperty',
            'requester', 'assignedTo', 'stageLogs.user',
            'inspectionSchedules.inspector',
        ]);

        return view('verifications.show', compact('verification'));
    }
}
