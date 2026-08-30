<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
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
        ]);

        // Attempt to authenticate with JWT
        $credentials = $request->only('email', 'password');

        if (! JWTAuth::attempt($credentials)) {
            throw ValidationException::withMessages([
                'email' => ['The provided credentials are incorrect.'],
            ]);
        }

        $user = Auth::user();

        if ($user->two_factor_enabled) {
            if (empty($validated['totp_code'])) {
                JWTAuth::invalidate(JWTAuth::getToken());

                return response()->json([
                    'two_factor_required' => true,
                    'message' => 'This account requires a two-factor authentication code.',
                ], 401);
            }

            $valid = (new Google2FA)->verifyKey($user->two_factor_secret, $validated['totp_code']);

            if (! $valid) {
                JWTAuth::invalidate(JWTAuth::getToken());
                throw ValidationException::withMessages([
                    'totp_code' => ['The two-factor authentication code is invalid.'],
                ]);
            }
        }

        // Get or refresh token
        $token = JWTAuth::fromUser($user);

        return response()->json([
            'token' => $token,
            'token_type' => 'Bearer',
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
                'kyc_status' => $user->kyc_status,
                'avatar_url' => $user->avatar_url,
            ],
        ]);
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
     * Return the authenticated user's profile.
     */
    public function me(Request $request): JsonResponse
    {
        $user = $request->user();

        return response()->json([
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'phone' => $user->phone,
            'role' => $user->role,
            'kyc_status' => $user->kyc_status,
            'wallet_balance' => $user->wallet_balance,
            'avatar_url' => $user->avatar_url,
            'referral_code' => $user->referral_code,
            'email_verified' => ! is_null($user->email_verified_at),
            'two_factor_enabled' => $user->two_factor_enabled,
            'created_at' => $user->created_at->toISOString(),
        ]);
    }
}
