<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StolenReport extends Model
{
    protected $fillable = [
        'asset_id', 'reported_by', 'police_report_number', 'description',
        'last_seen_location', 'date_stolen', 'status', 'recovered_at',
    ];

    protected function casts(): array
    {
        return ['date_stolen' => 'date', 'recovered_at' => 'datetime'];
    }

    public function asset(): BelongsTo
    {
        return $this->belongsTo(Asset::class);
    }

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reported_by');
    }
}
