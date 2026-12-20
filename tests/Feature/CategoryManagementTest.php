<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\CategoryGroup;
use App\Models\Report;
use App\Models\User;
use Database\Seeders\CategorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CategoryManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_old_archive_categories_are_removed_and_replaced_by_streamlined_taxonomy_without_touching_reports(): void
    {
        CategoryGroup::create(['name' => 'Ruang Kuliah / Kelas']);
        Category::create([
            'icon' => '🪑',
            'nama' => 'Perabotan & Inventaris Kelas',
            'group' => 'Indoor',
            'hint' => 'Arsip lama ruang kelas',
            'subkategori' => [['nama' => 'Kursi Kuliah / Mahasiswa', 'is_active' => true]],
            'is_active' => true,
        ]);
        Category::create([
            'icon' => '🚿',
            'nama' => 'Toilet & Sanitasi Gedung',
            'group' => 'Fasilitas Umum / Servis',
            'hint' => 'Arsip lama toilet',
            'subkategori' => [['nama' => 'Wastafel & Cermin Toilet', 'is_active' => true]],
            'is_active' => false,
        ]);

        Report::create([
            'judul' => 'Laporan Lama Tetap Aman',
            'kategori' => 'Perabotan & Inventaris Kelas',
            'detail_kategori' => 'Kursi Kuliah / Mahasiswa',
            'lokasi_fisik' => 'Gedung A',
            'lat' => -0.056,
            'lng' => 109.345,
            'status' => 'Menunggu',
            'foto_url' => '/storage/reports/old.jpg',
        ]);

        CategorySeeder::syncTaxonomy();

        $this->assertDatabaseMissing('categories', ['nama' => 'Perabotan & Inventaris Kelas']);
        $this->assertDatabaseMissing('categories', ['nama' => 'Toilet & Sanitasi Gedung']);
        $this->assertDatabaseMissing('category_groups', ['name' => 'Ruang Kuliah / Kelas']);

        $this->assertSame(6, Category::count());
        $this->assertEqualsCanonicalizing(['Indoor', 'Outdoor'], CategoryGroup::pluck('name')->all());
        $this->assertSame(1, Report::count());
    }

    public function test_kelola_kategori_page_renders_minimalist_workspace_without_legacy_archive_and_enforces_super_admin(): void
    {
        $this->seed(CategorySeeder::class);

        $superAdmin = User::factory()->create(['role' => User::ROLE_SUPER_ADMIN]);
        $adminFakultas = User::factory()->create(['role' => User::ROLE_ADMIN_FAKULTAS]);

        $this->actingAs($adminFakultas)->get(route('kelolaketegori'))->assertForbidden();

        $response = $this->actingAs($superAdmin)->get(route('kelolaketegori'));
        $response->assertOk();

        $html = $response->getContent();
        $this->assertStringContainsString('window.categoryManager', $html);
        $this->assertStringContainsString('x-data="categoryManager()"', $html);
        $this->assertLessThan(strpos($html, 'x-data="categoryManager()"'), strpos($html, 'window.categoryManager'));
        $this->assertStringNotContainsString('Arsip Kategori Lama', $html);

        $viewCategories = collect($response->viewData('categoriesData'))->pluck('nama')->all();
        $this->assertContains('Kelistrikan, Lampu & AC', $viewCategories);
        $this->assertContains('Area Luar & Parkiran', $viewCategories);
    }

    public function test_category_and_inline_objects_crud_multi_add_move_toggle_and_delete_protection(): void
    {
        $this->seed(CategorySeeder::class);
        $superAdmin = User::factory()->create(['role' => User::ROLE_SUPER_ADMIN]);

        // 1. Tambah kategori baru beserta objek awal dipisah koma
        $storeCat = $this->actingAs($superAdmin)->postJson(route('category.store'), [
            'nama' => 'Keamanan & Proteksi Gedung',
            'icon' => '🔒',
            'area_type' => 'Indoor',
            'hint' => 'CCTV, akses pintu elektronik, dan alarm',
            'initial_objects' => 'CCTV, Akses Kartu',
            'is_active' => true,
        ]);

        $storeCat->assertCreated();
        $catId = $storeCat->json('category.id');
        $this->assertCount(2, $storeCat->json('category.objects'));

        // 2. Tambah banyak objek sekaligus dengan pemisah koma
        $multiAdd = $this->actingAs($superAdmin)->postJson(route('category.objects.store', $catId), [
            'nama' => 'Alarm Darurat, Sirine, Sensor Asap',
        ]);

        $multiAdd->assertCreated();
        $this->assertCount(5, $multiAdd->json('category.objects'));

        // 3. Toggle status objek -> hilang dari /api/categories
        $toggleObj = $this->actingAs($superAdmin)->patchJson(route('category.objects.toggle-status', [
            'category' => $catId,
            'objectIndex' => 0,
        ]));
        $toggleObj->assertOk();
        $this->assertFalse($toggleObj->json('category.objects.0.is_active'));

        $apiCats = collect($this->getJson('/api/categories')->json());
        $apiTarget = $apiCats->firstWhere('id', $catId);
        $this->assertNotNull($apiTarget);
        $this->assertNotContains('CCTV', collect($apiTarget['objects'])->pluck('name')->all());

        // 4. Edit & pindahkan objek ke kategori lain secara inline
        $otherCat = Category::where('id', '!=', $catId)->firstOrFail();
        $moveObj = $this->actingAs($superAdmin)->putJson(route('category.objects.update', [
            'category' => $catId,
            'objectIndex' => 1, // Akses Kartu
        ]), [
            'nama' => 'Smart Lock Pintu',
            'is_active' => true,
            'target_category_id' => $otherCat->id,
        ]);

        $moveObj->assertOk();
        $this->assertCount(4, $moveObj->json('category.objects'));
        $this->assertContains('Smart Lock Pintu', collect($moveObj->json('target_category.objects'))->pluck('nama')->all());

        // 5. Proteksi hapus bila objek/kategori dipakai laporan
        Report::create([
            'judul' => 'Alarm Darurat Rusak',
            'kategori' => 'Keamanan & Proteksi Gedung',
            'detail_kategori' => 'Alarm Darurat',
            'lokasi_fisik' => 'Gedung B',
            'lat' => -0.056,
            'lng' => 109.345,
            'status' => 'Menunggu',
            'foto_url' => '/storage/reports/test.jpg',
        ]);

        $this->actingAs($superAdmin)->deleteJson(route('category.objects.destroy', [
            'category' => $catId,
            'objectIndex' => 1, // Alarm Darurat
        ]))->assertStatus(422);

        $this->actingAs($superAdmin)->deleteJson(route('category.destroy', $catId))
            ->assertStatus(422);

        // Objek yang belum dipakai laporan tetap bisa dihapus 1-klik
        $this->actingAs($superAdmin)->deleteJson(route('category.objects.destroy', [
            'category' => $catId,
            'objectIndex' => 2, // Sirine
        ]))->assertOk();
    }
}
