<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

class CorporateAccount extends Model
{
    protected $fillable = [
        'name', 'slug', 'description', 'logo', 'owner_id', 'plan_id',
        'address', 'email', 'phone', 'rc_number', 'status',
        'asset_limit', 'member_limit',
    ];

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(SubscriptionPlan::class, 'plan_id');
    }

    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'corporate_account_members')
            ->withPivot('role', 'can_register_assets', 'can_initiate_transfers', 'joined_at')
            ->withTimestamps();
    }

    public function memberRecords(): HasMany
    {
        return $this->hasMany(CorporateAccountMember::class);
    }

    public function assets(): HasManyThrough
    {
        return $this->hasManyThrough(Asset::class, CorporateAccountMember::class, 'corporate_account_id', 'user_id', 'id', 'user_id');
    }
}
