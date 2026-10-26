# GEMINI.md — Instruksi Permanen Agen AI

Dokumen ini berisi aturan wajib dan panduan kerja permanen bagi setiap AI Agent / asisten pengkodean yang bekerja pada repositori **WebGIS Pelaporan Kerusakan Fasilitas Kampus (LaporUNTAN)**.

---

## 1. Kewajiban Membaca Dokumentasi Sebelum Mengubah Kode

Sebelum merancang solusi, membuat file baru, atau memodifikasi kode yang ada, agen **WAJIB** memeriksa dokumentasi acuan berikut:

1. [`docs/PROJECT_STATUS.md`](./docs/PROJECT_STATUS.md) — Pahami fitur mana yang sudah berjalan, fitur parsial, dan daftar *bug* yang sudah teridentifikasi agar tidak membuat asumsi keliru.
2. [`docs/UI_UX_GUIDELINE.md`](./docs/UI_UX_GUIDELINE.md) — Patuhi aturan desain visual, palet warna, tipografi, ketebalan garis (*border*), dan bayangan bergeser (*offset shadow*).
3. [`docs/DATABASE.md`](./docs/DATABASE.md) — Periksa skema tabel aktual di `database/database.sqlite`, relasi antarmodel, serta ketidaksesuaian skema yang tercatat.
4. [`docs/FEATURES_AND_FLOWS.md`](./docs/FEATURES_AND_FLOWS.md) — Pahami alur bisnis pelaporan, validasi partisipatif, siklus status laporan, dan pembatasan hak akses (*scope*) admin.
5. [`docs/ROADMAP.md`](./docs/ROADMAP.md) — Ikuti urutan prioritas perbaikan dan pengembangan yang telah disepakati.

---

## 2. Aturan Konsistensi UI/UX (60% Modern Formal + 40% Controlled Comic)

Proyek ini memiliki identitas visual khusus yang menggabungkan kerapian fungsional **Modern Formal (60%)** dengan ketegasan garis dan bayangan bergeser bergaya **Komik Terkontrol / Neo-Brutalist (40%)**:

- **Dilarang Mengganti Identitas Visual**: Jangan mengubah halaman menjadi bergaya *glassmorphism* berlebihan, warna neon mencolok, atau merombak tata letak yang sudah berjalan tanpa instruksi eksplisit.
- **Dilarang Memaksakan Dark Mode Otomatis**: Halaman publik/pelapor (`resources/views/lapor/*` dan `welcome.blade.php`) menggunakan latar terang (`bg-white` / `bg-neutral-50`) dengan kontras garis tegas. Jangan menyisipkan kelas `dark:` secara paksa yang merusak keterbacaan halaman publik.
- **Gunakan Pola Komponen yang Konsisten**:
  - Garis tepi tegas (`border-2 border-neutral-900` atau `border-2 border-neutral-400`).
  - Bayangan hitam/abu bergeser tanpa *blur* berlebih (`shadow-[4px_4px_0_#9ca3af]`, `shadow-[6px_6px_0_#9ca3af]`, atau `shadow-[4px_4px_0_#171717]`).
  - Efek tekan terukur pada tombol/kartu interaktif (`hover:translate-x-[2px] hover:translate-y-[2px]`).
  - Tipografi menggunakan `Instrument Sans` dengan judul berhuruf kapital tebal (`font-black uppercase tracking-tight`) pada modul publik dan hierarki bersih pada tabel/formulir data.
- **Komponen Peta (Leaflet)**: Pastikan kontainer peta memiliki `z-index` terkontrol (`z-0` atau `z-10`) agar tidak menutupi *navbar*, *modal*, atau *dropdown* navigasi. Jangan memuat ulang skrip CDN Leaflet/Alpine jika *layout* induk (`lapor/partials/head.blade.php`) sudah memuatnya.

---

## 3. Aturan Database & Keamanan

- **Database Aktual Adalah Sumber Kebenaran Utama**: Selalu rujuk struktur `database/database.sqlite` yang terdokumentasi di [`docs/DATABASE.md`](./docs/DATABASE.md).
- **Larangan Perintah Destruktif**:
  - **DILARANG KERAS** menjalankan `php artisan migrate:fresh`, `php artisan migrate:reset`, `php artisan db:wipe`, atau menghapus file `database/database.sqlite`.
  - **DILARANG** menghapus tabel, kolom, *migration*, atau *model* yang sudah ada tanpa persetujuan eksplisit dari pengguna.
  - Jika perlu menambah kolom atau tabel baru, selalu buat file *migration* inkremental baru yang aman terhadap data yang sudah ada.
- **Perlindungan Rahasia & Konfigurasi**:
  - Jangan mengubah `.env`, kredensial autentikasi, konfigurasi server, atau dependensi (`composer.json` / `package.json`) di luar kebutuhan tugas yang disetujui.
  - Jangan pernah menyalin kunci rahasia (`APP_KEY`, token, kredensial) ke dalam dokumentasi atau *commit*.

---

## 4. Aturan Hak Akses (RBAC) & Cakupan Spasial

Setiap perubahan pada fitur admin atau pengelolaan laporan harus menghormati pemisahan peran pada model [`User`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/app/Models/User.php):
- `super_admin` (BMN Pusat): Memiliki akses penuh ke seluruh wilayah kampus, pengelolaan *geofence* utama, manajemen admin, kategori, dan seluruh laporan.
- `admin_fakultas`: Hanya berhak melihat dan memoderasi laporan serta gedung yang berada di dalam cakupan fakultasnya (`faculty_id` beserta program studi di bawahnya).
- `admin_prodi`: Hanya berhak melihat dan memoderasi laporan serta gedung yang berada di dalam cakupan program studinya (`study_program_id`).
- **Pelapor / Publik**: Hanya berhak membuat laporan di dalam zona kampus, memberikan dukungan validasi (*vote*), dan memantau riwayat laporan.

---

## 5. Aturan Lingkup Kerja, Git, & Pengujian

1. **Hindari Perubahan di Luar Cakupan (*No Out-of-Scope Refactoring*)**:
   - Fokus hanya pada file dan fungsi yang berkaitan langsung dengan instruksi pengguna.
   - Jangan memformat ulang seluruh file yang tidak berkaitan atau mengubah logika yang sedang berjalan tanpa diminta.
2. **Keamanan Git**:
   - **DILARANG** menjalankan `git reset --hard`, `git clean -fd`, `git checkout -- .`, atau `git push --force`.
   - Jika terdapat perubahan lokal yang belum di-*commit* (seperti pada `resources/views/welcome.blade.php`), biarkan tetap utuh kecuali pengguna meminta secara spesifik untuk memodifikasinya.
3. **Verifikasi & Pengujian**:
   - Jangan menyimpulkan fitur selesai hanya karena tampilan tombolnya sudah ada. Pastikan rute (`routes/web.php`), metode *controller*, validasi request, penyimpanan database, dan umpan balik UI (*flash message* / respons JSON) terhubung dari ujung ke ujung (*end-to-end*).
   - Jalankan pemeriksaan sintaks (`php -l`), rute (`php artisan route:list`), atau pengujian (`php artisan test`) yang aman setelah melakukan perubahan kode.
   - Catatan Lingkungan Lokal: Ekstensi PHP `ext-intl` saat ini belum aktif pada CLI lokal, sehingga hindari penggunaan perintah yang bergantung pada `Illuminate\Support\Number::format()` (seperti `php artisan db:show`) kecuali ekstensi tersebut telah diaktifkan.
   - Setelah menyelesaikan perubahan fitur atau perbaikan *bug*, perbarui statusnya pada [`docs/PROJECT_STATUS.md`](./docs/PROJECT_STATUS.md) dan [`docs/ROADMAP.md`](./docs/ROADMAP.md).
