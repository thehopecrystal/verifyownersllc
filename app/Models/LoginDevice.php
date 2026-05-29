<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LoginDevice extends Model
{
    protected $fillable = [
        'user_id', 'device_hash', 'device_name', 'ip_address', 'user_agent',
        'country', 'city', 'is_trusted', 'last_seen_at', 'first_seen_at',
    ];

    protected function casts(): array
    {
        return [
            'is_trusted'    => 'boolean',
            'last_seen_at'  => 'datetime',
            'first_seen_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
