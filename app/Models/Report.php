<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'user_id', 'category_id', 'judul', 'area_group', 'kategori', 'detail_kategori', 'severity_level',
    'verified_severity_level', 'severity_verified_by', 'severity_verified_at',
    'lokasi_fisik', 'lantai', 'ruangan', 'ruangan_norm', 'lat', 'lng',
    'email_pelapor', 'nama_pelapor', 'nim_pelapor',
    'role_pelapor', 'voting', 'status', 'status_geofence', 'gedung_id',
    'catatan_pelapor', 'foto_url', 'nomor_spk', 'catatan_teknisi', 'voting_radius', 'catatan_moderasi',
])]
class Report extends Model
{
    use HasFactory;

    public const SEVERITY_RINGAN = 'ringan';

    public const SEVERITY_SEDANG = 'sedang';

    public const SEVERITY_DARURAT = 'darurat';

    public const SEVERITY_LEVELS = [
        self::SEVERITY_RINGAN,
        self::SEVERITY_SEDANG,
        self::SEVERITY_DARURAT,
    ];

    public const ACTIVE_DUPLICATE_STATUSES = [
        'Menunggu',
        'Voting',
        'Perbaikan',
    ];

    protected function casts(): array
    {
        return [
            'user_id' => 'integer',
            'category_id' => 'integer',
            'gedung_id' => 'integer',
            'severity_verified_by' => 'integer',
            'severity_verified_at' => 'datetime',
            'lat' => 'decimal:8',
            'lng' => 'decimal:8',
            'voting' => 'integer',
            'voting_radius' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function gedung(): BelongsTo
    {
        return $this->belongsTo(Gedung::class, 'gedung_id');
    }

    public function severityVerifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'severity_verified_by');
    }

    public function votes(): HasMany
    {
        return $this->hasMany(ReportVote::class);
    }

    public function getKodeLaporanAttribute(): string
    {
        $datePart = $this->created_at ? $this->created_at->format('Ymd') : '00000000';

        return sprintf('LPR-%s-%04d', $datePart, (int) $this->id);
    }

    /**
     * Normalized initial severity level chosen by reporter (safe fallback to 'ringan' for legacy rows).
     */
    public function getInitialSeverityAttribute(): string
    {
        $val = strtolower(trim((string) ($this->severity_level ?? '')));

        return in_array($val, self::SEVERITY_LEVELS, true)
            ? $val
            : self::SEVERITY_RINGAN;
    }

    /**
     * Effective severity level (uses Admin's verified_severity_level if present, otherwise reporter's initial_severity).
     */
    public function getEffectiveSeverityAttribute(): string
    {
        $verified = strtolower(trim((string) ($this->verified_severity_level ?? '')));

        if (in_array($verified, self::SEVERITY_LEVELS, true)) {
            return $verified;
        }

        return $this->initial_severity;
    }

    public static function severityLabel(?string $level): string
    {
        return match (strtolower(trim((string) $level))) {
            self::SEVERITY_DARURAT => 'Darurat',
            self::SEVERITY_SEDANG => 'Sedang',
            default => 'Ringan',
        };
    }

    public static function severitySubtitle(?string $level): string
    {
        return match (strtolower(trim((string) $level))) {
            self::SEVERITY_DARURAT => 'Membahayakan Keselamatan',
            self::SEVERITY_SEDANG => 'Mengganggu Aktivitas / Tidak Berfungsi',
            default => 'Masih Bisa Dipakai',
        };
    }
}
