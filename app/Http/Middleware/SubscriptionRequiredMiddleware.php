<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SubscriptionRequiredMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = auth()->user();

        // Admins bypass; everyone else needs an active AND unexpired subscription
        if ($user && ! $user->isAdmin() && ! $user->hasActiveSubscription()) {
            return redirect()->route('pricing')
                ->with('warning', 'A subscription is required to access this area. Please choose a plan.');
        }

        return $next($request);
    }
}
