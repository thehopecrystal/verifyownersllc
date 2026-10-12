<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OwnershipHistory extends Model
{
    protected $table = 'ownership_history';

    protected $fillable = [
        'asset_id', 'from_user_id', 'to_user_id', 'transfer_request_id',
        'transfer_type', 'transfer_date', 'transfer_amount', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'transfer_date' => 'date',
            'transfer_amount' => 'decimal:2',
        ];
    }

    public function asset(): BelongsTo
    {
        return $this->belongsTo(Asset::class);
    }

    public function fromUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'from_user_id');
    }

    public function toUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'to_user_id');
    }

    public function transferRequest(): BelongsTo
    {
        return $this->belongsTo(OwnershipTransferRequest::class, 'transfer_request_id');
    }
}
