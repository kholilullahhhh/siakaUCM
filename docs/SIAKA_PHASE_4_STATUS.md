# SIAKA — Phase 4 Status Report

**Tanggal:** 6 Desember 2026
**Status:** Selesai untuk scope operasional akademik inti; penegakan prasyarat nilai dan batas SKS berbasis IPS menunggu modul nilai Phase 5–6.
**Basis:** `docs/SIAKA_IMPLEMENTATION_ROADMAP.md` section 7

---

## 1. Ringkasan

Phase 4 menjalankan semester berjalan dari penyiapan kelas sampai KRS final:

1. Delapan tabel baru: `class_offerings`, `teaching_assignments`, `schedules`, `class_participants`, `student_registrations`, `study_plan_cards`, `study_plan_details`, dan `study_plan_histories`.
2. CRUD penawaran kelas, dosen pengampu, dan jadwal dengan validasi konflik backend.
3. Registrasi semester satu langkah: `draft → submitted → approved/rejected`, dengan syarat mahasiswa aktif dan periode registrasi dibuka bila tanggal diatur.
4. KRS draft yang dapat diubah mahasiswa: tambah/drop kelas, hitung total SKS, submit, pemeriksaan, dan cetak PDF setelah disetujui.
5. Approval KRS oleh dosen wali advisee; admin akademik/admin prodi dapat memeriksa sebagai override operasional.
6. Persetujuan KRS membuat/mengaktifkan `class_participants` dalam transaksi dan mencatat `study_plan_histories`.
7. KRS approved dapat dibuka kembali oleh admin akademik/admin prodi dalam periode KRS dengan alasan wajib; peserta kelas diturunkan menjadi `dropped` dan dibuat ulang saat disetujui kembali.
8. Menu parent `perkuliahan` + tujuh menu anak dan setting batas SKS `academic.max_sks_default = 24`.

Keputusan yang dipakai (disetujui Product Owner, 6 Des 2026):

- Approval KRS oleh dosen wali; admin akademik/prodi sebagai override.
- Batas SKS tetap 24 melalui setting untuk Phase 4. Batas berbasis IPS ditunda sampai nilai tersedia.
- Registrasi satu langkah `submitted → approved/rejected`; syarat status aktif + periode dibuka. Syarat pembayaran tidak memblokir (`academic.registration_requires_payment = 0`).
- Revisi KRS approved hanya oleh admin prodi/akademik dalam periode KRS dengan alasan.
- Penegakan “prasyarat lulus” dan “mata kuliah belum lulus” ditunda sampai modul nilai Phase 5. Relasi prasyarat dan `minimum_grade` sudah disimpan sejak Phase 3, tetapi belum dibandingkan dengan nilai mahasiswa.

Tidak ada data kelas/jadwal/registrasi/KRS demo yang di-seed.

---

## 2. Status Task

| ID | Task | Status | Catatan |
|---|---|---|---|
| P4-01 | Migration 8 tabel Phase 4 | Selesai | Additive; constraint unik kelas diberi nama pendek agar aman di MySQL |
| P4-02 | Model, relasi, cast | Selesai | Konstanta status KRS/registrasi, hari jadwal, peran pengampu |
| P4-03 | Contract, repository, service | Selesai | 8 contract baru terdaftar di `AppServiceProvider` |
| P4-04 | Penawaran kelas | Selesai | Validasi kurikulum, mata kuliah aktif, kuota ≤ ruangan |
| P4-05 | Dosen pengampu | Selesai | Satu dosen utama aktif per kelas; dosen boleh lintas prodi |
| P4-06 | Jadwal | Selesai | Konflik ruangan, kelas, dan dosen pengampu ditolak |
| P4-07 | Registrasi semester | Selesai | Workflow draft/submitted/approved/rejected di service |
| P4-08 | KRS draft/detail | Selesai | Tambah/drop detail, snapshot SKS, total SKS tersimpan |
| P4-09 | Validasi KRS | Selesai sebagian | Registrasi, periode, kurikulum, duplikat, SKS, jadwal, kuota ditegakkan; lulus/prasyarat nilai ditunda |
| P4-10 | Approval KRS | Selesai | Approve/reject/revise dengan alasan untuk reject/revise; histori tersimpan |
| P4-11 | Peserta kelas | Selesai | Disinkronkan dari KRS approved; read-only di UI |
| P4-12 | Reopen KRS approved | Selesai | Admin prodi/akademik, dalam periode KRS, alasan wajib |
| P4-13 | Cetak KRS PDF | Selesai | Hanya untuk KRS approved; nama file disanitasi dari kode semester |
| P4-14 | Menu, permission, setting | Selesai | `AcademicPhase4Seeder`, idempotent |
| P4-15 | Test fitur Phase 4 | Selesai | 10 test baru di `AcademicPhase4Test` |

---

## 3. Skema yang Dibuat

| Tabel | Kolom penting | Constraint |
|---|---|---|
| `class_offerings` | `semester_id`, `course_id`, `study_program_id`, `curriculum_id`, `class_type_id`, `class_code`, `capacity`, `room_id`, `is_active` | Unik `(semester_id, course_id, study_program_id, class_code)` dengan nama `class_offerings_unique_class` |
| `teaching_assignments` | `class_offering_id`, `lecturer_id`, `role`, `is_active` | Unik `(class_offering_id, lecturer_id, role)` |
| `schedules` | `class_offering_id`, `room_id`, `day_of_week`, `start_time`, `end_time`, `is_active` | `end_time > start_time` divalidasi service; index konflik |
| `class_participants` | `class_offering_id`, `student_id`, `status`, `enrolled_at`, `dropped_at` | Unik `(class_offering_id, student_id)` |
| `student_registrations` | `student_id`, `semester_id`, `status`, `registered_at`, `verified_by`, `verified_at`, `notes` | Unik `(student_id, semester_id)` |
| `study_plan_cards` | `student_id`, `semester_id`, `academic_advisor_id`, `status`, `total_sks`, `submitted_at`, `reviewed_by`, `reviewed_at`, `rejection_reason` | Unik `(student_id, semester_id)` |
| `study_plan_details` | `study_plan_card_id`, `class_offering_id`, `sks_snapshot`, `status` | Unik `(study_plan_card_id, class_offering_id)` |
| `study_plan_histories` | `study_plan_card_id`, `action`, `from_status`, `to_status`, `notes`, `acted_by` | Index `(study_plan_card_id, created_at)` |

Status KRS yang dipakai: `draft`, `submitted`, `approved`, `rejected`, `revised`. Status detail/partisipan: `active`, `dropped`.

---

## 4. Aturan Bisnis yang Diterapkan

### Penawaran, pengampu, dan jadwal

1. Kelas hanya dapat dibuat untuk mata kuliah aktif yang terhubung dengan kurikulum program studi target (atau kurikulum eksplisit yang dipilih), dan mata kuliah harus berasal dari prodi target atau merupakan mata kuliah universitas.
2. Kuota kelas wajib positif dan tidak boleh melebihi kapasitas ruangan utama bila ruangan ditetapkan.
3. Kode kelas paralel unik per semester/mata kuliah/prodi.
4. Hanya satu dosen pengampu utama aktif per kelas. Dosen boleh ditugaskan lintas prodi.
5. Jadwal menolak bentrok pada ruangan yang sama, kelas yang sama, atau dosen pengampu yang sama pada hari dan rentang waktu yang tumpang tindih. Jadwal nonaktif tidak ikut memblokir.

### Registrasi semester

6. Satu registrasi per mahasiswa per semester.
7. Mahasiswa harus berstatus `active`; mahasiswa cuti/nonaktif/lulus/putus studi ditolak.
8. Jika semester memiliki `registration_start`/`registration_end`, registrasi hanya dapat dibuat/diajukan dalam rentang tersebut. Jika tanggal tidak diatur, periode dianggap tidak dikunci oleh data semester.
9. Transisi hanya melalui service: `draft/rejected → submitted → approved/rejected`. Alasan wajib saat menolak.

### KRS dan approval

10. KRS hanya dapat diisi bila registrasi semester mahasiswa berstatus `approved`, mahasiswa aktif, dan periode KRS dibuka bila tanggal diatur.
11. Kelas yang dipilih harus aktif, berasal dari semester dan program studi mahasiswa, dan mata kuliahnya terhubung dengan kurikulum mahasiswa. Bila mahasiswa belum memiliki `curriculum_id`, kelas harus terhubung dengan kurikulum mana pun milik prodinya.
12. Satu mata kuliah tidak boleh dipilih dalam dua kelas pada KRS yang sama. Detail yang di-drop dapat diaktifkan kembali pada kelas yang sama.
13. Total SKS aktif tidak boleh melebihi `academic.max_sks_default` (default 24).
14. Jadwal antar kelas terpilih tidak boleh bentrok.
15. Kuota diperiksa saat tambah kelas, submit, dan approve. Saat approve, offering dikunci per baris dalam transaksi sebelum kuota dicek ulang.
16. Hanya status `draft`, `rejected`, dan `revised` yang dapat diubah mahasiswa. KRS `submitted` dan `approved` terkunci dari sisi mahasiswa.
17. Pemeriksaan KRS hanya oleh dosen wali advisee atau admin berwenang (admin akademik/admin prodi/role admin lama/super-admin). Penolakan dan permintaan revisi wajib alasan.
18. Approve menyinkronkan peserta: detail aktif menjadi peserta `active`; peserta lama pada semester yang sama tetapi tidak lagi dipilih menjadi `dropped`.
19. Reopen KRS approved hanya oleh admin akademik/admin prodi dalam periode KRS dengan alasan wajib. Peserta kelas terkait menjadi `dropped` sampai KRS disetujui kembali.
20. Cetak PDF hanya tersedia untuk KRS `approved`.

Penegakan prasyarat-lulus dan belum-lulus sengaja belum dilakukan pada Phase 4 karena belum ada tabel nilai. Service mencatat penundaan ini pada validasi KRS; validasi tersebut harus ditambahkan ketika `course_grades` tersedia pada Phase 5.

---

## 5. Role dan Permission

Menu parent `perkuliahan` berisi: Penawaran Kelas, Dosen Pengampu, Jadwal, Registrasi Semester, KRS, Approval KRS, dan Peserta Kelas.

| Role | Phase 4 |
|---|---|
| `super-admin` | Semua (bypass) |
| `admin` | Baca/tulis seluruh modul operasional |
| `admin-akademik` | Baca/tulis seluruh modul operasional |
| `pimpinan` | Baca seluruh modul |
| `admin-fakultas` | Baca kelas, pengampu, jadwal, registrasi, KRS, peserta dalam scope fakultas |
| `admin-prodi` | Baca/tulis kelas, pengampu, jadwal, registrasi; baca KRS; periksa/reopen KRS prodinya; baca peserta |
| `dosen` | Baca kelas/jadwal/registrasi/KRS/peserta sesuai penugasan; periksa KRS advisee |
| `mahasiswa` | Buat/ubah registrasi dan KRS sendiri; baca jadwal dan peserta kelasnya |
| `admin-keuangan` | Tidak ada akses Phase 4 |

Route aksi khusus dipetakan di `CheckPermission`: submit/approve/reject/revise/reopen dan tambah/drop detail KRS memakai `update` pada menu slug yang sesuai; approval index dan cetak memakai `read`.

---

## 6. Perubahan File

| Area | File |
|---|---|
| Migration | `database/migrations/2026_12_06_000021` s.d. `000028` |
| Model | 8 model baru + relasi pada `Course`, `StudyProgram`, `Semester`, `Room`, `ClassType`, `Lecturer`, `Student`, `User` |
| Contract/Repository | 8 pasang baru pada `app/Contracts/Repositories/` dan `app/Repositories/` |
| Service | `ClassOfferingService`, `TeachingAssignmentService`, `ScheduleService`, `ClassParticipantService`, `StudentRegistrationService`, `StudyPlanCardService`, `StudyPlanDetailService`, `StudyPlanHistoryService` |
| Request | 5 FormRequest baru (offering, assignment, schedule, registration, study plan card) |
| Controller | `ClassOfferingController`, `TeachingAssignmentController`, `ScheduleController`, `ClassParticipantController`, `StudentRegistrationController`, `StudyPlanCardController` |
| View | `resources/views/pages/operations/*.blade.php`; tombol create/edit/delete pada `academic-master/index.blade.php` kini kondisional mengikuti route yang tersedia |
| Route/Middleware/Provider | `routes/web.php`, `CheckPermission.php`, `AppServiceProvider.php` |
| Seeder | `database/seeders/AcademicPhase4Seeder.php`, `DatabaseSeeder.php` |
| Test | `tests/Feature/AcademicPhase4Test.php` |

---

## 7. Bukti Verifikasi

```text
php artisan migrate --force
  DONE  2026_12_06_000021_create_class_offerings_table
  DONE  2026_12_06_000022_create_teaching_assignments_table
  DONE  2026_12_06_000023_create_schedules_table
  DONE  2026_12_06_000024_create_class_participants_table
  DONE  2026_12_06_000025_create_student_registrations_table
  DONE  2026_12_06_000026_create_study_plan_cards_table
  DONE  2026_12_06_000027_create_study_plan_details_table
  DONE  2026_12_06_000028_create_study_plan_histories_table

php artisan test tests/Feature/AcademicPhase4Test.php
  Tests: 10 passed (77 assertions)

php artisan test
  Tests: 62 passed (330 assertions)
```

File Phase 4 telah diformat dengan `vendor\bin\pint`.

Data aktual setelah seeding:

```text
roles=11
menus=39
perkuliahan children=7
role_menu=214
academic.max_sks_default=24
```

Test Phase 4 mencakup:

1. Render index/create modul operasional dan halaman approval.
2. Offering menolak kurikulum/prodi yang salah dan kuota melebihi ruangan.
3. Jadwal menolak konflik ruangan dan dosen.
4. Registrasi menolak mahasiswa nonaktif, lalu draft → submitted → approved.
5. KRS tambah kelas → submit → approve menghasilkan peserta dan PDF.
6. KRS menolak duplikat mata kuliah, bentrok jadwal, total SKS berlebih, dan kuota penuh.
7. Hanya dosen wali advisee yang dapat memeriksa KRS.
8. Reopen KRS approved oleh admin prodi menurunkan peserta menjadi dropped.
9. Seeder idempotent, setting batas SKS ter-seed, permission approval benar, dan menu tampil di sidebar.

---

## 8. Penyimpangan dan Catatan Teknis

1. **Batas SKS tetap, bukan IPS.** Keputusan OQ-08 direkomendasikan berbasis IPS, tetapi IPS belum tersedia sebelum modul nilai. Implementasi memakai setting tetap 24 agar batas dapat diubah tanpa migrasi; aturan IPS ditambahkan setelah Phase 5–6.
2. **Prasyarat-lulus belum ditegakkan.** Validasi KRS belum memeriksa kelulusan prasyarat atau mata kuliah yang sudah lulus karena `course_grades` adalah Phase 5. Ini dicatat eksplisit di service dan laporan ini agar tidak disalahartikan sebagai validasi selesai.
3. **Periode longgar bila tanggal kosong.** Jika semester tidak memiliki tanggal registrasi/KRS, sistem tidak mengunci periode. Ini memudahkan penyiapan data, tetapi semester operasional resmi harus mengisi tanggal agar gate periode benar-benar berlaku.
4. **Kelas paralel mahasiswa dibatasi per mata kuliah.** Mahasiswa tidak dapat memilih mata kuliah yang sama pada dua kelas berbeda dalam satu KRS.
5. **Peserta hanya dari KRS approved.** Draft/submitted tidak membentuk peserta dan tidak menahan kuota. Kuota dikunci saat approve di dalam transaksi.
6. **Tidak ada halaman show untuk offering/jadwal.** Mengikuti pola Phase 2–3, modul master operasional memakai index/create/edit/destroy/view bersama.

---

## 9. Risiko Terbuka

| Risiko | Dampak | Mitigasi |
|---|---|---|
| Belum ada Git | Perubahan tidak dapat di-diff/rollback | `git init` + commit baseline Phase 1.5 s.d. 4 |
| Data resmi prodi/SDM/kurikulum belum diisi | Kelas/KRS nyata belum dapat dibuat end-to-end | Isi master resmi, lalu siapkan semester dan kelas |
| Tanggal periode semester kosong | Gate registrasi/KRS tidak mengunci | Wajibkan tanggal pada semester operasional |
| Prasyarat-lulus belum ditegakkan | Mahasiswa dapat memilih MK yang prasyaratnya belum lulus | Tambahkan validasi nilai pada Phase 5 |
| Batas SKS belum berbasis IPS | Mahasiswa ber-IPS rendah tetap dapat 24 SKS | Tambahkan aturan IPS setelah nilai tersedia |
| Race kuota pada MySQL | Dua approval bersamaan bersaing untuk kursi terakhir | Transaksi + lock offering sudah dipakai; uji konkurensi nyata tetap disarankan |
| Bentrok jadwal walau offering belum terjadwal | Kelas tanpa jadwal dapat dipilih bersamaan | Jadwal harus dilengkapi sebelum KRS operasional dibuka |

---

## 10. Gate Phase 5

Phase 5 (presensi dan penilaian) membutuhkan keputusan:

1. **OQ-09** — skala nilai dan bobot.
2. **OQ-27** — bobot komponen default.
3. **OQ-28** — kebijakan nilai belum lengkap.
4. **OQ-30** — publikasi nilai.
5. Kebijakan reopen nilai dan dampaknya ke KRS/prasyarat lulus.
6. Konfirmasi apakah penegakan prasyarat-lulus pada KRS memakai nilai final terpublikasi saja atau nilai final yang sudah difinalisasi.

Setelah keputusan itu dicatat, validasi prasyarat pada `StudyPlanCardService` harus diaktifkan bersamaan dengan modul `course_grades`.
