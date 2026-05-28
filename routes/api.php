<?php

use Illuminate\Support\Facades\Route;

Route::get('/verify/{number}', function (string $number) {
    $certificate = \App\Models\Certificate::where('certificate_number', $number)
        ->with(['asset.owner', 'issuedBy'])
        ->first();

    if (!$certificate) {
        return response()->json(['valid' => false, 'message' => 'Certificate not found'], 404);
    }

    return response()->json([
        'valid' => $certificate->isValid(),
        'certificate_number' => $certificate->certificate_number,
        'asset' => [
            'title' => $certificate->asset->title,
            'type' => $certificate->asset->asset_type_label,
            'number' => $certificate->asset->asset_number,
        ],
        'owner' => $certificate->asset->owner->name,
        'issued_at' => $certificate->issued_at->toISOString(),
        'expires_at' => $certificate->expires_at?->toISOString(),
        'is_revoked' => $certificate->is_revoked,
        'scan_count' => $certificate->scan_count,
    ]);
})->name('api.verify');
