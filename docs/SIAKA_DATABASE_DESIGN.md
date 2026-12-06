# SIAKA — Database Design

**Produk:** SIAKA (Sistem Informasi Akademik) Universitas Cokroaminoto Makassar
**Versi:** 0.1 (perencanaan)
**Tanggal:** 6 Desember 2026
**Status:** Draft untuk persetujuan Phase 1
**Basis:** `docs/SIAKA_PROJECT_AUDIT.md`, `docs/SIAKA_PRD.md`
**Prinsip:** reuse tabel existing, normalisasi, integritas relasional, histori akademik tidak berubah.

---

## 1. Prinsip Desain

1. **Reuse first.** Tabel existing (`users`, `roles`, `menus`, `role_menu`, `media`, `activity_logs`, `settings`) dipakai kembali.
2. **Pisahkan identitas login dari profil akademik.** `users` = akun; `students`/`lecturers` = data akademik.
3. **Gunakan foreign key.** Semua relasi utama memakai FK; hapus data master yang masih dipakai harus ditolak (`restrict`).
4. **Gunakan unique constraint.** NIM, kode fakultas/prodi/MK/ruangan, kombinasi kode kelas, dan sejenisnya.
5. **Gunakan index.** Kolom filter/join yang sering dipakai diberi index.
6. **Gunakan transaksi.** Service yang menyentuh beberapa tabel wajib `DB::transaction`.
7. **Simpan snapshot histori.** SKS, kode, dan nama MK di hasil akhir agar perubahan master tidak merusak transkrip.
8. **Hindari data turunan yang tidak perlu.** IPS/IPK disimpan sebagai snapshot per semester, tetapi dapat dihitung ulang dari nilai final.
9. **Soft delete hanya untuk master.** Transaksi memakai status, bukan delete fisik.
10. **Konfigurasi bukan hardcode.** Batas SKS, bobot, konversi nilai, dan persentase kehadiran disimpan di `settings`/`grade_scales`.

---

## 2. Konvensi Penamaan

| Objek | Konvensi | Contoh |
|---|---|---|
| Tabel | plural snake_case | `study_programs`, `class_offerings` |
| Model | singular PascalCase | `StudyProgram`, `ClassOffering` |
| FK | `{model}_id` | `study_program_id` |
| Pivot | gabungan singular snake_case | `curriculum_courses`, `role_menu` |
| Enum | snake_case | `draft`, `submitted`, `approved` |
| Boolean | `is_*` | `is_active`, `is_published` |
| Timestamp | `*_at` | `submitted_at`, `finalized_at` |
| Snapshot | `*_snapshot` | `sks_snapshot`, `course_name_snapshot` |

Semua tabel baru memakai `id` bigint unsigned, `created_at`, `updated_at`. Tabel master tertentu memakai `deleted_at`.

---

## 3. Tabel Existing dan Perubahan yang Diusulkan

### 3.1 Tabel existing yang dipakai kembali

| Tabel | Fungsi di SIAKA |
|---|---|
| `users` | akun login semua role |
| `roles` | role SIAKA |
| `menus` | menu sidebar dan slug permission |
| `role_menu` | permission CRUD per role/menu |
| `media` | metadata foto mahasiswa/dosen, bukti bayar |
| `activity_logs` | audit trail |
| `settings` | identitas universitas + konfigurasi akademik |
| `personal_access_tokens` | token API (opsional) |
| `cache`, `jobs`, `sessions` | infrastruktur Laravel |

### 3.2 Perubahan `users` (diusulkan)

Tambahkan dua kolom nullable untuk data scope administratif:

| Kolom | Tipe | Null | Constraint | Keterangan |
|---|---|---|---|---|
| `faculty_id` | bigint unsigned | yes | FK `faculties.id`, nullOnDelete | scope admin fakultas |
| `study_program_id` | bigint unsigned | yes | FK `study_programs.id`, nullOnDelete | scope admin prodi |

Catatan:

- Tidak mengubah mekanisme autentikasi.
- Mahasiswa/dosen tetap memakai profil `students`/`lecturers`; kolom ini hanya untuk user administratif.
- Untuk `mahasiswa`, scope data ditentukan dari `students.user_id`, bukan dari kolom ini.
- Untuk `dosen`, scope kelas ditentukan dari `teaching_assignments`, bukan dari kolom ini.

Migration harus dijalankan **setelah** `faculties` dan `study_programs` dibuat.

### 3.3 Perubahan `role_menu` (diusulkan)

Tambahkan unique index:

```text
UNIQUE (role_id, menu_id)
```

Tujuan: mencegah duplikasi permission. Sebelum migration, lakukan deduplikasi data jika tabel sudah berisi data.

### 3.4 Tabel `settings` untuk konfigurasi

Gunakan group:

- `university`: identitas universitas.
- `academic`: kebijakan akademik.

Contoh key (nilai default adalah usulan, bukan keputusan final):

| Key | Tipe | Contoh nilai | Keterangan |
|---|---|---|---|
| `university.name` | text | Universitas Cokroaminoto Makassar | nama resmi |
| `university.address` | textarea | — | alamat |
| `university.phone` | text | — | telepon |
| `university.email` | text | — | email |
| `university.website` | text | — | website |
| `university.accreditation` | text | — | akreditasi |
| `academic.max_sks_default` | number | 24 | batas SKS default |
| `academic.max_sks_by_ips` | json | `{"0-2.99":18,"3.0-3.49":21,"3.5-4.0":24}` | batas berbasis IPS |
| `academic.min_attendance_percentage` | number | 75 | minimum kehadiran |
| `academic.krs_requires_advisor_approval` | boolean | 1 | wajib approval dosen wali |
| `academic.registration_requires_payment` | boolean | 0 | syarat pembayaran (jika aktif) |
| `academic.grade_publish_requires_finalization` | boolean | 1 | publish setelah final |
| `academic.allow_grade_reopen` | boolean | 0 | izin buka nilai |
| `academic.active_curriculum_only` | boolean | 1 | hanya kurikulum aktif |
| `academic.default_grade_scale` | text | `default` | skala nilai default |

---

## 4. Katalog Tabel Baru

| Domain | Tabel | Fase | Wajib/Opsional |
|---|---|---|---|
| Organisasi | `academic_levels` | 2 | Wajib |
| Organisasi | `faculties` | 2 | Wajib |
| Organisasi | `study_programs` | 2 | Wajib |
| Periode | `academic_years` | 2 | Wajib |
| Periode | `semesters` | 2 | Wajib |
| Periode | `academic_calendars` | 2 | Wajib |
| Periode | `admission_waves` | 2 | Opsional |
| SDM | `lecturers` | 3 | Wajib |
| Mahasiswa | `students` | 3 | Wajib |
| Mahasiswa | `student_academic_histories` | 3 | Wajib |
| Mahasiswa | `student_registrations` | 4 | Wajib |
| Mahasiswa | `student_academic_advisors` | 4 | Wajib |
| Kurikulum | `curriculums` | 3 | Wajib |
| Kurikulum | `courses` | 3 | Wajib |
| Kurikulum | `curriculum_courses` | 3 | Wajib |
| Kurikulum | `course_prerequisites` | 3 | Wajib |
| Kelas | `buildings` | 2 | Wajib |
| Kelas | `rooms` | 2 | Wajib |
| Kelas | `class_types` | 2 | Wajib |
| Kelas | `class_offerings` | 4 | Wajib |
| Kelas | `teaching_assignments` | 4 | Wajib |
| Kelas | `class_participants` | 4 | Wajib |
| Kelas | `schedules` | 4 | Wajib |
| Aktivitas | `study_plan_cards` | 4 | Wajib |
| Aktivitas | `study_plan_details` | 4 | Wajib |
| Aktivitas | `study_plan_histories` | 4 | Wajib |
| Aktivitas | `attendance_sessions` | 5 | Wajib |
| Aktivitas | `attendances` | 5 | Wajib |
| Penilaian | `assessment_components` | 5 | Wajib |
| Penilaian | `student_assessments` | 5 | Wajib |
| Penilaian | `course_grades` | 5 | Wajib |
| Penilaian | `grade_scales` | 5 | Wajib |
| Hasil | `semester_results` | 6 | Wajib |
| Hasil | `transcript_snapshots` | 6 | Opsional |
| Keuangan | `billing_types` | 7 | Opsional |
| Keuangan | `student_bills` | 7 | Opsional |
| Keuangan | `payment_records` | 7 | Opsional |
| Informasi | `announcements` | 7 | Wajib |
| Informasi | `announcement_targets` | 7 | Wajib |
| Informasi | `announcement_reads` | 7 | Opsional |
| Informasi | `notifications` | 7 | Opsional |

Total tabel baru: **41 tabel** (35 wajib + 6 opsional: `admission_waves`, `transcript_snapshots`, `billing_types`, `student_bills`, `payment_records`, `notifications`).

---

## 5. Detail Tabel per Domain

### A. Organisasi

#### `academic_levels`

| Kolom | Tipe | Null | Default | Constraint |
|---|---|---|---|---|
| `id` | bigint unsigned | no | — | PK |
| `code` | varchar(20) | no | — | unique |
| `name` | varchar(100) | no | — | — |
| `is_active` | boolean | no | true | — |
| `created_at`, `updated_at` | timestamp | yes | — | — |

Contoh: D3, S1, S2, S3.

#### `faculties`

| Kolom | Tipe | Null | Default | Constraint |
|---|---|---|---|---|
| `id` | bigint unsigned | no | — | PK |
| `code` | varchar(20) | no | — | unique |
| `name` | varchar(255) | no | — | — |
| `dean_name` | varchar(255) | yes | null | — |
| `description` | text | yes | null | — |
| `is_active` | boolean | no | true | index |
| `created_at`, `updated_at` | timestamp | yes | — | — |
| `deleted_at` | timestamp | yes | null | soft delete |

#### `study_programs`

| Kolom | Tipe | Null | Default | Constraint |
|---|---|---|---|---|
| `id` | bigint unsigned | no | — | PK |
| `faculty_id` | bigint unsigned | no | — | FK `faculties.id`, restrict |
| `academic_level_id` | bigint unsigned | no | — | FK `academic_levels.id`, restrict |
| `code` | varchar(20) | no | — | unique |
| `name` | varchar(255) | no | — | — |
| `head_name` | varchar(255) | yes | null | — |
| `accreditation` | varchar(50) | yes | null | — |
| `total_sks_required` | smallint unsigned | yes | null | untuk kelulusan |
| `description` | text | yes | null | — |
| `is_active` | boolean | no | true | index |
| `created_at`, `updated_at` | timestamp | yes | — | — |
| `deleted_at` | timestamp | yes | null | soft delete |

Index: `faculty_id`, `academic_level_id`, `is_active`.
Catatan: `faculty_id` tidak diduplikasi di `students`; fakultas mahasiswa diturunkan dari prodi.

### B. Periode Akademik

#### `academic_years`

| Kolom | Tipe | Null | Default | Constraint |
|---|---|---|---|---|
| `id` | bigint unsigned | no | — | PK |
| `code` | varchar(20) | no | — | unique (contoh `2025/2026`) |
| `name` | varchar(100) | no | — | — |
| `start_date` | date | no | — | — |
| `end_date` | date | no | — | — |
| `is_active` | boolean | no | false | index |
| `created_at`, `updated_at` | timestamp | yes | — | — |

Aturan: hanya satu `is_active = true`; service menonaktifkan yang lain saat aktivasi.

#### `semesters`

| Kolom | Tipe | Null | Default | Constraint |
|---|---|---|---|---|
| `id` | bigint unsigned | no | — | PK |
| `academic_year_id` | bigint unsigned | no | — | FK `academic_years.id`, restrict |
| `code` | varchar(30) | no | — | unique (contoh `2025/2026-GANJIL`) |
| `name` | varchar(100) | no | — | — |
| `type` | enum(`ganjil`,`genap`,`antara`) | no | — | — |
| `start_date` | date | no | — | — |
| `end_date` | date | no | — | — |
| `registration_start` | date | yes | null | — |
| `registration_end` | date | yes | null | — |
| `krs_start` | date | yes | null | — |
| `krs_end` | date | yes | null | — |
| `is_active` | boolean | no | false | index |
| `created_at`, `updated_at` | timestamp | yes | — | — |

Unique: `(academic_year_id, type)`.
Aturan: hanya satu semester aktif; tanggal harus valid (`start <= end`).

#### `academic_calendars`

| Kolom | Tipe | Null | Default | Constraint |
|---|---|---|---|---|
| `id` | bigint unsigned | no | — | PK |
| `semester_id` | bigint unsigned | no | — | FK `semesters.id`, cascade |
| `title` | varchar(255) | no | — | — |
| `description` | text | yes | null | — |
| `event_type` | enum(`perkuliahan`,`ujian`,`libur`,`registrasi`,`krs`,`lainnya`) | no | `lainnya` | — |
| `start_date` | date | no | — | — |
| `end_date` | date | no | — | — |
| `is_active` | boolean | no | true | — |
| `created_at`, `updated_at` | timestamp | yes | — | — |

Index: `(semester_id, start_date)`.

#### `admission_waves` (opsional)

| Kolom | Tipe | Null | Default | Constraint |
|---|---|---|---|---|
| `id` | bigint unsigned | no | — | PK |
| `academic_year_id` | bigint unsigned | no | — | FK `academic_years.id`, restrict |
| `name` | varchar(255) | no | — | — |
| `start_date` | date | yes | null | — |
| `end_date` | date | yes | null | — |
| `is_active` | boolean | no | true | — |
| `created_at`, `updated_at` | timestamp | yes | — | — |

Unique: `(academic_year_id, name)`.

### C. SDM

#### `lecturers`

| Kolom | Tipe | Null | Default | Constraint |
|---|---|---|---|---|
| `id` | bigint unsigned | no | — | PK |
| `user_id` | bigint unsigned | yes | null | FK `users.id`, nullOnDelete, unique |
| `nidn` | varchar(30) | yes | null | unique |
| `nip` | varchar(30) | yes | null | unique |
| `name` | varchar(255) | no | — | index |
| `email` | varchar(255) | yes | null | index |
| `phone` | varchar(30) | yes | null | — |
| `study_program_id` | bigint unsigned | no | — | FK `study_programs.id`, restrict |
| `academic_position` | varchar(100) | yes | null | — |
| `employment_status` | varchar(50) | yes | null | — |
| `photo` | varchar(255) | yes | null | — |
| `is_active` | boolean | no | true | index |
| `created_at`, `updated_at` | timestamp | yes | — | — |
| `deleted_at` | timestamp | yes | null | soft delete |

Index: `study_program_id`, `is_active`, `name`.
Catatan: `email` tidak unique karena bisa sama dengan `users.email` atau kosong; jika akun login dibuat, sinkronkan lewat service. `nidn`/`nip` unique nullable (MySQL mengizinkan banyak NULL).
Catatan: `lecturer_study_programs` tidak dibuat pada fase awal. Home base ada di `study_program_id`; penugasan lintas prodi melalui `teaching_assignments`. Jika universitas memerlukan multi-home, tambahkan pivot di fase lanjut.

### D. Mahasiswa

#### `students`

| Kolom | Tipe | Null | Default | Constraint |
|---|---|---|---|---|
| `id` | bigint unsigned | no | — | PK |
| `user_id` | bigint unsigned | yes | null | FK `users.id`, nullOnDelete, unique |
| `nim` | varchar(30) | no | — | unique |
| `name` | varchar(255) | no | — | index |
| `birth_place` | varchar(100) | yes | null | — |
| `birth_date` | date | yes | null | — |
| `gender` | enum(`L`,`P`) | yes | null | — |
| `address` | text | yes | null | — |
| `email` | varchar(255) | yes | null | index |
| `phone` | varchar(30) | yes | null | — |
| `study_program_id` | bigint unsigned | no | — | FK `study_programs.id`, restrict |
| `entry_year` | smallint unsigned | no | — | index |
| `admission_path` | varchar(50) | yes | null | — |
| `admission_wave_id` | bigint unsigned | yes | null | FK `admission_waves.id`, nullOnDelete |
| `entry_date` | date | yes | null | — |
| `status` | enum(`active`,`leave`,`inactive`,`graduated`,`dropped_out`) | no | `active` | index |
| `photo` | varchar(255) | yes | null | — |
| `created_at`, `updated_at` | timestamp | yes | — | — |
| `deleted_at` | timestamp | yes | null | soft delete |

Index: `(study_program_id, entry_year)`, `status`, `name`.
Catatan: fakultas diturunkan dari `study_program_id`; jangan simpan `faculty_id` di sini agar tidak duplikasi. Perpindahan prodi dicatat di `student_academic_histories`.

#### `student_academic_histories`

| Kolom | Tipe | Null | Default | Constraint |
|---|---|---|---|---|
| `id` | bigint unsigned | no | — | PK |
| `student_id` | bigint unsigned | no | — | FK `students.id`, cascade |
| `study_program_id` | bigint unsigned | no | — | FK `study_programs.id`, restrict |
| `academic_year_id` | bigint unsigned | yes | null | FK `academic_years.id`, nullOnDelete |
| `semester_id` | bigint unsigned | yes | null | FK `semesters.id`, nullOnDelete |
| `status` | enum(`active`,`leave`,`inactive`,`graduated`,`dropped_out`) | yes | null | — |
| `decision_number` | varchar(100) | yes | null | — |
| `notes` | text | yes | null | — |
| `effective_date` | date | no | — | index |
| `created_by` | bigint unsigned | yes | null | FK `users.id`, nullOnDelete |
| `created_at`, `updated_at` | timestamp | yes | — | — |

Index: `(student_id, effective_date)`.

#### `student_registrations`

| Kolom | Tipe | Null | Default | Constraint |
|---|---|---|---|---|
| `id` | bigint unsigned | no | — | PK |
| `student_id` | bigint unsigned | no | — | FK `students.id`, cascade |
| `semester_id` | bigint unsigned | no | — | FK `semesters.id`, restrict |
| `status` | enum(`draft`,`submitted`,`verified`,`approved`,`rejected`) | no | `draft` | index |
| `registered_at` | datetime | yes | null | — |
| `verified_by` | bigint unsigned | yes | null | FK `users.id`, nullOnDelete |
| `verified_at` | datetime | yes | null | — |
| `notes` | text | yes | null | — |
| `created_at`, `updated_at` | timestamp | yes | — | — |

Unique: `(student_id, semester_id)`.
Index: `(semester_id, status)`.

#### `student_academic_advisors`

| Kolom | Tipe | Null | Default | Constraint |
|---|---|---|---|---|
| `id` | bigint unsigned | no | — | PK |
| `student_id` | bigint unsigned | no | — | FK `students.id`, cascade |
| `lecturer_id` | bigint unsigned | no | — | FK `lecturers.id`, restrict |
| `academic_year_id` | bigint unsigned | no | — | FK `academic_years.id`, restrict |
| `is_active` | boolean | no | true | index |
| `assigned_by` | bigint unsigned | yes | null | FK `users.id`, nullOnDelete |
| `created_at`, `updated_at` | timestamp | yes | — | — |

Unique: `(student_id, academic_year_id)`.
Index: `(lecturer_id, academic_year_id)`.
Catatan: KRS semester mencari advisor melalui `semesters.academic_year_id`.

### E. Kurikulum

#### `curriculums`

| Kolom | Tipe | Null | Default | Constraint |
|---|---|---|---|---|
| `id` | bigint unsigned | no | — | PK |
| `study_program_id` | bigint unsigned | no | — | FK `study_programs.id`, restrict |
| `academic_year_id` | bigint unsigned | no | — | FK `academic_years.id`, restrict |
| `code` | varchar(50) | no | — | unique |
| `name` | varchar(255) | no | — | — |
| `description` | text | yes | null | — |
| `is_active` | boolean | no | false | index |
| `created_at`, `updated_at` | timestamp | yes | — | — |
| `deleted_at` | timestamp | yes | null | soft delete |

Index: `(study_program_id, is_active)`.
Aturan: satu kurikulum aktif per prodi; aktivasi dilakukan di service (transaksi + deaktivasi yang lain).

#### `courses`

| Kolom | Tipe | Null | Default | Constraint |
|---|---|---|---|---|
| `id` | bigint unsigned | no | — | PK |
| `study_program_id` | bigint unsigned | yes | null | FK `study_programs.id`, nullOnDelete (null = MK universitas) |
| `code` | varchar(30) | no | — | unique |
| `name` | varchar(255) | no | — | index |
| `sks` | tinyint unsigned | no | — | > 0 |
| `semester_recommended` | tinyint unsigned | yes | null | 1–8 |
| `type` | enum(`wajib`,`pilihan`,`mkwu`,`praktikum`,`lainnya`) | no | `wajib` | index |
| `description` | text | yes | null | — |
| `is_active` | boolean | no | true | index |
| `created_at`, `updated_at` | timestamp | yes | — | — |
| `deleted_at` | timestamp | yes | null | soft delete |

Catatan: kode MK global unique (usulan). Jika universitas memakai kode per prodi, ubah menjadi unique `(study_program_id, code)` — lihat OPEN QUESTION.

#### `curriculum_courses`

| Kolom | Tipe | Null | Default | Constraint |
|---|---|---|---|---|
| `id` | bigint unsigned | no | — | PK |
| `curriculum_id` | bigint unsigned | no | — | FK `curriculums.id`, cascade |
| `course_id` | bigint unsigned | no | — | FK `courses.id`, restrict |
| `semester_no` | tinyint unsigned | no | — | 1–8 |
| `is_required` | boolean | no | true | — |
| `is_active` | boolean | no | true | index |
| `created_at`, `updated_at` | timestamp | yes | — | — |

Unique: `(curriculum_id, course_id)`.
Index: `(course_id, semester_no)`.
Catatan: SKS tidak diduplikasi; gunakan `courses.sks`. Snapshot SKS disimpan di `study_plan_details`/`course_grades`.

#### `course_prerequisites`

| Kolom | Tipe | Null | Default | Constraint |
|---|---|---|---|---|
| `id` | bigint unsigned | no | — | PK |
| `course_id` | bigint unsigned | no | — | FK `courses.id`, cascade |
| `prerequisite_course_id` | bigint unsigned | no | — | FK `courses.id`, cascade |
| `minimum_grade` | varchar(3) | yes | null | contoh `C` |
| `created_at`, `updated_at` | timestamp | yes | — | — |

Unique: `(course_id, prerequisite_course_id)`.
Validasi: `course_id != prerequisite_course_id`; cegah siklus prasyarat di service.

### F. Kelas dan Jadwal

#### `buildings`

| Kolom | Tipe | Null | Default | Constraint |
|---|---|---|---|---|
| `id` | bigint unsigned | no | — | PK |
| `code` | varchar(20) | no | — | unique |
| `name` | varchar(255) | no | — | — |
| `location` | varchar(255) | yes | null | — |
| `is_active` | boolean | no | true | — |
| `created_at`, `updated_at` | timestamp | yes | — | — |
| `deleted_at` | timestamp | yes | null | soft delete |

#### `rooms`

| Kolom | Tipe | Null | Default | Constraint |
|---|---|---|---|---|
| `id` | bigint unsigned | no | — | PK |
| `building_id` | bigint unsigned | yes | null | FK `buildings.id`, nullOnDelete |
| `code` | varchar(20) | no | — | unique |
| `name` | varchar(255) | no | — | — |
| `capacity` | integer unsigned | no | — | > 0 |
| `floor` | varchar(20) | yes | null | — |
| `is_active` | boolean | no | true | index |
| `created_at`, `updated_at` | timestamp | yes | — | — |
| `deleted_at` | timestamp | yes | null | soft delete |

Index: `building_id`.

#### `class_types`

| Kolom | Tipe | Null | Default | Constraint |
|---|---|---|---|---|
| `id` | bigint unsigned | no | — | PK |
| `code` | varchar(20) | no | — | unique |
| `name` | varchar(100) | no | — | — |
| `is_active` | boolean | no | true | — |
| `created_at`, `updated_at` | timestamp | yes | — | — |

Contoh: Reguler, Karyawan, Internasional.

#### `class_offerings`

| Kolom | Tipe | Null | Default | Constraint |
|---|---|---|---|---|
| `id` | bigint unsigned | no | — | PK |
| `semester_id` | bigint unsigned | no | — | FK `semesters.id`, restrict |
| `course_id` | bigint unsigned | no | — | FK `courses.id`, restrict |
| `study_program_id` | bigint unsigned | no | — | FK `study_programs.id`, restrict |
| `curriculum_id` | bigint unsigned | yes | null | FK `curriculums.id`, nullOnDelete |
| `class_type_id` | bigint unsigned | yes | null | FK `class_types.id`, nullOnDelete |
| `class_code` | varchar(10) | no | — | contoh `A`, `B` |
| `capacity` | integer unsigned | no | — | > 0 |
| `room_id` | bigint unsigned | yes | null | FK `rooms.id`, nullOnDelete |
| `is_active` | boolean | no | true | index |
| `created_at`, `updated_at` | timestamp | yes | — | — |

Unique: `(semester_id, course_id, study_program_id, class_code)`.
Index: `(semester_id, study_program_id)`, `course_id`.

#### `teaching_assignments`

| Kolom | Tipe | Null | Default | Constraint |
|---|---|---|---|---|
| `id` | bigint unsigned | no | — | PK |
| `class_offering_id` | bigint unsigned | no | — | FK `class_offerings.id`, cascade |
| `lecturer_id` | bigint unsigned | no | — | FK `lecturers.id`, restrict |
| `role` | enum(`utama`,`anggota`,`praktikum`) | no | `utama` | — |
| `is_active` | boolean | no | true | — |
| `created_at`, `updated_at` | timestamp | yes | — | — |

Unique: `(class_offering_id, lecturer_id, role)`.
Index: `(lecturer_id, is_active)`.

#### `class_participants`

| Kolom | Tipe | Null | Default | Constraint |
|---|---|---|---|---|
| `id` | bigint unsigned | no | — | PK |
| `class_offering_id` | bigint unsigned | no | — | FK `class_offerings.id`, cascade |
| `student_id` | bigint unsigned | no | — | FK `students.id`, cascade |
| `status` | enum(`active`,`dropped`) | no | `active` | index |
| `enrolled_at` | datetime | yes | null | — |
| `dropped_at` | datetime | yes | null | — |
| `created_at`, `updated_at` | timestamp | yes | — | — |

Unique: `(class_offering_id, student_id)`.
Index: `(student_id, status)`.
Catatan: `class_participants` adalah hasil final KRS approved; sinkronkan dengan `study_plan_details` di service.

#### `schedules`

| Kolom | Tipe | Null | Default | Constraint |
|---|---|---|---|---|
| `id` | bigint unsigned | no | — | PK |
| `class_offering_id` | bigint unsigned | no | — | FK `class_offerings.id`, cascade |
| `room_id` | bigint unsigned | no | — | FK `rooms.id`, restrict |
| `day_of_week` | tinyint unsigned | no | — | 1=Senin … 7=Minggu |
| `start_time` | time | no | — | — |
| `end_time` | time | no | — | > `start_time` |
| `is_active` | boolean | no | true | index |
| `created_at`, `updated_at` | timestamp | yes | — | — |

Index: `(class_offering_id, day_of_week)`, `(room_id, day_of_week, start_time, end_time)`.
Validasi konflik di service: ruangan, dosen (via `teaching_assignments`), dan kelas.

### G. Aktivitas Akademik

#### `study_plan_cards`

| Kolom | Tipe | Null | Default | Constraint |
|---|---|---|---|---|
| `id` | bigint unsigned | no | — | PK |
| `student_id` | bigint unsigned | no | — | FK `students.id`, cascade |
| `semester_id` | bigint unsigned | no | — | FK `semesters.id`, restrict |
| `academic_advisor_id` | bigint unsigned | yes | null | FK `lecturers.id`, nullOnDelete |
| `status` | enum(`draft`,`submitted`,`approved`,`rejected`,`revised`) | no | `draft` | index |
| `total_sks` | smallint unsigned | no | 0 | — |
| `submitted_at` | datetime | yes | null | — |
| `reviewed_by` | bigint unsigned | yes | null | FK `users.id`, nullOnDelete |
| `reviewed_at` | datetime | yes | null | — |
| `rejection_reason` | text | yes | null | — |
| `created_at`, `updated_at` | timestamp | yes | — | — |

Unique: `(student_id, semester_id)`.
Index: `(semester_id, status)`, `academic_advisor_id`.

#### `study_plan_details`

| Kolom | Tipe | Null | Default | Constraint |
|---|---|---|---|---|
| `id` | bigint unsigned | no | — | PK |
| `study_plan_card_id` | bigint unsigned | no | — | FK `study_plan_cards.id`, cascade |
| `class_offering_id` | bigint unsigned | no | — | FK `class_offerings.id`, restrict |
| `sks_snapshot` | tinyint unsigned | no | — | snapshot dari `courses.sks` |
| `status` | enum(`active`,`dropped`) | no | `active` | index |
| `created_at`, `updated_at` | timestamp | yes | — | — |

Unique: `(study_plan_card_id, class_offering_id)`.
Index: `class_offering_id`.

#### `study_plan_histories`

| Kolom | Tipe | Null | Default | Constraint |
|---|---|---|---|---|
| `id` | bigint unsigned | no | — | PK |
| `study_plan_card_id` | bigint unsigned | no | — | FK `study_plan_cards.id`, cascade |
| `action` | varchar(50) | no | — | `created`,`submitted`,`approved`,`rejected`,`revised`,`dropped` |
| `from_status` | varchar(20) | yes | null | — |
| `to_status` | varchar(20) | yes | null | — |
| `notes` | text | yes | null | — |
| `acted_by` | bigint unsigned | yes | null | FK `users.id`, nullOnDelete |
| `created_at`, `updated_at` | timestamp | yes | — | — |

Index: `(study_plan_card_id, created_at)`.

#### `attendance_sessions`

| Kolom | Tipe | Null | Default | Constraint |
|---|---|---|---|---|
| `id` | bigint unsigned | no | — | PK |
| `class_offering_id` | bigint unsigned | no | — | FK `class_offerings.id`, cascade |
| `meeting_no` | smallint unsigned | no | — | — |
| `session_date` | date | no | — | index |
| `start_time` | time | yes | null | — |
| `end_time` | time | yes | null | — |
| `topic` | varchar(255) | yes | null | — |
| `status` | enum(`scheduled`,`open`,`closed`) | no | `scheduled` | index |
| `opened_by` | bigint unsigned | yes | null | FK `users.id`, nullOnDelete |
| `closed_by` | bigint unsigned | yes | null | FK `users.id`, nullOnDelete |
| `created_at`, `updated_at` | timestamp | yes | — | — |

Unique: `(class_offering_id, meeting_no)`.
Index: `(class_offering_id, session_date)`.

#### `attendances`

| Kolom | Tipe | Null | Default | Constraint |
|---|---|---|---|---|
| `id` | bigint unsigned | no | — | PK |
| `attendance_session_id` | bigint unsigned | no | — | FK `attendance_sessions.id`, cascade |
| `student_id` | bigint unsigned | no | — | FK `students.id`, cascade |
| `status` | enum(`hadir`,`izin`,`sakit`,`alpa`) | no | `alpa` | index |
| `note` | text | yes | null | — |
| `recorded_by` | bigint unsigned | yes | null | FK `users.id`, nullOnDelete |
| `corrected_at` | datetime | yes | null | — |
| `correction_note` | text | yes | null | — |
| `created_at`, `updated_at` | timestamp | yes | — | — |

Unique: `(attendance_session_id, student_id)`.
Index: `(student_id, status)`.

### H. Penilaian

#### `grade_scales`

| Kolom | Tipe | Null | Default | Constraint |
|---|---|---|---|---|
| `id` | bigint unsigned | no | — | PK |
| `letter` | varchar(3) | no | — | unique |
| `label` | varchar(50) | yes | null | contoh `Sangat Baik` |
| `min_score` | decimal(5,2) | no | — | — |
| `max_score` | decimal(5,2) | no | — | — |
| `grade_point` | decimal(3,2) | no | — | 0–4 |
| `is_active` | boolean | no | true | — |
| `created_at`, `updated_at` | timestamp | yes | — | — |

Validasi: `min_score <= max_score`; rentang tidak tumpang tindih (service).
Contoh seed (bukan keputusan final): A 85–100 (4.00), A- 80–84.99 (3.75), B+ 75–79.99 (3.50), B 70–74.99 (3.00), B- 65–69.99 (2.75), C+ 60–64.99 (2.50), C 55–59.99 (2.00), D 40–54.99 (1.00), E 0–39.99 (0.00).

#### `assessment_components`

| Kolom | Tipe | Null | Default | Constraint |
|---|---|---|---|---|
| `id` | bigint unsigned | no | — | PK |
| `class_offering_id` | bigint unsigned | no | — | FK `class_offerings.id`, cascade |
| `name` | varchar(100) | no | — | — |
| `type` | enum(`tugas`,`kuis`,`uts`,`uas`,`praktikum`,`lainnya`) | no | — | — |
| `weight` | decimal(5,2) | no | — | persentase |
| `max_score` | decimal(5,2) | no | 100 | — |
| `sort_order` | smallint unsigned | no | 0 | — |
| `is_active` | boolean | no | true | — |
| `created_at`, `updated_at` | timestamp | yes | — | — |

Unique: `(class_offering_id, name)`.
Validasi: total `weight` komponen aktif = 100 (service).

#### `student_assessments`

| Kolom | Tipe | Null | Default | Constraint |
|---|---|---|---|---|
| `id` | bigint unsigned | no | — | PK |
| `assessment_component_id` | bigint unsigned | no | — | FK `assessment_components.id`, cascade |
| `student_id` | bigint unsigned | no | — | FK `students.id`, cascade |
| `score` | decimal(5,2) | yes | null | 0–`max_score` |
| `note` | text | yes | null | — |
| `graded_by` | bigint unsigned | yes | null | FK `users.id`, nullOnDelete |
| `graded_at` | datetime | yes | null | — |
| `created_at`, `updated_at` | timestamp | yes | — | — |

Unique: `(assessment_component_id, student_id)`.
Index: `student_id`.

#### `course_grades`

| Kolom | Tipe | Null | Default | Constraint |
|---|---|---|---|---|
| `id` | bigint unsigned | no | — | PK |
| `student_id` | bigint unsigned | no | — | FK `students.id`, cascade |
| `class_offering_id` | bigint unsigned | no | — | FK `class_offerings.id`, restrict |
| `semester_id` | bigint unsigned | no | — | FK `semesters.id`, restrict |
| `course_id` | bigint unsigned | no | — | FK `courses.id`, restrict |
| `course_code_snapshot` | varchar(30) | no | — | snapshot |
| `course_name_snapshot` | varchar(255) | no | — | snapshot |
| `sks_snapshot` | tinyint unsigned | no | — | snapshot |
| `final_score` | decimal(5,2) | yes | null | — |
| `letter_grade` | varchar(3) | yes | null | — |
| `grade_point` | decimal(3,2) | yes | null | — |
| `status` | enum(`draft`,`finalized`,`published`) | no | `draft` | index |
| `finalized_at` | datetime | yes | null | — |
| `finalized_by` | bigint unsigned | yes | null | FK `users.id`, nullOnDelete |
| `published_at` | datetime | yes | null | — |
| `published_by` | bigint unsigned | yes | null | FK `users.id`, nullOnDelete |
| `created_at`, `updated_at` | timestamp | yes | — | — |

Unique: `(student_id, class_offering_id)`.
Index: `(student_id, semester_id)`, `class_offering_id`, `status`.

#### `semester_results`

| Kolom | Tipe | Null | Default | Constraint |
|---|---|---|---|---|
| `id` | bigint unsigned | no | — | PK |
| `student_id` | bigint unsigned | no | — | FK `students.id`, cascade |
| `semester_id` | bigint unsigned | no | — | FK `semesters.id`, restrict |
| `total_sks` | smallint unsigned | no | 0 | — |
| `ips` | decimal(3,2) | no | 0 | — |
| `ipk` | decimal(3,2) | no | 0 | — |
| `computed_at` | datetime | no | — | — |
| `is_published` | boolean | no | false | index |
| `created_at`, `updated_at` | timestamp | yes | — | — |

Unique: `(student_id, semester_id)`.
Index: `semester_id`.

#### `transcript_snapshots` (opsional)

| Kolom | Tipe | Null | Default | Constraint |
|---|---|---|---|---|
| `id` | bigint unsigned | no | — | PK |
| `student_id` | bigint unsigned | no | — | FK `students.id`, cascade |
| `generated_at` | datetime | no | — | — |
| `total_sks` | smallint unsigned | no | 0 | — |
| `total_grade_points` | decimal(8,2) | no | 0 | — |
| `ipk` | decimal(3,2) | no | 0 | — |
| `graduation_status` | varchar(50) | yes | null | — |
| `payload` | json | no | — | snapshot baris transkrip |
| `generated_by` | bigint unsigned | yes | null | FK `users.id`, nullOnDelete |
| `created_at`, `updated_at` | timestamp | yes | — | — |

Index: `(student_id, generated_at)`.
Catatan: transkrip dapat dihasilkan dinamis dari `course_grades`; snapshot hanya untuk arsip/resmi.

### I. Keuangan (opsional)

#### `billing_types`

| Kolom | Tipe | Null | Default | Constraint |
|---|---|---|---|---|
| `id` | bigint unsigned | no | — | PK |
| `code` | varchar(30) | no | — | unique |
| `name` | varchar(255) | no | — | — |
| `default_amount` | decimal(15,2) | no | 0 | — |
| `is_active` | boolean | no | true | — |
| `created_at`, `updated_at` | timestamp | yes | — | — |

#### `student_bills`

| Kolom | Tipe | Null | Default | Constraint |
|---|---|---|---|---|
| `id` | bigint unsigned | no | — | PK |
| `student_id` | bigint unsigned | no | — | FK `students.id`, cascade |
| `semester_id` | bigint unsigned | no | — | FK `semesters.id`, restrict |
| `billing_type_id` | bigint unsigned | no | — | FK `billing_types.id`, restrict |
| `amount` | decimal(15,2) | no | 0 | — |
| `due_date` | date | yes | null | — |
| `status` | enum(`unpaid`,`partial`,`paid`,`waived`) | no | `unpaid` | index |
| `description` | text | yes | null | — |
| `created_at`, `updated_at` | timestamp | yes | — | — |

Unique: `(student_id, semester_id, billing_type_id)`.

#### `payment_records`

| Kolom | Tipe | Null | Default | Constraint |
|---|---|---|---|---|
| `id` | bigint unsigned | no | — | PK |
| `student_bill_id` | bigint unsigned | no | — | FK `student_bills.id`, cascade |
| `amount` | decimal(15,2) | no | — | > 0 |
| `paid_at` | datetime | no | — | — |
| `method` | varchar(50) | yes | null | — |
| `reference_no` | varchar(100) | yes | null | unique |
| `proof_path` | varchar(255) | yes | null | — |
| `status` | enum(`pending`,`verified`,`rejected`) | no | `pending` | index |
| `verified_by` | bigint unsigned | yes | null | FK `users.id`, nullOnDelete |
| `verified_at` | datetime | yes | null | — |
| `notes` | text | yes | null | — |
| `created_at`, `updated_at` | timestamp | yes | — | — |

Index: `student_bill_id`.

### J. Informasi

#### `announcements`

| Kolom | Tipe | Null | Default | Constraint |
|---|---|---|---|---|
| `id` | bigint unsigned | no | — | PK |
| `title` | varchar(255) | no | — | — |
| `slug` | varchar(255) | no | — | unique |
| `content` | longText | no | — | — |
| `audience_scope` | enum(`all`,`role`,`faculty`,`study_program`,`cohort`,`user`) | no | `all` | index |
| `publish_start` | datetime | yes | null | index |
| `publish_end` | datetime | yes | null | — |
| `is_active` | boolean | no | true | index |
| `created_by` | bigint unsigned | yes | null | FK `users.id`, nullOnDelete |
| `created_at`, `updated_at` | timestamp | yes | — | — |
| `deleted_at` | timestamp | yes | null | soft delete |

#### `announcement_targets`

| Kolom | Tipe | Null | Default | Constraint |
|---|---|---|---|---|
| `id` | bigint unsigned | no | — | PK |
| `announcement_id` | bigint unsigned | no | — | FK `announcements.id`, cascade |
| `target_type` | enum(`role`,`faculty`,`study_program`,`cohort`,`user`) | no | — | — |
| `target_id` | bigint unsigned | no | — | ID target (polymorphic, divalidasi aplikasi) |
| `created_at`, `updated_at` | timestamp | yes | — | — |

Unique: `(announcement_id, target_type, target_id)`.
Index: `(target_type, target_id)`.
Catatan: `target_id` tidak memakai FK karena polymorphic. Validasi tipe/id dilakukan di service. Jika ingin FK ketat, pecah menjadi kolom nullable per tipe (role_id, faculty_id, study_program_id, user_id, cohort_year).

#### `announcement_reads`

| Kolom | Tipe | Null | Default | Constraint |
|---|---|---|---|---|
| `id` | bigint unsigned | no | — | PK |
| `announcement_id` | bigint unsigned | no | — | FK `announcements.id`, cascade |
| `user_id` | bigint unsigned | no | — | FK `users.id`, cascade |
| `read_at` | datetime | no | — | — |

Unique: `(announcement_id, user_id)`.

#### `notifications` (opsional, standar Laravel)

| Kolom | Tipe | Null | Default | Constraint |
|---|---|---|---|---|
| `id` | uuid | no | — | PK |
| `type` | varchar(255) | no | — | — |
| `notifiable_type` | varchar(255) | no | — | morph |
| `notifiable_id` | bigint unsigned | no | — | morph |
| `data` | text | no | — | JSON |
| `read_at` | timestamp | yes | null | — |
| `created_at`, `updated_at` | timestamp | yes | — | — |

Index: `(notifiable_type, notifiable_id)`.

---

## 6. ERD

### 6.1 Overview relasi inti

```mermaid
erDiagram
    FACULTIES ||--o{ STUDY_PROGRAMS : has
    ACADEMIC_LEVELS ||--o{ STUDY_PROGRAMS : level
    ACADEMIC_YEARS ||--o{ SEMESTERS : contains
    SEMESTERS ||--o{ ACADEMIC_CALENDARS : has
    STUDY_PROGRAMS ||--o{ LECTURERS : home_base
    STUDY_PROGRAMS ||--o{ STUDENTS : enrolls
    STUDY_PROGRAMS ||--o{ CURRICULUMS : owns
    ACADEMIC_YEARS ||--o{ CURRICULUMS : curriculum_year
    CURRICULUMS ||--o{ CURRICULUM_COURSES : contains
    COURSES ||--o{ CURRICULUM_COURSES : included
    COURSES ||--o{ COURSE_PREREQUISITES : requires
    SEMESTERS ||--o{ CLASS_OFFERINGS : offers
    COURSES ||--o{ CLASS_OFFERINGS : offered
    STUDY_PROGRAMS ||--o{ CLASS_OFFERINGS : target
    CLASS_OFFERINGS ||--o{ TEACHING_ASSIGNMENTS : taught_by
    LECTURERS ||--o{ TEACHING_ASSIGNMENTS : teaches
    CLASS_OFFERINGS ||--o{ CLASS_PARTICIPANTS : has
    STUDENTS ||--o{ CLASS_PARTICIPANTS : joins
    CLASS_OFFERINGS ||--o{ SCHEDULES : scheduled
    ROOMS ||--o{ SCHEDULES : used_in
    BUILDINGS ||--o{ ROOMS : contains
    STUDENTS ||--o{ STUDENT_REGISTRATIONS : registers
    SEMESTERS ||--o{ STUDENT_REGISTRATIONS : period
    STUDENTS ||--o{ STUDY_PLAN_CARDS : plans
    SEMESTERS ||--o{ STUDY_PLAN_CARDS : period
    STUDY_PLAN_CARDS ||--o{ STUDY_PLAN_DETAILS : contains
    CLASS_OFFERINGS ||--o{ STUDY_PLAN_DETAILS : selected
    STUDY_PLAN_CARDS ||--o{ STUDY_PLAN_HISTORIES : logs
    CLASS_OFFERINGS ||--o{ ATTENDANCE_SESSIONS : has
    ATTENDANCE_SESSIONS ||--o{ ATTENDANCES : records
    STUDENTS ||--o{ ATTENDANCES : attends
    CLASS_OFFERINGS ||--o{ ASSESSMENT_COMPONENTS : has
    ASSESSMENT_COMPONENTS ||--o{ STUDENT_ASSESSMENTS : scores
    STUDENTS ||--o{ STUDENT_ASSESSMENTS : receives
    STUDENTS ||--o{ COURSE_GRADES : earns
    CLASS_OFFERINGS ||--o{ COURSE_GRADES : produces
    SEMESTERS ||--o{ COURSE_GRADES : period
    STUDENTS ||--o{ SEMESTER_RESULTS : has
    SEMESTERS ||--o{ SEMESTER_RESULTS : period
    STUDENTS ||--o{ STUDENT_BILLS : billed
    STUDENT_BILLS ||--o{ PAYMENT_RECORDS : paid_by
    ANNOUNCEMENTS ||--o{ ANNOUNCEMENT_TARGETS : targets
    ANNOUNCEMENTS ||--o{ ANNOUNCEMENT_READS : read_by
```

### 6.2 ERD akademik inti

```mermaid
erDiagram
    FACULTIES {
        bigint id PK
        string code UK
        string name
    }
    STUDY_PROGRAMS {
        bigint id PK
        bigint faculty_id FK
        bigint academic_level_id FK
        string code UK
        string name
        int total_sks_required
    }
    ACADEMIC_YEARS {
        bigint id PK
        string code UK
        date start_date
        date end_date
        boolean is_active
    }
    SEMESTERS {
        bigint id PK
        bigint academic_year_id FK
        string code UK
        string type
        boolean is_active
    }
    STUDENTS {
        bigint id PK
        bigint user_id FK
        bigint study_program_id FK
        string nim UK
        string name
        int entry_year
        string status
    }
    LECTURERS {
        bigint id PK
        bigint user_id FK
        bigint study_program_id FK
        string nidn UK
        string name
    }
    CURRICULUMS {
        bigint id PK
        bigint study_program_id FK
        bigint academic_year_id FK
        string code UK
        boolean is_active
    }
    COURSES {
        bigint id PK
        bigint study_program_id FK
        string code UK
        string name
        int sks
        string type
    }
    CLASS_OFFERINGS {
        bigint id PK
        bigint semester_id FK
        bigint course_id FK
        bigint study_program_id FK
        string class_code
        int capacity
    }
    SCHEDULES {
        bigint id PK
        bigint class_offering_id FK
        bigint room_id FK
        int day_of_week
        time start_time
        time end_time
    }

    FACULTIES ||--o{ STUDY_PROGRAMS : has
    STUDY_PROGRAMS ||--o{ STUDENTS : enrolls
    STUDY_PROGRAMS ||--o{ LECTURERS : home_base
    ACADEMIC_YEARS ||--o{ SEMESTERS : contains
    STUDY_PROGRAMS ||--o{ CURRICULUMS : owns
    CURRICULUMS ||--o{ COURSES : via_curriculum_courses
    SEMESTERS ||--o{ CLASS_OFFERINGS : offers
    COURSES ||--o{ CLASS_OFFERINGS : offered
    CLASS_OFFERINGS ||--o{ SCHEDULES : scheduled
```

### 6.3 ERD KRS, presensi, dan penilaian

```mermaid
erDiagram
    STUDENTS {
        bigint id PK
        string nim UK
    }
    CLASS_OFFERINGS {
        bigint id PK
        string class_code
        int capacity
    }
    STUDY_PLAN_CARDS {
        bigint id PK
        bigint student_id FK
        bigint semester_id FK
        string status
        int total_sks
    }
    STUDY_PLAN_DETAILS {
        bigint id PK
        bigint study_plan_card_id FK
        bigint class_offering_id FK
        int sks_snapshot
        string status
    }
    ATTENDANCE_SESSIONS {
        bigint id PK
        bigint class_offering_id FK
        int meeting_no
        date session_date
        string status
    }
    ATTENDANCES {
        bigint id PK
        bigint attendance_session_id FK
        bigint student_id FK
        string status
    }
    ASSESSMENT_COMPONENTS {
        bigint id PK
        bigint class_offering_id FK
        string name
        string type
        decimal weight
    }
    STUDENT_ASSESSMENTS {
        bigint id PK
        bigint assessment_component_id FK
        bigint student_id FK
        decimal score
    }
    COURSE_GRADES {
        bigint id PK
        bigint student_id FK
        bigint class_offering_id FK
        decimal final_score
        string letter_grade
        decimal grade_point
        string status
    }
    SEMESTER_RESULTS {
        bigint id PK
        bigint student_id FK
        bigint semester_id FK
        int total_sks
        decimal ips
        decimal ipk
    }

    STUDENTS ||--o{ STUDY_PLAN_CARDS : plans
    STUDY_PLAN_CARDS ||--o{ STUDY_PLAN_DETAILS : contains
    CLASS_OFFERINGS ||--o{ STUDY_PLAN_DETAILS : selected
    CLASS_OFFERINGS ||--o{ ATTENDANCE_SESSIONS : has
    ATTENDANCE_SESSIONS ||--o{ ATTENDANCES : records
    STUDENTS ||--o{ ATTENDANCES : attends
    CLASS_OFFERINGS ||--o{ ASSESSMENT_COMPONENTS : has
    ASSESSMENT_COMPONENTS ||--o{ STUDENT_ASSESSMENTS : scores
    STUDENTS ||--o{ STUDENT_ASSESSMENTS : receives
    STUDENTS ||--o{ COURSE_GRADES : earns
    CLASS_OFFERINGS ||--o{ COURSE_GRADES : produces
    STUDENTS ||--o{ SEMESTER_RESULTS : has
```

### 6.4 ERD keuangan dan informasi

```mermaid
erDiagram
    STUDENTS ||--o{ STUDENT_BILLS : billed
    BILLING_TYPES ||--o{ STUDENT_BILLS : type
    SEMESTERS ||--o{ STUDENT_BILLS : period
    STUDENT_BILLS ||--o{ PAYMENT_RECORDS : payments
    ANNOUNCEMENTS ||--o{ ANNOUNCEMENT_TARGETS : targets
    ANNOUNCEMENTS ||--o{ ANNOUNCEMENT_READS : reads
    USERS ||--o{ ANNOUNCEMENT_READS : reads

    STUDENT_BILLS {
        bigint id PK
        bigint student_id FK
        bigint semester_id FK
        bigint billing_type_id FK
        decimal amount
        string status
    }
    PAYMENT_RECORDS {
        bigint id PK
        bigint student_bill_id FK
        decimal amount
        datetime paid_at
        string status
    }
    ANNOUNCEMENTS {
        bigint id PK
        string title
        string audience_scope
        boolean is_active
    }
    ANNOUNCEMENT_TARGETS {
        bigint id PK
        bigint announcement_id FK
        string target_type
        bigint target_id
    }
```

---

## 7. Index dan Unique Constraint Penting

| Tabel | Unique | Index |
|---|---|---|
| `faculties` | `code` | `is_active` |
| `study_programs` | `code` | `faculty_id`, `academic_level_id`, `is_active` |
| `academic_years` | `code` | `is_active` |
| `semesters` | `code`, `(academic_year_id, type)` | `is_active` |
| `lecturers` | `user_id`, `nidn`, `nip` | `study_program_id`, `is_active`, `name` |
| `students` | `user_id`, `nim` | `(study_program_id, entry_year)`, `status`, `name` |
| `student_registrations` | `(student_id, semester_id)` | `(semester_id, status)` |
| `student_academic_advisors` | `(student_id, academic_year_id)` | `(lecturer_id, academic_year_id)` |
| `curriculums` | `code` | `(study_program_id, is_active)` |
| `courses` | `code` | `study_program_id`, `is_active`, `name` |
| `curriculum_courses` | `(curriculum_id, course_id)` | `(course_id, semester_no)` |
| `course_prerequisites` | `(course_id, prerequisite_course_id)` | `prerequisite_course_id` |
| `class_offerings` | `(semester_id, course_id, study_program_id, class_code)` | `(semester_id, study_program_id)`, `course_id` |
| `teaching_assignments` | `(class_offering_id, lecturer_id, role)` | `(lecturer_id, is_active)` |
| `class_participants` | `(class_offering_id, student_id)` | `(student_id, status)` |
| `schedules` | — | `(class_offering_id, day_of_week)`, `(room_id, day_of_week, start_time, end_time)` |
| `study_plan_cards` | `(student_id, semester_id)` | `(semester_id, status)`, `academic_advisor_id` |
| `study_plan_details` | `(study_plan_card_id, class_offering_id)` | `class_offering_id` |
| `attendance_sessions` | `(class_offering_id, meeting_no)` | `(class_offering_id, session_date)` |
| `attendances` | `(attendance_session_id, student_id)` | `(student_id, status)` |
| `assessment_components` | `(class_offering_id, name)` | `class_offering_id` |
| `student_assessments` | `(assessment_component_id, student_id)` | `student_id` |
| `course_grades` | `(student_id, class_offering_id)` | `(student_id, semester_id)`, `class_offering_id`, `status` |
| `semester_results` | `(student_id, semester_id)` | `semester_id` |
| `student_bills` | `(student_id, semester_id, billing_type_id)` | `status`, `due_date` |
| `payment_records` | `reference_no` | `student_bill_id`, `status` |
| `announcement_targets` | `(announcement_id, target_type, target_id)` | `(target_type, target_id)` |
| `announcement_reads` | `(announcement_id, user_id)` | — |

---

## 8. Aturan Integritas Data

### 8.1 Foreign key actions

| Relasi | Action | Alasan |
|---|---|---|
| Master → transaksi | `restrict` | mencegah hapus data yang sudah dipakai |
| Parent → child detail | `cascade` | detail tidak bermakna tanpa parent |
| Referensi opsional | `nullOnDelete` | histori tetap ada |
| `users` → `activity_logs`/`media` | `nullOnDelete` | audit tetap ada meski user dihapus |

### 8.2 Validasi service (tidak bisa hanya mengandalkan DB)

1. Hanya satu tahun akademik/semester/kurikulum aktif per konteks.
2. Total bobot komponen nilai = 100.
3. Rentang `grade_scales` tidak tumpang tindih.
4. Prasyarat tidak boleh siklus.
5. Jadwal tidak bentrok (ruangan, dosen, kelas).
6. KRS: SKS, prasyarat, kelulusan, kuota, jadwal, registrasi.
7. Kapasitas kelas tidak melebihi kapasitas ruangan.
8. Mahasiswa hanya dapat terdaftar di kelas yang ditawarkan untuk prodi/semester yang sesuai.
9. Nilai akhir hanya dihitung dari komponen aktif.
10. Nilai final tidak boleh diubah tanpa izin reopen.
11. Pembayaran tidak boleh melebihi tagihan (kecuali kebijakan).
12. Status registrasi harus mengikuti alur.

### 8.3 Snapshot

| Tabel | Snapshot | Alasan |
|---|---|---|
| `study_plan_details` | `sks_snapshot` | SKS saat KRS |
| `course_grades` | `course_code_snapshot`, `course_name_snapshot`, `sks_snapshot` | transkrip tidak berubah saat master berubah |
| `semester_results` | `total_sks`, `ips`, `ipk` | KHS historis |
| `transcript_snapshots` | `payload` | arsip resmi |

---

## 9. Urutan Migration yang Disarankan

Batch 1 — fondasi organisasi/periode:

1. `academic_levels`
2. `faculties`
3. `study_programs`
4. `academic_years`
5. `semesters`
6. `academic_calendars`
7. `admission_waves` (opsional)
8. Alter `users` tambah `faculty_id`, `study_program_id`

Batch 2 — SDM dan mahasiswa:

9. `lecturers`
10. `students`
11. `student_academic_histories`
12. `student_academic_advisors`

Batch 3 — kurikulum:

13. `curriculums`
14. `courses`
15. `curriculum_courses`
16. `course_prerequisites`

Batch 4 — kelas dan jadwal:

17. `buildings`
18. `rooms`
19. `class_types`
20. `class_offerings`
21. `teaching_assignments`
22. `class_participants`
23. `schedules`

Batch 5 — registrasi dan KRS:

24. `student_registrations`
25. `study_plan_cards`
26. `study_plan_details`
27. `study_plan_histories`

Batch 6 — presensi dan penilaian:

28. `attendance_sessions`
29. `attendances`
30. `grade_scales`
31. `assessment_components`
32. `student_assessments`
33. `course_grades`

Batch 7 — hasil dan pendukung:

34. `semester_results`
35. `transcript_snapshots` (opsional)
36. `billing_types` (opsional)
37. `student_bills` (opsional)
38. `payment_records` (opsional)
39. `announcements`
40. `announcement_targets`
41. `announcement_reads`
42. `notifications` (opsional)
43. Unique index `role_menu(role_id, menu_id)`

Catatan: `student_registrations` dapat dibuat sebelum `study_plan_cards`; keduanya tidak saling FK. Urutan di atas menjaga dependensi inti.

---

## 10. Rencana Seeder

### 10.1 Seeder referensi

| Seeder | Isi |
|---|---|
| `AcademicLevelSeeder` | D3, S1, S2, S3 |
| `FacultySeeder` | data fakultas (dummy development, bukan data resmi) |
| `StudyProgramSeeder` | data prodi development |
| `AcademicYearSeeder` | tahun akademik development |
| `SemesterSeeder` | semester development |
| `GradeScaleSeeder` | skala nilai (contoh, wajib disetujui) |
| `AcademicSettingSeeder` | settings group `academic`/`university` |
| `SiaKaRoleAndMenuSeeder` | role + menu + permission SIAKA |
| `AcademicDemoSeeder` | data demo minimal untuk test/manual |

**Penting:** data dummy tidak boleh dianggap data resmi universitas. Seeder produksi harus memakai data yang disetujui.

### 10.2 Seeder role/menu

Gunakan pola idempotent `updateOrCreate`/`updateOrInsert` seperti `RoleAndMenuSeeder`. Jangan membuat tabel RBAC baru. Detail menu dan permission ada di `docs/SIAKA_ROLE_PERMISSION.md`.

### 10.3 Seeder konfigurasi

`AcademicSettingSeeder` mengisi key di `settings`, lalu memanggil `SettingService::clearCache()`. Tanpa clear cache, nilai lama bisa bertahan karena cache `rememberForever`.

---

## 11. Data Scope dan Policy

### 11.1 Sumber scope

| Role | Scope |
|---|---|
| `super-admin` | semua |
| `admin-akademik` | semua data akademik |
| `pimpinan` | semua read-only |
| `admin-fakultas` | `users.faculty_id` |
| `admin-prodi` | `users.study_program_id` |
| `dosen` | kelas dari `teaching_assignments`; advisee dari `student_academic_advisors` |
| `mahasiswa` | `students.user_id = auth()->id()` |
| `admin-keuangan` | semua data keuangan; identitas mahasiswa read-only |

### 11.2 Implementasi

- Tambah `AcademicScopeService` atau value object `AcademicScope` yang menghasilkan filter:
  - `faculty_id`
  - `study_program_id`
  - `lecturer_id`
  - `student_id`
- Repository menerima scope sebagai parameter (array/object) dan menerapkan `where`.
- Policy per model:
  - `StudentPolicy`: view/update/delete sesuai scope.
  - `StudyPlanCardPolicy`: mahasiswa hanya miliknya; dosen wali hanya advisee; admin prodi/fakultas sesuai scope.
  - `CourseGradePolicy`: dosen hanya kelas yang diampu; mahasiswa hanya nilai sendiri yang published.
  - `AttendancePolicy`: dosen hanya kelas yang diampu.
  - `ClassOfferingPolicy`: admin prodi/fakultas sesuai scope.
- Jangan hanya menyembunyikan tombol di Blade. Semua akses data harus dicek di controller/service/policy.

---

## 12. Potensi Konflik dan Keputusan

| Konflik | Keputusan desain | Catatan |
|---|---|---|
| `users` vs `students`/`lecturers` | pisahkan; `user_id` nullable unique | data akademik tidak masuk `users` |
| `faculty_id` di `students` | tidak disimpan; turunkan dari prodi | hindari duplikasi |
| `lecturer_study_programs` | tidak dibuat di fase awal | home prodi + teaching assignment |
| `academic_statuses` | tidak dibuat; pakai enum | state machine, bukan master bebas |
| `courses.code` global | usulan global unique | OPEN QUESTION |
| `class_participants` vs KRS detail | peserta = hasil approved; detail = rencana | sinkronisasi service |
| `semester_results` vs hitung ulang | simpan snapshot + bisa recompute | histori dan performa |
| `transcript_snapshots` | opsional | transkrip bisa dinamis |
| `announcement_targets` polymorphic | target_id tanpa FK | validasi service; alternatif kolom nullable |
| `role_menu` unique | tambah unique index | perlu dedupe |
| soft delete + unique | kode tidak boleh dipakai ulang | kebijakan arsip |

---

## 13. Kapasitas dan Performa

- Gunakan pagination server-side untuk `students`, `lecturers`, `course_grades`, `attendances`, `activity_logs`.
- Index composite untuk filter umum:
  - `students(study_program_id, entry_year, status)`
  - `class_offerings(semester_id, study_program_id)`
  - `course_grades(student_id, semester_id, status)`
  - `attendances(attendance_session_id, status)`
- Eager load relasi di repository (`with`) untuk menghindari N+1.
- Pertimbangkan tabel partisi untuk `attendances`/`activity_logs` jika data sangat besar (fase lanjut).
- Cache master reference (fakultas/prodi/tahun/semester) dengan invalidasi saat update.
- Gunakan queue untuk import mahasiswa, export laporan besar, dan notifikasi.

---

## 14. Ringkasan Keputusan yang Membutuhkan Persetujuan

1. Penambahan kolom `faculty_id`/`study_program_id` di `users`.
2. Unique index `role_menu(role_id, menu_id)`.
3. Kode mata kuliah global vs per prodi.
4. Struktur `announcement_targets` polymorphic vs kolom nullable.
5. Apakah `transcript_snapshots` diperlukan sejak awal.
6. Apakah modul keuangan masuk fase 7 atau ditunda.
7. Apakah `admission_waves` diperlukan.
8. Apakah multi-home dosen diperlukan (`lecturer_study_programs`).
9. Apakah status akademik cukup enum atau perlu tabel referensi.
10. Format dan aturan NIM/NIDN/NIP.

Detail keputusan ada di `docs/SIAKA_OPEN_QUESTIONS.md`.
