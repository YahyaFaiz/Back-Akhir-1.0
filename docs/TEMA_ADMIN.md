# Deskripsi Template Tema — Dashboard Admin (`LaporUNTAN`)

Dokumen ini menjelaskan spesifikasi dan struktur **template tema** untuk seluruh halaman **Dashboard Admin** (Super Admin BMN, Admin Fakultas, dan Admin Prodi) pada aplikasi **WebGIS Pelaporan Kerusakan Fasilitas Kampus (LaporUNTAN)**.

---

## 1. Cakupan Halaman

Template tema ini diterapkan pada:
- **Layout Utama Admin**: `resources/views/layouts/app.blade.php`
- **Partial & Navigasi Admin**:
  - `resources/views/partials/head.blade.php`
  - `resources/views/layouts/app/sidebar.blade.php`
  - `resources/views/layouts/app/header.blade.php`
- **Halaman Dashboard & Manajemen**:
  - `resources/views/dashboard.blade.php` & `dashboard2.blade.php`
  - `resources/views/laporanmasuk.blade.php`
  - `resources/views/pemetaanwilayah.blade.php`
  - `resources/views/kelolaketegori.blade.php`
  - `resources/views/kelolaadmin.blade.php`
  - `resources/views/rekapitulasi.blade.php`
  - `resources/views/rekapitulasi/print-rekap.blade.php` & `print-spk.blade.php`
- **Halaman Autentikasi & Pengaturan**: `resources/views/layouts/auth/*`, `resources/views/pages/auth/*`, `resources/views/pages/settings/*`

---

## 2. Konsep & Identitas Visual

Tema dashboard admin berbasis **Livewire Flux UI Starter Kit (SaaS Modern)**:
- **Karakter Visual**: Rapi, formal, berorientasi pada efisiensi pemrosesan data (tabel, filter, analitik, dan pemetaan spasial).
- **Mode Tampilan**: Mendukung **Light Mode** dan **Dark Mode** melalui `@fluxAppearance`. Nilai bawaan pada `resources/views/partials/head.blade.php` diinisialisasi ke `light` apabila `localStorage.getItem('flux.appearance')` belum disetel.
- **Perbedaan dari Tema Pelapor**: Berbeda dengan halaman publik yang menggunakan gaya *Controlled Comic* (garis 2px & bayangan bergeser), dashboard admin menggunakan garis tipis, sudut membulat (`rounded-xl` / `rounded-2xl`), dan bayangan lembut (`shadow-sm`).

---

## 3. Palet Warna

| Peran | Light Mode | Dark Mode | Penggunaan |
| :--- | :--- | :--- | :--- |
| **Latar Halaman** | `bg-white` / `bg-neutral-50` | `dark:bg-neutral-900` / `bg-zinc-900` | Latar dasar dashboard |
| **Latar Kartu / Panel** | `bg-white` | `dark:bg-neutral-800` / `dark:bg-zinc-900` | Kartu metrik, panel tabel, modal |
| **Garis Tepi (*Border*)** | `border-neutral-200` | `dark:border-neutral-700` | Pembatas kartu, tabel, input |
| **Aksen Utama** | `indigo-600` (`#4f46e5`) | `indigo-500` / `indigo-600` | Tombol aksi utama, indikator aktif |
| **Teks Utama** | `text-neutral-900` | `dark:text-white` | Judul halaman, angka statistik, nama item |
| **Teks Sekunder** | `text-neutral-500` / `600` | `dark:text-neutral-400` | Header tabel, label, keterangan waktu |

### Warna Semantik Aksi & Status
- **Setuju / Validasi / Selesai**: Emerald (`bg-emerald-600`, badge `bg-emerald-50 text-emerald-700 border-emerald-200`)
- **Menunggu / Pending**: Amber (`bg-amber-500`, badge `bg-amber-50 text-amber-800 border-amber-300`)
- **Diproses / Voting**: Blue (`bg-blue-600`, badge `bg-blue-50 text-blue-700 border-blue-200`)
- **Tolak / Hapus / Darurat**: Red (`bg-red-600`, badge `bg-red-50 text-red-700 border-red-200`)

---

## 4. Tipografi

- **Font Utama**: Dimuat melalui direktif `@fonts` di `partials/head.blade.php` (`Instrument Sans` sebagai `--font-sans` di `resources/css/app.css`).
- **Font Teknis**: `font-mono` untuk kode laporan, koordinat GPS, dan nomor SPK.
- **Skala & Gaya**:
  - Judul Halaman / Seksi: `text-lg font-bold text-neutral-900 dark:text-white`
  - Header Tabel: `text-[11px] font-bold uppercase tracking-wider text-neutral-500`
  - Teks Isi Tabel / Panel: `text-sm text-neutral-700 dark:text-neutral-200`

---

## 5. Pola Komponen Template

### A. Sidebar & Navigasi (`layouts/app/sidebar.blade.php`)
- Menggunakan komponen `<flux:sidebar>` yang responsif (*collapsible* pada layar seluler).
- Menggunakan navigasi SPA Livewire (`wire:navigate`) agar perpindahan halaman admin cepat tanpa memuat ulang pustaka GIS.

### B. Kartu & Metrik
- Radius membulat: `rounded-xl` atau `rounded-2xl`
- Border halus: `border border-neutral-200 dark:border-neutral-700`
- Bayangan lembut: `shadow-sm`
- Grid statistik: `grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4`

### C. Tombol Aksi
- Primer: `bg-indigo-600 hover:bg-indigo-700 text-white font-semibold rounded-lg px-4 py-2 text-xs shadow-sm transition`
- Semantik: `bg-emerald-600` (setuju/validasi) dan `bg-red-600` (tolak/hapus) dengan pola ukuran dan radius yang sama.

### D. Tabel Data & Modal
- **Tabel**: Dibungkus `overflow-x-auto`, header `bg-neutral-50 dark:bg-neutral-900/50`, pemisah baris `divide-y divide-neutral-200 dark:divide-neutral-700`, efek hover `hover:bg-neutral-50/70`.
- **Modal**: `fixed inset-0 z-50 flex items-center justify-center bg-black/60 backdrop-blur-xs p-4` dengan `x-cloak`.

### E. Pustaka GIS Global (`partials/head.blade.php`)
Seluruh pustaka peta admin dimuat **sekali** di `<head>` menggunakan atribut `data-navigate-once` agar kompatibel dengan `wire:navigate`:
- **Leaflet 1.9.4** (CSS & JS)
- **Leaflet MarkerCluster 1.5.3** (CSS & JS)
- **Leaflet Draw 1.0.4** (CSS & JS)
- **Leaflet Geoman Free 2.17.0** (CSS & JS)
- **Turf.js v6** (analisis spasial polygon/geofence)

---

## 6. Dukungan PWA & Cetak

- Menyertakan metadata PWA (`/manifest.webmanifest`, `theme-color: #171717`, `apple-mobile-web-app-title: LaporUNTAN`).
- Halaman cetak khusus tersedia pada `rekapitulasi/print-rekap.blade.php` dan `rekapitulasi/print-spk.blade.php` untuk kebutuhan arsip dan Surat Perintah Kerja (SPK).
