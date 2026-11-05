<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\CategoryGroup;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $groups = [
            'Ruang Kuliah / Kelas',
            'Laboratorium / Studio',
            'Fasilitas Umum / Servis',
            'Ruang Kantor / Administrasi',
            'Area Luar / Outdoor Gedung',
        ];

        // Bersihkan group & kategori seed lama jika masih ada
        CategoryGroup::whereIn('name', ['Fasilitas Kelas', 'Fasilitas Gedung'])->delete();
        Category::whereIn('group', ['Fasilitas Kelas', 'Fasilitas Gedung'])->delete();

        foreach ($groups as $group) {
            CategoryGroup::firstOrCreate(['name' => $group]);
        }

        $categories = [
            // =====================================================================
            // 1. RUANG KULIAH / KELAS (meja, kursi kuliah, proyektor, papan tulis)
            // =====================================================================
            [
                'icon' => '🪑',
                'nama' => 'Perabotan & Inventaris Kelas',
                'group' => 'Ruang Kuliah / Kelas',
                'hint' => 'Kerusakan meja kuliah/dosen, kursi kuliah, papan tulis, dan podium di ruang kelas',
                'subkategori' => [
                    [
                        'nama' => 'Kursi Kuliah / Mahasiswa',
                        'allowManual' => false,
                        'petunjuk' => 'Kursi kuliah patah, meja lipat kursi lepas/goyang, sandaran rusak, atau baut rangka lepas.',
                    ],
                    [
                        'nama' => 'Meja Kuliah / Meja Dosen',
                        'allowManual' => false,
                        'petunjuk' => 'Permukaan meja retak/berlubang, kaki meja goyang/patah, atau laci meja rusak.',
                    ],
                    [
                        'nama' => 'Papan Tulis (Whiteboard)',
                        'allowManual' => false,
                        'petunjuk' => 'Permukaan papan tulis retak/mengelupas, noda spidol tidak bisa dihapus, atau dudukan papan lepas.',
                    ],
                    [
                        'nama' => 'Podium / Mimbar Kelas',
                        'allowManual' => false,
                        'petunjuk' => 'Podium kelas rusak, bagian kayu keropos, atau tidak stabil saat digunakan.',
                    ],
                    [
                        'nama' => 'Lainnya (Sebutkan)',
                        'allowManual' => true,
                        'petunjuk' => 'Tuliskan detail perabotan atau inventaris ruang kuliah lainnya yang rusak.',
                    ],
                ],
            ],
            [
                'icon' => '📽️',
                'nama' => 'Multimedia & Kelistrikan Kelas',
                'group' => 'Ruang Kuliah / Kelas',
                'hint' => 'Masalah proyektor, layar proyektor, AC ruang kuliah, lampu, dan stopkontak kelas',
                'subkategori' => [
                    [
                        'nama' => 'Proyektor & Layar Proyektor',
                        'allowManual' => false,
                        'petunjuk' => 'Proyektor tidak menyala, tampilan buram/berbintik, kabel HDMI/VGA rusak, atau layar proyektor macet.',
                    ],
                    [
                        'nama' => 'AC / Pendingin Ruang Kelas',
                        'allowManual' => false,
                        'petunjuk' => 'AC kelas tidak dingin, mati total, air menetes/bocor ke dalam kelas, atau mengeluarkan suara bising.',
                    ],
                    [
                        'nama' => 'Lampu & Penerangan Kelas',
                        'allowManual' => false,
                        'petunjuk' => 'Lampu ruang kuliah mati, berkedip-kedip, redup, atau rumah lampu rusak.',
                    ],
                    [
                        'nama' => 'Sakelar & Stopkontak Kelas',
                        'allowManual' => false,
                        'petunjuk' => 'Stopkontak longgar/terlepas dari dinding, tidak ada aliran listrik, sakelar macet, atau berbau hangus.',
                    ],
                    [
                        'nama' => 'Audio / Sound System Kelas',
                        'allowManual' => false,
                        'petunjuk' => 'Speaker kelas mati, suara pecah/berdengung, atau mikrofon ruang kuliah tidak berfungsi.',
                    ],
                    [
                        'nama' => 'Lainnya (Sebutkan)',
                        'allowManual' => true,
                        'petunjuk' => 'Tuliskan perangkat multimedia atau kelistrikan ruang kuliah lainnya yang bermasalah.',
                    ],
                ],
            ],
            [
                'icon' => '🚪',
                'nama' => 'Fisik & Bangunan Ruang Kelas',
                'group' => 'Ruang Kuliah / Kelas',
                'hint' => 'Kerusakan pintu, jendela, plafon, lantai, atau dinding ruang kuliah',
                'subkategori' => [
                    [
                        'nama' => 'Pintu & Kunci Ruang Kelas',
                        'allowManual' => false,
                        'petunjuk' => 'Gagang pintu patah, kunci macet/tidak bisa dikunci, engsel pintu turun, atau daun pintu rusak.',
                    ],
                    [
                        'nama' => 'Jendela & Tirai / Gorden Kelas',
                        'allowManual' => false,
                        'petunjuk' => 'Kaca jendela pecah/retak, engsel/pengait jendela rusak, atau tirai penutup jendela lepas.',
                    ],
                    [
                        'nama' => 'Plafon & Atap Ruang Kelas',
                        'allowManual' => false,
                        'petunjuk' => 'Plafon kelas berlubang, rembes/bocor saat hujan, atau papan plafon menggantung berbahaya.',
                    ],
                    [
                        'nama' => 'Lantai & Dinding Kelas',
                        'allowManual' => false,
                        'petunjuk' => 'Keramik lantai pecah/terangkat, dinding retak, atau plesteran tembok mengelupas.',
                    ],
                    [
                        'nama' => 'Lainnya (Sebutkan)',
                        'allowManual' => true,
                        'petunjuk' => 'Tuliskan bagian fisik bangunan ruang kuliah lainnya yang mengalami kerusakan.',
                    ],
                ],
            ],

            // =====================================================================
            // 2. LABORATORIUM / STUDIO (komputer, alat praktikum, AC lab)
            // =====================================================================
            [
                'icon' => '💻',
                'nama' => 'Komputer & Alat Praktikum',
                'group' => 'Laboratorium / Studio',
                'hint' => 'Kerusakan komputer/PC lab, alat praktikum, instrumen studio, dan jaringan lab',
                'subkategori' => [
                    [
                        'nama' => 'Komputer / PC Laboratorium',
                        'allowManual' => false,
                        'petunjuk' => 'PC lab mati total, monitor tidak tampil/bergaris, keyboard/mouse rusak, atau gagal menyala.',
                    ],
                    [
                        'nama' => 'Alat Praktikum / Instrumen Lab',
                        'allowManual' => false,
                        'petunjuk' => 'Alat ukur/praktikum rusak, sensor tidak akurat, komponen patah, atau gagal beroperasi.',
                    ],
                    [
                        'nama' => 'Perangkat Studio & Proyektor Lab',
                        'allowManual' => false,
                        'petunjuk' => 'Proyektor lab mati/buram, peralatan audio-visual studio rusak, atau papan tulis lab bermasalah.',
                    ],
                    [
                        'nama' => 'Jaringan Internet / Kabel LAN Lab',
                        'allowManual' => false,
                        'petunjuk' => 'Konektor/port LAN meja praktikum putus, switch/Wi-Fi lab mati, atau jaringan lokal tidak terhubung.',
                    ],
                    [
                        'nama' => 'Lainnya (Sebutkan)',
                        'allowManual' => true,
                        'petunjuk' => 'Tuliskan nama komputer, alat praktikum, atau perangkat studio lainnya yang rusak.',
                    ],
                ],
            ],
            [
                'icon' => '❄️',
                'nama' => 'AC Lab & Utilitas Laboratorium',
                'group' => 'Laboratorium / Studio',
                'hint' => 'Masalah AC lab, instalasi listrik meja praktikum, exhaust fan, dan pencahayaan lab',
                'subkategori' => [
                    [
                        'nama' => 'AC Lab / Pendingin Studio',
                        'allowManual' => false,
                        'petunjuk' => 'AC laboratorium tidak dingin, mati, bocor menetes di dekat alat/komputer, atau berbunyi keras.',
                    ],
                    [
                        'nama' => 'Stopkontak & Panel Listrik Lab',
                        'allowManual' => false,
                        'petunjuk' => 'Stopkontak meja praktikum mati/longgar, UPS/stabilizer rusak, atau MCB listrik lab sering turun.',
                    ],
                    [
                        'nama' => 'Exhaust Fan / Sirkulasi Udara & Air Lab',
                        'allowManual' => false,
                        'petunjuk' => 'Exhaust fan/ventilasi lab mati, lemari asam bermasalah, atau wastafel/keran air lab bocor.',
                    ],
                    [
                        'nama' => 'Lampu & Penerangan Lab',
                        'allowManual' => false,
                        'petunjuk' => 'Lampu ruang laboratorium/studio mati, berkedip, atau kurang terang untuk praktikum.',
                    ],
                    [
                        'nama' => 'Lainnya (Sebutkan)',
                        'allowManual' => true,
                        'petunjuk' => 'Tuliskan utilitas atau kelistrikan laboratorium/studio lainnya yang bermasalah.',
                    ],
                ],
            ],
            [
                'icon' => '🧪',
                'nama' => 'Perabotan & Keselamatan Lab (K3)',
                'group' => 'Laboratorium / Studio',
                'hint' => 'Kerusakan meja/kursi praktikum, lemari bahan/alat, pintu, dan peralatan K3 lab',
                'subkategori' => [
                    [
                        'nama' => 'Meja & Kursi Praktikum / Studio',
                        'allowManual' => false,
                        'petunjuk' => 'Meja kerja praktikum rusak/goyang, permukaan meja terkelupas, atau kursi lab/studio patah.',
                    ],
                    [
                        'nama' => 'Lemari Alat & Rak Penyimpanan Lab',
                        'allowManual' => false,
                        'petunjuk' => 'Pintu lemari kaca/penyimpanan alat macet, kunci rusak, atau penyangga rak patah.',
                    ],
                    [
                        'nama' => 'Peralatan Keselamatan Kerja (APAR / P3K)',
                        'allowManual' => false,
                        'petunjuk' => 'Tabung APAR kedaluwarsa/tekanan habis, kotak P3K rusak, atau emergency shower/eyewash macet.',
                    ],
                    [
                        'nama' => 'Pintu, Jendela & Fisik Ruang Lab',
                        'allowManual' => false,
                        'petunjuk' => 'Pintu akses lab rusak, kaca jendela pecah, plafon lab bocor, atau keramik lantai pecah.',
                    ],
                    [
                        'nama' => 'Lainnya (Sebutkan)',
                        'allowManual' => true,
                        'petunjuk' => 'Tuliskan perabotan atau fasilitas ruang laboratorium/studio lainnya yang rusak.',
                    ],
                ],
            ],

            // =====================================================================
            // 3. FASILITAS UMUM / SERVIS (toilet, wastafel, koridor, tangga, hall)
            // =====================================================================
            [
                'icon' => '🚿',
                'nama' => 'Toilet & Sanitasi Gedung',
                'group' => 'Fasilitas Umum / Servis',
                'hint' => 'Masalah toilet, wastafel, keran air, saluran pembuangan, dan fasilitas kamar mandi',
                'subkategori' => [
                    [
                        'nama' => 'Toilet / Kloset & Flush',
                        'allowManual' => false,
                        'petunjuk' => 'Kloset mampet/tersumbat, tombol flush tidak berfungsi, dudukan kloset pecah, atau air meluap.',
                    ],
                    [
                        'nama' => 'Wastafel & Cermin Toilet',
                        'allowManual' => false,
                        'petunjuk' => 'Wastafel bocor/tersumbat, pipa bawah wastafel lepas, atau kaca cermin wastafel pecah.',
                    ],
                    [
                        'nama' => 'Keran Air & Jet Shower',
                        'allowManual' => false,
                        'petunjuk' => 'Keran air patah, bocor menetes terus, air mati/tidak mengalir, atau selang shower rusak.',
                    ],
                    [
                        'nama' => 'Pintu, Kunci & Lampu Toilet',
                        'allowManual' => false,
                        'petunjuk' => 'Grendel/kunci pintu bilik toilet rusak, engsel lepas, lampu toilet mati, atau exhaust fan mati.',
                    ],
                    [
                        'nama' => 'Saluran Air / Lantai Toilet Tergenang',
                        'allowManual' => false,
                        'petunjuk' => 'Floor drain tersumbat, lantai toilet banjir/licin, atau pipa sanitasi bocor.',
                    ],
                    [
                        'nama' => 'Lainnya (Sebutkan)',
                        'allowManual' => true,
                        'petunjuk' => 'Tuliskan kerusakan fasilitas toilet atau sanitasi gedung lainnya.',
                    ],
                ],
            ],
            [
                'icon' => '🏛️',
                'nama' => 'Koridor, Tangga & Hall Gedung',
                'group' => 'Fasilitas Umum / Servis',
                'hint' => 'Kerusakan koridor/selasar, tangga, railing, hall/lobby utama, mushola, dan akses gedung',
                'subkategori' => [
                    [
                        'nama' => 'Koridor / Selasar Gedung',
                        'allowManual' => false,
                        'petunjuk' => 'Keramik koridor pecah/terangkat, plafon selasar bocor saat hujan, atau lampu koridor mati.',
                    ],
                    [
                        'nama' => 'Tangga & Pegangan Tangga (Railing)',
                        'allowManual' => false,
                        'petunjuk' => 'Anak tangga retak/gompal, lapisan anti-slip lepas, lampu tangga mati, atau besi pegangan goyang.',
                    ],
                    [
                        'nama' => 'Hall / Lobby & Area Tunggu',
                        'allowManual' => false,
                        'petunjuk' => 'Pintu utama hall rusak, kursi tunggu lobby patah, plafon hall bocor, atau AC/kipas hall mati.',
                    ],
                    [
                        'nama' => 'Mushola & Tempat Wudhu Gedung',
                        'allowManual' => false,
                        'petunjuk' => 'Keran tempat wudhu bocor/patah, kipas/AC mushola mati, lampu padam, atau pintu mushola rusak.',
                    ],
                    [
                        'nama' => 'Lift / Jalur Disabilitas (Ramp)',
                        'allowManual' => false,
                        'petunjuk' => 'Lift gedung tidak berfungsi/macet, tombol lift rusak, atau pegangan jalur ramp disabilitas patah.',
                    ],
                    [
                        'nama' => 'Lainnya (Sebutkan)',
                        'allowManual' => true,
                        'petunjuk' => 'Tuliskan fasilitas umum atau area servis gedung lainnya yang mengalami kerusakan.',
                    ],
                ],
            ],

            // =====================================================================
            // 4. RUANG KANTOR / ADMINISTRASI (ruang dosen, tata usaha, ruang senat)
            // =====================================================================
            [
                'icon' => '💼',
                'nama' => 'Fasilitas Ruang Dosen & Prodi',
                'group' => 'Ruang Kantor / Administrasi',
                'hint' => 'Kerusakan fasilitas di ruang dosen, ruang ketua jurusan/prodi, dan ruang staf pengajar',
                'subkategori' => [
                    [
                        'nama' => 'Ruang Dosen (AC, Lampu & Listrik)',
                        'allowManual' => false,
                        'petunjuk' => 'AC ruang dosen mati/bocor, lampu ruangan padam, atau stopkontak meja kerja dosen tidak berfungsi.',
                    ],
                    [
                        'nama' => 'Meja, Kursi & Loker Ruang Dosen',
                        'allowManual' => false,
                        'petunjuk' => 'Kursi kerja dosen patah/rusak, meja kerja goyang, atau lemari/loker dosen tidak bisa dikunci.',
                    ],
                    [
                        'nama' => 'Pintu, Jendela & Fisik Ruang Dosen',
                        'allowManual' => false,
                        'petunjuk' => 'Kunci/gagang pintu ruang dosen rusak, jendela pecah, plafon bocor, atau lantai rusak.',
                    ],
                    [
                        'nama' => 'Lainnya (Sebutkan)',
                        'allowManual' => true,
                        'petunjuk' => 'Tuliskan detail kerusakan fasilitas di ruang dosen atau ruang jurusan/prodi lainnya.',
                    ],
                ],
            ],
            [
                'icon' => '🗂️',
                'nama' => 'Ruang Tata Usaha (TU) & Administrasi',
                'group' => 'Ruang Kantor / Administrasi',
                'hint' => 'Kerusakan di ruang tata usaha, loket layanan akademik, dan ruang arsip',
                'subkategori' => [
                    [
                        'nama' => 'Ruang & Loket Pelayanan Tata Usaha',
                        'allowManual' => false,
                        'petunjuk' => 'Meja/kaca loket pelayanan rusak, kursi tunggu layanan patah, atau pintu ruang TU bermasalah.',
                    ],
                    [
                        'nama' => 'AC, Lampu & Kelistrikan Tata Usaha',
                        'allowManual' => false,
                        'petunjuk' => 'AC ruang TU tidak dingin/menetes, lampu mati, atau jaringan listrik/internet administrasi putus.',
                    ],
                    [
                        'nama' => 'Meja Kerja & Lemari Arsip TU',
                        'allowManual' => false,
                        'petunjuk' => 'Lemari penyimpanan berkas/arsip rusak, laci macet, atau kursi/meja staf administrasi patah.',
                    ],
                    [
                        'nama' => 'Lainnya (Sebutkan)',
                        'allowManual' => true,
                        'petunjuk' => 'Tuliskan detail kerusakan fasilitas di ruang Tata Usaha / administrasi lainnya.',
                    ],
                ],
            ],
            [
                'icon' => '🎙️',
                'nama' => 'Ruang Senat, Rapat & Ruang Sidang',
                'group' => 'Ruang Kantor / Administrasi',
                'hint' => 'Kerusakan fasilitas di ruang senat, ruang rapat pimpinan, atau ruang ujian/sidang',
                'subkategori' => [
                    [
                        'nama' => 'Ruang Senat / Rapat (Audio & Proyektor)',
                        'allowManual' => false,
                        'petunjuk' => 'Proyektor/layar ruang senat mati, mikrofon meja rapat tidak berfungsi, atau sound system rusak.',
                    ],
                    [
                        'nama' => 'AC & Penerangan Ruang Senat / Rapat',
                        'allowManual' => false,
                        'petunjuk' => 'AC ruang senat/rapat tidak dingin atau bocor, lampu padam, atau stopkontak meja rapat mati.',
                    ],
                    [
                        'nama' => 'Meja Konferensi, Kursi & Interior Rapat',
                        'allowManual' => false,
                        'petunjuk' => 'Kursi ruang senat/rapat patah, meja sidang rusak, pintu macet, atau plafon ruangan rembes.',
                    ],
                    [
                        'nama' => 'Lainnya (Sebutkan)',
                        'allowManual' => true,
                        'petunjuk' => 'Tuliskan kerusakan fasilitas ruang senat, ruang rapat, atau ruang sidang lainnya.',
                    ],
                ],
            ],

            // =====================================================================
            // 5. AREA LUAR / OUTDOOR GEDUNG (parkiran, taman gedung, papan penunjuk arah)
            // =====================================================================
            [
                'icon' => '🅿️',
                'nama' => 'Area Parkiran & Akses Luar Gedung',
                'group' => 'Area Luar / Outdoor Gedung',
                'hint' => 'Kerusakan fasilitas parkiran gedung, kanopi parkir, portal, dan jalur pejalan kaki',
                'subkategori' => [
                    [
                        'nama' => 'Area Parkiran (Paving / Aspal / Marka)',
                        'allowManual' => false,
                        'petunjuk' => 'Paving block/aspal parkiran berlubang atau amblas, genangan air di parkiran, atau pembatas parkir rusak.',
                    ],
                    [
                        'nama' => 'Kanopi Parkir & Palang / Portal',
                        'allowManual' => false,
                        'petunjuk' => 'Atap kanopi parkiran bocor/lepas, tiang penyangga keropos, atau palang/pagar parkiran rusak.',
                    ],
                    [
                        'nama' => 'Jalur Pedestrian / Trotoar Gedung',
                        'allowManual' => false,
                        'petunjuk' => 'Keramik/paving trotoar sekitar gedung pecah, licin berlumut, atau penutup jalur jalan amblas.',
                    ],
                    [
                        'nama' => 'Lainnya (Sebutkan)',
                        'allowManual' => true,
                        'petunjuk' => 'Tuliskan kerusakan fasilitas area parkiran atau akses jalan luar gedung lainnya.',
                    ],
                ],
            ],
            [
                'icon' => '🌳',
                'nama' => 'Taman Gedung, Papan Arah & Penerangan Luar',
                'group' => 'Area Luar / Outdoor Gedung',
                'hint' => 'Kerusakan taman gedung, papan penunjuk arah (signage), lampu luar, dan saluran drainase',
                'subkategori' => [
                    [
                        'nama' => 'Papan Penunjuk Arah (Signage) & Papan Nama',
                        'allowManual' => false,
                        'petunjuk' => 'Papan penunjuk arah gedung miring/roboh, huruf/tulisan lepas atau pudar, atau tertutup objek.',
                    ],
                    [
                        'nama' => 'Taman Gedung & Bangku Taman',
                        'allowManual' => false,
                        'petunjuk' => 'Bangku taman/kursi outdoor patah, gazebo taman rusak, tembok pot taman pecah, atau pohon tumbang.',
                    ],
                    [
                        'nama' => 'Lampu Taman & Penerangan Outdoor',
                        'allowManual' => false,
                        'petunjuk' => 'Lampu taman/parkiran mati saat malam hari, kaca lampu pecah, tiang miring, atau kabel terkelupas.',
                    ],
                    [
                        'nama' => 'Drainase / Selokan & Tempat Sampah Luar',
                        'allowManual' => false,
                        'petunjuk' => 'Besi penutup selokan (grating) patah/hilang, saluran air luar tersumbat/meluap, atau bak sampah rusak.',
                    ],
                    [
                        'nama' => 'Lainnya (Sebutkan)',
                        'allowManual' => true,
                        'petunjuk' => 'Tuliskan fasilitas taman, signage, atau area outdoor gedung lainnya yang rusak.',
                    ],
                ],
            ],
        ];

        foreach ($categories as $item) {
            Category::updateOrCreate(
                [
                    'nama' => $item['nama'],
                    'group' => $item['group'],
                ],
                [
                    'icon' => $item['icon'],
                    'hint' => $item['hint'],
                    'subkategori' => $item['subkategori'],
                    'is_active' => true,
                ]
            );
        }
    }
}
