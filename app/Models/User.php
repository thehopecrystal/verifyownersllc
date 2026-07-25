<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;
use Tymon\JWTAuth\Contracts\JWTSubject;
use App\Models\KycDocument;
use App\Models\LoginDevice;
use App\Models\FraudAlert;
use App\Models\Invoice;
use App\Models\MessageThread;
use App\Models\AgentClient;
use App\Models\CorporateAccount;
use App\Models\NotificationPreference;

class User extends Authenticatable implements MustVerifyEmail, JWTSubject
{
    use HasFactory, Notifiable, SoftDeletes;

    // Only user-editable profile fields. Sensitive/privileged fields are set explicitly
    // in controllers/services — never via mass-assignment to prevent privilege escalation.
    protected $fillable = [
        'name', 'username', 'email', 'password', 'phone', 'avatar', 'address', 'state', 'country',
        'google_id', 'facebook_id',
        'last_login_at', 'last_login_ip',
    ];

    // These are explicitly managed — never mass-assignable
    protected $guarded = [
        'role', 'sub_roles', 'kyc_status', 'kyc_verified_at',
        'two_factor_enabled', 'two_factor_secret',
        'is_active', 'wallet_balance',
        'nin', 'bvn',
        'referral_code', 'referred_by', 'referral_count',
        'google2fa_secret', 'fraud_score', 'corporate_account_id',
        'device_alerts_enabled', 'agent_verified', 'preferred_language',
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
            $code = 'VO' . strtoupper(Str::random(12));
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

    // ── KYC & Security ───────────────────────────────────────────────────────
    public function kycDocuments(): HasMany
    {
        return $this->hasMany(KycDocument::class);
    }

    public function loginDevices(): HasMany
    {
        return $this->hasMany(LoginDevice::class);
    }

    public function fraudAlerts(): HasMany
    {
        return $this->hasMany(FraudAlert::class);
    }

    // ── Billing ──────────────────────────────────────────────────────────────
    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    // ── Messaging ────────────────────────────────────────────────────────────
    public function messageThreads(): BelongsToMany
    {
        return $this->belongsToMany(
            MessageThread::class,
            'message_thread_participants',
            'user_id',       // FK on pivot pointing to users
            'thread_id'      // FK on pivot pointing to message_threads
        )->withPivot('last_read_at');
    }

    // ── Agent ────────────────────────────────────────────────────────────────
    public function agentClients(): HasMany
    {
        return $this->hasMany(AgentClient::class, 'agent_id');
    }

    // ── Corporate ────────────────────────────────────────────────────────────
    public function corporateAccount(): BelongsTo
    {
        return $this->belongsTo(CorporateAccount::class, 'corporate_account_id');
    }

    // ── Preferences ──────────────────────────────────────────────────────────
    public function notificationPreferences(): HasMany
    {
        return $this->hasMany(NotificationPreference::class);
    }

    /**
     * Get the identifier that will be stored in the subject claim of the JWT.
     */
    public function getJWTIdentifier(): mixed
    {
        return $this->getKey();
    }

    /**
     * Return a key value array, containing any custom claims to be added to the JWT.
     */
    public function getJWTCustomClaims(): array
    {
        return [];
    }
}
