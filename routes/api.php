<?php

use App\Http\Controllers\Api\AgentController;
use App\Http\Controllers\Api\AssetController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CertificateController;
use App\Http\Controllers\Api\CorporateController;
use App\Http\Controllers\Api\DocumentController;
use App\Http\Controllers\Api\EscrowController;
use App\Http\Controllers\Api\InspectionController;
use App\Http\Controllers\Api\InvoiceController;
use App\Http\Controllers\Api\KycController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\PaymentController;
use App\Http\Controllers\Api\ProfileController;
use App\Http\Controllers\Api\ReferralController;
use App\Http\Controllers\Api\SubscriptionController;
use App\Http\Controllers\Api\TransferController;
use App\Http\Controllers\Api\VerificationController;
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
| Authentication: JWT bearer tokens (tymon/jwt-auth).
| Rate limiting: 60/min authenticated, 10/min unauthenticated auth routes.
| Gated endpoints additionally require a verified email and an active
| subscription (mirroring the web app rules).
|
*/

Route::prefix('v1')->group(function () {

    // ── Public endpoints ─────────────────────────────────────────────────────
    Route::get('/verify/{number}', [CertificateController::class, 'verify'])
        ->middleware('throttle:30,1')->name('api.v1.verify');

    Route::get('/assets/verify/{number}', [AssetController::class, 'verify'])
        ->middleware('throttle:30,1')->name('api.v1.assets.verify');

    Route::get('/plans', [SubscriptionController::class, 'plans'])->name('api.v1.plans');

    // ── Public auth (registration + password reset) ──────────────────────────
    Route::middleware('throttle:10,1')->group(function () {
        Route::post('/auth/login', [AuthController::class, 'login'])->name('api.v1.auth.login');
    });

    Route::middleware('throttle:5,1')->group(function () {
        Route::post('/auth/register', [AuthController::class, 'register'])->name('api.v1.auth.register');
        Route::post('/auth/forgot-password', [AuthController::class, 'forgotPassword'])->name('api.v1.auth.forgot');
        Route::post('/auth/reset-password', [AuthController::class, 'resetPassword'])->name('api.v1.auth.reset');
    });

    // ── Authenticated (JWT) ──────────────────────────────────────────────────
    Route::middleware('auth:api')->group(function () {

        // Auth & account security
        Route::post('/auth/logout', [AuthController::class, 'logout'])->name('api.v1.auth.logout');
        Route::post('/auth/refresh', [AuthController::class, 'refresh'])->middleware('throttle:10,1')->name('api.v1.auth.refresh');
        Route::get('/auth/me', [AuthController::class, 'me'])->name('api.v1.auth.me');

        // Account deletion (destructive — password required, heavily throttled)
        Route::delete('/account', [AuthController::class, 'deleteAccount'])
            ->middleware('throttle:3,1')->name('api.v1.account.delete');

        Route::middleware('throttle:6,1')->group(function () {
            Route::post('/auth/email/resend', [AuthController::class, 'resendVerificationEmail'])->name('api.v1.auth.email.resend');
            Route::post('/auth/email/verify/{id}/{hash}', [AuthController::class, 'verifyEmail'])->name('api.v1.auth.email.verify');
        });

        Route::post('/two-factor/setup', [AuthController::class, 'twoFactorSetup'])->name('api.v1.two-factor.setup');
        Route::post('/two-factor/enable', [AuthController::class, 'twoFactorEnable'])->name('api.v1.two-factor.enable');
        Route::post('/two-factor/disable', [AuthController::class, 'twoFactorDisable'])->name('api.v1.two-factor.disable');
        Route::post('/two-factor/recovery-codes', [AuthController::class, 'twoFactorRegenerateCodes'])->middleware('throttle:5,1')->name('api.v1.two-factor.recovery-codes');

        // KYC — available to all authenticated users (mirrors the web app)
        Route::get('/kyc', [KycController::class, 'index'])->name('api.v1.kyc.index');
        Route::post('/kyc/upload', [KycController::class, 'upload'])->name('api.v1.kyc.upload');

        // ── Verified user features (profile, referrals — no subscription gate) ─
        Route::middleware(['verified', 'throttle:60,1'])->group(function () {
            // Profile & devices
            Route::get('/profile', [AuthController::class, 'me'])->name('api.v1.profile.show');
            Route::put('/profile', [ProfileController::class, 'update'])->name('api.v1.profile.update');
            Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('api.v1.profile.password');
            Route::get('/profile/devices', [ProfileController::class, 'devices'])->name('api.v1.profile.devices');
            Route::patch('/profile/devices/{device}/trust', [ProfileController::class, 'trustDevice'])->name('api.v1.profile.devices.trust');
            Route::delete('/profile/devices/{device}', [ProfileController::class, 'removeDevice'])->name('api.v1.profile.devices.remove');

            // Referrals
            Route::get('/referrals', [ReferralController::class, 'index'])->name('api.v1.referrals.index');
        });

        // ── KYC-gated user features (asset registration, document upload) ──────
        Route::middleware(['verified', 'kyc', 'throttle:60,1'])->group(function () {
            // Assets — list & registration
            Route::get('/assets', [AssetController::class, 'index'])->name('api.v1.assets.index');
            Route::get('/assets/{asset}', [AssetController::class, 'show'])->name('api.v1.assets.show');
            Route::post('/assets/land', [AssetController::class, 'storeLand'])->name('api.v1.assets.store.land');
            Route::post('/assets/vehicle', [AssetController::class, 'storeVehicle'])->name('api.v1.assets.store.vehicle');
            Route::post('/assets/electronics', [AssetController::class, 'storeElectronics'])->name('api.v1.assets.store.electronics');
            Route::post('/assets/{asset}/submit-verification', [AssetController::class, 'submitForVerification'])->name('api.v1.assets.submit');
            Route::post('/assets/{asset}/report-stolen', [AssetController::class, 'reportStolen'])->middleware('throttle:report-stolen')->name('api.v1.assets.report-stolen');
            Route::post('/assets/{asset}/mark-found', [AssetController::class, 'markFound'])->name('api.v1.assets.mark-found');

            // Document upload (requires KYC)
            Route::post('/documents', [DocumentController::class, 'upload'])->name('api.v1.documents.upload');
        });

        // ── Subscription-gated premium features ─────────────────────────────
        Route::middleware(['verified', 'subscription.api', 'throttle:60,1'])->group(function () {
            // Verifications
            Route::get('/verifications', [VerificationController::class, 'index'])->name('api.v1.verifications.index');
            Route::get('/verifications/{verification}', [VerificationController::class, 'show'])->name('api.v1.verifications.show');

            // Ownership transfers
            Route::get('/transfers', [TransferController::class, 'index'])->name('api.v1.transfers.index');
            Route::post('/transfers', [TransferController::class, 'store'])->name('api.v1.transfers.store');
            Route::get('/transfers/{transfer}', [TransferController::class, 'show'])->name('api.v1.transfers.show');
            Route::post('/transfers/{transfer}/cancel', [TransferController::class, 'cancel'])->name('api.v1.transfers.cancel');
            Route::post('/transfers/confirm/{token}', [TransferController::class, 'confirm'])->name('api.v1.transfers.confirm');

            // Documents (download/destroy — premium feature)
            Route::get('/documents/{document}/download', [DocumentController::class, 'download'])->name('api.v1.documents.download');
            Route::delete('/documents/{document}', [DocumentController::class, 'destroy'])->name('api.v1.documents.destroy');

            // Certificates
            Route::get('/certificates/search', [CertificateController::class, 'search'])->middleware('throttle:certificate-search')->name('api.v1.certificates.search');
            Route::get('/certificates/my-access', [CertificateController::class, 'myAccess'])->name('api.v1.certificates.my-access');
            Route::get('/certificates/{certificate}', [CertificateController::class, 'show'])->name('api.v1.certificates.show');
            Route::post('/certificates/{certificate}/access/purchase', [CertificateController::class, 'purchase'])->name('api.v1.certificates.access.purchase');

            // Notifications
            Route::get('/notifications', [NotificationController::class, 'index'])->name('api.v1.notifications.index');
            Route::post('/notifications/mark-all-read', [NotificationController::class, 'markAllRead'])->name('api.v1.notifications.mark-all-read');
            Route::post('/notifications/{id}/mark-read', [NotificationController::class, 'markRead'])->name('api.v1.notifications.mark-read');
            Route::delete('/notifications/{id}', [NotificationController::class, 'destroy'])->name('api.v1.notifications.destroy');

            // Inspections (assigned inspector)
            Route::get('/inspections', [InspectionController::class, 'index'])->name('api.v1.inspections.index');
            Route::post('/inspections/{schedule}/complete', [InspectionController::class, 'complete'])->name('api.v1.inspections.complete');

            // Escrow
            Route::get('/escrow/{transfer}', [EscrowController::class, 'show'])->name('api.v1.escrow.show');
            Route::post('/escrow/{transfer}/fund', [EscrowController::class, 'fund'])->name('api.v1.escrow.fund');
            Route::post('/escrow/{transfer}/release', [EscrowController::class, 'release'])->name('api.v1.escrow.release');
            Route::post('/escrow/{transfer}/dispute', [EscrowController::class, 'dispute'])->middleware('throttle:escrow-dispute')->name('api.v1.escrow.dispute');

            // Agent portal
            Route::get('/agent', [AgentController::class, 'dashboard'])->name('api.v1.agent.dashboard');
            Route::get('/agent/clients', [AgentController::class, 'clients'])->name('api.v1.agent.clients');
            Route::post('/agent/clients', [AgentController::class, 'addClient'])->name('api.v1.agent.clients.add');
            Route::delete('/agent/clients/{relation}', [AgentController::class, 'removeClient'])->name('api.v1.agent.clients.remove');

            // Corporate accounts
            Route::post('/corporate', [CorporateController::class, 'store'])->name('api.v1.corporate.store');
            Route::get('/corporate/{account}', [CorporateController::class, 'show'])->name('api.v1.corporate.show');
            Route::post('/corporate/{account}/members', [CorporateController::class, 'addMember'])->name('api.v1.corporate.members.add');
            Route::delete('/corporate/{account}/members/{member}', [CorporateController::class, 'removeMember'])->name('api.v1.corporate.members.remove');

            // Invoices
            Route::get('/invoices', [InvoiceController::class, 'index'])->name('api.v1.invoices.index');
            Route::get('/invoices/{invoice}', [InvoiceController::class, 'show'])->name('api.v1.invoices.show');
        });

        // ── Wallet & payments (authenticated, no subscription gate) ─────────
        Route::middleware('throttle:60,1')->group(function () {
            Route::get('/wallet', [WalletController::class, 'index'])->name('api.v1.wallet.index');
            Route::post('/wallet/topup', [WalletController::class, 'topup'])->name('api.v1.wallet.topup');
            Route::get('/wallet/bank-transfer', [WalletController::class, 'bankTransferDetails'])->name('api.v1.wallet.bank-transfer');

            Route::get('/payments', [PaymentController::class, 'index'])->name('api.v1.payments.index');
            Route::get('/payments/verify/{reference}', [PaymentController::class, 'verify'])->name('api.v1.payments.verify');
            Route::get('/payments/{payment}', [PaymentController::class, 'show'])->name('api.v1.payments.show');

            Route::get('/subscription', [SubscriptionController::class, 'current'])->name('api.v1.subscription.current');
            Route::post('/subscription', [SubscriptionController::class, 'subscribe'])->name('api.v1.subscription.subscribe');
        });
    });
});
