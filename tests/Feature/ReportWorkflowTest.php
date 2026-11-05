<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Faculty;
use App\Models\Report;
use App\Models\ReportVote;
use App\Models\StudyProgram;
use App\Models\User;
use Database\Seeders\CategorySeeder;
use Database\Seeders\FacultyStudyProgramSeeder;
use Database\Seeders\GeofenceSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ReportWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private function sampleBase64Png(): string
    {
        // Minimal valid 1x1 transparent PNG
        return 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=';
    }

    public function test_public_report_inside_geofence_is_stored_with_detected_spatial_scope(): void
    {
        Storage::fake('public');
        $this->seed([
            FacultyStudyProgramSeeder::class,
            GeofenceSeeder::class,
        ]);

        // Coordinate strictly inside Informatika polygon [-0.0557..-0.0560, 109.3450..109.3453] & UNTAN
        $lat = -0.05585;
        $lng = 109.34515;

        $resolveResponse = $this->getJson(route('api.geo.resolve', ['lat' => $lat, 'lng' => $lng]));
        $resolveResponse->assertOk()
            ->assertJson([
                'in_campus' => true,
                'faculty' => 'Fakultas Teknik',
                'geofence_name' => 'Informatika',
            ]);

        $response = $this->from(route('lapor'))->post(route('lapor.store'), [
            'judul' => 'Proyektor Lab Informatika Rusak',
            'category_name' => 'Kelistrikan & Elektronik',
            'subcategory_name' => 'Proyektor',
            'catatan' => 'Lampu proyektor mati saat kuliah.',
            'lat' => $lat,
            'lng' => $lng,
            'photo_data' => $this->sampleBase64Png(),
        ]);

        $response->assertRedirect(route('lapor'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('reports', [
            'judul' => 'Proyektor Lab Informatika Rusak',
            'status' => 'Menunggu',
            'status_geofence' => 'Informatika',
        ]);
    }

    public function test_public_report_outside_untan_geofence_is_rejected(): void
    {
        Storage::fake('public');
        $this->seed([
            FacultyStudyProgramSeeder::class,
            GeofenceSeeder::class,
        ]);

        // Coordinate far outside UNTAN polygon
        $response = $this->from(route('lapor'))->post(route('lapor.store'), [
            'judul' => 'Jalan Berlubang Luar Kampus',
            'category_name' => 'Infrastruktur',
            'lat' => -0.0900,
            'lng' => 109.3900,
            'photo_data' => $this->sampleBase64Png(),
        ]);

        $response->assertRedirect(route('lapor'));
        $response->assertSessionHas('error');
        $this->assertSame(0, Report::count());
    }

    public function test_voting_within_100m_succeeds_and_prevents_duplicate_vote(): void
    {
        $voter = User::factory()->create([
            'role' => User::ROLE_PELAPOR,
        ]);

        $report = Report::create([
            'judul' => 'AC Ruang Kuliah Bocor',
            'kategori' => 'Pendingin Ruangan',
            'lokasi_fisik' => 'Fakultas Teknik',
            'lat' => -0.05620,
            'lng' => 109.34510,
            'email_pelapor' => 'pelapor@mhs.untan.ac.id',
            'nama_pelapor' => 'Mahasiswa',
            'voting' => 0,
            'status' => 'Voting',
            'status_geofence' => 'Fakultas Teknik',
            'foto_url' => '/storage/reports/sample.png',
        ]);

        // ~15m away from report coordinate (<= 100m)
        $firstVote = $this->actingAs($voter)->postJson(route('validasi.vote', $report), [
            'vote' => 'setuju',
            'comment' => 'Benar, air AC menetes ke meja mahasiswa.',
            'lat' => -0.05625,
            'lng' => 109.34515,
        ]);

        $firstVote->assertOk()
            ->assertJson([
                'voting' => 1,
            ]);

        $this->assertDatabaseHas('report_votes', [
            'report_id' => $report->id,
            'user_id' => $voter->id,
            'vote' => 'setuju',
        ]);

        // Duplicate vote by the same user must be rejected
        $duplicateVote = $this->actingAs($voter)->postJson(route('validasi.vote', $report), [
            'vote' => 'setuju',
            'comment' => 'Mencoba vote kedua kalinya.',
            'lat' => -0.05625,
            'lng' => 109.34515,
        ]);

        $duplicateVote->assertStatus(422);
        $this->assertSame(1, $report->fresh()->voting);
        $this->assertSame(1, ReportVote::where('report_id', $report->id)->count());
    }

    public function test_voting_outside_100m_radius_is_rejected_by_backend_haversine(): void
    {
        $voter = User::factory()->create([
            'role' => User::ROLE_PELAPOR,
        ]);

        $report = Report::create([
            'judul' => 'Kursi Kelas Patah',
            'kategori' => 'Mebel Kelas',
            'lokasi_fisik' => 'Fakultas MIPA',
            'lat' => -0.05650,
            'lng' => 109.34400,
            'email_pelapor' => 'pelapor2@mhs.untan.ac.id',
            'nama_pelapor' => 'Mahasiswa',
            'voting' => 0,
            'status' => 'Voting',
            'status_geofence' => 'Fakultas MIPA',
            'foto_url' => '/storage/reports/sample.png',
        ]);

        // ~600m away (> 100m limit)
        $farVote = $this->actingAs($voter)->postJson(route('validasi.vote', $report), [
            'vote' => 'setuju',
            'comment' => 'Saya sedang berada jauh dari lokasi.',
            'lat' => -0.06150,
            'lng' => 109.34650,
        ]);

        $farVote->assertStatus(422);
        $this->assertSame(0, $report->fresh()->voting);
        $this->assertSame(0, ReportVote::count());
    }

    public function test_admin_scope_authorization_across_super_admin_fakultas_and_prodi(): void
    {
        $this->seed([
            FacultyStudyProgramSeeder::class,
            GeofenceSeeder::class,
        ]);

        $ft = Faculty::where('code', 'FT')->firstOrFail();
        $informatika = StudyProgram::where('code', 'IF')->firstOrFail();

        $superAdmin = User::factory()->create([
            'role' => User::ROLE_SUPER_ADMIN,
            'faculty_id' => null,
            'study_program_id' => null,
        ]);

        $adminFt = User::factory()->create([
            'role' => User::ROLE_ADMIN_FAKULTAS,
            'faculty_id' => $ft->id,
            'study_program_id' => null,
        ]);

        $adminIf = User::factory()->create([
            'role' => User::ROLE_ADMIN_PRODI,
            'faculty_id' => $ft->id,
            'study_program_id' => $informatika->id,
        ]);

        $pelapor = User::factory()->create([
            'role' => User::ROLE_PELAPOR,
        ]);

        $reportIf = Report::create([
            'judul' => 'Kerusakan Lab IF',
            'kategori' => 'Fasilitas Kelas',
            'lokasi_fisik' => 'Gedung Informatika',
            'lat' => -0.05585,
            'lng' => 109.34515,
            'status' => 'Menunggu',
            'status_geofence' => 'Informatika',
            'foto_url' => '/storage/reports/if.png',
        ]);

        $reportFt = Report::create([
            'judul' => 'Kerusakan Aula FT',
            'kategori' => 'Fasilitas Gedung',
            'lokasi_fisik' => 'Gedung Dekanat FT',
            'lat' => -0.05630,
            'lng' => 109.34520,
            'status' => 'Menunggu',
            'status_geofence' => 'Fakultas Teknik',
            'foto_url' => '/storage/reports/ft.png',
        ]);

        $reportMipa = Report::create([
            'judul' => 'Kerusakan Lab Kimia FMIPA',
            'kategori' => 'Fasilitas Kelas',
            'lokasi_fisik' => 'Gedung FMIPA',
            'lat' => -0.05660,
            'lng' => 109.34400,
            'status' => 'Menunggu',
            'status_geofence' => 'Fakultas MIPA',
            'foto_url' => '/storage/reports/mipa.png',
        ]);

        // Pelapor cannot access admin dashboard or laporanmasuk
        $this->actingAs($pelapor)->get(route('dashboard'))->assertRedirect(route('lapor'));
        $this->actingAs($pelapor)->get(route('laporanmasuk'))->assertRedirect(route('lapor'));

        // Admin Prodi Informatika: allowed on Informatika, forbidden on parent FT and FMIPA
        $this->actingAs($adminIf)
            ->postJson(route('laporanmasuk.moderate', $reportIf), ['keputusan' => 'publish'])
            ->assertOk();

        $this->actingAs($adminIf)
            ->postJson(route('laporanmasuk.moderate', $reportFt), ['keputusan' => 'publish'])
            ->assertForbidden();

        $this->actingAs($adminIf)
            ->postJson(route('laporanmasuk.moderate', $reportMipa), ['keputusan' => 'publish'])
            ->assertForbidden();

        // Admin Fakultas Teknik: allowed on FT and child prodi Informatika, forbidden on FMIPA
        $this->actingAs($adminFt)
            ->postJson(route('laporanmasuk.moderate', $reportFt), ['keputusan' => 'publish'])
            ->assertOk();

        $this->actingAs($adminFt)
            ->putJson(route('laporanmasuk.bmn', $reportIf), [
                'status' => 'Perbaikan',
                'nomor_spk' => 'SPK/FT/001',
            ])
            ->assertOk();

        $this->actingAs($adminFt)
            ->postJson(route('laporanmasuk.moderate', $reportMipa), ['keputusan' => 'publish'])
            ->assertForbidden();

        // Super Admin: full access across all faculties including FMIPA
        $this->actingAs($superAdmin)
            ->postJson(route('laporanmasuk.moderate', $reportMipa), ['keputusan' => 'publish'])
            ->assertOk();
    }

    public function test_report_status_lifecycle_from_menunggu_to_voting_perbaikan_and_selesai(): void
    {
        $superAdmin = User::factory()->create([
            'role' => User::ROLE_SUPER_ADMIN,
        ]);

        $report = Report::create([
            'judul' => 'Atap Koridor Bocor',
            'kategori' => 'Fasilitas Gedung',
            'lokasi_fisik' => 'Fakultas Teknik',
            'lat' => -0.05630,
            'lng' => 109.34520,
            'status' => 'Menunggu',
            'status_geofence' => 'Fakultas Teknik',
            'foto_url' => '/storage/reports/atap.png',
        ]);

        $this->assertSame('Menunggu', $report->status);

        // 1. Menunggu -> Voting
        $this->actingAs($superAdmin)
            ->postJson(route('laporanmasuk.moderate', $report), [
                'keputusan' => 'publish',
                'catatan' => 'Layak divalidasi warga kampus',
                'voting_radius' => 100,
            ])
            ->assertOk()
            ->assertJsonPath('report.status', 'Voting');

        $this->assertSame('Voting', $report->fresh()->status);

        // 2. Voting -> Perbaikan
        $this->actingAs($superAdmin)
            ->putJson(route('laporanmasuk.bmn', $report), [
                'status' => 'Perbaikan',
                'nomor_spk' => 'SPK/BMN/2026/099',
                'catatan_teknisi' => 'Tim teknisi ditugaskan memperbaiki atap.',
            ])
            ->assertOk()
            ->assertJsonPath('report.status', 'Perbaikan');

        $this->assertDatabaseHas('reports', [
            'id' => $report->id,
            'status' => 'Perbaikan',
            'nomor_spk' => 'SPK/BMN/2026/099',
        ]);

        // 3. Perbaikan -> Selesai
        $this->actingAs($superAdmin)
            ->putJson(route('laporanmasuk.bmn', $report), [
                'status' => 'Selesai',
                'nomor_spk' => 'SPK/BMN/2026/099',
                'catatan_teknisi' => 'Perbaikan atap selesai dan diuji.',
            ])
            ->assertOk()
            ->assertJsonPath('report.status', 'Selesai');

        $this->assertSame('Selesai', $report->fresh()->status);
        $this->assertSame(3, ActivityLog::where('target_type', Report::class)->where('target_id', $report->id)->count());
    }

    public function test_anonymous_report_history_privacy_isolates_other_anonymous_reports(): void
    {
        Report::create([
            'judul' => 'Laporan Anonim Milik Pengguna Lain',
            'kategori' => 'Fasilitas Kelas',
            'lokasi_fisik' => 'Fakultas Teknik',
            'lat' => -0.05630,
            'lng' => 109.34520,
            'email_pelapor' => 'anon+other-session-uuid@mhs.untan.ac.id',
            'nama_pelapor' => 'Anonim',
            'status' => 'Menunggu',
            'status_geofence' => 'Fakultas Teknik',
            'foto_url' => '/storage/reports/anon.png',
        ]);

        $response = $this->get(route('riwayat-laporan'));
        $response->assertOk();
        $response->assertDontSee('Laporan Anonim Milik Pengguna Lain');
    }

    public function test_categories_api_returns_five_facility_groups_with_categories_and_subcategories(): void
    {
        $this->seed(CategorySeeder::class);

        $response = $this->getJson('/api/categories');
        $response->assertOk();

        $data = collect($response->json());
        $groups = $data->pluck('group')->unique()->values()->all();

        $this->assertEquals([
            'Ruang Kuliah / Kelas',
            'Laboratorium / Studio',
            'Fasilitas Umum / Servis',
            'Ruang Kantor / Administrasi',
            'Area Luar / Outdoor Gedung',
        ], $groups);

        $firstCategory = $data->first();
        $this->assertNotEmpty($firstCategory['subcategories']);
        $this->assertArrayHasKey('petunjuk', $firstCategory['subcategories'][0]);
        $this->assertArrayHasKey('allow_manual', $firstCategory['subcategories'][0]);
    }
}
