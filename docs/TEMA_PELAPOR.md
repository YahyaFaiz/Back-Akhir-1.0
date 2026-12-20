# Deskripsi Template Tema — Sisi Pelapor & Publik (`LaporUNTAN`)

Dokumen ini menjelaskan spesifikasi dan struktur **template tema** untuk seluruh halaman yang dapat diakses oleh **pelapor / masyarakat kampus (publik)** pada aplikasi **WebGIS Pelaporan Kerusakan Fasilitas Kampus (LaporUNTAN)**.

---

## 1. Cakupan Halaman

Template tema ini diterapkan pada:
- **Beranda Publik**: `resources/views/welcome.blade.php`
- **Layout Utama Pelapor**: `resources/views/lapor/layouts/app.blade.php`
- **Partial Pelapor**: `resources/views/lapor/partials/head.blade.php`, `navbar.blade.php`, `mapLeaflet.blade.php`, `photoCompressor.blade.php`
- **Halaman Transaksi Pelapor**:
  - `resources/views/lapor/pages/buatLaporan.blade.php` (`/lapor`)
  - `resources/views/lapor/pages/validasi.blade.php` (`/validasi`)
  - `resources/views/lapor/pages/riwayatStatusLaporan.blade.php` (`/riwayat-laporan`)
  - `resources/views/lapor/pages/settings.blade.php`

---

## 2. Konsep & Identitas Visual

Tema sisi pelapor mengusung gaya **60% Modern Formal + 40% Controlled Comic (Neo-Brutalist)**:
- **60% Modern Formal**: Tata letak bersih, grid responsif yang rapi, hierarki informasi jelas, formulir terstruktur, dan tipografi profesional.
- **40% Controlled Comic / Neo-Brutalist**: Garis tepi tegas (*solid border* 2px), bayangan bergeser tanpa *blur* (*hard offset shadow*), sudut kotak/minimal, serta label (*badge*) berhuruf kapital tebal.
- **Mode Warna**: Selalu menggunakan **Light Mode** (`bg-white` / `bg-neutral-50`). Tidak menggunakan *dark mode* otomatis agar kontras dan keterbacaan di luar ruangan (saat melapor lewat ponsel) tetap maksimal.

---

## 3. Palet Warna

| Peran | Kelas Tailwind / Hex | Penggunaan |
| :--- | :--- | :--- |
| **Latar Utama** | `bg-white` (`#ffffff`) | Latar dasar seluruh halaman pelapor |
| **Latar Sekunder** | `bg-neutral-50` (`#fafafa`), `bg-neutral-100` (`#f5f5f5`) | Area filter, header kartu/modal, seksi pemisah |
| **Teks & Aksi Primer** | `text-neutral-900` (`#171717`), `bg-black` (`#000000`) | Judul, tombol utama, menu aktif, garis tegas |
| **Teks Sekunder** | `text-neutral-600` (`#525252`), `text-neutral-500` (`#737373`) | Deskripsi, subjudul, timestamp, metadata |
| **Garis Tepi (*Border*)** | `border-neutral-400` (`#a3a3a3`), `border-neutral-900` (`#171717`) | Bingkai kartu, input, tombol, kontainer peta |
| **Bayangan Bergeser** | `#9ca3af` / `#171717` | `shadow-[4px_4px_0_#9ca3af]`, `shadow-[6px_6px_0_#171717]` |

### Aksen Khusus Beranda (`welcome.blade.php`)
- Efek pendaran latar `.welcome-ambient` berupa gradasi radial biru lembut (`rgba(0, 122, 204, 0.22)` & `rgba(64, 169, 255, 0.16)`) dengan `blur(28px–34px)` hanya pada area hero/peta beranda.

### Warna Semantik Status Laporan
| Status | Warna | Kelas Badge |
| :--- | :--- | :--- |
| **Menunggu / Pending** | Amber (`#f59e0b`) | `bg-amber-50 text-amber-800 border-amber-300` |
| **Voting / Validasi Publik** | Biru (`#2563eb`) / Hijau (`#22c55e`) | `bg-blue-50 text-blue-700` atau `bg-emerald-50 text-emerald-700` |
| **Perbaikan / Diproses** | Biru / Indigo (`#4f46e5`) | `bg-blue-50 text-blue-700 border-blue-200` |
| **Selesai** | Hijau (`#059669`) | `bg-emerald-50 text-emerald-700 border-emerald-200` |
| **Ditolak / Darurat** | Merah (`#ef4444`) | `bg-red-50 text-red-700 border-red-200` |

---

## 4. Tipografi

- **Font Utama**: `Instrument Sans` (400, 500, 600, 700) dimuat melalui Bunny Fonts pada `lapor/partials/head.blade.php`.
- **Font Teknis**: `font-mono` untuk kode laporan (`LPR-YYYYMMDD-XXXX`), koordinat GPS, dan nomor SPK.
- **Skala & Gaya**:
  - Judul Halaman / Hero: `text-2xl sm:text-3xl lg:text-4xl font-black uppercase tracking-tight text-neutral-900`
  - Judul Kartu / Seksi: `text-base sm:text-lg font-black uppercase tracking-wide text-neutral-900`
  - Label Input & Badge: `text-[11px] sm:text-xs font-extrabold uppercase tracking-wider`
  - Teks Isi: `text-sm font-medium leading-relaxed text-neutral-600`

---

## 5. Pola Komponen Template

### A. Navigasi (`lapor/partials/navbar.blade.php`)
- `sticky top-0 z-50 bg-white border-b-2 border-neutral-300`
- Tautan aktif menggunakan `bg-black text-white shadow-[3px_3px_0_#9ca3af]`
- Responsif dengan menu *drawer* untuk layar seluler.

### B. Kartu (*Card*)
- **Kartu Standar**: `bg-white border-2 border-neutral-400 shadow-[4px_4px_0_#9ca3af] p-5`
- **Kartu Sorotan / Utama / Modal**: `bg-white border-2 border-neutral-900 shadow-[6px_6px_0_#171717] p-5`

### C. Tombol (*Button*)
- **Primer**:
  `bg-neutral-900 text-white border-2 border-neutral-900 px-5 py-2.5 text-xs font-black uppercase tracking-wider shadow-[4px_4px_0_#9ca3af] hover:bg-neutral-800 hover:translate-x-[2px] hover:translate-y-[2px] hover:shadow-[2px_2px_0_#9ca3af] transition-all`
- **Sekunder**:
  `bg-white text-neutral-900 border-2 border-neutral-400 px-4 py-2 text-xs font-extrabold uppercase tracking-wider shadow-[3px_3px_0_#9ca3af] hover:border-neutral-900 hover:bg-neutral-50 transition-all`

### D. Formulir & Input
- Input / Select / Textarea:
  `w-full border-2 border-neutral-400 bg-white px-3.5 py-2.5 text-sm font-medium text-neutral-900 focus:border-neutral-900 focus:outline-none`
- Label: `block text-xs font-black uppercase tracking-wider text-neutral-700 mb-1.5`
- Pesan Error: `border-2 border-red-600 bg-red-50 text-red-700 text-xs font-bold p-3`

### E. Peta WebGIS (Leaflet)
- Dimuat terpusat melalui `lapor/partials/mapLeaflet.blade.php` bersama `photoCompressor.blade.php` dan **Alpine.js 3**.
- Kontainer peta menggunakan `relative z-0` atau `z-10` agar tidak menutupi *navbar* atau *modal* (`z-50`).
- Pada beranda (`welcome.blade.php`), peta diberi filter `grayscale(100%) contrast(105%)` agar *marker* status lebih menonjol.
- Pada halaman transaksi (`/lapor`, `/validasi`), peta menampilkan warna asli OpenStreetMap untuk memudahkan identifikasi gedung dan jalan.

---

## 6. Tata Letak & Responsivitas

- **Kontainer Utama**: `max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8`
- **Grid Utama**: `grid-cols-1 lg:grid-cols-12 gap-6` (formulir/daftar di kiri, peta/detail di kanan)
- **Mobile-First**: Pada layar `< 640px`, seluruh elemen menumpuk vertikal (`grid-cols-1`) dengan tinggi tombol sentuh minimal `40px–44px` (`py-2.5` / `py-3`).
- **Aset Frontend**: Menggunakan Vite (`resources/css/app.css`, `resources/js/app.js`), PWA manifest (`/manifest.webmanifest`), dan `theme-color: #171717`.
