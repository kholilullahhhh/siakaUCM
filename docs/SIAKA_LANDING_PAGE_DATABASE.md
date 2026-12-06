# SIAKA — Landing Page Database Design

**Status:** Phase 1 — rancangan untuk persetujuan  
**Prinsip:** additive migration, pakai ulang master/settings/media existing, jangan duplikasi fakultas/prodi.

---

## 1. Tabel Existing yang Dipakai Ulang

| Tabel | Pemakaian landing/CMS |
|---|---|
| `faculties` | Master fakultas; tambah field presentasi publik secara additive |
| `study_programs` | Master prodi; tambah slug/gambar publik secara additive |
| `settings` | General, kontak, sosial media, footer text, SEO default |
| `media` | Metadata upload melalui `FileUploadService` |
| `users` | Pembuat/editor/pem957ilik konten dan pejabat internal bila ditautkan |
| `activity_logs` | Audit perubahan CMS/org chart melalui `LogsActivity` |
| `menus`/`roles`/`role_menu` | Permission CMS berbasis slug menu existing |

Model `announcements` existing adalah pengumuman internal login; **tidak** dipakai ulang untuk berita publik.

## 2. Perubahan Additive pada Master Existing

### `faculties` (usulan)

| Kolom | Tipe | Null | Catatan |
|---|---|---|---|
| `slug` | varchar(160) | yes → backfill | Unik; dibuat dari nama/kode, divalidasi admin |
| `image_path` | varchar(255) | yes | Path `media.path` |
| `website` | varchar(255) | yes | Opsional |

### `study_programs` (usulan)

| Kolom | Tipe | Null | Catatan |
|---|---|---|---|
| `slug` | varchar(160) | yes → backfill | Unik |
| `image_path` | varchar(255) | yes | Path `media.path` |

Catatan: `description`, `dean_name`, `head_name`, dan `accreditation` sudah tersedia; akreditasi hanya ditampilkan publik bila konten/institusi menandainya terverifikasi di alur CMS.

## 3. Tabel Konten Publik Baru

Konvensi mengikuti project: status sebagai `varchar` + konstanta model, soft delete hanya bila konten perlu histori hapus.

### `landing_pages`

| Kolom | Tipe | Null | Constraint |
|---|---|---|---|
| `id` | bigint | no | PK |
| `page_key` | varchar(80) | no | unique: `profil`, `sejarah`, `visi-misi`, `tentang` |
| `title` | varchar(255) | no |  |
| `subtitle` | varchar(255) | yes |  |
| `content` | longText | yes | HTML Quill tersanitasi |
| `image_path` | varchar(255) | yes |  |
| `status` | varchar(20) | no | `draft`/`published`/`archived`, index |
| `seo_title` | varchar(255) | yes | fallback ke title/settings |
| `seo_description` | varchar(320) | yes |  |
| `og_image_path` | varchar(255) | yes | fallback image_path |
| `published_at` | datetime | yes | diisi service saat publish |
| `published_by` | bigint FK users | yes | nullOnDelete |
| `created_by` | bigint FK users | yes | nullOnDelete |
| timestamps/softDeletes |  |  |  |

### `hero_slides`

| Kolom | Tipe | Null | Constraint |
|---|---|---|---|
| `id` | bigint | no | PK |
| `title` | varchar(255) | no |  |
| `subtitle` | varchar(255) | yes |  |
| `description` | text | yes |  |
| `image_path` | varchar(255) | yes |  |
| `button_label` | varchar(100) | yes |  |
| `button_url` | varchar(255) | yes | URL internal/eksternal tervalidasi service |
| `secondary_button_label` | varchar(100) | yes |  |
| `secondary_button_url` | varchar(255) | yes |  |
| `sort_order` | smallint unsigned | no | default 0 |
| `is_visible` | boolean | no | default true |
| `status` | varchar(20) | no | draft/published/archived |
| timestamps |  |  |  |

### `landing_stats`

| Kolom | Tipe | Null | Constraint |
|---|---|---|---|
| `id` | bigint | no | PK |
| `label` | varchar(100) | no |  |
| `source_type` | varchar(20) | no | `auto`/`manual` |
| `auto_key` | varchar(50) | yes | `students`, `lecturers`, `faculties`, `study_programs` bila auto |
| `manual_value` | varchar(100) | yes | nilai tampil untuk manual |
| `suffix` | varchar(20) | yes | contoh `+`, `%` |
| `icon` | varchar(100) | yes | kelas Remix Icon |
| `sort_order` | smallint unsigned | no |  |
| `is_visible` | boolean | no |  |
| `status` | varchar(20) | no | draft/published/archived |
| timestamps |  |  |  |

### `news_categories`

| Kolom | Tipe | Null | Constraint |
|---|---|---|---|
| `id` | bigint | no | PK |
| `name` | varchar(100) | no |  |
| `slug` | varchar(160) | no | unique |
| `description` | text | yes |  |
| `is_active` | boolean | no |  |
| timestamps |  |  |  |

### `news_articles`

| Kolom | Tipe | Null | Constraint |
|---|---|---|---|
| `id` | bigint | no | PK |
| `news_category_id` | bigint FK | yes | nullOnDelete |
| `title` | varchar(255) | no |  |
| `slug` | varchar(200) | no | unique |
| `excerpt` | text | yes |  |
| `content` | longText | no | HTML tersanitasi |
| `thumbnail_path` | varchar(255) | yes |  |
| `author_name` | varchar(255) | yes | snapshot nama penulis |
| `author_id` | bigint FK users | yes | nullOnDelete |
| `status` | varchar(20) | no | draft/published/archived, index |
| `is_featured` | boolean | no |  |
| `published_at` | datetime | yes | index |
| `seo_title`, `seo_description`, `og_image_path` | varchar/text | yes | fallback otomatis |
| timestamps/softDeletes |  |  |  |

### `gallery_categories` dan `gallery_items`

`gallery_categories`: `name`, `slug` unique, `description`, `is_active`.

`gallery_items`:

| Kolom | Tipe | Null | Catatan |
|---|---|---|---|
| `gallery_category_id` | bigint FK | yes | nullOnDelete |
| `title` | varchar(255) | yes | caption utama |
| `description` | text | yes |  |
| `image_path` | varchar(255) | no | satu item = satu gambar pada fase awal |
| `sort_order` | smallint unsigned | no |  |
| `is_visible` | boolean | no |  |
| `status` | varchar(20) | no | draft/published/archived |

Upload banyak gambar pada admin dilakukan sebagai banyak `gallery_items` dalam satu request yang sama.

### `campus_facilities`

| Kolom | Tipe | Null | Catatan |
|---|---|---|---|
| `name` | varchar(255) | no |  |
| `description` | text | yes |  |
| `image_path` | varchar(255) | yes |  |
| `location` | varchar(255) | yes | teks lokasi; embed peta hanya bila URL/alamat terverifikasi |
| `sort_order`, `is_visible`, `status` |  | no | pola konten publik |

### `navigation_items`

| Kolom | Tipe | Null | Constraint |
|---|---|---|---|
| `id` | bigint | no | PK |
| `parent_id` | bigint FK self | yes | nullOnDelete/cascade kecil; service mencegah anak yatim |
| `location` | varchar(20) | no | `header`/`footer` |
| `label` | varchar(100) | no |  |
| `url` | varchar(255) | yes | dipakai bila `route_name` kosong |
| `route_name` | varchar(100) | yes | nama route existing |
| `target` | varchar(20) | yes | `_self`/`_blank` |
| `sort_order` | smallint unsigned | no |  |
| `is_visible` | boolean | no |  |
| `status` | varchar(20) | no | draft/published/archived |

## 4. Struktur Organisasi

### `organization_periods`

| Kolom | Tipe | Null | Catatan |
|---|---|---|---|
| `id` | bigint | no | PK |
| `name` | varchar(150) | no | contoh label periode dari admin |
| `start_date` | date | no | index |
| `end_date` | date | yes | null = masih berlaku |
| `status` | varchar(20) | no | draft/published/archived |
| `is_active` | boolean | no | hanya satu published aktif yang ditampilkan publik |
| `published_at` | datetime | yes |  |
| `created_by` | bigint FK users | yes | nullOnDelete |
| timestamps |  |  |  |

### `organization_people`

| Kolom | Tipe | Null | Catatan |
|---|---|---|---|
| `id` | bigint | no | PK |
| `user_id` | bigint FK users | yes | tautan opsional ke akun internal, nullOnDelete |
| `full_name` | varchar(255) | no |  |
| `title_prefix` | varchar(100) | yes | gelar depan |
| `title_suffix` | varchar(100) | yes | gelar belakang |
| `photo` | varchar(255) | yes | path media |
| `description` | text | yes | bio singkat |
| `employee_number` | varchar(50) | yes | NIDN/NIP, unique nullable |
| `email_public` | varchar(255) | yes | hanya tampil bila diisi admin |
| `is_active` | boolean | no |  |
| timestamps/softDeletes |  |  | person tidak dihapus bila punya appointment |

### `organization_positions`

Satu baris = satu slot jabatan dalam satu periode.

| Kolom | Tipe | Null | Constraint |
|---|---|---|---|
| `id` | bigint | no | PK |
| `organization_period_id` | bigint FK | no | cascade dari periode |
| `parent_id` | bigint FK self | yes | cascade kecil; service validasi satu periode |
| `position_name` | varchar(255) | no |  |
| `position_code` | varchar(80) | yes | unik per periode bila diisi |
| `description` | text | yes |  |
| `level` | smallint unsigned | no | dihitung/dipelihara service dari kedalaman parent |
| `sort_order` | smallint unsigned | no | urutan antar-saudara |
| `is_visible` | boolean | no | node kosong tetap dapat ditampilkan bila true |
| `status` | varchar(20) | no | draft/published/archived |
| timestamps |  |  |  |

Unique yang direncanakan: `(organization_period_id, position_code)` untuk `position_code` tidak null (divalidasi service agar kompatibel dengan null di MySQL/SQLite), serta index `(organization_period_id, parent_id, sort_order)` dan `(organization_period_id, level)`.

### `organization_appointments`

Sumber kebenaran penugasan pejabat; histori tidak ditimpa.

| Kolom | Tipe | Null | Constraint |
|---|---|---|---|
| `id` | bigint | no | PK |
| `organization_position_id` | bigint FK | no | cascade dari posisi |
| `organization_person_id` | bigint FK | no | restrict |
| `start_date` | date | no |  |
| `end_date` | date | yes | null = masih menjabat |
| `status` | varchar(20) | no | draft/published/archived |
| `notes` | text | yes |  |
| timestamps |  |  |  |

Service memastikan satu posisi tidak memiliki dua appointment published yang tumpang tindih. Hal yang sama dapat dibatasi untuk satu pejabat hanya bila kebijakan kampus melarang rangkap jabatan; secara default pejabat boleh memiliki banyak penugasan.

## 5. ERD (ringkas)

```mermaid
erDiagram
    FACULTIES ||--o{ STUDY_PROGRAMS : "has programs"
    ORGANIZATION_PERIODS ||--o{ ORGANIZATION_POSITIONS : "contains"
    ORGANIZATION_POSITIONS ||--o{ ORGANIZATION_POSITIONS : "parent children"
    ORGANIZATION_PEOPLE ||--o{ ORGANIZATION_APPOINTMENTS : "assigned through"
    ORGANIZATION_POSITIONS ||--o{ ORGANIZATION_APPOINTMENTS : "filled by"
    USERS ||--o{ ORGANIZATION_PEOPLE : "optional account"
    NEWS_CATEGORIES ||--o{ NEWS_ARTICLES : "categorizes"
    GALLERY_CATEGORIES ||--o{ GALLERY_ITEMS : "groups"
    NAVIGATION_ITEMS ||--o{ NAVIGATION_ITEMS : "parent children"
```

## 6. Keputusan yang Perlu Disetujui

1. Root publik `/` menggantikan dashboard di `/`, dengan dashboard tetap diawali `/dashboard`.
2. Berita publik adalah tabel baru terpisah dari pengumuman internal.
3. Penugasan pejabat memakai `organization_appointments`, bukan FK langsung dari posisi ke orang, agar histori aman.
4. Field presentasi fakultas/prodi ditambahkan secara additive ke tabel master existing.
5. Tidak ada tabel cache khusus; cache Laravel memakai key berversi yang dinaikkan saat publish (rincian pada dokumen arsitektur).
