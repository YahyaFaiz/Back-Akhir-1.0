<?php

namespace Database\Seeders;

use App\Models\Geofence;
use Illuminate\Database\Seeder;

class GeofenceSeeder extends Seeder
{
    /**
     * Seed the geofences table with initial campus area data.
     */
    public function run(): void
    {
        $geofences = [
            [
                'nama' => 'Kawasan Universitas Tanjungpura (UNTAN)',
                'scope' => 'UNTAN',
                'luas' => '1.250.000 m²',
                'coordinates' => [
                    [-0.0550, 109.3420],
                    [-0.0550, 109.3475],
                    [-0.0580, 109.3475],
                    [-0.0580, 109.3420],
                ],
            ],
            [
                'nama' => 'Fakultas Teknik',
                'scope' => 'Fakultas',
                'luas' => '45.200 m²',
                'coordinates' => [
                    [-0.0561, 109.3449],
                    [-0.0561, 109.3455],
                    [-0.0566, 109.3455],
                    [-0.0566, 109.3449],
                ],
            ],
            [
                'nama' => 'Fakultas MIPA',
                'scope' => 'Fakultas',
                'luas' => '28.100 m²',
                'coordinates' => [
                    [-0.0564, 109.3438],
                    [-0.0564, 109.3443],
                    [-0.0568, 109.3443],
                    [-0.0568, 109.3438],
                ],
            ],
            [
                'nama' => 'Informatika',
                'scope' => 'Prodi',
                'luas' => '8.500 m²',
                'coordinates' => [
                    [-0.0557, 109.3450],
                    [-0.0557, 109.3453],
                    [-0.0560, 109.3453],
                    [-0.0560, 109.3450],
                ],
            ],
            [
                'nama' => 'Sistem Komputer',
                'scope' => 'Prodi',
                'luas' => '6.200 m²',
                'coordinates' => [
                    [-0.0562, 109.3441],
                    [-0.0562, 109.3444],
                    [-0.0565, 109.3444],
                    [-0.0565, 109.3441],
                ],
            ],
        ];

        foreach ($geofences as $data) {
            Geofence::updateOrCreate(
                ['nama' => $data['nama'], 'scope' => $data['scope']],
                $data
            );
        }
    }
}
