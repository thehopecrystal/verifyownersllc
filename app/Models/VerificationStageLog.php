<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VerificationStageLog extends Model
{
    protected $fillable = ['verification_request_id', 'user_id', 'stage', 'action', 'notes', 'metadata'];

    protected function casts(): array
    {
        return ['metadata' => 'array'];
    }

    public function verificationRequest(): BelongsTo
    {
        return $this->belongsTo(VerificationRequest::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
