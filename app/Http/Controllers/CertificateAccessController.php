<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Certificate;
use App\Models\CertificateAccess;
use App\Models\Payment;
use App\Models\Setting;
use App\Models\WalletTransaction;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class CertificateAccessController extends Controller
{
    private const ACCESS_DAYS = 30;

    private function searchFee(): float
    {
        return (float) Setting::get('certificate_search_fee', 500);
    }

    private function hasAccess(int $userId, int $certId): bool
    {
        return CertificateAccess::where('user_id', $userId)
            ->where('certificate_id', $certId)
            ->where('status', 'paid')
            ->where(function ($q) {
                $q->whereNull('expires_at')->orWhere('expires_at', '>', now());
            })
            ->exists();
    }

    private function getAccess(int $userId, int $certId): ?CertificateAccess
    {
        return CertificateAccess::where('user_id', $userId)
            ->where('certificate_id', $certId)
            ->where('status', 'paid')
            ->where(function ($q) {
                $q->whereNull('expires_at')->orWhere('expires_at', '>', now());
            })
            ->latest()
            ->first();
    }

    public function search(Request $request): View
    {
        $query   = trim($request->input('q', ''));
        $fee     = $this->searchFee();
        $results = collect();

        if (strlen($query) >= 3) {
            $results = Certificate::with(['asset'])
                ->where('is_revoked', false)
                ->where(function ($q) use ($query) {
                    $q->where('certificate_number', 'like', "%{$query}%")
                      ->orWhereHas('asset', fn($aq) =>
                            $aq->where('asset_number', 'like', "%{$query}%")
                               ->orWhere('title', 'like', "%{$query}%")
                      );
                })
                ->get()
                ->map(function (Certificate $cert) use ($fee) {
                    $cert->user_has_access = auth()->check()
                        ? ($cert->user_id === auth()->id() || $this->hasAccess(auth()->id(), $cert->id))
                        : false;
                    $cert->access_record = auth()->check() && $cert->user_has_access
                        ? $this->getAccess(auth()->id(), $cert->id)
                        : null;
                    $cert->search_fee = $fee;
                    return $cert;
                });
        }

        return view('certificates.search', compact('results', 'query', 'fee'));
    }

    public function requestAccess(Certificate $certificate): View
    {
        $fee        = $this->searchFee();
        $hasAccess  = auth()->check() && ($certificate->user_id === auth()->id() || $this->hasAccess(auth()->id(), $certificate->id));
        $isOwner    = auth()->check() && $certificate->user_id === auth()->id();
        $access     = (!$isOwner && $hasAccess) ? $this->getAccess(auth()->id(), $certificate->id) : null;

        $certificate->load(['asset']);

        return view('certificates.request', compact('certificate', 'fee', 'hasAccess', 'isOwner', 'access'));
    }

    public function purchase(Certificate $certificate): RedirectResponse
    {
        $user = auth()->user();
        $fee  = $certificate->user_id === $user->id ? 0 : $this->searchFee();

        if ($this->hasAccess($user->id, $certificate->id)) {
            return redirect()->route('certificates.access.view', $certificate)
                ->with('success', 'You already have access to this certificate.');
        }

        if ($fee > 0 && $user->wallet_balance < $fee) {
            return redirect()->route('wallet.index')
                ->with('error', 'Insufficient wallet balance. You need ₦' . number_format($fee, 2) . '. Please top up your wallet.');
        }

        DB::transaction(function () use ($user, $certificate, $fee) {
            $payment = null;

            $existingAccess = CertificateAccess::where('user_id', $user->id)
                ->where('certificate_id', $certificate->id)
                ->where('status', 'paid')
                ->lockForUpdate()
                ->first();

            if ($existingAccess) {
                throw new \Illuminate\Validation\ValidationException(
                    validator([], []),
                    redirect()->route('certificates.access.view', $certificate)
                        ->with('success', 'You already have access to this certificate.')
                );
            }

            if ($fee > 0) {
                $lockedUser = \App\Models\User::where('id', $user->id)->lockForUpdate()->first();
                if ($lockedUser->wallet_balance < $fee) {
                    throw new \Illuminate\Validation\ValidationException(
                        validator([], []),
                        redirect()->route('wallet.index')
                            ->with('error', 'Insufficient wallet balance. Please top up your wallet.')
                    );
                }
                $lockedUser->decrement('wallet_balance', $fee);
                $newBalance = \App\Models\User::find($user->id)->wallet_balance;

                $ref     = 'CERT-' . strtoupper(Str::random(10));
                $payment = Payment::create([
                    'user_id'      => $user->id,
                    'payable_type' => CertificateAccess::class,
                    'payable_id'   => 0,
                    'reference'    => $ref,
                    'amount'       => $fee,
                    'currency'     => 'NGN',
                    'status'       => 'success',
                    'gateway'      => 'wallet',
                    'description'  => "Certificate access: {$certificate->certificate_number}",
                ]);

                WalletTransaction::create([
                    'user_id'              => $user->id,
                    'type'                 => 'debit',
                    'amount'               => $fee,
                    'balance_after'        => $newBalance,
                    'description'          => "Certificate access — {$certificate->certificate_number}",
                    'reference'            => $ref,
                    'transactionable_type' => Payment::class,
                    'transactionable_id'   => $payment->id,
                ]);
            }

            // Owner gets permanent access (null expiry); paid users get 30 days
            $access = CertificateAccess::create([
                'user_id'        => $user->id,
                'certificate_id' => $certificate->id,
                'asset_id'       => $certificate->asset_id,
                'fee_paid'       => $fee,
                'payment_id'     => $payment?->id,
                'status'         => 'paid',
                'expires_at'     => $fee > 0 ? now()->addDays(self::ACCESS_DAYS) : null,
            ]);

            if ($payment) {
                $payment->update(['payable_id' => $access->id]);
            }
        });

        AuditLog::record('certificate_accessed', "Certificate {$certificate->certificate_number} accessed");

        $msg = $fee > 0
            ? '₦' . number_format($fee, 2) . ' deducted. You can view and download this certificate for ' . self::ACCESS_DAYS . ' days.'
            : 'Access granted to your own certificate.';

        return redirect()->route('certificates.access.view', $certificate)->with('success', $msg);
    }

    public function view(Certificate $certificate): View|RedirectResponse
    {
        $user    = auth()->user();
        $isOwner = $certificate->user_id === $user->id || $user->isAdmin();

        if (!$isOwner && !$this->hasAccess($user->id, $certificate->id)) {
            return redirect()->route('certificates.access.request', $certificate)
                ->with('error', 'Purchase access to view this certificate.');
        }

        $certificate->load(['asset.owner', 'asset.vehicle', 'asset.electronics', 'asset.landProperty', 'issuedBy']);
        $certificate->increment('scan_count');
        $certificate->update(['last_scanned_at' => now()]);

        $access = $isOwner ? null : $this->getAccess($user->id, $certificate->id);

        return view('certificates.full', compact('certificate', 'isOwner', 'access'));
    }

    public function download(Certificate $certificate): View|RedirectResponse
    {
        $user    = auth()->user();
        $isOwner = $certificate->user_id === $user->id || $user->isAdmin();

        if (!$isOwner) {
            $access = $this->getAccess($user->id, $certificate->id);

            if (!$access) {
                return redirect()->route('certificates.access.request', $certificate)
                    ->with('error', 'Purchase access to download this certificate.');
            }

            // Verify download window is still open
            if ($access->expires_at && $access->expires_at->isPast()) {
                return redirect()->route('certificates.access.request', $certificate)
                    ->with('error', 'Your ' . self::ACCESS_DAYS . '-day access has expired. Please purchase access again.');
            }
        }

        $certificate->load(['asset.owner', 'asset.vehicle', 'asset.electronics', 'asset.landProperty', 'issuedBy']);

        $access = $isOwner ? null : CertificateAccess::where('user_id', $user->id)
            ->where('certificate_id', $certificate->id)->latest()->first();

        AuditLog::record('certificate_downloaded', "Certificate {$certificate->certificate_number} downloaded");

        return view('certificates.pdf', compact('certificate', 'isOwner', 'access'));
    }

    public function myAccess(): View
    {
        $accesses = CertificateAccess::where('user_id', auth()->id())
            ->with(['certificate.asset'])
            ->where('status', 'paid')
            ->latest()
            ->paginate(15);

        return view('certificates.my-access', compact('accesses'));
    }
}
