<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use Illuminate\Support\Facades\DB;
use App\Models\KycDocument;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class KycController extends Controller
{
    public function index(): View
    {
        $user      = auth()->user();
        $documents = $user->kycDocuments()->latest()->get();
        return view('kyc.upload', compact('user', 'documents'));
    }

    public function upload(Request $request): RedirectResponse
    {
        $request->validate([
            'document_type' => ['required', 'in:nin,bvn,passport,drivers_license,voters_card,utility_bill'],
            'file'          => ['required', 'file', 'max:5120', 'mimes:pdf,jpg,jpeg,png'],
        ]);

        $user = auth()->user();
        $uploaded = $request->file('file');
        $path = $uploaded->store("kyc/{$user->id}", 'local');

        KycDocument::create([
            'user_id'       => $user->id,
            'document_type' => $request->document_type,
            'file_path'     => $path,
            'original_name' => $uploaded->getClientOriginalName(),
            'file_size'     => $uploaded->getSize(),
            'status'        => 'pending',
        ]);

        if ($user->kyc_status === 'unverified' || $user->kyc_status === 'none' || $user->kyc_status === null) {
            \DB::table('users')->where('id', $user->id)->update(['kyc_status' => 'pending']);
        }

        AuditLog::record('kyc_upload', "KYC document uploaded: {$request->document_type}");

        return back()->with('success', 'Document uploaded successfully. It will be reviewed within 1-3 business days.');
    }

    public function download(KycDocument $doc): mixed
    {
        abort_unless($doc->user_id === auth()->id() || auth()->user()->isAdmin(), 403);

        return Storage::disk('local')->download($doc->file_path, $doc->original_name);
    }

    public function adminIndex(Request $request): View
    {
        $query = KycDocument::with(['user', 'reviewer'])->latest();

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('document_type')) {
            $query->where('document_type', $request->document_type);
        }

        if ($request->filled('search')) {
            $query->whereHas('user', function ($q) use ($request) {
                $q->where('name', 'like', "%{$request->search}%")
                  ->orWhere('email', 'like', "%{$request->search}%");
            });
        }

        $docs = $query->paginate(25)->withQueryString();

        $counts = [
            'all'      => KycDocument::count(),
            'pending'  => KycDocument::where('status', 'pending')->count(),
            'approved' => KycDocument::where('status', 'approved')->count(),
            'rejected' => KycDocument::where('status', 'rejected')->count(),
        ];

        return view('admin.kyc.index', compact('docs', 'counts'));
    }

    public function adminReview(KycDocument $doc): View
    {
        abort_unless(auth()->user()->isAdmin(), 403);
        $doc->load(['user', 'reviewer']);
        return view('admin.kyc.review', compact('doc'));
    }

    public function adminApprove(KycDocument $doc): RedirectResponse
    {
        abort_unless(auth()->user()->isAdmin(), 403);

        $doc->update([
            'status'      => 'approved',
            'reviewed_by' => auth()->id(),
            'reviewed_at' => now(),
        ]);

        $user = $doc->user;

        // Require at least one approved primary identity document before granting KYC verified status
        $primaryIdTypes  = ['nin', 'bvn', 'passport', 'drivers_license', 'voters_card'];
        $hasPrimaryId    = $user->kycDocuments()
            ->where('status', 'approved')
            ->whereIn('document_type', $primaryIdTypes)
            ->exists();

        $allApproved = $user->kycDocuments()->where('status', '!=', 'approved')->doesntExist()
            && $user->kycDocuments()->exists();

        if ($hasPrimaryId && $allApproved) {
            \DB::table('users')->where('id', $user->id)->update(['kyc_status' => 'verified', 'kyc_verified_at' => now()]);
        } elseif ($hasPrimaryId) {
            // Has a valid ID approved but other docs still pending — keep in pending state
            \DB::table('users')->where('id', $user->id)->update(['kyc_status' => 'pending']);
        }

        AuditLog::record('kyc_approved', "KYC doc #{$doc->id} approved for user {$user->email}");

        return back()->with('success', 'Document approved.');
    }

    public function adminReject(Request $request, KycDocument $doc): RedirectResponse
    {
        abort_unless(auth()->user()->isAdmin(), 403);

        $request->validate(['reason' => ['required', 'string', 'max:500']]);

        $doc->update([
            'status'           => 'rejected',
            'reviewed_by'      => auth()->id(),
            'reviewed_at'      => now(),
            'rejection_reason' => $request->reason,
        ]);

        AuditLog::record('kyc_rejected', "KYC doc #{$doc->id} rejected for user {$doc->user->email}");

        return back()->with('success', 'Document rejected.');
    }
}
