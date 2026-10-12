<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class TwoFactorMiddleware
{
    public function handle(Request $request, Closure $next, string $mode = 'global'): Response
    {
        $user = auth()->user();

        if ($user && $user->two_factor_enabled && ! $request->session()->get('2fa_passed')) {
            return redirect()->route('two-factor.verify');
        }

        if ($mode === 'sensitive' && $user && ! $user->two_factor_enabled && ! $request->session()->get('sensitive_op_verified')) {
            return redirect()->route('sensitive-op.verify')
                ->with('intended', $request->fullUrl());
        }

        return $next($request);
    }
}
