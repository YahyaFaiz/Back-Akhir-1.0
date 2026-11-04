<?php

namespace Database\Seeders;

use App\Models\Faculty;
use App\Models\StudyProgram;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // ── Seed Faculties & Study Programs ──────────────────────────────
        $this->call(FacultyStudyProgramSeeder::class);
        
        // ── Seed Categories ─────────────────────────────────────────────
        $this->call(CategorySeeder::class);

        // ── Seed Geofences ──────────────────────────────────────────────
        $this->call(GeofenceSeeder::class);

        // ── Create Super Administrator ──────────────────────────────────
        User::factory()->create([
            'name' => 'Faiz Diennur Yahya',
            'email' => 'faiz@gmail.com',
            'role' => User::ROLE_SUPER_ADMIN,
            'faculty_id' => null,
            'study_program_id' => null,
            'is_active' => true,
        ]);

        // ── Create sample Admin Fakultas ─────────────────────────────────
        $fakultasTeknik = Faculty::where('code', 'FT')->first();
        $fmipa = Faculty::where('code', 'FMIPA')->first();

        User::factory()->create([
            'name' => 'Budi Santoso',
            'email' => 'budi.bmn@gmail.com',
            'role' => User::ROLE_ADMIN_FAKULTAS,
            'faculty_id' => $fakultasTeknik?->id,
            'study_program_id' => null,
            'is_active' => true,
        ]);

        User::factory()->create([
            'name' => 'Hendra Wijaya',
            'email' => 'hendra.mipa@gmail.com',
            'role' => User::ROLE_ADMIN_FAKULTAS,
            'faculty_id' => $fmipa?->id,
            'study_program_id' => null,
            'is_active' => true,
        ]);

        // ── Create sample Admin Prodi ────────────────────────────────────
        $informatika = StudyProgram::where('code', 'IF')->first();
        $sistemKomputer = StudyProgram::where('code', 'SK')->first();

        User::factory()->create([
            'name' => 'Ani Wijaya',
            'email' => 'ani.if@gmail.com',
            'role' => User::ROLE_ADMIN_PRODI,
            'faculty_id' => $fakultasTeknik?->id,
            'study_program_id' => $informatika?->id,
            'is_active' => true,
        ]);

        User::factory()->create([
            'name' => 'Siska Amelia',
            'email' => 'siska.sk@gmail.com',
            'role' => User::ROLE_ADMIN_PRODI,
            'faculty_id' => $fakultasTeknik?->id,
            'study_program_id' => $sistemKomputer?->id,
            'is_active' => false,
        ]);
    }
}
