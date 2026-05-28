<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Electronics extends Model
{
    protected $fillable = [
        'asset_id', 'device_type', 'brand', 'model', 'serial_number', 'imei', 'imei2',
        'color', 'storage_capacity', 'ram', 'is_stolen', 'stolen_reported_at',
        'purchase_date', 'warranty_expiry', 'purchase_receipt_path', 'purchase_price', 'purchase_currency',
    ];

    protected function casts(): array
    {
        return [
            'purchase_date' => 'date',
            'warranty_expiry' => 'date',
            'stolen_reported_at' => 'datetime',
            'is_stolen' => 'boolean',
            'purchase_price' => 'decimal:2',
        ];
    }

    public function asset(): BelongsTo
    {
        return $this->belongsTo(Asset::class);
    }
}
