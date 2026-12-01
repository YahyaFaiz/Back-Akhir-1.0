<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Faculty;
use App\Models\Report;
use App\Models\User;
use Database\Seeders\FacultyStudyProgramSeeder;
use Database\Seeders\GeofenceSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ReportSeverityTest extends TestCase
{
    use RefreshDatabase;

    private function sampleBase64Png(): string
    {
        return 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=';
    }

    public function test_create_report_page_renders_three_responsive_severity_cards(): void
    {
        $this->seed([
            FacultyStudyProgramSeeder::class,
            GeofenceSeeder::class,
        ]);

        $pelapor = User::factory()->create([
            'role' => User::ROLE_PELAPOR,
        ]);

        $response = $this->actingAs($pelapor)->get(route('lapor', [
            'lat' => -0.05585,
            'lng' => 109.34515,
            'accuracy' => 12,
        ]));

        $response->assertOk();
        $response->assertSee('Tingkat Dampak Kerusakan');
        $response->assertSee('Pilih kondisi yang paling menggambarkan dampak kerusakan fasilitas yang Anda temukan.');
        $response->assertSee('Masih Bisa Dipakai');
        $response->assertSee('Mengganggu Aktivitas / Tidak Berfungsi');
        $response->assertSee('Membahayakan Keselamatan');
        $response->assertSee('grid-cols-1 sm:grid-cols-3', false);
    }

    public function test_pelapor_can_submit_reports_with_ringan_sedang_and_darurat_severity_and_darurat_stays_menunggu_until_admin_triage(): void
    {
        Storage::fake('public');
        $this->seed([
            FacultyStudyProgramSeeder::class,
            GeofenceSeeder::class,
        ]);

        $pelapor = User::factory()->create([
            'role' => User::ROLE_PELAPOR,
        ]);

        $lat = -0.05585;
        $lng = 109.34515;

        foreach ([Report::SEVERITY_RINGAN, Report::SEVERITY_SEDANG, Report::SEVERITY_DARURAT] as $level) {
            $res = $this->actingAs($pelapor)->from(route('lapor'))->post(route('lapor.store'), [
                'judul' => "Laporan Dampak {$level}",
                'category_name' => 'Fasilitas Kelas',
                'subcategory_name' => 'Kelistrikan',
                'severity_level' => $level,
                'verified_severity_level' => 'darurat', // Attempted manipulation by reporter must be ignored
                'lat' => $lat,
                'lng' => $lng,
                'accuracy' => 10,
                'photo_data' => $this->sampleBase64Png(),
            ]);

            $res->assertRedirect(route('lapor'));
            $res->assertSessionHas('success');

            $report = Report::where('judul', "Laporan Dampak {$level}")->firstOrFail();
            $this->assertSame($level, $report->severity_level);
            $this->assertNull($report->verified_severity_level);
            $this->assertNull($report->severity_verified_by);
            $this->assertNull($report->severity_verified_at);
            // Crucial requirement: even 'darurat' does NOT auto-bypass; it stays 'Menunggu' for Admin triage
            $this->assertSame('Menunggu', $report->status);
        }
    }

    public function test_backend_rejects_invalid_or_empty_severity_level_values(): void
    {
        Storage::fake('public');
        $this->seed([
            FacultyStudyProgramSeeder::class,
            GeofenceSeeder::class,
        ]);

        $pelapor = User::factory()->create([
            'role' => User::ROLE_PELAPOR,
        ]);

        $lat = -0.05585;
        $lng = 109.34515;

        foreach (['ekstrem', 'kritis', '123', '<script>', ''] as $invalidValue) {
            $response = $this->actingAs($pelapor)->from(route('lapor'))->post(route('lapor.store'), [
                'judul' => 'Laporan Nilai Dampak Tidak Valid',
                'category_name' => 'Fasilitas Kelas',
                'subcategory_name' => 'Meja',
                'severity_level' => $invalidValue,
                'lat' => $lat,
                'lng' => $lng,
                'accuracy' => 10,
                'photo_data' => $this->sampleBase64Png(),
            ]);

            $response->assertRedirect(route('lapor'));
            $response->assertSessionHasErrors(['severity_level']);
        }

        $this->assertSame(0, Report::count());
    }

    public function test_admin_views_severity_badge_verifies_severity_and_executes_publish_or_bypass_while_preserving_initial_severity(): void
    {
        $this->seed([
            FacultyStudyProgramSeeder::class,
            GeofenceSeeder::class,
        ]);

        $superAdmin = User::factory()->create([
            'role' => User::ROLE_SUPER_ADMIN,
            'is_active' => true,
        ]);
        $ftFaculty = Faculty::where('code', 'FT')->firstOrFail();
        $fmipaFaculty = Faculty::where('code', 'FMIPA')->firstOrFail();

        $adminFmipa = User::factory()->create([
            'role' => User::ROLE_ADMIN_FAKULTAS,
            'faculty_id' => $fmipaFaculty->id,
            'is_active' => true,
        ]);

        $reportPublish = Report::create([
            'judul' => 'Kursi Kelas Goyang',
            'kategori' => 'Fasilitas Kelas',
            'detail_kategori' => 'Kursi Kuliah',
            'severity_level' => Report::SEVERITY_RINGAN,
            'lokasi_fisik' => 'Gedung FT',
            'lat' => -0.05585,
            'lng' => 109.34515,
            'email_pelapor' => 'mhs1@untan.ac.id',
            'nama_pelapor' => 'Mahasiswa 1',
            'status' => 'Menunggu',
            'status_geofence' => $ftFaculty->name,
            'foto_url' => '/storage/reports/sample1.png',
        ]);

        $reportBypass = Report::create([
            'judul' => 'Kabel Panel Listrik Terkelupas',
            'kategori' => 'Kelistrikan',
            'detail_kategori' => 'Panel Listrik',
            'severity_level' => Report::SEVERITY_DARURAT,
            'lokasi_fisik' => 'Laboratorium FT',
            'lat' => -0.05585,
            'lng' => 109.34515,
            'email_pelapor' => 'mhs2@untan.ac.id',
            'nama_pelapor' => 'Mahasiswa 2',
            'status' => 'Menunggu',
            'status_geofence' => $ftFaculty->name,
            'foto_url' => '/storage/reports/sample2.png',
        ]);

        // 1. Admin views laporanmasuk and sees severity data
        $indexResponse = $this->actingAs($superAdmin)->get(route('laporanmasuk'));
        $indexResponse->assertOk();
        $indexResponse->assertSee('TINGKAT DAMPAK');
        $indexResponse->assertSee('Kursi Kelas Goyang');
        $indexResponse->assertSee('Kabel Panel Listrik Terkelupas');

        // 2. Out-of-scope Admin (FMIPA) cannot moderate or change severity of FT report
        $this->actingAs($adminFmipa)->postJson(route('laporanmasuk.moderate', $reportPublish), [
            'keputusan' => 'publish',
            'voting_radius' => 25,
            'verified_severity_level' => Report::SEVERITY_SEDANG,
        ])->assertForbidden();

        // 3. Authorized Admin publishes report #1 to Voting Publik and adjusts verified_severity_level from 'ringan' to 'sedang'
        $publishRes = $this->actingAs($superAdmin)->postJson(route('laporanmasuk.moderate', $reportPublish), [
            'keputusan' => 'publish',
            'catatan' => 'Layak divalidasi warga kampus, dampak dinaikkan ke sedang.',
            'voting_radius' => 30,
            'verified_severity_level' => Report::SEVERITY_SEDANG,
        ]);

        $publishRes->assertOk()
            ->assertJsonPath('report.status', 'Voting')
            ->assertJsonPath('report.severityLevel', 'ringan')
            ->assertJsonPath('report.verifiedSeverityLevel', 'sedang')
            ->assertJsonPath('report.effectiveSeverityLevel', 'sedang')
            ->assertJsonPath('report.isSeverityVerified', true)
            ->assertJsonPath('report.severityVerifiedBy', $superAdmin->name);

        $reportPublish->refresh();
        $this->assertSame('Voting', $reportPublish->status);
        $this->assertSame('ringan', $reportPublish->severity_level); // Initial choice preserved!
        $this->assertSame('sedang', $reportPublish->verified_severity_level);
        $this->assertSame($superAdmin->id, $reportPublish->severity_verified_by);
        $this->assertNotNull($reportPublish->severity_verified_at);

        // 4. Authorized Admin bypasses emergency report #2 directly to Perbaikan BMN and confirms 'darurat'
        $bypassRes = $this->actingAs($superAdmin)->postJson(route('laporanmasuk.moderate', $reportBypass), [
            'keputusan' => 'bypass',
            'catatan' => 'Bahaya korsleting listrik, langsung ditangani tim teknis BMN.',
            'verified_severity_level' => Report::SEVERITY_DARURAT,
        ]);

        $bypassRes->assertOk()
            ->assertJsonPath('report.status', 'Perbaikan')
            ->assertJsonPath('report.severityLevel', 'darurat')
            ->assertJsonPath('report.verifiedSeverityLevel', 'darurat')
            ->assertJsonPath('report.isSeverityVerified', true);

        // 5. Verify ActivityLog recorded the severity verification metadata
        $log = ActivityLog::where('target_type', Report::class)
            ->where('target_id', $reportPublish->id)
            ->latest('id')
            ->firstOrFail();

        $this->assertSame('ringan', $log->metadata['initial_severity_level']);
        $this->assertSame('sedang', $log->metadata['verified_severity_level']);
        $this->assertSame($superAdmin->id, $log->metadata['severity_verified_by']);
    }

    public function test_legacy_reports_without_severity_level_render_safely_across_all_pages(): void
    {
        $this->seed([
            FacultyStudyProgramSeeder::class,
            GeofenceSeeder::class,
        ]);

        $superAdmin = User::factory()->create([
            'role' => User::ROLE_SUPER_ADMIN,
            'is_active' => true,
        ]);
        $pelapor = User::factory()->create([
            'role' => User::ROLE_PELAPOR,
        ]);

        $legacyReport = Report::create([
            'user_id' => $pelapor->id,
            'judul' => 'Laporan Lama Sebelum Fitur Tingkat Dampak',
            'kategori' => 'Infrastruktur',
            'detail_kategori' => 'Atap',
            'lokasi_fisik' => 'Gedung Rektorat',
            'lat' => -0.05585,
            'lng' => 109.34515,
            'email_pelapor' => $pelapor->email,
            'nama_pelapor' => $pelapor->name,
            'status' => 'Voting',
            'status_geofence' => 'Fakultas Teknik',
            'foto_url' => '/storage/reports/legacy.png',
        ]);

        // Simulate legacy database row with NULL severity_level
        DB::table('reports')->where('id', $legacyReport->id)->update([
            'severity_level' => null,
            'verified_severity_level' => null,
        ]);

        $legacyReport->refresh();
        $this->assertNull($legacyReport->severity_level);
        $this->assertSame('ringan', $legacyReport->initial_severity);
        $this->assertSame('ringan', $legacyReport->effective_severity);

        // Check home, validasi, user riwayat, and admin laporanmasuk
        $this->get(route('home'))->assertOk()->assertSee('Laporan Lama Sebelum Fitur Tingkat Dampak');
        $this->get(route('validasi'))->assertOk()->assertSee('Laporan Lama Sebelum Fitur Tingkat Dampak');
        $this->actingAs($pelapor)->get(route('user.riwayat'))->assertOk()->assertSee('Laporan Lama Sebelum Fitur Tingkat Dampak');
        $this->actingAs($superAdmin)->get(route('laporanmasuk'))->assertOk()->assertSee('Laporan Lama Sebelum Fitur Tingkat Dampak');
    }
}
