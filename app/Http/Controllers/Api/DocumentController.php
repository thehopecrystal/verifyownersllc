<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Asset;
use App\Models\AuditLog;
use App\Models\Document;
use App\Models\FraudAlert;
use App\Models\OwnershipTransferRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DocumentController extends Controller
{
    /**
     * Upload a document for an asset or transfer request.
     */
    public function upload(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'file'              => ['required', 'file', 'max:5120', 'mimes:pdf,jpg,jpeg,png,doc,docx'],
            'document_type'     => ['required', 'in:title_deed,survey_plan,certificate_of_occupancy,vehicle_license,proof_of_purchase,insurance_certificate,id_card,passport,utility_bill,court_order,affidavit,receipt,invoice,other'],
            'name'              => ['required', 'string', 'max:255'],
            'documentable_type' => ['required', 'in:asset,transfer'],
            'documentable_id'   => ['required', 'integer'],
        ]);

        if ($validated['documentable_type'] === 'asset') {
            $model = Asset::findOrFail($validated['documentable_id']);
            abort_unless($model->user_id === $request->user()->id, 403, 'You do not own this asset.');
            $modelClass = Asset::class;
        } else {
            $model = OwnershipTransferRequest::findOrFail($validated['documentable_id']);
            abort_unless($model->current_owner_id === $request->user()->id, 403, 'You do not own this transfer request.');
            $modelClass = OwnershipTransferRequest::class;
        }

        $file = $request->file('file');

        // Verify actual file content — prevents extension-spoofed uploads
        $allowedMimes = [
            'application/pdf', 'image/jpeg', 'image/png',
            'application/msword',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        ];
        $finfo      = finfo_open(FILEINFO_MIME_TYPE);
        $actualMime = finfo_file($finfo, $file->getRealPath());
        finfo_close($finfo);

        if (!in_array($actualMime, $allowedMimes, true)) {
            return response()->json([
                'message' => "The file content does not match an allowed type. Detected: {$actualMime}",
            ], 422);
        }

        $fileHash = hash('sha256', file_get_contents($file->getRealPath()));
        $path     = $file->store("documents/{$validated['documentable_type']}/{$validated['documentable_id']}", 'local');

        $document = Document::create([
            'documentable_type' => $modelClass,
            'documentable_id'   => $validated['documentable_id'],
            'user_id'           => $request->user()->id,
            'name'              => $validated['name'],
            'original_name'     => basename($file->getClientOriginalName()),
            'document_type'     => $validated['document_type'],
            'file_path'         => $path,
            'mime_type'         => $actualMime,
            'file_size'         => $file->getSize(),
            'hash'              => $fileHash,
        ]);

        AuditLog::record('document_uploaded_api', "Document uploaded via API for {$validated['documentable_type']}");

        // Duplicate-hash detection → fraud alert (mirrors the web flow)
        $duplicateWarning = null;
        if ($validated['documentable_type'] === 'asset') {
            $duplicate = Document::where('documentable_type', Asset::class)
                ->where('documentable_id', '!=', $validated['documentable_id'])
                ->where('hash', $fileHash)
                ->first();

            if ($duplicate) {
                FraudAlert::create([
                    'user_id'     => $request->user()->id,
                    'asset_id'    => $validated['documentable_id'],
                    'alert_type'  => 'duplicate_document',
                    'severity'    => 'high',
                    'description' => "Uploaded document \"{$validated['name']}\" has an identical file hash to a document on asset #{$duplicate->documentable_id}.",
                    'evidence'    => [
                        'document_id'           => $document->id,
                        'document_name'         => $validated['name'],
                        'hash'                  => $fileHash,
                        'duplicate_document_id' => $duplicate->id,
                        'duplicate_asset_id'    => $duplicate->documentable_id,
                        'source'                => 'api',
                    ],
                ]);

                $duplicateWarning = 'This document appears to be a duplicate of one already attached to another asset. A fraud alert has been raised for review.';
            }
        }

        return response()->json([
            'message'           => $duplicateWarning
                ? "Document uploaded successfully. Warning: {$duplicateWarning}"
                : 'Document uploaded successfully.',
            'duplicate_warning' => (bool) $duplicateWarning,
            'data'              => [
                'id'            => $document->id,
                'name'          => $document->name,
                'document_type' => $document->document_type,
                'file_size'     => $document->file_size,
                'mime_type'     => $document->mime_type,
            ],
        ], 201);
    }

    /**
     * Download a document (uploader, resource owner or admin).
     */
    public function download(Request $request, Document $document): StreamedResponse
    {
        $user = $request->user();

        if (!$user->isAdmin() && $document->user_id !== $user->id) {
            $documentable = $document->documentable;
            $ownsResource = match (true) {
                $documentable instanceof Asset
                    => $documentable->user_id === $user->id,
                $documentable instanceof OwnershipTransferRequest
                    => $documentable->current_owner_id === $user->id || $documentable->new_owner_id === $user->id,
                default => false,
            };
            abort_unless($ownsResource, 403);
        }

        abort_unless(Storage::disk($document->disk)->exists($document->file_path), 404);

        return Storage::disk($document->disk)->download($document->file_path, $document->original_name);
    }

    /**
     * Delete a document (uploader or admin).
     */
    public function destroy(Request $request, Document $document): JsonResponse
    {
        abort_unless(
            $document->user_id === $request->user()->id || $request->user()->isAdmin(),
            403
        );

        Storage::disk($document->disk)->delete($document->file_path);
        $document->delete();

        return response()->json(['message' => 'Document deleted.']);
    }
}
