<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Building extends Model
{
    protected $fillable = [
        'asset_id', 'building_type', 'floors', 'units', 'year_built',
        'house_number', 'street_name', 'plan_number', 'floor_area_sqm', 'occupancy_status',
    ];

    protected function casts(): array
    {
        return ['floor_area_sqm' => 'decimal:2'];
    }

    public function asset(): BelongsTo
    {
        return $this->belongsTo(Asset::class);
    }
}
