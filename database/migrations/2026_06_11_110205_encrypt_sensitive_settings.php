<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private array $sensitiveKeys = [
        'paystack_secret_key',
        'flutterwave_secret_key',
        'stripe_secret',
        'google_client_secret',
        'facebook_client_secret',
        'mail_password',
    ];

    public function up(): void
    {
        foreach ($this->sensitiveKeys as $key) {
            $setting = DB::table('settings')->where('key', $key)->first();

            if (! $setting || ! $setting->value) {
                continue;
            }

            try {
                Crypt::decryptString($setting->value);

                continue; // Already encrypted
            } catch (Exception) {
                // Plaintext — encrypt it now
            }

            DB::table('settings')->where('key', $key)->update([
                'value' => Crypt::encryptString($setting->value),
            ]);
        }
    }

    public function down(): void
    {
        foreach ($this->sensitiveKeys as $key) {
            $setting = DB::table('settings')->where('key', $key)->first();

            if (! $setting || ! $setting->value) {
                continue;
            }

            try {
                $plaintext = Crypt::decryptString($setting->value);
                DB::table('settings')->where('key', $key)->update(['value' => $plaintext]);
            } catch (Exception) {
                // Not encrypted, nothing to do
            }
        }
    }
};
