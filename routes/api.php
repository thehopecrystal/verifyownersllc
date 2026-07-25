<?php

use App\Http\Controllers\Api\AssetController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\KycController;
use App\Http\Controllers\Api\PaymentController;
use App\Http\Controllers\Api\SubscriptionController;
use App\Http\Controllers\Api\WalletController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| VerifyOwners LLC RESTful API — version 1
| Base URL: /api/v1
|
| All authenticated routes require a Bearer token obtained from POST /api/v1/auth/login.
| Rate limiting: 60 requests per minute for authenticated, 10 for unauthenticated.
|
*/

Route::prefix('v1')->group(function () {

    // ── Public: Certificate & Asset Verification ─────────────────────────────
    Route::get('/verify/{number}', function (string $number) {
        $certificate = \App\Models\Certificate::where('certificate_number', $number)
            ->with(['asset.owner', 'issuedBy'])
            ->first();

        if (!$certificate) {
            return response()->json(['valid' => false, 'message' => 'Certificate not found'], 404);
        }

        return response()->json([
            'valid'              => $certificate->isValid(),
            'certificate_number' => $certificate->certificate_number,
            'asset' => [
                'title'  => $certificate->asset->title,
                'type'   => $certificate->asset->asset_type_label,
                'number' => $certificate->asset->asset_number,
            ],
            'owner_name' => $certificate->asset->owner->name,
            'issued_at'  => $certificate->issued_at->toISOString(),
            'expires_at' => $certificate->expires_at?->toISOString(),
            'is_revoked' => $certificate->is_revoked,
        ]);
    })->middleware('throttle:30,1')->name('api.v1.verify');

    Route::get('/assets/verify/{number}', [AssetController::class, 'verify'])
        ->middleware('throttle:30,1')
        ->name('api.v1.assets.verify');

    // ── Public: Subscription Plans ───────────────────────────────────────────
    Route::get('/plans', [SubscriptionController::class, 'plans'])
        ->name('api.v1.plans');

    // ── Auth ─────────────────────────────────────────────────────────────────
    Route::middleware('throttle:10,1')->group(function () {
        Route::post('/auth/login',  [AuthController::class, 'login'])->name('api.v1.auth.login');
    });

    // ── Authenticated Routes (Sanctum) ───────────────────────────────────────
    Route::middleware(['auth:sanctum', 'throttle:60,1'])->group(function () {

        // ── Auth ─────────────────────────────────────────────────────────────
        Route::post('/auth/logout', [AuthController::class, 'logout'])->name('api.v1.auth.logout');
        Route::get('/auth/me',      [AuthController::class, 'me'])->name('api.v1.auth.me');

        // ── Assets ───────────────────────────────────────────────────────────
        Route::get('/assets',          [AssetController::class, 'index'])->name('api.v1.assets.index');
        Route::get('/assets/{asset}',  [AssetController::class, 'show'])->name('api.v1.assets.show');

        // ── Wallet ───────────────────────────────────────────────────────────
        Route::get('/wallet',              [WalletController::class, 'index'])->name('api.v1.wallet.index');
        Route::post('/wallet/topup',       [WalletController::class, 'topup'])->name('api.v1.wallet.topup');
        Route::get('/wallet/bank-transfer', [WalletController::class, 'bankTransferDetails'])->name('api.v1.wallet.bank-transfer');

        // ── Payments ─────────────────────────────────────────────────────────
        Route::get('/payments',              [PaymentController::class, 'index'])->name('api.v1.payments.index');
        Route::get('/payments/{payment}',    [PaymentController::class, 'show'])->name('api.v1.payments.show');
        Route::get('/payments/verify/{reference}', [PaymentController::class, 'verify'])->name('api.v1.payments.verify');

        // ── KYC ──────────────────────────────────────────────────────────────
        Route::get('/kyc',              [KycController::class, 'index'])->name('api.v1.kyc.index');
        Route::post('/kyc/upload',      [KycController::class, 'upload'])->name('api.v1.kyc.upload');

        // ── Subscriptions ────────────────────────────────────────────────────
        Route::get('/subscription',     [SubscriptionController::class, 'current'])->name('api.v1.subscription.current');
        Route::post('/subscription',    [SubscriptionController::class, 'subscribe'])->name('api.v1.subscription.subscribe');
    });
});