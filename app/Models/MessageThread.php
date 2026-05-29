<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class MessageThread extends Model
{
    protected $fillable = [
        'subject', 'threadable_type', 'threadable_id', 'last_message_at', 'is_closed',
    ];

    protected function casts(): array
    {
        return [
            'last_message_at' => 'datetime',
            'is_closed'       => 'boolean',
        ];
    }

    public function messages(): HasMany
    {
        return $this->hasMany(Message::class, 'thread_id');
    }

    public function participants(): BelongsToMany
    {
        return $this->belongsToMany(
            User::class,
            'message_thread_participants',
            'thread_id',
            'user_id'
        )->withPivot('last_read_at');
    }

    public function threadable(): MorphTo
    {
        return $this->morphTo();
    }
}
