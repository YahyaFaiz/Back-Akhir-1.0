# Spesifikasi Kebutuhan Perangkat Lunak (`SKPL.md`)

**Sistem Informasi Geografis Pelaporan Kerusakan Fasilitas Kampus Berbasis Partisipasi Publik (LaporUNTAN)**

> **Versi Dokumen**: 1.7 (Sesuai Implementasi Aktual Web Berjalan)  
> **Tanggal Pembaruan**: 1 Desember 2026  
> **Status**: ✅ Terverifikasi Terhadap Kode Sumber, Rute, & Skema Database Aktual (`database/database.sqlite`)

---

## 1. Pendahuluan

### 1.1. Tujuan Dokumen

Dokumen **Spesifikasi Kebutuhan Perangkat Lunak (SKPL)** ini disusun untuk mendokumentasikan secara lengkap, akurat, dan terstruktur seluruh kebutuhan fungsional, non-fungsional, aturan bisnis, antarmuka, serta struktur data yang **sedang berjalan secara aktual** pada aplikasi web **LaporUNTAN**. Dokumen ini menjadi acuan teknis bagi pengembang, penguji, administrator sistem, dan pemangku kepentingan di lingkungan Universitas Tanjungpura (UNTAN).

### 1.2. Ruang Lingkup Sistem

**LaporUNTAN** adalah aplikasi _Web-based Geographic Information System_ (WebGIS) dengan dukungan _Native Progressive Web App_ (PWA) yang memfasilitasi:

- [x] **1. Pelaporan Kerusakan Fasilitas Berbasis Lokasi (_Geotagging_ & _Geofencing_)** ✅: Memungkinkan civitas akademika melaporkan kerusakan fasilitas di dalam area kampus UNTAN dengan verifikasi posisi GPS dua tahap (_Dual-Stage Point-in-Polygon_), bukti foto kamera langsung yang dikompresi secara otomatis di sisi klien, pemilihan 5 kelompok area fasilitas beserta kategori/subkategori, dan penilaian awal tingkat dampak kerusakan (`Ringan`, `Sedang`, `Darurat`).
- [x] **2. Validasi Partisipatif (_Crowdsourced Validation_)** ✅: Memungkinkan warga kampus yang berada di sekitar titik kerusakan (dalam radius validasi yang ditetapkan admin) untuk memvalidasi kebenaran laporan melalui pemungutan suara (_Setuju_ / _Tidak Setuju_), komentar, dan foto pendukung yang diverifikasi menggunakan rumus jarak _Haversine_.
- [x] **3. Moderasi Berjenjang & Tindak Lanjut BMN (_Role-Based Spatial Scope_)** ✅: Memungkinkan administrator di tingkat Universitas (`super_admin` / BMN Pusat), Fakultas (`admin_fakultas`), dan Program Studi (`admin_prodi`) melakukan _triage_ laporan, memverifikasi tingkat dampak kerusakan, menerbitkan nomor Surat Perintah Kerja (SPK), memperbarui status perbaikan, mengelola poligon batas wilayah 4 layer (`UNTAN`, `Fakultas`, `Prodi`, `Gedung`), serta mengekspor rekapitulasi laporan.

### 1.3. Definisi, Akronim, dan Singkatan

| Istilah / Singkatan        | Penjelasan                                                                                                                                                                                   |
| :------------------------- | :------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| **SKPL**                   | Spesifikasi Kebutuhan Perangkat Lunak (_Software Requirements Specification_).                                                                                                               |
| **WebGIS**                 | Sistem Informasi Geografis berbasis web yang menampilkan dan memproses data spasial melalui peramban.                                                                                        |
| **BMN**                    | Barang Milik Negara (unit pengelola aset dan sarana prasarana tingkat universitas).                                                                                                          |
| **SPK**                    | Surat Perintah Kerja yang diterbitkan untuk penanganan teknis perbaikan fasilitas.                                                                                                           |
| **Geofencing**             | Pembatasan zona geografis virtual menggunakan poligon koordinat (`latitude`, `longitude`).                                                                                                   |
| **Point-in-Polygon (PIP)** | Algoritma geometri komputasional (_Ray-Casting_ + pemeriksaan titik sudut/segmen garis) untuk menentukan apakah suatu titik koordinat berada di dalam atau tepat pada batas poligon wilayah. |
| **Haversine**              | Rumus perhitungan jarak permukaan bola bumi antara dua titik koordinat GPS (dalam satuan meter).                                                                                             |
| **Triage**                 | Proses penyaringan dan keputusan moderasi awal oleh Admin terhadap laporan baru (`Publish` ke Voting, `Bypass` ke Perbaikan, atau `Reject` / Ditolak).                                       |
| **RBAC**                   | _Role-Based Access Control_ (pengendalian hak akses pengguna berdasarkan peran dan cakupan wilayah organisasi).                                                                              |
| **PWA**                    | _Progressive Web App_ (teknologi web yang memungkinkan aplikasi diinstal di perangkat seluler/desktop dan memiliki penanganan kondisi luring/_offline_).                                     |

### 1.4. Referensi Dokumen Proyek

1. [`docs/PROJECT_STATUS.md`](./PROJECT_STATUS.md) — Status implementasi fitur dan hasil audit teknis.
2. [`docs/UI_UX_GUIDELINE.md`](./UI_UX_GUIDELINE.md) — Pedoman desain visual (_60% Modern Formal + 40% Controlled Comic_).
3. [`docs/DATABASE.md`](./DATABASE.md) — Dokumentasi skema basis data SQLite.
4. [`docs/FEATURES_AND_FLOWS.md`](./FEATURES_AND_FLOWS.md) — Alur kerja fitur dan matriks hak akses.
5. [`docs/ROADMAP.md`](./ROADMAP.md) — Riwayat tahapan pengembangan sistem.

---

## 2. Deskripsi Umum Sistem

### 2.1. Perspektif Produk & Arsitektur Sistem

LaporUNTAN berjalan sebagai aplikasi web monolitik modern berbasis **Laravel 13** yang memadukan dua antarmuka terintegrasi:

- **Modul Publik & Pelapor**: Menggunakan Blade, **Alpine.js**, **Tailwind CSS v4**, dan **Leaflet.js** (dengan plugin `Leaflet.markercluster`), dilengkapi **HTML5 Canvas Photo Compressor** (`window.LaporPhotoCompressor`), **WebRTC Camera API**, **HTML5 Geolocation API**, dan **Custom Service Worker** (`/sw.js`).
- **Modul Dashboard Administrator**: Menggunakan **Livewire 4**, **Livewire Flux UI**, **Alpine.js**, dan pustaka pemetaan spasial **Leaflet.js**, **Leaflet-Geoman Free 2.17.0**, **Leaflet.draw**, **Leaflet.markercluster 1.5.3**, serta **Turf.js** untuk validasi topologi poligon di sisi klien.

```mermaid
flowchart TB
    subgraph Client["Sisi Klien (Browser / Perangkat Seluler & Desktop)"]
        UI_Pub["Modul Publik & Pelapor\n(Blade + Alpine.js + Controlled Comic UI)"]
        UI_Adm["Modul Dashboard Admin\n(Livewire Flux + Alpine.js + SaaS Formal UI)"]
        GIS_Client["Engine GIS & Media Klien\n(Leaflet, Geoman, MarkerCluster, Turf.js,\nWebRTC Camera, Geolocation, Canvas Compressor)"]
        PWA_SW["Native PWA & Service Worker\n(manifest.webmanifest + sw.js + /offline)"]
    end

    subgraph Server["Sisi Server (Laravel 13 + Fortify)"]
        MW["Middleware & Otorisasi\n(auth, verified, admin, user, UserPolicy)"]
        Ctrl_Pub["PublicReportController\n(PIP Ray-Casting, Haversine, Image MIME Validator)"]
        Ctrl_Adm["ReportController, GeofenceController,\nCategoryController, AdminController, DashboardController"]
    end

    subgraph Data["Penyimpanan Data"]
        DB[("SQLite 3\n(database/database.sqlite)")]
        Storage[("Public Disk Storage\n(storage/app/public/reports & votes)")]
    end

    UI_Pub --> GIS_Client
    UI_Adm --> GIS_Client
    UI_Pub --> PWA_SW
    UI_Pub --> MW
    UI_Adm --> MW
    MW --> Ctrl_Pub
    MW --> Ctrl_Adm
    Ctrl_Pub --> DB
    Ctrl_Pub --> Storage
    Ctrl_Adm --> DB
    Ctrl_Adm --> Storage
```

### 2.2. Karakteristik & Peran Pengguna (Aktor Sistem)

Sistem mengimplementasikan 4 peran pengguna yang tersimpan pada kolom `users.role` ([`app/Models/User.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/app/Models/User.php)) ditambah akses pengunjung publik:

| Status | Aktor / Peran                       | Identifier `role` | Hierarki Level | Cakupan Wilayah (_Spatial Scope_)                           | Kewenangan Utama yang Berjalan di Web                                                                                                                                                                                                                                                                                                                                                                                                                                                                                           |
| :----: | :---------------------------------- | :---------------: | :------------: | :---------------------------------------------------------- | :------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------ |
|   ✅   | **Pengunjung Publik**               |  _(Belum Login)_  |      `-`       | Seluruh Kampus (Mode Baca)                                  | Melihat beranda & peta sebaran laporan (`GET /`), melihat daftar & peta laporan tahap validasi (`GET /validasi`), melihat riwayat anonim berbasis sesi/cookie (`GET /riwayat`), serta mengakses halaman `/offline`. Jika mencoba membuat laporan atau memberi vote, diarahkan ke `/login` dengan parameter _redirect_ tujuan.                                                                                                                                                                                                   |
|   ✅   | **Pelapor (User)**                  |     `pelapor`     |      `0`       | Dalam Poligon Zona `UNTAN`                                  | Seluruh hak Pengunjung Publik + mengakses formulir Buat Laporan (`GET /lapor`), mengirim laporan kerusakan (`POST /lapor`), memberikan suara _Setuju_/_Tidak Setuju_ beserta komentar & foto pendukung (`POST /validasi/{report}/vote`), melacak riwayat laporan miliknya (`user_id`) beserta cetak bukti (`GET /lapor/riwayat/{report?}`), dan mengelola profil/password di `/lapor/settings`. Ditolak dari seluruh rute admin dan `/settings/*`.                                                                              |
|   ✅   | **Admin Program Studi**             |   `admin_prodi`   |      `1`       | Program Studi terkait (`study_program_id`)                  | Mengakses `/dashboard`, `/laporanmasuk`, `/rekapitulasi`, dan `/pemetaanwilayah` terbatas pada laporan, poligon `Prodi`, dan poligon `Gedung` yang berada di bawah cakupan Program Studinya. Dapat melakukan _triage_, verifikasi tingkat dampak, update status BMN/SPK, hapus laporan di wilayahnya, serta mengelola profil/2FA/Passkey di `/settings/*`. Ditolak (`403`) dari `/kelolaketegori` dan seluruh aksi mutasi akun di `/kelolaadmin` _(halaman daftar `/kelolaadmin` hanya tampil mode baca sesuai cakupan Prodi)_. |
|   ✅   | **Admin Fakultas**                  | `admin_fakultas`  |      `2`       | Fakultas terkait (`faculty_id`) + seluruh Prodi di bawahnya | Seluruh hak `admin_prodi` untuk cakupan Fakultas dan seluruh Program Studi di bawah Fakultasnya + mengelola poligon layer `Fakultas`, `Prodi`, dan `Gedung` dalam Fakultasnya, serta mengakses `/kelolaadmin` untuk menambah, mengubah, mengaktifkan/menonaktifkan, dan menghapus akun `admin_prodi` di dalam Fakultasnya. Tidak dapat mengelola poligon layer `UNTAN` dan tidak dapat mengakses `/kelolaketegori`.                                                                                                             |
|   ✅   | **Super Administrator (BMN Pusat)** |   `super_admin`   |      `3`       | Global (Seluruh Wilayah Kampus UNTAN)                       | Akses penuh tanpa batasan wilayah ke seluruh modul: memoderasi seluruh laporan, mengelola 4 layer poligon (`UNTAN`, `Fakultas`, `Prodi`, `Gedung`), mengelola seluruh akun admin (`super_admin`, `admin_fakultas`, `admin_prodi`) di `/kelolaadmin`, serta satu-satunya peran yang dapat mengelola kelompok kategori, kategori, dan subkategori di `/kelolaketegori`.                                                                                                                                                           |

### 2.3. Lingkungan Operasi & Stack Teknologi Aktual

- [x] **Backend Framework** ✅: PHP `^8.3`, Laravel Framework `^13.17`, Laravel Fortify `^1.37.2`, Livewire `^4.1`, Livewire Flux `^2.13.1`, Livewire Blaze `^1.0`.
- [x] **Database Engine** ✅: SQLite 3 (`database/database.sqlite`).
- [x] **Frontend & Bundler** ✅: Vite `^8.0.0` (`vite-plus 0.3.0`), Tailwind CSS `^4.0.7` (`@tailwindcss/vite`), Alpine.js, Tipografi `Instrument Sans` & `ui-monospace`.
- [x] **Pustaka Spasial (WebGIS)** ✅:
  - [x] `Leaflet 1.9.4` (Peta dasar OpenStreetMap).
  - [x] `Leaflet.markercluster 1.5.3` (Pengelompokan marker laporan & _spiderfy_ otomatis untuk laporan bertitik koordinat sama/beda lantai di Beranda dan Laporan Masuk Admin).
  - [x] `@geoman-io/leaflet-geoman-free 2.17.0` & `Leaflet.draw 1.0.4` (Penggambaran, _snapping_, _vertex editing_, dan _dragging_ poligon pada `/pemetaanwilayah`).
  - [x] `Turf.js 6.5.0` (Perhitungan luas poligon, pemeriksaan _self-intersection_, _containment_, dan _overlap_ di sisi klien).
- [x] **Keamanan & Autentikasi Tambahan** ✅: Otentikasi Dua Faktor (2FA TOTP) via Fortify dan WebAuthn/Passkeys (`@laravel/passkeys ^0.2.0`).

---

## 3. Spesifikasi Kebutuhan Fungsional (SKPL-F)

### 3.1. Ringkasan Daftar Kebutuhan Fungsional

| Status |   Kode SKPL   | Nama Kebutuhan Fungsional                                                 | Aktor                           | Rute / Endpoint Aktual                                                               | Controller & Metode                                                                    |
| :----: | :-----------: | :------------------------------------------------------------------------ | :------------------------------ | :----------------------------------------------------------------------------------- | :------------------------------------------------------------------------------------- |
|   ✅   | **SKPL-F-01** | Beranda Publik, Statistik Laporan, & Peta Sebaran Interaktif              | Semua Aktor                     | `GET /` (`home`)                                                                     | `PublicReportController@index`                                                         |
|   ✅   | **SKPL-F-02** | Registrasi, Login, Pemeriksaan Status Aktif, & Redirect Tujuan            | Semua Aktor                     | `/login`, `/register`, `/logout`                                                     | `FortifyServiceProvider`, `CreateNewUser`                                              |
|   ✅   | **SKPL-F-03** | Verifikasi Lokasi Ganda (_Dual-Stage PIP_) Zona Kampus & Resolusi Spasial | Pelapor, Admin                  | `GET /lapor`, `GET /api/geo/resolve`                                                 | `PublicReportController@create`, `resolveLocation`                                     |
|   ✅   | **SKPL-F-04** | Pembuatan Laporan Kerusakan, Kompresi Foto Klien, & Penilaian Dampak      | Pelapor, Admin                  | `POST /lapor`, `GET /api/categories`                                                 | `PublicReportController@store`, `getCategories`                                        |
|   ✅   | **SKPL-F-05** | Peta Interaktif Validasi Partisipatif, Marker GPS User, & Radar Radius    | Semua Aktor                     | `GET /validasi` (`validasi`)                                                         | `PublicReportController@validasi`                                                      |
|   ✅   | **SKPL-F-06** | Pemberian Suara Validasi (_Voting_ Haversine), Komentar, & Foto Pendukung | Pelapor, Admin                  | `POST /validasi/{report}/vote`                                                       | `PublicReportController@vote`                                                          |
|   ✅   | **SKPL-F-07** | Pelacakan Riwayat Status Laporan, Isolasi Privasi, & Cetak Bukti          | Pelapor, Publik                 | `GET /riwayat`, `GET /riwayat-laporan`, `GET /lapor/riwayat/{report?}`               | `PublicReportController@riwayat`                                                       |
|   ✅   | **SKPL-F-08** | Pengaturan Profil & Kata Sandi Akun Pelapor                               | Pelapor (`user`)                | `GET /lapor/settings`, `PUT /lapor/settings/profile`, `PUT /lapor/settings/password` | `PublicReportController@settings`, `updateProfile`, `updatePassword`                   |
|   ✅   | **SKPL-F-09** | Native Progressive Web App (PWA), Service Worker, & Halaman Offline       | Semua Aktor                     | `GET /offline`, `/manifest.webmanifest`, `/sw.js`                                    | `Route::view('/offline', 'offline')`                                                   |
|   ✅   | **SKPL-F-10** | Dashboard Monitoring Eksekutif, Statistik Sesi Online, & Audit Trail      | Admin (`admin`)                 | `GET /dashboard` (`dashboard`)                                                       | `DashboardController@index`                                                            |
|   ✅   | **SKPL-F-11** | Daftar Laporan Masuk, Peta Cluster/Spiderfy, & Filter Prioritas Darurat   | Admin (`admin`)                 | `GET /laporanmasuk` (`laporanmasuk`)                                                 | `ReportController@index`                                                               |
|   ✅   | **SKPL-F-12** | Moderasi Tahap Awal (_Triage_) & Verifikasi Tingkat Dampak oleh Admin     | Admin (`admin`)                 | `POST /laporanmasuk/{report}/moderate`                                               | `ReportController@moderate`                                                            |
|   ✅   | **SKPL-F-13** | Pembaruan Progres Teknis BMN, Nomor SPK, & Catatan Teknisi                | Admin (`admin`)                 | `PUT /laporanmasuk/{report}/bmn`                                                     | `ReportController@updateBmn`                                                           |
|   ✅   | **SKPL-F-14** | Penghapusan Laporan Kerusakan oleh Admin                                  | Admin (`admin`)                 | `DELETE /laporanmasuk/{report}`                                                      | `ReportController@destroy`                                                             |
|   ✅   | **SKPL-F-15** | Rekapitulasi Laporan, Filter Multi-Kriteria, Ekspor CSV, & Cetak SPK      | Admin (`admin`)                 | `GET /rekapitulasi` (`rekapitulasi`)                                                 | `ReportController@rekapitulasi`                                                        |
|   ✅   | **SKPL-F-16** | Pemetaan Wilayah Spasial 4 Layer (`UNTAN`, `Fakultas`, `Prodi`, `Gedung`) | Admin (`admin`)                 | `GET /pemetaanwilayah`, `POST/PUT/DELETE /geofence*`                                 | `GeofenceController@index`, `store`, `update`, `destroy`                               |
|   ✅   | **SKPL-F-17** | Manajemen Kelompok Kategori, Kategori, & Subkategori Kerusakan            | `super_admin`                   | `GET /kelolaketegori`, `POST/DELETE /category-group*`, `POST/PUT/DELETE /category*`  | `CategoryController@index`, `storeGroup`, `destroyGroup`, `store`, `update`, `destroy` |
|   ✅   | **SKPL-F-18** | Manajemen Akun Administrator, Hierarki Peran, & Toggle Status Aktif       | `super_admin`, `admin_fakultas` | `GET /kelolaadmin`, `POST/PUT/DELETE /admin*`, `PATCH /admin/{admin}/toggle-status`  | `AdminController@index`, `store`, `update`, `destroy`, `toggleStatus`                  |
|   ✅   | **SKPL-F-19** | Pengaturan Profil, Tampilan Tema, 2FA, & Passkey Administrator            | Admin (`admin`)                 | `GET /settings/profile`, `/settings/appearance`, `/settings/security`                | Komponen Livewire `pages::settings.*`                                                  |

---

### 3.2. Rincian Spesifikasi Kebutuhan Fungsional Modul Publik & Pelapor

#### ✅ SKPL-F-01: Beranda Publik, Statistik Laporan, & Peta Sebaran Interaktif

- **Rute & View**: `GET /` -> [`resources/views/welcome.blade.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/resources/views/welcome.blade.php).
- **Deskripsi & Perilaku Aktual**:
  - [x] Menampilkan 4 kartu metrik langsung dari tabel `reports`: **Total Laporan**, **Layak Divalidasi** (`status = 'Voting'`), **Sedang Diproses** (`status IN ('Perbaikan', 'Selesai')`), dan **Laporan Ditolak** (`status = 'Ditolak'`).
  - [x] Menampilkan peta Leaflet interaktif dengan pengelompokan marker (`Leaflet.markercluster 1.5.3`) dan bentuk simbol marker yang dibedakan menurut status laporan:
    - `Menunggu`: Lingkaran bergaris (_dot-outline_).
    - `Voting`: Lingkaran penuh (_dot-solid_).
    - `Perbaikan` / `Selesai`: Belah ketupat (_diamond_).
    - `Ditolak`: Tanda silang (`x`).
  - [x] Menyediakan filter status interaktif pada legenda peta serta _popup_ detail pada setiap marker yang memuat kode laporan (`LPR-YYYYMMDD-XXXX`), judul, kategori, tingkat dampak efektif (beserta penanda apakah sudah diverifikasi Admin), lokasi fisik, dan waktu pelaporan.

#### ✅ SKPL-F-02: Registrasi, Login, Pemeriksaan Status Aktif, & Redirect Tujuan

- **Implementasi**: [`app/Actions/Fortify/CreateNewUser.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/app/Actions/Fortify/CreateNewUser.php), [`app/Providers/FortifyServiceProvider.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/app/Providers/FortifyServiceProvider.php), [`app/Http/Middleware/EnsureUserIsAdmin.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/app/Http/Middleware/EnsureUserIsAdmin.php), [`app/Http/Middleware/EnsureUserIsPelapor.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/app/Http/Middleware/EnsureUserIsPelapor.php).
- **Deskripsi & Perilaku Aktual**:
  - [x] Setiap pengguna yang mendaftar mandiri melalui `/register` otomatis diberikan peran `role = 'pelapor'` dan `is_active = true`.
  - [x] Saat login, sistem memeriksa apakah `user->is_active == true`. Jika akun dinonaktifkan (`is_active = false`), login ditolak; jika akun dinonaktifkan saat sesi sedang berjalan, middleware segera mengeluarkan (_logout_) pengguna dan menginvalidasi sesi.
  - [x] Mendukung parameter pengalihan halaman tujuan (`?redirect=/lapor` atau `?redirect=/validasi` maupun `session('url.intended')`) yang divalidasi secara ketat hanya untuk path internal aplikasi (mencegah _Open Redirect_). Jika tidak ada URL tujuan spesifik, Admin diarahkan ke `/dashboard` dan Pelapor diarahkan ke `/lapor`.

#### ✅ SKPL-F-03: Verifikasi Lokasi Ganda (_Dual-Stage Point-in-Polygon_) Zona Kampus & Resolusi Spasial

- **Rute**: `GET /lapor` (middleware `auth`) dan `GET /api/geo/resolve`.
- **Deskripsi & Perilaku Aktual**:
  - [x] **Sumber Batas Wilayah**: Mengambil seluruh poligon aktif dengan `scope = 'UNTAN'` dari tabel `geofences`. Jika belum ada poligon `UNTAN` yang valid di database, halaman menampilkan status `no_polygon` (`HTTP 403`) dan mengunci pembuatan laporan.
  - [x] **Verifikasi Tahap 1 (Sebelum Mengakses Formulir `/lapor`)**:
    - Meminta posisi GPS perangkat (`navigator.geolocation.getCurrentPosition` dengan `enableHighAccuracy: true`).
    - Menolak akses (`HTTP 403`) dengan pesan spesifik jika izin GPS ditolak (`permission_denied`), layanan lokasi mati (`position_unavailable`), waktu habis (`gps_timeout`), akurasi GPS terlalu rendah (`accuracy > 200 meter`), atau titik berada di luar poligon zona `UNTAN` (`outside_zone`).
  - [x] **Verifikasi Tahap 2 (Saat Mengambil Foto Kamera / _Capture_)**:
    - Memeriksa kembali koordinat GPS terkini sesaat setelah foto diambil untuk memastikan pelapor tidak berpindah keluar dari zona kampus UNTAN.
  - [x] **Resolusi Spasial Otomatis (`detectSpatialLocation`)**:
    - Mencocokkan titik `(lat, lng)` menggunakan algoritma _Ray-Casting_ (yang juga menerima titik tepat pada sudut/_vertex_ atau garis batas segmen poligon dengan toleransi `1e-9`) terhadap 4 layer:
      1.  Poligon `UNTAN` (`in_campus`).
      2.  Poligon `Fakultas` (`scope = 'Fakultas'`).
      3.  Poligon `Prodi` (`scope = 'Prodi'`).
      4.  Poligon `Gedung` (tabel `gedungs`, sekaligus memperkaya informasi Fakultas/Prodi induk dari relasi `geofence_id` atau `scope` gedung).

#### ✅ SKPL-F-04: Pembuatan Laporan Kerusakan, Kompresi Foto Klien, & Penilaian Dampak

- **Rute & View**: `POST /lapor`, `GET /api/categories` -> [`resources/views/lapor/pages/buatLaporan.blade.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/resources/views/lapor/pages/buatLaporan.blade.php), [`resources/views/lapor/partials/buatLaporan/kategori.blade.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/resources/views/lapor/partials/buatLaporan/kategori.blade.php), [`resources/views/lapor/partials/photoCompressor.blade.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/resources/views/lapor/partials/photoCompressor.blade.php).
- **Deskripsi & Perilaku Aktual**:
  - [x] **Pengambilan & Kompresi Foto Bukti**:
    - Menggunakan kamera perangkat via WebRTC (`facingMode: 'environment'`).
    - Mengompresi hasil tangkapan kamera secara otomatis di sisi klien menggunakan `window.LaporPhotoCompressor` berbasis HTML5 Canvas: _Proportional Downscaling_ (sisi terpanjang maksimal `1600px`, menjaga rasio aspek, `imageSmoothingQuality = 'high'`) dan _Adaptive Compression_ bertahap (`0.82 -> 0.78 -> 0.72 -> 0.68 -> 0.65`) menuju target `200–400 KB`.
  - [x] **Pemilihan 5 Kelompok Area Fasilitas, Kategori, & Subkategori**:
    - Memuat kategori aktif dari `/api/categories` yang dikelompokkan ke dalam 5 Tab Area Fasilitas:
      1.  _Ruang Kuliah / Kelas_
      2.  _Laboratorium / Studio_
      3.  _Fasilitas Umum / Servis_
      4.  _Ruang Kantor / Administrasi_
      5.  _Area Luar / Outdoor Gedung_
    - Menampilkan petunjuk jenis kerusakan (_hint_) pada setiap kategori/subkategori serta mendukung input teks manual jika pengguna memilih opsi _Lainnya (Sebutkan)_.
  - [x] **Pemilihan Indikator Tingkat Dampak Kerusakan (`severity_level`)**:
    - Pelapor wajib memilih satu dari 3 kartu tingkat dampak fungsional:
      - `ringan`: **Ringan** — _Masih Bisa Dipakai_.
      - `sedang`: **Sedang** — _Mengganggu Aktivitas / Tidak Berfungsi_.
      - `darurat`: **Darurat** — _Membahayakan Keselamatan_.
  - [x] **Detail Lokasi & Deskripsi**:
    - Menyediakan peta pemilihan titik lokasi berwarna asli (terbatas di dalam batas poligon kampus), field opsional **Lantai / Nama Ruangan** (`ruangan`, maks 100 karakter) yang digabungkan ke `lokasi_fisik` (`"<Fakultas> <Gedung> — <Ruangan>"`), field **Judul Laporan** (wajib, maks 60 karakter), dan **Catatan Tambahan** (`catatan_pelapor`).
  - [x] **Validasi Backend & Penyimpanan (`PublicReportController@store`)**:
    - Memverifikasi ulang koordinat awal (`initial_lat`, `initial_lng`) dan koordinat laporan (`lat`, `lng`) terhadap poligon `UNTAN` di backend, serta memastikan akurasi GPS `<= 200m`.
    - Memvalidasi ukuran payload Base64 sebelum _decoding_ (maks `~5 MB`), memeriksa tanda tangan MIME biner menggunakan `finfo(FILEINFO_MIME_TYPE)` dan dimensi gambar via `getimagesizefromstring()` (mendukung `JPEG`, `PNG`, `WebP`, `GIF`), lalu menyimpan file ke `storage/app/public/reports/`.
    - Menyimpan baris laporan baru ke tabel `reports` dengan `user_id = Auth::id()`, `status = 'Menunggu'`, dan `status_geofence` berisi nama Prodi/Fakultas hasil deteksi spasial agar langsung terhubung dengan cakupan kerja `admin_fakultas` dan `admin_prodi`.

#### ✅ SKPL-F-05: Peta Interaktif Validasi Partisipatif, Marker GPS User, & Radar Radius

- **Rute & View**: `GET /validasi` -> [`resources/views/lapor/pages/validasi.blade.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/resources/views/lapor/pages/validasi.blade.php).
- **Deskripsi & Perilaku Aktual**:
  - [x] Dapat diakses secara publik untuk melihat daftar dan peta laporan yang telah disetujui Admin untuk divalidasi warga kampus (`status = 'Voting'`).
  - [x] Menampilkan marker posisi GPS pengguna secara _real-time_ dengan ikon khusus beserta animasi denyut (`validasi-user-ping`).
  - [x] Menempatkan lingkaran zona validasi beserta animasi gelombang radar (`validasi-radar-wave`) yang **berpusat tepat di titik koordinat masing-masing laporan** dengan jari-jari sesuai kolom `reports.voting_radius` (dalam satuan meter, hasil konfigurasi Admin saat _triage_).
  - [x] Membedakan tampilan visual marker laporan yang sudah berada di dalam jangkauan pengguna (_Dalam Radius_) dengan laporan yang berada di luar jangkauan (_Di Luar Radius_).
  - [x] Menyediakan fitur pencarian teks, filter **Hanya yang Dalam Radius Saya**, pengurutan berdasarkan jarak terdekat dari posisi pengguna, tampilan badge tingkat dampak (penilaian pelapor vs verifikasi Admin), jumlah suara `👍 Setuju` & `👎 Tidak Setuju`, serta badge `✓ Sudah Anda Validasi` bagi laporan yang telah divote oleh pengguna tersebut.

#### ✅ SKPL-F-06: Pemberian Suara Validasi (_Voting_ Haversine), Komentar, & Foto Pendukung

- **Rute**: `POST /validasi/{report}/vote` (middleware `auth`).
- **Deskripsi & Perilaku Aktual**:
  - [x] Jika pengunjung yang belum login menekan tombol voting (_Setuju_ / _Tidak Setuju_), antarmuka mengarahkan pengunjung ke halaman `/login?redirect=/validasi`.
  - [x] Pengguna terautentikasi dapat memilih suara `setuju` atau `tidak`, mengisi komentar opsional (`comment`, maks 1000 karakter), dan mengunggah foto pendukung opsional yang dikompresi terlebih dahulu di sisi klien menggunakan `window.LaporPhotoCompressor` lalu dikirim sebagai `Blob` via `FormData`.
  - [x] **Aturan Validasi Backend (`PublicReportController@vote`)**:
    - Memastikan laporan berstatus `'Voting'`.
    - Menghitung jarak _Haversine_ antara koordinat laporan `(report->lat, report->lng)` dan koordinat GPS pemilih `(lat, lng)`. Jika `distance > report->voting_radius`, permintaan ditolak (`HTTP 422`) beserta informasi jarak aktual dan batas radius.
    - Memeriksa tabel `report_votes` berdasarkan kombinasi `(report_id, voter_identifier)` (`user:<id>`). Jika pengguna sudah pernah memberikan suara pada laporan tersebut, permintaan ditolak (`HTTP 422`) untuk mencegah _duplicate vote_.
    - Jika menyertakan foto pendukung, sistem memvalidasi MIME biner (`finfo` & `getimagesize`) dan menyimpannya ke `storage/app/public/votes/`.
    - Menyimpan data ke tabel `report_votes`, menambah nilai `reports.voting` jika suara adalah `setuju`, dan mengembalikan respons JSON berisi jumlah suara `setuju_count` serta `tidak_count` terbaru.

#### ✅ SKPL-F-07: Pelacakan Riwayat Status Laporan, Isolasi Privasi, & Cetak Bukti

- **Rute & View**: `GET /riwayat`, `GET /riwayat-laporan`, dan `GET /lapor/riwayat/{report?}` -> [`resources/views/lapor/pages/riwayatStatusLaporan.blade.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/resources/views/lapor/pages/riwayatStatusLaporan.blade.php).
- **Deskripsi & Perilaku Aktual**:
  - [x] **Isolasi Kepemilikan & Privasi**:
    - Bagi pengguna yang login, sistem hanya menampilkan laporan yang memiliki `reports.user_id == Auth::id()`.
    - Upaya mengakses detail laporan milik pengguna lain melalui parameter URL (`/lapor/riwayat/{report}`, `?report_id=`, `?id=`, atau `?user_id=`) ditolak dengan kode **`HTTP 403 Forbidden`**.
    - Bagi pengunjung belum login, sistem hanya menampilkan laporan anonim (`user_id IS NULL`) yang cocok dengan token unik sesi/cookie browser tersebut (`lapor_reporter_id`).
  - [x] **Informasi Detail & Timeline Progres**:
    - Menampilkan daftar laporan milik pengguna beserta panel/modal rincian lengkap: Kode Laporan (`LPR-YYYYMMDD-XXXX`), status terkini, tingkat dampak awal pelapor dan hasil verifikasi Admin (beserta nama verifikator & waktu verifikasi), lokasi fisik, wilayah geofence, koordinat geotag, foto bukti kerusakan, rincian suara `👍 Setuju` dan `👎 Tidak Setuju` secara terpisah, catatan pelapor, catatan moderasi Admin (`catatan_moderasi`), nomor SPK (`nomor_spk`), catatan teknisi (`catatan_teknisi`), serta _timeline_ tahapan status laporan.
  - [x] **Cetak Bukti Laporan**:
    - Tombol **Cetak Bukti** memanggil `window.print()` dengan aturan CSS `@media print` khusus yang menyembunyikan navbar, daftar samping, dan tombol navigasi sehingga hanya mencetak lembar bukti resmi laporan.

#### ✅ SKPL-F-08: Pengaturan Profil & Kata Sandi Akun Pelapor

- **Rute & View**: `GET /lapor/settings`, `PUT /lapor/settings/profile`, `PUT /lapor/settings/password` (middleware `['auth', 'user']`) -> [`resources/views/lapor/pages/settings.blade.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/resources/views/lapor/pages/settings.blade.php).
- **Deskripsi & Perilaku Aktual**:
  - [x] Halaman khusus peran `pelapor` dengan desain _Controlled Comic_ untuk melihat ringkasan akun (termasuk jumlah laporan yang pernah dikirim), memperbarui nama dan alamat email (`ProfileValidationRules`), serta mengganti kata sandi (`PasswordValidationRules` dengan verifikasi `current_password`).
  - [x] Menggunakan trait validasi dan pembaruan yang sama dengan pengaturan akun Admin sehingga aturan keamanan kata sandi dan keunikan email konsisten di seluruh sistem.

#### ✅ SKPL-F-09: Native Progressive Web App (PWA), Service Worker, & Halaman Offline

- **File Implementasi**: [`public/manifest.webmanifest`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/public/manifest.webmanifest), [`public/sw.js`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/public/sw.js), [`resources/views/offline.blade.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/resources/views/offline.blade.php), [`resources/js/app.js`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/resources/js/app.js), [`resources/views/lapor/partials/navbar.blade.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/resources/views/lapor/partials/navbar.blade.php).
- **Deskripsi & Perilaku Aktual**:
  - [x] Menyediakan Web App Manifest (`display: standalone`, orientasi `portrait-primary`, ikon `192x192`, `512x512`, `maskable`, dan 3 _App Shortcuts_ langsung ke `/lapor`, `/validasi`, serta `/riwayat`).
  - [x] Menjalankan Custom Service Worker (`/sw.js`) dengan 3 strategi caching aman:
    - **Cache-First**: Aset statis hasil build Vite (`/build/*`), ikon PWA, font, dan pustaka GIS CDN yang terdaftar di _allowlist_.
    - **Network-Only**: Seluruh request non-GET (`POST`, `PUT`, `PATCH`, `DELETE`), endpoint `/api/*`, `/livewire/*`, autentikasi, pengiriman laporan, voting, dan tile peta OpenStreetMap (tidak pernah disimpan di cache agar data transaksi & CSRF selalu segar).
    - **Network-First with Offline Fallback**: Request navigasi halaman HTML; jika jaringan terputus, menampilkan halaman `/offline` yang mandiri dan bebas dari token CSRF maupun data sesi pribadi.
  - [x] Menyediakan tombol **install app laporuntan** di navbar publik (mendukung `beforeinstallprompt` di Android/Desktop serta modal panduan _Share -> Add to Home Screen_ di iOS Safari) dan indikator status koneksi _real-time_ (_Online_, _Offline_, _Menghubungkan..._).

---

### 3.3. Rincian Spesifikasi Kebutuhan Fungsional Modul Administrator & BMN

Seluruh rute pada modul ini dilindungi oleh middleware `['auth', 'verified', 'admin']` yang memastikan hanya pengguna aktif dengan peran `super_admin`, `admin_fakultas`, atau `admin_prodi` yang dapat mengaksesnya.

#### ✅ SKPL-F-10: Dashboard Monitoring Eksekutif, Statistik Sesi Online, & Audit Trail

- **Rute & View**: `GET /dashboard` -> [`resources/views/dashboard.blade.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/resources/views/dashboard.blade.php).
- **Deskripsi & Perilaku Aktual**:
  - [x] Menampilkan kartu statistik yang difilter secara dinamis sesuai cakupan wilayah (`getAllowedGeofenceNames()`) admin yang sedang login:
    - **Total Admin** dalam cakupan & jumlah **Admin Online** saat ini (dihitung langsung dari tabel `sessions` dengan `last_activity` dalam 5 menit terakhir).
    - **Total Laporan** dalam wilayah cakupan & jumlah laporan **Menunggu Moderasi**.
    - **Total Zona Geofence** aktif dalam wilayah cakupan.
  - [x] Menampilkan peta Leaflet monitoring sebaran titik laporan dalam cakupan wilayah admin beserta batas poligon utama kampus UNTAN.
  - [x] Menampilkan 20 catatan **Jejak Audit (_Activity Log_)** terbaru sesuai cakupan organisasi admin dengan pewarnaan kategori log (`[MODERASI]`, `[SPASIAL]`, `[AKSES]`, `[ASET]`).

#### ✅ SKPL-F-11: Daftar Laporan Masuk, Peta Cluster/Spiderfy, & Filter Prioritas Darurat

- **Rute & View**: `GET /laporanmasuk` -> [`resources/views/laporanmasuk.blade.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/resources/views/laporanmasuk.blade.php).
- **Deskripsi & Perilaku Aktual**:
  - [x] Menyaring daftar laporan berdasarkan cakupan wilayah admin (`whereIn('status_geofence', $allowedNames)` bagi `admin_fakultas` dan `admin_prodi`; seluruh wilayah bagi `super_admin`).
  - [x] Menampilkan **Peta Interaktif Laporan Masuk (`#laporan-masuk-map`)** menggunakan `Leaflet.markercluster 1.5.3` yang mengelompokkan marker berdekatan dan secara otomatis memekarkan (_spiderfy_) marker laporan yang berada pada koordinat yang sama persis (misalnya beberapa laporan di lantai yang berbeda pada gedung yang sama), dilengkapi tombol `📍 Lihat di Peta` (`zoomToShowLayer`) pada setiap baris laporan.
  - [x] Menampilkan **Banner Peringatan Triage Prioritas Darurat** jika terdapat laporan berstatus `Menunggu` dengan tingkat dampak `Darurat`, lengkap dengan tombol filter cepat.
  - [x] Menyediakan filter tab status (`Semua`, `Menunggu`, `Voting`, `Perbaikan`, `Ditolak`, `Selesai` beserta jumlah masing-masing), filter wilayah (`Fakultas` / `Prodi`), filter tingkat dampak (`Semua Dampak`, `Darurat`, `Sedang`, `Ringan`), dan pencarian kata kunci (`judul`, `lokasi_fisik`, `email_pelapor`).

#### ✅ SKPL-F-12: Moderasi Tahap Awal (_Triage_) & Verifikasi Tingkat Dampak oleh Admin

- **Rute**: `POST /laporanmasuk/{report}/moderate` (`ReportController@moderate`).
- **Deskripsi & Perilaku Aktual**:
  - [x] Memeriksa otorisasi cakupan wilayah admin terhadap `report->status_geofence` (`abort(403)` jika di luar cakupan).
  - [x] Admin dapat memverifikasi atau mengoreksi tingkat dampak kerusakan (`verified_severity_level`: `ringan`, `sedang`, atau `darurat`). Sistem menyimpan hasil verifikasi ke kolom `verified_severity_level`, `severity_verified_by`, dan `severity_verified_at` **tanpa menimpa** kolom `severity_level` (penilaian awal pelapor tetap terjaga untuk transparansi dan histori audit).
  - [x] Admin memilih satu dari 3 keputusan _triage_:
    - **`publish` (Terbitkan ke Validasi Publik)**: Mengubah status laporan menjadi `'Voting'` dan menetapkan radius validasi (`voting_radius`, antara `5` hingga `1000` meter, default `100` meter).
    - **`bypass` (Bypass Langsung ke Perbaikan)**: Mengubah status laporan langsung menjadi `'Perbaikan'` (digunakan untuk kerusakan bersifat darurat/prioritas tinggi tanpa perlu menunggu pemungutan suara publik).
    - **`reject` (Tolak Laporan)**: Mengubah status laporan menjadi `'Ditolak'` disertai catatan alasan moderasi (`catatan_moderasi`).
  - [x] Mencatat perubahan status dan perubahan verifikasi dampak ke tabel `activity_logs` dengan kategori `'moderasi'` beserta metadata JSON lengkap.

#### ✅ SKPL-F-13: Pembaruan Progres Teknis BMN, Nomor SPK, & Catatan Teknisi

- **Rute**: `PUT /laporanmasuk/{report}/bmn` (`ReportController@updateBmn`).
- **Deskripsi & Perilaku Aktual**:
  - [x] Memeriksa otorisasi cakupan wilayah admin terhadap `report->status_geofence`.
  - [x] Memperbarui status penanganan teknis laporan (`Voting`, `Perbaikan`, atau `Selesai`), menyimpan **Nomor SPK** (`nomor_spk`), **Catatan Teknisi** (`catatan_teknisi`), serta pembaruan verifikasi tingkat dampak (`verified_severity_level` jika diubah).
  - [x] Mencatat aksi pembaruan BMN dan nomor SPK ke tabel `activity_logs` (`category = 'moderasi'`) dan mengembalikan data laporan terbaru dalam format JSON untuk memperbarui tampilan tabel dan peta secara reaktif.

#### ✅ SKPL-F-14: Penghapusan Laporan Kerusakan oleh Admin

- **Rute**: `DELETE /laporanmasuk/{report}` (`ReportController@destroy`).
- **Deskripsi & Perilaku Aktual**:
  - [x] Memeriksa otorisasi cakupan wilayah admin terhadap `report->status_geofence`.
  - [x] Menghapus baris laporan dari tabel `reports` (beserta data `report_votes` terkait secara _cascade_) dan mencatat aksi penghapusan ke tabel `activity_logs`.

#### ✅ SKPL-F-15: Rekapitulasi Laporan, Filter Multi-Kriteria, Ekspor CSV, & Cetak SPK

- **Rute & View**: `GET /rekapitulasi` -> [`resources/views/rekapitulasi.blade.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/resources/views/rekapitulasi.blade.php).
- **Deskripsi & Perilaku Aktual**:
  - [x] Menampilkan daftar rekapitulasi laporan sesuai cakupan wilayah admin lengkap dengan kartu ringkasan metrik, filter rentang tanggal (_Tanggal Mulai_ & _Tanggal Akhir_), filter wilayah (`Fakultas` / `Prodi`), filter kategori kerusakan (terhubung ke tabel `categories`), filter status laporan, dan pencarian teks.
  - [x] **Ekspor CSV UTF-8**: Menghasilkan dan mengunduh file `.csv` langsung dari data laporan yang sedang difilter.
  - [x] **Cetak Rekapitulasi & Pratinjau SPK**: Menyediakan modal pratinjau dokumen Surat Perintah Kerja (SPK) / laporan resmi dan mengeksekusi pencetakan melalui `window.print()`.

#### ✅ SKPL-F-16: Pemetaan Wilayah Spasial 4 Layer (`UNTAN`, `Fakultas`, `Prodi`, `Gedung`)

- **Rute & View**: `GET /pemetaanwilayah`, `POST /geofence`, `PUT /geofence/{geofence}`, `DELETE /geofence/{geofence}` -> [`resources/views/pemetaanwilayah.blade.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/resources/views/pemetaanwilayah.blade.php).
- **Deskripsi & Perilaku Aktual**:
  - [x] **Integrasi Leaflet-Geoman Free 2.17.0**: Menyediakan antarmuka penggambaran poligon interaktif dengan fitur _snapping_ antar-titik sudut, _vertex editing_ (geser/tambah/hapus titik sudut), _polygon dragging_, perhitungan luas otomatis dalam `m²` / `Ha` menggunakan `Turf.js`, serta tombol batal edit yang mengembalikan geometri asli.
  - [x] **Dukungan 4 Layer Hierarki Wilayah**:
    - **Layer `UNTAN`** (Khusus `super_admin`): Mendukung input nama zona manual untuk multi-lokasi kampus (misalnya _Kawasan Universitas Tanjungpura (UNTAN)_, _UNTAN 2_, dst.).
    - **Layer `Fakultas`** (`super_admin` & `admin_fakultas` sesuai cakupannya): Terhubung dengan data master tabel `faculties`.
    - **Layer `Prodi`** (`super_admin`, `admin_fakultas`, & `admin_prodi` sesuai cakupannya): Terhubung dengan data master tabel `study_programs` dan Fakultas induknya.
    - **Layer `Gedung`** (Seluruh admin sesuai cakupan wilayah induk gedung): Terkonsolidasi penuh di `/pemetaanwilayah` dan tersinkronisasi dua arah secara otomatis antara tabel `geofences` (`scope = 'Gedung'`) dan tabel `gedungs` (menyimpan `kode`, `nama`, `deskripsi`, `scope` wilayah induk, `geofence_id`, `luas`, dan `coordinates`).
  - [x] **7 Lapis Validasi Geometri & Topologi (Frontend Turf.js & Backend `GeofenceController`)**:
    - Normalisasi titik sudut berurutan yang duplikat dan titik penutup poligon.
    - Validasi minimal 3 titik koordinat unik.
    - Validasi luas poligon tidak nol (_non-collinear_ / rumus _Shoelace_).
    - Larangan garis tepi poligon saling berpotongan sendiri (_no self-intersection_).
    - Validasi keberadaan data master induk (`Faculty`, `StudyProgram`, atau wilayah induk `Gedung`).
    - Validasi ketercakupan (_boundary containment_): Seluruh titik sudut poligon `Fakultas`, `Prodi`, dan `Gedung` wajib berada di dalam poligon batas utama `UNTAN` (dengan toleransi _snapping_ garis tepi `~25 meter`).
    - Larangan duplikasi nama poligon dan larangan tumpang tindih interior (_no same-layer overlap_) antar-poligon pada layer yang sama.
  - [x] **Penghapusan Poligon Non-Destruktif**:
    - Menghapus poligon pada `/pemetaanwilayah` hanya menghapus geometri poligon di tabel `geofences` (dan mengosongkan `coordinates` pada `gedungs` jika layer `Gedung`), **tanpa menghapus** baris data master di tabel `faculties`, `study_programs`, maupun `gedungs`.

#### ✅ SKPL-F-17: Manajemen Kelompok Kategori, Kategori, & Subkategori Kerusakan

- **Rute & View**: `GET /kelolaketegori`, `POST /category-group`, `DELETE /category-group/{name}`, `POST /category`, `PUT /category/{category}`, `DELETE /category/{category}` -> [`resources/views/kelolaketegori.blade.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/resources/views/kelolaketegori.blade.php).
- **Deskripsi & Perilaku Aktual**:
  - [x] Dibatasi secara eksklusif hanya untuk `super_admin` (`CategoryController@authorizeSuperAdmin` -> `HTTP 403` bagi `admin_fakultas` dan `admin_prodi`).
  - [x] Mengelola **Kelompok Area Fasilitas (`category_groups`)** (tambah & hapus grup).
  - [x] Mengelola **Kategori & Subkategori Kerusakan (`categories`)**: menyimpan `icon`, `nama`, `group`, `hint` (petunjuk umum kategori), serta array JSON `subkategori` yang masing-masing memuat `nama`, `petunjuk` rincian kerusakan, dan flag boolean `allowManual` (apakah mengizinkan input teks manual oleh pelapor).
  - [x] Mencatat seluruh aksi penambahan, perubahan, dan penghapusan ke tabel `activity_logs` (`category = 'aset'`).

#### ✅ SKPL-F-18: Manajemen Akun Administrator, Hierarki Peran, & Toggle Status Aktif

- **Rute & View**: `GET /kelolaadmin`, `POST /admin`, `PUT /admin/{admin}`, `DELETE /admin/{admin}`, `PATCH /admin/{admin}/toggle-status`, `GET /admin/study-programs/{faculty}` -> [`resources/views/kelolaadmin.blade.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/resources/views/kelolaadmin.blade.php).
- **Deskripsi & Perilaku Aktual**:
  - [x] Dikendalikan oleh [`app/Policies/UserPolicy.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/app/Policies/UserPolicy.php):
    - `super_admin` dapat melihat dan mengelola seluruh akun `super_admin`, `admin_fakultas`, dan `admin_prodi`.
    - `admin_fakultas` hanya dapat melihat akun admin di Fakultasnya dan hanya diizinkan membuat, mengubah, mengaktifkan/menonaktifkan, atau menghapus akun dengan peran lebih rendah (`admin_prodi`) di dalam Fakultas yang sama.
    - `admin_prodi` hanya dapat melihat daftar cakupan Prodinya (`viewAny`) dan ditolak (`HTTP 403`) dari seluruh aksi mutasi manajemen admin (`create`, `update`, `delete`, `toggleStatus`).
    - Seorang admin tidak dapat mengubah, menonaktifkan, atau menghapus akunnya sendiri melalui halaman ini.
  - [x] Menampilkan indikator status **Online / Offline** secara _real-time_ berdasarkan aktivitas di tabel `sessions` dalam 5 menit terakhir (atau waktu `last_login_at` jika sedang offline).
  - [x] Memvalidasi konsistensi relasi organisasi: `admin_fakultas` wajib memiliki `faculty_id`, dan `admin_prodi` wajib memiliki `faculty_id` beserta `study_program_id` yang sah berada di bawah Fakultas tersebut.

#### ✅ SKPL-F-19: Pengaturan Profil, Tampilan Tema, 2FA, & Passkey Administrator

- **Rute**: `GET /settings/profile`, `GET /settings/appearance`, `GET /settings/security` ([`routes/settings.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/routes/settings.php), dilindungi middleware `['auth', 'admin']`).
- **Deskripsi & Perilaku Aktual**:
  - [x] Memungkinkan Administrator mengubah nama, alamat email, dan tema tampilan dasbor (_Light_, _Dark_, atau _System_).
  - [x] Memungkinkan Administrator mengganti kata sandi, mengaktifkan/menonaktifkan _Two-Factor Authentication_ (2FA QR Code & Recovery Codes), serta mendaftarkan/mengelola kredensial biometrik WebAuthn (**Passkeys**).

---

## 4. Spesifikasi Siklus Hidup Status Laporan

Setiap laporan di dalam tabel `reports` mengikuti mesin status (_state machine_) 5 tahap dengan standar warna semantik yang seragam di seluruh halaman aplikasi:

```mermaid
stateDiagram-v2
    [*] --> Menunggu : Pelapor Kirim Laporan (POST /lapor)\n[Dual-Stage PIP & Kompresi Foto Valid]
    Menunggu --> Voting : Admin Triage -> Publish\n(Set voting_radius & Verifikasi Dampak)
    Menunggu --> Perbaikan : Admin Triage -> Bypass\n(Kerusakan Darurat / Prioritas Tinggi)
    Menunggu --> Ditolak : Admin Triage -> Reject\n(+ Catatan Moderasi)
    Voting --> Voting : Warga Kampus Memberi Vote\n(POST /validasi/{report}/vote <= voting_radius)
    Voting --> Perbaikan : Admin Update BMN -> Perbaikan\n(+ Nomor SPK & Catatan Teknisi)
    Voting --> Selesai : Admin Update BMN -> Selesai\n(+ Nomor SPK & Catatan Teknisi)
    Perbaikan --> Selesai : Admin Update BMN -> Selesai\n(+ Nomor SPK & Catatan Teknisi)
    Selesai --> [*]
    Ditolak --> [*]
```

| Status | Status Laporan  | Kode Warna Semantik | Keterangan Kondisi Aktual di Sistem                                                                                                                                                                           |
| :----: | :-------------- | :------------------ | :------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------ |
|   ✅   | **`Menunggu`**  | Amber (`#f59e0b`)   | Status awal saat laporan berhasil melewati validasi geofence `UNTAN` dan disimpan ke database; menunggu tindakan _triage_ dari Admin sesuai cakupan wilayah.                                                  |
|   ✅   | **`Voting`**    | Biru (`#2563eb`)    | Laporan telah disetujui Admin (`publish`) untuk tampil di halaman `/validasi` lengkap dengan lingkaran radar `voting_radius` agar warga kampus di lokasi dapat memberikan suara _Setuju_ atau _Tidak Setuju_. |
|   ✅   | **`Perbaikan`** | Indigo (`#4f46e5`)  | Laporan sedang dalam tahap pengerjaan teknis oleh tim BMN/sarana prasarana (baik melalui jalur _bypass_ darurat maupun setelah tahap _voting_), dilengkapi pencatatan `nomor_spk` dan `catatan_teknisi`.      |
|   ✅   | **`Selesai`**   | Hijau (`#059669`)   | Penanganan perbaikan fasilitas telah dinyatakan tuntas oleh Admin dan masuk ke laporan rekapitulasi akhir.                                                                                                    |
|   ✅   | **`Ditolak`**   | Merah (`#ef4444`)   | Laporan ditolak oleh Admin pada tahap _triage_ (misalnya laporan tidak valid atau duplikat) disertai alasan pada `catatan_moderasi`.                                                                          |

---

## 5. Spesifikasi Model Data & Skema Basis Data Aktual ✅

Sistem menggunakan basis data relasional **SQLite 3** (`database/database.sqlite` — **✅ seluruh 10 tabel domain di bawah beserta 19 migrasi telah aktif di database**). Berikut adalah diagram relasi entitas (ERD) dan skema aktual dari tabel-tabel domain utama yang sedang berjalan:

```mermaid
erDiagram
    faculties ||--o{ study_programs : "faculty_id"
    faculties ||--o{ users : "faculty_id"
    study_programs ||--o{ users : "study_program_id"
    users ||--o{ reports : "user_id (pelapor)"
    users ||--o{ reports : "severity_verified_by (verifikator dampak)"
    users ||--o{ report_votes : "user_id"
    users ||--o{ geofences : "user_id"
    users ||--o{ activity_logs : "user_id"
    geofences ||--o{ gedungs : "geofence_id (wilayah induk)"
    reports ||--o{ report_votes : "report_id"

    faculties {
        integer id PK
        varchar name UK
        varchar code UK
        boolean is_active
    }

    study_programs {
        integer id PK
        integer faculty_id FK
        varchar name
        varchar code UK
        boolean is_active
    }

    users {
        integer id PK
        varchar name
        varchar email UK
        varchar password
        varchar role "super_admin | admin_fakultas | admin_prodi | pelapor"
        integer faculty_id FK
        integer study_program_id FK
        boolean is_active
        datetime last_login_at
    }

    geofences {
        integer id PK
        varchar nama
        varchar scope "UNTAN | Fakultas | Prodi | Gedung"
        varchar luas
        json coordinates "[[lat, lng], ...]"
        boolean is_active
        integer user_id FK
    }

    gedungs {
        integer id PK
        varchar kode
        varchar nama
        text deskripsi
        varchar scope "Nama Fakultas/Prodi/UNTAN Induk"
        integer geofence_id
        varchar luas
        json coordinates "[[lat, lng], ...]"
        boolean is_active
    }

    category_groups {
        integer id PK
        varchar name UK
    }

    categories {
        integer id PK
        varchar icon
        varchar nama
        varchar group
        varchar hint
        json subkategori "[{nama, petunjuk, allowManual}]"
        boolean is_active
    }

    reports {
        integer id PK
        integer user_id FK
        varchar judul
        varchar kategori
        varchar detail_kategori
        varchar severity_level "ringan | sedang | darurat"
        varchar verified_severity_level "ringan | sedang | darurat | null"
        integer severity_verified_by FK
        datetime severity_verified_at
        varchar lokasi_fisik
        decimal lat
        decimal lng
        varchar email_pelapor
        varchar nama_pelapor
        varchar status "Menunggu | Voting | Perbaikan | Selesai | Ditolak"
        varchar status_geofence "Scope Fakultas/Prodi/UNTAN"
        integer voting
        integer voting_radius
        text catatan_pelapor
        text catatan_moderasi
        text catatan_teknisi
        varchar nomor_spk
        varchar foto_url
    }

    report_votes {
        integer id PK
        integer report_id FK
        integer user_id FK
        varchar voter_identifier
        varchar vote "setuju | tidak"
        text comment
        varchar photo_path
        decimal lat
        decimal lng
    }

    activity_logs {
        integer id PK
        integer user_id FK
        varchar category "moderasi | spasial | akses | aset"
        varchar action
        varchar target_type
        integer target_id
        json metadata
    }
```

---

## 6. Spesifikasi Kebutuhan Antarmuka & Non-Fungsional (SKPL-NF)

| Status |      Kode      | Kategori                                       | Spesifikasi Kebutuhan Non-Fungsional yang Berjalan                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                              |
| :----: | :------------: | :--------------------------------------------- | :------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------ |
|   ✅   | **SKPL-NF-01** | **Desain Visual & Konsistensi UI/UX**          | 1. **Modul Publik & Pelapor** (`welcome.blade.php` & `resources/views/lapor/*`) menerapkan komposisi **60% Modern Formal + 40% Controlled Comic (Neo-Brutalist)** dengan tema terang (`bg-white` / `bg-neutral-50`), garis tegas `border-2 border-neutral-400` / `border-neutral-900`, bayangan bergeser `shadow-[4px_4px_0_#9ca3af]` / `shadow-[6px_6px_0_#171717]`, tipografi `Instrument Sans` (`font-black uppercase`), dan font monospace untuk Kode Laporan, Nomor SPK, serta koordinat GPS.<br>2. **Modul Admin** (`dashboard`, `laporanmasuk`, `pemetaanwilayah`, `kelolaketegori`, `kelolaadmin`, `rekapitulasi`) menggunakan tata letak **Livewire Flux UI** bergaya SaaS Modern dengan dukungan mode gelap (`dark`). |
|   ✅   | **SKPL-NF-02** | **Keamanan Gambar & Efisiensi Jaringan**       | 1. Setiap foto kamera pada `/lapor` dan foto pendukung pada `/validasi` dikompresi di sisi klien menggunakan HTML5 Canvas (`LaporPhotoCompressor`) ke dimensi maksimal `1600px` dengan kualitas adaptif menuju `200–400 KB`.<br>2. Backend menolak payload Base64 yang melampaui `7.100.000` karakter (`~5 MB`) **sebelum** melakukan _decoding_ ke memori, serta memverifikasi kesesuaian tanda tangan MIME biner (`finfo`) dan dimensi gambar (`getimagesize`).                                                                                                                                                                                                                                                               |
|   ✅   | **SKPL-NF-03** | **Keamanan Akses & Isolasi Data (RBAC)**       | 1. Pemisahan tegas antara pengguna `pelapor` (middleware `user`) dan administrator (middleware `admin`).<br>2. Pembatasan cakupan wilayah spasial (`getAllowedGeofenceNames()`) diterapkan di tingkat query database maupun otorisasi aksi mutasi data (`ReportController`, `GeofenceController`, `AdminController`, `DashboardController`).<br>3. Riwayat laporan pelapor diisolasi ketat menggunakan `reports.user_id === Auth::id()` dengan proteksi `HTTP 403` terhadap manipulasi parameter ID laporan.                                                                                                                                                                                                                    |
|   ✅   | **SKPL-NF-04** | **Keandalan Spasial & Anti-Manipulasi Lokasi** | 1. Validasi keberadaan pelapor di dalam zona kampus (`scope = 'UNTAN'`) tidak hanya mengandalkan pengecekan JavaScript di browser, melainkan diverifikasi ulang menggunakan algoritma _Point-in-Polygon_ di sisi server pada `PublicReportController@create`, `resolveLocation`, dan `store`.<br>2. Validasi radius pemungutan suara pada `PublicReportController@vote` dihitung ulang di sisi server menggunakan rumus _Haversine_ terhadap `reports.voting_radius`.                                                                                                                                                                                                                                                           |
|   ✅   | **SKPL-NF-05** | **Responsivitas Multi-Perangkat & Navigasi**   | 1. Seluruh halaman publik dan admin responsif pada perangkat seluler (`< 640px`), tablet, dan desktop, menggunakan `100dvh` dan `env(safe-area-inset-bottom)` pada modal kamera/peta.<br>2. Pustaka GIS pada modul Admin dimuat di `<head>` menggunakan atribut `data-navigate-once` sehingga navigasi antarhalaman Livewire (`wire:navigate`) berjalan mulus tanpa perlu memuat ulang (_refresh_) browser.                                                                                                                                                                                                                                                                                                                     |

---

## 7. Matriks Ketertelusuran Pengujian (_Verification & Traceability Matrix_)

Berikut adalah status penerapan berkas pengujian otomatis (_Automated Feature Tests_) berbasis **Pest / PHPUnit** pada direktori `tests/Feature/`:

| Status | File Pengujian Otomatis                                                                                                                                                     | Cakupan Kode SKPL yang Diverifikasi                                                                                                                                                                                                                                                                                                                                                                                                         |
| :----: | :-------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | :------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------ |
|   ✅   | [`tests/Feature/ReportWorkflowTest.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/tests/Feature/ReportWorkflowTest.php)                             | `SKPL-F-01`, `SKPL-F-02`, `SKPL-F-03`, `SKPL-F-04`, `SKPL-F-05`, `SKPL-F-06`, `SKPL-F-11`, `SKPL-F-12`, `SKPL-F-13`, `SKPL-F-14`, `SKPL-F-16`, `SKPL-F-17` (Alur pelaporan, _Dual-Stage PIP_, `/api/geo/resolve`, voting Haversine & anti-duplikasi, RBAC cakupan wilayah admin, siklus status laporan, dan manajemen poligon 4 layer). _(Catatan: 1 asersi batas akurasi lama `185m > 100m` belum diselaraskan dengan batas baru `200m`)_. |
|   ✅   | [`tests/Feature/UserHistoryAndSettingsTest.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/tests/Feature/UserHistoryAndSettingsTest.php)             | `SKPL-F-07`, `SKPL-F-08`, `SKPL-NF-03` (Kepemilikan riwayat berbasis `user_id`, proteksi `403` terhadap manipulasi URL/ID riwayat pengguna lain, pengaturan profil & password pelapor, serta pemisahan middleware `user` vs `admin`).                                                                                                                                                                                                       |
|   ✅   | [`tests/Feature/ReportSeverityTest.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/tests/Feature/ReportSeverityTest.php)                             | `SKPL-F-04`, `SKPL-F-11`, `SKPL-F-12`, `SKPL-F-13` (Pemilihan tingkat dampak `ringan`/`sedang`/`darurat`, penyimpanan `verified_severity_level` oleh Admin tanpa menimpa penilaian awal pelapor, pencatatan `ActivityLog`, dan kompatibilitas data laporan lama).                                                                                                                                                                           |
|   ✅   | [`tests/Feature/PhotoCompressionOptimizationTest.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/tests/Feature/PhotoCompressionOptimizationTest.php) | `SKPL-F-04`, `SKPL-F-06`, `SKPL-NF-02` (Kompresi foto sisi klien `window.LaporPhotoCompressor`, pengiriman `Blob` via `FormData` pada voting, validasi ukuran Base64 sebelum decode, serta pemeriksaan tanda tangan MIME biner JPEG/PNG/WebP di backend).                                                                                                                                                                                   |
|   ✅   | [`tests/Feature/NativePwaTest.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/tests/Feature/NativePwaTest.php)                                       | `SKPL-F-09`, `SKPL-NF-05` (Ketersediaan `manifest.webmanifest`, ikon PWA, konfigurasi strategi caching `/sw.js`, dan halaman `/offline` bebas CSRF/data sesi).                                                                                                                                                                                                                                                                              |
|   ⏳   | `tests/Feature/AdminManagementTest.php` _(Belum dibuat sebagai file terpisah)_                                                                                              | Fitur `SKPL-F-18` & `SKPL-NF-03` **sudah diterapkan** pada `AdminController` dan `UserPolicy` (serta sebagian diuji di `ReportWorkflowTest.php`), namun file pengujian terpisah `AdminManagementTest.php` belum tersedia di `tests/Feature/`.                                                                                                                                                                                               |
