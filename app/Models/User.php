<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;

class User extends Authenticatable implements MustVerifyEmail
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'name', 'email', 'password', 'phone', 'avatar', 'address', 'state', 'country',
        'role', 'sub_roles', 'kyc_status', 'kyc_verified_at', 'two_factor_enabled',
        'two_factor_secret', 'is_active', 'wallet_balance', 'google_id', 'facebook_id',
        'nin', 'bvn', 'last_login_at', 'last_login_ip',
        'referral_code', 'referred_by', 'referral_count',
    ];

    protected $hidden = ['password', 'remember_token', 'two_factor_secret', 'nin', 'bvn'];

    protected function casts(): array
    {
        return [
            'email_verified_at'  => 'datetime',
            'kyc_verified_at'    => 'datetime',
            'last_login_at'      => 'datetime',
            'password'           => 'hashed',
            'two_factor_enabled' => 'boolean',
            'is_active'          => 'boolean',
            'wallet_balance'     => 'decimal:2',
            'sub_roles'          => 'array',
        ];
    }

    protected static function boot(): void
    {
        parent::boot();
        static::creating(function (self $user) {
            if (empty($user->referral_code)) {
                $user->referral_code = static::generateReferralCode();
            }
        });
    }

    public static function generateReferralCode(): string
    {
        do {
            $code = 'VO' . strtoupper(Str::random(6));
        } while (static::where('referral_code', $code)->exists());
        return $code;
    }

    public function getReferralLinkAttribute(): string
    {
        return route('register', ['ref' => $this->referral_code]);
    }

    public function isSuperAdmin(): bool { return $this->role === 'super_admin'; }
    public function isAdmin(): bool      { return in_array($this->role, ['admin', 'super_admin']); }
    public function isKycVerified(): bool{ return $this->kyc_status === 'verified'; }

    public function getAvatarUrlAttribute(): string
    {
        if ($this->avatar) return asset('storage/' . $this->avatar);
        return 'https://ui-avatars.com/api/?name=' . urlencode($this->name) . '&background=1D4ED8&color=fff&size=128';
    }

    // ── Referral relationships ────────────────────────────────────────────────
    public function referredBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'referred_by');
    }

    public function referrals(): HasMany
    {
        return $this->hasMany(Referral::class, 'referrer_id');
    }

    // ── Core relationships ────────────────────────────────────────────────────
    public function roles(): BelongsToMany { return $this->belongsToMany(Role::class); }
    public function assets(): HasMany      { return $this->hasMany(Asset::class); }

    public function verificationRequests(): HasMany
    {
        return $this->hasMany(VerificationRequest::class, 'requested_by');
    }

    public function transferRequests(): HasMany
    {
        return $this->hasMany(OwnershipTransferRequest::class, 'current_owner_id');
    }

    public function documents(): HasMany        { return $this->hasMany(Document::class); }
    public function payments(): HasMany         { return $this->hasMany(Payment::class); }
    public function walletTransactions(): HasMany{ return $this->hasMany(WalletTransaction::class); }

    public function subscription(): HasOne
    {
        return $this->hasOne(UserSubscription::class)->where('status', 'active')->latest();
    }
}
