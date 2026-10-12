<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Asset extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'user_id', 'asset_number', 'asset_type', 'title', 'description', 'status',
        'verification_score', 'estimated_value', 'currency', 'location_lat',
        'location_lng', 'location_address', 'state', 'lga', 'country', 'tags',
        'rejection_reason', 'approved_at', 'approved_by',
    ];

    protected function casts(): array
    {
        return [
            'tags' => 'array',
            'estimated_value' => 'decimal:2',
            'location_lat' => 'decimal:8',
            'location_lng' => 'decimal:8',
            'approved_at' => 'datetime',
        ];
    }

    // Use asset_number as the public route identifier (Asset ID = Reference ID)
    public function getRouteKeyName(): string
    {
        return 'asset_number';
    }

    public static function generateAssetNumber(string $type): string
    {
        $prefix = match ($type) {
            'land' => 'LND',
            'building' => 'BLD',
            'vehicle' => 'VEH',
            'electronics' => 'ELC',
            'commercial_equipment' => 'CME',
            'agricultural' => 'AGR',
            'corporate' => 'CRP',
            default => 'AST',
        };

        return $prefix.'-'.strtoupper(bin2hex(random_bytes(4)));
    }

    public function getStatusColorAttribute(): string
    {
        return match ($this->status) {
            'draft' => 'gray',
            'pending' => 'yellow',
            'in_review' => 'blue',
            'approved' => 'green',
            'rejected' => 'red',
            default => 'gray',
        };
    }

    public function getAssetTypeLabelAttribute(): string
    {
        return match ($this->asset_type) {
            'land' => 'Land Property',
            'building' => 'Building',
            'vehicle' => 'Vehicle',
            'electronics' => 'Electronics',
            'commercial_equipment' => 'Commercial Equipment',
            'agricultural' => 'Agricultural Property',
            'corporate' => 'Corporate Asset',
            default => ucfirst($this->asset_type),
        };
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function landProperty(): HasOne
    {
        return $this->hasOne(LandProperty::class);
    }

    public function building(): HasOne
    {
        return $this->hasOne(Building::class);
    }

    public function vehicle(): HasOne
    {
        return $this->hasOne(Vehicle::class);
    }

    public function electronics(): HasOne
    {
        return $this->hasOne(Electronics::class);
    }

    public function verificationRequests(): HasMany
    {
        return $this->hasMany(VerificationRequest::class);
    }

    public function latestVerification(): HasOne
    {
        return $this->hasOne(VerificationRequest::class)->latest();
    }

    public function transferRequests(): HasMany
    {
        return $this->hasMany(OwnershipTransferRequest::class);
    }

    public function ownershipHistory(): HasMany
    {
        return $this->hasMany(OwnershipHistory::class);
    }

    public function documents(): MorphMany
    {
        return $this->morphMany(Document::class, 'documentable');
    }

    public function certificate(): HasOne
    {
        return $this->hasOne(Certificate::class)->latest();
    }

    public function certificates(): HasMany
    {
        return $this->hasMany(Certificate::class);
    }

    public function stolenReports(): HasMany
    {
        return $this->hasMany(StolenReport::class);
    }

    public function getDetailAttribute()
    {
        return match ($this->asset_type) {
            'land' => $this->landProperty,
            'building' => $this->building,
            'vehicle' => $this->vehicle,
            'electronics' => $this->electronics,
            default => null,
        };
    }
}
