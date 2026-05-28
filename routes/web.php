<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\AssetController;
use App\Http\Controllers\PublicController;
use App\Http\Controllers\Auth\EmailVerificationController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\CertificateController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\OwnershipTransferController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReferralController;
use App\Http\Controllers\VerificationController;
use Illuminate\Support\Facades\Route;

// ── Public / marketing pages ─────────────────────────────────────────────────
Route::get('/',              [PublicController::class, 'home'])->name('home');
Route::get('/about',         [PublicController::class, 'about'])->name('about');
Route::get('/how-it-works',  [PublicController::class, 'howItWorks'])->name('how-it-works');
Route::get('/pricing',       [PublicController::class, 'pricing'])->name('pricing');
Route::get('/faq',           [PublicController::class, 'faq'])->name('faq');
Route::get('/contact',       [PublicController::class, 'contact'])->name('contact');
Route::post('/contact',      [PublicController::class, 'contactSubmit'])->name('contact.submit');

// ── Legal pages ──────────────────────────────────────────────────────────────
Route::get('/legal/privacy', [PublicController::class, 'privacy'])->name('legal.privacy');
Route::get('/legal/terms',   [PublicController::class, 'terms'])->name('legal.terms');
Route::get('/legal/refund',  [PublicController::class, 'refund'])->name('legal.refund');

// Certificate verify (rate-limited to prevent enumeration)
Route::get('/verify/{number}', [CertificateController::class, 'verify'])
    ->middleware('throttle:30,1')->name('certificates.verify');

// Transfer confirmation — GET shows review page, POST submits confirmation
Route::get('/transfer/confirm/{token}',  [OwnershipTransferController::class, 'showConfirm'])->name('transfers.confirm');
Route::post('/transfer/confirm/{token}', [OwnershipTransferController::class, 'confirm'])->name('transfers.confirm.post')
    ->middleware('throttle:5,1');

// Auth routes (guests only)
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'showForm'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->middleware('throttle:10,1');
    Route::get('/register', [RegisterController::class, 'showForm'])->name('register');
    Route::post('/register', [RegisterController::class, 'register'])->middleware('throttle:5,1');
    Route::get('/forgot-password', [PasswordResetController::class, 'showForgotForm'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'sendResetLink'])->name('password.email')->middleware('throttle:5,1');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'showResetForm'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'reset'])->name('password.update');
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
    Route::middleware(['verified'])->group(function () {
        // Dashboard
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

        // Referrals
        Route::get('/referrals', [ReferralController::class, 'index'])->name('referrals.index');

        // Profile
        Route::get('/profile', [ProfileController::class, 'show'])->name('profile');
        Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
        Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');

        // Assets
        Route::get('/assets', [AssetController::class, 'index'])->name('assets.index');
        Route::get('/assets/create', [AssetController::class, 'create'])->name('assets.create');
        Route::get('/assets/{asset}', [AssetController::class, 'show'])->name('assets.show');
        Route::post('/assets/land', [AssetController::class, 'storeLand'])->name('assets.store.land');
        Route::post('/assets/vehicle', [AssetController::class, 'storeVehicle'])->name('assets.store.vehicle');
        Route::post('/assets/electronics', [AssetController::class, 'storeElectronics'])->name('assets.store.electronics');
        Route::post('/assets/{asset}/submit-verification', [AssetController::class, 'submitForVerification'])->name('assets.submit');

        // Stolen / Found reporting
        Route::post('/assets/{asset}/report-stolen', [\App\Http\Controllers\StolenReportController::class, 'store'])->name('assets.report-stolen');
        Route::post('/assets/{asset}/mark-found',    [\App\Http\Controllers\StolenReportController::class, 'markFound'])->name('assets.mark-found');

        // Verifications
        Route::get('/verifications', [VerificationController::class, 'index'])->name('verifications.index');
        Route::get('/verifications/{verification}', [VerificationController::class, 'show'])->name('verifications.show');

        // Ownership Transfers
        Route::get('/transfers', [OwnershipTransferController::class, 'index'])->name('transfers.index');
        Route::get('/transfers/create/{asset}', [OwnershipTransferController::class, 'create'])->name('transfers.create');
        Route::post('/transfers/{asset}', [OwnershipTransferController::class, 'store'])->name('transfers.store');
        Route::get('/transfers/{transfer}', [OwnershipTransferController::class, 'show'])->name('transfers.show');
        Route::post('/transfers/{transfer}/cancel', [OwnershipTransferController::class, 'cancel'])->name('transfers.cancel');

        // Documents
        Route::post('/documents/upload', [DocumentController::class, 'upload'])->name('documents.upload');
        Route::get('/documents/{document}/download', [DocumentController::class, 'download'])->name('documents.download');
        Route::delete('/documents/{document}', [DocumentController::class, 'destroy'])->name('documents.destroy');

        // Certificates
        Route::get('/certificates/{certificate}', [CertificateController::class, 'show'])->name('certificates.show');
    });
});

// Admin routes
Route::middleware(['auth', 'verified', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', [Admin\DashboardController::class, 'index'])->name('dashboard');

    // Users
    Route::get('/users', [Admin\UserController::class, 'index'])->name('users.index');
    Route::get('/users/{user}', [Admin\UserController::class, 'show'])->name('users.show');
    Route::post('/users/{user}/toggle-status', [Admin\UserController::class, 'toggleStatus'])->name('users.toggle-status');
    Route::post('/users/{user}/role', [Admin\UserController::class, 'updateRole'])->name('users.role');
    Route::post('/users/{user}/kyc/approve', [Admin\UserController::class, 'approveKyc'])->name('users.kyc.approve');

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

    // Settings (super admin only)
    Route::middleware('super_admin')->group(function () {
        Route::get('/settings', [Admin\SettingsController::class, 'index'])->name('settings.index');
        Route::post('/settings', [Admin\SettingsController::class, 'update'])->name('settings.update');
        Route::post('/settings/general', [Admin\SettingsController::class, 'updateGeneral'])->name('settings.general');
        Route::post('/settings/payments', [Admin\SettingsController::class, 'updatePayments'])->name('settings.payments');
        Route::post('/settings/social', [Admin\SettingsController::class, 'updateSocialLogin'])->name('settings.social');
        Route::post('/settings/smtp', [Admin\SettingsController::class, 'updateSmtp'])->name('settings.smtp');
        // Pricing plan management
        Route::put('/plans/{plan}', [Admin\PlanController::class, 'update'])->name('plans.update');
        Route::post('/plans/{plan}/toggle', [Admin\PlanController::class, 'toggleActive'])->name('plans.toggle');
    });
});
