<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Vehicle extends Model
{
    protected $fillable = [
        'asset_id', 'make', 'model', 'year', 'color', 'plate_number', 'engine_number',
        'vin_number', 'chassis_number', 'vehicle_type', 'fuel_type', 'transmission',
        'insurance_status', 'insurance_expiry', 'insurance_company', 'insurance_policy_number',
        'is_stolen', 'stolen_reported_at', 'roadworthy_until', 'mileage',
    ];

    protected function casts(): array
    {
        return [
            'insurance_expiry' => 'date',
            'roadworthy_until' => 'date',
            'stolen_reported_at' => 'datetime',
            'is_stolen' => 'boolean',
        ];
    }

    public function asset(): BelongsTo
    {
        return $this->belongsTo(Asset::class);
    }
}
