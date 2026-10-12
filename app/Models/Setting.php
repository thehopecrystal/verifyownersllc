<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;

class Setting extends Model
{
    protected $fillable = ['key', 'value', 'group', 'type', 'is_public'];

    protected function casts(): array
    {
        return ['is_public' => 'boolean'];
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        return Cache::remember("setting_{$key}", 3600, function () use ($key, $default) {
            $setting = static::where('key', $key)->first();

            return $setting ? $setting->value : $default;
        });
    }

    public static function set(string $key, mixed $value, string $group = 'general'): void
    {
        static::updateOrCreate(['key' => $key], ['value' => $value, 'group' => $group]);
        Cache::forget("setting_{$key}");
    }

    /** Store a value encrypted at rest. */
    public static function setEncrypted(string $key, string $value, string $group = 'general'): void
    {
        static::updateOrCreate(['key' => $key], [
            'value' => Crypt::encryptString($value),
            'group' => $group,
        ]);
        Cache::forget("setting_enc_{$key}");
    }

    /** Retrieve and decrypt a value stored with setEncrypted(). Returns $default if missing or unreadable. */
    public static function getEncrypted(string $key, string $default = ''): string
    {
        return Cache::remember("setting_enc_{$key}", 3600, function () use ($key, $default) {
            $setting = static::where('key', $key)->first();
            if (! $setting || ! $setting->value) {
                return $default;
            }
            try {
                return Crypt::decryptString($setting->value);
            } catch (\Exception) {
                // Value was stored before encryption was added — return as-is (plaintext fallback)
                return $setting->value;
            }
        });
    }
}
