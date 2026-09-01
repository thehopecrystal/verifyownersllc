<?php

namespace App\Providers;

use App\Models\Setting;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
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
        Notification::extend('sms', fn () => $this->app->make(\App\Channels\SmsChannel::class));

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
                $fromName    = Setting::get('mail_from_name');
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
