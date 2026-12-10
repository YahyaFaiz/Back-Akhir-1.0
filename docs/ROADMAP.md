# Rencana Pengembangan Proyek (`ROADMAP.md`)

Dokumen ini menyusun rencana pengerjaan berikutnya secara bertahap dan terukur berdasarkan hasil audit teknis pada [`docs/PROJECT_STATUS.md`](./PROJECT_STATUS.md). Urutan prioritas difokuskan untuk memperbaiki alur yang terputus (*critical bugs*), menutup celah keamanan hak akses, menyelesaikan fitur parsial, menyeragamkan UI/UX, dan melengkapi pengujian.

---

## Ringkasan Fase Pengembangan

```mermaid
flowchart LR
    P1["Fase 1: Perbaikan Bug Kritis & Alur Utama"] --> P2["Fase 2: Keamanan Autentikasi & RBAC"]
    P2 --> P3["Fase 3: Penyelesaian Fitur Parsial & Database"]
    P3 --> P4["Fase 4: Konsistensi UI/UX & Navigasi"]
    P4 --> P5["Fase 5: Pengujian & Penyempurnaan Akhir"]
```

---

## Fase 1 — Perbaikan Bug Kritis & Penyambungan Alur Utama (Prioritas Tertinggi) — ✅ SELESAI

Fokus pada perbaikan *bug* yang menghambat jalannya fungsi inti pelaporan, validasi partisipatif, dan tampilan dasbor admin:

- [x] **1.1. Perbaiki Kegagalan CSRF (HTTP 419) pada Halaman Validasi**
  - Tambahkan `<meta name="csrf-token" content="{{ csrf_token() }}">` pada [`resources/views/lapor/partials/head.blade.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/resources/views/lapor/partials/head.blade.php) agar pengiriman *vote* melalui `fetch()` di `validasi.blade.php` berhasil.
- [x] **1.2. Buat Endpoint `/api/geo/resolve` & Integrasi Deteksi Fakultas/Gedung**
  - Tambahkan rute `GET /api/geo/resolve` pada `routes/web.php` yang mengarah ke `PublicReportController@resolveLocation`.
  - Lakukan pemeriksaan *Point-in-Polygon* terhadap tabel `geofences` (`scope` = `UNTAN`, `Fakultas`, `Prodi`) dan `gedungs` untuk mengembalikan JSON `{ faculty, building, in_campus, geofence_name }`.
- [x] **1.3. Perbaiki Penyimpanan `status_geofence` Saat Membuat Laporan (`POST /lapor`)**
  - Pada `PublicReportController@store`, tentukan nama wilayah *geofence* Fakultas/Prodi aktual tempat titik `(lat, lng)` berada dan simpan ke kolom `reports.status_geofence` agar laporan dapat dilihat dan dimoderasi oleh `admin_fakultas` dan `admin_prodi` sesuai *scope*-nya.
- [x] **1.4. Tampilkan Komponen *Flash Message* & Validasi Error di Halaman Buat Laporan**
  - Tambahkan komponen peringatan `session('success')`, `session('error')`, dan `$errors->any()` bergaya *Controlled Comic* pada `buatLaporan.blade.php` agar pelapor mendapat kepastian apakah laporannya berhasil dikirim atau ditolak oleh *geofence*.
- [x] **1.5. Aktifkan Kembali View Dashboard Utama & Menu Sidebar Admin**
  - Ubah `DashboardController@index` agar merender `view('dashboard', ...)` (bukan placeholder `dashboard2`).
  - Buka komentar (`{{-- ... --}}`) pada [`resources/views/layouts/app/sidebar.blade.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/resources/views/layouts/app/sidebar.blade.php) untuk menu **Laporan Masuk**, **Kategori & Subkategori**, **Data Gedung & Scope**, dan **Rekap**, serta sesuaikan visibilitas menu berdasarkan peran (`UserPolicy` & `isSuperAdmin()`).
- [x] **1.6. Perbaiki Bug Tampilan Tabel Gedung & Tabel Laporan Masuk**
  - Pada `keloladatagedung.blade.php`, ganti pembacaan `item.polygon` menjadi `item.coordinates` agar jumlah titik poligon dan koordinat pusat (*centroid*) tampil dengan benar.
  - Pada `laporanmasuk.blade.php`, definisikan metode `applyFilter()` di dalam `laporanManager()` dan tambahkan kondisi tampilan label untuk status `'Ditolak'` agar tidak tertulis `"Selesai"`.

---

## Fase 2 — Pengamanan Autentikasi, Peran Pengguna, & Hak Akses (RBAC) — ✅ SELESAI

Fokus pada penutupan celah keamanan login, registrasi mandiri, dan pembatasan kewenangan antarperan:

- [x] **2.1. Pisahkan Peran Registrasi Publik dari Peran Admin**
  - Tambahkan peran `'pelapor'` ke dalam konstanta `User::ROLES` beserta `User::ADMIN_ROLES` dan helper `isPelapor()` / `isAdmin()`.
  - Ubah `CreateNewUser.php` agar setiap pendaftaran mandiri melalui `/register` mendapatkan `role => 'pelapor'` (bukan default `'admin_prodi'`).
  - Buat *middleware* khusus rute admin (`EnsureUserIsAdmin`, alias `'admin'`) yang menolak pengguna berperannya `'pelapor'` dari mengakses `/dashboard`, `/laporanmasuk`, dan rute admin lainnya, serta mengarahkan mereka ke `/lapor`.
- [x] **2.2. Terapkan Pemeriksaan Status `is_active` Saat Login & Sesi Berjalan**
  - Tambahkan pengecekan `is_active == true` pada proses autentikasi Fortify (`Fortify::authenticateUsing`) dan di *middleware* admin (`EnsureUserIsAdmin`) agar akun yang dinonaktifkan segera dikeluarkan (*logout*) dan tidak dapat masuk.
- [x] **2.3. Batasi Hak Akses Manajemen Kategori Hanya untuk `super_admin`**
  - Tambahkan otorisasi peran `isSuperAdmin()` pada seluruh fungsi di `CategoryController` dan sembunyikan menu **Kategori & Subkategori** bagi `admin_fakultas` serta `admin_prodi`.

---

## Fase 3 — Penyelesaian Fitur Parsial & Penyempurnaan Struktur Database — ✅ SELESAI

Fokus pada kelengkapan data spasial, validasi partisipatif yang utuh, dan konsistensi database:

- [x] **3.1. Sinkronisasi Data `GeofenceSeeder` dengan Struktur Fakultas & Prodi**
  - Sesuaikan nama wilayah pada `GeofenceSeeder.php` agar selaras dengan `FacultyStudyProgramSeeder.php` (`Fakultas Teknik`, `Fakultas MIPA`, `Informatika`, `Sistem Komputer`), daftarkan `GeofenceSeeder` ke dalam `DatabaseSeeder.php`, dan jalankan *seeding* idempoten ke database.
- [x] **3.2. Penyempurnaan Fitur Validasi Partisipatif (`report_votes`)**
  - Buat migrasi inkremental dan model `ReportVote` (`report_votes`) beserta relasi `Report::votes()` untuk menyimpan `report_id`, `user_id`, `voter_identifier`, `vote` (`setuju` / `tidak`), `comment`, `photo_path`, serta koordinat `lat` & `lng` validator.
  - Terapkan validasi jarak *Haversine* <= 100 meter di sisi backend (`PublicReportController@vote`) dan kunci 1 pengguna/identifier = 1 *vote* per laporan.
- [x] **3.3. Perbaikan Privasi Riwayat Laporan (`/riwayat` & `/riwayat-laporan`)**
  - Filter laporan berdasarkan `email_pelapor` pengguna yang sedang login atau identifier unik berbasis sesi & *cookie* (`lapor_reporter_id`) bagi pelapor anonim agar pengunjung tidak melihat laporan anonim milik pengguna lain.
- [x] **3.4. Penyempurnaan Pencatatan `ActivityLog` & Statistik Dinamis**
  - Tambahkan pencatatan `ActivityLog` pada `ReportController` (saat *triage* / `moderate`, `updateBmn`, dan `destroy`) serta `GedungController` (`store`, `update`, `destroy`).
  - Seragamkan nama kategori log antara *controller* (`akses`, `aset`, `spasial`, `moderasi`) dengan pemetaan warna di `DashboardController`.
  - Ganti nilai statis `'onlineCount' => 1` di `DashboardController` dan angka statis `9` di `kelolaadmin.blade.php` dengan perhitungan query database aktual (`sessions` & `geofences`).
- [x] **3.5. Implementasi Fungsi Cetak & Ekspor Rekapitulasi**
  - Hubungkan filter kategori di `rekapitulasi.blade.php` dengan daftar kategori aktual dari tabel `categories`.
  - Aktifkan fungsi cetak bukti laporan (`window.print()`) di `riwayatStatusLaporan.blade.php` serta unduhan CSV nyata dan cetak rekapitulasi di `rekapitulasi.blade.php`.

---

## Fase 4 — Harmonisasi UI/UX & Pembersihan Kode Tampilan — ✅ SELESAI

Fokus pada penerapan pedoman [`docs/UI_UX_GUIDELINE.md`](./UI_UX_GUIDELINE.md) secara menyeluruh:

- [x] **4.1. Standarisasi Warna Badge Status Laporan di Seluruh Halaman**
  - Seragamkan kode warna untuk `Menunggu` (Amber), `Voting` (Biru), `Perbaikan` (Indigo), `Selesai` (Hijau), dan `Ditolak` (Merah) pada `welcome.blade.php`, `laporanmasuk.blade.php`, `riwayatStatusLaporan.blade.php`, dan `validasi.blade.php`.
- [x] **4.2. Pembersihan Duplikasi Pustaka CDN**
  - Hapus pemuatan `<link>` / `<script>` / partial Leaflet ganda pada `welcome.blade.php`, `buatLaporan.blade.php`, dan `riwayatStatusLaporan.blade.php` karena sudah dimuat melalui `lapor/partials/head.blade.php`.
- [x] **4.3. Perbaikan Navigasi Publik & Responsivitas Seluler**
  - Lengkapi menu *drawer* seluler di `lapor/partials/navbar.blade.php` (tambahkan tautan *Riwayat Laporan*, *Settings*, *Dashboard Admin*, dan *Login/Logout*) serta perbaiki tautan kosong `href=""` / `href="#"` di navbar dan footer beranda.

---

## Fase 5 — Pengujian Otomatis (*Automated Testing*) & Pemeliharaan Dokumentasi — ✅ SELESAI

- [x] **5.1. Pengujian Fitur Inti dengan Pest / PHPUnit**
  - Buat pengujian fitur menyeluruh di [`tests/Feature/ReportWorkflowTest.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/tests/Feature/ReportWorkflowTest.php) untuk:
    1. Pengiriman laporan publik (`POST /lapor`), resolusi `/api/geo/resolve`, dan validasi spasial *Point-in-Polygon* geofence.
    2. Alur *voting* laporan (`POST /validasi/{report}/vote`), pencegahan *duplicate vote*, dan validasi jarak *Haversine* <= 100m di backend.
    3. Pembatasan *scope* otorisasi laporan antara `super_admin`, `admin_fakultas`, `admin_prodi`, dan `pelapor`.
    4. Siklus perubahan status laporan (`Menunggu` -> `Voting` -> `Perbaikan` -> `Selesai`) beserta pencatatan `ActivityLog` dan isolasi privasi riwayat anonim.
- [x] **5.2. Pembaruan Dokumentasi Berkala**
  - Perbarui [`docs/PROJECT_STATUS.md`](./PROJECT_STATUS.md) dan [`docs/ROADMAP.md`](./ROADMAP.md) menandai penyelesaian Fase 1 hingga Fase 5.

---

## Fase 6 — Pengembangan Sisi Pelapor: Riwayat Berbasis `user_id` & Pengaturan Akun User — ✅ SELESAI

- [x] **6.1. Relasi `user_id` pada Laporan & Halaman Riwayat Laporan User**
  - Tambahkan migrasi inkremental `user_id` (`nullable`, `constrained('users')->nullOnDelete()`) pada tabel `reports` beserta relasi `User::reports()` dan `Report::user()`.
  - Simpan `Auth::id()` saat User login mengirim laporan, gunakan relasi `user_id` sebagai satu-satunya penanda kepemilikan bagi User login, pertahankan mekanisme cookie/sesi untuk laporan anonim, dan tolak manipulasi URL/ID milik pengguna lain (`403`).
  - Lengkapi tampilan [`resources/views/lapor/pages/riwayatStatusLaporan.blade.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/resources/views/lapor/pages/riwayatStatusLaporan.blade.php) dengan kode laporan, foto, detail lengkap, catatan moderasi/teknisi, dan timeline progres.
- [x] **6.2. Halaman Pengaturan Akun User & Penggunaan Ulang Logika Settings Admin**
  - Satukan logika validasi dan penyimpanan profil/password berbasis `Auth::user()` di [`ProfileValidationRules.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/app/Concerns/ProfileValidationRules.php) dan [`PasswordValidationRules.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/app/Concerns/PasswordValidationRules.php) agar digunakan bersama oleh Settings Admin (Livewire) dan Settings User (`PublicReportController`).
  - Buat middleware `user` ([`EnsureUserIsPelapor.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/app/Http/Middleware/EnsureUserIsPelapor.php)), kunci rute `/settings/*` khusus Admin, buat halaman [`resources/views/lapor/pages/settings.blade.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/resources/views/lapor/pages/settings.blade.php), perbarui navigasi pelapor, dan verifikasi melalui [`UserHistoryAndSettingsTest.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/tests/Feature/UserHistoryAndSettingsTest.php).
- [x] **6.3. Penyempurnaan Struktur Kelompok Area Fasilitas, Kategori, & Subkategori Kerusakan (`buatLaporan`)**
  - Ekstrak komponen pemilihan kategori ke partial [`resources/views/lapor/partials/buatLaporan/kategori.blade.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/resources/views/lapor/partials/buatLaporan/kategori.blade.php) dengan 5 Tab Group (*Ruang Kuliah / Kelas*, *Laboratorium / Studio*, *Fasilitas Umum / Servis*, *Ruang Kantor / Administrasi*, *Area Luar / Outdoor Gedung*).
  - Perbarui [`CategorySeeder.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/database/seeders/CategorySeeder.php) dan endpoint `/api/categories` pada [`PublicReportController.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/app/Http/Controllers/PublicReportController.php) dengan daftar kategori, subkategori, petunjuk kerusakan, serta opsi *Lainnya (Sebutkan)*.
- [x] **6.4. Pembatasan Akses Halaman Buat Laporan & Hak Voting pada Halaman Validasi Berbasis Status Login**
  - Lindungi rute `GET /lapor`, `POST /lapor`, dan `POST /validasi/{report}/vote` dengan middleware `auth` serta pemeriksaan autentikasi di backend [`PublicReportController`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/app/Http/Controllers/PublicReportController.php), sambil mempertahankan menu *Lapor* di navbar dan akses lihat publik pada `GET /validasi`.
  - Arahkan pengguna belum login yang menekan tombol voting (*Setuju* / *Tidak Setuju*) pada [`validasi.blade.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/resources/views/lapor/pages/validasi.blade.php) ke halaman Login dengan validasi URL redirect internal yang aman pada [`FortifyServiceProvider.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/app/Providers/FortifyServiceProvider.php) agar kembali ke halaman `/lapor` atau `/validasi` setelah berhasil login.
- [x] **6.5. Peningkatan Logika Pemeriksaan Lokasi Ganda Zona Kampus UNTAN pada Fitur Buat Laporan**
  - Gunakan data poligon `Geofence` (`scope = UNTAN`) yang tersimpan di database dan dikelola melalui `pemetaanwilayah` sebagai sumber tunggal batas wilayah kampus.
  - Terapkan pemeriksaan lokasi GPS tahap pertama sebelum pengguna dapat mengakses formulir Buat Laporan, pemeriksaan lokasi GPS tahap kedua setelah pengambilan foto kamera (*capture*), penanganan izin GPS ditolak/tidak aktif/akurasi rendah (`> 100m`)/titik tepat di garis batas poligon/poligon belum tersedia, serta validasi *Point-in-Polygon* penuh di backend (`PublicReportController@create`, `resolveLocation`, dan `store`).
- [x] **6.6. Peningkatan Peta Interaktif Halaman Validasi, Marker Posisi User, & Animasi Radar Radius Validasi Berpusat di Titik Laporan**
  - Tampilkan posisi GPS pengguna secara real-time dengan marker ikon User khusus beserta efek visualnya (`validasi-user-ping`) sebagai penanda posisi visual pada peta Leaflet halaman Validasi (`/validasi`).
  - Tempatkan animasi radar melingkar (`validasi-radar-wave`) berpusat tepat pada koordinat masing-masing titik laporan (`upsertReportRadar`) dengan ukuran mengikuti nilai `voting_radius` hasil konfigurasi Admin pada tabel `reports`.
  - Tampilkan hanya laporan yang telah disetujui Admin (`status = 'Voting'`), bedakan tampilan marker laporan di dalam dan di luar radius validasi, tampilkan informasi kode laporan, kategori, lokasi, foto, status, serta jumlah suara *Setuju* dan *Tidak Setuju*, dan periksa jarak *Haversine* antara koordinat laporan dan posisi User terhadap `voting_radius` laporan baik di frontend maupun di backend (`PublicReportController@vote`).
- [x] **6.7. Peningkatan CRUD Poligon `pemetaanwilayah` dengan Leaflet-Geoman, Konsolidasi Pengelolaan Gedung, & Perbaikan Inisialisasi Seluruh Dashboard Admin**
  - Integrasikan **Leaflet-Geoman (`@geoman-io/leaflet-geoman-free@2.17.0`)** pada halaman `pemetaanwilayah` untuk menggantikan kontrol gambar pada peta tersebut tanpa merusak kompatibilitas `Leaflet.draw` dan `Turf.js`.
  - Dukung penuh 4 layer wilayah (`UNTAN` dengan input nama manual untuk penambahan banyak lokasi zona global seperti *UNTAN 1*, *UNTAN 2*, serta `Fakultas`, `Prodi`, `Gedung`) dengan warna/gaya berbeda, relasi wilayah induk, sinkronisasi tabel `geofences` dan `gedungs`, validasi geometri (*non-empty*, *self-intersection*, batas wilayah induk `UNTAN`, anti-duplikasi, dan anti-overlap pada layer yang sama) di frontend dan backend, serta penghapusan poligon yang aman tanpa menghapus data master `Faculty`, `StudyProgram`, maupun `Gedung`.
  - Hapus halaman `keloladatagedung` (`resources/views/keloladatagedung.blade.php`), `GedungController` (`app/Http/Controllers/GedungController.php`), rute `/keloladatagedung` & `/gedung*` di `routes/web.php`, serta menu *Data Gedung & Scope* di sidebar karena seluruh fungsi pengelolaan gedung & scope telah terkonsolidasi penuh di halaman `pemetaanwilayah`.
  - Perbaiki akar masalah halaman Dashboard Admin yang sebelumnya harus di-refresh: pindahkan pemuatan pustaka GIS (`Leaflet`, `Leaflet.draw`, `Leaflet-Geoman`, `Turf.js`) ke `<head>` dengan atribut `data-navigate-once` pada [`resources/views/partials/head.blade.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/resources/views/partials/head.blade.php), perbaiki peletakan `<script>` di luar `</x-layouts::app>` pada `kelolaadmin.blade.php`, dan deklarasikan seluruh factory komponen Alpine (`window.*`) sebelum elemen `x-data` pada seluruh halaman Admin.
- [x] **6.8. Peta Interaktif Leaflet & Cluster Marker pada Halaman Laporan Masuk Admin**
  - Tambahkan peta Leaflet utama (`#laporan-masuk-map`) pada [`resources/views/laporanmasuk.blade.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/resources/views/laporanmasuk.blade.php) dan pustaka `Leaflet.markercluster 1.5.3` pada [`resources/views/partials/head.blade.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/resources/views/partials/head.blade.php) untuk mengelompokkan marker laporan yang berdekatan serta memekarkan (*spiderfy*) marker laporan yang berada pada koordinat yang sama (misalnya beda lantai pada gedung yang sama) agar tidak saling menimpa.
- [x] **6.9. Audit dan Peningkatan Responsivitas, Fungsionalitas, & Konsistensi UI/UX Modul Pelapor/Publik**
  - Terapkan tinggi peta responsif (`welcome` & `validasi`), hilangkan `px-4` ganda antara `lapor/layouts/app.blade.php` dan halaman anak, tampilkan tombol *Ubah Foto* di layar sentuh tanpa menutupi objek foto, serta gunakan `100dvh` dan `env(safe-area-inset-bottom)` pada modal kamera dan peta.
  - Tingkatkan peta beranda (`welcome.blade.php`) dengan popup detail laporan, pengelompokan marker menggunakan `Leaflet.markercluster 1.5.3`, dan filter status marker interaktif pada legenda status.
  - Tingkatkan halaman Buat Laporan (`buatLaporan.blade.php`) dengan mengembalikan warna asli peta pemilihan lokasi, mengganti `alert()` browser menjadi pesan validasi inline bergaya *Controlled Comic*, menambahkan state loading & anti-double submit (`isSubmitting`), serta menambahkan field opsional `Lantai / Nama Ruangan` yang memperkaya `lokasi_fisik` tanpa mengubah cakupan `status_geofence`.
  - Tingkatkan halaman Validasi (`validasi.blade.php`) dengan indikator `✓ Sudah Anda Validasi` beserta pilihan suara pengguna, fitur unggah foto pendukung voting (`photo` -> `report_votes.photo_path`) lengkap dengan pratinjau dan validasi file, serta pencarian, filter `Hanya yang Dalam Radius Saya`, dan pengurutan jarak terdekat.
  - Tingkatkan halaman Riwayat (`riwayatStatusLaporan.blade.php`) dengan aturan `@media print` agar cetak bukti hanya menampilkan dokumen bukti laporan tanpa navbar/daftar/scrollbar, tampilkan rincian suara `👍 Setuju` dan `👎 Tidak Setuju` secara terpisah, standarkan tombol kembali (`route('home')`) serta ketebalan border `border-2` pada partial, dan tambahkan indikator loading pada halaman `settings.blade.php`.
- [x] **6.10. Implementasi Native Progressive Web App (PWA) & Custom Service Worker**
  - Buat [`public/manifest.webmanifest`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/public/manifest.webmanifest) beserta set ikon PWA (`192x192`, `512x512`, `maskable`, `apple-touch-icon`, dan `icon.svg`) bergaya *Controlled Comic* dan App Shortcuts ke `/lapor`, `/validasi`, dan `/riwayat`, serta tautkan metadata PWA pada `lapor/partials/head.blade.php` dan `partials/head.blade.php`.
  - Buat Custom Service Worker [`public/sw.js`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/public/sw.js) dengan strategi *Cache-First* untuk aset statis Vite & library GIS CDN terdaftar, *Network-Only* untuk request non-GET, `/api/*`, `/livewire/*`, autentikasi, voting, laporan, GPS, dan tile peta OSM, serta *Network-First* untuk navigasi halaman tanpa menyimpan HTML ber-CSRF atau data pribadi ke dalam cache.
  - Buat halaman [`resources/views/offline.blade.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/resources/views/offline.blade.php) dan rute `GET /offline` (`route('offline')`) yang mandiri, bebas token CSRF/data sesi, dan dilengkapi pemeriksaan koneksi nyata ke server.
  - Daftarkan Service Worker, pengelola instalasi (`beforeinstallprompt` Android/Chrome/Edge & panduan *Add to Home Screen* iOS Safari), serta indikator status koneksi (*Online*, *Offline*, *Menghubungkan...*) melalui [`resources/js/app.js`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/resources/js/app.js) dan [`resources/views/lapor/partials/navbar.blade.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/resources/views/lapor/partials/navbar.blade.php), serta verifikasi melalui [`tests/Feature/NativePwaTest.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/tests/Feature/NativePwaTest.php).
- [x] **6.11. Implementasi Indikator Tingkat Dampak Kerusakan (`Ringan`, `Sedang`, `Darurat`) & Verifikasi Triage Admin**
  - Tambahkan migrasi inkremental [`database/migrations/2026_11_26_000001_add_severity_level_to_reports_table.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/database/migrations/2026_11_26_000001_add_severity_level_to_reports_table.php) untuk kolom `severity_level` (pilihan awal pelapor), `verified_severity_level` (hasil verifikasi Admin), `severity_verified_by`, dan `severity_verified_at` pada tabel `reports`.
  - Tambahkan 3 kartu pilihan tingkat dampak (*Ringan*, *Sedang*, *Darurat*) bergaya *Controlled Comic* pada [`resources/views/lapor/partials/buatLaporan/kategori.blade.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/resources/views/lapor/partials/buatLaporan/kategori.blade.php) beserta validasi backend ketat (`in:ringan,sedang,darurat`) di [`PublicReportController`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/app/Http/Controllers/PublicReportController.php).
  - Integrasikan badge tingkat dampak, filter dampak, banner prioritas laporan Darurat menunggu triage, serta form verifikasi tingkat dampak oleh Admin pada [`resources/views/laporanmasuk.blade.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/resources/views/laporanmasuk.blade.php) dan [`ReportController`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/app/Http/Controllers/ReportController.php), serta tampilkan informasi dampak pada halaman Validasi, Riwayat, dan Beranda.
- [x] **6.12. Optimasi Kompresi Foto Sisi Klien (HTML5 Canvas) pada Buat Laporan & Validasi Voting**
  - Buat modul kompresi foto bersama [`resources/views/lapor/partials/photoCompressor.blade.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/resources/views/lapor/partials/photoCompressor.blade.php) (`window.LaporPhotoCompressor`) tanpa library pihak ketiga yang dimuat melalui [`resources/views/lapor/partials/head.blade.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/resources/views/lapor/partials/head.blade.php).
  - Optimalkan `capturePhoto()` pada [`resources/views/lapor/pages/buatLaporan.blade.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/resources/views/lapor/pages/buatLaporan.blade.php) dan `handleVotePhoto()` pada [`resources/views/lapor/pages/validasi.blade.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/resources/views/lapor/pages/validasi.blade.php) dengan *Proportional Downscaling* (sisi terpanjang maks `1600px`, `imageSmoothingEnabled = true`, `imageSmoothingQuality = 'high'`), *Adaptive Compression* bertahap (`0.82 -> 0.78 -> 0.72 -> 0.68 -> 0.65`) menuju target `200–400 KB` via `canvas.toBlob()`, pelestarian orientasi EXIF, serta perlindungan foto sebelumnya jika proses kompresi gagal.
  - Perkuat validasi gambar di [`app/Http/Controllers/PublicReportController.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/app/Http/Controllers/PublicReportController.php) (`store()` dan `vote()`) untuk mendukung JPEG, PNG, dan WebP, memeriksa ukuran payload Base64 sebelum pendekodean, memverifikasi tanda tangan MIME biner (`finfo` & `getimagesize`), menjaga konsistensi ekstensi penyimpanan pada `storage/app/public/reports/` dan `storage/app/public/votes/`, serta verifikasi melalui [`tests/Feature/PhotoCompressionOptimizationTest.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/tests/Feature/PhotoCompressionOptimizationTest.php).
- [x] **6.13. Optimasi UI/UX Mobile-First pada Seluruh Halaman Pelapor (Mobile App-Shell, Progressive Disclosure, & Responsive Bottom Sheet)**
  - Tambahkan *Bottom Navigation Bar* khusus mobile (`sm:hidden`, `fixed bottom-0`, `env(safe-area-inset-bottom)`) pada [`resources/views/lapor/partials/navbar.blade.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/resources/views/lapor/partials/navbar.blade.php) dan penyesuaian *safe area* pada [`resources/views/lapor/layouts/app.blade.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/resources/views/lapor/layouts/app.blade.php), [`resources/views/lapor/partials/head.blade.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/resources/views/lapor/partials/head.blade.php), serta [`resources/views/offline.blade.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/resources/views/offline.blade.php).
  - Optimalkan [`resources/views/lapor/pages/buatLaporan.blade.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/resources/views/lapor/pages/buatLaporan.blade.php), [`resources/views/lapor/partials/buatLaporan/kategori.blade.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/resources/views/lapor/partials/buatLaporan/kategori.blade.php), dan [`resources/views/lapor/partials/buatLaporan/info.blade.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/resources/views/lapor/partials/buatLaporan/info.blade.php) dengan *status chip* GPS terpadu, urutan *Camera-First*, grid 5 kelompok fasilitas ringkas, *segmented pill* 3 tingkat dampak beserta penjelasan dinamis, petunjuk `(i)` berbasis *Progressive Disclosure*, serta toggle field opsional (`ruangan` & `catatan`) tanpa menduplikasi input formulir.
  - Terapkan *Merged Filter Chips* horizontal dan kartu laporan ringkas pada [`resources/views/lapor/pages/riwayatStatusLaporan.blade.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/resources/views/lapor/pages/riwayatStatusLaporan.blade.php), *Segmented Switch* (`Mode Peta` / `Daftar Terdekat`) pada [`resources/views/lapor/pages/validasi.blade.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/resources/views/lapor/pages/validasi.blade.php), prioritas CTA & peta pada [`resources/views/welcome.blade.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/resources/views/welcome.blade.php), pola *Responsive Bottom Sheet* pada seluruh modal sisi Pelapor, serta verifikasi melalui [`tests/Feature/PelaporMobileUiUxTest.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/tests/Feature/PelaporMobileUiUxTest.php) dan pengujian browser lintas lebar `320px` s/d `1920px`.
- [x] **6.14. Implementasi Fitur Rekapitulasi Hierarkis, Dokumen Resmi, SPK, & Ekspor Data Tanpa Informasi Voting**
  - Bangun service terpusat [`app/Services/ReportRecapService.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/app/Services/ReportRecapService.php) sebagai sumber tunggal RBAC, validasi filter periode/wilayah/gedung/kategori/subkategori/status/dampak/SPK, resolusi hierarki wilayah per peran (`super_admin`, `admin_fakultas`, `admin_prodi`), perhitungan KPI eksekutif, durasi penanganan, dan tindak lanjut.
  - Perbarui [`app/Http/Controllers/ReportController.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/app/Http/Controllers/ReportController.php), [`routes/web.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/routes/web.php), dan [`resources/views/rekapitulasi.blade.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/resources/views/rekapitulasi.blade.php) dengan paginasi server-side dashboard, matriks ringkasan wilayah interaktif, tabel rincian ber-subheader kelompok, serta responsivitas kartu seluler.
  - Pisahkan 3 jenis output dokumen tanpa batas paginasi: [`resources/views/rekapitulasi/print-rekap.blade.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/resources/views/rekapitulasi/print-rekap.blade.php) (A4 Landscape), [`resources/views/rekapitulasi/print-spk.blade.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/resources/views/rekapitulasi/print-spk.blade.php) (A4 Portrait satuan & kolektif), dan endpoint ekspor CSV/Excel UTF-8 BOM 22 kolom bebas *formula injection*, tanpa menampilkan angka voting pada seluruh output rekapitulasi, serta verifikasi penuh melalui [`tests/Feature/HierarchicalRecapAndExportTest.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/tests/Feature/HierarchicalRecapAndExportTest.php).
- [x] **6.15. Perombakan UI/UX Halaman Dashboard Utama Admin Minimalis & Sinkronisasi Triage Spasial**
  - Rombak [`resources/views/dashboard.blade.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/resources/views/dashboard.blade.php) dan [`app/Http/Controllers/DashboardController.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/app/Http/Controllers/DashboardController.php) agar selaras dengan tata letak minimalis, padat, dan bersih pada halaman Rekapitulasi (`rekapitulasi.blade.php`).
  - Ganti kartu statistik lama dengan Top Bar terpadu (judul, cakupan wilayah RBAC, indikator admin online, pintasan aksi, serta strip 6 metrik operasional interaktif), gabungkan filter status & legenda peta dalam satu baris *filter pills* dengan warna status yang seragam, tambahkan panel kanan bertab (*Antrian Laporan* prioritas/terbaru dengan `Fokus Peta`, *Wilayah & Progres*, dan *Log Aktivitas*), serta tambahkan modal pratinjau detail laporan yang terhubung langsung ke halaman `Laporan Masuk`.
- [x] **6.16. Implementasi Sistem Deteksi Laporan Duplikat (*Soft-Block*) & Dukungan Bukti Partisipatif *(Menunggu Pengujian Manual Pengguna)***
  - Tambahkan migrasi inkremental [`database/migrations/2026_12_10_000001_add_duplicate_detection_fields_to_reports_table.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/database/migrations/2026_12_10_000001_add_duplicate_detection_fields_to_reports_table.php) untuk kolom `area_group`, `gedung_id`, `lantai`, `ruangan`, dan `ruangan_norm` pada `reports` serta kolom `source` pada `report_votes`.
  - Bangun [`app/Services/DuplicateReportDetectionService.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/app/Services/DuplicateReportDetectionService.php) untuk penyaringan kandidat aktif 60 hari terakhir (`Menunggu`, `Voting`, `Perbaikan`), normalisasi ruangan (`Ruang B-203` / `R. B 203` -> `B203`), dan *Similarity Scoring* 0–100 (ambang `>= 65`, maks 3 kandidat, bebas kebocoran data pribadi pelapor).
  - Pisahkan input `Lantai` dan `Nama / Kode Ruangan` khusus kategori Indoor pada [`resources/views/lapor/pages/buatLaporan.blade.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/resources/views/lapor/pages/buatLaporan.blade.php), tambahkan modal/bottom sheet konfirmasi *Soft-Block*, endpoint `POST /lapor/check-duplicate` dan `POST /lapor/duplicate/{report}/support` (memanfaatkan foto kamera pelapor kedua sebagai bukti pendukung dengan transaksi DB & validasi `voting_radius`), penyorotan `?highlight={report_id}` di [`resources/views/lapor/pages/validasi.blade.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/resources/views/lapor/pages/validasi.blade.php), serta integrasi tampilan Pelapor Pendukung & foto bukti pendukung di [`resources/views/laporanmasuk.blade.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/resources/views/laporanmasuk.blade.php).
- [x] **6.17. Perombakan UI/UX Minimalis Halaman Laporan Masuk Admin Seragam dengan Dashboard**
  - Rombak [`resources/views/laporanmasuk.blade.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/resources/views/laporanmasuk.blade.php) dan lengkapi metadata pada [`app/Http/Controllers/ReportController.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/app/Http/Controllers/ReportController.php) agar selaras dengan desain minimalis, bersih, dan padat pada `dashboard.blade.php`.
  - Ganti header dan widget lama dengan Top Bar terpadu (judul, cakupan wilayah RBAC, chip antrian menunggu, toggle buka/tutup peta, pintasan `Rekap & SPK`, serta strip 6 metrik operasional interaktif), satukan filter pills status dengan legenda warna peta & harmonisasi warna marker, tambahkan chip pintas `Perlu Tindak` dan `Didukung Warga / Foto Tambahan` beserta pengurutan prioritas/dukungan, rapikan tabel 6 kolom + kartu mobile, serta bersihkan seluruh modal Triage, Kelola BMN/SPK, Konfirmasi Hapus, dan Lightbox Foto.
