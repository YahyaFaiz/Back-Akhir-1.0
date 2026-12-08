<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Faculty;
use App\Models\Gedung;
use App\Models\Report;
use App\Models\ReportVote;
use App\Models\StudyProgram;
use App\Models\User;
use Database\Seeders\CategorySeeder;
use Database\Seeders\FacultyStudyProgramSeeder;
use Database\Seeders\GeofenceSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class HierarchicalRecapAndExportTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, mixed>
     */
    private function seedCompleteRecapScenario(): array
    {
        $this->seed([
            FacultyStudyProgramSeeder::class,
            GeofenceSeeder::class,
            CategorySeeder::class,
        ]);

        $ft = Faculty::where('code', 'FT')->firstOrFail();
        $fmipa = Faculty::where('code', 'FMIPA')->firstOrFail();
        $if = StudyProgram::where('code', 'IF')->firstOrFail();
        $sk = StudyProgram::where('code', 'SK')->firstOrFail();
        $kim = StudyProgram::where('code', 'KIM')->firstOrFail();

        $superAdmin = User::factory()->create([
            'name' => 'Budi Santoso, S.T.',
            'role' => User::ROLE_SUPER_ADMIN,
            'faculty_id' => null,
            'study_program_id' => null,
        ]);

        $adminFt = User::factory()->create([
            'name' => 'Ir. Hendra Wijaya, M.T.',
            'role' => User::ROLE_ADMIN_FAKULTAS,
            'faculty_id' => $ft->id,
            'study_program_id' => null,
        ]);

        $adminIf = User::factory()->create([
            'name' => 'Rina Kartika, S.Kom., M.Cs.',
            'role' => User::ROLE_ADMIN_PRODI,
            'faculty_id' => $ft->id,
            'study_program_id' => $if->id,
        ]);

        $pelapor = User::factory()->create([
            'name' => 'Mahasiswa Pelapor',
            'role' => User::ROLE_PELAPOR,
        ]);

        // Create Gedung inside Informatika polygon [-0.0557..-0.0560, 109.3450..109.3453]
        $gedungLabIf = Gedung::create([
            'kode' => 'GD-IF-01',
            'nama' => 'Gedung Laboratorium Informatika',
            'scope' => 'Informatika',
            'luas' => '1.200 m²',
            'coordinates' => [
                [-0.05572, 109.34502],
                [-0.05572, 109.34528],
                [-0.05598, 109.34528],
                [-0.05598, 109.34502],
            ],
            'is_active' => true,
        ]);

        // 1. Report IF #1: Selesai, SPK, Verified Darurat (initial ringan -> verified darurat), 3 days duration
        $this->travelTo(Carbon::create(2026, 12, 1, 9, 0, 0));
        $r1 = Report::create([
            'user_id' => $pelapor->id,
            'judul' => 'Panel Listrik Lab Jaringan Korsleting',
            'kategori' => 'AC Lab & Utilitas Laboratorium',
            'detail_kategori' => 'Stopkontak & Panel Listrik Lab',
            'severity_level' => Report::SEVERITY_RINGAN,
            'verified_severity_level' => Report::SEVERITY_DARURAT,
            'severity_verified_by' => $adminIf->id,
            'severity_verified_at' => Carbon::create(2026, 12, 1, 10, 0, 0),
            'lokasi_fisik' => 'Fakultas Teknik Gedung Laboratorium Informatika — Lantai 2 Lab Jaringan',
            'lat' => -0.05585,
            'lng' => 109.34515,
            'email_pelapor' => $pelapor->email,
            'nama_pelapor' => $pelapor->name,
            'voting' => 42,
            'status' => 'Selesai',
            'status_geofence' => 'Informatika',
            'catatan_pelapor' => 'Bau kabel terbakar di dekat rak server.',
            'foto_url' => '/storage/reports/panel_if.jpg',
            'nomor_spk' => 'SPK/FT-IF/2026/001',
            'catatan_teknisi' => 'Penggantian MCB 3 fasa dan isolasi ulang jalur utama telah selesai diuji.',
            'catatan_moderasi' => 'Prioritas darurat keselamatan laboratorium.',
        ]);

        $this->travelTo(Carbon::create(2026, 12, 2, 8, 0, 0));
        ActivityLog::create([
            'user_id' => $adminFt->id,
            'category' => 'moderasi',
            'action' => 'Terbitkan SPK',
            'target_type' => Report::class,
            'target_id' => $r1->id,
            'metadata' => ['status' => 'Perbaikan', 'nomor_spk' => 'SPK/FT-IF/2026/001'],
        ]);

        $this->travelTo(Carbon::create(2026, 12, 4, 11, 0, 0));
        ActivityLog::create([
            'user_id' => $adminFt->id,
            'category' => 'moderasi',
            'action' => 'Selesai perbaikan',
            'target_type' => Report::class,
            'target_id' => $r1->id,
            'metadata' => ['status' => 'Selesai', 'nomor_spk' => 'SPK/FT-IF/2026/001'],
        ]);

        // Attach votes to ensure voting counts exist in DB but NEVER leak to Recap
        ReportVote::create([
            'report_id' => $r1->id,
            'user_id' => $pelapor->id,
            'voter_identifier' => 'user:'.$pelapor->id,
            'vote' => 'setuju',
            'lat' => -0.05585,
            'lng' => 109.34515,
        ]);

        // 2. Report IF #2: Perbaikan with SPK, Sedang
        $this->travelTo(Carbon::create(2026, 12, 3, 10, 0, 0));
        $r2 = Report::create([
            'user_id' => $pelapor->id,
            'judul' => 'AC Ruang Praktikum Pemrograman Bocor',
            'kategori' => 'AC Lab & Utilitas Laboratorium',
            'detail_kategori' => 'AC Lab / Pendingin Studio',
            'severity_level' => Report::SEVERITY_SEDANG,
            'lokasi_fisik' => 'Fakultas Teknik Gedung Laboratorium Informatika — Lantai 1 Ruang Lab Dasar',
            'lat' => -0.05580,
            'lng' => 109.34512,
            'voting' => 19,
            'status' => 'Perbaikan',
            'status_geofence' => 'Informatika',
            'foto_url' => '/storage/reports/ac_if.jpg',
            'nomor_spk' => 'SPK/FT-IF/2026/002',
            'catatan_teknisi' => 'Sedang dilakukan pembersihan pipa pembuangan kondensasi dan isi freon.',
        ]);

        // 3. Report SK (Prodi lain di bawah FT): Voting, Ringan, belum SPK
        $this->travelTo(Carbon::create(2026, 12, 4, 8, 30, 0));
        $r3 = Report::create([
            'user_id' => $pelapor->id,
            'judul' => 'Kursi Kuliah Prodi Sistem Komputer Patah',
            'kategori' => 'Perabotan & Inventaris Kelas',
            'detail_kategori' => 'Kursi Kuliah / Mahasiswa',
            'severity_level' => Report::SEVERITY_RINGAN,
            'lokasi_fisik' => 'Gedung Kuliah SK — Ruang SK-102',
            'lat' => -0.05635,
            'lng' => 109.34425,
            'voting' => 27,
            'status' => 'Voting',
            'status_geofence' => 'Sistem Komputer',
            'foto_url' => '/storage/reports/kursi_sk.jpg',
            'catatan_moderasi' => 'Diteruskan ke validasi warga kampus.',
        ]);

        // 4. Report Shared Faculty FT (Fasilitas Bersama FT): Ditolak
        $this->travelTo(Carbon::create(2026, 12, 4, 13, 0, 0));
        $r4 = Report::create([
            'user_id' => $pelapor->id,
            'judul' => 'Lampu Taman Dekanat FT Redup',
            'kategori' => 'Taman Gedung, Papan Arah & Penerangan Luar',
            'detail_kategori' => 'Lampu Taman & Penerangan Outdoor',
            'severity_level' => Report::SEVERITY_RINGAN,
            'lokasi_fisik' => 'Fakultas Teknik Gedung Dekanat FT — Area Parkir Utama',
            'lat' => -0.05630,
            'lng' => 109.34520,
            'voting' => 0,
            'status' => 'Ditolak',
            'status_geofence' => 'Fakultas Teknik',
            'foto_url' => '/storage/reports/lampu_ft.jpg',
            'catatan_moderasi' => 'Laporan duplikat dengan tiket pemeliharaan rutin sebelumnya.',
        ]);

        // 5. Report FMIPA (Fakultas lain): Menunggu, Darurat
        $this->travelTo(Carbon::create(2026, 12, 5, 9, 0, 0));
        $r5 = Report::create([
            'user_id' => $pelapor->id,
            'judul' => 'Lemari Asam Lab Kimia FMIPA Rusak',
            'kategori' => 'AC Lab & Utilitas Laboratorium',
            'detail_kategori' => 'Exhaust Fan / Sirkulasi Udara & Air Lab',
            'severity_level' => Report::SEVERITY_DARURAT,
            'lokasi_fisik' => 'Gedung Kimia FMIPA — Lab Kimia Analitik',
            'lat' => -0.05660,
            'lng' => 109.34400,
            'voting' => 0,
            'status' => 'Menunggu',
            'status_geofence' => $kim->name,
            'foto_url' => '/storage/reports/kimia_mipa.jpg',
            'nomor_spk' => 'SPK/FMIPA/2026/010',
            'catatan_teknisi' => 'Motor blower lemari asam perlu diganti.',
        ]);

        // 6. Report Zona Umum UNTAN: Perbaikan dengan SPK
        $this->travelTo(Carbon::create(2026, 12, 5, 14, 0, 0));
        $r6 = Report::create([
            'user_id' => $pelapor->id,
            'judul' => 'Jalan Utama Bundaran UNTAN Berlubang',
            'kategori' => 'Area Parkiran & Akses Luar Gedung',
            'detail_kategori' => 'Area Parkiran (Paving / Aspal / Marka)',
            'severity_level' => Report::SEVERITY_SEDANG,
            'lokasi_fisik' => 'Kawasan Universitas Tanjungpura (UNTAN) — Jalur Utama Gerbang Depan',
            'lat' => -0.05530,
            'lng' => 109.34300,
            'voting' => 55,
            'status' => 'Perbaikan',
            'status_geofence' => 'Kawasan Universitas Tanjungpura (UNTAN)',
            'foto_url' => '/storage/reports/jalan_untan.jpg',
            'nomor_spk' => 'SPK/BMN/2026/077',
            'catatan_teknisi' => 'Penambalan aspal dingin dijadwalkan besok pagi.',
        ]);

        $this->travelTo(Carbon::create(2026, 12, 6, 10, 0, 0));

        return compact(
            'ft',
            'fmipa',
            'if',
            'sk',
            'kim',
            'superAdmin',
            'adminFt',
            'adminIf',
            'pelapor',
            'gedungLabIf',
            'r1',
            'r2',
            'r3',
            'r4',
            'r5',
            'r6'
        );
    }

    protected function tearDown(): void
    {
        $this->travelBack();
        parent::tearDown();
    }

    public function test_rbac_hierarchy_and_url_manipulation_protection_across_all_roles(): void
    {
        $ctx = $this->seedCompleteRecapScenario();

        // 1. Pelapor cannot access any recap endpoint
        $this->actingAs($ctx['pelapor'])->get(route('rekapitulasi'))->assertRedirect(route('lapor'));
        $this->actingAs($ctx['pelapor'])->get(route('rekapitulasi.cetak'))->assertRedirect(route('lapor'));
        $this->actingAs($ctx['pelapor'])->get(route('rekapitulasi.export'))->assertRedirect(route('lapor'));
        $this->actingAs($ctx['pelapor'])->get(route('rekapitulasi.spk'))->assertRedirect(route('lapor'));
        $this->actingAs($ctx['pelapor'])->get(route('rekapitulasi.spk.single', $ctx['r1']))->assertRedirect(route('lapor'));

        // 2. Super Admin sees all 6 reports grouped by Fakultas / Zona Umum
        $resSuper = $this->actingAs($ctx['superAdmin'])->get(route('rekapitulasi', ['per_page' => 25]));
        $resSuper->assertOk();
        $resSuper->assertViewHas('summary', fn (array $s) => $s['total'] === 6);
        $resSuper->assertSee('Fakultas Teknik');
        $resSuper->assertSee('Fakultas MIPA');
        $resSuper->assertSee('Zona Umum / Fasilitas Bersama UNTAN');
        $resSuper->assertSee($ctx['r1']->kode_laporan);
        $resSuper->assertSee($ctx['r5']->kode_laporan);
        $resSuper->assertSee($ctx['r6']->kode_laporan);

        // 3. Admin Fakultas Teknik sees ONLY FT reports (r1, r2, r3, r4 = 4 reports), grouped by Prodi / Fasilitas Bersama FT
        $resFt = $this->actingAs($ctx['adminFt'])->get(route('rekapitulasi', ['per_page' => 25]));
        $resFt->assertOk();
        $resFt->assertViewHas('summary', fn (array $s) => $s['total'] === 4);
        $resFt->assertSee('Program Studi Informatika');
        $resFt->assertSee('Program Studi Sistem Komputer');
        $resFt->assertSee('Fasilitas Bersama Fakultas Teknik');
        $resFt->assertDontSee($ctx['r5']->kode_laporan); // FMIPA excluded
        $resFt->assertDontSee($ctx['r6']->kode_laporan); // Zona Umum UNTAN excluded

        // Admin Fakultas manipulation via URL parameters must be forbidden (403)
        $this->actingAs($ctx['adminFt'])
            ->get(route('rekapitulasi', ['fakultas' => 'Fakultas MIPA']))
            ->assertForbidden();
        $this->actingAs($ctx['adminFt'])
            ->get(route('rekapitulasi.export', ['prodi' => 'Kimia']))
            ->assertForbidden();
        $this->actingAs($ctx['adminFt'])
            ->get(route('rekapitulasi.spk.single', $ctx['r5']))
            ->assertForbidden();

        // 4. Admin Prodi Informatika sees ONLY Informatika reports (r1, r2 = 2 reports), grouped by Gedung / Ruangan
        $resIf = $this->actingAs($ctx['adminIf'])->get(route('rekapitulasi', ['per_page' => 25]));
        $resIf->assertOk();
        $resIf->assertViewHas('summary', fn (array $s) => $s['total'] === 2);
        $resIf->assertSee('Gedung Laboratorium Informatika');
        $resIf->assertSee($ctx['r1']->kode_laporan);
        $resIf->assertSee($ctx['r2']->kode_laporan);
        $resIf->assertDontSee($ctx['r3']->kode_laporan); // Sistem Komputer excluded
        $resIf->assertDontSee($ctx['r4']->kode_laporan); // Shared FT excluded
        $resIf->assertDontSee($ctx['r5']->kode_laporan); // FMIPA excluded

        // Admin Prodi can pivot grouping to Kelompok Kategori Fasilitas within own Prodi
        $resIfKat = $this->actingAs($ctx['adminIf'])->get(route('rekapitulasi', ['group_by' => 'kategori_group']));
        $resIfKat->assertOk();
        $resIfKat->assertSee('Laboratorium / Studio');

        // Admin Prodi manipulation via URL parameters must be forbidden (403)
        $this->actingAs($ctx['adminIf'])
            ->get(route('rekapitulasi', ['prodi' => 'Sistem Komputer']))
            ->assertForbidden();
        $this->actingAs($ctx['adminIf'])
            ->get(route('rekapitulasi.cetak', ['fakultas' => 'Fakultas MIPA']))
            ->assertForbidden();
        $this->actingAs($ctx['adminIf'])
            ->get(route('rekapitulasi.spk.single', $ctx['r6']))
            ->assertForbidden();
    }

    public function test_pagination_on_dashboard_while_print_and_export_include_all_filtered_records(): void
    {
        $ctx = $this->seedCompleteRecapScenario();

        // Add 2 more reports so Super Admin has 8 total reports (> 5 default per_page)
        for ($i = 1; $i <= 2; $i++) {
            Report::create([
                'user_id' => $ctx['pelapor']->id,
                'judul' => "Tambahan Laporan Uji Paginasi #{$i}",
                'kategori' => 'Perabotan & Inventaris Kelas',
                'detail_kategori' => 'Meja Kuliah / Meja Dosen',
                'severity_level' => Report::SEVERITY_RINGAN,
                'lokasi_fisik' => "Fakultas Teknik — Ruang Kelas B{$i}",
                'lat' => -0.05625,
                'lng' => 109.34510,
                'status' => 'Menunggu',
                'status_geofence' => 'Fakultas Teknik',
                'foto_url' => '/storage/reports/extra.jpg',
            ]);
        }

        $allReports = Report::orderBy('created_at', 'desc')->orderBy('id', 'desc')->get();
        $this->assertCount(8, $allReports);

        // Dashboard page 1 shows 5 items in paginator, while summary & matrix cover all 8
        $dashPage1 = $this->actingAs($ctx['superAdmin'])->get(route('rekapitulasi'));
        $dashPage1->assertOk();
        $dashPage1->assertViewHas('summary', fn (array $s) => $s['total'] === 8);
        $dashPage1->assertViewHas('paginator', fn ($p) => $p->count() === 5 && $p->total() === 8 && $p->lastPage() === 2);

        // Dashboard page 2 shows remaining 3 items
        $dashPage2 = $this->actingAs($ctx['superAdmin'])->get(route('rekapitulasi', ['page' => 2]));
        $dashPage2->assertOk();
        $dashPage2->assertViewHas('paginator', fn ($p) => $p->count() === 3 && $p->currentPage() === 2);

        // Official Print endpoint renders ALL 8 report codes without pagination
        $printRes = $this->actingAs($ctx['superAdmin'])->get(route('rekapitulasi.cetak'));
        $printRes->assertOk();
        foreach ($allReports as $rep) {
            $printRes->assertSee($rep->kode_laporan);
        }

        // CSV Export endpoint outputs ALL 8 report codes without pagination
        $csvContent = $this->actingAs($ctx['superAdmin'])
            ->get(route('rekapitulasi.export'))
            ->streamedContent();

        foreach ($allReports as $rep) {
            $this->assertStringContainsString($rep->kode_laporan, $csvContent);
        }
    }

    public function test_filters_and_calculations_are_consistent_across_dashboard_print_and_export(): void
    {
        $ctx = $this->seedCompleteRecapScenario();

        // Check overall KPI & Matrix calculations for Super Admin (6 reports):
        // Effective severities: r1=darurat (verified overrides ringan!), r5=darurat => 2 darurat; r2=sedang, r6=sedang => 2 sedang; r3=ringan, r4=ringan => 2 ringan
        // Statuses: r5=Menunggu, r3=Voting => Menunggu&Voting=2; r2,r6=Perbaikan => 2; r1=Selesai => 1; r4=Ditolak => 1
        // Completion ratio: 1 / 6 * 100 = 16.7% -> "16,7%"
        $dash = $this->actingAs($ctx['superAdmin'])->get(route('rekapitulasi'));
        $dash->assertOk();
        $dash->assertViewHas('summary', function (array $s) {
            return $s['total'] === 6
                && $s['darurat'] === 2
                && $s['sedang'] === 2
                && $s['ringan'] === 2
                && $s['menunggu_voting'] === 2
                && $s['perbaikan'] === 2
                && $s['selesai'] === 1
                && $s['ditolak'] === 1
                && $s['rasio_selesai_formatted'] === '16,7%';
        });

        // Verify Matrix TOTAL row equals sum without double counting
        $dash->assertViewHas('matrix', function (array $matrix) {
            $sumRowTotals = array_sum(array_column($matrix['rows'], 'total'));

            return $sumRowTotals === 6
                && $matrix['total']['total'] === 6
                && $matrix['total']['rasio_selesai_formatted'] === '16,7%';
        });

        // Combined Filter Test: fakultas=Fakultas Teknik + kategori=AC Lab & Utilitas Laboratorium + dampak=darurat
        // Should match ONLY r1 (since r1 was verified as darurat by admin, while r2 is sedang)
        $filterParams = [
            'start_date' => '2026-12-01',
            'end_date' => '2026-12-05',
            'fakultas' => 'Fakultas Teknik',
            'prodi' => 'Informatika',
            'gedung' => 'Gedung Laboratorium Informatika',
            'kategori' => 'AC Lab & Utilitas Laboratorium',
            'subkategori' => 'Stopkontak & Panel Listrik Lab',
            'status' => 'Selesai',
            'dampak' => 'darurat',
            'nomor_spk' => 'SPK/FT-IF/2026/001',
        ];

        $filteredDash = $this->actingAs($ctx['superAdmin'])->get(route('rekapitulasi', $filterParams));
        $filteredDash->assertOk();
        $filteredDash->assertViewHas('summary', fn (array $s) => $s['total'] === 1 && $s['selesai'] === 1 && $s['rasio_selesai_formatted'] === '100,0%');

        $filteredPrint = $this->actingAs($ctx['superAdmin'])->get(route('rekapitulasi.cetak', $filterParams));
        $filteredPrint->assertOk();
        $filteredPrint->assertSee($ctx['r1']->kode_laporan);
        $filteredPrint->assertDontSee($ctx['r2']->kode_laporan);
        $filteredPrint->assertSee('3 hari'); // Dec 1 09:00 -> Dec 4 11:00 = 3 days

        $filteredCsv = $this->actingAs($ctx['superAdmin'])
            ->get(route('rekapitulasi.export', $filterParams))
            ->streamedContent();
        $this->assertStringContainsString($ctx['r1']->kode_laporan, $filteredCsv);
        $this->assertStringNotContainsString($ctx['r2']->kode_laporan, $filteredCsv);

        // Zero-report filter handles 0% safely without division by zero
        $emptyDash = $this->actingAs($ctx['superAdmin'])->get(route('rekapitulasi', ['nomor_spk' => 'SPK/TIDAK-ADA/999']));
        $emptyDash->assertOk();
        $emptyDash->assertViewHas('summary', fn (array $s) => $s['total'] === 0 && $s['rasio_selesai_formatted'] === '0,0%');

        // Individual Filter Checks:
        // a) Filter Tanggal saja (2026-12-05 -> r5 & r6 = 2 reports)
        $this->actingAs($ctx['superAdmin'])
            ->get(route('rekapitulasi', ['start_date' => '2026-12-05', 'end_date' => '2026-12-05']))
            ->assertOk()
            ->assertViewHas('summary', fn (array $s) => $s['total'] === 2);

        // Invalid date range (end_date < start_date) rejected by validation
        $this->actingAs($ctx['superAdmin'])
            ->from(route('rekapitulasi'))
            ->get(route('rekapitulasi', ['start_date' => '2026-12-06', 'end_date' => '2026-12-01']))
            ->assertRedirect(route('rekapitulasi'))
            ->assertSessionHasErrors(['end_date']);

        // b) Filter Fakultas Zona Umum saja (r6 = 1 report)
        $this->actingAs($ctx['superAdmin'])
            ->get(route('rekapitulasi', ['fakultas' => '__ZONA_UMUM__']))
            ->assertOk()
            ->assertViewHas('summary', fn (array $s) => $s['total'] === 1);

        // c) Filter Prodi Fasilitas Bersama Fakultas pada Admin FT (r4 = 1 report)
        $this->actingAs($ctx['adminFt'])
            ->get(route('rekapitulasi', ['prodi' => '__FASILITAS_FAKULTAS__']))
            ->assertOk()
            ->assertViewHas('summary', fn (array $s) => $s['total'] === 1 && $s['ditolak'] === 1);

        // d) Filter Status saja (Perbaikan -> r2 & r6 = 2 reports)
        $this->actingAs($ctx['superAdmin'])
            ->get(route('rekapitulasi', ['status' => 'Perbaikan']))
            ->assertOk()
            ->assertViewHas('summary', fn (array $s) => $s['total'] === 2 && $s['perbaikan'] === 2);

        // e) Filter Kategori saja ('AC Lab & Utilitas Laboratorium' -> r1, r2, r5 = 3 reports)
        $this->actingAs($ctx['superAdmin'])
            ->get(route('rekapitulasi', ['kategori' => 'AC Lab & Utilitas Laboratorium']))
            ->assertOk()
            ->assertViewHas('summary', fn (array $s) => $s['total'] === 3);

        // f) Filter Tingkat Dampak saja ('sedang' -> r2 & r6 = 2 reports)
        $this->actingAs($ctx['superAdmin'])
            ->get(route('rekapitulasi', ['dampak' => 'sedang']))
            ->assertOk()
            ->assertViewHas('summary', fn (array $s) => $s['total'] === 2 && $s['sedang'] === 2);
    }

    public function test_official_recap_and_spk_print_documents_structure_and_non_mutating_behavior(): void
    {
        $ctx = $this->seedCompleteRecapScenario();

        // 1. Official Recap Document (A4 Landscape + Dynamic Letterhead per Role)
        $rekapSuper = $this->actingAs($ctx['superAdmin'])->get(route('rekapitulasi.cetak'));
        $rekapSuper->assertOk();
        $rekapSuper->assertSee('size: A4 landscape;', false);
        $rekapSuper->assertSee('KEMENTERIAN PENDIDIKAN TINGGI, SAINS, DAN TEKNOLOGI');
        $rekapSuper->assertSee('UNIVERSITAS TANJUNGPURA');
        $rekapSuper->assertSee('SUBBAGIAN BMN & SARPRAS');
        $rekapSuper->assertSee('LAPORAN REKAPITULASI KERUSAKAN FASILITAS');
        $rekapSuper->assertSee('display: table-header-group;', false);
        $rekapSuper->assertSee('signature-block', false);
        $rekapSuper->assertSee('Budi Santoso, S.T.');
        $rekapSuper->assertSee('Penggantian MCB 3 fasa dan isolasi ulang jalur utama telah selesai diuji.');

        $rekapFt = $this->actingAs($ctx['adminFt'])->get(route('rekapitulasi.cetak'));
        $rekapFt->assertOk();
        $rekapFt->assertSee('FAKULTAS TEKNIK');
        $rekapFt->assertSee('Ir. Hendra Wijaya, M.T.');

        $rekapIf = $this->actingAs($ctx['adminIf'])->get(route('rekapitulasi.cetak'));
        $rekapIf->assertOk();
        $rekapIf->assertSee('PROGRAM STUDI INFORMATIKA');
        $rekapIf->assertSee('Rina Kartika, S.Kom., M.Cs.');

        // 2. SPK Document (A4 Portrait, Single & Collective)
        $spkCollectiveFt = $this->actingAs($ctx['adminFt'])->get(route('rekapitulasi.spk'));
        $spkCollectiveFt->assertOk();
        $spkCollectiveFt->assertSee('SPK/FT-IF/2026/001');
        $spkCollectiveFt->assertSee('SPK/FT-IF/2026/002');
        $spkCollectiveFt->assertDontSee('SPK/FMIPA/2026/010'); // Out of FT scope
        $spkCollectiveFt->assertDontSee('SPK/BMN/2026/077'); // Out of FT scope

        $spkSingle = $this->actingAs($ctx['adminIf'])->get(route('rekapitulasi.spk.single', $ctx['r1']));
        $spkSingle->assertOk();
        $spkSingle->assertSee('size: A4 portrait;', false);
        $spkSingle->assertSee('SURAT PERINTAH KERJA (SPK) PERBAIKAN FASILITAS');
        $spkSingle->assertSee('SPK/FT-IF/2026/001');
        $spkSingle->assertSee($ctx['r1']->kode_laporan);
        $spkSingle->assertSee('-0.05585000, 109.34515000');
        $spkSingle->assertSee('Nama Terang & Paraf Teknisi');

        // 3. Report without SPK must NOT auto-generate SPK when attempting to print single SPK
        $statusBefore = $ctx['r3']->status;
        $this->actingAs($ctx['superAdmin'])
            ->get(route('rekapitulasi.spk.single', $ctx['r3']))
            ->assertStatus(422);

        $ctx['r3']->refresh();
        $this->assertNull($ctx['r3']->nomor_spk);
        $this->assertSame($statusBefore, $ctx['r3']->status);
    }

    public function test_csv_export_columns_single_line_formatting_utf8_bom_and_formula_injection_protection(): void
    {
        $ctx = $this->seedCompleteRecapScenario();

        // Create a report with multi-line notes and dangerous spreadsheet formula characters
        $formulaReport = Report::create([
            'user_id' => $ctx['pelapor']->id,
            'judul' => "=HYPERLINK(\"http://evil.example\",\"Klik\")\r\nBaris Kedua",
            'kategori' => 'Perabotan & Inventaris Kelas',
            'detail_kategori' => '+SUM(1,2)',
            'severity_level' => Report::SEVERITY_SEDANG,
            'lokasi_fisik' => 'Gedung Laboratorium Informatika — Ruang Rapat',
            'lat' => -0.05582,
            'lng' => 109.34518,
            'status' => 'Ditolak',
            'status_geofence' => 'Informatika',
            'foto_url' => '/storage/reports/test.jpg',
            'catatan_moderasi' => "@SUM(A1:A10)\nAlasan baris kedua dengan karakter Indonesia: kerusakan ringan.",
        ]);

        $response = $this->actingAs($ctx['adminIf'])->get(route('rekapitulasi.export'));
        $response->assertOk();
        $this->assertStringStartsWith('text/csv', (string) $response->headers->get('Content-Type'));

        $rawCsv = $response->streamedContent();

        // Check UTF-8 BOM
        $this->assertTrue(str_starts_with($rawCsv, "\xEF\xBB\xBF"));

        $cleanCsv = substr($rawCsv, 3);
        $lines = array_values(array_filter(explode("\n", trim($cleanCsv)), fn ($l) => trim($l) !== ''));

        // Admin IF has r1, r2, and formulaReport = 1 header + 3 data lines (strictly 1 line per report!)
        $this->assertCount(4, $lines);

        $headers = str_getcsv($lines[0]);
        $this->assertSame([
            'Kode Laporan',
            'Tanggal Lapor',
            'Wilayah / Scope',
            'Fakultas',
            'Program Studi',
            'Gedung',
            'Detail Lokasi / Ruang',
            'Kategori',
            'Subkategori',
            'Judul Laporan',
            'Dampak Awal',
            'Dampak Verifikasi Admin',
            'Dampak Efektif',
            'Nomor SPK',
            'Tanggal SPK',
            'Status',
            'Durasi Penanganan',
            'Catatan Teknisi',
            'Keterangan Penyelesaian',
            'Alasan Penolakan',
            'Latitude',
            'Longitude',
        ], $headers);

        $parsedRows = array_map(fn ($line) => str_getcsv($line), array_slice($lines, 1));
        $byKode = [];
        foreach ($parsedRows as $row) {
            $this->assertCount(22, $row);
            $byKode[$row[0]] = $row;
        }

        $fRow = $byKode[$formulaReport->kode_laporan];
        // Formula injection neutralized with leading apostrophe and newlines flattened to single space
        $this->assertStringStartsWith("'=", $fRow[9]);
        $this->assertStringStartsWith("'+", $fRow[8]);
        $this->assertStringStartsWith("'@", $fRow[19]);
        $this->assertStringNotContainsString("\n", $fRow[9]);
        $this->assertStringNotContainsString("\r", $fRow[9]);

        // Coordinates remain accurate negative/positive decimals without apostrophe corruption
        $this->assertSame('-0.05582000', $fRow[20]);
        $this->assertSame('109.34518000', $fRow[21]);
    }

    public function test_zero_voting_counts_leak_in_any_recap_output_while_public_voting_remains_intact(): void
    {
        $ctx = $this->seedCompleteRecapScenario();

        // Add distinct recognizable vote counts on r3 (status Voting) & r1 (status Selesai)
        $ctx['r3']->update(['voting' => 731]);
        $ctx['r1']->update(['voting' => 842]);

        $dashHtml = $this->actingAs($ctx['superAdmin'])->get(route('rekapitulasi'))->getContent();
        $printHtml = $this->actingAs($ctx['superAdmin'])->get(route('rekapitulasi.cetak'))->getContent();
        $spkHtml = $this->actingAs($ctx['superAdmin'])->get(route('rekapitulasi.spk'))->getContent();
        $spkSingleHtml = $this->actingAs($ctx['superAdmin'])->get(route('rekapitulasi.spk.single', $ctx['r1']))->getContent();
        $csvOut = $this->actingAs($ctx['superAdmin'])->get(route('rekapitulasi.export'))->streamedContent();

        $forbiddenTerms = [
            'setujuCount',
            'tidakCount',
            'setuju_count',
            'tidak_count',
            'Jumlah Setuju',
            'Jumlah Tidak Setuju',
            'Tidak Setuju',
            'Persentase Setuju',
            'Total Suara',
            '731',
            '842',
        ];

        foreach ([$dashHtml, $printHtml, $spkHtml, $spkSingleHtml, $csvOut] as $output) {
            foreach ($forbiddenTerms as $term) {
                $this->assertStringNotContainsString(
                    $term,
                    (string) $output,
                    "Forbidden voting info [{$term}] must never appear in recap output."
                );
            }
        }

        // Meanwhile, public validation page (/validasi) STILL displays and processes public voting normally!
        $validasiRes = $this->get(route('validasi'));
        $validasiRes->assertOk();
        $validasiRes->assertSee('731');
    }
}
