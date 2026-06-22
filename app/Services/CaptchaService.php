<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class CaptchaService
{
    public function driver(): string
    {
        return Setting::get('captcha_driver', 'none') ?? 'none';
    }

    public function isEnabled(): bool
    {
        return $this->driver() !== 'none';
    }

    public function siteKey(): ?string
    {
        return match ($this->driver()) {
            'hcaptcha'  => Setting::get('hcaptcha_site_key'),
            'recaptcha' => Setting::get('recaptcha_site_key'),
            default     => null,
        };
    }

    public function verify(Request $request): bool
    {
        $driver = $this->driver();

        if ($driver === 'none') {
            return true;
        }

        $tokenField = $driver === 'hcaptcha' ? 'h-captcha-response' : 'g-recaptcha-response';
        $token = $request->input($tokenField);

        if (!$token) {
            return false;
        }

        $cacheKey = 'captcha_seen:' . hash('sha256', $token);

        if (Cache::has($cacheKey)) {
            return false;
        }

        try {
            if ($driver === 'hcaptcha') {
                $secret = Setting::getEncrypted('hcaptcha_secret_key');
                $response = Http::asForm()->timeout(10)->post('https://hcaptcha.com/siteverify', [
                    'secret'   => $secret,
                    'response' => $token,
                    'remoteip' => $request->ip(),
                ]);
                $success = $response->successful() && $response->json('success') === true;
                if ($success) {
                    Cache::put($cacheKey, 1, now()->addMinutes(5));
                }
                return $success;
            }

            if ($driver === 'recaptcha') {
                $secret = Setting::getEncrypted('recaptcha_secret_key');
                $response = Http::asForm()->timeout(10)->post('https://www.google.com/recaptcha/api/siteverify', [
                    'secret'   => $secret,
                    'response' => $token,
                    'remoteip' => $request->ip(),
                ]);
                $success = $response->successful() && $response->json('success') === true;
                if ($success) {
                    Cache::put($cacheKey, 1, now()->addMinutes(5));
                }
                return $success;
            }
        } catch (\Exception $e) {
            Log::warning('Captcha provider unreachable: ' . $e->getMessage());
            if (config('app.captcha_fail_open', false)) {
                Log::warning('captcha_fail_open is enabled — allowing request through despite provider outage');
                return true;
            }
            return false;
        }

        return false;
    }
}
