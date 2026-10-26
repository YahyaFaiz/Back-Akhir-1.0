# Dokumentasi Fitur & Alur Sistem (`FEATURES_AND_FLOWS.md`)

Dokumen ini menjelaskan fungsi setiap fitur, alur kerja pengguna (pelapor), alur kerja administrator, matriks hak akses (*Role-Based Access Control*), aturan validasi data, serta siklus perubahan status laporan pada aplikasi **WebGIS Pelaporan Kerusakan Fasilitas Kampus (LaporUNTAN)**.

---

## 1. Peta Rute & Modul Aplikasi

Aplikasi memiliki dua kelompok modul utama yang didefinisikan pada [`routes/web.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/routes/web.php) dan [`routes/settings.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/routes/settings.php):

### A. Rute Publik & Pelapor (Tanpa Middleware Auth Wajib)
| Method & URI | Nama Rute | Controller & Method | View Blade | Fungsi Utama |
| :--- | :--- | :--- | :--- | :--- |
| `GET /` | `home` | [`PublicReportController@welcome`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/app/Http/Controllers/PublicReportController.php#L18) | `welcome.blade.php` | Beranda utama, metrik laporan, & peta sebaran seluruh laporan |
| `GET /lapor` | `lapor.create` | [`PublicReportController@create`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/app/Http/Controllers/PublicReportController.php#L65) | `lapor/pages/buatLaporan.blade.php` | Formulir pelaporan dengan kamera WebRTC & pengunci GPS |
| `POST /lapor` | `lapor.store` | [`PublicReportController@store`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/app/Http/Controllers/PublicReportController.php#L120) | Redirect `back()` | Validasi *Point-in-Polygon* geofence, simpan foto Base64 & data laporan |
| `GET /validasi` | `lapor.validasi` | [`PublicReportController@validasi`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/app/Http/Controllers/PublicReportController.php#L94) | `lapor/pages/validasi.blade.php` | Daftar & peta laporan berstatus `Voting` untuk divalidasi warga kampus |
| `POST /validasi/{report}/vote` | `lapor.vote` | [`PublicReportController@vote`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/app/Http/Controllers/PublicReportController.php#L251) | Respons JSON | Mengirim dukungan (*upvote*) pada laporan berstatus `Voting` |
| `GET /riwayat` | `lapor.riwayat` | [`PublicReportController@riwayat`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/app/Http/Controllers/PublicReportController.php#L101) | `lapor/pages/riwayatStatusLaporan.blade.php` | Melacak status laporan, *timeline*, & foto *Before/After* |

### B. Rute Admin & Pengelolaan (`middleware(['auth', 'verified'])`)
| Method & URI | Nama Rute | Controller & Method | View Blade | Fungsi Utama |
| :--- | :--- | :--- | :--- | :--- |
| `GET /dashboard` | `dashboard` | [`DashboardController@index`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/app/Http/Controllers/DashboardController.php#L16) | `dashboard2.blade.php` *(seharusnya `dashboard.blade.php`)* | Ringkasan statistik laporan, peta monitoring, & *audit log* |
| `GET /laporanmasuk` | `laporanmasuk` | [`ReportController@index`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/app/Http/Controllers/ReportController.php#L16) | `laporanmasuk.blade.php` | Daftar laporan masuk, filter status/wilayah, & moderasi |
| `POST /report/{report}/triage` | `report.triage` | [`ReportController@triage`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/app/Http/Controllers/ReportController.php#L79) | Redirect `back()` | Moderasi tahap awal: `publish` (ke Voting), `bypass` (ke Perbaikan), atau `reject` (Ditolak) |
| `POST /report/{report}/update-bmn` | `report.update-bmn` | [`ReportController@updateBmn`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/app/Http/Controllers/ReportController.php#L106) | Redirect `back()` | Pembaruan progres BMN (`Perbaikan` / `Selesai`), nomor SPK, & unggah foto selesai |
| `DELETE /report/{report}` | `report.destroy` | [`ReportController@destroy`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/app/Http/Controllers/ReportController.php#L148) | Redirect `back()` | Menghapus laporan beserta file fotonya dari *storage* |
| `GET /rekapitulasi` | `rekapitulasi` | [`ReportController@rekapitulasi`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/app/Http/Controllers/ReportController.php#L172) | `rekapitulasi.blade.php` | Rekap laporan tahap `Perbaikan`/`Selesai` & cetak SPK |
| `GET /pemetaanwilayah` | `pemetaanwilayah` | [`GeofenceController@index`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/app/Http/Controllers/GeofenceController.php#L16) | `pemetaanwilayah.blade.php` | Peta manajemen poligon *geofence* (`batas_kampus`, `fakultas`, `eksklusif`) |
| `POST / PUT / DELETE /geofence/*` | `geofence.*` | `GeofenceController` | Redirect `back()` | Tambah, ubah, dan hapus poligon *geofence* |
| `GET /keloladatagedung` | `keloladatagedung` | [`GedungController@index`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/app/Http/Controllers/GedungController.php#L15) | `keloladatagedung.blade.php` | Manajemen data gedung & poligon bangunan |
| `POST / PUT / DELETE /gedung/*` | `gedung.*` | `GedungController` | Redirect `back()` | Tambah, ubah, dan hapus data gedung |
| `GET /kelolaketegori` | `kelolaketegori` | [`CategoryController@index`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/app/Http/Controllers/CategoryController.php#L16) | `kelolaketegori.blade.php` | Manajemen grup kategori & kategori kerusakan |
| `POST / PUT / DELETE /category*` | `category.*` | `CategoryController` | Redirect `back()` | CRUD grup kategori, kategori, dan *toggle* aktif |
| `GET /kelolaadmin` | `kelolaadmin` | [`AdminController@index`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/app/Http/Controllers/AdminController.php#L21) | `kelolaadmin.blade.php` | Manajemen akun admin, *scope* wilayah, & *audit log* |
| `POST / PUT / PATCH / DELETE /admin/*` | `admin.*` | `AdminController` | Redirect `back()` | CRUD akun admin, *toggle* status aktif, & *reset password* |

---

## 2. Alur Pengguna (Pelapor)

```mermaid
flowchart TD
    A["Pengguna Membuka /lapor"] --> B["Aktifkan Kamera & Ambil Foto Bukti"]
    B --> C["Ambil Koordinat GPS Otomatis / Geser Pin Peta"]
    C --> D["Isi Kategori, Judul, Deskripsi, & Patokan Lokasi"]
    D --> E["Kirim Laporan (POST /lapor)"]
    E --> F{"Validasi Spasial Backend"}
    F -- "Di Luar Batas Kampus / Dalam Zona Eksklusif" --> G["Ditolak dengan Pesan Error Geofence"]
    F -- "Di Dalam Batas Kampus" --> H["Simpan Foto ke Storage & Buat Laporan (Status: Menunggu)"]
    H --> I["Admin Melakukan Triage"]
    I -- "Publish ke Publik" --> J["Status: Voting (Muncul di /validasi)"]
    J --> K["Pengguna Lain dalam Radius <= 100m Memberi Vote"]
```

### Detail Validasi Pembuatan Laporan (`PublicReportController@store`):
1. **Validasi Input Dasar**:
   - `judul` (wajib, string, maks 255 karakter).
   - `category_id` (opsional; jika kosong akan mengambil kategori aktif pertama atau membuat kategori *default*).
   - `photo_data` (wajib, string Base64 gambar dari kamera).
   - `lat` & `lng` (wajib, numerik koordinat GPS).
2. **Validasi Spasial (*Geofence Check*)**:
   - Memeriksa poligon `Geofence` bertipe `batas_kampus` yang berstatus `Tampil`. Jika titik `(lat, lng)` berada di luar poligon (menggunakan algoritma *Ray-Casting* `isPointInPolygon`), sistem menghitung jarak terdekat ke garis batas menggunakan rumus *Haversine* dan menolak laporan.
   - Memeriksa seluruh poligon bertipe `eksklusif` yang berstatus `Tampil`. Jika titik berada di dalam zona eksklusif/terlarang, laporan ditolak beserta deskripsi alasan zona tersebut.
3. **Penyimpanan**:
   - Menggabungkan `deskripsi` dan `patokan` menjadi satu teks deskripsi.
   - Menyimpan file foto ke `storage/app/public/reports/lapor_<timestamp>_<random>.jpg`.
   - Menyimpan laporan dengan status awal `'Menunggu'`.

---

## 3. Siklus Hidup Status Laporan & Alur Admin

Setiap laporan melewati siklus status yang dikendalikan oleh Admin melalui [`ReportController`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/app/Http/Controllers/ReportController.php):

```mermaid
stateDiagram-v2
    [*] --> Menunggu : Pelapor Submit Laporan (/lapor)
    Menunggu --> Voting : Admin Triage -> Publish (Validasi Publik)
    Menunggu --> Perbaikan : Admin Triage -> Bypass (Darurat/Langsung)
    Menunggu --> Ditolak : Admin Triage -> Reject (+ Catatan Alasan)
    Voting --> Perbaikan : Admin Update BMN -> Proses Perbaikan (+ No SPK)
    Voting --> Selesai : Admin Update BMN -> Selesai (+ Foto Selesai)
    Perbaikan --> Selesai : Admin Update BMN -> Selesai (+ Foto Selesai & No SPK)
    Selesai --> [*]
    Ditolak --> [*]
```

### Tahapan Pengelolaan Admin:
1. **Tahap 1 — Triage Laporan Masuk (`POST /report/{report}/triage`)**:
   - **`publish`**: Mengubah status dari `Menunggu` menjadi `Voting` agar laporan tampil di halaman `/validasi` dan dapat divalidasi oleh warga kampus di sekitar lokasi.
   - **`bypass`**: Mengubah status langsung menjadi `Perbaikan` untuk kerusakan darurat/prioritas tinggi tanpa perlu menunggu *voting* publik.
   - **`reject`**: Mengubah status menjadi `Ditolak` dan menyimpan alasan penolakan ke `catatan_admin`.
2. **Tahap 2 — Penanganan Teknis BMN (`POST /report/{report}/update-bmn`)**:
   - Admin memperbarui status ke `Perbaikan` atau `Selesai`.
   - Mencatat nomor Surat Perintah Kerja (`no_spk`) dan catatan teknis (`catatan_admin`).
   - Mengunggah foto bukti perbaikan (`foto_selesai` maks 5 MB) yang disimpan di `storage/app/public/reports/selesai_<timestamp>_<id>.<ext>`.
3. **Tahap 3 — Rekapitulasi & Cetak SPK (`GET /rekapitulasi`)**:
   - Laporan yang berada pada status `Perbaikan` dan `Selesai` masuk ke daftar rekapitulasi BMN lengkap dengan perhitungan durasi penanganan (selisih hari antara `created_at` dan `updated_at`) serta fitur pratinjau cetak SPK.

---

## 4. Matriks Hak Akses (RBAC) & Cakupan Wilayah (*Spatial Scope*)

Sistem mendefinisikan tiga peran administrator pada [`app/Models/User.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/app/Models/User.php) dan mengatur otorisasi melalui [`app/Policies/UserPolicy.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/app/Policies/UserPolicy.php) serta pemeriksaan *scope* di masing-masing *controller*:

| Fitur / Aksi | `super_admin` (BMN Pusat) | `admin_fakultas` | `admin_prodi` | Pelapor / Publik |
| :--- | :---: | :---: | :---: | :---: |
| Membuat Laporan & Memberi Vote | Ya | Ya | Ya | Ya |
| Melihat Semua Laporan Seluruh Kampus | **Ya** | Tidak (Hanya Scope Fakultas & Prodi di bawahnya) | Tidak (Hanya Scope Prodi) | Ya (di Peta Beranda & halaman Validasi) |
| Moderasi Laporan (Triage, Update BMN, Hapus) | **Ya (Semua)** | Hanya dalam Scope Fakultasnya* | Hanya dalam Scope Prodinya* | Tidak |
| Mengelola Geofence `batas_kampus` | **Ya** | Tidak (`403`) | Tidak (`403`) | Tidak |
| Mengelola Geofence `fakultas` / `eksklusif` | **Ya (Semua)** | Hanya nama zona yang sesuai Scope | Hanya nama zona yang sesuai Scope | Tidak |
| Mengelola Data Gedung (`/keloladatagedung`) | **Ya (Semua)** | Hanya gedung pada Geofence Scope-nya | Hanya gedung pada Geofence Scope-nya | Tidak |
| Mengelola Akun Admin (`/kelolaadmin`) | **Ya (Semua Peran)** | Hanya `admin_prodi` di Fakultasnya (`UserPolicy`) | Tidak (`403`) | Tidak |
| Mengelola Kategori (`/kelolaketegori`) | **Ya** | *Saat ini terbuka (perlu dibatasi)* | *Saat ini terbuka (perlu dibatasi)* | Tidak |

> **\*Catatan Penting Mengenai Hubungan Antarfitur**:  
> Pembatasan *scope* untuk `admin_fakultas` dan `admin_prodi` bergantung pada fungsi `User::getAllowedGeofenceNames()` yang mengembalikan daftar nama Fakultas dan Program Studi milik admin tersebut. Agar pembatasan ini berfungsi secara akurat dari ujung ke ujung:
> 1. Nama poligon pada tabel `geofences` harus sesuai dengan nama Fakultas/Prodi, **ATAU** tabel `geofences` dan `reports` dihubungkan menggunakan *foreign key* `faculty_id` / `study_program_id` / `geofence_id`.
> 2. Saat laporan dibuat (`PublicReportController@store`), sistem harus mendeteksi poligon wilayah Fakultas/Prodi tempat titik `(lat, lng)` berada dan menyimpannya ke laporan (bukan menulis string statis `'📍 Dalam Zona Kampus UNTAN'`).
