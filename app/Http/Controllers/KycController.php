<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\KycDocument;
use App\Models\User;
use App\Notifications\KycStatusChanged;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class KycController extends Controller
{
    // ── User-facing ───────────────────────────────────────────────────────────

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

        $user     = auth()->user();
        $uploaded = $request->file('file');

        $allowedMimes = ['application/pdf', 'image/jpeg', 'image/png'];
        $finfo        = finfo_open(FILEINFO_MIME_TYPE);
        $actualMime   = finfo_file($finfo, $uploaded->getRealPath());
        finfo_close($finfo);

        if (!in_array($actualMime, $allowedMimes, true)) {
            return back()->withErrors(['file' => 'File content does not match an allowed type. Detected: ' . $actualMime]);
        }

        $path = $uploaded->store("kyc/{$user->id}", 'local');

        KycDocument::create([
            'user_id'       => $user->id,
            'document_type' => $request->document_type,
            'file_path'     => $path,
            'original_name' => basename($uploaded->getClientOriginalName()),
            'file_size'     => $uploaded->getSize(),
            'status'        => 'pending',
        ]);

        // Move the user's KYC status to pending so admin knows to review
        if (in_array($user->kyc_status, ['unverified', 'rejected', null])) {
            DB::table('users')->where('id', $user->id)->update(['kyc_status' => 'pending']);
        }

        AuditLog::record('kyc_upload', "KYC document uploaded: {$request->document_type}");

        return back()->with('success', 'Document uploaded successfully. Our team will review it within 1–3 business days.');
    }

    public function download(KycDocument $doc): mixed
    {
        abort_unless($doc->user_id === auth()->id() || auth()->user()->isAdmin(), 403);
        $path = Storage::disk('local')->path($doc->file_path);
        abort_unless(file_exists($path), 404);
        return response()->download($path, basename($doc->original_name));
    }

    public function viewFile(KycDocument $doc): mixed
    {
        abort_unless($doc->user_id === auth()->id() || auth()->user()->isAdmin(), 403);
        $path = Storage::disk('local')->path($doc->file_path);
        abort_unless(file_exists($path), 404);
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime  = finfo_file($finfo, $path);
        finfo_close($finfo);
        return response()->file($path, [
            'Content-Type'        => $mime,
            'Content-Disposition' => "inline; filename*=UTF-8''" . rawurlencode(basename($doc->original_name)),
        ]);
    }

    // ── Admin ─────────────────────────────────────────────────────────────────

    public function adminIndex(Request $request): View
    {
        abort_unless(auth()->user()->isAdmin(), 403);
        $query = KycDocument::with(['user', 'reviewer'])->latest();

        if ($request->filled('status'))        { $query->where('status', $request->status); }
        if ($request->filled('document_type')) { $query->where('document_type', $request->document_type); }
        if ($request->filled('search')) {
            $query->whereHas('user', fn($q) =>
                $q->where('name', 'like', "%{$request->search}%")
                  ->orWhere('email', 'like', "%{$request->search}%")
            );
        }

        $docs   = $query->paginate(25)->withQueryString();
        $counts = [
            'all'      => KycDocument::count(),
            'pending'  => KycDocument::where('status', 'pending')->count(),
            'approved' => KycDocument::where('status', 'approved')->count(),
            'rejected' => KycDocument::where('status', 'rejected')->count(),
        ];

        return view('admin.kyc.index', compact('docs', 'counts'));
    }

    /** Show detailed review page for a single document */
    public function adminReview(KycDocument $doc): View
    {
        abort_unless(auth()->user()->isAdmin(), 403);
        $doc->load(['user.kycDocuments', 'reviewer']);
        return view('admin.kyc.review', compact('doc'));
    }

    /** Approve a single document, then recalculate user KYC status */
    public function adminApprove(KycDocument $doc): RedirectResponse
    {
        abort_unless(auth()->user()->isAdmin(), 403);

        $doc->update([
            'status'           => 'approved',
            'reviewed_by'      => auth()->id(),
            'reviewed_at'      => now(),
            'rejection_reason' => null,
        ]);

        $this->recalculateUserKycStatus($doc->user);

        AuditLog::record('kyc_approved', "KYC doc #{$doc->id} approved for {$doc->user->email}");

        // Notify user if their overall KYC is now verified
        $doc->user->refresh();
        if ($doc->user->kyc_status === 'verified') {
            try { $doc->user->notify(new KycStatusChanged('verified')); } catch (\Exception) {}
        }

        return back()->with('success', 'Document approved.');
    }

    /** Reject a document with a reason */
    public function adminReject(Request $request, KycDocument $doc): RedirectResponse
    {
        abort_unless(auth()->user()->isAdmin(), 403);
        $request->validate(['reason' => ['required', 'string', 'min:5', 'max:500']]);

        $doc->update([
            'status'           => 'rejected',
            'reviewed_by'      => auth()->id(),
            'reviewed_at'      => now(),
            'rejection_reason' => $request->reason,
        ]);

        $this->recalculateUserKycStatus($doc->user);

        AuditLog::record('kyc_rejected', "KYC doc #{$doc->id} rejected for {$doc->user->email}");

        try { $doc->user->notify(new KycStatusChanged('rejected', $request->reason)); } catch (\Exception) {}

        return back()->with('success', 'Document rejected.');
    }

    /** Universal status setter — pending / approved / rejected */
    public function adminSetStatus(Request $request, KycDocument $doc): RedirectResponse
    {
        abort_unless(auth()->user()->isAdmin(), 403);

        $request->validate([
            'status' => ['required', 'in:pending,approved,rejected'],
            'reason' => ['required_if:status,rejected', 'nullable', 'string', 'min:5', 'max:500'],
        ]);

        if ($request->status === 'approved') {
            return $this->adminApprove($doc);
        }

        if ($request->status === 'rejected') {
            return $this->adminReject($request, $doc);
        }

        // Reset to pending — clears all prior review data
        $doc->update([
            'status'           => 'pending',
            'reviewed_by'      => null,
            'reviewed_at'      => null,
            'rejection_reason' => null,
        ]);

        DB::table('users')
            ->where('id', $doc->user_id)
            ->whereIn('kyc_status', ['verified', 'rejected'])
            ->update(['kyc_status' => 'pending', 'kyc_verified_at' => null]);

        AuditLog::record('kyc_set_pending', "KYC doc #{$doc->id} reset to pending for {$doc->user->email}");

        return back()->with('success', 'Document reset to pending.');
    }

    /** Directly override a user's overall KYC status */
    public function adminSetUserStatus(Request $request, User $user): RedirectResponse
    {
        abort_unless(auth()->user()->isAdmin(), 403);

        $request->validate([
            'kyc_status' => ['required', 'in:unverified,pending,verified,rejected'],
        ]);

        $data = ['kyc_status' => $request->kyc_status];

        if ($request->kyc_status === 'verified') {
            $data['kyc_verified_at'] = now();
        } else {
            $data['kyc_verified_at'] = null;
        }

        DB::table('users')->where('id', $user->id)->update($data);

        AuditLog::record('kyc_user_status_set', "KYC status for {$user->email} manually set to {$request->kyc_status}");

        return back()->with('success', 'User KYC status updated to ' . ucfirst($request->kyc_status) . '.');
    }

    // ── Private ───────────────────────────────────────────────────────────────

    private function recalculateUserKycStatus(User $user): void
    {
        $primaryIdTypes = ['nin', 'bvn', 'passport', 'drivers_license', 'voters_card'];

        $hasPrimaryId  = $user->kycDocuments()
            ->where('status', 'approved')
            ->whereIn('document_type', $primaryIdTypes)
            ->exists();

        $hasAnyPending = $user->kycDocuments()->where('status', 'pending')->exists();
        $allApproved   = $user->kycDocuments()->exists()
            && $user->kycDocuments()->where('status', '!=', 'approved')->doesntExist();

        if ($hasPrimaryId && $allApproved) {
            DB::table('users')->where('id', $user->id)->update([
                'kyc_status'      => 'verified',
                'kyc_verified_at' => now(),
            ]);
        } elseif ($hasAnyPending) {
            DB::table('users')->where('id', $user->id)->update(['kyc_status' => 'pending']);
        } elseif (!$hasPrimaryId) {
            DB::table('users')->where('id', $user->id)->update([
                'kyc_status'      => 'rejected',
                'kyc_verified_at' => null,
            ]);
        }
    }
}
