<?php

use App\Models\Category;
use Database\Seeders\CategorySeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('categories') || ! Schema::hasTable('category_groups')) {
            return;
        }

        // Hapus arsip kategori lama berbasis ruangan dan muat taksonomi baru yang ringkas (tanpa menyentuh tabel reports)
        CategorySeeder::syncTaxonomy();

        // Pastikan seluruh kategori tersisa memiliki struktur objek ternormalisasi
        foreach (Category::all() as $category) {
            $category->update([
                'group' => $category->area_type,
                'subkategori' => $category->normalizedObjects(),
            ]);
        }
    }

    public function down(): void
    {
        // Aman terhadap data laporan yang sudah tersimpan.
    }
};
