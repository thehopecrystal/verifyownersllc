<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Log;

trait RedirectsToPaystack
{
    protected function paystackRedirect(?string $authUrl, string $fallbackRoute): RedirectResponse
    {
        if (! $authUrl || ! preg_match('#^https://(checkout|standard)\.paystack\.co/#i', $authUrl)) {
            Log::error('Paystack returned an invalid authorization_url', ['url' => $authUrl]);

            return redirect()->route($fallbackRoute)
                ->with('error', 'Payment gateway returned an invalid URL. Please contact support.');
        }

        return redirect()->away($authUrl);
    }
}
