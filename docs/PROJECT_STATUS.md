# Status Proyek & Hasil Audit Teknis (`PROJECT_STATUS.md`)

> **Tanggal Audit**: 26 Oktober 2026  
> **Branch Aktif**: `main` (Commit terakhir: `9955e66` — *"update aja lagi v1.7(halaman buatlaporan)(fix code web.php)"*)  
> **Metode Audit**: Pemeriksaan menyeluruh kode sumber (Routes, Controllers, Models, Policies, Migrations, Seeders, Views/Blade, Konfigurasi) dan inspeksi langsung skema serta isi database SQLite aktual (`database/database.sqlite`).

Dokumen ini memisahkan secara tegas antara **fakta yang telah diverifikasi dari kode & database aktual** dengan **hal yang belum dapat diverifikasi di lingkungan browser/perangkat fisik**.

---

## 1. Kondisi Git & Lingkungan Lokal (Terverifikasi)

- **Branch**: `main` (sinkron dengan `origin/main`).
- **Perubahan Lokal Belum Di-commit (*Unstaged Changes*)**:
  - [`resources/views/welcome.blade.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/resources/views/welcome.blade.php): Terdapat penambahan kelas CSS `.welcome-ambient` (animasi *radial-gradient* cahaya biru lembut di belakang kartu peta/hero) dan perubahan teks *badge* hero dari `WebGIS Kampus` menjadi `WebGIS`. Perubahan ini **dipertahankan utuh** sesuai aturan audit.
- **File Penyimpanan & Bundler**:
  - Symbolic link `public/storage` -> `storage/app/public` sudah terpasang.
  - File `public/hot` ada (menandakan sesi Vite dev server pernah/sedang dijalankan).
- **Catatan Lingkungan PHP CLI**:
  - Ekstensi `ext-intl` belum diaktifkan pada konfigurasi `php.ini` lokal, sehingga pemanggilan fungsi pemformatan angka bawaan Laravel (`Number::format()` seperti pada `php artisan db:show`) menghasilkan `RuntimeException: The "intl" PHP extension is required`.

---

## 2. Daftar Fitur yang Sudah Selesai & Berfungsi (Terverifikasi)

Fitur-fitur berikut telah memiliki alur lengkap dari tampilan UI, rute, *controller*, hingga pembacaan/penyimpanan ke database:

| No | Fitur | Bukti File Implementasi | Catatan Verifikasi |
| :-: | :--- | :--- | :--- |
| 1 | **Beranda Publik & Peta Sebaran Laporan** | [`PublicReportController.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/app/Http/Controllers/PublicReportController.php#L18-L60), [`welcome.blade.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/resources/views/welcome.blade.php) | Menampilkan statistik aktual (`total`, `diproses`, `selesai`) dan *marker* titik laporan pada peta Leaflet. |
| 2 | **Validasi Spasial *Point-in-Polygon* (Backend)** | [`PublicReportController.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/app/Http/Controllers/PublicReportController.php#L152-L202), [`Geofence.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/app/Models/Geofence.php) | Algoritma *Ray-Casting* (`isPointInPolygon`) berjalan di backend untuk memastikan titik laporan berada di dalam `batas_kampus` dan tidak berada di dalam zona `eksklusif`, serta menghitung jarak terdekat (*Haversine*) jika di luar batas. |
| 3 | **Penyimpanan Laporan & Konversi Foto Base64** | [`PublicReportController.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/app/Http/Controllers/PublicReportController.php#L120-L246) | Menerima data foto kamera (`data:image/...;base64`), mendekode dan menyimpannya ke `storage/app/public/reports/`, serta membuat baris baru di tabel `reports` dengan kode `LPR-YYYYMMDD-XXXX`. |
| 4 | **Manajemen Poligon Wilayah (*Geofencing*)** | [`GeofenceController.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/app/Http/Controllers/GeofenceController.php), [`pemetaanwilayah.blade.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/resources/views/pemetaanwilayah.blade.php) | CRUD poligon wilayah (`batas_kampus`, `fakultas`, `eksklusif`) menggunakan *Leaflet Draw*, dilengkapi pembatasan hak akses *scope* (`User::getAllowedGeofenceNames()`) dan pencatatan `ActivityLog`. |
| 5 | **Manajemen Kategori & Kelompok Kategori** | [`CategoryController.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/app/Http/Controllers/CategoryController.php), [`kelolaketegori.blade.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/resources/views/kelolaketegori.blade.php) | CRUD `CategoryGroup` dan `Category` (beserta warna, ikon, bobot nilai, dan *toggle* status aktif) serta pencatatan ke `ActivityLog`. |
| 6 | **Manajemen Akun Admin & Hierarki Peran** | [`AdminController.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/app/Http/Controllers/AdminController.php), [`UserPolicy.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/app/Policies/UserPolicy.php), [`kelolaadmin.blade.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/resources/views/kelolaadmin.blade.php) | CRUD admin (`super_admin`, `admin_fakultas`, `admin_prodi`), *toggle* aktif/nonaktif, *reset password*, deteksi sesi aktif dari tabel `sessions`, serta otorisasi berbasis `UserPolicy`. |
| 7 | **Pengaturan Profil, Password, 2FA, & Passkeys** | [`routes/settings.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/routes/settings.php), `resources/views/pages/settings/*` | Bawaan starter kit Livewire + Laravel Fortify + Spatie Passkeys yang terhubung dengan tabel `users` dan `passkeys`. |

---

## 3. Fitur Parsial (Sebagian Berjalan / Memiliki Celah Implementasi)

| No | Fitur | Lokasi File | Bagian yang Sudah Ada | Bagian yang Belum Selesai / Bermasalah |
| :-: | :--- | :--- | :--- | :--- |
| 1 | **Halaman Buat Laporan (`/lapor`)** | [`buatLaporan.blade.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/resources/views/lapor/pages/buatLaporan.blade.php), [`PublicReportController.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/app/Http/Controllers/PublicReportController.php#L65-L92) | UI kamera WebRTC, ambil foto + *watermark* waktu/GPS, peta pilih lokasi manual, *form* pengiriman laporan. | 1) Memanggil endpoint `/api/geo/resolve` yang **belum ada**, sehingga deteksi otomatis Fakultas & Gedung selalu menampilkan `"Tidak diketahui"`.<br>2) Tidak ada tampilan notifikasi *flash* (`session('success')`, `session('error')`, `$errors`) setelah *submit*.<br>3) Di database saat ini belum ada data `batas_kampus` (`geofences` = 0 baris), sehingga pengiriman laporan baru akan ditolak oleh validasi *geofence* backend sampai poligon kampus dibuat/di-*seed*. |
| 2 | **Validasi Partisipatif / Voting (`/validasi`)** | [`validasi.blade.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/resources/views/lapor/pages/validasi.blade.php), [`PublicReportController.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/app/Http/Controllers/PublicReportController.php#L251-L266) | Peta & daftar laporan berstatus `Voting`, perhitungan jarak *Haversine* <= 100m di sisi klien, modal *form* vote. | 1) Permintaan `fetch()` gagal (HTTP 419) karena `<meta name="csrf-token">` tidak ada di `lapor/partials/head.blade.php`.<br>2) Backend hanya menambah `reports.voting + 1` jika `vote === 'setuju'`. Pilihan `'tidak'`, komentar wajib, dan foto bukti di modal **tidak disimpan** ke database.<br>3) Tidak ada tabel `report_votes` untuk mencegah pengguna yang sama melakukan *vote* berulang kali. |
| 3 | **Riwayat & Lacak Laporan (`/riwayat`)** | [`riwayatStatusLaporan.blade.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/resources/views/lapor/pages/riwayatStatusLaporan.blade.php), [`PublicReportController.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/app/Http/Controllers/PublicReportController.php#L101-L118) | Daftar laporan pengguna, filter status, *timeline* progres, modal *Before/After*, peta titik laporan. | 1) Jika pelapor tidak *login*, query mencari `email_pelapor = 'anonim@mhs.untan.ac.id'`, sehingga seluruh pengunjung anonim melihat laporan anonim milik orang lain.<br>2) Tombol `"CETAK BUKTI"` tidak memiliki fungsi/aksi (`@click` belum dipasang). |
| 4 | **Moderasi Laporan Masuk (`/laporanmasuk`)** | [`ReportController.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/app/Http/Controllers/ReportController.php), [`laporanmasuk.blade.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/resources/views/laporanmasuk.blade.php) | Tabel laporan, modal *Triage* (`publish`, `bypass`, `reject`), modal *Update BMN* (`Perbaikan`, `Selesai` + unggah foto *after* & SPK), hapus laporan. | 1) Filter *scope* `admin_fakultas` dan `admin_prodi` gagal mencocokkan laporan karena laporan baru disimpan dengan `status_geofence = '📍 Dalam Zona Kampus UNTAN'`.<br>2) Fungsi `applyFilter()` dipanggil di atribut `@click`/`@change` HTML tetapi tidak didefinisikan di objek Alpine `laporanManager()`.<br>3) Label status `Ditolak` pada baris tabel jatuh ke kondisi *else* sehingga tertulis `"Selesai"`.<br>4) Tombol `"Cetak Rekap"` hanya memunculkan `alert()` simulasi. |
| 5 | **Manajemen Data Gedung (`/keloladatagedung`)** | [`GedungController.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/app/Http/Controllers/GedungController.php), [`keloladatagedung.blade.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/resources/views/keloladatagedung.blade.php) | CRUD data gedung beserta gambar poligon di peta Leaflet dan relasi ke `Geofence`. | Kolom tabel HTML membaca properti `item.polygon` (`item.polygon.length` dan `getCentroid(item.polygon)`), padahal model & controller mengirimkan properti `item.coordinates`. Akibatnya tabel selalu menampilkan `0 Titik` dan `Pusat: Belum ada poligon`. |
| 6 | **Rekapitulasi & SPK (`/rekapitulasi`)** | [`ReportController.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/app/Http/Controllers/ReportController.php#L172-L202), [`rekapitulasi.blade.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/resources/views/rekapitulasi.blade.php) | Tabel rekap laporan berstatus `Perbaikan`/`Selesai`, kalkulasi durasi hari, pratinjau cetak SPK tunggal (`window.print()`). | 1) Tombol `Export PDF`, `Export Excel`, dan `Cetak Semua SPK` masih berupa simulasi (`alert()`).<br>2) Dropdown filter kategori menggunakan teks statis (`Fasilitas Kelas`, dll.) yang tidak sinkron dengan nama kategori di database. |

---

## 4. Fitur yang Belum Tersedia (Terverifikasi)

1. **Endpoint API Resolusi Spasial (`/api/geo/resolve`)**: Dipanggil oleh `buatLaporan.blade.php` untuk mendeteksi nama Fakultas dan Gedung berdasarkan titik koordinat `(lat, lng)`, namun rute dan metode *controller*-nya belum dibuat.
2. **Tabel Riwayat Dukungan/Vote (`report_votes`)**: Belum ada tabel khusus untuk menyimpan siapa yang melakukan *vote*, pilihan setuju/tidak, komentar validasi, foto bukti validasi, serta pembatasan 1 pengguna = 1 *vote* per laporan.
3. **Peran Khusus Pelapor (`mahasiswa` / `pelapor`)**: Konstanta `User::ROLES` hanya mengenal `super_admin`, `admin_fakultas`, dan `admin_prodi`. Belum ada pemisahan peran akun untuk civitas akademika pelapor yang melakukan registrasi mandiri.
4. **Ekspor Dokumen Nyata (PDF / Excel)**: Belum ada integrasi pustaka ekspor (seperti DomPDF / Laravel Excel) untuk rekapitulasi laporan dan bukti pelaporan.

---

## 5. Daftar Masalah & Bug Teknis yang Ditemukan (Terverifikasi)

Berikut adalah rincian *bug* dan celah teknis berdasarkan urutan tingkat keparahan (*severity*):

### A. Kritis (Menghambat Alur Utama / Keamanan)

1. **Kegagalan CSRF (HTTP 419) pada Fitur Voting (`/validasi/{report}/vote`)**
   - **Lokasi**: [`resources/views/lapor/partials/head.blade.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/resources/views/lapor/partials/head.blade.php) & [`resources/views/lapor/pages/validasi.blade.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/resources/views/lapor/pages/validasi.blade.php#L133).
   - **Penyebab**: `validasi.blade.php` membaca `document.querySelector('meta[name="csrf-token"]')`, namun tag `<meta name="csrf-token" content="{{ csrf_token() }}">` tidak disertakan di `lapor/partials/head.blade.php`.
2. **Ketidaksesuaian `status_geofence` yang Memutus Hak Akses Admin Fakultas & Prodi**
   - **Lokasi**: [`PublicReportController.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/app/Http/Controllers/PublicReportController.php#L215) vs [`ReportController.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/app/Http/Controllers/ReportController.php#L24-L28) & [`DashboardController.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/app/Http/Controllers/DashboardController.php#L24-L28).
   - **Penyebab**: Saat laporan dibuat, `status_geofence` diisi string statis `'📍 Dalam Zona Kampus UNTAN'`. Sementara itu, `ReportController` dan `DashboardController` memfilter laporan untuk `admin_fakultas` dan `admin_prodi` menggunakan `whereIn('status_geofence', $user->getAllowedGeofenceNames())` yang berisi nama Fakultas/Prodi (mis. `'Fakultas Teknik'`, `'Informatika'`). Akibatnya, Admin Fakultas dan Admin Prodi tidak dapat melihat laporan apa pun.
3. **Celah Eskalasi Hak Akses pada Registrasi Publik (`/register`)**
   - **Lokasi**: [`CreateNewUser.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/app/Actions/Fortify/CreateNewUser.php#L30-L35) & migrasi [`add_admin_fields_to_users_table.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/database/migrations/2026_03_29_234157_add_admin_fields_to_users_table.php#L16).
   - **Penyebab**: Kolom `users.role` memiliki nilai *default* `'admin_prodi'`. Saat pengguna publik mendaftar melalui `/register`, `CreateNewUser` tidak mengatur kolom `role`, sehingga pengguna baru otomatis menjadi `admin_prodi` dan langsung diarahkan ke `/dashboard` (`config/fortify.php` `'home' => '/dashboard'`).
4. **Status `is_active` Admin Tidak Diperiksa Saat Login / Akses Rute**
   - **Lokasi**: [`FortifyServiceProvider.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/app/Providers/FortifyServiceProvider.php) & [`routes/web.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/routes/web.php#L36-L81).
   - **Penyebab**: Tidak ada *middleware* atau *custom authentication callback* yang menolak pengguna dengan `is_active == false`. Admin yang telah dinonaktifkan (contoh di DB: akun `Siska Amelia, A.Md`) tetap dapat masuk dan mengakses halaman admin.
5. **Tidak Ada Pembatasan Peran pada Rute Manajemen Kategori**
   - **Lokasi**: [`CategoryController.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/app/Http/Controllers/CategoryController.php) & [`routes/web.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/routes/web.php#L66-L73).
   - **Penyebab**: Seluruh metode pada `CategoryController` tidak memeriksa apakah pengguna adalah `super_admin`, sehingga `admin_prodi` atau `admin_fakultas` dapat menambah, mengubah, atau menghapus kategori global.

### B. Menengah (Mengganggu Fungsionalitas & Navigasi)

6. **Rute `/dashboard` Menampilkan View Placeholder Kosong (`dashboard2`)**
   - **Lokasi**: [`DashboardController.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/app/Http/Controllers/DashboardController.php#L93).
   - **Penyebab**: `DashboardController@index` mengembalikan `view('dashboard2', ...)` yang hanya berisi kotak kosong bertuliskan `"Dashboard Area"`, padahal implementasi dashboard lengkap (statistik, peta Leaflet, dan *audit log*) berada di [`resources/views/dashboard.blade.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/resources/views/dashboard.blade.php).
7. **Menu Utama Admin Dikomentari pada Sidebar**
   - **Lokasi**: [`resources/views/layouts/app/sidebar.blade.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/resources/views/layouts/app/sidebar.blade.php#L25-L60).
   - **Penyebab**: Tautan navigasi menuju **Laporan Masuk** (`laporanmasuk`), **Kategori & Subkategori** (`kelolaketegori`), **Data Gedung & Scope** (`keloladatagedung`), dan **Rekap** (`rekapitulasi`) dibungkus komentar Blade `{{-- ... --}}`, sehingga admin harus mengetik URL secara manual untuk mengakses halaman-halaman tersebut.
8. **Tidak Ada Umpan Balik (*Flash Message*) pada Halaman Buat Laporan**
   - **Lokasi**: [`buatLaporan.blade.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/resources/views/lapor/pages/buatLaporan.blade.php) & [`lapor/layouts/app.blade.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/resources/views/lapor/layouts/app.blade.php).
   - **Penyebab**: `PublicReportController@store` mengirim `back()->with('error', ...)` atau `back()->with('success', ...)`, tetapi *layout* maupun *view* tidak menampilkan pesan sesi tersebut maupun daftar `$errors` validasi.
9. **Ketidaksesuaian Nama Wilayah antara `GeofenceSeeder` dan `FacultyStudyProgramSeeder`**
   - **Lokasi**: [`GeofenceSeeder.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/database/seeders/GeofenceSeeder.php) & [`DatabaseSeeder.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/database/seeders/DatabaseSeeder.php).
   - **Penyebab**: `GeofenceSeeder` tidak dipanggil di `DatabaseSeeder` (sehingga tabel `geofences` kosong). Selain itu, nama poligon di `GeofenceSeeder` (`'Zona Utama Fakultas Teknik'`, `'Gedung & Halaman FMIPA'`) berbeda dengan nama di tabel `faculties` (`'Fakultas Teknik'`, `'Fakultas MIPA'`), padahal `User::getAllowedGeofenceNames()` mencocokkan kolom `geofences.nama` secara persis (`whereIn('nama', $allowedNames)`).

### C. Rendah (Kualitas Kode, Inkonsistensi Data Tampilan, & Duplikasi)

10. **Ketidaksesuaian Kategori Log Aktivitas pada `DashboardController`**
    - [`DashboardController.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/app/Http/Controllers/DashboardController.php#L70-L75) memetakan warna log berdasarkan nilai `'MODERASI'`, `'GEOFENCE'`, `'LOGIN'`, `'SPK BMN'`, sedangkan controller (`AdminController`, `CategoryController`, `GeofenceController`) menyimpan nilai `'akses'`, `'aset'`, dan `'spasial'` (dan `ReportController` serta `GedungController` belum mencatat `ActivityLog`).
11. **Angka Statistik *Hardcoded* di Beberapa Controller/View**
    - `DashboardController@index` (baris 57): `'onlineCount' => 1` ditulis statis, berbeda dengan `AdminController@index` yang menghitung dari tabel `sessions`.
    - `kelolaadmin.blade.php` (baris 55): Kartu metrik `"Poligon Geofence Aktif"` ditulis statis `9`.
12. **Duplikasi Pemuatan Pustaka CDN & File Partial Tidak Terpakai**
    - `lapor/partials/head.blade.php` sudah memuat Leaflet `1.9.4` (CSS & JS) serta Alpine.js `v3`, namun `welcome.blade.php`, `buatLaporan.blade.php`, dan `riwayatStatusLaporan.blade.php` kembali menyertakan tag `<link>` dan `<script>` Leaflet untuk kedua kalinya.
    - [`resources/views/lapor/partials/buatLaporan/mapModal.blade.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/resources/views/lapor/partials/buatLaporan/mapModal.blade.php) berisi kode duplikat dari `buatLaporan.blade.php` dan tidak dipanggil di mana pun.
    - Tautan kosong pada [`lapor/partials/navbar.blade.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/resources/views/lapor/partials/navbar.blade.php) (`<a href="">Settings</a>`) dan footer `welcome.blade.php` (`href="#"`).

---

## 6. Hal yang Belum Dapat Diverifikasi (Membutuhkan Pengujian Perangkat/Browser)

1. **Perilaku Kamera WebRTC & Sensor GPS pada Perangkat Seluler Nyata**: Penggunaan `navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' } })` dan akurasi `navigator.geolocation.getCurrentPosition` pada berbagai peramban ponsel (Android Chrome / iOS Safari) memerlukan konteks HTTPS di luar `localhost`.
2. **Alur Pendaftaran & Otentikasi WebAuthn / Passkeys**: Komponen `<x-passkey>` dari `spatie/laravel-passkeys` sudah terpasang di halaman login dan pengaturan, namun pengujian pembuatan kredensial biometrik perangkat belum diuji secara langsung pada perangkat keras pengguna.
