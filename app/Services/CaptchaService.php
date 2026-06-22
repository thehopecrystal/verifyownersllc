<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Http\Request;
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

        try {
            if ($driver === 'hcaptcha') {
                $secret = Setting::getEncrypted('hcaptcha_secret_key');
                $response = Http::asForm()->timeout(10)->post('https://hcaptcha.com/siteverify', [
                    'secret'   => $secret,
                    'response' => $token,
                    'remoteip' => $request->ip(),
                ]);
                return $response->successful() && $response->json('success') === true;
            }

            if ($driver === 'recaptcha') {
                $secret = Setting::getEncrypted('recaptcha_secret_key');
                $response = Http::asForm()->timeout(10)->post('https://www.google.com/recaptcha/api/siteverify', [
                    'secret'   => $secret,
                    'response' => $token,
                    'remoteip' => $request->ip(),
                ]);
                return $response->successful() && $response->json('success') === true;
            }
        } catch (\Exception $e) {
            Log::warning('Captcha verification error: ' . $e->getMessage());
            return false;
        }

        return false;
    }
}
