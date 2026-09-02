<?php

use App\Http\Middleware\ActiveUserMiddleware;
use App\Http\Middleware\AdminMiddleware;
use App\Http\Middleware\ApiSubscriptionRequired;
use App\Http\Middleware\KycMiddleware;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\SubscriptionRequiredMiddleware;
use App\Http\Middleware\SuperAdminMiddleware;
use App\Http\Middleware\TwoFactorMiddleware;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withSchedule(function (Schedule $schedule): void {
        $schedule->command('reports:weekly')->weeklyOn(1, '8:00');
    })
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'admin' => AdminMiddleware::class,
            'super_admin' => SuperAdminMiddleware::class,
            'active_user' => ActiveUserMiddleware::class,
            'two_factor' => TwoFactorMiddleware::class,
            'subscription_required' => SubscriptionRequiredMiddleware::class,
            'subscription.api' => ApiSubscriptionRequired::class,
            'kyc' => KycMiddleware::class,
        ]);

        // Paystack cannot provide a CSRF token — exempt the webhook
        $middleware->validateCsrfTokens(except: [
            '*paystack/webhook', // also matches sub-folder deployments
        ]);

        $middleware->web(append: [
            SecurityHeaders::class,
            ActiveUserMiddleware::class,
        ]);

        $middleware->api(append: [
            ActiveUserMiddleware::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Force JSON responses for any request whose path starts with /api/.
        // Without this, a 404 on an unknown /api/* route (or any unhandled
        // exception inside an API controller) falls through to the HTML
        // error view because the client did not send an Accept header.
        $exceptions->shouldRenderJsonWhen(function (Request $request, \Throwable $e): bool {
            return $request->is('api/*') || $request->expectsJson();
        });
    })->create();
