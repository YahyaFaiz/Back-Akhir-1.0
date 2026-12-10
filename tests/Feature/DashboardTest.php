<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Faculty;
use App\Models\Gedung;
use App\Models\Geofence;
use App\Models\Report;
use App\Models\StudyProgram;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_the_login_page(): void
    {
        $response = $this->get(route('dashboard'));
        $response->assertRedirect(route('login'));
    }

    public function test_authenticated_users_can_visit_the_dashboard(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $response = $this->get(route('dashboard'));
        $response->assertOk();
    }

    public function test_dashboard_renders_operational_metrics_and_respects_rbac_scopes(): void
    {
        $ft = Faculty::create(['name' => 'Fakultas Teknik', 'code' => 'FT', 'is_active' => true]);
        $fmipa = Faculty::create(['name' => 'Fakultas MIPA', 'code' => 'FMIPA', 'is_active' => true]);
        $if = StudyProgram::create(['faculty_id' => $ft->id, 'name' => 'Informatika', 'code' => 'IF', 'is_active' => true]);

        $superAdmin = User::factory()->create(['role' => User::ROLE_SUPER_ADMIN]);
        $adminFt = User::factory()->create(['role' => User::ROLE_ADMIN_FAKULTAS, 'faculty_id' => $ft->id]);
        $adminIf = User::factory()->create([
            'role' => User::ROLE_ADMIN_PRODI,
            'faculty_id' => $ft->id,
            'study_program_id' => $if->id,
        ]);

        Geofence::create([
            'nama' => 'UNTAN Utama',
            'scope' => Geofence::SCOPE_UNTAN,
            'luas' => '120 Ha',
            'coordinates' => [[-0.055, 109.343], [-0.055, 109.347], [-0.058, 109.347]],
            'is_active' => true,
        ]);

        Gedung::create([
            'kode' => 'GD-IF-01',
            'nama' => 'Gedung Informatika',
            'scope' => 'Informatika',
            'luas' => '500 m2',
            'coordinates' => [[-0.0557, 109.3450], [-0.0557, 109.3452], [-0.0559, 109.3452]],
            'is_active' => true,
        ]);

        Report::create([
            'judul' => 'Panel Listrik Korslet Lab IF',
            'kategori' => 'Kelistrikan',
            'detail_kategori' => 'Stopkontak / Panel',
            'severity_level' => Report::SEVERITY_DARURAT,
            'lokasi_fisik' => 'Gedung Informatika — Lantai 2',
            'lat' => -0.0558,
            'lng' => 109.3451,
            'status' => 'Menunggu',
            'status_geofence' => 'Informatika',
            'foto_url' => '/storage/reports/sample1.jpg',
        ]);

        Report::create([
            'judul' => 'Atap Aula FT Bocor',
            'kategori' => 'Struktur Gedung',
            'severity_level' => Report::SEVERITY_SEDANG,
            'lokasi_fisik' => 'Gedung Dekanat FT',
            'lat' => -0.0562,
            'lng' => 109.3453,
            'status' => 'Selesai',
            'nomor_spk' => 'SPK/BMN/001',
            'status_geofence' => 'Fakultas Teknik',
            'foto_url' => '/storage/reports/sample2.jpg',
        ]);

        Report::create([
            'judul' => 'Kran Wastafel FMIPA Rusak',
            'kategori' => 'Sanitasi',
            'severity_level' => Report::SEVERITY_RINGAN,
            'lokasi_fisik' => 'Gedung Kimia FMIPA',
            'lat' => -0.0568,
            'lng' => 109.3441,
            'status' => 'Perbaikan',
            'status_geofence' => 'Fakultas MIPA',
            'foto_url' => '/storage/reports/sample3.jpg',
        ]);

        ActivityLog::create([
            'user_id' => $adminIf->id,
            'action' => 'Memverifikasi laporan darurat Lab IF',
            'category' => 'MODERASI',
        ]);

        // Super Admin sees all 3 reports
        $resSuper = $this->actingAs($superAdmin)->get(route('dashboard'));
        $resSuper->assertOk()
            ->assertSee('Seluruh Wilayah UNTAN')
            ->assertSee('Triage Sekarang')
            ->assertViewHas('statsData', function (array $stats): bool {
                return $stats['totalLaporan'] === 3
                    && $stats['pendingCount'] === 1
                    && $stats['daruratPendingCount'] === 1
                    && $stats['daruratAktifCount'] === 1
                    && $stats['perbaikanCount'] === 1
                    && $stats['selesaiCount'] === 1
                    && $stats['spkAktifCount'] === 1;
            });

        // Admin Fakultas Teknik sees FT + Informatika (2 reports, 50% completion)
        $resFt = $this->actingAs($adminFt)->get(route('dashboard'));
        $resFt->assertOk()
            ->assertSee('Fakultas Teknik')
            ->assertViewHas('statsData', fn (array $stats) => $stats['totalLaporan'] === 2 && $stats['rasioSelesaiFormatted'] === '50%');

        // Admin Prodi Informatika sees only Informatika (1 report)
        $resIf = $this->actingAs($adminIf)->get(route('dashboard'));
        $resIf->assertOk()
            ->assertSee('Prodi Informatika')
            ->assertViewHas('statsData', fn (array $stats) => $stats['totalLaporan'] === 1 && $stats['gedungCount'] === 1);
    }
}
