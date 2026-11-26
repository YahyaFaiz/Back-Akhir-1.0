<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NativePwaTest extends TestCase
{
    use RefreshDatabase;

    public function test_manifest_webmanifest_exists_is_valid_json_and_matches_laporuntan_routes(): void
    {
        $manifestPath = public_path('manifest.webmanifest');
        $this->assertFileExists($manifestPath);

        $manifest = json_decode((string) file_get_contents($manifestPath), true);
        $this->assertIsArray($manifest);

        $this->assertSame('LaporUNTAN', $manifest['name']);
        $this->assertSame('LaporUNTAN', $manifest['short_name']);
        $this->assertSame('Aplikasi Pelaporan Kerusakan Fasilitas Kampus Universitas Tanjungpura', $manifest['description']);
        $this->assertSame('/', $manifest['start_url']);
        $this->assertSame('/', $manifest['scope']);
        $this->assertSame('standalone', $manifest['display']);
        $this->assertSame('portrait-primary', $manifest['orientation']);
        $this->assertSame('#ffffff', $manifest['background_color']);
        $this->assertSame('#171717', $manifest['theme_color']);

        // Verify all declared icon files exist on disk
        $this->assertNotEmpty($manifest['icons']);
        foreach ($manifest['icons'] as $icon) {
            $iconDiskPath = public_path(ltrim($icon['src'], '/'));
            $this->assertFileExists($iconDiskPath, "Missing PWA icon file: {$icon['src']}");
        }

        // Verify app shortcuts match actual routes (/lapor, /validasi, /riwayat)
        $shortcutUrls = array_column($manifest['shortcuts'] ?? [], 'url');
        $this->assertSame(['/lapor', '/validasi', '/riwayat'], $shortcutUrls);
    }

    public function test_custom_service_worker_exists_and_enforces_security_and_cache_rules(): void
    {
        $swPath = public_path('sw.js');
        $this->assertFileExists($swPath);

        $swContent = (string) file_get_contents($swPath);

        // Cache versioning & offline route
        $this->assertStringContainsString('CACHE_VERSION', $swContent);
        $this->assertStringContainsString("OFFLINE_URL = '/offline'", $swContent);

        // Network-only protection for dynamic/sensitive routes & non-GET requests
        $this->assertStringContainsString("request.method !== 'GET'", $swContent);
        $this->assertStringContainsString("'/api/'", $swContent);
        $this->assertStringContainsString("'/livewire/'", $swContent);
        $this->assertStringContainsString("'/login'", $swContent);
        $this->assertStringContainsString("'/logout'", $swContent);
        $this->assertStringContainsString('tile.openstreetmap.org', $swContent);
    }

    public function test_offline_route_renders_controlled_comic_page_without_csrf_or_personal_user_data(): void
    {
        $user = User::factory()->create([
            'name' => 'Rahasia Pribadi User',
            'email' => 'rahasia.pribadi@mhs.untan.ac.id',
            'role' => User::ROLE_PELAPOR,
        ]);

        // Request /offline even while authenticated to ensure no personal data or CSRF token is embedded
        $response = $this->actingAs($user)->get(route('offline'));

        $response->assertOk();
        $response->assertSee('Koneksi Internet Terputus');
        $response->assertSee('Koneksi internet sedang tidak tersedia. Beberapa fitur LaporUNTAN membutuhkan koneksi server untuk mengambil dan mengirim data.');
        $response->assertSee('Coba Hubungkan Kembali');
        $response->assertSee('Status: Offline');
        $response->assertSee('belum dapat dikirim saat perangkat offline', false);

        // Security assertions: /offline must NEVER contain a CSRF token or logged-in user's personal info
        $response->assertDontSee('csrf-token', false);
        $response->assertDontSee('_token', false);
        $response->assertDontSee('Rahasia Pribadi User');
        $response->assertDontSee('rahasia.pribadi@mhs.untan.ac.id');
    }

    public function test_public_and_auth_layouts_include_manifest_link_once_and_install_ui(): void
    {
        $homeResponse = $this->get(route('home'));
        $homeResponse->assertOk();

        $html = $homeResponse->getContent();
        $this->assertSame(
            1,
            substr_count((string) $html, 'rel="manifest" href="/manifest.webmanifest"'),
            'Manifest link should appear exactly once in public layout head.'
        );
        $homeResponse->assertSee('Install Aplikasi LaporUNTAN');

        $loginResponse = $this->get(route('login'));
        $loginResponse->assertOk();
        $this->assertSame(
            1,
            substr_count((string) $loginResponse->getContent(), 'rel="manifest" href="/manifest.webmanifest"'),
            'Manifest link should appear exactly once in auth/admin layout head.'
        );
    }
}
