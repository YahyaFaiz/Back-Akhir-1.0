<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\CategoryGroup;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $groups = ['Fasilitas Kelas', 'Fasilitas Gedung'];

        foreach ($groups as $group) {
            CategoryGroup::firstOrCreate(['name' => $group]);
        }

        // 1. Elektronik & Kelistrikan
        Category::create([
            'icon' => '⚡',
            'nama' => 'Elektronik & Kelistrikan',
            'group' => 'Fasilitas Kelas',
            'hint' => 'Masalah perangkat elektronik dan kelistrikan di ruangan',
            'subkategori' => [
                ['nama' => 'AC', 'allowManual' => false, 'petunjuk' => 'AC tidak menyala, tidak dingin, mengeluarkan suara tidak normal, atau air menetes.'],
                ['nama' => 'Proyektor', 'allowManual' => false, 'petunjuk' => 'Proyektor tidak menyala, tampilan tidak muncul, gambar buram, atau kabel HDMI/VGA bermasalah.'],
                ['nama' => 'Lampu', 'allowManual' => false, 'petunjuk' => 'Lampu tidak menyala, berkedip, atau lampu rusak.'],
                ['nama' => 'Sakelar/Stopkontak', 'allowManual' => false, 'petunjuk' => 'Sakelar tidak berfungsi, stopkontak longgar, atau konsleting listrik.'],
                ['nama' => 'Lainnya (Sebutkan)', 'allowManual' => true, 'petunjuk' => ''],
            ],
        ]);

        // 2. Perabotan / Furnitur
        Category::create([
            'icon' => '🪑',
            'nama' => 'Perabotan / Furnitur',
            'group' => 'Fasilitas Kelas',
            'hint' => 'Masalah perabotan dan furnitur ruangan',
            'subkategori' => [
                ['nama' => 'Kursi Mahasiswa', 'allowManual' => false, 'petunjuk' => 'Kursi patah, sandaran rusak, atau bagian kursi longgar.'],
                ['nama' => 'Meja Dosen/Kelas', 'allowManual' => false, 'petunjuk' => 'Meja retak, kaki meja goyang, atau permukaan meja rusak.'],
                ['nama' => 'Papan Tulis', 'allowManual' => false, 'petunjuk' => 'Papan tulis retak, tidak bisa ditulis, atau penghapus tidak berfungsi.'],
                ['nama' => 'Lainnya (Sebutkan)', 'allowManual' => true, 'petunjuk' => ''],
            ],
        ]);

        // 3. Sanitasi & Infrastruktur
        Category::create([
            'icon' => '🚿',
            'nama' => 'Sanitasi & Infrastruktur',
            'group' => 'Fasilitas Gedung',
            'hint' => 'Masalah sanitasi dan infrastruktur gedung',
            'subkategori' => [
                ['nama' => 'WC/Toilet', 'allowManual' => false, 'petunjuk' => 'Toilet mampet, flush tidak berfungsi, atau terdapat kebocoran.'],
                ['nama' => 'Wastafel', 'allowManual' => false, 'petunjuk' => 'Wastafel bocor, saluran tersumbat, atau keran patah.'],
                ['nama' => 'Keran Air', 'allowManual' => false, 'petunjuk' => 'Keran air bocor, tidak mengalir, atau sulit diputar.'],
                ['nama' => 'Pintu/Jendela', 'allowManual' => false, 'petunjuk' => 'Pintu tidak bisa dikunci, engsel rusak, jendela pecah, atau handle patah.'],
                ['nama' => 'Lainnya (Sebutkan)', 'allowManual' => true, 'petunjuk' => ''],
            ],
        ]);
    }
}
