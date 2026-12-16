<?php

namespace App\Models;

use App\Enums\Role as RoleEnum;
use App\Support\Permissions;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    public const STATUS_ACTIVE      = 'active';
    public const STATUS_PENDING     = 'pending_approval';
    public const STATUS_DEACTIVATED = 'deactivated';
    public const STATUS_REJECTED    = 'rejected';
    public const STATUS_SUSPENDED   = 'suspended';

    protected $fillable = [
        'name', 'username', 'email', 'locale', 'password',
        'first_name', 'middle_name', 'last_name', 'gender', 'date_of_birth',
        'address', 'emergency_contact_name', 'emergency_contact_phone',
        'is_active', 'account_status',
        'failed_login_attempts', 'locked_at',
        'must_change_password', 'password_changed_at', 'password_reset_at',
        'two_factor_enabled', 'two_factor_secret',
        'last_login_at', 'last_login_ip', 'email_verified_at',
        'suspended_at', 'suspended_by', 'suspension_reason',
        'expires_at', 'profile_photo_path', 'phone', 'notes',
    ];

    protected $hidden = ['password', 'remember_token', 'two_factor_secret'];

    protected function casts(): array
    {
        return [
            'email_verified_at'     => 'datetime',
            'password'              => 'hashed',
            'is_active'             => 'boolean',
            'failed_login_attempts' => 'integer',
            'locked_at'             => 'datetime',
            'must_change_password'  => 'boolean',
            'password_changed_at'   => 'datetime',
            'password_reset_at'     => 'datetime',
            'two_factor_enabled'    => 'boolean',
            'two_factor_secret'     => 'encrypted',
            'last_login_at'         => 'datetime',
            'suspended_at'          => 'datetime',
            'expires_at'            => 'datetime',
            'date_of_birth'         => 'date',
        ];
    }

    // ---------------------------------------------------------------------------
    // Relationships
    // ---------------------------------------------------------------------------

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'user_roles')
            ->withPivot('assigned_at')
            ->withTimestamps();
    }

    public function staff(): HasOne
    {
        return $this->hasOne(Staff::class);
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class);
    }

    public function identityVerifications(): HasMany
    {
        return $this->hasMany(IdentityVerification::class);
    }

    public function passwordHistories(): HasMany
    {
        return $this->hasMany(PasswordHistory::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(UserDocument::class);
    }

    public function educations(): HasMany
    {
        return $this->hasMany(UserEducation::class)->orderByDesc('graduation_year');
    }

    public function statusHistory(): HasMany
    {
        return $this->hasMany(UserAccountStatusHistory::class)->orderByDesc('created_at');
    }

    public function suspendedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'suspended_by');
    }

    public function shiftVariances(): HasMany
    {
        return $this->hasMany(StaffShiftVariance::class)->orderByDesc('closed_at');
    }

    public function outstandingShiftVariances(): HasMany
    {
        return $this->hasMany(StaffShiftVariance::class)
            ->whereIn('status', [StaffShiftVariance::STATUS_OPEN, StaffShiftVariance::STATUS_PARTIAL])
            ->where('remaining_amount', '>', 0)
            ->orderByDesc('closed_at');
    }

    /**
     * Summarize unsettled shift cash variances on this user's account.
     *
     * @return array{shortage_santim: int, surplus_santim: int, net_signed_santim: int, open_count: int}
     */
    public function outstandingVarianceSummary(): array
    {
        if (! \Illuminate\Support\Facades\Schema::hasTable('staff_shift_variances')) {
            return ['shortage_santim' => 0, 'surplus_santim' => 0, 'net_signed_santim' => 0, 'open_count' => 0];
        }

        $row = \Illuminate\Support\Facades\DB::table('staff_shift_variances')
            ->where('user_id', $this->id)
            ->whereIn('status', [StaffShiftVariance::STATUS_OPEN, StaffShiftVariance::STATUS_PARTIAL])
            ->where('remaining_amount', '>', 0)
            ->selectRaw(
                "COUNT(*) as open_count,
                 COALESCE(SUM(CASE WHEN variance_type = ? THEN remaining_amount ELSE 0 END), 0) as shortage_santim,
                 COALESCE(SUM(CASE WHEN variance_type = ? THEN remaining_amount ELSE 0 END), 0) as surplus_santim",
                [StaffShiftVariance::TYPE_SHORTAGE, StaffShiftVariance::TYPE_SURPLUS]
            )
            ->first();

        $shortage = (int) ($row->shortage_santim ?? 0);
        $surplus = (int) ($row->surplus_santim ?? 0);

        return [
            'shortage_santim' => $shortage,
            'surplus_santim' => $surplus,
            'net_signed_santim' => $surplus - $shortage,
            'open_count' => (int) ($row->open_count ?? 0),
        ];
    }

    // ---------------------------------------------------------------------------
    // Status helpers
    // ---------------------------------------------------------------------------

    public function isLocked(): bool
    {
        if ($this->locked_at === null) {
            return false;
        }

        $lockoutMinutes = (int) setting('security.lockout_minutes', 15);
        if ($lockoutMinutes > 0 && $this->locked_at->copy()->addMinutes($lockoutMinutes)->isPast()) {
            return false;
        }

        return true;
    }

    public function isSuspended(): bool
    {
        return $this->suspended_at !== null && $this->account_status === self::STATUS_SUSPENDED;
    }

    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isPast();
    }

    /** Canonical state: rejected, suspended, deactivated, pending_approval, locked, or active. */
    public function getStatusAttribute(): string
    {
        if ($this->account_status === self::STATUS_REJECTED) {
            return self::STATUS_REJECTED;
        }

        if ($this->isSuspended()) {
            return self::STATUS_SUSPENDED;
        }

        if (! $this->is_active && $this->account_status !== self::STATUS_PENDING) {
            return self::STATUS_DEACTIVATED;
        }

        if ($this->account_status === self::STATUS_PENDING) {
            return self::STATUS_PENDING;
        }

        if ($this->account_status === self::STATUS_DEACTIVATED) {
            return self::STATUS_DEACTIVATED;
        }

        return $this->isLocked() ? 'locked' : self::STATUS_ACTIVE;
    }

    /** An account may sign in only when active, not pending, not suspended, and not expired. */
    public function canSignIn(): bool
    {
        return $this->is_active
            && $this->account_status !== self::STATUS_PENDING
            && ! $this->isSuspended()
            && ! $this->isExpired();
    }

    public function isEligibleForPasswordReset(): bool
    {
        return in_array($this->status, ['active', 'locked'], true);
    }

    public function isEligibleForUnlock(): bool
    {
        return $this->status === 'locked';
    }

    // ---------------------------------------------------------------------------
    // Role & permission helpers
    // ---------------------------------------------------------------------------

    /** @return list<RoleEnum> */
    public function roleEnums(): array
    {
        $out = [];
        foreach ($this->roles as $role) {
            $enum = RoleEnum::tryFrom($role->slug);
            if ($enum) {
                $out[] = $enum;
            }
        }

        // stable order: SA, OW, PM, PS
        usort($out, fn ($a, $b) => array_search($a, RoleEnum::cases(), true) <=> array_search($b, RoleEnum::cases(), true));

        return $out;
    }

    public function hasRole(RoleEnum|string $role): bool
    {
        $slug = $role instanceof RoleEnum ? $role->value : $role;

        return $this->roles->contains('slug', $slug);
    }

    public function isSystemAdmin(): bool
    {
        return $this->hasRole(RoleEnum::SystemAdmin);
    }

    /** @param  array<RoleEnum|string>  $roles */
    public function hasAnyRole(array $roles): bool
    {
        foreach ($roles as $role) {
            if ($this->hasRole($role)) {
                return true;
            }
        }

        return false;
    }

    /** Permissions add up across the roles a person holds (AGENTS.md section 5). */
    public function hasPermission(string $permission): bool
    {
        foreach ($this->roleEnums() as $role) {
            if (in_array($permission, Permissions::forRole($role), true)) {
                return true;
            }
        }

        return false;
    }

    public function requiresMfa(): bool
    {
        if (! $this->two_factor_enabled) {
            return false;
        }

        foreach ($this->roleEnums() as $role) {
            if ($role->allowsMfa()) {
                return true;
            }
        }

        return false;
    }

    /** Patient, prescription, sales, cost and financial data: never the SA. */
    public function canAccessBusinessData(): bool
    {
        if ($this->username === 'system') {
            return true;
        }

        foreach ($this->roleEnums() as $role) {
            if ($role->hasBusinessDataAccess()) {
                return true;
            }
        }

        return false;
    }

    // ---------------------------------------------------------------------------
    // System user
    // ---------------------------------------------------------------------------

    /**
     * Return or create the automated system user account for background and scheduled operations.
     */
    public static function systemUser(): self
    {
        return self::firstOrCreate(
            ['username' => 'system'],
            [
                'name'                => 'System',
                'email'               => 'system@pms.local',
                'password'            => bcrypt(str()->random(32)),
                'is_active'           => true,
                'account_status'      => self::STATUS_ACTIVE,
                'must_change_password' => false,
            ]
        );
    }
}
