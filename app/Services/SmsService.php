<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Outbound SMS delivery. Currently supports Termii (termii.com) — a
 * Nigeria-first provider well suited to the platform's market.
 *
 * Configuration lives in the admin settings panel (group 'sms'), following
 * the same pattern as SMTP and captcha settings:
 *   - sms_provider:      'none' | 'termii'
 *   - termii_api_key:    stored encrypted via Setting::setEncrypted()
 *   - termii_sender_id:  registered sender ID (max 11 chars)
 *
 * When no provider is configured the service is a graceful no-op: sends are
 * skipped and logged so the rest of the app never breaks on missing config.
 */
class SmsService
{
    private const TERMII_ENDPOINT = 'https://api.termii.com/api/sms/send';

    public function provider(): string
    {
        return Setting::get('sms_provider', 'none') ?? 'none';
    }

    public function isEnabled(): bool
    {
        return $this->provider() === 'termii' && Setting::getEncrypted('termii_api_key') !== '';
    }

    /**
     * Send a text message. Returns true only when the provider accepted it.
     * Never throws — SMS is best-effort and must not break the request or
     * queued job that triggered it.
     */
    public function send(string $phone, string $message): bool
    {
        if (! $this->isEnabled()) {
            Log::info('SMS skipped — no provider configured', ['to' => $this->maskPhone($phone)]);

            return false;
        }

        try {
            $response = Http::asForm()->timeout(10)->post(self::TERMII_ENDPOINT, [
                'api_key' => Setting::getEncrypted('termii_api_key'),
                'to'      => $phone,
                'from'    => Setting::get('termii_sender_id', config('app.name')),
                'sms'     => $message,
                'type'    => 'plain',
                'channel' => 'generic',
            ]);

            if (! $response->successful()) {
                Log::error('SMS delivery failed', [
                    'provider' => 'termii',
                    'status'   => $response->status(),
                    'to'       => $this->maskPhone($phone),
                ]);

                return false;
            }

            Log::info('SMS sent', ['provider' => 'termii', 'to' => $this->maskPhone($phone)]);

            return true;
        } catch (\Throwable $e) {
            Log::error('SMS delivery threw an exception', [
                'provider' => 'termii',
                'to'       => $this->maskPhone($phone),
                'error'    => $e->getMessage(),
            ]);

            return false;
        }
    }

    /** Never log full phone numbers. */
    private function maskPhone(string $phone): string
    {
        $len = strlen($phone);

        return $len <= 4
            ? str_repeat('*', $len)
            : substr($phone, 0, 3).str_repeat('*', max(0, $len - 6)).substr($phone, -3);
    }
}
