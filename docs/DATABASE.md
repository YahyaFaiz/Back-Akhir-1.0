# Dokumentasi Struktur Database (`DATABASE.md`)

> **Sumber Kebenaran Utama**: Database SQLite aktual pada `database/database.sqlite` (diperiksa pada 28 Desember 2026).  
> **Keamanan Data**: Dokumen ini hanya mencatat skema, tipe data, indeks, relasi, dan jumlah baris agregat tanpa menyertakan *password hash*, token sesi, *secret key*, atau kredensial rahasia.

---

## 1. Ringkasan Konfigurasi & Daftar Tabel

- **Engine Database**: SQLite 3 (`DB_CONNECTION=sqlite`)
- **Lokasi File**: `database/database.sqlite`
- **Total Tabel Aktual**: **19 Tabel** (10 tabel domain aplikasi + 9 tabel autentikasi/sistem kerangka kerja Laravel).
- **Total Migrasi Terpasang**: **22 Migrasi** (Batch 1 s/d Batch 7).

| Kategori | Nama Tabel | Baris Aktual | Migrasi Terkait | Model Eloquent |
| :--- | :--- | :-: | :--- | :--- |
| **Domain Utama** | `faculties` | 9 | `2026_09_17_000001_create_faculties_table` | [`Faculty`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/app/Models/Faculty.php) |
| **Domain Utama** | `study_programs` | 29 | `2026_09_17_000002_create_study_programs_table` | [`StudyProgram`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/app/Models/StudyProgram.php) |
| **Domain Utama** | `users` | 9 | `0001_01_01_000000_create_users_table` + 3 migrasi tambahan | [`User`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/app/Models/User.php) |
| **Domain Utama** | `geofences` | 10 | `2026_09_19_000001_create_geofences_table` | [`Geofence`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/app/Models/Geofence.php) |
| **Domain Utama** | `gedungs` | 2 | `2026_09_20_063803_create_gedungs_table` | [`Gedung`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/app/Models/Gedung.php) |
| **Domain Utama** | `category_groups` | 2 | `2026_09_19_000002_create_category_groups_table` | [`CategoryGroup`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/app/Models/CategoryGroup.php) |
| **Domain Utama** | `categories` | 6 | `2026_09_19_000003_create_categories_table` + 2 migrasi tambahan | [`Category`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/app/Models/Category.php) |
| **Domain Utama** | `reports` | 11 | `2026_09_19_000004_create_reports_table` + 5 migrasi tambahan | [`Report`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/app/Models/Report.php) |
| **Domain Utama** | `report_votes` | 1 | `2026_10_29_000001_create_report_votes_table` | [`ReportVote`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/app/Models/ReportVote.php) |
| **Domain Utama** | `activity_logs` | 45 | `2026_09_17_000004_create_activity_logs_table` | [`ActivityLog`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/app/Models/ActivityLog.php) |
| **Autentikasi & Sistem** | `passkeys` | 0 | `2024_01_01_000000_create_passkeys_table` | `Spatie\LaravelPasskeys\Models\Passkey` |
| **Autentikasi & Sistem** | `sessions` | 5 | `0001_01_01_000000_create_users_table` | — (Digunakan via `DB::table('sessions')`) |
| **Autentikasi & Sistem** | `password_reset_tokens` | 0 | `0001_01_01_000000_create_users_table` | — |
| **Autentikasi & Sistem** | `cache`, `cache_locks` | 22, 0 | `0001_01_01_000001_create_cache_table` | — |
| **Autentikasi & Sistem** | `jobs`, `job_batches`, `failed_jobs` | 0, 0, 0 | `0001_01_01_000002_create_jobs_table` | — |
| **Autentikasi & Sistem** | `migrations` | 22 | Sistem internal Laravel | — |

---

## 2. Diagram Relasi Entitas (ERD)

```mermaid
erDiagram
    faculties ||--o{ study_programs : "memiliki (faculty_id)"
    faculties ||--o{ users : "cakupan admin (faculty_id)"
    study_programs ||--o{ users : "cakupan admin (study_program_id)"
    users ||--o{ activity_logs : "mencatat (user_id)"
    users ||--o{ geofences : "pembuat (user_id)"
    users ||--o{ passkeys : "memiliki (user_id)"
    users ||--o{ reports : "pelapor (user_id)"
    users ||--o{ reports : "verifikasi dampak (severity_verified_by)"
    users ||--o{ report_votes : "validator (user_id)"
    category_groups ||--o{ categories : "mengelompokkan (category_group_id)"
    categories ||--o{ reports : "mengategorikan (category_id)"
    gedungs ||--o{ reports : "lokasi gedung (gedung_id)"
    geofences ||--o{ gedungs : "melingkupi (geofence_id - logis)"
    reports ||--o{ report_votes : "validasi publik (report_id)"

    faculties {
        integer id PK
        varchar name
        varchar code UK
        tinyint is_active
        datetime created_at
        datetime updated_at
    }

    study_programs {
        integer id PK
        integer faculty_id FK
        varchar name
        varchar code UK
        tinyint is_active
        datetime created_at
        datetime updated_at
    }

    users {
        integer id PK
        varchar name
        varchar email UK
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
        varchar name UK
        datetime created_at
        datetime updated_at
    }

    categories {
        integer id PK
        integer category_group_id FK
        varchar icon
        varchar nama
        varchar group
        varchar hint
        text subkategori
        tinyint is_active
    }

    geofences {
        integer id PK
        varchar nama
        varchar scope
        varchar luas
        text coordinates
        tinyint is_active
        integer user_id FK
    }

    gedungs {
        integer id PK
        varchar kode
        varchar nama
        text deskripsi
        varchar scope
        integer geofence_id
        varchar luas
        text coordinates
        tinyint is_active
    }

    reports {
        integer id PK
        varchar judul
        varchar kategori
        varchar detail_kategori
        varchar area_group
        integer category_id FK
        integer gedung_id FK
        integer user_id FK
        varchar lantai
        varchar ruangan
        varchar ruangan_norm
        varchar lokasi_fisik
        numeric lat
        numeric lng
        varchar status_geofence
        varchar status
        integer voting
        integer voting_radius
        varchar severity_level
        varchar verified_severity_level
        integer severity_verified_by FK
        datetime severity_verified_at
        varchar nomor_spk
    }

    report_votes {
        integer id PK
        integer report_id FK
        integer user_id FK
        varchar voter_identifier
        varchar vote
        text comment
        varchar photo_path
        numeric lat
        numeric lng
        varchar source
    }

    activity_logs {
        integer id PK
        integer user_id FK
        varchar category
        text action
        varchar target_type
        integer target_id
        text metadata
    }
```

---

## 3. Rincian Skema Tabel Domain Utama

### 3.1. Tabel `faculties`
Menyimpan data master fakultas di Universitas Tanjungpura (**9 baris**: `FT`, `FMIPA`, `FEB`, `FH`, `FAPERTA`, `FAHUTAN`, `FKIP`, `FISIP`, `FK`).
- **Model**: [`app/Models/Faculty.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/app/Models/Faculty.php)

| Kolom | Tipe SQLite | Nullable | Default | Indeks / Keterangan |
| :--- | :--- | :-: | :--- | :--- |
| `id` | `INTEGER` | Tidak | Auto Increment | Primary Key |
| `name` | `varchar` | Tidak | — | Nama fakultas |
| `code` | `varchar` | Tidak | — | Unique (`faculties_code_unique`) |
| `is_active` | `tinyint(1)` | Tidak | `'1'` | Status aktif |
| `created_at`, `updated_at` | `datetime` | Ya | `NULL` | Timestamp |

### 3.2. Tabel `study_programs`
Menyimpan data master program studi (**29 baris**).
- **Model**: [`app/Models/StudyProgram.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/app/Models/StudyProgram.php)
- **Foreign Key**: `faculty_id` → `faculties.id` (`ON DELETE CASCADE`).

| Kolom | Tipe SQLite | Nullable | Default | Indeks / Keterangan |
| :--- | :--- | :-: | :--- | :--- |
| `id` | `INTEGER` | Tidak | Auto Increment | Primary Key |
| `faculty_id` | `INTEGER` | Tidak | — | FK ke `faculties.id` |
| `name` | `varchar` | Tidak | — | Nama program studi |
| `code` | `varchar` | Tidak | — | Unique (`study_programs_code_unique`) |
| `is_active` | `tinyint(1)` | Tidak | `'1'` | Status aktif |
| `created_at`, `updated_at` | `datetime` | Ya | `NULL` | Timestamp |

### 3.3. Tabel `users`
Menyimpan data pengguna/pelapor dan administrator (**9 baris**: `1 super_admin`, `3 admin_fakultas`, `2 admin_prodi`, `3 pelapor`).
- **Model**: [`app/Models/User.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/app/Models/User.php)
- **Foreign Keys**: `faculty_id` → `faculties.id` (`ON DELETE SET NULL`), `study_program_id` → `study_programs.id` (`ON DELETE SET NULL`).

| Kolom | Tipe SQLite | Nullable | Default | Indeks / Keterangan |
| :--- | :--- | :-: | :--- | :--- |
| `id` | `INTEGER` | Tidak | Auto Increment | Primary Key |
| `name` | `varchar` | Tidak | — | Nama lengkap |
| `email` | `varchar` | Tidak | — | Unique (`users_email_unique`) |
| `email_verified_at` | `datetime` | Ya | `NULL` | Waktu verifikasi email |
| `password` | `varchar` | Tidak | — | Hash kata sandi |
| `remember_token` | `varchar` | Ya | `NULL` | Token *remember me* |
| `two_factor_secret` | `TEXT` | Ya | `NULL` | Kunci 2FA (Fortify) |
| `two_factor_recovery_codes` | `TEXT` | Ya | `NULL` | Kode pemulihan 2FA |
| `two_factor_confirmed_at` | `datetime` | Ya | `NULL` | Waktu konfirmasi 2FA |
| `role` | `varchar` | Tidak | `'admin_prodi'` | Peran: `super_admin`, `admin_fakultas`, `admin_prodi`, `pelapor` |
| `faculty_id` | `INTEGER` | Ya | `NULL` | FK ke `faculties.id` |
| `study_program_id` | `INTEGER` | Ya | `NULL` | FK ke `study_programs.id` |
| `is_active` | `tinyint(1)` | Tidak | `'1'` | Status akun aktif/nonaktif |
| `last_login_at` | `datetime` | Ya | `NULL` | Waktu login terakhir |
| `created_at`, `updated_at` | `datetime` | Ya | `NULL` | Timestamp |

### 3.4. Tabel `geofences`
Menyimpan poligon batas wilayah spasial kampus, fakultas/prodi, dan zona eksklusif (**10 baris**).
- **Model**: [`app/Models/Geofence.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/app/Models/Geofence.php)
- **Foreign Key**: `user_id` → `users.id` (`ON DELETE SET NULL`).
- **Indeks**: `geofences_scope_index` pada kolom `scope`.

| Kolom | Tipe SQLite | Nullable | Default | Keterangan |
| :--- | :--- | :-: | :--- | :--- |
| `id` | `INTEGER` | Tidak | Auto Increment | Primary Key |
| `nama` | `varchar` | Tidak | — | Nama zona wilayah |
| `scope` | `varchar` | Tidak | — | Indeks (`geofences_scope_index`), tipe/cakupan zona |
| `luas` | `varchar` | Tidak | `'0 m²'` | Luas area |
| `coordinates` | `TEXT` | Tidak | — | JSON array koordinat poligon |
| `is_active` | `tinyint(1)` | Tidak | `'1'` | Status aktif poligon |
| `user_id` | `INTEGER` | Ya | `NULL` | FK ke `users.id` |
| `created_at`, `updated_at` | `datetime` | Ya | `NULL` | Timestamp |

### 3.5. Tabel `gedungs`
Menyimpan data gedung/bangunan beserta poligon tapak bangunannya (**2 baris**).
- **Model**: [`app/Models/Gedung.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/app/Models/Gedung.php)

| Kolom | Tipe SQLite | Nullable | Default | Keterangan |
| :--- | :--- | :-: | :--- | :--- |
| `id` | `INTEGER` | Tidak | Auto Increment | Primary Key |
| `kode` | `varchar` | Ya | `NULL` | Kode gedung |
| `nama` | `varchar` | Tidak | — | Nama gedung |
| `deskripsi` | `TEXT` | Ya | `NULL` | Keterangan gedung |
| `scope` | `varchar` | Ya | `NULL` | Cakupan wilayah/pengelola |
| `geofence_id` | `INTEGER` | Ya | `NULL` | Referensi logis ke `geofences.id` (tanpa FK constraint di SQLite) |
| `luas` | `varchar` | Tidak | `'0 m²'` | Luas tapak |
| `coordinates` | `TEXT` | Tidak | — | JSON array koordinat poligon |
| `is_active` | `tinyint(1)` | Tidak | `'1'` | Status aktif |
| `created_at`, `updated_at` | `datetime` | Ya | `NULL` | Timestamp |

### 3.6. Tabel `category_groups` & `categories`
Menyimpan pengelompokan (**2 baris**) dan taksonomi 6 kategori utama kerusakan (**6 baris**).
- **Model**: [`CategoryGroup.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/app/Models/CategoryGroup.php) & [`Category.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/app/Models/Category.php).
- **Foreign Key**: `categories.category_group_id` → `category_groups.id` (`ON DELETE SET NULL`).

**Tabel `category_groups`**:
| Kolom | Tipe SQLite | Nullable | Default | Indeks / Keterangan |
| :--- | :--- | :-: | :--- | :--- |
| `id` | `INTEGER` | Tidak | Auto Increment | Primary Key |
| `name` | `varchar` | Tidak | — | Unique (`category_groups_name_unique`) |
| `created_at`, `updated_at` | `datetime` | Ya | `NULL` | Timestamp |

**Tabel `categories`**:
| Kolom | Tipe SQLite | Nullable | Default | Indeks / Keterangan |
| :--- | :--- | :-: | :--- | :--- |
| `id` | `INTEGER` | Tidak | Auto Increment | Primary Key |
| `category_group_id` | `INTEGER` | Ya | `NULL` | FK ke `category_groups.id` (`ON DELETE SET NULL`) |
| `icon` | `varchar` | Tidak | `'💡'` | Emoji/ikon kategori |
| `nama` | `varchar` | Tidak | — | Nama kategori |
| `group` | `varchar` | Tidak | — | Indeks (`categories_group_index`) |
| `hint` | `varchar` | Ya | `NULL` | Petunjuk pengisian pelapor |
| `subkategori` | `TEXT` | Ya | `NULL` | JSON/daftar subkategori |
| `is_active` | `tinyint(1)` | Tidak | `'1'` | Status aktif |
| `created_at`, `updated_at` | `datetime` | Ya | `NULL` | Timestamp |

### 3.7. Tabel `reports`
Menyimpan seluruh transaksi laporan kerusakan fasilitas kampus (**11 baris**: `Menunggu`: 1, `Voting`: 6, `Perbaikan`: 2, `Selesai`: 1, `Ditolak`: 1).
- **Model**: [`app/Models/Report.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/app/Models/Report.php)
- **Foreign Keys**:
  - `category_id` → `categories.id` (`ON DELETE SET NULL`)
  - `gedung_id` → `gedungs.id` (`ON DELETE SET NULL`)
  - `user_id` → `users.id` (`ON DELETE SET NULL`)
  - `severity_verified_by` → `users.id` (`ON DELETE SET NULL`)
- **Indeks**: `reports_ruangan_norm_index` pada kolom `ruangan_norm`.

| Kolom | Tipe SQLite | Nullable | Default | Keterangan |
| :--- | :--- | :-: | :--- | :--- |
| `id` | `INTEGER` | Tidak | Auto Increment | Primary Key |
| `judul` | `varchar` | Tidak | — | Judul laporan |
| `kategori` | `varchar` | Tidak | — | Snapshot teks kategori |
| `detail_kategori` | `varchar` | Ya | `NULL` | Subkategori/objek rusak |
| `area_group` | `varchar` | Ya | `NULL` | Snapshot kelompok area |
| `category_id` | `INTEGER` | Ya | `NULL` | FK ke `categories.id` |
| `gedung_id` | `INTEGER` | Ya | `NULL` | FK ke `gedungs.id` |
| `user_id` | `INTEGER` | Ya | `NULL` | FK ke `users.id` (pelapor terautentikasi) |
| `lokasi_fisik` | `varchar` | Ya | `NULL` | Deskripsi lokasi fisik |
| `lantai` | `varchar` | Ya | `NULL` | Lantai (deteksi duplikat) |
| `ruangan` | `varchar` | Ya | `NULL` | Nama ruangan asli |
| `ruangan_norm` | `varchar` | Ya | `NULL` | Nama ruangan ternormalisasi (indeks `reports_ruangan_norm_index`) |
| `lat`, `lng` | `numeric` | Ya | `NULL` | Koordinat GPS titik kerusakan |
| `email_pelapor` | `varchar` | Ya | `NULL` | Email pelapor |
| `nama_pelapor` | `varchar` | Ya | `NULL` | Nama pelapor |
| `nim_pelapor` | `varchar` | Ya | `NULL` | NIM pelapor |
| `role_pelapor` | `varchar` | Ya | `NULL` | Peran pelapor |
| `voting` | `INTEGER` | Tidak | `'0'` | Agregat jumlah vote validasi |
| `voting_radius` | `INTEGER` | Tidak | `'20'` | Radius validasi voting (meter) |
| `status` | `varchar` | Tidak | `'Menunggu'` | Siklus: `Menunggu`, `Voting`, `Perbaikan`, `Selesai`, `Ditolak` |
| `status_geofence` | `varchar` | Ya | `NULL` | Label zona geofence hasil *Point-in-Polygon* |
| `severity_level` | `varchar` | Ya | `'ringan'` | Dampak awal dari pelapor (`ringan`, `sedang`, `darurat`) |
| `verified_severity_level` | `varchar` | Ya | `NULL` | Dampak terverifikasi admin |
| `severity_verified_by` | `INTEGER` | Ya | `NULL` | FK ke `users.id` (admin pemverifikasi) |
| `severity_verified_at` | `datetime` | Ya | `NULL` | Waktu verifikasi dampak |
| `catatan_pelapor` | `TEXT` | Ya | `NULL` | Catatan tambahan pelapor |
| `foto_url` | `TEXT` | Tidak | — | Path/URL foto bukti kerusakan |
| `nomor_spk` | `varchar` | Ya | `NULL` | Nomor Surat Perintah Kerja BMN |
| `catatan_teknisi` | `TEXT` | Ya | `NULL` | Catatan progres/teknisi |
| `catatan_moderasi` | `TEXT` | Ya | `NULL` | Catatan moderasi admin |
| `created_at`, `updated_at` | `datetime` | Ya | `NULL` | Timestamp |

### 3.8. Tabel `report_votes`
Menyimpan riwayat validasi partisipatif publik per pengguna/perangkat (**1 baris**).
- **Model**: [`app/Models/ReportVote.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/app/Models/ReportVote.php)
- **Foreign Keys**: `report_id` → `reports.id` (`ON DELETE CASCADE`), `user_id` → `users.id` (`ON DELETE SET NULL`).
- **Indeks Unik**: `report_votes_report_id_voter_identifier_unique` (`report_id`, `voter_identifier`) untuk mencegah *duplicate vote*.

| Kolom | Tipe SQLite | Nullable | Default | Keterangan |
| :--- | :--- | :-: | :--- | :--- |
| `id` | `INTEGER` | Tidak | Auto Increment | Primary Key |
| `report_id` | `INTEGER` | Tidak | — | FK ke `reports.id` |
| `user_id` | `INTEGER` | Ya | `NULL` | FK ke `users.id` |
| `voter_identifier` | `varchar` | Tidak | — | Identitas unik validator |
| `vote` | `varchar` | Tidak | — | Pilihan validasi (`setuju` / `tidak`) |
| `comment` | `TEXT` | Ya | `NULL` | Catatan lapangan validator |
| `photo_path` | `varchar` | Ya | `NULL` | Path foto bukti opsional |
| `lat`, `lng` | `numeric` | Tidak | — | Koordinat GPS validator saat vote |
| `source` | `varchar` | Ya | `'public_voting'` | Sumber vote (mis. `public_voting`, dukungan duplikat) |
| `created_at`, `updated_at` | `datetime` | Ya | `NULL` | Timestamp |

### 3.9. Tabel `activity_logs`
Menyimpan jejak audit tindakan admin/sistem (**45 baris**).
- **Model**: [`app/Models/ActivityLog.php`](file:///D:/FAIZ/TA/TA%202/B-01/Back-Akhir-feature-updateaja_v1.6/app/Models/ActivityLog.php)
- **Foreign Key**: `user_id` → `users.id` (`ON DELETE SET NULL`).
- **Indeks**: `activity_logs_target_type_target_id_index` (`target_type`, `target_id`).

| Kolom | Tipe SQLite | Nullable | Default | Keterangan |
| :--- | :--- | :-: | :--- | :--- |
| `id` | `INTEGER` | Tidak | Auto Increment | Primary Key |
| `user_id` | `INTEGER` | Ya | `NULL` | FK ke `users.id` |
| `category` | `varchar` | Tidak | — | Kategori log |
| `action` | `TEXT` | Tidak | — | Deskripsi aksi |
| `target_type` | `varchar` | Ya | `NULL` | Tipe entitas target |
| `target_id` | `INTEGER` | Ya | `NULL` | ID entitas target |
| `metadata` | `TEXT` | Ya | `NULL` | Data tambahan JSON |
| `created_at`, `updated_at` | `datetime` | Ya | `NULL` | Timestamp |

---

## 4. Daftar Migrasi Terpasang (`migrations`, 22 Baris)

- **Batch 1**:
  `0001_01_01_000000_create_users_table`, `0001_01_01_000001_create_cache_table`, `0001_01_01_000002_create_jobs_table`, `2024_01_01_000000_create_passkeys_table`, `2025_08_14_170933_add_two_factor_columns_to_users_table`, `2026_09_17_000001_create_faculties_table`, `2026_09_17_000002_create_study_programs_table`, `2026_09_17_000003_add_role_and_scope_to_users_table`, `2026_09_17_000004_create_activity_logs_table`, `2026_09_19_000001_create_geofences_table`, `2026_09_19_000002_create_category_groups_table`, `2026_09_19_000003_create_categories_table`, `2026_09_19_000004_create_reports_table`, `2026_09_20_063803_create_gedungs_table`, `2026_09_20_161110_add_voting_radius_to_reports_table`, `2026_09_30_101251_add_last_login_at_to_users_table`
- **Batch 2**: `2026_10_29_000001_create_report_votes_table`
- **Batch 3**: `2026_11_02_000001_add_user_id_to_reports_table`
- **Batch 4**: `2026_11_26_000001_add_severity_level_to_reports_table`
- **Batch 5**: `2026_12_10_000001_add_duplicate_detection_fields_to_reports_table`
- **Batch 6**: `2026_12_12_000001_simplify_categories_to_six_main_taxonomy`
- **Batch 7**: `2026_12_24_000001_add_category_relations_to_categories_and_reports_tables`

---

## 5. Catatan Temuan & Ketidaksesuaian Aktual

1. **Sudah Diperbaiki (sebelumnya tercatat sebagai kekurangan)**:
   - Tabel `report_votes` sudah aktif beserta indeks unik anti-duplikasi (`report_id`, `voter_identifier`).
   - Relasi `reports.user_id`, `reports.gedung_id`, `reports.category_id`, `reports.severity_verified_by`, dan `categories.category_group_id` sudah memiliki *foreign key constraint* (`ON DELETE SET NULL`).
   - Tabel `geofences` sudah terisi **10 baris** dan `gedungs` **2 baris**.
   - Taksonomi kategori sudah disederhanakan menjadi **6 kategori utama** (`categories`: 6 baris, `category_groups`: 2 baris).
2. **Masih Perlu Diperhatikan**:
   - Kolom `gedungs.geofence_id` masih belum memiliki *foreign key constraint* di SQLite (hanya referensi logis ke `geofences.id`).
   - Default kolom `users.role` di level skema SQLite masih `'admin_prodi'` (meski registrasi publik sudah diarahkan ke `'pelapor'` di lapisan aplikasi `CreateNewUser.php`).
   - Filter cakupan wilayah admin pada laporan masih memanfaatkan pencocokan teks `reports.status_geofence` selain relasi `gedung_id`.
