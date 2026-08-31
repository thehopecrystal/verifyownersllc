<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * Require the authenticated user's KYC to be verified.
 * Returns a JSON 403 when the user has not completed identity verification.
 */
class KycMiddleware
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();

        if ($user && ! $user->isAdmin() && ! $user->isKycVerified()) {
            return response()->json([
                'message' => 'KYC verification required. Complete identity verification to access this section.',
                'code' => 'kyc_required',
            ], 403);
        }

        return $next($request);
    }
}
