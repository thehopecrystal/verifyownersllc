<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\KycDocument;
use App\Models\AuditLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class KycController extends Controller
{
    /**
     * List the authenticated user's KYC documents.
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $documents = KycDocument::where('user_id', $user->id)
            ->latest()
            ->get()
            ->map(fn (KycDocument $doc) => [
                'id'            => $doc->id,
                'document_type' => $doc->document_type,
                'status'        => $doc->status,
                'original_name' => $doc->original_name,
                'file_size'     => $doc->file_size,
                'rejection_reason' => $doc->rejection_reason,
                'created_at'    => $doc->created_at->toISOString(),
            ]);

        return response()->json([
            'kyc_status' => $user->kyc_status,
            'kyc_verified_at' => $user->kyc_verified_at?->toISOString(),
            'documents'  => $documents,
        ]);
    }

    /**
     * Upload a KYC document.
     */
    public function upload(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'document_type' => ['required', 'in:nin,bvn,passport,drivers_license,voters_card,utility_bill'],
            'file'          => ['required', 'file', 'max:5120', 'mimes:pdf,jpg,jpeg,png'],
        ]);

        $user     = $request->user();
        $uploaded = $request->file('file');

        // MIME type validation (defense in depth)
        $allowedMimes = ['application/pdf', 'image/jpeg', 'image/png'];
        $finfo        = finfo_open(FILEINFO_MIME_TYPE);
        $actualMime   = finfo_file($finfo, $uploaded->getRealPath());
        finfo_close($finfo);

        if (!in_array($actualMime, $allowedMimes, true)) {
            return response()->json([
                'message' => 'File content does not match an allowed type.',
            ], 422);
        }

        $path = $uploaded->store("kyc/{$user->id}", 'local');

        KycDocument::create([
            'user_id'       => $user->id,
            'document_type' => $validated['document_type'],
            'file_path'     => $path,
            'original_name' => basename($uploaded->getClientOriginalName()),
            'file_size'     => $uploaded->getSize(),
            'status'        => 'pending',
        ]);

        $user->update(['kyc_status' => 'pending']);

        AuditLog::record('kyc_upload_api', "KYC document uploaded via API: {$validated['document_type']}");

        return response()->json([
            'message' => 'Document uploaded successfully. Our team will review it within 1–3 business days.',
        ], 201);
    }
}