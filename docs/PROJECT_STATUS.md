# Status Proyek & Hasil Audit Teknis (`PROJECT_STATUS.md`)

> **Tanggal Audit**: 26 Oktober 2026 (Diperbarui: 29 Oktober 2026 — Penyelesaian Fase 1 s/d Fase 5)  
> **Branch Aktif**: `main` (Commit terakhir: `9955e66` — *"update aja lagi v1.7(halaman buatlaporan)(fix code web.php)"*)  
> **Metode Audit**: Pemeriksaan menyeluruh kode sumber (Routes, Controllers, Models, Policies, Migrations, Seeders, Views/Blade, Konfigurasi), inspeksi langsung skema serta isi database SQLite aktual (`database/database.sqlite`), dan verifikasi otomatis melalui Pest/PHPUnit (`ReportWorkflowTest`).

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
| 8 | **Endpoint Resolusi Spasial (`/api/geo/resolve`) & Deteksi `status_geofence`** | [`PublicReportController.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/app/Http/Controllers/PublicReportController.php), [`routes/web.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/routes/web.php) | *(Selesai — Fase 1)* Mendeteksi `faculty`, `building`, `in_campus`, dan `geofence_name` via *Point-in-Polygon* serta menyimpan nama Fakultas/Prodi aktual ke `reports.status_geofence`. |
| 9 | **Proteksi RBAC Pelapor, `is_active`, & Otorisasi Kategori `super_admin`** | [`EnsureUserIsAdmin.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/app/Http/Middleware/EnsureUserIsAdmin.php), [`CreateNewUser.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/app/Actions/Fortify/CreateNewUser.php), [`FortifyServiceProvider.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/app/Providers/FortifyServiceProvider.php), [`CategoryController.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/app/Http/Controllers/CategoryController.php) | *(Selesai — Fase 2)* Pendaftaran publik menggunakan peran `pelapor` dan diarahkan ke `/lapor`, akun nonaktif ditolak saat login/sesi berjalan, dan manajemen kategori dikunci khusus `super_admin`. |
| 10 | **Validasi Partisipatif Utuh (`report_votes`) & Validasi Jarak Haversine Backend** | [`ReportVote.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/app/Models/ReportVote.php), [`PublicReportController.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/app/Http/Controllers/PublicReportController.php), [`validasi.blade.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/resources/views/lapor/pages/validasi.blade.php) | *(Selesai — Fase 3)* Menyimpan detail vote (`setuju`/`tidak`), komentar, foto opsional, dan koordinat ke tabel `report_votes`, menolak *duplicate vote*, serta memvalidasi jarak Haversine <= 100m di backend. |
| 11 | **Sinkronisasi Geofence, Privasi Riwayat, Audit `ActivityLog`, & Cetak/Ekspor** | [`GeofenceSeeder.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/database/seeders/GeofenceSeeder.php), [`ReportController.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/app/Http/Controllers/ReportController.php), [`GedungController.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/app/Http/Controllers/GedungController.php), [`DashboardController.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/app/Http/Controllers/DashboardController.php), [`rekapitulasi.blade.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/resources/views/rekapitulasi.blade.php) | *(Selesai — Fase 3)* Poligon Fakultas/Prodi tersinkronisasi dan ter-*seed*, riwayat anonim terisolasi per sesi/cookie, `ActivityLog` tercatat penuh, statistik sesi online dinamis, filter kategori rekap terhubung ke DB, serta cetak bukti & unduh CSV aktif. |
| 12 | **Harmonisasi UI/UX Status Badge, Pembersihan CDN Leaflet, & Navigasi Seluler** | [`welcome.blade.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/resources/views/welcome.blade.php), [`laporanmasuk.blade.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/resources/views/laporanmasuk.blade.php), [`riwayatStatusLaporan.blade.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/resources/views/lapor/pages/riwayatStatusLaporan.blade.php), [`navbar.blade.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/resources/views/lapor/partials/navbar.blade.php) | *(Selesai — Fase 4)* Warna badge 5 status laporan seragam di seluruh halaman, duplikasi Leaflet dihapus, dan menu drawer seluler dilengkapi penuh. |
| 13 | **Automated Feature Testing (`ReportWorkflowTest`)** | [`ReportWorkflowTest.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/tests/Feature/ReportWorkflowTest.php) | *(Selesai — Fase 5)* Menguji pengiriman laporan & Point-in-Polygon geofence, voting Haversine & anti-duplikasi, RBAC scope admin, siklus status laporan, dan isolasi riwayat anonim. |
| 14 | **Riwayat Laporan Berbasis `user_id` & Pengaturan Akun Khusus User (`pelapor`)** | [`PublicReportController.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/app/Http/Controllers/PublicReportController.php), [`EnsureUserIsPelapor.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/app/Http/Middleware/EnsureUserIsPelapor.php), [`ProfileValidationRules.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/app/Concerns/ProfileValidationRules.php), [`PasswordValidationRules.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/app/Concerns/PasswordValidationRules.php), [`riwayatStatusLaporan.blade.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/resources/views/lapor/pages/riwayatStatusLaporan.blade.php), [`settings.blade.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/resources/views/lapor/pages/settings.blade.php), [`UserHistoryAndSettingsTest.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/tests/Feature/UserHistoryAndSettingsTest.php) | *(Selesai — Fase 6)* Relasi FK `reports.user_id`, proteksi manipulasi URL/ID riwayat (`403`), middleware `user`, halaman pengaturan akun pelapor bergaya *Controlled Comic* yang berbagi fungsi backend dengan Settings Admin, serta pemisahan akses `/settings/*` khusus Admin. |
| 15 | **Restrukturisasi 5 Kelompok Area Fasilitas, Kategori, & Subkategori Kerusakan (`buatLaporan`)** | [`kategori.blade.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/resources/views/lapor/partials/buatLaporan/kategori.blade.php), [`buatLaporan.blade.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/resources/views/lapor/pages/buatLaporan.blade.php), [`CategorySeeder.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/database/seeders/CategorySeeder.php), [`PublicReportController.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/app/Http/Controllers/PublicReportController.php) | *(Selesai)* Memperbarui pemilihan kelompok fasilitas menjadi 5 Tab Group (*Ruang Kuliah / Kelas*, *Laboratorium / Studio*, *Fasilitas Umum / Servis*, *Ruang Kantor / Administrasi*, *Area Luar / Outdoor Gedung*) beserta kategori, subkategori, petunjuk kerusakan, dan opsi input manual. |

---

## 3. Catatan Fitur Parsial yang Telah Diselesaikan pada Fase 3 & Fase 4

Seluruh celah fitur parsial yang teridentifikasi pada audit awal telah diselesaikan:
- [x] **Data Geofence Awal (`geofences`)**: Telah disinkronkan namanya dengan `faculties` & `study_programs` dan di-*seed* melalui `GeofenceSeeder` (`5` zona aktif).
- [x] **Validasi Partisipatif (`report_votes`)**: Tabel `report_votes` dan model `ReportVote` telah aktif beserta kunci unik `(report_id, voter_identifier)` dan validasi jarak Haversine `<= 100m` di backend.
- [x] **Privasi Riwayat Laporan (`/riwayat` & `/riwayat-laporan`)**: Pelapor anonim kini memiliki token sesi/cookie unik (`lapor_reporter_id`) sehingga tidak melihat laporan anonim milik pengguna lain, dan tombol `"CETAK BUKTI"` telah dihubungkan ke `window.print()`.
- [x] **Audit Trail & Statistik Dinamis**: `ReportController` (`moderate`, `updateBmn`, `destroy`) dan `GedungController` (`store`, `update`, `destroy`) kini mencatat `ActivityLog`; `onlineCount` di `DashboardController` dan `geofenceCount` di `kelolaadmin.blade.php` dihitung langsung dari database.
- [x] **Filter Kategori & Ekspor Rekapitulasi**: Dropdown filter kategori di `rekapitulasi.blade.php` terhubung ke tabel `categories`, ekspor CSV menghasilkan unduhan file CSV UTF-8 nyata, dan cetak PDF/SPK menjalankan `window.print()`.

---

## 4. Fitur yang Telah Dilengkapi vs Pengembangan Lanjutan Opsional

1. [x] ~~**Endpoint API Resolusi Spasial (`/api/geo/resolve`)**~~ *(Selesai — Fase 1)*.
2. [x] ~~**Tabel Riwayat Dukungan/Vote (`report_votes`)**~~ *(Selesai — Fase 3)*.
3. [x] ~~**Peran Khusus Pelapor (`pelapor`)**~~ *(Selesai — Fase 2)*.
4. **Generator PDF Server-Side Khusus (Opsional Lanjutan)**: Saat ini cetak bukti laporan, SPK, dan laporan resmi menggunakan `window.print()` browser dan unduhan CSV klien; integrasi pustaka seperti DomPDF dapat ditambahkan di masa mendatang bila diperlukan tanda tangan digital server-side.

---

## 5. Status Penyelesaian Daftar Masalah & Bug Teknis (Terverifikasi)

Berikut adalah status akhir seluruh *bug* dan celah teknis dari audit awal:

### A. Kritis (Selesai 100% ✅)

1. [x] ~~**Kegagalan CSRF (HTTP 419) pada Fitur Voting (`/validasi/{report}/vote`)**~~ — **SELESAI (Fase 1)**.
2. [x] ~~**Ketidaksesuaian `status_geofence` yang Memutus Hak Akses Admin Fakultas & Prodi**~~ — **SELESAI (Fase 1)**.
3. [x] ~~**Celah Eskalasi Hak Akses pada Registrasi Publik (`/register`)**~~ — **SELESAI (Fase 2)**.
4. [x] ~~**Status `is_active` Admin Tidak Diperiksa Saat Login / Akses Rute**~~ — **SELESAI (Fase 2)**.
5. [x] ~~**Tidak Ada Pembatasan Peran pada Rute Manajemen Kategori**~~ — **SELESAI (Fase 2)**.

### B. Menengah (Selesai 100% ✅)

6. [x] ~~**Rute `/dashboard` Menampilkan View Placeholder Kosong (`dashboard2`)**~~ — **SELESAI (Fase 1)**.
7. [x] ~~**Menu Utama Admin Dikomentari pada Sidebar**~~ — **SELESAI (Fase 1)**.
8. [x] ~~**Tidak Ada Umpan Balik (*Flash Message*) pada Halaman Buat Laporan**~~ — **SELESAI (Fase 1)**.
9. [x] ~~**Ketidaksesuaian Nama Wilayah antara `GeofenceSeeder` dan `FacultyStudyProgramSeeder`**~~ — **SELESAI (Fase 3)**: Nama wilayah pada `GeofenceSeeder` telah diselaraskan, didaftarkan ke `DatabaseSeeder`, dan dijalankan ke database SQLite.

### C. Rendah (Selesai 100% ✅)

10. [x] ~~**Ketidaksesuaian Kategori Log Aktivitas pada `DashboardController`**~~ — **SELESAI (Fase 3)**: Pemetaan kategori log (`MODERASI`, `SPASIAL`/`GEOFENCE`, `AKSES`/`LOGIN`, `ASET`/`SPK BMN`) telah diseragamkan dan pencatatan `ActivityLog` ditambahkan pada `ReportController` serta `GedungController`.
11. [x] ~~**Angka Statistik *Hardcoded* di Beberapa Controller/View**~~ — **SELESAI (Fase 3)**: `onlineCount` di `DashboardController` dan `geofenceCount` di `kelolaadmin.blade.php` kini dihitung secara dinamis dari tabel `sessions` dan `geofences`.
12. [x] ~~**Duplikasi Pemuatan Pustaka CDN & Tautan Navigasi Kosong**~~ — **SELESAI (Fase 4)**: Pemuatan ganda Leaflet di `welcome.blade.php`, `buatLaporan.blade.php`, dan `riwayatStatusLaporan.blade.php` telah dibersihkan, serta menu drawer seluler dan tautan kosong pada `lapor/partials/navbar.blade.php` & footer `welcome.blade.php` telah diperbaiki. *(File lama `dashboard2.blade.php` dan `mapModal.blade.php` dibiarkan tidak dihapus sesuai aturan keamanan non-destruktif `GEMINI.md`)*.

---

## 6. Hal yang Belum Dapat Diverifikasi (Membutuhkan Pengujian Perangkat/Browser)

1. **Perilaku Kamera WebRTC & Sensor GPS pada Perangkat Seluler Nyata**: Penggunaan `navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' } })` dan akurasi `navigator.geolocation.getCurrentPosition` pada berbagai peramban ponsel (Android Chrome / iOS Safari) memerlukan konteks HTTPS di luar `localhost`.
2. **Alur Pendaftaran & Otentikasi WebAuthn / Passkeys**: Komponen `<x-passkey>` dari `spatie/laravel-passkeys` sudah terpasang di halaman login dan pengaturan, namun pengujian pembuatan kredensial biometrik perangkat belum diuji secara langsung pada perangkat keras pengguna.
