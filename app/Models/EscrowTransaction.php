<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EscrowTransaction extends Model
{
    protected $fillable = [
        'transfer_request_id', 'payer_id', 'payee_id', 'amount', 'currency',
        'status', 'payment_reference', 'funded_at', 'released_at', 'refunded_at',
        'dispute_reason',
    ];

    protected function casts(): array
    {
        return [
            'amount'      => 'decimal:2',
            'funded_at'   => 'datetime',
            'released_at' => 'datetime',
            'refunded_at' => 'datetime',
        ];
    }

    public function transferRequest(): BelongsTo
    {
        return $this->belongsTo(OwnershipTransferRequest::class, 'transfer_request_id');
    }

    public function payer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'payer_id');
    }

    public function payee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'payee_id');
    }
}
