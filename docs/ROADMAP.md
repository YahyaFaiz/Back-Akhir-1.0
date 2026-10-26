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

## Fase 1 — Perbaikan Bug Kritis & Penyambungan Alur Utama (Prioritas Tertinggi)

Fokus pada perbaikan *bug* yang menghambat jalannya fungsi inti pelaporan, validasi partisipatif, dan tampilan dasbor admin:

- [ ] **1.1. Perbaiki Kegagalan CSRF (HTTP 419) pada Halaman Validasi**
  - Tambahkan `<meta name="csrf-token" content="{{ csrf_token() }}">` pada [`resources/views/lapor/partials/head.blade.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/resources/views/lapor/partials/head.blade.php) agar pengiriman *vote* melalui `fetch()` di `validasi.blade.php` berhasil.
- [ ] **1.2. Buat Endpoint `/api/geo/resolve` & Integrasi Deteksi Fakultas/Gedung**
  - Tambahkan rute `GET /api/geo/resolve` pada `routes/web.php` yang mengarah ke `PublicReportController@resolveLocation`.
  - Lakukan pemeriksaan *Point-in-Polygon* terhadap tabel `geofences` (tipe `fakultas`) dan `gedungs` untuk mengembalikan JSON `{ faculty, building, in_campus, geofence_name }`.
- [ ] **1.3. Perbaiki Penyimpanan `status_geofence` Saat Membuat Laporan (`POST /lapor`)**
  - Pada `PublicReportController@store`, tentukan nama wilayah *geofence* Fakultas/Prodi aktual tempat titik `(lat, lng)` berada dan simpan ke kolom `reports.status_geofence` agar laporan dapat dilihat dan dimoderasi oleh `admin_fakultas` dan `admin_prodi` sesuai *scope*-nya.
- [ ] **1.4. Tampilkan Komponen *Flash Message* & Validasi Error di Halaman Buat Laporan**
  - Tambahkan komponen peringatan `session('success')`, `session('error')`, dan `$errors->any()` bergaya *Controlled Comic* pada `buatLaporan.blade.php` (atau `lapor/layouts/app.blade.php`) agar pelapor mendapat kepastian apakah laporannya berhasil dikirim atau ditolak oleh *geofence*.
- [ ] **1.5. Aktifkan Kembali View Dashboard Utama & Menu Sidebar Admin**
  - Ubah `DashboardController@index` agar merender `view('dashboard', ...)` (bukan placeholder `dashboard2`).
  - Buka komentar (`{{-- ... --}}`) pada [`resources/views/layouts/app/sidebar.blade.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/resources/views/layouts/app/sidebar.blade.php) untuk menu **Laporan Masuk**, **Kategori & Subkategori**, **Data Gedung & Scope**, dan **Rekap**, serta sesuaikan visibilitas menu berdasarkan peran (`UserPolicy`).
- [ ] **1.6. Perbaiki Bug Tampilan Tabel Gedung & Tabel Laporan Masuk**
  - Pada `keloladatagedung.blade.php`, ganti pembacaan `item.polygon` menjadi `item.coordinates` agar jumlah titik poligon dan koordinat pusat (*centroid*) tampil dengan benar.
  - Pada `laporanmasuk.blade.php`, definisikan metode `applyFilter()` di dalam `laporanManager()` dan tambahkan kondisi tampilan label untuk status `'Ditolak'` agar tidak tertulis `"Selesai"`.

---

## Fase 2 — Pengamanan Autentikasi, Peran Pengguna, & Hak Akses (RBAC)

Fokus pada penutupan celah keamanan login, registrasi mandiri, dan pembatasan kewenangan antarperan:

- [ ] **2.1. Pisahkan Peran Registrasi Publik dari Peran Admin**
  - Tambahkan peran `'pelapor'` (atau `'mahasiswa'`) ke dalam konstanta `User::ROLES`.
  - Ubah `CreateNewUser.php` agar setiap pendaftaran mandiri melalui `/register` mendapatkan `role => 'pelapor'` (bukan default `'admin_prodi'`).
  - Buat *middleware* khusus rute admin (mis. `EnsureUserIsAdmin`) yang menolak pengguna berperannya `'pelapor'` dari mengakses `/dashboard`, `/laporanmasuk`, dan rute admin lainnya, serta mengarahkan mereka ke `/lapor` atau `/riwayat`.
- [ ] **2.2. Terapkan Pemeriksaan Status `is_active` Saat Login & Sesi Berjalan**
  - Tambahkan pengecekan `is_active == true` pada proses autentikasi Fortify (`Fortify::authenticateUsing`) dan di *middleware* admin agar akun admin yang dinonaktifkan segera dikeluarkan (*logout*) dan tidak dapat masuk.
- [ ] **2.3. Batasi Hak Akses Manajemen Kategori Hanya untuk `super_admin`**
  - Tambahkan otorisasi peran `isSuperAdmin()` pada seluruh metode mutasi di `CategoryController` dan sembunyikan menu **Kategori & Subkategori** bagi `admin_fakultas` serta `admin_prodi`.

---

## Fase 3 — Penyelesaian Fitur Parsial & Penyempurnaan Struktur Database

Fokus pada kelengkapan data spasial, validasi partisipatif yang utuh, dan konsistensi database:

- [ ] **3.1. Sinkronisasi Data `GeofenceSeeder` dengan Struktur Fakultas & Prodi**
  - Sesuaikan nama wilayah pada `GeofenceSeeder.php` agar selaras dengan `FacultyStudyProgramSeeder.php` (atau tambahkan kolom `faculty_id` & `study_program_id` pada tabel `geofences`) dan daftarkan `GeofenceSeeder` ke dalam `DatabaseSeeder.php`.
- [ ] **3.2. Penyempurnaan Fitur Validasi Partisipatif (`report_votes`)**
  - Buat migrasi dan model `ReportVote` (`report_votes`) untuk menyimpan `report_id`, `user_id` / `voter_identifier`, `vote` (`setuju` / `tidak`), `comment`, `photo_path`, serta koordinat validator.
  - Terapkan validasi jarak <= 100 meter di sisi backend (`PublicReportController@vote`) dan cegah duplikasi *vote* oleh pengguna yang sama pada laporan yang sama.
- [ ] **3.3. Perbaikan Privasi Riwayat Laporan (`/riwayat`)**
  - Pastikan laporan anonim hanya ditautkan ke sesi pelapor atau wajibkan autentikasi untuk melihat riwayat pribadi agar pengunjung tidak melihat seluruh laporan anonim pengguna lain.
- [ ] **3.4. Penyempurnaan Pencatatan `ActivityLog` & Statistik Dinamis**
  - Tambahkan pencatatan `ActivityLog` pada `ReportController` (saat *triage*, *update BMN*, hapus laporan) dan `GedungController`.
  - Seragamkan nama kategori log antara *controller* (`akses`, `aset`, `spasial`, `moderasi`) dengan pemetaan warna di `DashboardController`.
  - Ganti nilai statis `'onlineCount' => 1` di `DashboardController` dan angka `9` di `kelolaadmin.blade.php` dengan perhitungan query database aktual.
- [ ] **3.5. Implementasi Fungsi Cetak & Ekspor Rekapitulasi**
  - Hubungkan filter kategori di `rekapitulasi.blade.php` dengan daftar kategori aktual dari database.
  - Implementasikan fungsi cetak bukti laporan di `riwayatStatusLaporan.blade.php` dan cetak/ekspor tabel rekapitulasi di `rekapitulasi.blade.php` & `laporanmasuk.blade.php`.

---

## Fase 4 — Harmonisasi UI/UX & Pembersihan Kode Tampilan

Fokus pada penerapan pedoman [`docs/UI_UX_GUIDELINE.md`](./UI_UX_GUIDELINE.md) secara menyeluruh:

- [ ] **4.1. Standarisasi Warna Badge Status Laporan di Seluruh Halaman**
  - Seragamkan kode warna untuk `Menunggu` (Amber), `Voting` (Biru), `Perbaikan` (Indigo), `Selesai` (Hijau), dan `Ditolak` (Merah) baik di peta/tabel publik maupun dasbor admin.
- [ ] **4.2. Pembersihan Duplikasi Pustaka CDN & File Tidak Terpakai**
  - Hapus tag `<link>` dan `<script>` Leaflet ganda pada `welcome.blade.php`, `buatLaporan.blade.php`, dan `riwayatStatusLaporan.blade.php`.
  - Evaluasi dan bersihkan file sementara/duplikat (`dashboard2.blade.php` dan `lapor/partials/buatLaporan/mapModal.blade.php`) setelah mendapat persetujuan pengguna.
- [ ] **4.3. Perbaikan Navigasi Publik & Responsivitas Seluler**
  - Lengkapi menu *drawer* seluler di `lapor/partials/navbar.blade.php` (tambahkan tautan *Riwayat Laporan* dan *Login/Logout*) serta perbaiki tautan kosong di navbar dan footer.

---

## Fase 5 — Pengujian Otomatis (*Automated Testing*) & Pemeliharaan Dokumentasi

- [ ] **5.1. Pengujian Fitur Inti dengan Pest / PHPUnit**
  - Buat pengujian fitur (*Feature Tests*) untuk:
    1. Validasi spasial *Point-in-Polygon* (`batas_kampus` dan `eksklusif`) saat mengirim laporan (`POST /lapor`).
    2. Alur *voting* laporan (`POST /validasi/{report}/vote`).
    3. Pembatasan *scope* laporan dan *geofence* antara `super_admin`, `admin_fakultas`, dan `admin_prodi`.
    4. Siklus perubahan status laporan (`Menunggu` -> `Voting` -> `Perbaikan` -> `Selesai` / `Ditolak`).
- [ ] **5.2. Pembaruan Dokumentasi Berkala**
  - Perbarui [`docs/PROJECT_STATUS.md`](./PROJECT_STATUS.md) setiap kali satu fase pada *roadmap* ini diselesaikan.
