<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $nama
 * @property string $scope
 * @property string $luas
 * @property array $coordinates
 * @property bool $is_active
 * @property int|null $user_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['nama', 'scope', 'luas', 'coordinates', 'is_active', 'user_id'])]
class Geofence extends Model
{
    use HasFactory;

    // ─── Scope Constants ────────────────────────────────────────────────

    public const SCOPE_UNTAN = 'UNTAN';
    public const SCOPE_FAKULTAS = 'Fakultas';
    public const SCOPE_PRODI = 'Prodi';
    public const SCOPE_GEDUNG = 'Gedung';

    public const SCOPES = [
        self::SCOPE_UNTAN,
        self::SCOPE_FAKULTAS,
        self::SCOPE_PRODI,
        self::SCOPE_GEDUNG,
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
            'coordinates' => 'array',
            'is_active' => 'boolean',
        ];
    }

    // ─── Relationships ──────────────────────────────────────────────────

    /**
     * Get the user who created this geofence.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // ─── Query Scopes ───────────────────────────────────────────────────

    /**
     * Filter geofences by scope (UNTAN, Fakultas, Prodi).
     *
     * @param Builder<self> $query
     */
    public function scopeOfScope(Builder $query, string $scope): Builder
    {
        return $query->where('scope', $scope);
    }

    /**
     * Search geofences by nama.
     *
     * @param Builder<self> $query
     */
    public function scopeSearch(Builder $query, string $search): Builder
    {
        return $query->where('nama', 'like', "%{$search}%");
    }
}
