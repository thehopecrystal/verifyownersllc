<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LandProperty extends Model
{
    protected $fillable = [
        'asset_id', 'plot_number', 'survey_plan_number', 'file_of_return_number',
        'size_sqm', 'size_unit', 'land_use_type', 'title_type', 'title_reference',
        'boundaries', 'coordinates',
    ];

    protected function casts(): array
    {
        return [
            'size_sqm' => 'decimal:2',
            'coordinates' => 'array',
        ];
    }

    public function asset(): BelongsTo
    {
        return $this->belongsTo(Asset::class);
    }
}
