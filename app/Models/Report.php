<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'judul', 'kategori', 'detail_kategori', 'lokasi_fisik', 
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
            'lat' => 'decimal:8',
            'lng' => 'decimal:8',
            'voting' => 'integer',
        ];
    }
}
