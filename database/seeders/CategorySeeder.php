<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\CategoryGroup;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;

class CategorySeeder extends Seeder
{
    /**
     * Taksonomi ringkas 6 Kategori Fasilitas + 35 Objek Kerusakan (Subkategori)
     * yang dikonsolidasikan langsung dari referensi 13 kategori arsip lama tanpa duplikasi ruangan.
     *
     * @return array<int, array{icon: string, nama: string, group: string, hint: string, objects: array<int, string>}>
     */
    public static function defaultTaxonomy(): array
    {
        return [
            [
                'icon' => '⚡',
                'nama' => 'Kelistrikan, Lampu & AC',
                'group' => Category::AREA_INDOOR,
                'hint' => 'Instalasi listrik, lampu penerangan, AC/pendingin, dan sirkulasi udara ruangan',
                'objects' => [
                    'AC / Pendingin',
                    'Lampu & Penerangan',
                    'Stopkontak & Sakelar',
                    'Kipas / Exhaust Fan',
                    'Panel Listrik / MCB',
                ],
            ],
            [
                'icon' => '🪑',
                'nama' => 'Perabotan & Inventaris',
                'group' => Category::AREA_INDOOR,
                'hint' => 'Meja, kursi, papan tulis, podium, loket layanan, serta lemari atau rak penyimpanan',
                'objects' => [
                    'Kursi / Bangku',
                    'Meja',
                    'Papan Tulis',
                    'Lemari / Loker / Rak',
                    'Podium / Loket',
                ],
            ],
            [
                'icon' => '💻',
                'nama' => 'Multimedia, IT & Alat Lab',
                'group' => Category::AREA_INDOOR,
                'hint' => 'Proyektor, komputer/PC, alat praktikum/studio, perangkat audio, dan jaringan internet',
                'objects' => [
                    'Proyektor & Layar',
                    'Komputer / PC',
                    'Alat Praktikum / Studio',
                    'Audio / Sound System',
                    'Wi-Fi / Jaringan LAN',
                ],
            ],
            [
                'icon' => '🏢',
                'nama' => 'Fisik & Akses Bangunan',
                'group' => Category::AREA_INDOOR,
                'hint' => 'Pintu, jendela, plafon, lantai/dinding, tangga, lift/ramp disabilitas, dan peralatan K3',
                'objects' => [
                    'Pintu & Kunci',
                    'Jendela / Kaca / Tirai',
                    'Plafon & Atap',
                    'Lantai & Dinding',
                    'Tangga & Railing',
                    'Lift / Ramp Disabilitas',
                    'APAR / Peralatan K3',
                ],
            ],
            [
                'icon' => '🚿',
                'nama' => 'Toilet, Air & Sanitasi',
                'group' => Category::AREA_INDOOR,
                'hint' => 'Kloset, keran/shower, wastafel, cermin, tempat wudhu, dan saluran air dalam gedung',
                'objects' => [
                    'Kloset / Flush',
                    'Keran / Jet Shower',
                    'Wastafel & Cermin',
                    'Saluran Air / Floor Drain',
                    'Tempat Wudhu / Mushola',
                ],
            ],
            [
                'icon' => '🌳',
                'nama' => 'Area Luar & Parkiran',
                'group' => Category::AREA_OUTDOOR,
                'hint' => 'Parkiran, kanopi/portal, trotoar, lampu luar, drainase/selokan, taman, papan arah, dan tempat sampah',
                'objects' => [
                    'Jalan / Paving Parkiran',
                    'Kanopi Parkir & Portal',
                    'Trotoar / Jalur Pedestrian',
                    'Lampu Taman / Penerangan Luar',
                    'Selokan / Drainase',
                    'Taman & Bangku Luar',
                    'Papan Penunjuk Arah',
                    'Tempat Sampah Luar',
                ],
            ],
        ];
    }

    /**
     * Hapus arsip kategori & grup ruangan lama dari tabel master kategori,
     * lalu ganti secara idempoten dengan taksonomi baru (tanpa menyentuh data tabel reports).
     */
    public static function syncTaxonomy(): void
    {
        $groupIds = [];
        foreach (Category::AREA_TYPES as $areaType) {
            $group = CategoryGroup::firstOrCreate(['name' => $areaType]);
            $groupIds[$areaType] = $group->id;
        }

        // Hapus grup ruangan arsip lama
        CategoryGroup::whereNotIn('name', Category::AREA_TYPES)->delete();

        // Hapus kategori arsip lama berbasis ruangan & gantikan dengan taksonomi baru
        Category::whereIn('group', Category::LEGACY_GROUPS)
            ->orWhereIn('nama', Category::LEGACY_CATEGORY_NAMES)
            ->delete();

        $hasCategoryGroupFk = Schema::hasColumn('categories', 'category_group_id');

        foreach (self::defaultTaxonomy() as $item) {
            $existing = Category::query()
                ->get()
                ->first(fn (Category $c): bool => mb_strtolower(trim($c->nama)) === mb_strtolower($item['nama']));

            $seedObjects = array_map(
                fn (string $objName): array => [
                    'nama' => $objName,
                    'is_active' => true,
                ],
                $item['objects']
            );

            if (! $existing) {
                $payload = [
                    'icon' => $item['icon'],
                    'nama' => $item['nama'],
                    'group' => $item['group'],
                    'hint' => $item['hint'],
                    'subkategori' => $seedObjects,
                    'is_active' => true,
                ];
                if ($hasCategoryGroupFk) {
                    $payload['category_group_id'] = $groupIds[$item['group']] ?? null;
                }
                Category::create($payload);

                continue;
            }

            $currentObjects = $existing->normalizedObjects();
            $existingNamesLower = array_map(
                fn (array $o): string => mb_strtolower($o['nama']),
                $currentObjects
            );

            $mergedObjects = $currentObjects;
            foreach ($seedObjects as $seedObj) {
                if (! in_array(mb_strtolower($seedObj['nama']), $existingNamesLower, true)) {
                    $mergedObjects[] = $seedObj;
                }
            }

            $updatePayload = [
                'icon' => trim((string) $existing->icon) !== '' ? $existing->icon : $item['icon'],
                'group' => $item['group'],
                'hint' => trim((string) $existing->hint) !== '' ? $existing->hint : $item['hint'],
                'subkategori' => $mergedObjects,
            ];
            if ($hasCategoryGroupFk) {
                $updatePayload['category_group_id'] = $groupIds[$item['group']] ?? $existing->category_group_id;
            }
            $existing->update($updatePayload);
        }
    }

    public function run(): void
    {
        self::syncTaxonomy();
    }
}
