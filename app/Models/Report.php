<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'user_id', 'judul', 'kategori', 'detail_kategori', 'lokasi_fisik', 
    'lat', 'lng', 'email_pelapor', 'nama_pelapor', 'nim_pelapor', 
    'role_pelapor', 'voting', 'status', 'status_geofence', 
    'catatan_pelapor', 'foto_url', 'nomor_spk', 'catatan_teknisi', 'voting_radius', 'catatan_moderasi'
])]
class Report extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'user_id' => 'integer',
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

    public function votes(): HasMany
    {
        return $this->hasMany(ReportVote::class);
    }

    public function getKodeLaporanAttribute(): string
    {
        $datePart = $this->created_at ? $this->created_at->format('Ymd') : '00000000';

        return sprintf('LPR-%s-%04d', $datePart, (int) $this->id);
    }
}
