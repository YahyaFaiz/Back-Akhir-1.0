<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Faculty;
use App\Models\Geofence;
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

        $pelapor = User::factory()->create([
            'role' => User::ROLE_PELAPOR,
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

        $response = $this->actingAs($pelapor)->from(route('lapor'))->post(route('lapor.store'), [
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

        $pelapor = User::factory()->create([
            'role' => User::ROLE_PELAPOR,
        ]);

        // Coordinate far outside UNTAN polygon
        $response = $this->actingAs($pelapor)->from(route('lapor'))->post(route('lapor.store'), [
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

    public function test_guest_sees_lapor_menu_and_accessing_buat_laporan_redirects_to_login_then_returns_after_login(): void
    {
        $user = User::factory()->create([
            'email' => 'mahasiswa.lapor@mhs.untan.ac.id',
            'role' => User::ROLE_PELAPOR,
        ]);

        // 1. Guest sees Lapor menu in navbar on Home and Validasi pages
        $homeResponse = $this->get(route('home'));
        $homeResponse->assertOk();
        $homeResponse->assertSee('href="'.route('lapor').'"', false);
        $homeResponse->assertSee('Lapor');

        // 2. Guest clicking Lapor menu or opening /lapor directly is redirected to Login
        $laporResponse = $this->get(route('lapor'));
        $laporResponse->assertRedirect(route('login'));

        // 3. Guest attempting POST /lapor directly without login is redirected to Login and does not store report
        $storeResponse = $this->post(route('lapor.store'), [
            'judul' => 'Percobaan Tanpa Login',
            'lat' => -0.05585,
            'lng' => 109.34515,
            'photo_data' => $this->sampleBase64Png(),
        ]);
        $storeResponse->assertRedirect(route('login'));
        $this->assertSame(0, Report::count());

        // 4. After logging in, user is redirected back to Buat Laporan (/lapor), not /dashboard
        $loginResponse = $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'password',
        ]);
        $loginResponse->assertRedirect(route('lapor'));
        $this->assertAuthenticatedAs($user);

        // 5. Logged-in user with role pelapor can access Buat Laporan page normally
        $this->get(route('lapor'))->assertOk();
    }

    public function test_guest_can_view_validasi_page_but_voting_setuju_or_tidak_requires_login_and_returns_to_validasi(): void
    {
        $voter = User::factory()->create([
            'email' => 'voter.untan@mhs.untan.ac.id',
            'role' => User::ROLE_PELAPOR,
        ]);

        $report = Report::create([
            'judul' => 'Wastafel Gedung Kuliah Bocor',
            'kategori' => 'Sanitasi & Air',
            'lokasi_fisik' => 'Fakultas Teknik',
            'lat' => -0.05620,
            'lng' => 109.34510,
            'email_pelapor' => 'pelapor.awal@mhs.untan.ac.id',
            'nama_pelapor' => 'Mahasiswa',
            'voting' => 0,
            'status' => 'Voting',
            'status_geofence' => 'Fakultas Teknik',
            'foto_url' => '/storage/reports/wastafel.png',
        ]);

        // 1. Guest can view Validasi page and see report waiting for validation
        $validasiPage = $this->get(route('validasi'));
        $validasiPage->assertOk();
        $validasiPage->assertSee('Wastafel Gedung Kuliah Bocor');
        $validasiPage->assertSee("selectVote('setuju')", false);
        $validasiPage->assertSee("selectVote('tidak')", false);

        // 2. Guest trying to vote Setuju via web request is redirected to Login & database unchanged
        $guestSetujuWeb = $this->from(route('validasi'))->post(route('validasi.vote', $report), [
            'vote' => 'setuju',
            'comment' => 'Wastafel memang bocor parah.',
            'lat' => -0.05622,
            'lng' => 109.34512,
        ]);
        $guestSetujuWeb->assertRedirect(route('login'));
        $this->assertSame(0, $report->fresh()->voting);
        $this->assertSame(0, ReportVote::count());

        // 3. Guest trying to vote Tidak Setuju via web request is redirected to Login & database unchanged
        $guestTidakWeb = $this->from(route('validasi'))->post(route('validasi.vote', $report), [
            'vote' => 'tidak',
            'comment' => 'Sudah diperbaiki kemarin.',
            'lat' => -0.05622,
            'lng' => 109.34512,
        ]);
        $guestTidakWeb->assertRedirect(route('login'));
        $this->assertSame(0, $report->fresh()->voting);
        $this->assertSame(0, ReportVote::count());

        // 4. Direct unauthenticated JSON endpoint requests (Setuju & Tidak Setuju) are rejected with 401
        $this->postJson(route('validasi.vote', $report), [
            'vote' => 'setuju',
            'comment' => 'Coba tembak endpoint langsung setuju.',
            'lat' => -0.05622,
            'lng' => 109.34512,
        ])->assertUnauthorized();

        $this->postJson(route('validasi.vote', $report), [
            'vote' => 'tidak',
            'comment' => 'Coba tembak endpoint langsung tidak.',
            'lat' => -0.05622,
            'lng' => 109.34512,
        ])->assertUnauthorized();

        $this->assertSame(0, $report->fresh()->voting);
        $this->assertSame(0, ReportVote::count());

        // 5. Guest redirected from Validasi voting button (/login?redirect=/validasi) returns to /validasi after login
        $this->get(route('login', ['redirect' => route('validasi', [], false)]))->assertOk();

        $loginResponse = $this->post(route('login.store'), [
            'email' => $voter->email,
            'password' => 'password',
            'redirect' => route('validasi', [], false),
        ]);
        $loginResponse->assertRedirect(route('validasi'));
        $this->assertAuthenticatedAs($voter);

        // 6. Logged-in user can now vote on the report following existing validation rules
        $voteResponse = $this->actingAs($voter)->postJson(route('validasi.vote', $report), [
            'vote' => 'setuju',
            'comment' => 'Benar, wastafel bocor di lantai 1.',
            'lat' => -0.05622,
            'lng' => 109.34512,
        ]);
        $voteResponse->assertOk()
            ->assertJson(['voting' => 1]);

        $this->assertSame(1, $report->fresh()->voting);
        $this->assertDatabaseHas('report_votes', [
            'report_id' => $report->id,
            'user_id' => $voter->id,
            'vote' => 'setuju',
        ]);
    }

    public function test_login_redirect_parameter_ignores_external_or_unsafe_redirect_urls(): void
    {
        $user = User::factory()->create([
            'email' => 'aman@mhs.untan.ac.id',
            'role' => User::ROLE_PELAPOR,
        ]);

        $this->get(route('login', ['redirect' => 'https://evil.example.com/phishing']))->assertOk();

        $response = $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'password',
            'redirect' => '//evil.example.com/phishing',
        ]);

        $response->assertRedirect(route('dashboard', absolute: false));
    }

    public function test_entry_location_check_allows_user_inside_untan_and_blocks_user_outside_or_without_valid_gps(): void
    {
        $this->seed([
            FacultyStudyProgramSeeder::class,
            GeofenceSeeder::class,
        ]);

        $pelapor = User::factory()->create([
            'role' => User::ROLE_PELAPOR,
        ]);

        // 1. User inside UNTAN polygon with good GPS accuracy can enter Buat Laporan
        $insideEntry = $this->actingAs($pelapor)->get(route('lapor', [
            'lat' => -0.05620,
            'lng' => 109.34500,
            'accuracy' => 15,
        ]));
        $insideEntry->assertOk();
        $insideEntry->assertSee('Lokasi di Dalam Zona UNTAN');

        // 2. User outside UNTAN polygon is blocked from Buat Laporan (403) with clear warning
        $outsideEntry = $this->actingAs($pelapor)->get(route('lapor', [
            'lat' => -0.08500,
            'lng' => 109.38000,
            'accuracy' => 12,
        ]));
        $outsideEntry->assertForbidden();
        $outsideEntry->assertSee('Lokasi di Luar Zona UNTAN');

        // 3. User denying GPS permission is blocked (403)
        $deniedEntry = $this->actingAs($pelapor)->get(route('lapor', [
            'gps_error' => 'permission_denied',
        ]));
        $deniedEntry->assertForbidden();
        $deniedEntry->assertSee('Izin Akses Lokasi Ditolak');

        // 4. User with inactive/unavailable GPS is blocked (403)
        $unavailableEntry = $this->actingAs($pelapor)->get(route('lapor', [
            'gps_error' => 'position_unavailable',
        ]));
        $unavailableEntry->assertForbidden();
        $unavailableEntry->assertSee('GPS Perangkat Tidak Aktif');

        // 5. User with low GPS accuracy (> 100m) is blocked and asked to get a more accurate location
        $lowAccuracyEntry = $this->actingAs($pelapor)->get(route('lapor', [
            'lat' => -0.05620,
            'lng' => 109.34500,
            'accuracy' => 240,
        ]));
        $lowAccuracyEntry->assertForbidden();
        $lowAccuracyEntry->assertSee('Akurasi GPS Terlalu Rendah');

        $resolveLowAcc = $this->getJson(route('api.geo.resolve', [
            'lat' => -0.05620,
            'lng' => 109.34500,
            'accuracy' => 240,
        ]));
        $resolveLowAcc->assertOk()
            ->assertJson([
                'in_campus' => true,
                'accuracy_valid' => false,
                'can_report' => false,
                'status' => 'low_accuracy',
            ]);
    }

    public function test_second_location_check_after_photo_capture_blocks_user_who_moved_outside_untan_zone(): void
    {
        Storage::fake('public');
        $this->seed([
            FacultyStudyProgramSeeder::class,
            GeofenceSeeder::class,
        ]);

        $pelapor = User::factory()->create([
            'role' => User::ROLE_PELAPOR,
        ]);

        // Initial entry coordinate is inside UNTAN, but post-capture coordinate moved outside UNTAN
        $initialLat = -0.05620;
        $initialLng = 109.34500;
        $postCaptureLat = -0.07500;
        $postCaptureLng = 109.36500;

        // Resolve endpoint after photo capture detects outside_zone
        $resolveAfterCapture = $this->getJson(route('api.geo.resolve', [
            'lat' => $postCaptureLat,
            'lng' => $postCaptureLng,
            'accuracy' => 10,
        ]));
        $resolveAfterCapture->assertOk()
            ->assertJson([
                'in_campus' => false,
                'can_report' => false,
                'status' => 'outside_zone',
            ]);

        // Attempting to submit report after moving outside UNTAN is rejected by backend
        $submitAfterMovingOut = $this->actingAs($pelapor)->from(route('lapor'))->post(route('lapor.store'), [
            'judul' => 'Laporan Setelah Pindah Keluar Kampus',
            'category_name' => 'Infrastruktur',
            'initial_lat' => $initialLat,
            'initial_lng' => $initialLng,
            'lat' => $postCaptureLat,
            'lng' => $postCaptureLng,
            'accuracy' => 10,
            'photo_data' => $this->sampleBase64Png(),
        ]);

        $submitAfterMovingOut->assertRedirect(route('lapor'));
        $submitAfterMovingOut->assertSessionHas('error');
        $this->assertStringContainsString('Lokasi di Luar Zona UNTAN', (string) session('error'));
        $this->assertSame(0, Report::count());

        // Attempting to manipulate request by keeping post-capture inside UNTAN while initial_lat was outside UNTAN is also rejected
        $manipulatedInitial = $this->actingAs($pelapor)->from(route('lapor'))->post(route('lapor.store'), [
            'judul' => 'Manipulasi Koordinat Awal',
            'category_name' => 'Infrastruktur',
            'initial_lat' => -0.08500,
            'initial_lng' => 109.38000,
            'lat' => $initialLat,
            'lng' => $initialLng,
            'accuracy' => 10,
            'photo_data' => $this->sampleBase64Png(),
        ]);

        $manipulatedInitial->assertRedirect(route('lapor'));
        $manipulatedInitial->assertSessionHas('error');
        $this->assertSame(0, Report::count());

        // Attempting to submit with low GPS accuracy (> 100m) is rejected by backend
        $lowAccuracySubmit = $this->actingAs($pelapor)->from(route('lapor'))->post(route('lapor.store'), [
            'judul' => 'Laporan Akurasi Rendah',
            'category_name' => 'Infrastruktur',
            'initial_lat' => $initialLat,
            'initial_lng' => $initialLng,
            'lat' => $initialLat,
            'lng' => $initialLng,
            'accuracy' => 185,
            'photo_data' => $this->sampleBase64Png(),
        ]);

        $lowAccuracySubmit->assertRedirect(route('lapor'));
        $lowAccuracySubmit->assertSessionHas('error');
        $this->assertStringContainsString('Akurasi GPS terlalu rendah', (string) session('error'));
        $this->assertSame(0, Report::count());
    }

    public function test_position_exactly_on_untan_polygon_boundary_vertex_and_edge_is_accepted(): void
    {
        Storage::fake('public');
        $this->seed([
            FacultyStudyProgramSeeder::class,
            GeofenceSeeder::class,
        ]);

        $pelapor = User::factory()->create([
            'role' => User::ROLE_PELAPOR,
        ]);

        // GeofenceSeeder UNTAN polygon vertices: [-0.0550, 109.3420], [-0.0550, 109.3475], [-0.0580, 109.3475], [-0.0580, 109.3420]
        // 1. Exact vertex [-0.0550, 109.3420]
        $vertexResolve = $this->getJson(route('api.geo.resolve', [
            'lat' => -0.0550,
            'lng' => 109.3420,
            'accuracy' => 10,
        ]));
        $vertexResolve->assertOk()
            ->assertJson([
                'in_campus' => true,
                'can_report' => true,
                'status' => 'inside_zone',
            ]);

        // 2. Exact top boundary edge midpoint [-0.0550, 109.3450]
        $edgeLat = -0.0550;
        $edgeLng = 109.3450;

        $edgeResolve = $this->getJson(route('api.geo.resolve', [
            'lat' => $edgeLat,
            'lng' => $edgeLng,
            'accuracy' => 10,
        ]));
        $edgeResolve->assertOk()
            ->assertJson([
                'in_campus' => true,
                'can_report' => true,
                'status' => 'inside_zone',
            ]);

        $storeOnEdge = $this->actingAs($pelapor)->from(route('lapor'))->post(route('lapor.store'), [
            'judul' => 'Kerusakan Pagar Tepat di Batas Kampus',
            'category_name' => 'Area Luar / Outdoor Gedung',
            'initial_lat' => $edgeLat,
            'initial_lng' => $edgeLng,
            'lat' => $edgeLat,
            'lng' => $edgeLng,
            'accuracy' => 10,
            'photo_data' => $this->sampleBase64Png(),
        ]);

        $storeOnEdge->assertRedirect(route('lapor'));
        $storeOnEdge->assertSessionHas('success');
        $this->assertDatabaseHas('reports', [
            'judul' => 'Kerusakan Pagar Tepat di Batas Kampus',
        ]);
    }

    public function test_missing_or_invalid_untan_polygon_in_database_blocks_reporting_even_if_faculty_polygon_exists(): void
    {
        Storage::fake('public');
        $this->seed([
            FacultyStudyProgramSeeder::class,
            GeofenceSeeder::class,
        ]);

        $pelapor = User::factory()->create([
            'role' => User::ROLE_PELAPOR,
        ]);

        // Remove/deactivate UNTAN scope polygon while keeping Fakultas & Prodi polygons intact
        Geofence::where('scope', Geofence::SCOPE_UNTAN)->delete();

        $lat = -0.05585;
        $lng = 109.34515;

        // Resolve reports has_untan_polygon = false and in_campus = false
        $this->getJson(route('api.geo.resolve', ['lat' => $lat, 'lng' => $lng]))
            ->assertOk()
            ->assertJson([
                'in_campus' => false,
                'has_untan_polygon' => false,
                'can_report' => false,
                'status' => 'no_polygon',
            ]);

        // Entry check is blocked with 403
        $this->actingAs($pelapor)
            ->get(route('lapor', ['lat' => $lat, 'lng' => $lng]))
            ->assertForbidden()
            ->assertSee('Data Zona UNTAN Belum Tersedia');

        // Store report is rejected
        $this->actingAs($pelapor)
            ->from(route('lapor'))
            ->post(route('lapor.store'), [
                'judul' => 'Laporan Tanpa Polygon UNTAN',
                'lat' => $lat,
                'lng' => $lng,
                'photo_data' => $this->sampleBase64Png(),
            ])
            ->assertRedirect(route('lapor'))
            ->assertSessionHas('error');

        $this->assertSame(0, Report::count());

        // Create an invalid/degenerate UNTAN polygon (< 3 points) and ensure it is still rejected
        Geofence::create([
            'nama' => 'Kawasan Universitas Tanjungpura (UNTAN)',
            'scope' => Geofence::SCOPE_UNTAN,
            'luas' => '0 m²',
            'coordinates' => [
                [-0.0550, 109.3420],
                [-0.0560, 109.3430],
            ],
            'is_active' => true,
        ]);

        $this->actingAs($pelapor)
            ->from(route('lapor'))
            ->post(route('lapor.store'), [
                'judul' => 'Laporan Dengan Polygon Tidak Valid',
                'lat' => $lat,
                'lng' => $lng,
                'photo_data' => $this->sampleBase64Png(),
            ])
            ->assertRedirect(route('lapor'))
            ->assertSessionHas('error');

        $this->assertSame(0, Report::count());
    }

    public function test_updating_untan_polygon_on_pemetaanwilayah_dynamically_updates_location_verification(): void
    {
        Storage::fake('public');
        $this->seed([
            FacultyStudyProgramSeeder::class,
            GeofenceSeeder::class,
        ]);

        $superAdmin = User::factory()->create([
            'role' => User::ROLE_SUPER_ADMIN,
        ]);

        $pelapor = User::factory()->create([
            'role' => User::ROLE_PELAPOR,
        ]);

        $untanGeofence = Geofence::where('scope', Geofence::SCOPE_UNTAN)->firstOrFail();

        // Point (-0.0600, 109.3450) is initially OUTSIDE seeded UNTAN polygon [-0.0550..-0.0580, 109.3420..109.3475]
        $testLat = -0.0600;
        $testLng = 109.3450;

        $this->actingAs($pelapor)
            ->get(route('lapor', ['lat' => $testLat, 'lng' => $testLng]))
            ->assertForbidden();

        $this->actingAs($pelapor)
            ->from(route('lapor'))
            ->post(route('lapor.store'), [
                'judul' => 'Laporan Sebelum Perluasan Polygon',
                'lat' => $testLat,
                'lng' => $testLng,
                'photo_data' => $this->sampleBase64Png(),
            ])
            ->assertSessionHas('error');

        $this->assertSame(0, Report::count());

        // Super Admin updates UNTAN polygon via pemetaanwilayah endpoint (PUT /geofence/{geofence}) to include (-0.0600, 109.3450)
        $this->actingAs($superAdmin)
            ->putJson(route('geofence.update', $untanGeofence), [
                'nama' => 'Kawasan Universitas Tanjungpura (UNTAN)',
                'scope' => Geofence::SCOPE_UNTAN,
                'luas' => '1.800.000 m²',
                'coordinates' => [
                    [-0.0540, 109.3410],
                    [-0.0540, 109.3490],
                    [-0.0620, 109.3490],
                    [-0.0620, 109.3410],
                ],
            ])
            ->assertOk();

        // Now the exact same coordinate (-0.0600, 109.3450) is INSIDE the updated UNTAN polygon!
        $this->actingAs($pelapor)
            ->get(route('lapor', ['lat' => $testLat, 'lng' => $testLng, 'accuracy' => 15]))
            ->assertOk();

        $this->actingAs($pelapor)
            ->from(route('lapor'))
            ->post(route('lapor.store'), [
                'judul' => 'Laporan Setelah Perluasan Polygon UNTAN',
                'category_name' => 'Area Luar / Outdoor Gedung',
                'initial_lat' => $testLat,
                'initial_lng' => $testLng,
                'lat' => $testLat,
                'lng' => $testLng,
                'accuracy' => 15,
                'photo_data' => $this->sampleBase64Png(),
            ])
            ->assertRedirect(route('lapor'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('reports', [
            'judul' => 'Laporan Setelah Perluasan Polygon UNTAN',
        ]);
    }

    public function test_validasi_page_only_displays_admin_approved_voting_reports_with_complete_marker_data_and_dynamic_sync(): void
    {
        $this->seed([
            FacultyStudyProgramSeeder::class,
            GeofenceSeeder::class,
        ]);

        $superAdmin = User::factory()->create([
            'role' => User::ROLE_SUPER_ADMIN,
        ]);

        $voter1 = User::factory()->create(['role' => User::ROLE_PELAPOR]);
        $voter2 = User::factory()->create(['role' => User::ROLE_PELAPOR]);
        $voter3 = User::factory()->create(['role' => User::ROLE_PELAPOR]);

        $pendingReport = Report::create([
            'user_id' => $voter1->id,
            'judul' => 'Laporan Masih Pending Belum Disetujui',
            'kategori' => 'Fasilitas Kelas',
            'detail_kategori' => 'Proyektor',
            'lokasi_fisik' => 'Gedung A R.101',
            'lat' => -0.05580,
            'lng' => 109.34510,
            'email_pelapor' => $voter1->email,
            'nama_pelapor' => $voter1->name,
            'voting' => 0,
            'status' => 'Menunggu',
            'status_geofence' => 'Fakultas Teknik',
            'voting_radius' => 20,
            'foto_url' => '/storage/reports/pending.png',
        ]);

        $votingReport = Report::create([
            'user_id' => $voter1->id,
            'judul' => 'Laporan Layak Voting Lampu Koridor Mati',
            'kategori' => 'Kelistrikan',
            'detail_kategori' => 'Lampu & Penerangan',
            'lokasi_fisik' => 'Koridor Fakultas Teknik Lt.2',
            'lat' => -0.05590,
            'lng' => 109.34520,
            'email_pelapor' => $voter1->email,
            'nama_pelapor' => $voter1->name,
            'voting' => 1,
            'status' => 'Voting',
            'status_geofence' => 'Fakultas Teknik',
            'voting_radius' => 45,
            'foto_url' => '/storage/reports/voting.png',
        ]);

        ReportVote::create([
            'report_id' => $votingReport->id,
            'user_id' => $voter1->id,
            'voter_identifier' => 'user:' . $voter1->id,
            'vote' => 'setuju',
            'comment' => 'Benar lampu koridor mati total',
            'lat' => -0.05590,
            'lng' => 109.34520,
        ]);
        ReportVote::create([
            'report_id' => $votingReport->id,
            'user_id' => $voter2->id,
            'voter_identifier' => 'user:' . $voter2->id,
            'vote' => 'setuju',
            'comment' => 'Sudah 2 hari gelap saat malam',
            'lat' => -0.05591,
            'lng' => 109.34521,
        ]);
        ReportVote::create([
            'report_id' => $votingReport->id,
            'user_id' => $voter3->id,
            'voter_identifier' => 'user:' . $voter3->id,
            'vote' => 'tidak',
            'comment' => 'Tadi pagi sudah menyala sebagian',
            'lat' => -0.05589,
            'lng' => 109.34519,
        ]);

        $perbaikanReport = Report::create([
            'user_id' => $voter1->id,
            'judul' => 'Laporan Sedang Dalam Perbaikan Teknisi',
            'kategori' => 'Sanitasi',
            'lokasi_fisik' => 'Toilet Gedung B',
            'lat' => -0.05600,
            'lng' => 109.34530,
            'email_pelapor' => $voter1->email,
            'nama_pelapor' => $voter1->name,
            'voting' => 0,
            'status' => 'Perbaikan',
            'status_geofence' => 'Fakultas Teknik',
            'voting_radius' => 30,
            'foto_url' => '/storage/reports/perbaikan.png',
        ]);

        $selesaiReport = Report::create([
            'user_id' => $voter1->id,
            'judul' => 'Laporan Sudah Selesai Diperbaiki',
            'kategori' => 'Infrastruktur',
            'lokasi_fisik' => 'Tangga Gedung C',
            'lat' => -0.05610,
            'lng' => 109.34540,
            'email_pelapor' => $voter1->email,
            'nama_pelapor' => $voter1->name,
            'voting' => 0,
            'status' => 'Selesai',
            'status_geofence' => 'Fakultas Teknik',
            'voting_radius' => 25,
            'foto_url' => '/storage/reports/selesai.png',
        ]);

        $ditolakReport = Report::create([
            'user_id' => $voter1->id,
            'judul' => 'Laporan Ditolak Karena Duplikat',
            'kategori' => 'Lainnya',
            'lokasi_fisik' => 'Area Parkir',
            'lat' => -0.05620,
            'lng' => 109.34550,
            'email_pelapor' => $voter1->email,
            'nama_pelapor' => $voter1->name,
            'voting' => 0,
            'status' => 'Ditolak',
            'status_geofence' => 'Fakultas Teknik',
            'voting_radius' => 20,
            'foto_url' => '/storage/reports/ditolak.png',
        ]);

        $response = $this->get(route('validasi'));
        $response->assertOk();

        // Only 'Voting' report appears; 'Menunggu', 'Perbaikan', 'Selesai', and 'Ditolak' must NOT appear
        $response->assertSee('Laporan Layak Voting Lampu Koridor Mati');
        $response->assertSee($votingReport->fresh()->kode_laporan);
        $response->assertSee('Koridor Fakultas Teknik Lt.2');
        $response->assertSee('validasi-radar-wave', false);
        $response->assertSee('upsertReportRadar', false);
        $response->assertSee('createUserIcon', false);
        $response->assertSee('validasi-user-ping', false);
        $response->assertDontSee('updateUserMarkerAndRadar', false);

        $response->assertDontSee('Laporan Masih Pending Belum Disetujui');
        $response->assertDontSee('Laporan Sedang Dalam Perbaikan Teknisi');
        $response->assertDontSee('Laporan Sudah Selesai Diperbaiki');
        $response->assertDontSee('Laporan Ditolak Karena Duplikat');

        $viewReports = $response->viewData('reports');
        $this->assertCount(1, $viewReports);
        $firstReport = $viewReports->first();
        $this->assertSame($votingReport->id, $firstReport['id']);
        $this->assertSame($votingReport->fresh()->kode_laporan, $firstReport['kode']);
        $this->assertSame('Kelistrikan', $firstReport['kategori']);
        $this->assertSame('Lampu & Penerangan', $firstReport['detail_kategori']);
        $this->assertSame(45, $firstReport['votingRadius']);
        $this->assertSame(2, $firstReport['setujuCount']);
        $this->assertSame(1, $firstReport['tidakCount']);

        // Dynamic synchronization: Admin approves $pendingReport with voting_radius = 60
        $this->actingAs($superAdmin)
            ->postJson(route('laporanmasuk.moderate', $pendingReport), [
                'keputusan' => 'publish',
                'voting_radius' => 60,
            ])
            ->assertOk();

        // Admin marks $votingReport as 'Selesai'
        $this->actingAs($superAdmin)
            ->putJson(route('laporanmasuk.bmn', $votingReport), [
                'status' => 'Selesai',
            ])
            ->assertOk();

        $updatedResponse = $this->get(route('validasi'));
        $updatedResponse->assertOk();
        $updatedResponse->assertSee('Laporan Masih Pending Belum Disetujui');
        $updatedResponse->assertDontSee('Laporan Layak Voting Lampu Koridor Mati');

        $updatedViewReports = $updatedResponse->viewData('reports');
        $this->assertCount(1, $updatedViewReports);
        $this->assertSame($pendingReport->id, $updatedViewReports->first()['id']);
        $this->assertSame(60, $updatedViewReports->first()['votingRadius']);
    }

    public function test_validasi_voting_enforces_each_reports_admin_configured_voting_radius_and_eligibility_on_backend(): void
    {
        $voterInside = User::factory()->create(['role' => User::ROLE_PELAPOR]);
        $voterOutside = User::factory()->create(['role' => User::ROLE_PELAPOR]);

        $report = Report::create([
            'user_id' => $voterInside->id,
            'judul' => 'Kerusakan Pintu Masuk Perpustakaan',
            'kategori' => 'Fasilitas Gedung',
            'lokasi_fisik' => 'Gedung Perpustakaan',
            'lat' => -0.05600,
            'lng' => 109.34500,
            'email_pelapor' => $voterInside->email,
            'nama_pelapor' => $voterInside->name,
            'voting' => 0,
            'status' => 'Voting',
            'status_geofence' => 'Fakultas Teknik',
            'voting_radius' => 35,
            'foto_url' => '/storage/reports/sample.png',
        ]);

        // 1. User at ~22 meters distance (<= 35m configured voting_radius) -> Allowed to vote
        $insideVote = $this->actingAs($voterInside)->postJson(route('validasi.vote', $report), [
            'vote' => 'setuju',
            'comment' => 'Saya berada tepat di depan pintu perpustakaan dan engselnya memang rusak.',
            'lat' => -0.05580,
            'lng' => 109.34500,
        ]);

        $insideVote->assertOk()
            ->assertJson([
                'voting' => 1,
                'setuju_count' => 1,
                'tidak_count' => 0,
            ]);

        // 2. User at ~55 meters distance (> 35m configured voting_radius, even though < 100m) -> Rejected by backend
        $outsideVote = $this->actingAs($voterOutside)->postJson(route('validasi.vote', $report), [
            'vote' => 'setuju',
            'comment' => 'Mencoba voting dari luar radius 35 meter yang ditetapkan Admin.',
            'lat' => -0.05550,
            'lng' => 109.34500,
        ]);

        $outsideVote->assertStatus(422)
            ->assertJson([
                'voting_radius' => 35,
            ]);
        $this->assertDatabaseMissing('report_votes', [
            'report_id' => $report->id,
            'user_id' => $voterOutside->id,
        ]);

        // 3. Report status changes to Selesai / Ditolak / Menunggu -> Backend rejects voting even within 5 meters
        $report->update(['status' => 'Selesai']);

        $closedVote = $this->actingAs($voterOutside)->postJson(route('validasi.vote', $report), [
            'vote' => 'setuju',
            'comment' => 'Mencoba voting pada laporan yang sudah selesai.',
            'lat' => -0.05600,
            'lng' => 109.34500,
        ]);

        $closedVote->assertStatus(422);
        $this->assertDatabaseMissing('report_votes', [
            'report_id' => $report->id,
            'user_id' => $voterOutside->id,
        ]);
    }

    public function test_pemetaanwilayah_crud_four_layers_untan_fakultas_prodi_gedung_and_non_destructive_delete(): void
    {
        $this->seed([
            FacultyStudyProgramSeeder::class,
            GeofenceSeeder::class,
        ]);

        $superAdmin = User::factory()->create([
            'role' => User::ROLE_SUPER_ADMIN,
        ]);

        // 1. READ: Pemetaanwilayah page loads all seeded layers and exposes all 4 scope options
        $indexResponse = $this->actingAs($superAdmin)->get(route('pemetaanwilayah'));
        $indexResponse->assertOk();
        $indexResponse->assertSee('leaflet-geoman', false);
        $allowedScopes = $indexResponse->viewData('allowedScopesData');
        $this->assertArrayHasKey('UNTAN', $allowedScopes);
        $this->assertArrayHasKey('Fakultas', $allowedScopes);
        $this->assertArrayHasKey('Prodi', $allowedScopes);
        $this->assertArrayHasKey('Gedung', $allowedScopes);

        // 2. CREATE (Fakultas layer inside UNTAN boundary - use Fakultas Hukum which is not yet seeded in GeofenceSeeder)
        $createFakultas = $this->actingAs($superAdmin)->postJson(route('geofence.store'), [
            'nama' => 'Fakultas Hukum',
            'scope' => Geofence::SCOPE_FAKULTAS,
            'luas' => '18.500 m²',
            'coordinates' => [
                [-0.0575, 109.3425],
                [-0.0575, 109.3435],
                [-0.0579, 109.3435],
                [-0.0579, 109.3425],
            ],
        ]);
        $createFakultas->assertCreated()
            ->assertJsonPath('geofence.nama', 'Fakultas Hukum')
            ->assertJsonPath('geofence.scope', 'Fakultas')
            ->assertJsonPath('geofence.parent_nama', 'Kawasan Universitas Tanjungpura (UNTAN)');

        $fakultasGeofenceId = $createFakultas->json('geofence.id');

        // 3. CREATE (Prodi layer linked to parent Faculty)
        $createProdi = $this->actingAs($superAdmin)->postJson(route('geofence.store'), [
            'nama' => 'Sistem Informasi',
            'scope' => Geofence::SCOPE_PRODI,
            'luas' => '4.200 m²',
            'coordinates' => [
                [-0.0561, 109.3454],
                [-0.0561, 109.3458],
                [-0.0564, 109.3458],
                [-0.0564, 109.3454],
            ],
        ]);
        $createProdi->assertCreated()
            ->assertJsonPath('geofence.nama', 'Sistem Informasi')
            ->assertJsonPath('geofence.scope', 'Prodi')
            ->assertJsonPath('geofence.parent_nama', 'Fakultas Teknik');

        $prodiGeofenceId = $createProdi->json('geofence.id');

        // 4. CREATE (Gedung layer inside UNTAN & linked to parent territory)
        $createGedung = $this->actingAs($superAdmin)->postJson(route('geofence.store'), [
            'nama' => 'Gedung Laboratorium Terpadu FT',
            'scope' => Geofence::SCOPE_GEDUNG,
            'parent_nama' => 'Fakultas Teknik',
            'kode' => 'LAB-FT',
            'deskripsi' => 'Gedung Laboratorium Utama Fakultas Teknik',
            'luas' => '1.250 m²',
            'coordinates' => [
                [-0.0558, 109.3455],
                [-0.0558, 109.3457],
                [-0.0560, 109.3457],
                [-0.0560, 109.3455],
            ],
        ]);
        $createGedung->assertCreated()
            ->assertJsonPath('geofence.nama', 'Gedung Laboratorium Terpadu FT')
            ->assertJsonPath('geofence.scope', 'Gedung')
            ->assertJsonPath('geofence.parent_nama', 'Fakultas Teknik')
            ->assertJsonPath('geofence.kode', 'LAB-FT');

        $gedungGeofenceId = $createGedung->json('geofence.id');

        $this->assertDatabaseHas('gedungs', [
            'nama' => 'Gedung Laboratorium Terpadu FT',
            'kode' => 'LAB-FT',
            'scope' => 'Fakultas Teknik',
        ]);

        // 5. UPDATE (Modify Gedung polygon coordinates via Leaflet-Geoman edit)
        $updatedCoords = [
            [-0.05575, 109.34545],
            [-0.05575, 109.34575],
            [-0.05602, 109.34575],
            [-0.05602, 109.34545],
        ];
        $updateGedung = $this->actingAs($superAdmin)->putJson(route('geofence.update', $gedungGeofenceId), [
            'nama' => 'Gedung Laboratorium Terpadu FT',
            'scope' => Geofence::SCOPE_GEDUNG,
            'parent_nama' => 'Fakultas Teknik',
            'kode' => 'LAB-FT',
            'luas' => '1.500 m²',
            'coordinates' => $updatedCoords,
        ]);
        $updateGedung->assertOk()
            ->assertJsonPath('geofence.luas', '1.500 m²');

        $this->assertSame($updatedCoords, Geofence::findOrFail($gedungGeofenceId)->coordinates);

        // 6. DELETE: Deleting polygons must NOT delete master records in faculties, study_programs, or gedungs
        $this->actingAs($superAdmin)->deleteJson(route('geofence.destroy', $gedungGeofenceId))->assertOk();
        $this->actingAs($superAdmin)->deleteJson(route('geofence.destroy', $prodiGeofenceId))->assertOk();
        $this->actingAs($superAdmin)->deleteJson(route('geofence.destroy', $fakultasGeofenceId))->assertOk();

        $this->assertDatabaseMissing('geofences', ['id' => $gedungGeofenceId]);
        $this->assertDatabaseMissing('geofences', ['id' => $prodiGeofenceId]);
        $this->assertDatabaseMissing('geofences', ['id' => $fakultasGeofenceId]);

        // Master records in faculties, study_programs, and gedungs remain intact!
        $this->assertDatabaseHas('faculties', ['name' => 'Fakultas Hukum']);
        $this->assertDatabaseHas('study_programs', ['name' => 'Sistem Informasi']);
        $this->assertDatabaseHas('gedungs', ['nama' => 'Gedung Laboratorium Terpadu FT', 'kode' => 'LAB-FT']);
    }

    public function test_pemetaanwilayah_backend_validates_polygon_geometry_self_intersection_overlap_duplicates_and_parent_bounds(): void
    {
        $this->seed([
            FacultyStudyProgramSeeder::class,
            GeofenceSeeder::class,
        ]);

        $superAdmin = User::factory()->create([
            'role' => User::ROLE_SUPER_ADMIN,
        ]);

        // 1. Reject polygon with fewer than 3 unique vertices (e.g. duplicate vertices)
        $this->actingAs($superAdmin)->postJson(route('geofence.store'), [
            'nama' => 'Sistem Informasi',
            'scope' => Geofence::SCOPE_PRODI,
            'luas' => '100 m²',
            'coordinates' => [
                [-0.0561, 109.3454],
                [-0.0561, 109.3454],
                [-0.0562, 109.3455],
            ],
        ])->assertStatus(422);

        // 2. Reject self-intersecting (bowtie) polygon
        $this->actingAs($superAdmin)->postJson(route('geofence.store'), [
            'nama' => 'Sistem Informasi',
            'scope' => Geofence::SCOPE_PRODI,
            'luas' => '500 m²',
            'coordinates' => [
                [-0.0561, 109.3454],
                [-0.0564, 109.3458],
                [-0.0561, 109.3458],
                [-0.0564, 109.3454],
            ],
        ])->assertStatus(422)
          ->assertJsonValidationErrors(['coordinates']);

        // 3. Reject duplicate polygon for 'Informatika' on Prodi layer (already seeded)
        $this->actingAs($superAdmin)->postJson(route('geofence.store'), [
            'nama' => 'Informatika',
            'scope' => Geofence::SCOPE_PRODI,
            'luas' => '900 m²',
            'coordinates' => [
                [-0.0561, 109.3454],
                [-0.0561, 109.3457],
                [-0.0563, 109.3457],
                [-0.0563, 109.3454],
            ],
        ])->assertStatus(422)
          ->assertJsonValidationErrors(['nama']);

        // 4. Reject child polygon (Prodi / Fakultas / Gedung) outside UNTAN boundary
        $this->actingAs($superAdmin)->postJson(route('geofence.store'), [
            'nama' => 'Sistem Informasi',
            'scope' => Geofence::SCOPE_PRODI,
            'luas' => '1.200 m²',
            'coordinates' => [
                [-0.0850, 109.3800],
                [-0.0850, 109.3810],
                [-0.0860, 109.3810],
                [-0.0860, 109.3800],
            ],
        ])->assertStatus(422)
          ->assertJsonValidationErrors(['coordinates']);

        // 5. Reject same-layer overlap: 'Sistem Informasi' (Prodi) overlapping seeded 'Informatika' (Prodi) [-0.0557..-0.0560, 109.3450..109.3453]
        $this->actingAs($superAdmin)->postJson(route('geofence.store'), [
            'nama' => 'Sistem Informasi',
            'scope' => Geofence::SCOPE_PRODI,
            'luas' => '1.200 m²',
            'coordinates' => [
                [-0.0558, 109.3451],
                [-0.0558, 109.3455],
                [-0.0561, 109.3455],
                [-0.0561, 109.3451],
            ],
        ])->assertStatus(422)
          ->assertJsonValidationErrors(['coordinates']);

        // 6. Allow adjacent polygon in the same layer that shares a snapped border with 'Informatika' without interior overlap
        $this->actingAs($superAdmin)->postJson(route('geofence.store'), [
            'nama' => 'Sistem Informasi',
            'scope' => Geofence::SCOPE_PRODI,
            'luas' => '1.100 m²',
            'coordinates' => [
                [-0.0557, 109.3453],
                [-0.0557, 109.3456],
                [-0.0560, 109.3456],
                [-0.0560, 109.3453],
            ],
        ])->assertCreated();

        // 7. Allow multiple UNTAN global polygons with manual names (e.g. 'UNTAN 1', 'UNTAN 2')
        $this->actingAs($superAdmin)->postJson(route('geofence.store'), [
            'nama' => 'UNTAN 1',
            'scope' => Geofence::SCOPE_UNTAN,
            'luas' => '15.000 m²',
            'coordinates' => [
                [-0.0620, 109.3400],
                [-0.0620, 109.3420],
                [-0.0640, 109.3420],
                [-0.0640, 109.3400],
            ],
        ])->assertCreated()
          ->assertJsonPath('geofence.nama', 'UNTAN 1')
          ->assertJsonPath('geofence.scope', Geofence::SCOPE_UNTAN);

        $this->actingAs($superAdmin)->postJson(route('geofence.store'), [
            'nama' => 'UNTAN 2',
            'scope' => Geofence::SCOPE_UNTAN,
            'luas' => '18.000 m²',
            'coordinates' => [
                [-0.0645, 109.3400],
                [-0.0645, 109.3420],
                [-0.0665, 109.3420],
                [-0.0665, 109.3400],
            ],
        ])->assertCreated()
          ->assertJsonPath('geofence.nama', 'UNTAN 2')
          ->assertJsonPath('geofence.scope', Geofence::SCOPE_UNTAN);
    }

    public function test_all_admin_dashboard_pages_load_head_gis_scripts_and_define_alpine_managers_before_xdata(): void
    {
        $this->seed([
            FacultyStudyProgramSeeder::class,
            GeofenceSeeder::class,
            CategorySeeder::class,
        ]);

        $superAdmin = User::factory()->create([
            'role' => User::ROLE_SUPER_ADMIN,
        ]);

        $pagesToVerify = [
            ['route' => 'dashboard', 'manager' => 'window.dashboardManager', 'xdata' => 'x-data="dashboardManager('],
            ['route' => 'pemetaanwilayah', 'manager' => 'window.pemetaanMap', 'xdata' => 'x-data="pemetaanMap()"'],
            ['route' => 'laporanmasuk', 'manager' => 'window.laporanManager', 'xdata' => 'x-data="laporanManager()"'],
            ['route' => 'kelolaadmin', 'manager' => 'window.adminManager', 'xdata' => 'x-data="adminManager('],
            ['route' => 'kelolaketegori', 'manager' => 'window.categoryManager', 'xdata' => 'x-data="categoryManager()"'],
            ['route' => 'rekapitulasi', 'manager' => 'window.recapManager', 'xdata' => 'x-data="recapManager()"'],
        ];

        foreach ($pagesToVerify as $page) {
            $response = $this->actingAs($superAdmin)->get(route($page['route']));
            $response->assertOk();

            $html = $response->getContent();

            // Verify global GIS libraries are loaded in <head> with data-navigate-once
            $this->assertStringContainsString('leaflet.js" data-navigate-once', $html, "Missing head leaflet.js on {$page['route']}");
            $this->assertStringContainsString('leaflet.markercluster.js" data-navigate-once', $html, "Missing head leaflet.markercluster.js on {$page['route']}");
            $this->assertStringContainsString('leaflet-geoman.min.js" data-navigate-once', $html, "Missing head leaflet-geoman on {$page['route']}");
            $this->assertStringContainsString('turf.min.js" data-navigate-once', $html, "Missing head turf.js on {$page['route']}");

            // Verify Alpine component factory is defined BEFORE x-data and BEFORE </html>
            $managerPos = strpos($html, $page['manager']);
            $xdataPos = strpos($html, $page['xdata']);
            $htmlClosePos = strpos($html, '</html>');

            $this->assertNotFalse($managerPos, "Missing {$page['manager']} on {$page['route']}");
            $this->assertNotFalse($xdataPos, "Missing {$page['xdata']} on {$page['route']}");
            $this->assertLessThan($xdataPos, $managerPos, "{$page['manager']} must be declared before {$page['xdata']} on {$page['route']}");
            $this->assertLessThan($htmlClosePos, $managerPos, "{$page['manager']} must be inside <html> on {$page['route']}");
        }

        // Also check Account Settings pages
        $this->actingAs($superAdmin)->get(route('profile.edit'))->assertOk();
        $this->actingAs($superAdmin)->withSession(['auth.password_confirmed_at' => time()])->get(route('security.edit'))->assertOk();
        $this->actingAs($superAdmin)->get(route('appearance.edit'))->assertOk();

        // Verify Laporan Masuk renders the Leaflet map, marker clustering (spiderfy for same-spot/multi-floor reports), & marker symbol legend
        $laporanMasukHtml = $this->actingAs($superAdmin)->get(route('laporanmasuk'))->assertOk()->getContent();
        $this->assertStringContainsString('id="laporan-masuk-map"', $laporanMasukHtml);
        $this->assertStringContainsString('createReportIcon', $laporanMasukHtml);
        $this->assertStringContainsString('createClusterIcon', $laporanMasukHtml);
        $this->assertStringContainsString('L.markerClusterGroup', $laporanMasukHtml);
        $this->assertStringContainsString('spiderfyOnMaxZoom: true', $laporanMasukHtml);
        $this->assertStringContainsString('Menunggu Moderasi', $laporanMasukHtml);
        $this->assertStringNotContainsString('Peta & Radar Spasial Laporan Masuk', $laporanMasukHtml);
        $this->assertStringNotContainsString('Informasi Marker Laporan Terpilih', $laporanMasukHtml);
        $this->assertStringNotContainsString('validasi-radar-wave', $laporanMasukHtml);
        $this->assertStringNotContainsString('createUserIcon', $laporanMasukHtml);
        $this->assertStringNotContainsString('userMarker', $laporanMasukHtml);
    }

    public function test_public_and_pelapor_ui_ux_enhancements_end_to_end(): void
    {
        Storage::fake('public');
        $this->seed([
            FacultyStudyProgramSeeder::class,
            GeofenceSeeder::class,
        ]);

        $pelapor = User::factory()->create([
            'role' => User::ROLE_PELAPOR,
        ]);
        $voter2 = User::factory()->create([
            'role' => User::ROLE_PELAPOR,
        ]);

        // 1. Buat Laporan with optional 'ruangan' (Lantai / Nama Ruangan) field
        $lat = -0.05585;
        $lng = 109.34515;

        $laporPage = $this->actingAs($pelapor)->get(route('lapor', [
            'lat' => $lat,
            'lng' => $lng,
            'accuracy' => 10,
        ]));
        $laporPage->assertOk();
        $laporHtml = $laporPage->getContent();
        $this->assertStringNotContainsString('filter: grayscale(100%)', $laporHtml);
        $this->assertStringContainsString('fieldErrors', $laporHtml);
        $this->assertStringContainsString('isSubmitting', $laporHtml);
        $this->assertStringContainsString('name="ruangan"', $laporHtml);
        $this->assertStringContainsString('env(safe-area-inset-bottom)', $laporHtml);

        $this->actingAs($pelapor)->from(route('lapor'))->post(route('lapor.store'), [
            'judul' => 'AC Kelas B203 Tidak Dingin',
            'category_name' => 'Penyejuk Udara',
            'subcategory_name' => 'AC Split',
            'ruangan' => 'Lt. 2 / Ruang B203',
            'catatan' => 'AC hanya mengeluarkan angin.',
            'lat' => $lat,
            'lng' => $lng,
            'photo_data' => $this->sampleBase64Png(),
        ])->assertRedirect(route('lapor'))
          ->assertSessionHas('success');

        $report = Report::where('judul', 'AC Kelas B203 Tidak Dingin')->firstOrFail();
        $this->assertStringContainsString('Lt. 2 / Ruang B203', (string) $report->lokasi_fisik);
        $this->assertSame('Informatika', $report->status_geofence);

        // Publish report to Voting
        $report->update([
            'status' => 'Voting',
            'voting_radius' => 100,
        ]);

        // 2. Beranda (welcome) includes responsive map height, clustering, status filter, and popup details
        $homePage = $this->get(route('home'))->assertOk();
        $homeHtml = $homePage->getContent();
        $this->assertStringContainsString('h-[300px] sm:h-[420px] lg:h-[540px]', $homeHtml);
        $this->assertStringContainsString('L.markerClusterGroup', $homeHtml);
        $this->assertStringContainsString('welcomeMapFilter', $homeHtml);
        $this->assertStringContainsString('AC Kelas B203 Tidak Dingin', $homeHtml);
        $this->assertStringContainsString('Ruang B203', $homeHtml);

        // 3. Validasi page before voting: hasVoted is false
        $validasiBefore = $this->actingAs($pelapor)->get(route('validasi'))->assertOk();
        $this->assertStringContainsString('"hasVoted":false', $validasiBefore->getContent());
        $this->assertStringContainsString('Hanya yang Dalam Radius Saya', $validasiBefore->getContent());
        $this->assertStringContainsString('Sudah Anda Validasi', $validasiBefore->getContent());

        // Vote Setuju with supporting photo_data
        $this->actingAs($pelapor)->postJson(route('validasi.vote', $report), [
            'vote' => 'setuju',
            'comment' => 'Benar, AC di ruang B203 rusak.',
            'lat' => -0.05586,
            'lng' => 109.34516,
            'photo_data' => $this->sampleBase64Png(),
        ])->assertOk()
          ->assertJson([
              'setuju_count' => 1,
              'tidak_count' => 0,
              'has_voted' => true,
              'user_vote' => 'setuju',
          ]);

        // Second voter votes Tidak Setuju
        $this->actingAs($voter2)->postJson(route('validasi.vote', $report), [
            'vote' => 'tidak',
            'comment' => 'AC baru saja dinyalakan kembali.',
            'lat' => -0.05586,
            'lng' => 109.34516,
        ])->assertOk()
          ->assertJson([
              'setuju_count' => 1,
              'tidak_count' => 1,
              'has_voted' => true,
              'user_vote' => 'tidak',
          ]);

        // Validasi page after voting: hasVoted is true and userVote is 'setuju' for $pelapor
        $validasiAfter = $this->actingAs($pelapor)->get(route('validasi'))->assertOk();
        $this->assertStringContainsString('"hasVoted":true', $validasiAfter->getContent());
        $this->assertStringContainsString('"userVote":"setuju"', $validasiAfter->getContent());

        // 4. Riwayat page includes @media print rules and separate setuju_count & tidak_count
        $riwayatPage = $this->actingAs($pelapor)->get(route('user.riwayat'))->assertOk();
        $riwayatHtml = $riwayatPage->getContent();
        $this->assertStringContainsString('@media print', $riwayatHtml);
        $this->assertStringContainsString('riwayat-print-modal', $riwayatHtml);

        $this->actingAs($pelapor)
            ->getJson(route('user.riwayat', $report))
            ->assertOk()
            ->assertJsonPath('report.setuju_count', 1)
            ->assertJsonPath('report.tidak_count', 1);
    }
}
