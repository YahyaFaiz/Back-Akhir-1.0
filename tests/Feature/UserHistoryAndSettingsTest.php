<?php

namespace Tests\Feature;

use App\Models\Report;
use App\Models\User;
use Database\Seeders\FacultyStudyProgramSeeder;
use Database\Seeders\GeofenceSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class UserHistoryAndSettingsTest extends TestCase
{
    use RefreshDatabase;

    private function sampleBase64Png(): string
    {
        return 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=';
    }

    public function test_user_a_creates_multiple_reports_and_sees_all_own_reports_via_user_id_relation(): void
    {
        Storage::fake('public');
        $this->seed([
            FacultyStudyProgramSeeder::class,
            GeofenceSeeder::class,
        ]);

        $userA = User::factory()->create([
            'name' => 'Mahasiswa A',
            'email' => 'user.a@mhs.untan.ac.id',
            'role' => User::ROLE_PELAPOR,
        ]);

        // Coordinate inside Informatika & UNTAN campus boundary
        $lat = -0.05585;
        $lng = 109.34515;

        $this->actingAs($userA)->from(route('lapor'))->post(route('lapor.store'), [
            'judul' => 'Kerusakan Meja Lab A1',
            'category_name' => 'Fasilitas Kelas',
            'subcategory_name' => 'Meja Kuliah',
            'catatan' => 'Kaki meja patah.',
            'lat' => $lat,
            'lng' => $lng,
            'photo_data' => $this->sampleBase64Png(),
        ])->assertRedirect(route('lapor'));

        $this->actingAs($userA)->from(route('lapor'))->post(route('lapor.store'), [
            'judul' => 'Lampu Koridor A2 Padam',
            'category_name' => 'Kelistrikan',
            'subcategory_name' => 'Lampu',
            'catatan' => 'Gelap saat malam.',
            'lat' => $lat,
            'lng' => $lng,
            'photo_data' => $this->sampleBase64Png(),
        ])->assertRedirect(route('lapor'));

        $this->assertSame(2, $userA->reports()->count());
        $this->assertDatabaseHas('reports', [
            'judul' => 'Kerusakan Meja Lab A1',
            'user_id' => $userA->id,
        ]);
        $this->assertDatabaseHas('reports', [
            'judul' => 'Lampu Koridor A2 Padam',
            'user_id' => $userA->id,
        ]);

        $response = $this->actingAs($userA)->get(route('user.riwayat'));
        $response->assertOk();
        $response->assertSee('Kerusakan Meja Lab A1');
        $response->assertSee('Lampu Koridor A2 Padam');
    }

    public function test_user_b_only_sees_own_reports_and_not_user_a_or_unlinked_reports_with_same_email(): void
    {
        $userA = User::factory()->create([
            'name' => 'Mahasiswa A',
            'email' => 'user.a@mhs.untan.ac.id',
            'role' => User::ROLE_PELAPOR,
        ]);

        $userB = User::factory()->create([
            'name' => 'Mahasiswa B',
            'email' => 'user.b@mhs.untan.ac.id',
            'role' => User::ROLE_PELAPOR,
        ]);

        Report::create([
            'user_id' => $userA->id,
            'judul' => 'Laporan Rahasia Milik User A',
            'kategori' => 'Fasilitas Kelas',
            'lokasi_fisik' => 'Gedung FT',
            'lat' => -0.05585,
            'lng' => 109.34515,
            'email_pelapor' => $userB->email, // Even if email matches User B, user_id belongs to User A!
            'nama_pelapor' => $userB->name,
            'status' => 'Menunggu',
            'status_geofence' => 'Informatika',
            'foto_url' => '/storage/reports/a.png',
        ]);

        Report::create([
            'user_id' => null,
            'judul' => 'Laporan Anonim Tanpa User ID',
            'kategori' => 'Fasilitas Gedung',
            'lokasi_fisik' => 'Gedung FMIPA',
            'lat' => -0.05660,
            'lng' => 109.34400,
            'email_pelapor' => $userB->email, // Legacy/anon row without user_id must not be claimed via email
            'nama_pelapor' => $userB->name,
            'status' => 'Menunggu',
            'status_geofence' => 'Fakultas MIPA',
            'foto_url' => '/storage/reports/anon.png',
        ]);

        Report::create([
            'user_id' => $userB->id,
            'judul' => 'Laporan Resmi Milik User B',
            'kategori' => 'Fasilitas Kelas',
            'lokasi_fisik' => 'Gedung Informatika',
            'lat' => -0.05585,
            'lng' => 109.34515,
            'email_pelapor' => $userB->email,
            'nama_pelapor' => $userB->name,
            'status' => 'Voting',
            'status_geofence' => 'Informatika',
            'foto_url' => '/storage/reports/b.png',
        ]);

        $response = $this->actingAs($userB)->get(route('user.riwayat'));
        $response->assertOk();
        $response->assertSee('Laporan Resmi Milik User B');
        $response->assertDontSee('Laporan Rahasia Milik User A');
        $response->assertDontSee('Laporan Anonim Tanpa User ID');
    }

    public function test_user_cannot_access_other_users_history_via_url_or_id_manipulation(): void
    {
        $userA = User::factory()->create(['role' => User::ROLE_PELAPOR]);
        $userB = User::factory()->create(['role' => User::ROLE_PELAPOR]);

        $reportB = Report::create([
            'user_id' => $userB->id,
            'judul' => 'Laporan Eksklusif User B',
            'kategori' => 'Fasilitas Gedung',
            'lokasi_fisik' => 'Fakultas Teknik',
            'lat' => -0.05620,
            'lng' => 109.34510,
            'status' => 'Menunggu',
            'status_geofence' => 'Fakultas Teknik',
            'foto_url' => '/storage/reports/b.png',
        ]);

        // 1. Manipulating route parameter /lapor/riwayat/{report}
        $this->actingAs($userA)
            ->get(route('user.riwayat', $reportB))
            ->assertForbidden();

        $this->actingAs($userA)
            ->getJson(route('user.riwayat', $reportB))
            ->assertForbidden();

        // 2. Manipulating query string ?user_id=
        $this->actingAs($userA)
            ->get(route('user.riwayat', ['user_id' => $userB->id]))
            ->assertForbidden();

        // 3. Manipulating query string ?id= or ?report_id=
        $this->actingAs($userA)
            ->get(route('user.riwayat', ['id' => $reportB->id]))
            ->assertForbidden();

        $this->actingAs($userA)
            ->get(route('user.riwayat', ['report_id' => $reportB->id]))
            ->assertForbidden();
    }

    public function test_user_can_view_report_details_and_realtime_status_updates_from_database(): void
    {
        $superAdmin = User::factory()->create(['role' => User::ROLE_SUPER_ADMIN]);
        $user = User::factory()->create(['role' => User::ROLE_PELAPOR]);

        $report = Report::create([
            'user_id' => $user->id,
            'judul' => 'Pintu Kelas Engsel Lepas',
            'kategori' => 'Fasilitas Kelas',
            'detail_kategori' => 'Pintu',
            'lokasi_fisik' => 'Fakultas Teknik Gedung Utama',
            'lat' => -0.05620,
            'lng' => 109.34510,
            'catatan_pelapor' => 'Pintu sulit ditutup.',
            'status' => 'Menunggu',
            'status_geofence' => 'Fakultas Teknik',
            'foto_url' => '/storage/reports/pintu.png',
        ]);

        // Initial check: status Menunggu & detail accessible
        $detailJson = $this->actingAs($user)
            ->getJson(route('user.riwayat', $report))
            ->assertOk()
            ->assertJsonPath('report.id', $report->id)
            ->assertJsonPath('report.kode', $report->kode_laporan)
            ->assertJsonPath('report.status', 'Menunggu');

        // Admin moderates -> Voting
        $this->actingAs($superAdmin)->postJson(route('laporanmasuk.moderate', $report), [
            'keputusan' => 'publish',
            'catatan' => 'Disetujui masuk tahap validasi.',
        ])->assertOk();

        $this->actingAs($user)
            ->getJson(route('user.riwayat', $report))
            ->assertOk()
            ->assertJsonPath('report.status', 'Voting')
            ->assertJsonPath('report.catatan_moderasi', 'Disetujui masuk tahap validasi.');

        // Admin updates BMN -> Perbaikan -> Selesai
        $this->actingAs($superAdmin)->putJson(route('laporanmasuk.bmn', $report), [
            'status' => 'Perbaikan',
            'nomor_spk' => 'SPK/BMN/2026/777',
            'catatan_teknisi' => 'Sedang diganti engsel baru.',
        ])->assertOk();

        $this->actingAs($user)
            ->get(route('user.riwayat', $report))
            ->assertOk()
            ->assertSee('Pintu Kelas Engsel Lepas')
            ->assertSee('SPK\/BMN\/2026\/777', false)
            ->assertSee('Perbaikan');

        $this->actingAs($superAdmin)->putJson(route('laporanmasuk.bmn', $report), [
            'status' => 'Selesai',
            'nomor_spk' => 'SPK/BMN/2026/777',
            'catatan_teknisi' => 'Engsel pintu telah selesai diperbaiki.',
        ])->assertOk();

        $this->actingAs($user)
            ->getJson(route('user.riwayat', $report))
            ->assertOk()
            ->assertJsonPath('report.status', 'Selesai')
            ->assertJsonPath('report.spk', 'SPK/BMN/2026/777');
    }

    public function test_user_can_update_profile_information_with_validation(): void
    {
        $existingUser = User::factory()->create([
            'email' => 'taken@mhs.untan.ac.id',
            'role' => User::ROLE_PELAPOR,
        ]);

        $user = User::factory()->create([
            'name' => 'Nama Awal',
            'email' => 'awal@mhs.untan.ac.id',
            'role' => User::ROLE_PELAPOR,
        ]);

        $this->actingAs($user)
            ->get(route('user.settings'))
            ->assertOk()
            ->assertSee('Nama Awal')
            ->assertSee('awal@mhs.untan.ac.id');

        // Validation failure when using another user's email
        $this->actingAs($user)
            ->from(route('user.settings'))
            ->put(route('user.settings.profile'), [
                'name' => 'Nama Baru',
                'email' => $existingUser->email,
            ])
            ->assertRedirect(route('user.settings'))
            ->assertSessionHasErrors(['email']);

        // Valid profile update
        $this->actingAs($user)
            ->from(route('user.settings'))
            ->put(route('user.settings.profile'), [
                'name' => 'Nama Pelapor Baru',
                'email' => 'baru@mhs.untan.ac.id',
            ])
            ->assertRedirect(route('user.settings'))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success_profile');

        $user->refresh();
        $this->assertSame('Nama Pelapor Baru', $user->name);
        $this->assertSame('baru@mhs.untan.ac.id', $user->email);
        $this->assertSame(User::ROLE_PELAPOR, $user->role);
    }

    public function test_user_can_update_password_with_old_password_verification(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('old-secret-123'),
            'role' => User::ROLE_PELAPOR,
        ]);

        // Fails with wrong current password
        $this->actingAs($user)
            ->from(route('user.settings'))
            ->put(route('user.settings.password'), [
                'current_password' => 'wrong-old-password',
                'password' => 'new-secret-456',
                'password_confirmation' => 'new-secret-456',
            ])
            ->assertRedirect(route('user.settings'))
            ->assertSessionHasErrors(['current_password']);

        $this->assertTrue(Hash::check('old-secret-123', $user->refresh()->password));

        // Succeeds with valid current password
        $this->actingAs($user)
            ->from(route('user.settings'))
            ->put(route('user.settings.password'), [
                'current_password' => 'old-secret-123',
                'password' => 'new-secret-456',
                'password_confirmation' => 'new-secret-456',
            ])
            ->assertRedirect(route('user.settings'))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success_password');

        $this->assertTrue(Hash::check('new-secret-456', $user->refresh()->password));
    }

    public function test_user_cannot_escalate_role_or_modify_other_users_account(): void
    {
        $admin = User::factory()->create([
            'name' => 'Admin Resmi',
            'email' => 'admin.resmi@untan.ac.id',
            'role' => User::ROLE_SUPER_ADMIN,
        ]);

        $user = User::factory()->create([
            'name' => 'Pelapor Biasa',
            'email' => 'pelapor.biasa@mhs.untan.ac.id',
            'role' => User::ROLE_PELAPOR,
        ]);

        // Attempt to inject id, user_id, role, is_active, faculty_id
        $this->actingAs($user)
            ->from(route('user.settings'))
            ->put(route('user.settings.profile'), [
                'id' => $admin->id,
                'user_id' => $admin->id,
                'name' => 'Pelapor Diubah',
                'email' => 'pelapor.biasa@mhs.untan.ac.id',
                'role' => User::ROLE_SUPER_ADMIN,
                'is_active' => 0,
                'faculty_id' => 1,
            ])
            ->assertRedirect(route('user.settings'))
            ->assertSessionHasNoErrors();

        $user->refresh();
        $admin->refresh();

        // User's role & active state remain locked
        $this->assertSame(User::ROLE_PELAPOR, $user->role);
        $this->assertTrue($user->is_active);
        $this->assertNull($user->faculty_id);
        $this->assertSame('Pelapor Diubah', $user->name);

        // Admin account remains completely untouched
        $this->assertSame('Admin Resmi', $admin->name);
        $this->assertSame('admin.resmi@untan.ac.id', $admin->email);
        $this->assertSame(User::ROLE_SUPER_ADMIN, $admin->role);
    }

    public function test_admin_settings_still_functions_normally_and_blocks_pelapor_from_admin_pages(): void
    {
        $admin = User::factory()->create([
            'name' => 'Admin FT',
            'email' => 'admin.ft@untan.ac.id',
            'password' => Hash::make('admin-pass-123'),
            'role' => User::ROLE_ADMIN_FAKULTAS,
        ]);

        $pelapor = User::factory()->create([
            'role' => User::ROLE_PELAPOR,
        ]);

        // Admin can access and update via Admin Settings (Livewire)
        $this->actingAs($admin)->get(route('profile.edit'))->assertOk();

        Livewire::actingAs($admin)
            ->test('pages::settings.profile')
            ->set('name', 'Admin FT Updated')
            ->set('email', 'admin.ft@untan.ac.id')
            ->call('updateProfileInformation')
            ->assertHasNoErrors();

        $this->assertSame('Admin FT Updated', $admin->refresh()->name);

        Livewire::actingAs($admin)
            ->test('pages::settings.security')
            ->set('current_password', 'admin-pass-123')
            ->set('password', 'admin-pass-999')
            ->set('password_confirmation', 'admin-pass-999')
            ->call('updatePassword')
            ->assertHasNoErrors();

        $this->assertTrue(Hash::check('admin-pass-999', $admin->refresh()->password));

        // Admin visiting User-only routes is redirected to Admin Dashboard
        $this->actingAs($admin)->get(route('user.riwayat'))->assertRedirect(route('dashboard'));
        $this->actingAs($admin)->get(route('user.settings'))->assertRedirect(route('dashboard'));

        // Pelapor (User) is blocked from ALL Admin pages & Admin Settings
        $this->actingAs($pelapor)->get(route('dashboard'))->assertRedirect(route('lapor'));
        $this->actingAs($pelapor)->get(route('laporanmasuk'))->assertRedirect(route('lapor'));
        $this->actingAs($pelapor)->get(route('kelolaadmin'))->assertRedirect(route('lapor'));
        $this->actingAs($pelapor)->get(route('kelolaketegori'))->assertRedirect(route('lapor'));
        $this->actingAs($pelapor)->get(route('pemetaanwilayah'))->assertRedirect(route('lapor'));
        $this->actingAs($pelapor)->get(route('keloladatagedung'))->assertRedirect(route('lapor'));
        $this->actingAs($pelapor)->get(route('rekapitulasi'))->assertRedirect(route('lapor'));
        $this->actingAs($pelapor)->get(route('profile.edit'))->assertRedirect(route('lapor'));
        $this->actingAs($pelapor)->get(route('appearance.edit'))->assertRedirect(route('lapor'));
        $this->actingAs($pelapor)
            ->withSession(['auth.password_confirmed_at' => time()])
            ->get(route('security.edit'))
            ->assertRedirect(route('lapor'));
    }

    public function test_pelapor_navigation_displays_riwayat_and_settings_only_when_logged_in_as_user(): void
    {
        // Guest sees neither Riwayat Laporan nor Pengaturan Akun menu links
        $guestHome = $this->get(route('home'));
        $guestHome->assertOk();
        $guestHome->assertDontSee(route('user.riwayat'));
        $guestHome->assertDontSee(route('user.settings'));

        // Logged-in User (pelapor) sees both Riwayat Laporan and Pengaturan Akun links
        $pelapor = User::factory()->create(['role' => User::ROLE_PELAPOR]);
        $userHome = $this->actingAs($pelapor)->get(route('home'));
        $userHome->assertOk();
        $userHome->assertSee(route('user.riwayat'));
        $userHome->assertSee(route('user.settings'));
        $userHome->assertSee('Riwayat Laporan');
        $userHome->assertSee('Pengaturan Akun');
    }
}
