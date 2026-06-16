<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\AuditLog;
use App\Models\Document;
use App\Models\FraudAlert;
use App\Models\OwnershipTransferRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;

class DocumentController extends Controller
{
    public function upload(Request $request): RedirectResponse
    {
        $request->validate([
            'file'              => ['required', 'file', 'max:10240', 'mimes:pdf,jpg,jpeg,png,doc,docx'],
            'document_type'     => ['required', 'in:title_deed,survey_plan,certificate_of_occupancy,vehicle_license,proof_of_purchase,insurance_certificate,id_card,passport,utility_bill,court_order,affidavit,receipt,invoice,other'],
            'name'              => ['required', 'string', 'max:255'],
            'documentable_type' => ['required', 'in:asset,transfer'],
            'documentable_id'   => ['required', 'integer'],
        ]);

        if ($request->documentable_type === 'asset') {
            $model = Asset::findOrFail($request->documentable_id);
            abort_unless($model->user_id === auth()->id(), 403);
            $modelClass = Asset::class;
        } else {
            $model = OwnershipTransferRequest::findOrFail($request->documentable_id);
            abort_unless($model->current_owner_id === auth()->id(), 403);
            $modelClass = OwnershipTransferRequest::class;
        }

        $file = $request->file('file');

        // Verify actual file content using finfo — prevents extension-spoofed uploads
        $allowedMimes = [
            'application/pdf', 'image/jpeg', 'image/png', 'image/gif',
            'application/msword',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        ];
        $finfo      = finfo_open(FILEINFO_MIME_TYPE);
        $actualMime = finfo_file($finfo, $file->getRealPath());
        finfo_close($finfo);

        if (!in_array($actualMime, $allowedMimes, true)) {
            return back()->withErrors(['file' => 'The file content does not match an allowed type. Detected: ' . $actualMime]);
        }

        $fileHash = hash('sha256', file_get_contents($file->getRealPath()));
        $path     = $file->store("documents/{$request->documentable_type}/{$request->documentable_id}", 'local');

        $document = Document::create([
            'documentable_type' => $modelClass,
            'documentable_id'   => $request->documentable_id,
            'user_id'           => auth()->id(),
            'name'              => $request->name,
            'original_name'     => basename($file->getClientOriginalName()),
            'document_type'     => $request->document_type,
            'file_path'         => $path,
            'mime_type'         => $actualMime,
            'file_size'         => $file->getSize(),
            'hash'              => $fileHash,
        ]);

        AuditLog::record('document_uploaded', "Document uploaded for {$request->documentable_type}");

        // ── Duplicate-hash detection ─────────────────────────────────────────
        $duplicateWarning = null;
        if ($request->documentable_type === 'asset') {
            $duplicate = Document::where('documentable_type', Asset::class)
                ->where('documentable_id', '!=', $request->documentable_id)
                ->where('hash', $fileHash)
                ->first();

            if ($duplicate) {
                FraudAlert::create([
                    'user_id'     => auth()->id(),
                    'asset_id'    => $request->documentable_id,
                    'alert_type'  => 'duplicate_document',
                    'severity'    => 'high',
                    'description' => "Uploaded document \"{$request->name}\" has an identical file hash to a document on asset #{$duplicate->documentable_id}.",
                    'evidence'    => [
                        'document_id'           => $document->id,
                        'document_name'         => $request->name,
                        'hash'                  => $fileHash,
                        'duplicate_document_id' => $duplicate->id,
                        'duplicate_asset_id'    => $duplicate->documentable_id,
                    ],
                ]);

                $duplicateWarning = 'Warning: this document appears to be a duplicate of one already attached to another asset. A fraud alert has been raised for review.';
            }
        }

        $successMessage = $duplicateWarning
            ? "Document uploaded successfully. {$duplicateWarning}"
            : 'Document uploaded successfully.';

        return back()->with('success', $successMessage);
    }

    public function download(Document $document): Response|\Symfony\Component\HttpFoundation\StreamedResponse
    {
        $user = auth()->user();

        if ($user->isAdmin()) {
            // admins can download any document
        } elseif ($document->user_id === $user->id) {
            // uploader can always download their own document
        } else {
            // for non-uploaders, verify they own the documentable resource
            $documentable = $document->documentable;
            $ownsResource = match (true) {
                $documentable instanceof \App\Models\Asset
                    => $documentable->user_id === $user->id,
                $documentable instanceof \App\Models\OwnershipTransferRequest
                    => $documentable->current_owner_id === $user->id || $documentable->new_owner_id === $user->id,
                default => false,
            };
            abort_unless($ownsResource, 403);
        }

        abort_unless(Storage::disk($document->disk)->exists($document->file_path), 404);

        return Storage::disk($document->disk)->download($document->file_path, $document->original_name);
    }

    public function destroy(Document $document): RedirectResponse
    {
        abort_unless($document->user_id === auth()->id() || auth()->user()->isAdmin(), 403);

        Storage::disk($document->disk)->delete($document->file_path);
        $document->delete();

        return back()->with('success', 'Document deleted.');
    }
}
