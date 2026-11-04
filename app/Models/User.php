<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Laravel\Fortify\Contracts\PasskeyUser;
use Laravel\Fortify\PasskeyAuthenticatable;
use Laravel\Fortify\TwoFactorAuthenticatable;

/**
 * @property int $id
 * @property string $name
 * @property string $role
 * @property int|null $faculty_id
 * @property int|null $study_program_id
 * @property bool $is_active
 * @property string $email
 * @property Carbon|null $email_verified_at
 * @property string $password
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property Carbon|null $two_factor_confirmed_at
 * @property string|null $remember_token
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $last_login_at
 */
#[Fillable(['name', 'email', 'password', 'role', 'faculty_id', 'study_program_id', 'is_active', 'last_login_at'])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
class User extends Authenticatable implements PasskeyUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, PasskeyAuthenticatable, TwoFactorAuthenticatable;

    // ─── Role Constants ─────────────────────────────────────────────────

    public const ROLE_SUPER_ADMIN = 'super_admin';
    public const ROLE_ADMIN_FAKULTAS = 'admin_fakultas';
    public const ROLE_ADMIN_PRODI = 'admin_prodi';
    public const ROLE_PELAPOR = 'pelapor';

    public const ADMIN_ROLES = [
        self::ROLE_SUPER_ADMIN,
        self::ROLE_ADMIN_FAKULTAS,
        self::ROLE_ADMIN_PRODI,
    ];

    public const ROLES = [
        self::ROLE_SUPER_ADMIN,
        self::ROLE_ADMIN_FAKULTAS,
        self::ROLE_ADMIN_PRODI,
        self::ROLE_PELAPOR,
    ];

    public const ADMIN_ROLE_LABELS = [
        self::ROLE_SUPER_ADMIN => 'Super Administrator',
        self::ROLE_ADMIN_FAKULTAS => 'Admin Fakultas',
        self::ROLE_ADMIN_PRODI => 'Admin Prodi',
    ];

    public const ROLE_LABELS = [
        self::ROLE_SUPER_ADMIN => 'Super Administrator',
        self::ROLE_ADMIN_FAKULTAS => 'Admin Fakultas',
        self::ROLE_ADMIN_PRODI => 'Admin Prodi',
        self::ROLE_PELAPOR => 'Pelapor',
    ];

    public const ROLE_HIERARCHY = [
        self::ROLE_SUPER_ADMIN => 3,
        self::ROLE_ADMIN_FAKULTAS => 2,
        self::ROLE_ADMIN_PRODI => 1,
        self::ROLE_PELAPOR => 0,
    ];

    // ─── Casts ──────────────────────────────────────────────────────────

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'last_login_at' => 'datetime',
        ];
    }

    // ─── Relationships ──────────────────────────────────────────────────

    /**
     * Get the faculty this user belongs to.
     */
    public function faculty(): BelongsTo
    {
        return $this->belongsTo(Faculty::class);
    }

    /**
     * Get the study program this user belongs to.
     */
    public function studyProgram(): BelongsTo
    {
        return $this->belongsTo(StudyProgram::class);
    }

    /**
     * Get the activity logs created by this user.
     */
    public function activityLogs(): HasMany
    {
        return $this->hasMany(ActivityLog::class);
    }

    /**
     * Get the facility damage reports submitted by this user.
     */
    public function reports(): HasMany
    {
        return $this->hasMany(Report::class);
    }

    // ─── Role Helpers ───────────────────────────────────────────────────

    public function isSuperAdmin(): bool
    {
        return $this->role === self::ROLE_SUPER_ADMIN;
    }

    public function isAdminFakultas(): bool
    {
        return $this->role === self::ROLE_ADMIN_FAKULTAS;
    }

    public function isAdminProdi(): bool
    {
        return $this->role === self::ROLE_ADMIN_PRODI;
    }

    public function isPelapor(): bool
    {
        return in_array($this->role, [self::ROLE_PELAPOR, 'user'], true);
    }

    public function isAdmin(): bool
    {
        return in_array($this->role, self::ADMIN_ROLES, true);
    }

    /**
     * Get the human-readable role label.
     */
    public function getRoleLabelAttribute(): string
    {
        return self::ROLE_LABELS[$this->role] ?? $this->role;
    }

    /**
     * Get the numeric level of this user's role (higher = more authority).
     */
    public function getRoleLevel(): int
    {
        return self::ROLE_HIERARCHY[$this->role] ?? 0;
    }

    /**
     * Check if this user has a strictly higher role than the other user.
     */
    public function hasHigherRoleThan(self $other): bool
    {
        return $this->getRoleLevel() > $other->getRoleLevel();
    }

    // ─── Scope Helpers ──────────────────────────────────────────────────

    /**
     * Get the scope level label based on role.
     */
    public function getScopeLabelAttribute(): string
    {
        return match ($this->role) {
            self::ROLE_SUPER_ADMIN => 'Global',
            self::ROLE_ADMIN_FAKULTAS => 'Fakultas',
            self::ROLE_ADMIN_PRODI => 'Program Studi',
            default => '-',
        };
    }

    /**
     * Get a formatted description of the user's organizational scope.
     */
    public function getInstansiLabelAttribute(): string
    {
        return match ($this->role) {
            self::ROLE_SUPER_ADMIN => 'Global (Semua Wilayah)',
            self::ROLE_ADMIN_FAKULTAS => $this->faculty?->name ?? '-',
            self::ROLE_ADMIN_PRODI => $this->studyProgram?->name ?? '-',
            default => '-',
        };
    }

    /**
     * Get all Geofence names that this user is allowed to manage/see.
     * Super Admin -> [] (means all allowed)
     * Admin Fakultas -> [Nama Fakultas, Nama Prodi 1, Nama Prodi 2...]
     * Admin Prodi -> [Nama Prodi]
     */
    public function getAllowedGeofenceNames(): ?array
    {
        if ($this->isSuperAdmin()) {
            return null; // Null means no restriction
        }

        if ($this->isAdminFakultas()) {
            $fakultasName = $this->faculty?->name;
            if (!$fakultasName) return [];

            $prodiNames = $this->faculty->studyPrograms()->pluck('name')->toArray();
            return array_merge([$fakultasName], $prodiNames);
        }

        if ($this->isAdminProdi()) {
            $prodiName = $this->studyProgram?->name;
            return $prodiName ? [$prodiName] : [];
        }

        return [];
    }

    /**
     * Check whether this user can see the target user based on organizational scope.
     */
    public function canSeeUser(self $target): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        if ($this->isAdminFakultas()) {
            return $target->faculty_id === $this->faculty_id;
        }

        if ($this->isAdminProdi()) {
            return $target->study_program_id === $this->study_program_id;
        }

        return false;
    }

    /**
     * Query scope: filter users that are visible to the given admin based on their organizational scope.
     *
     * @param  Builder<self>  $query
     */
    public function scopeVisibleTo(Builder $query, self $admin): Builder
    {
        if ($admin->isSuperAdmin()) {
            return $query;
        }

        if ($admin->isAdminFakultas()) {
            return $query->where('faculty_id', $admin->faculty_id);
        }

        if ($admin->isAdminProdi()) {
            return $query->where('study_program_id', $admin->study_program_id);
        }

        // No access fallback
        return $query->whereRaw('1 = 0');
    }

    // ─── Other ──────────────────────────────────────────────────────────

    /**
     * Get the user's initials
     */
    public function initials(): string
    {
        $initials = Str::initials($this->name, true);

        return Str::length($initials) > 1
            ? Str::substr($initials, 0, 1).Str::substr($initials, -1)
            : $initials;
    }
}
