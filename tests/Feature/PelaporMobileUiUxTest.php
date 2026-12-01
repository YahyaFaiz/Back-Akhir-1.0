<?php

namespace Tests\Feature;

use App\Models\Report;
use App\Models\User;
use Database\Seeders\CategorySeeder;
use Database\Seeders\FacultyStudyProgramSeeder;
use Database\Seeders\GeofenceSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PelaporMobileUiUxTest extends TestCase
{
    use RefreshDatabase;

    private function sampleBase64Png(): string
    {
        return 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=';
    }

    /**
     * Assert that rendered HTML does not contain any duplicate id="..." attributes.
     */
    private function assertNoDuplicateHtmlIds(string $html, string $pageLabel): void
    {
        // Strip <script> and <style> blocks so JS template strings do not false-positive
        $cleanHtml = preg_replace('/<(script|style)\b[^>]*>.*?<\/\1>/is', '', $html) ?? $html;

        preg_match_all('/\bid\s*=\s*(["\'])([^"\']+)\1/i', $cleanHtml, $matches);
        $ids = $matches[2] ?? [];
        $counts = array_count_values($ids);
        $duplicates = array_filter($counts, fn (int $count): bool => $count > 1);

        $this->assertSame(
            [],
            $duplicates,
            "Duplicate HTML IDs found on {$pageLabel}: ".json_encode($duplicates)
        );
    }

    public function test_mobile_bottom_navigation_renders_for_guest_and_pelapor_without_exposing_admin_menus(): void
    {
        $this->seed([
            FacultyStudyProgramSeeder::class,
            GeofenceSeeder::class,
        ]);

        // 1. Guest visiting public pages
        $guestHome = $this->get(route('home'))->assertOk();
        $guestHtml = $guestHome->getContent();

        $this->assertStringContainsString('id="mobile-bottom-nav"', $guestHtml);
        $this->assertStringContainsString('sm:hidden', $guestHtml);
        $this->assertStringContainsString('env(safe-area-inset-bottom)', $guestHtml);
        $this->assertStringContainsString('Beranda', $guestHtml);
        $this->assertStringContainsString('Validasi', $guestHtml);
        $this->assertStringContainsString('Lapor', $guestHtml);
        $this->assertStringContainsString('Riwayat', $guestHtml);

        // Guest must use public riwayat route and never expose user.riwayat or admin links
        $this->assertStringContainsString(route('riwayat'), $guestHtml);
        $this->assertStringNotContainsString(route('user.riwayat'), $guestHtml);
        $this->assertStringNotContainsString(route('dashboard'), $guestHtml);
        $this->assertStringNotContainsString(route('laporanmasuk'), $guestHtml);
        $this->assertStringNotContainsString(route('kelolaadmin'), $guestHtml);

        // 2. Authenticated Pelapor visiting Pelapor pages
        $pelapor = User::factory()->create([
            'role' => User::ROLE_PELAPOR,
        ]);

        $pelaporValidasi = $this->actingAs($pelapor)->get(route('validasi'))->assertOk();
        $pelaporHtml = $pelaporValidasi->getContent();

        $this->assertStringContainsString('id="mobile-bottom-nav"', $pelaporHtml);
        $this->assertStringContainsString(route('user.riwayat'), $pelaporHtml);
        $this->assertStringContainsString('aria-current="page"', $pelaporHtml);
        $this->assertStringNotContainsString(route('dashboard'), $pelaporHtml);
        $this->assertStringNotContainsString(route('laporanmasuk'), $pelaporHtml);
    }

    public function test_all_pelapor_pages_have_unique_html_ids_and_pwa_safe_area_viewport(): void
    {
        $this->seed([
            FacultyStudyProgramSeeder::class,
            GeofenceSeeder::class,
            CategorySeeder::class,
        ]);

        $pelapor = User::factory()->create([
            'role' => User::ROLE_PELAPOR,
        ]);

        $pages = [
            'home' => $this->actingAs($pelapor)->get(route('home')),
            'lapor_inside_zone' => $this->actingAs($pelapor)->get(route('lapor', [
                'lat' => -0.05585,
                'lng' => 109.34515,
                'accuracy' => 12,
            ])),
            'validasi' => $this->actingAs($pelapor)->get(route('validasi')),
            'user_riwayat' => $this->actingAs($pelapor)->get(route('user.riwayat')),
            'user_settings' => $this->actingAs($pelapor)->get(route('user.settings')),
            'offline' => $this->get(route('offline')),
        ];

        foreach ($pages as $label => $response) {
            $response->assertOk();
            $html = $response->getContent();
            $this->assertStringContainsString('viewport-fit=cover', $html, "Missing viewport-fit=cover on {$label}");
            $this->assertNoDuplicateHtmlIds($html, $label);
        }
    }

    public function test_buat_laporan_mobile_optimizations_preserve_single_form_fields_and_submit_end_to_end(): void
    {
        Storage::fake('public');
        $this->seed([
            FacultyStudyProgramSeeder::class,
            GeofenceSeeder::class,
            CategorySeeder::class,
        ]);

        $pelapor = User::factory()->create([
            'role' => User::ROLE_PELAPOR,
        ]);

        $response = $this->actingAs($pelapor)->get(route('lapor', [
            'lat' => -0.05585,
            'lng' => 109.34515,
            'accuracy' => 12,
        ]))->assertOk();

        $html = $response->getContent();

        // 1. Merged GPS chip + Camera-First + compact 5 facility groups + segmented severity pill + optional fields toggle
        $this->assertStringContainsString('Dalam Zona UNTAN', $html);
        $this->assertStringContainsString('Ubah Titik', $html);
        $this->assertStringContainsString('Ruang Kelas', $html);
        $this->assertStringContainsString('Lab / Studio', $html);
        $this->assertStringContainsString('Fasilitas Umum', $html);
        $this->assertStringContainsString('Kantor', $html);
        $this->assertStringContainsString('Area Luar', $html);
        $this->assertStringContainsString('Kerusakan tidak terlalu mengganggu penggunaan fasilitas.', $html);
        $this->assertStringContainsString('Mengganggu aktivitas atau fasilitas tidak berfungsi.', $html);
        $this->assertStringContainsString('Berpotensi membahayakan keselamatan', $html);
        $this->assertStringContainsString('Tambah Patokan Ruangan / Catatan (Opsional)', $html);
        $this->assertStringContainsString('titleSuggestions', $html);

        // 2. Desktop 3 cards still preserved
        $this->assertStringContainsString('grid-cols-1 sm:grid-cols-3', $html);

        // 3. Ensure form field names inside POST /lapor form are NOT duplicated
        $cleanHtml = preg_replace('/<(script|style)\b[^>]*>.*?<\/\1>/is', '', $html) ?? $html;
        foreach (['category_name', 'subcategory_name', 'severity_level', 'judul', 'ruangan', 'catatan', 'photo_data'] as $fieldName) {
            $count = preg_match_all('/\bname\s*=\s*(["\'])'.preg_quote($fieldName, '/').'\1/i', $cleanHtml);
            $this->assertSame(1, $count, "Expected exactly 1 form input with name=\"{$fieldName}\", found {$count}");
        }

        // 4. End-to-end submission including optional ruangan & catatan and severity_level
        $submit = $this->actingAs($pelapor)->from(route('lapor'))->post(route('lapor.store'), [
            'judul' => 'Proyektor Kelas Mati Total',
            'category_name' => 'Fasilitas Kelas',
            'subcategory_name' => 'Kelistrikan',
            'severity_level' => Report::SEVERITY_SEDANG,
            'ruangan' => 'Lantai 2, Ruang B204',
            'catatan' => 'Kabel HDMI putus dan lampu indikator berkedip merah.',
            'initial_lat' => -0.05585,
            'initial_lng' => 109.34515,
            'lat' => -0.05585,
            'lng' => 109.34515,
            'accuracy' => 12,
            'gedung_terdekat' => 'Gedung Kuliah Bersama',
            'photo_data' => $this->sampleBase64Png(),
        ]);

        $submit->assertRedirect(route('lapor'));
        $submit->assertSessionHas('success');

        $saved = Report::where('judul', 'Proyektor Kelas Mati Total')->firstOrFail();
        $this->assertSame('sedang', $saved->severity_level);
        $this->assertStringContainsString('Lantai 2, Ruang B204', (string) $saved->lokasi_fisik);
        $this->assertSame('Kabel HDMI putus dan lampu indikator berkedip merah.', $saved->catatan_pelapor);
    }

    public function test_riwayat_page_renders_merged_filter_chips_with_database_counts_and_responsive_bottom_sheet(): void
    {
        $pelapor = User::factory()->create([
            'role' => User::ROLE_PELAPOR,
        ]);

        $baseAttrs = [
            'user_id' => $pelapor->id,
            'kategori' => 'Infrastruktur',
            'detail_kategori' => 'Jalan',
            'severity_level' => 'ringan',
            'lokasi_fisik' => 'Kampus UNTAN',
            'lat' => -0.05585,
            'lng' => 109.34515,
            'email_pelapor' => $pelapor->email,
            'nama_pelapor' => $pelapor->name,
            'foto_url' => 'reports/sample.png',
            'status_geofence' => 'Fakultas Teknik',
        ];

        Report::create(array_merge($baseAttrs, ['judul' => 'Laporan Menunggu 1', 'status' => 'Menunggu']));
        Report::create(array_merge($baseAttrs, ['judul' => 'Laporan Menunggu 2', 'status' => 'Menunggu']));
        Report::create(array_merge($baseAttrs, ['judul' => 'Laporan Voting 1', 'status' => 'Voting']));
        Report::create(array_merge($baseAttrs, ['judul' => 'Laporan Selesai 1', 'status' => 'Selesai']));

        $response = $this->actingAs($pelapor)->get(route('user.riwayat'))->assertOk();
        $html = $response->getContent();

        // Desktop 6 stat cards hidden on mobile; mobile merged filter chips visible on mobile
        $this->assertStringContainsString('hidden sm:grid sm:grid-cols-3 lg:grid-cols-6', $html);
        $this->assertStringContainsString('overflow-x-auto', $html);
        $this->assertStringContainsString('countStatus(st.key)', $html);
        $this->assertStringContainsString('rounded-t-2xl sm:rounded-md', $html);
        $this->assertStringContainsString('@media print', $html);

        // Verify all database records and statuses are serialized accurately for merged filter chips
        $this->assertStringContainsString('Laporan Menunggu 1', $html);
        $this->assertStringContainsString('Laporan Menunggu 2', $html);
        $this->assertStringContainsString('Laporan Voting 1', $html);
        $this->assertStringContainsString('Laporan Selesai 1', $html);
    }

    public function test_validasi_page_renders_mobile_segmented_switch_bottom_sheet_and_preserves_voting_flow(): void
    {
        $this->seed([
            FacultyStudyProgramSeeder::class,
            GeofenceSeeder::class,
        ]);

        $reporter = User::factory()->create(['role' => User::ROLE_PELAPOR]);
        $voter = User::factory()->create(['role' => User::ROLE_PELAPOR]);

        $report = Report::create([
            'user_id' => $reporter->id,
            'judul' => 'Lampu Koridor Padam',
            'kategori' => 'Fasilitas Umum',
            'detail_kategori' => 'Penerangan',
            'severity_level' => 'sedang',
            'lokasi_fisik' => 'Gedung FT',
            'lat' => -0.05585,
            'lng' => 109.34515,
            'email_pelapor' => $reporter->email,
            'nama_pelapor' => $reporter->name,
            'foto_url' => 'reports/sample.png',
            'status' => 'Voting',
            'voting_radius' => 100,
            'status_geofence' => 'Fakultas Teknik',
        ]);

        $response = $this->actingAs($voter)->get(route('validasi'))->assertOk();
        $html = $response->getContent();

        $this->assertStringContainsString('Mode Peta', $html);
        $this->assertStringContainsString('Daftar Terdekat', $html);
        $this->assertStringContainsString('setMobileViewMode', $html);
        $this->assertStringContainsString('Dalam Radius', $html);
        $this->assertStringContainsString('rounded-t-2xl sm:rounded-md', $html);

        // Voting inside Haversine radius still succeeds
        $this->actingAs($voter)->postJson(route('validasi.vote', $report), [
            'vote' => 'setuju',
            'comment' => 'Benar, lampu koridor mati sejak sore.',
            'lat' => -0.05586,
            'lng' => 109.34516,
        ])->assertOk()
            ->assertJson([
                'setuju_count' => 1,
                'tidak_count' => 0,
                'has_voted' => true,
                'user_vote' => 'setuju',
            ]);
    }

    public function test_welcome_page_prioritizes_mobile_cta_and_map_while_preserving_desktop_elements(): void
    {
        $response = $this->get(route('home'))->assertOk();
        $html = $response->getContent();

        $this->assertStringContainsString('Buat Laporan', $html);
        $this->assertStringContainsString('id="map"', $html);
        $this->assertStringContainsString('h-[300px] sm:h-[420px] lg:h-[540px]', $html);
        $this->assertStringContainsString('hidden sm:block', $html);
        $this->assertStringContainsString('welcome-ambient', $html);
    }
}
