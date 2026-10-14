<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\EscrowTransaction;
use App\Models\OwnershipTransferRequest;
use App\Models\Referral;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Models\UserSubscription;
use App\Notifications\WelcomeNotification;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Auth\Events\Registered;
use Illuminate\Auth\Events\Verified;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use PragmaRX\Google2FA\Google2FA;
use Tymon\JWTAuth\Exceptions\JWTException;
use Tymon\JWTAuth\Facades\JWTAuth;

class AuthController extends Controller
{
    /**
     * Authenticate a user and return a JWT token.
     */
    public function login(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
            'totp_code' => ['nullable', 'string', 'digits:6'],
            'recovery_code' => ['nullable', 'string', 'max:16'],
        ]);

        // Resolve the user explicitly by credentials. The previous
        // JWTAuth::attempt() + Auth::user() chain only worked by accident:
        // attempt() authenticates "once" on the DEFAULT guard (web), so
        // Auth::user() read the user back from the session guard — that has
        // nothing to do with the JWT guard the token is issued for, and it
        // returns null whenever the guards do not share state.
        $user = User::where('email', $validated['email'])->first();

        if (! $user || ! Hash::check($validated['password'], $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['The provided credentials are incorrect.'],
            ]);
        }

        if ($user->two_factor_enabled) {
            $totp = $validated['totp_code'] ?? null;
            $recovery = $validated['recovery_code'] ?? null;

            if ($totp === null && $recovery === null) {
                // No token has been minted yet — nothing to invalidate.
                return response()->json([
                    'two_factor_required' => true,
                    'message' => 'This account requires a two-factor authentication code.',
                ], 401);
            }

            if ($recovery !== null) {
                // One-time recovery code — consumed on successful use
                if (! $user->verifyAndConsumeRecoveryCode($recovery)) {
                    throw ValidationException::withMessages([
                        'recovery_code' => ['The recovery code is invalid or has already been used.'],
                    ]);
                }
            } elseif (! (new Google2FA)->verifyKey($user->two_factor_secret, $totp)) {
                throw ValidationException::withMessages([
                    'totp_code' => ['The two-factor authentication code is invalid.'],
                ]);
            }
        }

        $token = JWTAuth::fromUser($user);

        return response()->json([
            'token' => $token,
            'token_type' => 'Bearer',
            'user' => $this->formatUser($user),
        ]);
    }

    /**
     * Register a new account. Mirrors the web registration flow: referral
     * handling, welcome + verification emails, audit log and automatic
     * assignment of the free subscription plan.
     */
    public function register(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'min:3', 'max:30', 'unique:users,username', 'regex:/^[a-z0-9_]+$/'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
            'phone' => ['required', 'string', 'max:20', 'regex:/^[\\+]?[\\d\\s\\-\\(\\)]{7,20}$/'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'terms' => ['required', 'accepted'],
            'referral_code' => ['nullable', 'string', 'exists:users,referral_code'],
        ]);

        // Resolve referrer — guard against self-referral
        $referrer = null;
        if ($request->filled('referral_code')) {
            $referrer = User::where('referral_code', $request->referral_code)
                ->where('email', '!=', $request->email)
                ->first();
        }

        $user = new User([
            'name' => $validated['name'],
            'username' => $validated['username'],
            'email' => $validated['email'],
            'phone' => $validated['phone'],
            'password' => $validated['password'],
        ]);
        $user->referred_by = $referrer?->id;
        $user->save();

        if ($referrer) {
            Referral::create([
                'referrer_id' => $referrer->id,
                'referred_id' => $user->id,
                'code' => $validated['referral_code'],
                'status' => 'pending',
            ]);
            $referrer->increment('referral_count');
        }

        event(new Registered($user)); // sends the email-verification notification
        AuditLog::record('register_api', 'New user registered via API'.($referrer ? " via referral from {$referrer->name}" : ''));

        try {
            $user->notify(new WelcomeNotification);
        } catch (\Throwable) {
            // Never fail registration because of a notification issue
        }

        // Auto-assign the free plan so new users can start immediately
        $freePlan = SubscriptionPlan::where('is_active', true)
            ->where('price', 0)
            ->orderBy('sort_order')
            ->first();

        if ($freePlan) {
            UserSubscription::create([
                'user_id' => $user->id,
                'plan_id' => $freePlan->id,
                'status' => 'active',
                'starts_at' => now(),
                'ends_at' => now()->addDays($freePlan->duration_days),
            ]);
        }

        $token = JWTAuth::fromUser($user);

        return response()->json([
            'message' => 'Registration successful. A verification link has been sent to your email address.',
            'token' => $token,
            'token_type' => 'Bearer',
            'email_verification_required' => true,
            'user' => $this->formatUser($user),
        ], 201);
    }

    /**
     * Revoke the current token (logout).
     */
    public function logout(Request $request): JsonResponse
    {
        try {
            // parseToken() explicitly reads the bearer token from the request —
            // invalidate() then blacklists its jti so it can never be reused.
            JWTAuth::parseToken()->invalidate();
        } catch (JWTException $e) {
            // Token missing, already invalid or expired
        }

        return response()->json(['message' => 'Logged out successfully.']);
    }

    /**
     * Issue a fresh token and blacklist the current one.
     */
    public function refresh(): JsonResponse
    {
        try {
            // tymon/jwt-auth v2.x has a bug where refresh() produces a new token
            // with the same jti as the old one (causing the new token to be
            // immediately blacklisted). Workaround: disable the blacklist during
            // refresh, then manually blacklist the old token afterwards.
            $oldToken = JWTAuth::getToken();
            JWTAuth::manager()->setBlacklistEnabled(false);
            $token = JWTAuth::refresh();
            JWTAuth::manager()->setBlacklistEnabled(true);
            JWTAuth::setToken($oldToken)->invalidate();
        } catch (JWTException $e) {
            return response()->json(['message' => 'Token could not be refreshed.'], 401);
        }

        return response()->json([
            'token' => $token,
            'token_type' => 'Bearer',
        ]);
    }

    /**
     * Return the authenticated user's profile.
     */
    public function me(Request $request): JsonResponse
    {
        return response()->json($this->formatUser($request->user(), detailed: true));
    }

    /**
     * Delete the authenticated user's account.
     *
     * The deletion is a soft delete (admins can restore the account) and is
     * protected by requiring the current password. Accounts with an open
     * ownership transfer or escrow payment cannot be deleted — counterparties
     * must be protected. The current token is blacklisted on success, and the
     * soft-deleted user can no longer authenticate with any token.
     */
    public function deleteAccount(Request $request): JsonResponse
    {
        $user = $request->user();

        $request->validate(['password' => ['required', 'string']]);

        if (! Hash::check($request->password, $user->password)) {
            throw ValidationException::withMessages([
                'password' => ['The password you entered is incorrect.'],
            ]);
        }

        // Admin accounts are managed through the admin panel, not the API
        if ($user->isAdmin()) {
            return response()->json([
                'message' => 'Admin accounts cannot be deleted from the API.',
            ], 403);
        }

        // Protect counterparties: no deletion while a transfer or escrow is open
        $openTransfer = OwnershipTransferRequest::whereIn('status', ['draft', 'pending_confirmation', 'new_owner_confirmed', 'in_review'])
            ->where(function ($query) use ($user) {
                $query->where('current_owner_id', $user->id)
                    ->orWhere('new_owner_id', $user->id)
                    ->orWhere('new_owner_email', $user->email);
            })
            ->exists();

        $openEscrow = EscrowTransaction::whereIn('status', ['pending', 'funded', 'held', 'disputed'])
            ->where(function ($query) use ($user) {
                $query->where('payer_id', $user->id)->orWhere('payee_id', $user->id);
            })
            ->exists();

        if ($openTransfer || $openEscrow) {
            return response()->json([
                'message' => 'Your account cannot be deleted while an ownership transfer or escrow payment is still open. Cancel or resolve it first.',
            ], 409);
        }

        $user->delete(); // soft delete — restorable by admins

        AuditLog::record('account_deleted_api', 'User deleted their account via API', $user);

        try {
            // Blacklist the token that performed the deletion
            JWTAuth::parseToken()->invalidate();
        } catch (JWTException) {
            // Token already missing/invalid — nothing more to do
        }

        return response()->json([
            'message' => 'Your account has been deleted. You will no longer be able to sign in.',
        ]);
    }

    /**
     * Resend the email-verification notification.
     */
    public function resendVerificationEmail(Request $request): JsonResponse
    {
        $user = $request->user();

        if ($user->hasVerifiedEmail()) {
            return response()->json(['message' => 'Email address is already verified.'], 400);
        }

        $user->sendEmailVerificationNotification();

        return response()->json(['message' => 'Verification link sent. Please check your email address.']);
    }

    /**
     * Verify the authenticated user's email using the id/hash pair from the
     * verification email (mirrors Laravel's signed-URL verification).
     */
    public function verifyEmail(Request $request, int $id, string $hash): JsonResponse
    {
        $user = $request->user();

        if ($user->id !== $id) {
            return response()->json(['message' => 'This verification link does not belong to the authenticated user.'], 403);
        }

        if (! hash_equals(sha1($user->getEmailForVerification()), (string) $hash)) {
            return response()->json(['message' => 'Invalid verification link.'], 400);
        }

        if ($user->hasVerifiedEmail()) {
            return response()->json(['message' => 'Email address is already verified.']);
        }

        $user->markEmailAsVerified();
        event(new Verified($user));

        return response()->json(['message' => 'Email address verified successfully.']);
    }

    /**
     * Send a password-reset link.
     */
    public function forgotPassword(Request $request): JsonResponse
    {
        $request->validate(['email' => ['required', 'email']]);

        // Always return 200 with a generic message to avoid account enumeration.
        // A mail-transport failure must not bubble up as a 500 either — that
        // would reveal that the address exists (unknown emails never mail).
        try {
            Password::sendResetLink($request->only('email'));
        } catch (Throwable $e) {
            Log::error('API password-reset link dispatch failed: '.$e->getMessage());
        }

        AuditLog::record('password_reset_link_requested_api', "Password reset link requested via API for {$request->email}");

        return response()->json(['message' => 'If that email is registered, a reset link has been sent.']);
    }

    /**
     * Reset the password with the token from the reset email.
     */
    public function resetPassword(Request $request): JsonResponse
    {
        $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password) {
                $user->forceFill([
                    'password' => Hash::make($password),
                    'remember_token' => Str::random(60),
                ])->save();

                event(new PasswordReset($user));
                AuditLog::record('password_reset_api', "Password reset completed via API for {$user->email}", $user);
            }
        );

        if ($status !== Password::PASSWORD_RESET) {
            AuditLog::record('password_reset_failed_api', "Password reset failed via API for {$request->email} ({$status})");

            // One generic message for every failure reason (unknown email,
            // invalid/expired token, throttled) so this endpoint cannot be
            // used to enumerate registered addresses.
            return response()->json(['message' => 'Unable to reset the password. The reset link is invalid or has expired.'], 422);
        }

        return response()->json(['message' => 'Password has been reset successfully. You can now sign in.']);
    }

    /**
     * Start 2FA enrolment: returns the secret + QR code, cached for 15 minutes.
     */
    public function twoFactorSetup(Request $request): JsonResponse
    {
        $user = $request->user();
        $google2fa = new Google2FA;

        if ($user->two_factor_enabled) {
            return response()->json(['message' => 'Two-factor authentication is already enabled.'], 400);
        }

        $secret = $google2fa->generateSecretKey();
        Cache::put("2fa_setup:{$user->id}", $secret, now()->addMinutes(15));

        $qrCodeUrl = $google2fa->getQRCodeUrl(config('app.name'), $user->email, $secret);

        $renderer = new ImageRenderer(new RendererStyle(200), new SvgImageBackEnd);
        $writer = new Writer($renderer);
        $qrCodeSvg = base64_encode($writer->writeString($qrCodeUrl));

        return response()->json([
            'secret' => $secret,
            'otpauth_url' => $qrCodeUrl,
            'qr_code_svg' => $qrCodeSvg,
            'expires_in' => 900,
            'message' => 'Scan the QR code with your authenticator app, then confirm with a 6-digit code.',
        ]);
    }

    /**
     * Confirm and enable 2FA with a 6-digit code.
     */
    public function twoFactorEnable(Request $request): JsonResponse
    {
        $request->validate(['code' => ['required', 'string', 'digits:6']]);

        $user = $request->user();
        $secret = Cache::get("2fa_setup:{$user->id}");

        if (! $secret) {
            return response()->json(['message' => 'Setup session expired. Call the setup endpoint again.'], 400);
        }

        if (! (new Google2FA)->verifyKey($secret, $request->code)) {
            throw ValidationException::withMessages([
                'code' => ['The verification code is incorrect. Please check your authenticator app.'],
            ]);
        }

        DB::table('users')->where('id', $user->id)->update([
            'two_factor_secret' => $secret,
            'two_factor_enabled' => true,
        ]);

        Cache::forget("2fa_setup:{$user->id}");
        AuditLog::record('two_factor_enabled_api', 'Two-factor authentication enabled via API');

        // One-time display of recovery codes for when the device is lost
        $codes = $user->generateRecoveryCodes();

        return response()->json([
            'message' => 'Two-factor authentication has been enabled.',
            'recovery_codes' => $codes,
        ]);
    }

    /**
     * Regenerate 2FA recovery codes (password required). Any previously
     * issued codes stop working immediately.
     */
    public function twoFactorRegenerateCodes(Request $request): JsonResponse
    {
        $request->validate(['password' => ['required', 'string']]);

        $user = $request->user();

        if (! $user->two_factor_enabled) {
            return response()->json(['message' => 'Enable two-factor authentication first.'], 400);
        }

        if (! Hash::check($request->password, $user->password)) {
            throw ValidationException::withMessages([
                'password' => ['The password you entered is incorrect.'],
            ]);
        }

        $codes = $user->generateRecoveryCodes();
        AuditLog::record('two_factor_recovery_codes_regenerated', '2FA recovery codes regenerated via API');

        return response()->json([
            'message' => 'New recovery codes generated. Old codes no longer work.',
            'recovery_codes' => $codes,
        ]);
    }

    /**
     * Disable 2FA (password required).
     */
    public function twoFactorDisable(Request $request): JsonResponse
    {
        $request->validate(['password' => ['required', 'string']]);

        $user = $request->user();

        if (! Hash::check($request->password, $user->password)) {
            throw ValidationException::withMessages([
                'password' => ['The password you entered is incorrect.'],
            ]);
        }

        $user->forceFill([
            'two_factor_enabled' => false,
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
        ])->save();

        AuditLog::record('two_factor_disabled_api', 'Two-factor authentication disabled via API');

        return response()->json(['message' => 'Two-factor authentication has been disabled.']);
    }

    private function formatUser(User $user, bool $detailed = false): array
    {
        $data = [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role,
            'kyc_status' => $user->kyc_status,
            'avatar_url' => $user->avatar_url,
            'email_verified' => ! is_null($user->email_verified_at),
            'two_factor_enabled' => (bool) $user->two_factor_enabled,
        ];

        if ($detailed) {
            $data['username'] = $user->username;
            $data['phone'] = $user->phone;
            $data['wallet_balance'] = (float) $user->wallet_balance;
            $data['referral_code'] = $user->referral_code;
            $data['two_factor_enabled'] = (bool) $user->two_factor_enabled;
            $data['two_factor_recovery_codes_remaining'] = $user->two_factor_enabled
                ? $user->recoveryCodesRemaining()
                : 0;
            $data['created_at'] = $user->created_at?->toISOString();
        }

        return $data;
    }
}
