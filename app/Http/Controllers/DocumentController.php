<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\AuditLog;
use App\Models\Document;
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
            'file' => ['required', 'file', 'max:10240', 'mimes:pdf,jpg,jpeg,png,doc,docx'],
            'document_type' => ['required', 'string'],
            'name' => ['required', 'string', 'max:255'],
            'documentable_type' => ['required', 'in:asset,transfer'],
            'documentable_id' => ['required', 'integer'],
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
        $path = $file->store("documents/{$request->documentable_type}/{$request->documentable_id}", 'local');

        Document::create([
            'documentable_type' => $modelClass,
            'documentable_id' => $request->documentable_id,
            'user_id' => auth()->id(),
            'name' => $request->name,
            'original_name' => $file->getClientOriginalName(),
            'document_type' => $request->document_type,
            'file_path' => $path,
            'mime_type' => $file->getMimeType(),
            'file_size' => $file->getSize(),
            'hash' => hash_file('sha256', $file->getRealPath()),
        ]);

        AuditLog::record('document_uploaded', "Document uploaded for {$request->documentable_type}");

        return back()->with('success', 'Document uploaded successfully.');
    }

    public function download(Document $document): Response|\Symfony\Component\HttpFoundation\StreamedResponse
    {
        abort_unless(
            $document->user_id === auth()->id() || auth()->user()->isAdmin(),
            403
        );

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
