<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * JSON-friendly variant of SubscriptionRequiredMiddleware for API routes:
 * returns 402 (Payment Required) instead of redirecting to the pricing page.
 */
class ApiSubscriptionRequired
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        // Admins bypass; everyone else needs an active AND unexpired subscription
        if ($user && ! $user->isAdmin() && ! $user->hasActiveSubscription()) {
            return response()->json([
                'message' => 'An active subscription is required to access this endpoint.',
                'code' => 'subscription_required',
            ], 402);
        }

        return $next($request);
    }
}
