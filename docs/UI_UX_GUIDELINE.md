# Pedoman Desain UI/UX (`UI_UX_GUIDELINE.md`)

Dokumen ini mendokumentasikan karakter visual aktual dari proyek **WebGIS Pelaporan Kerusakan Fasilitas Kampus (LaporUNTAN)** sekaligus menetapkan pedoman desain terpadu agar pengembangan berikutnya tidak menciptakan tampilan yang bertentangan dengan halaman yang sudah ada.

---

## 1. Filosofi & Arah Visual Proyek

Arah desain proyek ini mengusung komposisi **60% Modern Formal + 40% Gaya Komik Terkontrol (*Controlled Comic / Neo-Brutalist*)**:

- **60% Modern Formal**: Tata letak terstruktur, hierarki informasi yang jelas, tabel data yang mudah dipindai, formulir bersih, serta penggunaan tipografi *sans-serif* profesional (`Instrument Sans`).
- **40% Gaya Komik Terkontrol (*Neo-Brutalist*)**: Penggunaan garis tepi tegas (*solid borders*), bayangan hitam/abu bergeser tanpa *blur* (*hard offset shadows*), sudut komponen kotak atau membulat minimal, label (*badge*) berhuruf kapital tebal (`font-black uppercase`), serta aksen *halftone* atau pendaran cahaya (*ambient glow*) yang sangat terukur.
- **Prinsip Utama**:
  - Bersih, tegas, profesional, dan mudah digunakan di lapangan (baik melalui ponsel maupun desktop).
  - **Hindari** warna neon mencolok, dekorasi berlebihan yang mengganggu peta/formulir, efek *glassmorphism* ekstrem, dan perubahan ke *dark mode* secara paksa pada halaman publik.

---

## 2. Audit Kondisi Visual Saat Ini (Dua Karakter Halaman)

Berdasarkan pemeriksaan kode tampilan (`resources/views/`), saat ini terdapat **dua kelompok gaya visual** di dalam aplikasi:

### A. Modul Publik, Pelapor, & Auth (`welcome.blade.php`, `resources/views/lapor/*`, `resources/views/layouts/auth/simple.blade.php`)
Menerapkan arah desain **60% Modern Formal + 40% Controlled Comic** versi **Borderless + Hard Offset Shadow** (hasil pembaruan audit desain halaman pelapor):
- **Latar Utama**: Putih bersih (`bg-white`) dan abu sangat muda (`bg-neutral-50` / `bg-neutral-100`).
- **Garis & Bayangan (Diperbarui)**: Garis luar (`border-2`) pada *card*, panel, modal, dan tombol utama telah dihapus pada [`welcome.blade.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/resources/views/welcome.blade.php), [`validasi.blade.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/resources/views/lapor/pages/validasi.blade.php), [`buatLaporan.blade.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/resources/views/lapor/pages/buatLaporan.blade.php), [`riwayatStatusLaporan.blade.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/resources/views/lapor/pages/riwayatStatusLaporan.blade.php), [`settings.blade.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/resources/views/lapor/pages/settings.blade.php), serta layout auth ([`simple.blade.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/resources/views/layouts/auth/simple.blade.php), [`login.blade.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/resources/views/pages/auth/login.blade.php), [`register.blade.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/resources/views/pages/auth/register.blade.php)). **Bayangan bergeser (`shadow-[4px_4px_0_#9ca3af]`, `shadow-[3px_3px_0_#9ca3af]`, hingga `shadow-[6px_6px_0_#171717]` / `shadow-[8px_8px_0_#171717]`) tetap dipertahankan** sebagai penegas hierarki visual.
- **Interaksi**: Efek tekan bergeser `hover:translate-x-[2px] hover:translate-y-[2px]` atau `hover:-translate-y-0.5`.
- **Elemen Khusus**: Pada `welcome.blade.php`, terdapat animasi latar `.welcome-ambient` (gradasi radial biru lembut) di belakang kartu hero & peta, serta filter peta `grayscale(100%) contrast(1.1)` pada peta beranda.

### B. Modul Admin, Auth, & Pengaturan (`layouts/app/*`, `dashboard.blade.php`, `laporanmasuk.blade.php`, dll.)
Masih menggunakan bawaan **Livewire Flux UI Starter Kit (SaaS Modern)**:
- **Tema Dasar**: Tag `<html class="dark">` aktif secara bawaan pada `resources/views/partials/head.blade.php` dengan latar `dark:bg-neutral-900` / `bg-zinc-900`.
- **Bentuk Komponen**: Kartu membulat `rounded-xl` atau `rounded-2xl`, garis tipis `border border-neutral-200 dark:border-neutral-700`, bayangan lembut `shadow-sm`, dan warna aksen utama `indigo-600` (`#4f46e5`).

> **Aturan Konsistensi**: Jangan mencampuradukkan kedua gaya secara acak dalam satu halaman. Modul Publik/Pelapor wajib mempertahankan gaya *Controlled Comic* terang (`light`), sedangkan Modul Admin tetap menjaga konsistensi tata letak dasbor formalnya sambil menyelaraskan palet warna status dan komponen peta secara bertahap (lihat Bagian 8).

---

## 3. Palet Warna Aktual & Standar Penggunaan

### A. Warna Dasar & Netral (Modul Publik)
| Peran | Kelas Tailwind / Nilai CSS | Penggunaan Aktual |
| :--- | :--- | :--- |
| **Latar Halaman Utama** | `bg-white` (`#ffffff`) | Latar dasar seluruh halaman `lapor/*` dan `welcome` |
| **Latar Sekunder / Seksi** | `bg-neutral-50` (`#fafafa`), `bg-neutral-100` (`#f5f5f5`) | Latar kartu filter, *header* tabel/modal, dan bagian dalam kartu |
| **Teks & Aksen Utama** | `text-neutral-900` (`#171717`), `bg-black` (`#000000`) | Judul utama, tombol aksi primer, *badge* utama, dan garis tegas |
| **Teks Sekunder** | `text-neutral-600` (`#525252`), `text-neutral-500` (`#737373`) | Deskripsi, subjudul, label metadata, dan keterangan waktu |
| **Garis Tepi (*Border*)** | `border-neutral-400` (`#a3a3a3`), `border-neutral-900` (`#171717`) | Bingkai kartu (`border-2`), tombol, input formulir, dan kontainer peta |
| **Bayangan Bergeser** | `#9ca3af` (`neutral-400`), `#171717` (`neutral-900`) | `shadow-[4px_4px_0_#9ca3af]`, `shadow-[6px_6px_0_#9ca3af]`, `shadow-[4px_4px_0_#171717]` |

### B. Gradasi & Aksen Latar Aktual (`welcome.blade.php`)
Pada halaman beranda terdapat efek pendaran radial (`.welcome-ambient`):
- **Lingkaran Utama (`::before`)**: `radial-gradient(circle, rgba(0, 122, 204, 0.22) 0%, rgba(0, 122, 204, 0.10) 35%, rgba(64, 169, 255, 0.05) 58%, rgba(255, 255, 255, 0) 76%)` dengan `filter: blur(28px)`.
- **Lingkaran Sekunder (`::after`)**: `radial-gradient(circle, rgba(64, 169, 255, 0.16) 0%, rgba(0, 122, 204, 0.08) 42%, rgba(255, 255, 255, 0) 74%)` dengan `filter: blur(34px)`.
- **Aturan**: Efek *ambient* hanya boleh digunakan secara terbatas sebagai aksen latar belakang seksi *hero* atau sorotan utama, tidak boleh mengganggu keterbacaan teks atau kontrol peta.

### C. Warna Semantik Status Laporan & Geofence
| Status / Kondisi | Warna Utama (Hex / Tailwind) | Latar Badge (`Light`) | Penggunaan |
| :--- | :--- | :--- | :--- |
| **Menunggu / Pending** | Amber (`#f59e0b` / `amber-500`) | `bg-amber-50 text-amber-800 border-amber-300` | Laporan baru masuk, menunggu moderasi admin |
| **Voting / Validasi Publik** | Biru / Hijau (`#2563eb` / `#22c55e`) | `bg-blue-50 text-blue-700` atau `bg-emerald-50 text-emerald-700` | Laporan sedang mengumpulkan dukungan publik |
| **Perbaikan / Diproses BMN** | Biru / Indigo (`#3b82f6` / `indigo-600`) | `bg-blue-50 text-blue-700 border-blue-200` | Sedang ditangani tim teknis / SPK terbit |
| **Selesai** | Hijau (`#059669` / `emerald-600`) | `bg-emerald-50 text-emerald-700 border-emerald-200` | Perbaikan tuntas beserta bukti foto *After* |
| **Ditolak / Darurat** | Merah (`#ef4444` / `red-600`) | `bg-red-50 text-red-700 border-red-200` | Laporan tidak valid/duplikat atau zona terlarang (`eksklusif`) |

---

## 4. Tipografi

- **Jenis Huruf Utama**: `Instrument Sans` (dimuat dari Bunny Fonts: variasi `400`, `500`, `600`, `700`), didefinisikan pada `--font-sans` di [`resources/css/app.css`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/resources/css/app.css).
- **Jenis Huruf Monospace**: `ui-monospace` / `font-mono` — wajib digunakan untuk **Kode Laporan** (`LPR-YYYYMMDD-XXXX`), **Nomor SPK**, dan **Koordinat GPS (`lat, lng`)**.
- **Hierarki Ukuran & Ketebalan**:
  - **Judul Halaman / Hero**: `text-2xl sm:text-3xl lg:text-4xl font-black uppercase tracking-tight text-neutral-900`.
  - **Judul Seksi / Kartu**: `text-base sm:text-lg font-black uppercase tracking-wide text-neutral-900` (Publik) atau `text-lg font-bold text-neutral-900 dark:text-white` (Admin).
  - **Label Formulir & Badge**: `text-[11px] sm:text-xs font-extrabold uppercase tracking-wider`.
  - **Teks Isi (*Body*)**: `text-sm font-medium leading-relaxed text-neutral-600`.

---

## 5. Ukuran, Jarak (*Spacing*), & Tata Letak

- **Kontainer Halaman Publik**: `max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8`.
- **Grid Responsif**:
  - Tata letak 2 kolom utama (formulir/daftar di kiri, peta/detail di kanan): `grid grid-cols-1 lg:grid-cols-12 gap-6`.
  - Kartu metrik/statistik: `grid grid-cols-1 sm:grid-cols-3 gap-4` (Publik) atau `grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4` (Admin).
- **Padding Dalam Kartu**: `p-4 sm:p-6`.
- **Radius Sudut (*Border Radius*)**:
  - Modul Publik: Sudut tegas/kotak (`rounded-none`) atau membulat sangat kecil (`rounded-sm` / `rounded-md`) untuk memperkuat kesan komik/teknis yang tegas.
  - Modul Admin: `rounded-xl` (kartu utama) dan `rounded-lg` (tombol & input).

---

## 6. Spesifikasi Komponen UI

### A. Kartu (*Cards*)
- **Gaya Publik (*Controlled Comic*)**:
  ```html
  <div class="bg-white border-2 border-neutral-400 shadow-[4px_4px_0_#9ca3af] p-5">
      <!-- Konten Kartu -->
  </div>
  ```
  Untuk kartu sorotan utama (seperti modal atau kartu *hero*), gunakan `border-2 border-neutral-900 shadow-[6px_6px_0_#171717]`.

### B. Tombol (*Buttons*)
- **Tombol Primer (Publik)**:
  `bg-neutral-900 text-white border-2 border-neutral-900 px-5 py-2.5 text-xs font-black uppercase tracking-wider shadow-[4px_4px_0_#9ca3af] hover:bg-neutral-800 hover:translate-x-[2px] hover:translate-y-[2px] hover:shadow-[2px_2px_0_#9ca3af] transition-all`
- **Tombol Sekunder / Outline (Publik)**:
  `bg-white text-neutral-900 border-2 border-neutral-400 px-4 py-2 text-xs font-extrabold uppercase tracking-wider shadow-[3px_3px_0_#9ca3af] hover:border-neutral-900 hover:bg-neutral-50 transition-all`
- **Tombol Aksi Admin**:
  Menggunakan `bg-indigo-600 hover:bg-indigo-700 text-white font-semibold rounded-lg px-4 py-2 text-xs shadow-sm transition` (atau warna semantik `bg-emerald-600` untuk setuju/validasi, `bg-red-600` untuk tolak/hapus).

### C. Formulir & Input
- Input teks, `select`, dan `textarea` pada halaman publik menggunakan:
  `w-full border-2 border-neutral-400 bg-white px-3.5 py-2.5 text-sm font-medium text-neutral-900 focus:border-neutral-900 focus:outline-none`
- Setiap input wajib memiliki `<label class="block text-xs font-black uppercase tracking-wider text-neutral-700 mb-1.5">`.
- Pesan kesalahan validasi ditampilkan tepat di bawah input atau sebagai kotak peringatan di atas formulir dengan `border-2 border-red-600 bg-red-50 text-red-700 text-xs font-bold p-3`.

### D. Tabel Data & Modal
- **Tabel Admin**: Pembungkus `overflow-x-auto`, header `bg-neutral-50 dark:bg-neutral-900/50 text-[11px] font-bold uppercase tracking-wider text-neutral-500`, baris dengan `divide-y divide-neutral-200 dark:divide-neutral-700` dan `hover:bg-neutral-50/70`.
- **Modal**: Menggunakan `fixed inset-0 z-50 flex items-center justify-center bg-black/60 backdrop-blur-xs p-4` dengan atribut `x-cloak` agar tidak berkedip saat halaman dimuat.

### E. Navigasi (Navbar Publik & Sidebar Admin)
- **Navbar Publik (`lapor/partials/navbar.blade.php`)**: `sticky top-0 z-50 bg-white border-b-2 border-neutral-300`. Tautan aktif ditandai dengan latar hitam `bg-black text-white shadow-[3px_3px_0_#9ca3af]`.
- **Sidebar Admin (`layouts/app/sidebar.blade.php`)**: Berbasis `<flux:sidebar>` yang responsif (*collapsible* di layar seluler).

### F. Komponen Peta (Leaflet WebGIS)
- **Z-Index**: Kontainer peta wajib diberikan `relative z-0` atau `z-10` agar *control zoom* dan *tile* Leaflet tidak menutupi *navbar* (`z-50`) maupun *modal* (`z-50`).
- **Tile Layer**: Menggunakan OpenStreetMap standar (`https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png`). Pada beranda (`welcome.blade.php`), diterapkan filter CSS abu-abu terkontrol agar *marker* berwarna tampil menonjol, sedangkan pada halaman transaksi (`/lapor`, `/validasi`, `/pemetaanwilayah`, `/keloladatagedung`) menggunakan warna peta asli agar pengguna mudah mengenali atap gedung dan jalan kampus.
- **Ukuran Kontainer**: Tinggi eksplisit wajib ditentukan (`h-[320px] sm:h-[420px]` atau `h-[500px]`) dan memanggil `map.invalidateSize()` ketika peta berada di dalam *tab* atau *modal* Alpine.js (`$nextTick`).

---

## 7. Aturan Tampilan Responsif & Animasi

1. **Mobile-First untuk Pelaporan Lapangan**:
   - Halaman `/lapor` dan `/validasi` paling sering diakses menggunakan ponsel di lokasi kerusakan.
   - Tombol kamera, pengunci GPS, dan tombol kirim harus memiliki tinggi sentuh minimal `40px–44px` (`py-2.5` atau `py-3`).
   - Pada layar `< 640px` (`sm`), susunan kartu dan peta ditumpuk vertikal (`grid-cols-1`) tanpa ada elemen yang meluber secara horizontal (`overflow-x-hidden`).
2. **Animasi Terukur**:
   - Gunakan transisi cepat (`transition-all duration-150` atau `duration-200`).
   - Gunakan `animate-pulse` hanya untuk indikator status langsung (*live indicator dot* atau pemindaian GPS).

---

## 8. Status & Rekomendasi Perbaikan Konsistensi UI/UX (Audit Terbaru — Desember 2026)

### A. Sudah Diterapkan pada Halaman Pelapor & Auth
1. **Gaya *Borderless Card & Button* dengan *Hard Offset Shadow* Utuh**:
   - Seluruh garis luar (`border-2`) pada *card*, panel, modal, dan tombol utama telah dihapus pada [`welcome.blade.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/resources/views/welcome.blade.php), [`validasi.blade.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/resources/views/lapor/pages/validasi.blade.php), [`buatLaporan.blade.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/resources/views/lapor/pages/buatLaporan.blade.php), [`riwayatStatusLaporan.blade.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/resources/views/lapor/pages/riwayatStatusLaporan.blade.php), [`settings.blade.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/resources/views/lapor/pages/settings.blade.php), serta halaman auth (`simple.blade.php`, `login.blade.php`, `register.blade.php`). Seluruh bayangan bergeser (`shadow-[...]`) tetap dipertahankan.
2. **Isolasi *Stacking Context* / *Z-Index* Peta Validasi (`validasi.blade.php`)**:
   - Pembungkus peta diberi `relative isolate z-0`, seluruh *overlay* peta (**Semua Titik**, **Info Peta**, legenda, kartu pratinjau marker) diturunkan ke `z-20`/`z-30`, dan modal detail/voting dinaikkan ke `z-[55]` agar tidak tertembus elemen peta di layar mobile/tablet.
3. **Harmonisasi Warna Status Laporan & Navigasi Seluler**:
   - Warna badge 5 status laporan (**Menunggu** = Amber, **Voting** = Biru, **Perbaikan** = Indigo, **Selesai** = Hijau, **Ditolak** = Merah) sudah seragam di halaman pelapor, dan navigasi seluler dilengkapi *bottom navigation bar* (`lapor/partials/navbar.blade.php`).

### B. Rekomendasi Lanjutan (Opsional)
1. **Penyelarasan Input & Elemen Sekunder di Halaman Pelapor**:
   - Sebagian tombol kecil sekunder, badge header, dan *input* pada `validasi.blade.php`, `buatLaporan.blade.php`, dan `riwayatStatusLaporan.blade.php` masih menggunakan `border-2`; dapat diselaraskan ke permukaan `bg-neutral-100` tanpa border seperti halaman auth jika ingin 100% *borderless*.
2. **Navbar Publik (`lapor/partials/navbar.blade.php`)**:
   - Pertimbangkan menghapus `border-b-2 border-neutral-300` pada header utama dan `border-2` pada tombol `Log in` / `Install` agar selaras dengan header *borderless* pada halaman auth.
3. **Performa Halaman Beranda (`welcome.blade.php`)**:
   - Disarankan memindahkan filter `grayscale(100%)` dari `.leaflet-tile` ke `.leaflet-tile-pane` dan menonaktifkan animasi `background-position` pada perangkat seluler/low-end untuk menjaga kelancaran *scroll* dan *panning* peta.
