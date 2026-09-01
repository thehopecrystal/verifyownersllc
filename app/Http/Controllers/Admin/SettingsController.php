<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function index(): View
    {
        return view('admin.settings.index');
    }

    public function updateGeneral(Request $request): RedirectResponse
    {
        $request->validate([
            'app_name' => ['nullable', 'string', 'max:100'],
            'app_description' => ['nullable', 'string', 'max:500'],
            'app_email' => ['nullable', 'email'],
            'app_phone' => ['nullable', 'string', 'max:30'],
            'app_address' => ['nullable', 'string', 'max:300'],
            'certificate_search_fee' => ['nullable', 'numeric', 'min:0', 'max:100000'],
        ]);

        foreach (['app_name', 'app_description', 'app_email', 'app_phone', 'app_address'] as $key) {
            Setting::set($key, $request->input($key, ''), 'general');
        }

        if ($request->has('certificate_search_fee')) {
            Setting::set('certificate_search_fee', (string) $request->input('certificate_search_fee', 500), 'general');
        }
        Setting::set('maintenance_mode', $request->boolean('maintenance_mode') ? '1' : '0', 'general');

        if ($request->hasFile('logo')) {
            $request->validate(['logo' => ['image', 'max:2048', 'mimes:png,jpg,jpeg,gif']]);
            $path = $request->file('logo')->store('settings', 'public');
            Setting::set('app_logo', $path, 'general');
        }

        if ($request->hasFile('favicon')) {
            $request->validate(['favicon' => ['image', 'max:512', 'mimes:png,ico,jpg']]);
            $path = $request->file('favicon')->store('settings', 'public');
            Setting::set('app_favicon', $path, 'general');
        }

        // Social media links — validate as https:// URLs to block javascript: URIs
        $request->validate([
            'social_facebook' => ['nullable', 'url', 'max:500'],
            'social_twitter' => ['nullable', 'url', 'max:500'],
            'social_instagram' => ['nullable', 'url', 'max:500'],
            'social_linkedin' => ['nullable', 'url', 'max:500'],
            'social_youtube' => ['nullable', 'url', 'max:500'],
            'social_whatsapp' => ['nullable', 'url', 'max:500'],
        ]);
        foreach (['social_facebook', 'social_twitter', 'social_instagram', 'social_linkedin', 'social_youtube', 'social_whatsapp'] as $key) {
            Setting::set($key, $request->input($key, ''), 'social');
        }

        AuditLog::record('settings_updated', 'General settings updated');

        return back()->with('success', 'General settings saved.');
    }

    public function updatePayments(Request $request): RedirectResponse
    {
        $request->validate([
            'paystack_public_key' => ['nullable', 'string', 'max:255'],
            'paystack_secret_key' => ['nullable', 'string', 'max:255'],
            'flutterwave_public_key' => ['nullable', 'string', 'max:255'],
            'flutterwave_secret_key' => ['nullable', 'string', 'max:255'],
            'stripe_key' => ['nullable', 'string', 'max:255'],
            'stripe_secret' => ['nullable', 'string', 'max:255'],
            'bank_name' => ['nullable', 'string', 'max:100'],
            'bank_account_number' => ['nullable', 'digits_between:10,12'],
            'bank_account_name' => ['nullable', 'string', 'max:150'],
            'bank_transfer_instructions' => ['nullable', 'string', 'max:500'],
        ]);

        $secretKeys = ['paystack_secret_key', 'flutterwave_secret_key', 'stripe_secret'];

        foreach (['paystack', 'flutterwave', 'stripe'] as $gw) {
            $enabled = $request->boolean("{$gw}_enabled");
            Setting::set("{$gw}_enabled", $enabled ? '1' : '0', 'payment');
            if ($enabled) {
                // Public keys are not sensitive
                foreach (["{$gw}_public_key"] as $key) {
                    if ($request->filled($key)) {
                        Setting::set($key, $request->input($key), 'payment');
                    }
                }
                // Secret keys encrypted at rest
                foreach (["{$gw}_secret_key"] as $key) {
                    if ($request->filled($key)) {
                        Setting::setEncrypted($key, $request->input($key), 'payment');
                    }
                }
                if ($gw === 'stripe') {
                    if ($request->filled('stripe_key')) {
                        Setting::set('stripe_key', $request->input('stripe_key'), 'payment');
                    }
                    if ($request->filled('stripe_secret')) {
                        Setting::setEncrypted('stripe_secret', $request->input('stripe_secret'), 'payment');
                    }
                }
            }
        }
        // Bank transfer
        $btEnabled = $request->boolean('bank_transfer_enabled');
        Setting::set('bank_transfer_enabled', $btEnabled ? '1' : '0', 'payment');
        foreach (['bank_name', 'bank_account_number', 'bank_account_name', 'bank_transfer_instructions'] as $key) {
            if ($request->filled($key)) {
                Setting::set($key, $request->input($key), 'payment');
            }
        }

        AuditLog::record('settings_updated', 'Payment gateway settings updated');

        return back()->with('success', 'Payment settings saved.')->with('active_tab', 'payments');
    }

    public function updateSmtp(Request $request): RedirectResponse
    {
        $request->validate([
            'mail_host' => ['required', 'string', 'max:255'],
            'mail_port' => ['required', 'integer', 'between:1,65535'],
            'mail_username' => ['nullable', 'string', 'max:255'],
            'mail_from_address' => ['required', 'email', 'max:255'],
            'mail_from_name' => ['required', 'string', 'max:100'],
        ]);
        foreach (['mail_host', 'mail_port', 'mail_username', 'mail_encryption', 'mail_from_address', 'mail_from_name'] as $key) {
            Setting::set($key, $request->input($key, ''), 'smtp');
        }
        if ($request->filled('mail_password')) {
            Setting::setEncrypted('mail_password', $request->input('mail_password'), 'smtp');
        }
        AuditLog::record('settings_updated', 'SMTP settings updated');

        return back()->with('success', 'SMTP settings saved.')->with('active_tab', 'smtp');
    }

    public function updateCaptcha(Request $request): RedirectResponse
    {
        $request->validate([
            'captcha_driver' => ['required', 'in:none,hcaptcha,recaptcha'],
            'hcaptcha_site_key' => ['nullable', 'string', 'max:200'],
            'hcaptcha_secret_key' => ['nullable', 'string', 'max:200'],
            'recaptcha_site_key' => ['nullable', 'string', 'max:200'],
            'recaptcha_secret_key' => ['nullable', 'string', 'max:200'],
        ]);

        $driver = $request->input('captcha_driver', 'none');
        Setting::set('captcha_driver', $driver, 'security');

        if ($request->filled('hcaptcha_site_key')) {
            Setting::set('hcaptcha_site_key', $request->input('hcaptcha_site_key'), 'security');
        }
        if ($request->filled('hcaptcha_secret_key')) {
            Setting::setEncrypted('hcaptcha_secret_key', $request->input('hcaptcha_secret_key'), 'security');
        }
        if ($request->filled('recaptcha_site_key')) {
            Setting::set('recaptcha_site_key', $request->input('recaptcha_site_key'), 'security');
        }
        if ($request->filled('recaptcha_secret_key')) {
            Setting::setEncrypted('recaptcha_secret_key', $request->input('recaptcha_secret_key'), 'security');
        }

        AuditLog::record('settings_updated', "Captcha settings updated. Driver: {$driver}");

        return back()->with('success', 'Captcha settings saved.')->with('active_tab', 'captcha');
    }

    /** SMS provider configuration (Termii). */
    public function updateSms(Request $request): RedirectResponse
    {
        $request->validate([
            'sms_provider' => ['required', 'in:none,termii'],
            'termii_sender_id' => ['nullable', 'string', 'max:11', 'regex:/^[A-Za-z0-9_\\- ]+$/'],
            'termii_api_key' => ['nullable', 'string', 'max:200'],
        ]);

        $provider = $request->input('sms_provider', 'none');
        Setting::set('sms_provider', $provider, 'sms');

        if ($request->filled('termii_sender_id')) {
            Setting::set('termii_sender_id', $request->input('termii_sender_id'), 'sms');
        }
        if ($request->filled('termii_api_key')) {
            Setting::setEncrypted('termii_api_key', $request->input('termii_api_key'), 'sms');
        }

        AuditLog::record('settings_updated', "SMS settings updated. Provider: {$provider}");

        return back()->with('success', 'SMS settings saved.')->with('active_tab', 'sms');
    }

    // Legacy aliases kept for existing routes
    public function update(Request $request): RedirectResponse
    {
        return $this->updateGeneral($request);
    }

    public function smtpUpdate(Request $request): RedirectResponse
    {
        return $this->updateSmtp($request);
    }
}
