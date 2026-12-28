# Dokumentasi Struktur Database (`DATABASE.md`)

> **Sumber Kebenaran Utama**: Database SQLite aktual pada `database/database.sqlite` (diperiksa pada 26 Oktober 2026).  
> **Keamanan Data**: Dokumen ini hanya mencatat skema, tipe data, relasi, dan jumlah baris tanpa menyertakan *password hash*, token sesi, *secret key*, atau kredensial rahasia.

---

## 1. Ringkasan Konfigurasi & Daftar Tabel

- **Engine Database**: SQLite 3 (`DB_CONNECTION=sqlite`)
- **Lokasi File**: `database/database.sqlite`
- **Total Tabel Aktual**: **18 Tabel** (9 tabel domain aplikasi + 9 tabel autentikasi/sistem kerangka kerja Laravel).

| Kategori | Nama Tabel | Jumlah Baris Aktual | File Migration Terkait | Model Eloquent |
| :--- | :--- | :-: | :--- | :--- |
| **Domain Utama** | `faculties` | 9 | `2026_03_29_234150_create_faculties_table.php` | [`Faculty`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/app/Models/Faculty.php) |
| **Domain Utama** | `study_programs` | 29 | `2026_03_29_234154_create_study_programs_table.php` | [`StudyProgram`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/app/Models/StudyProgram.php) |
| **Domain Utama** | `users` | 5 | `0001_01_01_000000_create_users_table.php` + 2 migrasi tambahan | [`User`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/app/Models/User.php) |
| **Domain Utama** | `geofences` | 0 | `2026_03_30_005559_create_geofences_table.php` + 1 migrasi tambahan | [`Geofence`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/app/Models/Geofence.php) |
| **Domain Utama** | `gedungs` | 0 | `2026_03_30_234806_create_gedungs_table.php` | [`Gedung`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/app/Models/Gedung.php) |
| **Domain Utama** | `category_groups` | 2 | `2026_03_30_141559_create_category_groups_table.php` | [`CategoryGroup`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/app/Models/CategoryGroup.php) |
| **Domain Utama** | `categories` | 3 | `2026_03_30_011124_create_categories_table.php` + 1 migrasi tambahan | [`Category`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/app/Models/Category.php) |
| **Domain Utama** | `reports` | 1 | `2026_03_30_012333_create_reports_table.php` + 2 migrasi tambahan | [`Report`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/app/Models/Report.php) |
| **Domain Utama** | `activity_logs` | 0 | `2026_03_29_234201_create_activity_logs_table.php` + 1 migrasi tambahan | [`ActivityLog`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/app/Models/ActivityLog.php) |
| **Autentikasi & Sistem** | `passkeys` | 0 | `2026_03_23_184003_create_passkeys_table.php` | `Spatie\LaravelPasskeys\Models\Passkey` |
| **Autentikasi & Sistem** | `sessions` | 1 | `0001_01_01_000000_create_users_table.php` | — (Digunakan via `DB::table('sessions')`) |
| **Autentikasi & Sistem** | `password_reset_tokens` | 0 | `0001_01_01_000000_create_users_table.php` | — |
| **Autentikasi & Sistem** | `cache`, `cache_locks` | 0, 0 | `0001_01_01_000001_create_cache_table.php` | — |
| **Autentikasi & Sistem** | `jobs`, `job_batches`, `failed_jobs` | 0, 0, 0 | `0001_01_01_000002_create_jobs_table.php` | — |
| **Autentikasi & Sistem** | `migrations` | 15 | Sistem internal Laravel | — |

---

## 2. Diagram Relasi Entitas (ERD)

```mermaid
erDiagram
    faculties ||--o{ study_programs : "memiliki (faculty_id)"
    faculties ||--o{ users : "cakupan admin (faculty_id)"
    study_programs ||--o{ users : "cakupan admin (study_program_id)"
    users ||--o{ activity_logs : "mencatat (user_id)"
    users ||--o{ passkeys : "memiliki (authenticatable_id)"
    category_groups ||--o{ categories : "mengelompokkan (category_group_id)"
    categories ||--o{ reports : "mengategorikan (category_id)"
    geofences ||--o{ gedungs : "melingkupi (geofence_id - logis)"

    faculties {
        integer id PK
        varchar name UK
        varchar code UK
        datetime created_at
        datetime updated_at
    }

    study_programs {
        integer id PK
        integer faculty_id FK
        varchar name
        varchar code UK
        datetime created_at
        datetime updated_at
    }

    users {
        integer id PK
        varchar name
        varchar email UK
        varchar nip
        varchar role
        integer faculty_id FK
        integer study_program_id FK
        tinyint is_active
        datetime last_login_at
        datetime created_at
        datetime updated_at
    }

    category_groups {
        integer id PK
        varchar nama
        datetime created_at
        datetime updated_at
    }

    categories {
        integer id PK
        integer category_group_id FK
        varchar nama
        varchar kelompok
        varchar icon
        varchar warna
        integer nilai
        tinyint is_active
    }

    geofences {
        integer id PK
        varchar nama
        varchar tipe
        varchar warna
        text coordinates
        varchar status_Tampil
        text deskripsi
    }

    gedungs {
        integer id PK
        varchar kode_gedung
        varchar nama_gedung
        integer geofence_id
        varchar pengelola
        text coordinates
        varchar warna
    }

    reports {
        integer id PK
        varchar kode_laporan UK
        varchar judul
        text deskripsi
        integer category_id FK
        varchar pelapor
        varchar email_pelapor
        numeric lat
        numeric lng
        varchar status_geofence
        varchar status
        integer voting
        varchar foto
        varchar foto_selesai
        varchar catatan_admin
        varchar no_spk
    }

    activity_logs {
        integer id PK
        integer user_id FK
        varchar action
        varchar target
        varchar category
    }
```

---

## 3. Rincian Skema Tabel Domain Utama

### 3.1. Tabel `faculties`
Menyimpan data master fakultas di Universitas Tanjungpura.
- **Model**: [`app/Models/Faculty.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/app/Models/Faculty.php)
- **Data Aktual**: 9 fakultas (`FT`, `FMIPA`, `FKIP`, `FEB`, `FH`, `FISIP`, `FAPERTA`, `FK`, `FAHUTAN`).

| Kolom | Tipe SQLite | Nullable | Default | Indeks / Keterangan |
| :--- | :--- | :-: | :--- | :--- |
| `id` | `INTEGER` | Tidak | Auto Increment | Primary Key |
| `name` | `varchar` | Tidak | — | Unique (`faculties_name_unique`), mis: `Fakultas Teknik` |
| `code` | `varchar` | Ya | `NULL` | Unique (`faculties_code_unique`), mis: `FT` |
| `created_at` | `datetime` | Ya | `NULL` | Timestamp pembuatan |
| `updated_at` | `datetime` | Ya | `NULL` | Timestamp pembaruan |

### 3.2. Tabel `study_programs`
Menyimpan data master program studi yang berelasi ke fakultas.
- **Model**: [`app/Models/StudyProgram.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/app/Models/StudyProgram.php)
- **Foreign Key**: `faculty_id` -> `faculties.id` (`ON DELETE CASCADE`).

| Kolom | Tipe SQLite | Nullable | Default | Indeks / Keterangan |
| :--- | :--- | :-: | :--- | :--- |
| `id` | `INTEGER` | Tidak | Auto Increment | Primary Key |
| `faculty_id` | `INTEGER` | Tidak | — | Foreign Key ke `faculties.id` |
| `name` | `varchar` | Tidak | — | Nama program studi, mis: `Informatika` |
| `code` | `varchar` | Ya | `NULL` | Unique (`study_programs_code_unique`), mis: `IF` |
| `created_at` | `datetime` | Ya | `NULL` | Timestamp pembuatan |
| `updated_at` | `datetime` | Ya | `NULL` | Timestamp pembaruan |

### 3.3. Tabel `users`
Menyimpan data pengguna dan administrator beserta peran dan cakupan wilayah kerjanya.
- **Model**: [`app/Models/User.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/app/Models/User.php)
- **Foreign Keys**:
  - `faculty_id` -> `faculties.id` (`ON DELETE SET NULL`)
  - `study_program_id` -> `study_programs.id` (`ON DELETE SET NULL`)

| Kolom | Tipe SQLite | Nullable | Default | Indeks / Keterangan |
| :--- | :--- | :-: | :--- | :--- |
| `id` | `INTEGER` | Tidak | Auto Increment | Primary Key |
| `name` | `varchar` | Tidak | — | Nama lengkap pengguna/admin |
| `email` | `varchar` | Tidak | — | Unique (`users_email_unique`) |
| `email_verified_at` | `datetime` | Ya | `NULL` | Waktu verifikasi email |
| `password` | `varchar` | Tidak | — | Hash kata sandi (`bcrypt`) |
| `remember_token` | `varchar` | Ya | `NULL` | Token sesi *remember me* |
| `two_factor_secret` | `TEXT` | Ya | `NULL` | Kunci 2FA (Fortify) |
| `two_factor_recovery_codes` | `TEXT` | Ya | `NULL` | Kode pemulihan 2FA |
| `two_factor_confirmed_at` | `datetime` | Ya | `NULL` | Waktu konfirmasi 2FA |
| `nip` | `varchar` | Ya | `NULL` | Nomor Induk Pegawai |
| `role` | `varchar` | Tidak | `'admin_prodi'` | Peran: `super_admin`, `admin_fakultas`, `admin_prodi` |
| `faculty_id` | `INTEGER` | Ya | `NULL` | FK ke `faculties.id` (untuk `admin_fakultas` / `admin_prodi`) |
| `study_program_id` | `INTEGER` | Ya | `NULL` | FK ke `study_programs.id` (khusus `admin_prodi`) |
| `is_active` | `tinyint(1)` | Tidak | `'1'` | Status akun aktif (`1`) atau nonaktif (`0`) |
| `last_login_at` | `datetime` | Ya | `NULL` | Waktu login terakhir |
| `created_at` | `datetime` | Ya | `NULL` | Timestamp pembuatan |
| `updated_at` | `datetime` | Ya | `NULL` | Timestamp pembaruan |

### 3.4. Tabel `geofences`
Menyimpan poligon batas wilayah spasial kampus, fakultas/prodi, dan zona eksklusif.
- **Model**: [`app/Models/Geofence.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/app/Models/Geofence.php) (`coordinates` di-*cast* sebagai `array`).

| Kolom | Tipe SQLite | Nullable | Default | Indeks / Keterangan |
| :--- | :--- | :-: | :--- | :--- |
| `id` | `INTEGER` | Tidak | Auto Increment | Primary Key |
| `nama` | `varchar` | Tidak | — | Nama zona wilayah |
| `tipe` | `varchar` | Tidak | `'fakultas'` | Nilai: `batas_kampus`, `fakultas`, `eksklusif` |
| `warna` | `varchar` | Tidak | `'#3b82f6'` | Kode warna hex poligon di peta |
| `coordinates` | `TEXT` | Ya | `NULL` | Array JSON titik poligon `[[lat, lng], ...]` |
| `status_Tampil` | `varchar` | Tidak | `'Tampil'` | Visibilitas: `Tampil` atau `Sembunyi` |
| `deskripsi` | `TEXT` | Ya | `NULL` | Keterangan aturan wilayah |
| `created_at` | `datetime` | Ya | `NULL` | Timestamp pembuatan |
| `updated_at` | `datetime` | Ya | `NULL` | Timestamp pembaruan |

### 3.5. Tabel `gedungs`
Menyimpan data gedung/bangunan beserta poligon tapak bangunannya.
- **Model**: [`app/Models/Gedung.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/app/Models/Gedung.php) (`coordinates` di-*cast* sebagai `array`).

| Kolom | Tipe SQLite | Nullable | Default | Indeks / Keterangan |
| :--- | :--- | :-: | :--- | :--- |
| `id` | `INTEGER` | Tidak | Auto Increment | Primary Key |
| `kode_gedung` | `varchar` | Ya | `NULL` | Kode aset gedung, mis: `GD-FT-01` |
| `nama_gedung` | `varchar` | Tidak | — | Nama gedung |
| `geofence_id` | `INTEGER` | Ya | `NULL` | Referensi logis ke `geofences.id` (tanpa constraint FK di DB) |
| `pengelola` | `varchar` | Ya | `NULL` | Nama unit pengelola |
| `coordinates` | `TEXT` | Ya | `NULL` | Array JSON titik poligon gedung `[[lat, lng], ...]` |
| `warna` | `varchar` | Tidak | `'#10b981'` | Warna poligon gedung di peta |
| `created_at` | `datetime` | Ya | `NULL` | Timestamp pembuatan |
| `updated_at` | `datetime` | Ya | `NULL` | Timestamp pembaruan |

### 3.6. Tabel `category_groups` & `categories`
Menyimpan pengelompokan dan jenis kategori kerusakan fasilitas.
- **Model**: [`CategoryGroup.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/app/Models/CategoryGroup.php) & [`Category.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/app/Models/Category.php).
- **Foreign Key**: `categories.category_group_id` -> `category_groups.id` (`ON DELETE SET NULL`).

**Tabel `category_groups`**:
| Kolom | Tipe SQLite | Nullable | Default | Keterangan |
| :--- | :--- | :-: | :--- | :--- |
| `id` | `INTEGER` | Tidak | Auto Increment | Primary Key |
| `nama` | `varchar` | Tidak | — | Nama grup (mis: `Kerusakan Fisik & Bangunan`) |
| `created_at`, `updated_at` | `datetime` | Ya | `NULL` | Timestamp |

**Tabel `categories`**:
| Kolom | Tipe SQLite | Nullable | Default | Keterangan |
| :--- | :--- | :-: | :--- | :--- |
| `id` | `INTEGER` | Tidak | Auto Increment | Primary Key |
| `category_group_id` | `INTEGER` | Ya | `NULL` | FK ke `category_groups.id` |
| `nama` | `varchar` | Tidak | — | Nama kategori kerusakan |
| `kelompok` | `varchar` | Tidak | `'Umum'` | Nama kelompok teks (disinkronkan dari `CategoryGroup`) |
| `icon` | `varchar` | Tidak | `'wrench'` | Nama ikon / *identifier* |
| `warna` | `varchar` | Tidak | `'#6366f1'` | Warna hex kategori |
| `nilai` | `INTEGER` | Tidak | `'1'` | Bobot prioritas kerusakan |
| `is_active` | `tinyint(1)` | Tidak | `'1'` | Status aktif (`1` / `0`) |
| `created_at`, `updated_at` | `datetime` | Ya | `NULL` | Timestamp |

### 3.7. Tabel `reports`
Menyimpan seluruh transaksi laporan kerusakan fasilitas kampus.
- **Model**: [`app/Models/Report.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/app/Models/Report.php)
- **Foreign Key**: `category_id` -> `categories.id` (`ON DELETE SET NULL`, nullable agar histori laporan aman jika kategori dihapus; kolom teks `area_group`, `kategori`, dan `detail_kategori` tetap dipertahankan sebagai snapshot historis).

| Kolom | Tipe SQLite | Nullable | Default | Indeks / Keterangan |
| :--- | :--- | :-: | :--- | :--- |
| `id` | `INTEGER` | Tidak | Auto Increment | Primary Key |
| `kode_laporan` | `varchar` | Tidak | — | Unique (`reports_kode_laporan_unique`), format `LPR-YYYYMMDD-XXXX` |
| `judul` | `varchar` | Tidak | — | Judul/ringkasan kerusakan |
| `deskripsi` | `TEXT` | Ya | `NULL` | Detail kerusakan dan patokan lokasi |
| `category_id` | `INTEGER` | Tidak | — | FK ke `categories.id` |
| `pelapor` | `varchar` | Tidak | `'Anonim'` | Nama pelapor |
| `email_pelapor` | `varchar` | Ya | `NULL` | Email pelapor (untuk filter `/riwayat`) |
| `lat` | `numeric` | Tidak | — | Koordinat Latitude titik kerusakan |
| `lng` | `numeric` | Tidak | — | Koordinat Longitude titik kerusakan |
| `status_geofence` | `varchar` | Tidak | `'Dalam Radius'` | Label zona geofence tempat laporan berada |
| `status` | `varchar` | Tidak | `'Menunggu'` | Siklus: `Menunggu`, `Voting`, `Perbaikan`, `Selesai`, `Ditolak` |
| `voting` | `INTEGER` | Tidak | `'0'` | Jumlah dukungan validasi publik |
| `foto` | `varchar` | Ya | `NULL` | Path foto bukti awal (`reports/lapor_...jpg`) |
| `foto_selesai` | `varchar` | Ya | `NULL` | Path foto bukti selesai perbaikan (`reports/selesai_...jpg`) |
| `catatan_admin` | `varchar` | Ya | `NULL` | Catatan progres/alasan penolakan dari admin |
| `no_spk` | `varchar` | Ya | `NULL` | Nomor Surat Perintah Kerja BMN |
| `created_at`, `updated_at` | `datetime` | Ya | `NULL` | Timestamp |

### 3.8. Tabel `activity_logs`
Menyimpan jejak audit tindakan admin pada sistem.
- **Model**: [`app/Models/ActivityLog.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/app/Models/ActivityLog.php)
- **Foreign Key**: `user_id` -> `users.id` (`ON DELETE SET NULL`).

| Kolom | Tipe SQLite | Nullable | Default | Keterangan |
| :--- | :--- | :-: | :--- | :--- |
| `id` | `INTEGER` | Tidak | Auto Increment | Primary Key |
| `user_id` | `INTEGER` | Ya | `NULL` | FK ke `users.id` (pelaku aksi) |
| `action` | `varchar` | Tidak | — | Deskripsi aksi yang dilakukan |
| `target` | `varchar` | Ya | `NULL` | Objek target aksi |
| `category` | `varchar` | Tidak | `'akses'` | Kategori log (`akses`, `aset`, `spasial`) |
| `created_at`, `updated_at` | `datetime` | Ya | `NULL` | Timestamp |

---

## 4. Alur Data Penting & Seeder

1. **`FacultyStudyProgramSeeder`**: Mengisi 9 fakultas, 29 program studi, dan 5 akun contoh (`1 super_admin`, `2 admin_fakultas`, `2 admin_prodi`).
2. **`CategorySeeder`**: Mengisi contoh kategori awal dan 1 laporan contoh (`LPR-20260330-001`).
3. **`GeofenceSeeder`**: Berisi definisi koordinat poligon batas kampus UNTAN, zona Fakultas Teknik, FMIPA, Prodi Informatika, dan 2 zona eksklusif. *(Saat ini belum dipanggil di dalam `DatabaseSeeder.php`, sehingga tabel `geofences` masih memiliki 0 baris).*

---

## 5. Catatan Ketidaksesuaian Antara Migration, Model, Seeder, & Database

Temuan berikut harus ditinjau sebelum melakukan pengembangan fitur lanjutan:

1. **Penyimpanan Relasi Wilayah pada `reports` Menggunakan String (`status_geofence`)**:
   - Tabel `reports` tidak memiliki kolom foreign key `faculty_id`, `study_program_id`, `geofence_id`, atau `gedung_id`.
   - Pembatasan hak akses admin (`ReportController` & `DashboardController`) bergantung pada pencocokan teks `whereIn('status_geofence', $allowedNames)`. Karena `PublicReportController@store` mengisi `'📍 Dalam Zona Kampus UNTAN'`, relasi logis ke Fakultas/Prodi terputus.
2. **Ketidaksesuaian Nama Wilayah antara `GeofenceSeeder` dan `faculties.name`**:
   - `User::getAllowedGeofenceNames()` mengambil `faculties.name` (`'Fakultas Teknik'`) dan `study_programs.name` (`'Informatika'`), sedangkan `GeofenceSeeder` memberi nama `'Zona Utama Fakultas Teknik'` dan `'Area Lab & Kelas Prodi Informatika'`.
3. **Kolom `gedungs.geofence_id` Tidak Memiliki Constraint Foreign Key di Database**:
   - Pada migrasi `2026_03_30_234806_create_gedungs_table.php`, `geofence_id` dibuat dengan `$table->unsignedBigInteger('geofence_id')->nullable()` tanpa `->constrained('geofences')->nullOnDelete()`.
4. **Default `users.role` Adalah `'admin_prodi'`**:
   - Pada migrasi `2026_03_29_234157_add_admin_fields_to_users_table.php`, kolom `role` diberi `->default('admin_prodi')`. Hal ini menyebabkan pengguna umum yang mendaftar lewat `/register` otomatis memperoleh peran admin program studi.
5. **Belum Ada Tabel `report_votes` untuk Validasi Partisipatif**:
   - Saat ini dukungan validasi hanya disimpan sebagai angka agregat di kolom `reports.voting` (`INTEGER`), sehingga komentar validator, bukti foto tambahan validator, dan histori siapa yang sudah memberikan *vote* belum tersimpan di database.
