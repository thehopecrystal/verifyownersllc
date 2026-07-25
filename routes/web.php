<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\AgentController;
use App\Http\Controllers\AssetController;
use App\Http\Controllers\AssetSearchController;
use App\Http\Controllers\Auth\SensitiveOpController;
use App\Http\Controllers\Auth\TwoFactorController;
use App\Http\Controllers\CorporateController;
use App\Http\Controllers\EscrowController;
use App\Http\Controllers\PaystackController;
use App\Http\Controllers\PublicController;
use App\Http\Controllers\SubscriptionController;
use App\Http\Controllers\Auth\EmailVerificationController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\CertificateController;
use App\Http\Controllers\CertificateAccessController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\InspectionController;
use App\Http\Controllers\KycController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\OwnershipTransferController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReferralController;
use App\Http\Controllers\StolenReportController;
use App\Http\Controllers\VerificationController;
use App\Http\Controllers\WalletController;
use Illuminate\Support\Facades\Route;

// ── Paystack Webhook (no CSRF) ───────────────────────────────────────────────
Route::post('/paystack/webhook', [PaystackController::class, 'webhook'])
    ->name('paystack.webhook');

// ── Public Asset Registry Search ─────────────────────────────────────────────
Route::get('/registry/search', [AssetSearchController::class, 'index'])->name('asset.search');
Route::get('/registry/results', [AssetSearchController::class, 'search'])->name('asset.search.results');

// ── Public / marketing pages ─────────────────────────────────────────────────
Route::get('/',              [PublicController::class, 'home'])->name('home');
Route::get('/about',         [PublicController::class, 'about'])->name('about');
Route::get('/how-it-works',  [PublicController::class, 'howItWorks'])->name('how-it-works');
Route::get('/pricing',       [PublicController::class, 'pricing'])->name('pricing');
Route::get('/faq',           [PublicController::class, 'faq'])->name('faq');
Route::get('/contact',       [PublicController::class, 'contact'])->name('contact');
Route::post('/contact',      [PublicController::class, 'contactSubmit'])->name('contact.submit')->middleware('throttle:5,10');

// ── Legal pages ──────────────────────────────────────────────────────────────
Route::get('/legal/privacy', [PublicController::class, 'privacy'])->name('legal.privacy');
Route::get('/legal/terms',   [PublicController::class, 'terms'])->name('legal.terms');
Route::get('/legal/refund',  [PublicController::class, 'refund'])->name('legal.refund');

// Certificate verify (rate-limited to prevent enumeration)

Route::get('/verify/{number}', [CertificateController::class, 'verify'])
    ->middleware('throttle:30,1')->name('certificates.verify');

// Transfer confirmation — GET shows review page (public), POST requires auth + email match
Route::get('/transfer/confirm/{token}',  [OwnershipTransferController::class, 'showConfirm'])->name('transfers.confirm')->middleware('throttle:10,60');
Route::post('/transfer/confirm/{token}', [OwnershipTransferController::class, 'confirm'])->name('transfers.confirm.post')
    ->middleware(['auth', 'throttle:5,1']);

// Two-factor verification (auth required, but before 2FA check — so NOT inside the 2fa middleware group)
Route::middleware('auth')->group(function () {
    Route::get('/two-factor/verify',  [TwoFactorController::class, 'showVerify'])->name('two-factor.verify');
    Route::post('/two-factor/verify', [TwoFactorController::class, 'verify'])->name('two-factor.verify.post');
    Route::get('/two-factor/setup',   [TwoFactorController::class, 'setup'])->name('two-factor.setup');
    Route::post('/two-factor/enable', [TwoFactorController::class, 'enable'])->name('two-factor.enable');
    Route::post('/two-factor/disable',[TwoFactorController::class, 'disable'])->name('two-factor.disable');
    Route::get('/sensitive-op/verify',  [SensitiveOpController::class, 'showVerify'])->name('sensitive-op.verify');
    Route::post('/sensitive-op/verify', [SensitiveOpController::class, 'verify'])->name('sensitive-op.verify.post')->middleware('throttle:10,1');
});

// Subscription callback — auth only, NOT verified (user registers then pays before verifying email)
Route::middleware('auth')->get('/subscription/callback', [SubscriptionController::class, 'callback'])->name('subscription.callback');

// Bank transfer instructions for subscription
Route::middleware('auth')->get('/bank-transfer/instructions/{reference}', [SubscriptionController::class, 'bankTransferInstructions'])->name('bank-transfer.instructions');

// Auth routes (guests only)
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'showForm'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->middleware('throttle:10,1');
    Route::get('/register', [RegisterController::class, 'showForm'])->name('register');
    Route::post('/register', [RegisterController::class, 'register'])->middleware('throttle:3,1');
    Route::get('/forgot-password', [PasswordResetController::class, 'showForgotForm'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'sendResetLink'])->name('password.email')->middleware('throttle:5,1');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'showResetForm'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'reset'])->name('password.update')->middleware('throttle:5,1');
});

// Authenticated routes
Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

    // Email verification
    Route::get('/email/verify', [EmailVerificationController::class, 'notice'])->name('verification.notice');
    Route::get('/email/verify/{id}/{hash}', [EmailVerificationController::class, 'verify'])
        ->middleware(['signed'])->name('verification.verify');
    Route::post('/email/verification-notification', [EmailVerificationController::class, 'resend'])
        ->middleware(['throttle:6,1'])->name('verification.send');

    // Verified user routes
    // KYC - available to all verified users (no subscription required)
    Route::middleware(['verified', 'two_factor'])->group(function () {
        Route::get('/kyc',                   [KycController::class, 'index'])->name('kyc.index');
        Route::post('/kyc/upload',           [KycController::class, 'upload'])->name('kyc.upload')->middleware(['two_factor:sensitive', 'throttle:5,30']);
        Route::get('/kyc/{doc}/download',    [KycController::class, 'download'])->name('kyc.download');
        Route::get('/kyc/{doc}/view',        [KycController::class, 'viewFile'])->name('kyc.view');
    });

    // Subscription-required routes
    Route::middleware(['verified', 'two_factor', 'subscription_required'])->group(function () {
        // Dashboard
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

        // Referrals
        Route::get('/referrals', [ReferralController::class, 'index'])->name('referrals.index');

        // Profile
        Route::get('/profile', [ProfileController::class, 'show'])->name('profile');
        Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
        Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');

        // Login devices
        Route::get('/profile/devices',                         [ProfileController::class, 'devices'])->name('profile.devices');
        Route::patch('/profile/devices/{device}/trust',        [ProfileController::class, 'trustDevice'])->name('profile.devices.trust');
        Route::delete('/profile/devices/{device}',             [ProfileController::class, 'removeDevice'])->name('profile.devices.remove');

        // Assets
        Route::get('/assets', [AssetController::class, 'index'])->name('assets.index');
        Route::get('/assets/create', [AssetController::class, 'create'])->name('assets.create');
        Route::get('/assets/{asset}', [AssetController::class, 'show'])->name('assets.show');
        Route::post('/assets/land', [AssetController::class, 'storeLand'])->name('assets.store.land');
        Route::post('/assets/vehicle', [AssetController::class, 'storeVehicle'])->name('assets.store.vehicle');
        Route::post('/assets/electronics', [AssetController::class, 'storeElectronics'])->name('assets.store.electronics');
        Route::post('/assets/{asset}/submit-verification', [AssetController::class, 'submitForVerification'])->name('assets.submit');

        // Stolen / Found reporting
        Route::post('/assets/{asset}/report-stolen', [\App\Http\Controllers\StolenReportController::class, 'store'])->name('assets.report-stolen')->middleware('throttle:3,60');
        Route::post('/assets/{asset}/mark-found',    [\App\Http\Controllers\StolenReportController::class, 'markFound'])->name('assets.mark-found');

        // Verifications
        Route::get('/verifications', [VerificationController::class, 'index'])->name('verifications.index');
        Route::get('/verifications/{verification}', [VerificationController::class, 'show'])->name('verifications.show');

        // Ownership Transfers
        Route::get('/transfers', [OwnershipTransferController::class, 'index'])->name('transfers.index');
        Route::get('/transfers/create/{asset}', [OwnershipTransferController::class, 'create'])->name('transfers.create');
        Route::post('/transfers/{asset}', [OwnershipTransferController::class, 'store'])->name('transfers.store')->middleware('two_factor:sensitive');
        Route::get('/transfers/{transfer}', [OwnershipTransferController::class, 'show'])->name('transfers.show');
        Route::post('/transfers/{transfer}/cancel', [OwnershipTransferController::class, 'cancel'])->name('transfers.cancel');

        // Documents
        Route::post('/documents/upload', [DocumentController::class, 'upload'])->name('documents.upload');
        Route::get('/documents/{document}/download', [DocumentController::class, 'download'])->name('documents.download');
        Route::delete('/documents/{document}', [DocumentController::class, 'destroy'])->name('documents.destroy')->middleware('two_factor:sensitive');

        // Certificates — search must be before the {certificate} wildcard
        Route::get('/certificates/search', [CertificateAccessController::class, 'search'])->name('certificates.access.search')->middleware('throttle:30,1');
        Route::get('/certificates/my-access', [CertificateAccessController::class, 'myAccess'])->name('certificates.my-access');
        Route::get('/certificates/{certificate}', [CertificateController::class, 'show'])->name('certificates.show');

        // Certificate access (fee-gated)
        Route::get('/certificates/{certificate}/access/request', [CertificateAccessController::class, 'requestAccess'])->name('certificates.access.request');
        Route::post('/certificates/{certificate}/access/purchase', [CertificateAccessController::class, 'purchase'])->name('certificates.access.purchase')->middleware('two_factor:sensitive');
        Route::get('/certificates/{certificate}/access/view', [CertificateAccessController::class, 'view'])->name('certificates.access.view');
        Route::get('/certificates/{certificate}/access/download', [CertificateAccessController::class, 'download'])->name('certificates.access.download');

        // Notifications
        Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
        Route::post('/notifications/{id}/mark-read', [NotificationController::class, 'markRead'])->name('notifications.mark-read');
        Route::post('/notifications/mark-all-read', [NotificationController::class, 'markAllRead'])->name('notifications.mark-all-read');
        Route::delete('/notifications/{id}', [NotificationController::class, 'destroy'])->name('notifications.destroy');

        // Inspector — inspections assigned to current user
        Route::get('/inspections', [InspectionController::class, 'index'])->name('inspections.index');
        Route::post('/inspections/{schedule}/complete', [InspectionController::class, 'complete'])->name('inspections.complete');

        // ── Wallet ────────────────────────────────────────────────────────────
        Route::get('/wallet', [WalletController::class, 'index'])->name('wallet.index');
        Route::post('/wallet/topup', [WalletController::class, 'topup'])->name('wallet.topup')->middleware(['two_factor:sensitive', 'throttle:10,1']);
        Route::get('/wallet/callback', [WalletController::class, 'callback'])->name('wallet.callback')->middleware('throttle:10,1');
        Route::post('/wallet/bank-transfer', [WalletController::class, 'bankTransferSubmit'])->name('wallet.bank-transfer')->middleware(['two_factor:sensitive', 'throttle:5,1']);

        // ── Paystack (initialize + verify) ────────────────────────────────────
        Route::post('/paystack/initialize', [PaystackController::class, 'initializePayment'])->name('paystack.initialize');
        Route::get('/paystack/verify/{reference}', [PaystackController::class, 'verifyPayment'])->name('paystack.verify')->middleware('throttle:10,1');

        // ── Escrow ────────────────────────────────────────────────────────────
        Route::get('/escrow/{transfer}', [EscrowController::class, 'show'])->name('escrow.show');
        Route::post('/escrow/{transfer}/fund', [EscrowController::class, 'fund'])->name('escrow.fund')->middleware('two_factor:sensitive');
        Route::get('/escrow/{transfer}/callback', [EscrowController::class, 'fundCallback'])->name('escrow.fund.callback')->middleware('throttle:10,1');
        Route::post('/escrow/{transfer}/release', [EscrowController::class, 'release'])->name('escrow.release')->middleware('two_factor:sensitive');
        Route::post('/escrow/{transfer}/dispute', [EscrowController::class, 'dispute'])->name('escrow.dispute')->middleware('throttle:3,60');

        // ── Agent Portal ──────────────────────────────────────────────────────
        Route::get('/agent', [AgentController::class, 'dashboard'])->name('agent.dashboard');
        Route::get('/agent/clients', [AgentController::class, 'clients'])->name('agent.clients');
        Route::post('/agent/clients', [AgentController::class, 'addClient'])->name('agent.clients.add');
        Route::delete('/agent/clients/{relation}', [AgentController::class, 'removeClient'])->name('agent.clients.remove');

        // ── Corporate Accounts ────────────────────────────────────────────────
        Route::get('/corporate/create', [CorporateController::class, 'create'])->name('corporate.create');
        Route::post('/corporate', [CorporateController::class, 'store'])->name('corporate.store');
        Route::get('/corporate/{account}', [CorporateController::class, 'show'])->name('corporate.show');
        Route::post('/corporate/{account}/members', [CorporateController::class, 'addMember'])->name('corporate.members.add');
        Route::delete('/corporate/{account}/members/{member}', [CorporateController::class, 'removeMember'])->name('corporate.members.remove');

        // Invoices
        Route::get('/invoices', [InvoiceController::class, 'index'])->name('invoices.index');
        Route::get('/invoices/{invoice}', [InvoiceController::class, 'show'])->name('invoices.show');
        Route::get('/invoices/{invoice}/print', [InvoiceController::class, 'print'])->name('invoices.print');
    });
});

// Admin routes
Route::middleware(['auth', 'verified', 'admin'])->prefix(env('ADMIN_PATH', 'admin'))->name('admin.')->group(function () {
    Route::get('/dashboard', [Admin\DashboardController::class, 'index'])->name('dashboard');

    // Assets
    Route::get('/assets', [Admin\AssetController::class, 'index'])->name('assets.index');
    Route::get('/assets/{asset}/edit', [Admin\AssetController::class, 'edit'])->name('assets.edit');
    Route::put('/assets/{asset}', [Admin\AssetController::class, 'update'])->name('assets.update');
    Route::post('/assets/{asset}/transfer', [Admin\AssetController::class, 'transferOwner'])->name('assets.transfer')->middleware('super_admin');
    Route::delete('/assets/{asset}', [Admin\AssetController::class, 'destroy'])->name('assets.destroy')->middleware('super_admin');
    Route::get('/assets/{asset}', [Admin\AssetController::class, 'show'])->name('assets.show');

    // Users
    Route::get('/users', [Admin\UserController::class, 'index'])->name('users.index');
    Route::get('/users/{user}', [Admin\UserController::class, 'show'])->name('users.show');
    Route::post('/users/{user}/toggle-status', [Admin\UserController::class, 'toggleStatus'])->name('users.toggle-status');
    Route::post('/users/{user}/role', [Admin\UserController::class, 'updateRole'])->name('users.role');
    Route::post('/users/{user}/kyc/approve', [Admin\UserController::class, 'approveKyc'])->name('users.kyc.approve');
    Route::delete('/users/{user}', [Admin\UserController::class, 'destroy'])->name('users.destroy')->middleware('super_admin');

    // Verifications
    Route::get('/verifications', [Admin\VerificationController::class, 'index'])->name('verifications.index');
    Route::get('/verifications/{verification}', [Admin\VerificationController::class, 'show'])->name('verifications.show');
    Route::post('/verifications/{verification}/status', [Admin\VerificationController::class, 'updateStatus'])->name('verifications.status');
    Route::post('/verifications/{verification}/assign', [Admin\VerificationController::class, 'assign'])->name('verifications.assign');

    // Transfers
    Route::get('/transfers', [Admin\TransferController::class, 'index'])->name('transfers.index');
    Route::get('/transfers/{transfer}', [Admin\TransferController::class, 'show'])->name('transfers.show');
    Route::post('/transfers/{transfer}/approve', [Admin\TransferController::class, 'approve'])->name('transfers.approve');
    Route::post('/transfers/{transfer}/reject', [Admin\TransferController::class, 'reject'])->name('transfers.reject');

    // Roles (any admin)
    Route::get('/roles', [Admin\RoleController::class, 'index'])->name('roles.index');
    Route::get('/roles/create', [Admin\RoleController::class, 'create'])->name('roles.create');
    Route::post('/roles', [Admin\RoleController::class, 'store'])->name('roles.store');
    Route::get('/roles/{role}/edit', [Admin\RoleController::class, 'edit'])->name('roles.edit');
    Route::put('/roles/{role}', [Admin\RoleController::class, 'update'])->name('roles.update');
    Route::delete('/roles/{role}', [Admin\RoleController::class, 'destroy'])->name('roles.destroy');

    // KYC admin
    Route::get('/kyc',                          [KycController::class, 'adminIndex'])->name('kyc.index');
    Route::get('/kyc/{doc}/review',             [KycController::class, 'adminReview'])->name('kyc.review');
    Route::post('/kyc/{doc}/approve',           [KycController::class, 'adminApprove'])->name('kyc.approve');
    Route::post('/kyc/{doc}/reject',            [KycController::class, 'adminReject'])->name('kyc.reject');
    Route::post('/kyc/{doc}/set-status',        [KycController::class, 'adminSetStatus'])->name('kyc.set-status');
    Route::get('/kyc/{doc}/download',           [KycController::class, 'download'])->name('kyc.admin.download');
    Route::get('/kyc/{doc}/view',               [KycController::class, 'viewFile'])->name('kyc.admin.view');
    Route::post('/users/{user}/kyc/status',     [KycController::class, 'adminSetUserStatus'])->name('kyc.user.status');

    // Exports
    Route::get('/exports', [Admin\ExportController::class, 'index'])->name('exports.index');
    Route::get('/exports/users', [Admin\ExportController::class, 'exportUsers'])->name('exports.users')->middleware('throttle:10,60');
    Route::get('/exports/assets', [Admin\ExportController::class, 'exportAssets'])->name('exports.assets')->middleware('throttle:10,60');
    Route::get('/exports/verifications', [Admin\ExportController::class, 'exportVerifications'])->name('exports.verifications')->middleware('throttle:10,60');

    // Audit trail
    Route::get('/audit', [Admin\AuditController::class, 'index'])->name('audit.index');

    // Inspections (admin)
    Route::get('/inspections', [Admin\InspectionController::class, 'index'])->name('inspections.index');
    Route::get('/inspections/{schedule}', [Admin\InspectionController::class, 'show'])->name('inspections.show');
    Route::post('/inspections/{verification}/schedule', [Admin\InspectionController::class, 'schedule'])->name('inspections.schedule');

    // Corporate Accounts (admin)
    Route::get('/corporate', [Admin\CorporateController::class, 'index'])->name('corporate.index');
    Route::get('/corporate/{account}', [Admin\CorporateController::class, 'show'])->name('corporate.show');

    // Fraud alerts (admin)
    Route::get('/fraud', [Admin\FraudController::class, 'index'])->name('fraud.index');
    Route::get('/fraud/{alert}', [Admin\FraudController::class, 'show'])->name('fraud.show');
    Route::post('/fraud/{alert}/resolve', [Admin\FraudController::class, 'resolve'])->name('fraud.resolve');

    // Bank Transfers (manual wallet top-up verification)
    Route::get('/bank-transfers', [Admin\BankTransferController::class, 'index'])->name('bank-transfers.index');
    Route::get('/bank-transfers/{payment}/proof', [Admin\BankTransferController::class, 'proof'])->name('bank-transfers.proof');
    Route::post('/bank-transfers/{payment}/approve', [Admin\BankTransferController::class, 'approve'])->name('bank-transfers.approve');
    Route::post('/bank-transfers/{payment}/reject', [Admin\BankTransferController::class, 'reject'])->name('bank-transfers.reject');

    // Reports
    Route::get('/reports', [Admin\ExportController::class, 'index'])->name('reports.index');

    // Invoice generation (admin)
    Route::get('/invoices', [InvoiceController::class, 'index'])->name('invoices.index');
    Route::get('/invoices/create', [InvoiceController::class, 'create'])->name('invoices.create');
    Route::post('/invoices', [InvoiceController::class, 'generate'])->name('invoices.generate');
    Route::get('/invoices/{invoice}', [InvoiceController::class, 'show'])->name('invoices.show');

    // System — super admin only
    Route::middleware('super_admin')->group(function () {
        Route::get('/notifications/send', [Admin\NotificationBroadcastController::class, 'index'])->name('notifications.index');
        Route::post('/notifications/send', [Admin\NotificationBroadcastController::class, 'send'])->name('notifications.send');

        Route::get('/settings', [Admin\SettingsController::class, 'index'])->name('settings.index');
        Route::post('/settings', [Admin\SettingsController::class, 'update'])->name('settings.update');
        Route::post('/settings/general', [Admin\SettingsController::class, 'updateGeneral'])->name('settings.general');
        Route::post('/settings/payments', [Admin\SettingsController::class, 'updatePayments'])->name('settings.payments');
        Route::post('/settings/social', [Admin\SettingsController::class, 'updateSocialLogin'])->name('settings.social');
        Route::post('/settings/smtp', [Admin\SettingsController::class, 'updateSmtp'])->name('settings.smtp');

        Route::put('/plans/{plan}', [Admin\PlanController::class, 'update'])->name('plans.update');
        Route::post('/plans/{plan}/toggle', [Admin\PlanController::class, 'toggleActive'])->name('plans.toggle');

        Route::post('/settings/captcha', [Admin\SettingsController::class, 'updateCaptcha'])->name('settings.captcha');
    });
});
