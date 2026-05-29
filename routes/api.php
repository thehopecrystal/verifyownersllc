<?php

use App\Http\Controllers\Api\AssetController;
use App\Http\Controllers\Api\AuthController;
use Illuminate\Support\Facades\Route;

// ── Public: rate-limited certificate verification ─────────────────────────────
Route::get('/verify/{number}', function (string $number) {
    $certificate = \App\Models\Certificate::where('certificate_number', $number)
        ->with(['asset.owner', 'issuedBy'])
        ->first();

    if (!$certificate) {
        return response()->json(['valid' => false, 'message' => 'Certificate not found'], 404);
    }

    // Only return minimal public info — not full owner details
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
})->middleware('throttle:30,1')->name('api.verify');

// ── Public: asset verification by asset number ────────────────────────────────
Route::get('/assets/verify/{number}', [AssetController::class, 'verify'])
    ->middleware('throttle:30,1')
    ->name('api.assets.verify');

// ── Auth: token issuance ──────────────────────────────────────────────────────
Route::middleware('throttle:10,1')->group(function () {
    Route::post('/auth/login',  [AuthController::class, 'login'])->name('api.auth.login');
});

// ── Sanctum protected routes ──────────────────────────────────────────────────
Route::middleware(['auth:sanctum','throttle:60,1'])->group(function () {
    // Auth
    Route::post('/auth/logout', [AuthController::class, 'logout'])->name('api.auth.logout');
    Route::get('/auth/me',      [AuthController::class, 'me'])->name('api.auth.me');

    // Assets
    Route::get('/assets',          [AssetController::class, 'index'])->name('api.assets.index');
    Route::get('/assets/{asset}',  [AssetController::class, 'show'])->name('api.assets.show');
});
