<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CertificateAccess extends Model
{
    protected $fillable = [
        'user_id', 'certificate_id', 'asset_id',
        'fee_paid', 'payment_id', 'status', 'expires_at',
    ];

    protected function casts(): array
    {
        return [
            'fee_paid' => 'decimal:2',
            'expires_at' => 'datetime',
        ];
    }

    public function isValid(): bool
    {
        return $this->status === 'paid'
            && ($this->expires_at === null || $this->expires_at->isFuture());
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function certificate(): BelongsTo
    {
        return $this->belongsTo(Certificate::class);
    }

    public function asset(): BelongsTo
    {
        return $this->belongsTo(Asset::class);
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }
}
