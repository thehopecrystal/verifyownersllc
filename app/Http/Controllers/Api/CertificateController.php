<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Certificate;
use Illuminate\Http\JsonResponse;

class CertificateController extends Controller
{
    /**
     * Public endpoint: verify a certificate by its certificate_number.
     * No authentication required.
     */
    public function verify(string $number): JsonResponse
    {
        $certificate = Certificate::where('certificate_number', $number)
            ->with(['asset.owner', 'issuedBy'])
            ->first();

        if (! $certificate) {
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
            'owner_name' => $certificate->asset->owner->name,
            'issued_at' => $certificate->issued_at->toISOString(),
            'expires_at' => $certificate->expires_at?->toISOString(),
            'is_revoked' => $certificate->is_revoked,
        ]);
    }
}
