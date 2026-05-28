<?php

namespace App\Http\Controllers;

use App\Models\Certificate;
use Illuminate\View\View;

class CertificateController extends Controller
{
    public function verify(string $number): View
    {
        $certificate = Certificate::where('certificate_number', $number)
            ->with(['asset.owner', 'asset.vehicle', 'asset.electronics', 'asset.landProperty', 'issuedBy'])
            ->first();

        if ($certificate) {
            $certificate->increment('scan_count');
            $certificate->update(['last_scanned_at' => now()]);
        }

        return view('certificates.verify', compact('certificate', 'number'));
    }

    public function show(Certificate $certificate): View
    {
        abort_unless(
            $certificate->user_id === auth()->id() || auth()->user()->isAdmin(),
            403
        );

        $certificate->load(['asset.owner', 'issuedBy']);

        return view('certificates.show', compact('certificate'));
    }
}
