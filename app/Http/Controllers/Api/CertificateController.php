<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Certificate;
use App\Models\CertificateAccess;
use App\Models\Payment;
use App\Models\Setting;
use App\Models\User;
use App\Models\WalletTransaction;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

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

    /**
     * Search certificates by number / asset number / title.
     */
    public function search(Request $request): JsonResponse
    {
        $query = trim($request->input('q', ''));

        if (strlen($query) < 3) {
            return response()->json(['message' => 'Provide at least 3 characters to search.'], 422);
        }

        $results = Certificate::with(['asset'])
            ->where('is_revoked', false)
            ->where(function ($q) use ($query) {
                $q->where('certificate_number', 'like', "%{$query}%")
                  ->orWhereHas('asset', fn ($aq) =>
                        $aq->where('asset_number', 'like', "%{$query}%")
                           ->orWhere('title', 'like', "%{$query}%")
                  );
            })
            ->get()
            ->map(function (Certificate $cert) use ($request) {
                return [
                    'certificate_number' => $cert->certificate_number,
                    'asset'              => $cert->asset ? [
                        'asset_number' => $cert->asset->asset_number,
                        'title'        => $cert->asset->title,
                        'type'         => $cert->asset->asset_type_label,
                    ] : null,
                    'is_valid'           => $cert->isValid(),
                    'is_revoked'         => (bool) $cert->is_revoked,
                    'issued_at'          => $cert->issued_at?->toISOString(),
                    'expires_at'         => $cert->expires_at?->toISOString(),
                    'user_has_access'    => $cert->user_id === $request->user()->id || $this->hasAccess($request->user()->id, $cert->id),
                    'search_fee'         => $this->searchFee(),
                ];
            })
            ->values();

        return response()->json(['data' => $results, 'search_fee' => $this->searchFee()]);
    }

    /**
     * List the authenticated user's certificate accesses.
     */
    public function myAccess(Request $request): JsonResponse
    {
        $accesses = CertificateAccess::where('user_id', $request->user()->id)
            ->with(['certificate.asset'])
            ->where('status', 'paid')
            ->latest()
            ->paginate(min((int) $request->input('per_page', 15), 100));

        return response()->json([
            'data' => collect($accesses->items())->map(fn (CertificateAccess $access) => [
                'id'                 => $access->id,
                'certificate_number' => $access->certificate?->certificate_number,
                'asset_title'        => $access->certificate?->asset?->title,
                'fee_paid'           => (float) $access->fee_paid,
                'expires_at'         => $access->expires_at?->toISOString(),
                'created_at'         => $access->created_at->toISOString(),
            ]),
            'pagination' => [
                'current_page' => $accesses->currentPage(),
                'last_page'    => $accesses->lastPage(),
                'per_page'     => $accesses->perPage(),
                'total'        => $accesses->total(),
            ],
        ]);
    }

    /**
     * Show full certificate details (owner, admin, or paid access).
     */
    public function show(Request $request, Certificate $certificate): JsonResponse
    {
        $user    = $request->user();
        $isOwner = $certificate->user_id === $user->id || $user->isAdmin();

        if (!$isOwner && !$this->hasAccess($user->id, $certificate->id)) {
            return response()->json([
                'message'    => 'Purchase access to view this certificate.',
                'search_fee' => $this->searchFee(),
            ], 402);
        }

        $certificate->load(['asset.owner', 'asset.vehicle', 'asset.electronics', 'asset.landProperty', 'issuedBy']);
        $certificate->increment('scan_count');
        $certificate->update(['last_scanned_at' => now()]);

        $access = $isOwner ? null : $this->getAccess($user->id, $certificate->id);
        $asset  = $certificate->asset;

        AuditLog::record('certificate_viewed_api', "Certificate {$certificate->certificate_number} viewed via API");

        return response()->json([
            'data' => [
                'certificate_number' => $certificate->certificate_number,
                'is_valid'           => $certificate->isValid(),
                'is_revoked'         => (bool) $certificate->is_revoked,
                'issued_at'          => $certificate->issued_at?->toISOString(),
                'expires_at'         => $certificate->expires_at?->toISOString(),
                'issued_by'          => $certificate->issuedBy?->name,
                'access_type'        => $isOwner ? 'owner' : 'purchased',
                'access_expires_at'  => $access?->expires_at?->toISOString(),
                'asset'              => $asset ? [
                    'asset_number'     => $asset->asset_number,
                    'title'            => $asset->title,
                    'type'             => $asset->asset_type_label,
                    'status'           => $asset->status,
                    'owner_name'       => $asset->owner?->name,
                    'state'            => $asset->state,
                    'location_address' => $asset->location_address,
                ] : null,
            ],
        ]);
    }

    /**
     * Purchase 30-day access to a certificate using wallet balance.
     */
    public function purchase(Request $request, Certificate $certificate): JsonResponse
    {
        $user = $request->user();
        $fee  = $certificate->user_id === $user->id ? 0 : $this->searchFee();

        if ($this->hasAccess($user->id, $certificate->id)) {
            return response()->json(['message' => 'You already have access to this certificate.'], 409);
        }

        if ($fee > 0 && (float) $user->wallet_balance < $fee) {
            return response()->json([
                'message'        => 'Insufficient wallet balance. You need ₦' . number_format($fee, 2) . '. Please top up your wallet.',
                'required'       => $fee,
                'wallet_balance' => (float) $user->wallet_balance,
            ], 402);
        }

        try {
            $accessId = DB::transaction(function () use ($user, $certificate, $fee) {
                $existingAccess = CertificateAccess::where('user_id', $user->id)
                    ->where('certificate_id', $certificate->id)
                    ->where('status', 'paid')
                    ->lockForUpdate()
                    ->first();

                if ($existingAccess) {
                    return $existingAccess->id; // concurrent request already granted
                }

                $payment = null;

                if ($fee > 0) {
                    $lockedUser = User::where('id', $user->id)->lockForUpdate()->first();

                    if ((float) $lockedUser->wallet_balance < $fee) {
                        return null; // insufficient inside the lock
                    }

                    $lockedUser->decrement('wallet_balance', $fee);
                    $newBalance = (float) User::where('id', $user->id)->value('wallet_balance');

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

                return $access->id;
            });
        } catch (\Throwable $e) {
            Log::error('API certificate purchase failed', [
                'certificate' => $certificate->certificate_number,
                'user_id'     => $user->id,
                'error'       => $e->getMessage(),
            ]);

            return response()->json(['message' => 'Could not complete the purchase. Please try again.'], 500);
        }

        AuditLog::record('certificate_accessed_api', "Certificate {$certificate->certificate_number} accessed via API");

        if ($accessId === null) {
            return response()->json([
                'message'        => 'Insufficient wallet balance. Please top up your wallet.',
                'required'       => $fee,
                'wallet_balance' => (float) $user->fresh()->wallet_balance,
            ], 402);
        }

        $access = CertificateAccess::find($accessId);

        return response()->json([
            'message' => $fee > 0
                ? '₦' . number_format($fee, 2) . ' deducted. You can view this certificate for ' . self::ACCESS_DAYS . ' days.'
                : 'Access granted to your own certificate.',
            'data' => [
                'access_id'     => $access->id,
                'fee_paid'      => (float) $access->fee_paid,
                'expires_at'    => $access->expires_at?->toISOString(),
                'wallet_balance' => (float) $user->fresh()->wallet_balance,
            ],
        ]);
    }
}
