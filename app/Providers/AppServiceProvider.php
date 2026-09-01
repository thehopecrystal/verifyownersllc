<?php

namespace App\Providers;

use App\Channels\SmsChannel;
use App\Models\Setting;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        if (app()->isProduction() && ! config('session.secure')) {
            Log::warning('SESSION_SECURE_COOKIE is not enabled in production. Session cookies will be transmitted over HTTP.');
        }

        // Register the 'sms' notification channel (delivered via SmsService)
        Notification::extend('sms', fn () => $this->app->make(SmsChannel::class));

        // Named rate limiters. Route-level `throttle:x` middleware nested
        // inside a group-level `throttle:60,1` shares the same anonymous
        // counter, so every hit is double-counted and the inner limit trips
        // far too early. Named limiters keep independent counters.
        RateLimiter::for('report-stolen', fn (Request $r) => Limit::perHour(3)->by($r->user()?->id ?: $r->ip()));
        RateLimiter::for('escrow-dispute', fn (Request $r) => Limit::perHour(3)->by($r->user()?->id ?: $r->ip()));
        RateLimiter::for('certificate-search', fn (Request $r) => Limit::perMinute(30)->by($r->user()?->id ?: $r->ip()));

        // Load SMTP configuration from the database settings panel if available.
        // Falls back to .env values if the DB is unavailable or unconfigured.
        try {
            $host = Setting::get('mail_host');
            if ($host) {
                Config::set('mail.default', 'smtp');
                Config::set('mail.mailers.smtp.host', $host);
                Config::set('mail.mailers.smtp.port', (int) Setting::get('mail_port', 587));
                Config::set('mail.mailers.smtp.username', Setting::get('mail_username'));
                Config::set('mail.mailers.smtp.password', Setting::getEncrypted('mail_password'));
                Config::set('mail.mailers.smtp.encryption', Setting::get('mail_encryption', 'tls'));

                $fromAddress = Setting::get('mail_from_address');
                $fromName = Setting::get('mail_from_name');
                if ($fromAddress) {
                    Config::set('mail.from.address', $fromAddress);
                    Config::set('mail.from.name', $fromName ?: config('app.name'));
                }
            }
        } catch (\Exception) {
            // DB not yet migrated or unavailable — fall back to .env config silently
        }
    }
}
