<?php

namespace Database\Seeders;

use App\Models\Faculty;
use App\Models\StudyProgram;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class FacultyStudyProgramSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed faculties and study programs for UNTAN.
     */
    public function run(): void
    {
        $data = [
            [
                'name' => 'Fakultas Teknik',
                'code' => 'FT',
                'programs' => [
                    ['name' => 'Informatika', 'code' => 'IF'],
                    ['name' => 'Sistem Informasi', 'code' => 'SI'],
                    ['name' => 'Teknik Elektro', 'code' => 'TE'],
                    ['name' => 'Teknik Sipil', 'code' => 'TS'],
                    ['name' => 'Teknik Mesin', 'code' => 'TM'],
                    ['name' => 'Teknik Industri', 'code' => 'TI'],
                    ['name' => 'Teknik Lingkungan', 'code' => 'TL'],
                    ['name' => 'Arsitektur', 'code' => 'ARS'],
                    ['name' => 'Sistem Komputer', 'code' => 'SK'],
                ],
            ],
            [
                'name' => 'Fakultas MIPA',
                'code' => 'FMIPA',
                'programs' => [
                    ['name' => 'Matematika', 'code' => 'MAT'],
                    ['name' => 'Fisika', 'code' => 'FIS'],
                    ['name' => 'Kimia', 'code' => 'KIM'],
                    ['name' => 'Biologi', 'code' => 'BIO'],
                    ['name' => 'Statistika', 'code' => 'STA'],
                ],
            ],
            [
                'name' => 'Fakultas Ekonomi dan Bisnis',
                'code' => 'FEB',
                'programs' => [
                    ['name' => 'Manajemen', 'code' => 'MNJ'],
                    ['name' => 'Akuntansi', 'code' => 'AKT'],
                    ['name' => 'Ekonomi Pembangunan', 'code' => 'EP'],
                ],
            ],
            [
                'name' => 'Fakultas Hukum',
                'code' => 'FH',
                'programs' => [
                    ['name' => 'Ilmu Hukum', 'code' => 'IH'],
                ],
            ],
            [
                'name' => 'Fakultas Pertanian',
                'code' => 'FAPERTA',
                'programs' => [
                    ['name' => 'Agroteknologi', 'code' => 'AGT'],
                    ['name' => 'Agribisnis', 'code' => 'AGB'],
                    ['name' => 'Ilmu Tanah', 'code' => 'IT'],
                ],
            ],
            [
                'name' => 'Fakultas Kehutanan',
                'code' => 'FAHUTAN',
                'programs' => [
                    ['name' => 'Kehutanan', 'code' => 'KHT'],
                ],
            ],
            [
                'name' => 'Fakultas Keguruan dan Ilmu Pendidikan',
                'code' => 'FKIP',
                'programs' => [
                    ['name' => 'Pendidikan Bahasa Inggris', 'code' => 'PBI'],
                    ['name' => 'Pendidikan Matematika', 'code' => 'PMAT'],
                    ['name' => 'Pendidikan Fisika', 'code' => 'PFIS'],
                ],
            ],
            [
                'name' => 'Fakultas Ilmu Sosial dan Ilmu Politik',
                'code' => 'FISIP',
                'programs' => [
                    ['name' => 'Ilmu Administrasi Publik', 'code' => 'IAP'],
                    ['name' => 'Sosiologi', 'code' => 'SOS'],
                    ['name' => 'Ilmu Hubungan Internasional', 'code' => 'HI'],
                ],
            ],
            [
                'name' => 'Fakultas Kedokteran',
                'code' => 'FK',
                'programs' => [
                    ['name' => 'Pendidikan Dokter', 'code' => 'PD'],
                ],
            ],
        ];

        foreach ($data as $facultyData) {
            $faculty = Faculty::create([
                'name' => $facultyData['name'],
                'code' => $facultyData['code'],
                'is_active' => true,
            ]);

            foreach ($facultyData['programs'] as $programData) {
                StudyProgram::create([
                    'faculty_id' => $faculty->id,
                    'name' => $programData['name'],
                    'code' => $programData['code'],
                    'is_active' => true,
                ]);
            }
        }
    }
}
