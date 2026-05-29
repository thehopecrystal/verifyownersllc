<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NotificationPreference extends Model
{
    protected $fillable = [
        'user_id', 'notification_type', 'email_enabled', 'sms_enabled', 'in_app_enabled',
    ];

    protected function casts(): array
    {
        return [
            'email_enabled'  => 'boolean',
            'sms_enabled'    => 'boolean',
            'in_app_enabled' => 'boolean',
        ];
    }

    public static function getForUser(int $userId, string $type): static
    {
        return static::firstOrCreate(
            ['user_id' => $userId, 'notification_type' => $type],
            ['email_enabled' => true, 'sms_enabled' => false, 'in_app_enabled' => true],
        );
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
