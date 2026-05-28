<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class OwnershipTransferRequest extends Model
{
    protected $fillable = [
        'asset_id', 'current_owner_id', 'reference', 'new_owner_id',
        'new_owner_name', 'new_owner_email', 'new_owner_phone', 'new_owner_address',
        'new_owner_id_type', 'new_owner_id_number', 'transfer_type', 'transfer_amount',
        'transfer_currency', 'transfer_date', 'transfer_reason', 'status',
        'confirmation_token', 'new_owner_confirmed_at', 'rejection_reason',
        'reviewed_by', 'reviewed_at', 'completed_at', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'transfer_amount' => 'decimal:2',
            'transfer_date' => 'date',
            'new_owner_confirmed_at' => 'datetime',
            'reviewed_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public static array $statuses = [
        'draft' => ['label' => 'Draft', 'color' => 'gray', 'step' => 1],
        'pending_confirmation' => ['label' => 'Awaiting New Owner Confirmation', 'color' => 'yellow', 'step' => 2],
        'new_owner_confirmed' => ['label' => 'New Owner Confirmed', 'color' => 'blue', 'step' => 3],
        'in_review' => ['label' => 'Under Review', 'color' => 'purple', 'step' => 4],
        'approved' => ['label' => 'Approved', 'color' => 'green', 'step' => 5],
        'rejected' => ['label' => 'Rejected', 'color' => 'red', 'step' => 0],
        'completed' => ['label' => 'Transfer Completed', 'color' => 'emerald', 'step' => 6],
        'cancelled' => ['label' => 'Cancelled', 'color' => 'gray', 'step' => 0],
    ];

    public function getStatusColorAttribute(): string
    {
        return self::$statuses[$this->status]['color'] ?? 'gray';
    }

    public function getStatusLabelAttribute(): string
    {
        return self::$statuses[$this->status]['label'] ?? ucfirst(str_replace('_', ' ', $this->status));
    }

    public function getCurrentStepAttribute(): int
    {
        return self::$statuses[$this->status]['step'] ?? 0;
    }

    public function asset(): BelongsTo
    {
        return $this->belongsTo(Asset::class);
    }

    public function currentOwner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'current_owner_id');
    }

    public function newOwner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'new_owner_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(Document::class, 'documentable_id')->where('documentable_type', self::class);
    }

    public function ownershipHistory(): HasMany
    {
        return $this->hasMany(OwnershipHistory::class, 'transfer_request_id');
    }
}
