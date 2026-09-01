<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;
use Tymon\JWTAuth\Contracts\JWTSubject;

class User extends Authenticatable implements JWTSubject, MustVerifyEmail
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
        'two_factor_enabled', 'two_factor_secret', 'two_factor_recovery_codes',
        'is_active', 'wallet_balance',
        'nin', 'bvn',
        'referral_code', 'referred_by', 'referral_count',
        'google2fa_secret', 'fraud_score', 'corporate_account_id',
        'device_alerts_enabled', 'agent_verified', 'preferred_language',
    ];

    protected $hidden = [
        'password', 'remember_token', 'two_factor_secret',
        'two_factor_recovery_codes', 'nin', 'bvn',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'kyc_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'password' => 'hashed',
            'two_factor_enabled' => 'boolean',
            'two_factor_recovery_codes' => 'encrypted:array',
            'is_active' => 'boolean',
            'wallet_balance' => 'decimal:2',
            'sub_roles' => 'array',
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
            $code = 'VO'.strtoupper(Str::random(12));
        } while (static::where('referral_code', $code)->exists());

        return $code;
    }

    public function getReferralLinkAttribute(): string
    {
        return route('register', ['ref' => $this->referral_code]);
    }

    public function isSuperAdmin(): bool
    {
        return $this->role === 'super_admin';
    }

    public function isAdmin(): bool
    {
        return in_array($this->role, ['admin', 'super_admin']);
    }

    public function isKycVerified(): bool
    {
        return $this->kyc_status === 'verified';
    }

    public function getAvatarUrlAttribute(): string
    {
        if ($this->avatar) {
            return asset('storage/'.$this->avatar);
        }

        return 'https://ui-avatars.com/api/?name='.urlencode($this->name).'&background=1D4ED8&color=fff&size=128';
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
    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class);
    }

    public function assets(): HasMany
    {
        return $this->hasMany(Asset::class);
    }

    public function verificationRequests(): HasMany
    {
        return $this->hasMany(VerificationRequest::class, 'requested_by');
    }

    public function transferRequests(): HasMany
    {
        return $this->hasMany(OwnershipTransferRequest::class, 'current_owner_id');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(Document::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function walletTransactions(): HasMany
    {
        return $this->hasMany(WalletTransaction::class);
    }

    public function subscription(): HasOne
    {
        // Deterministic: newest row wins, id breaks same-second ties
        return $this->hasOne(UserSubscription::class)
            ->where('status', 'active')
            ->orderByDesc('created_at')
            ->orderByDesc('id');
    }

    /**
     * Whether the user's most recent subscription is active AND unexpired.
     * The subscription() relation only filters on status — an 'active' row
     * whose ends_at has passed must NOT grant gated access. The newest
     * active row defines the user's current plan state, so it must be
     * evaluated on its own: a naive ->where('ends_at', '>', now())->exists()
     * would also be satisfied by an older subscription that is still running.
     */
    public function hasActiveSubscription(): bool
    {
        $latest = $this->subscription()->first();

        if ($latest === null) {
            return false;
        }

        // A null ends_at means no fixed expiry (lifetime/manual grants)
        return $latest->ends_at === null || $latest->ends_at->isFuture();
    }

    // ── 2FA recovery codes ────────────────────────────────────────────────────
    /** Alphabet without easily-confused characters (no 0/O, 1/I/L). */
    private const RECOVERY_CODE_ALPHABET = '23456789ABCDEFGHJKMNPQRSTUVWXYZ';

    private function newRecoveryCode(): string
    {
        $half = static fn (): string => implode('', array_map(
            fn (): string => self::RECOVERY_CODE_ALPHABET[random_int(0, strlen(self::RECOVERY_CODE_ALPHABET) - 1)],
            range(1, 5),
        ));

        return $half().'-'.$half();
    }

    /**
     * Generate a fresh set of one-time recovery codes, replacing any existing
     * set. Returns the plaintext codes (for one-time display to the user);
     * they are stored encrypted at rest.
     */
    public function generateRecoveryCodes(int $count = 8): array
    {
        $codes = [];
        for ($i = 0; $i < $count; $i++) {
            $codes[] = $this->newRecoveryCode();
        }

        $this->forceFill(['two_factor_recovery_codes' => $codes])->save();

        return $codes;
    }

    /**
     * Check a recovery code and consume it (single use) when valid.
     * Comparison is case-insensitive and ignores surrounding whitespace.
     */
    public function verifyAndConsumeRecoveryCode(string $code): bool
    {
        $stored = $this->two_factor_recovery_codes;

        if (! is_array($stored) || $stored === []) {
            return false;
        }

        $normalized = strtoupper(trim($code));

        foreach ($stored as $index => $candidate) {
            if (hash_equals(strtoupper($candidate), $normalized)) {
                unset($stored[$index]);
                $this->forceFill(['two_factor_recovery_codes' => array_values($stored)])->save();

                return true;
            }
        }

        return false;
    }

    public function recoveryCodesRemaining(): int
    {
        return is_array($this->two_factor_recovery_codes) ? count($this->two_factor_recovery_codes) : 0;
    }

    public function clearRecoveryCodes(): void
    {
        $this->forceFill(['two_factor_recovery_codes' => null])->save();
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
