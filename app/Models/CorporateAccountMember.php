<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CorporateAccountMember extends Model
{
    protected $fillable = [
        'corporate_account_id', 'user_id', 'role',
        'can_register_assets', 'can_initiate_transfers', 'joined_at',
    ];

    protected function casts(): array
    {
        return [
            'can_register_assets'    => 'boolean',
            'can_initiate_transfers' => 'boolean',
            'joined_at'              => 'datetime',
        ];
    }

    public function corporateAccount(): BelongsTo
    {
        return $this->belongsTo(CorporateAccount::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
