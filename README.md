# WebGIS Pelaporan Kerusakan Fasilitas Kampus (LaporUNTAN)

Aplikasi **WebGIS Pelaporan Kerusakan Fasilitas Kampus Universitas Tanjungpura (UNTAN)** berbasis *Location-Based Service (LBS)* dan **Validasi Partisipatif (*Crowdsourcing*)**. Sistem ini dirancang untuk memfasilitasi civitas akademika dalam melaporkan kerusakan fasilitas fisik kampus menggunakan bukti foto kamera langsung dan koordinat GPS, memvalidasi laporan secara kolektif dalam radius lokasi, serta membantu Admin BMN, Fakultas, dan Program Studi dalam mengelola tindak lanjut perbaikan hingga penerbitan Surat Perintah Kerja (SPK).

---

## Tujuan Proyek

1. **Pelaporan Berbasis Spasial (WebGIS & LBS)**: Memastikan setiap laporan kerusakan memiliki titik koordinat GPS akurat yang terverifikasi berada di dalam batas poligon *geofence* area kampus UNTAN.
2. **Validasi Partisipatif (*Crowdsourcing*)**: Mengurangi laporan palsu (*hoax*) atau duplikat melalui mekanisme dukungan (*upvote*/validasi) oleh pengguna lain yang berada di sekitar lokasi kerusakan.
3. **Desentralisasi Kewenangan (*Role-Based Spatial Scope*)**: Memisahkan cakupan pengelolaan laporan antara **Super Admin (BMN Pusat)**, **Admin Fakultas**, dan **Admin Program Studi** sesuai batas wilayah (*geofence*) dan struktur unit kerja.
4. **Transparansi & Pelacakan Status**: Menyediakan peta interaktif sebaran kerusakan serta *timeline* riwayat penanganan laporan dari tahap verifikasi hingga selesai diperbaiki.

---

## Teknologi yang Digunakan

| Lapisan | Teknologi & Versi Aktual | Keterangan |
| :--- | :--- | :--- |
| **Backend Framework** | PHP `^8.3`, Laravel `^13.17` | Kerangka kerja utama aplikasi (`laravel/framework`) |
| **Autentikasi & Keamanan** | Laravel Fortify `^1.37.2`, Spatie Passkeys `^1.2` | Login, registrasi, Two-Factor Authentication (2FA), & WebAuthn/Passkeys |
| **Komponen UI Reaktif** | Livewire `^4.1`, Livewire Flux `^2.13.1`, Blaze `^1.0` | Digunakan pada halaman autentikasi, pengaturan akun, dan kerangka *layout* Admin |
| **Frontend & Styling** | Tailwind CSS `^4.0.7` (`@tailwindcss/vite`), Alpine.js `v3` | Styling berbasis *utility-first* & interaktivitas halaman pelapor/admin |
| **Peta & Analisis Spasial** | Leaflet.js `1.9.4`, Leaflet Draw `1.0.4`, Turf.js `v6` | Visualisasi WebGIS, penggambaran poligon *geofence*/gedung, & analisis *point-in-polygon* |
| **Build Tooling** | Vite `^8.0.0`, Vite Plus (`vp` `0.3.0`) | Bundler aset CSS/JS modern |
| **Database** | SQLite (`database/database.sqlite`) | Penyimpanan data relasional & koordinat JSON poligon/titik |
| **Pengujian & Kualitas Kode** | Pest `^4.4`, PHPUnit `^12.5`, Laravel Pint `^1.27` | Pengujian otomatis dan *code style formatter* |

---

## Fitur Utama

### 1. Modul Publik & Pelapor (`lapor/*`)
- **Beranda & Peta Sebaran (`/`)**: Peta interaktif sebaran laporan kerusakan fasilitas kampus beserta statistik ringkas laporan masuk, diproses, dan selesai.
- **Buat Laporan Kerusakan (`/lapor`)**: Pengambilan foto bukti langsung dari kamera perangkat (*WebRTC MediaDevices*), penguncian koordinat GPS otomatis/manual dengan pemeriksaan batas poligon kampus (*Point-in-Polygon*), dan pemilihan kategori kerusakan.
- **Validasi Partisipatif (`/validasi`)**: Daftar dan peta laporan berstatus `Voting` yang memungkinkan pengguna di sekitar lokasi memberikan dukungan validasi beserta komentar dan bukti foto tambahan.
- **Riwayat & Lacak Status Laporan (`/riwayat`)**: Pelacakan progres laporan berdasarkan tahapan (`Menunggu`, `Voting`, `Perbaikan`, `Selesai`, `Ditolak`) dilengkapi *timeline* riwayat dan perbandingan foto sebelum/sesudah perbaikan (*Before/After*).

### 2. Modul Admin & BMN (`/dashboard`, dll.)
- **Dashboard Eksekutif (`/dashboard`)**: Ringkasan metrik laporan, peta pemantauan sebaran kerusakan, dan log aktivitas (*audit trail*). *(Catatan: saat ini sedang diarahkan sementara ke tampilan placeholder `dashboard2`, lihat `docs/PROJECT_STATUS.md`)*.
- **Moderasi Laporan Masuk (`/laporanmasuk`)**: Triage laporan baru (`Menunggu`) untuk dipublikasikan ke tahap `Voting`, di-*bypass* langsung ke tahap `Perbaikan`, atau `Ditolak`, serta pembaruan status pengerjaan BMN beserta unggah foto selesai (*After*) dan nomor SPK.
- **Pemetaan Wilayah / Geofencing (`/pemetaanwilayah`)**: Pengelolaan poligon batas kampus (`batas_kampus`), area fakultas/prodi (`fakultas`), dan area eksklusif (`eksklusif`) menggunakan *Leaflet Draw*.
- **Manajemen Data Gedung (`/keloladatagedung`)**: Pengelolaan data gedung beserta koordinat poligon bangunan dan keterkaitannya dengan wilayah *geofence*.
- **Manajemen Kategori & Grup (`/kelolaketegori`)**: Pengelolaan kelompok kategori (*Category Group*) dan kategori kerusakan berserta bobot nilai, ikon, dan warna penanda.
- **Manajemen Admin & Hak Akses (`/kelolaadmin`)**: Pengelolaan akun `super_admin`, `admin_fakultas`, dan `admin_prodi` beserta penugasan cakupan wilayah (*scope* Fakultas / Program Studi) dan log aktivitas keamanan.
- **Rekapitulasi & Cetak SPK (`/rekapitulasi`)**: Filter laporan selesai/perbaikan dan pratinjau cetak dokumen Surat Perintah Kerja (SPK) BMN.

---

## Prasyarat Lingkungan (*Prerequisites*)

Pastikan perangkat pengembangan memiliki:
- **PHP >= 8.3** dengan ekstensi berikut aktif di `php.ini`:
  - `pdo_sqlite` & `sqlite3` (wajib untuk database SQLite)
  - `gd` atau `imagick` (untuk pengolahan foto Base64/unggah file)
  - `intl` *(disarankan diaktifkan agar perintah Artisan seperti `php artisan db:show` berjalan tanpa galat `Number::format`)*
  - `mbstring`, `openssl`, `xml`, `curl`, `fileinfo`
- **Composer** `>= 2.x`
- **Node.js** `>= 20.x` & **npm**

---

## Cara Instalasi & Konfigurasi

1. **Salin Repositori & Masuk ke Direktori Proyek**
   ```bash
   git clone <url-repositori>
   cd Back-Akhir-feature-updateaja_v1.6
   ```

2. **Instal Dependensi PHP & Node.js**
   ```bash
   composer install
   npm install
   ```

3. **Konfigurasi File Lingkungan (`.env`)**
   Salin `.env.example` menjadi `.env` (jika belum ada) dan buat *application key*:
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
   Pastikan konfigurasi database di `.env` mengarah ke SQLite:
   ```env
   DB_CONNECTION=sqlite
   ```

4. **Siapkan Database & Symbolic Link Penyimpanan**
   > **PERINGATAN**: Jika file `database/database.sqlite` sudah berisi data pengembangan yang aktif, **jangan** jalankan `migrate:fresh` atau `db:wipe`. Cukup jalankan migrasi yang belum teraplikasi:
   ```bash
   php artisan migrate
   php artisan storage:link
   ```
   *(Opsional)* Jika menyiapkan database baru dari awal (kosong), jalankan *seeder* data master:
   ```bash
   php artisan db:seed
   php artisan db:seed --class=GeofenceSeeder
   ```

---

## Cara Menjalankan Aplikasi

### Mode Pengembangan Terpadu (Disarankan)
Menjalankan server Laravel, *queue listener*, dan Vite secara bersamaan:
```bash
composer run dev
```

### Mode Manual (Terpisah)
Terminal 1 — Jalankan server backend Laravel:
```bash
php artisan serve
```
Terminal 2 — Jalankan *bundler* frontend Vite:
```bash
npm run dev
```
Akses aplikasi melalui peramban di `http://localhost:8000` atau `http://127.0.0.1:8000`.

---

## Informasi Database & Dokumentasi Lanjutan

Database utama menggunakan SQLite yang tersimpan pada `database/database.sqlite` dengan **18 tabel** (9 tabel domain utama: `users`, `faculties`, `study_programs`, `geofences`, `gedungs`, `category_groups`, `categories`, `reports`, `activity_logs`, serta 9 tabel sistem/autentikasi Laravel & Passkeys).

Untuk dokumentasi teknis lengkap hasil audit proyek, silakan merujuk ke direktori `docs/`:
- [`GEMINI.md`](./GEMINI.md) — Instruksi permanen dan aturan kerja untuk agen AI.
- [`docs/PROJECT_STATUS.md`](./docs/PROJECT_STATUS.md) — Status fitur aktual, daftar bug terverifikasi, dan temuan audit teknis.
- [`docs/UI_UX_GUIDELINE.md`](./docs/UI_UX_GUIDELINE.md) — Pedoman desain UI/UX (60% Modern Formal + 40% Controlled Comic/Neo-Brutalist).
- [`docs/DATABASE.md`](./docs/DATABASE.md) — Dokumentasi skema database aktual, relasi, migrasi, model, dan catatan ketidaksesuaian.
- [`docs/FEATURES_AND_FLOWS.md`](./docs/FEATURES_AND_FLOWS.md) — Dokumentasi alur pengguna, alur admin, RBAC, dan siklus hidup status laporan.
- [`docs/ROADMAP.md`](./docs/ROADMAP.md) — Rencana pengembangan bertahap berdasarkan prioritas hasil audit.
