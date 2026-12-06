# SIAKA — Phase 3 Status Report

**Tanggal:** 6 Desember 2026
**Status:** Selesai untuk scope SDM dan kurikulum inti; data resmi mahasiswa/dosen/kurikulum dan kebijakan Phase 4 masih menunggu keputusan.
**Basis:** `docs/SIAKA_IMPLEMENTATION_ROADMAP.md` section 6

---

## 1. Ringkasan

Phase 3 menyediakan fondasi data orang dan kurikulum yang dipakai seluruh fase berikutnya:

1. Delapan tabel baru: `lecturers`, `students`, `student_academic_histories`, `student_academic_advisors`, `curriculums`, `courses`, `curriculum_courses`, dan `course_prerequisites`.
2. CRUD lengkap untuk mahasiswa, dosen, dosen wali, kurikulum, mata kuliah, kurikulum-mata kuliah, prasyarat, dan riwayat akademik.
3. Import/export Excel/CSV untuk mahasiswa dan dosen dengan validasi per baris; baris invalid dilewati dan dilaporkan, bukan menggagalkan seluruh file.
4. Filter daftar mahasiswa (NIM/nama/email, prodi, status, tahun masuk) dan dosen (nama/NIDN/NIP, prodi, status aktif).
5. Foto mahasiswa/dosen melalui `FileUploadService` (replace menghapus file lama).
6. Riwayat awal mahasiswa dibuat otomatis saat mahasiswa/import dibuat; perubahan status/program studi pada form mahasiswa juga dicatat sebagai riwayat.
7. Penugasan dosen wali per mahasiswa per tahun akademik.
8. Satu kurikulum aktif per program studi; prasyarat menolak self-reference dan siklus.
9. Data scope fakultas/prodi/dosen/mahasiswa diterapkan pada daftar dan aksi tulis modul Phase 3.

Keputusan yang dipakai (disetujui Product Owner, 6 Des 2026):

- NIM bebas unik, tanpa regex format.
- NIDN/NIP keduanya opsional, unik jika diisi.
- Kode mata kuliah global unik.
- Akun login mahasiswa/dosen dibuat manual oleh admin, lalu ditautkan opsional ke profil.
- Dosen memiliki satu home base program studi.
- Mahasiswa terikat kurikulum angkatannya (`students.curriculum_id`); kurikulum harus berasal dari program studinya.
- Status mahasiswa memakai enum tetap `active`, `leave`, `inactive`, `graduated`, `dropped_out`.
- Konsentrasi/peminatan ditunda.

Tidak ada data SDM/kurikulum demo yang di-seed. CRUD sengaja kosong agar data resmi dapat diisi tanpa tercampur data contoh.

---

## 2. Status Task

| ID | Task | Status | Catatan |
|---|---|---|---|
| P3-01 | Migration 8 tabel Phase 3 | Selesai | Additive; urutan mengikuti foreign key |
| P3-02 | Model, relasi, cast, soft delete | Selesai | `Curriculum` dipatok ke tabel `curriculums`; `LogsActivity` pada seluruh model |
| P3-03 | Contract, repository, service | Selesai | 8 contract baru terdaftar di `AppServiceProvider` |
| P3-04 | FormRequest + validasi | Selesai | Unik NIM/NIDN/NIP/kode MK, SKS > 0, konsistensi kurikulum-prodi |
| P3-05 | CRUD mahasiswa + foto + filter | Selesai | Soft delete; riwayat awal otomatis |
| P3-06 | CRUD dosen + foto + filter | Selesai | Satu home base pada `study_program_id` |
| P3-07 | Import/export mahasiswa & dosen | Selesai | Validasi per baris, error dilaporkan, scope-aware |
| P3-08 | Kurikulum + satu aktif per prodi | Selesai | Transaksi; deaktivasi kurikulum aktif lain pada prodi sama |
| P3-09 | Mata kuliah + SKS/jenis/prodi | Selesai | Kode global unik; `study_program_id` null = MK universitas |
| P3-10 | Kurikulum-mata kuliah | Selesai | MK harus satu prodi dengan kurikulum atau MK universitas |
| P3-11 | Prasyarat + validasi siklus | Selesai | Self-reference dan siklus ditolak di service |
| P3-12 | Dosen wali per tahun akademik | Selesai | Unik `(student_id, academic_year_id)` |
| P3-13 | Riwayat akademik mahasiswa | Selesai | Otomatis pada create/perubahan status-prodi + modul manual |
| P3-14 | Seeder menu/permission | Selesai | Parent `akademik` + 8 menu anak, idempotent |
| P3-15 | Tautkan akun login opsional | Selesai | Pilihan hanya user role `mahasiswa`/`dosen`; tidak dibuat otomatis |
| P3-16 | Test fitur Phase 3 | Selesai | 15 test baru di `AcademicPhase3Test` |

---

## 3. Skema yang Dibuat

| Tabel | Kolom penting | Constraint |
|---|---|---|
| `curriculums` | `study_program_id`, `academic_year_id`, `code`, `name`, `description`, `is_active`, soft delete | `code` unik; FK restrict |
| `courses` | `study_program_id` nullable, `code`, `name`, `sks`, `semester_recommended`, `type`, `description`, `is_active`, soft delete | `code` global unik; `type` wajib/pilihan/mkwu/praktikum/lainnya |
| `lecturers` | `user_id` nullable, `nidn`, `nip`, `name`, `email`, `phone`, `study_program_id`, `academic_position`, `employment_status`, `photo`, `is_active`, soft delete | `user_id`/`nidn`/`nip` unik nullable; FK prodi restrict |
| `students` | `user_id` nullable, `nim`, `name`, biodata, `study_program_id`, `curriculum_id` nullable, `entry_year`, `admission_path`, `entry_date`, `status`, `photo`, soft delete | `nim` unik; `user_id` unik nullable; FK prodi restrict, kurikulum null-on-delete |
| `student_academic_histories` | `student_id`, `study_program_id`, `academic_year_id`, `semester_id`, `status`, `decision_number`, `notes`, `effective_date`, `created_by` | FK mahasiswa cascade; index `(student_id, effective_date)` |
| `student_academic_advisors` | `student_id`, `lecturer_id`, `academic_year_id`, `is_active`, `assigned_by` | Unik `(student_id, academic_year_id)`; FK dosen/tahun restrict |
| `curriculum_courses` | `curriculum_id`, `course_id`, `semester_no`, `is_required`, `is_active` | Unik `(curriculum_id, course_id)`; FK kurikulum cascade, MK restrict |
| `course_prerequisites` | `course_id`, `prerequisite_course_id`, `minimum_grade` | Unik `(course_id, prerequisite_course_id)`; FK cascade |

Catatan: `minimum_grade` disimpan sebagai data prasyarat. Angka ini belum ditegakkan terhadap nilai mahasiswa karena skala nilai adalah keputusan Phase 5 (OQ-09) dan validasi KRS Phase 4.

---

## 4. Aturan Bisnis yang Diterapkan

1. NIM wajib unik. NIDN/NIP opsional dan unik jika diisi. `students.user_id` dan `lecturers.user_id` unik nullable.
2. Program studi mahasiswa/dosen wajib ada (`exists`); import juga menolak program studi nonaktif atau di luar scope pengimpor.
3. SKS mata kuliah minimal 1. `semester_recommended` dan `semester_no` kurikulum berada pada rentang 1–8.
4. Kode mata kuliah global unik, termasuk lintas program studi dan untuk mata kuliah universitas.
5. Hanya satu kurikulum aktif per program studi; aktivasi dilakukan dalam transaksi dan menonaktifkan kurikulum aktif lain pada prodi yang sama.
6. Kurikulum pada mahasiswa harus berasal dari program studinya.
7. Mata kuliah pada kurikulum harus berasal dari program studi yang sama dengan kurikulum, atau merupakan mata kuliah universitas (`study_program_id` null).
8. Prasyarat tidak boleh menunjuk dirinya sendiri dan tidak boleh membentuk siklus; prasyarat antar-prodi ditolak kecuali salah satu mata kuliah adalah mata kuliah universitas.
9. Satu mahasiswa memiliki satu penugasan dosen wali pada satu tahun akademik yang sama.
10. Mahasiswa baru mendapat satu riwayat awal. Perubahan status atau program studi melalui form mahasiswa menambah riwayat baru.
11. Kurikulum tidak dapat dihapus jika masih dipakai mahasiswa atau masih memiliki mata kuliah. Mata kuliah tidak dapat dihapus jika masih terhubung kurikulum/prasyarat. Dosen tidak dapat dihapus jika masih memiliki penugasan dosen wali. Pengecekan delete guard juga melihat relasi pada record yang sudah di-soft-delete untuk mahasiswa/kurikulum.
12. Import melewatkan baris invalid dan menampilkan daftar error per baris. Baris valid tetap disimpan selama file dapat dibaca.
13. Export menghormati filter yang sedang aktif pada daftar mahasiswa/dosen.

---

## 5. Role dan Permission

Menu induk `akademik` ("SDM & Kurikulum") berisi delapan menu anak: Mahasiswa, Dosen, Dosen Wali, Kurikulum, Mata Kuliah, Kurikulum Mata Kuliah, Prasyarat, dan Riwayat Akademik.

| Role | Phase 3 |
|---|---|
| `super-admin` | Semua (bypass) |
| `admin` | Baca/tulis seluruh modul |
| `admin-akademik` | Baca/tulis seluruh modul |
| `pimpinan` | Baca seluruh modul |
| `admin-fakultas` | Baca seluruh modul; daftar dibatasi fakultasnya |
| `admin-prodi` | Baca/tulis kurikulum, mata kuliah, kurikulum-MK, prasyarat, dosen wali; baca mahasiswa, dosen, riwayat — dibatasi prodinya |
| `dosen` | Baca kurikulum/MK/prasyarat pada home prodi (termasuk MK universitas), mahasiswa bimbingannya, penugasan dan riwayat terkait |
| `mahasiswa` | Tidak ada menu Phase 3; profil mandiri menunggu fase layanan mahasiswa |
| `admin-keuangan` | Tidak ada akses Phase 3 |

Aksi export dipetakan ke `can_read`; aksi import dipetakan ke `can_create` melalui route-name map pada `CheckPermission`.

---

## 6. Format Import

Header yang didukung mahasiswa:

```text
nim,nama,email,telepon,tempat_lahir,tanggal_lahir,jenis_kelamin,alamat,kode_prodi,kode_kurikulum,tahun_masuk,jalur_masuk,tanggal_masuk,status
```

Header yang didukung dosen:

```text
nidn,nip,nama,email,telepon,kode_prodi,jabatan_akademik,status_kepegawaian,status
```

Record ditautkan ke program studi melalui `kode_prodi`. Nilai `status` dosen menerima `aktif`/`nonaktif` (default aktif). Import mahasiswa/dosen tidak membuat akun login; tautkan akun secara manual setelah akun dibuat di menu Users.

---

## 7. Perubahan File

| Area | File |
|---|---|
| Migration | `database/migrations/2026_12_06_000013` s.d. `000020` |
| Model | `Curriculum.php`, `Course.php`, `Lecturer.php`, `Student.php`, `CurriculumCourse.php`, `CoursePrerequisite.php`, `StudentAcademicHistory.php`, `StudentAcademicAdvisor.php`, relasi pada `StudyProgram.php`, `AcademicYear.php`, `Semester.php`, `User.php` |
| Contract | 8 `*Repository.php` baru pada `app/Contracts/Repositories/` |
| Repository | 8 repository baru + `UserRepository::forRole()` |
| Service | 8 service baru, `AcademicScopeService`, `UserService` |
| Request | 8 FormRequest baru |
| Controller | 8 controller baru, `AcademicMasterController`, `Concerns/EnforcesAcademicScope` |
| Import/Export | `app/Imports/StudentsImport.php`, `LecturersImport.php`, `app/Exports/StudentsExport.php`, `LecturersExport.php` |
| View | `resources/views/pages/academic-master/index.blade.php`, `form.blade.php` |
| Route | `routes/web.php` |
| Provider/Middleware | `AppServiceProvider.php`, `CheckPermission.php` |
| Seeder | `database/seeders/AcademicPhase3Seeder.php`, `DatabaseSeeder.php` |
| Test | `tests/Feature/AcademicPhase3Test.php` |

---

## 8. Bukti Verifikasi

```text
php artisan migrate --force
  DONE  2026_12_06_000013_create_curriculums_table
  DONE  2026_12_06_000014_create_courses_table
  DONE  2026_12_06_000015_create_lecturers_table
  DONE  2026_12_06_000016_create_students_table
  DONE  2026_12_06_000017_create_student_academic_histories_table
  DONE  2026_12_06_000018_create_student_academic_advisors_table
  DONE  2026_12_06_000019_create_curriculum_courses_table
  DONE  2026_12_06_000020_create_course_prerequisites_table

php artisan test tests/Feature/AcademicPhase3Test.php
  Tests: 15 passed (82 assertions)

php artisan test
  Tests: 52 passed (253 assertions)
```

File Phase 3 telah diformat dengan `vendor\bin\pint`. Pint seluruh repo tetap tidak dijadikan syarat karena banyak file lama memang belum sesuai format.

Data aktual setelah seeding:

```text
roles=11
menus=31
akademik children=8
role_menu=154
students table tersedia
```

Test Phase 3 mencakup:

1. Render index/create delapan modul.
2. Mahasiswa dibuat dengan NIM unik dan riwayat awal; NIM duplikat ditolak.
3. Kurikulum mahasiswa harus berasal dari program studinya.
4. NIDN/NIP unik hanya jika diisi.
5. Satu kurikulum aktif per program studi.
6. Kode mata kuliah global unik dan SKS positif.
7. Kurikulum-MK menolak mata kuliah dari prodi lain.
8. Prasyarat menolak self-reference dan siklus.
9. Dosen wali unik per mahasiswa per tahun akademik.
10. Daftar mahasiswa/dosen mengikuti scope prodi.
11. Import mahasiswa melewatkan baris duplikat/kode prodi salah dan melaporkan error.
12. Export mahasiswa merespons header file dan menghormati filter.
13. Aksi tulis ditolak untuk role read-only.
14. Seeder idempotent, matriks permission benar, dan menu tampil di sidebar.

---

## 9. Penyimpangan dan Catatan Teknis

1. **Tanpa halaman show.** CRUD memakai `index`, `create`, `edit`, dan `destroy`, konsisten dengan Phase 2.
2. **View bersama diperluas.** Satu kerangka `academic-master` sekarang mendukung filter GET, upload file, tombol export/import bila route tersedia, dan daftar `import_errors`.
3. **Riwayat manual belum menyinkronkan profil.** Modul Riwayat Akademik mencatat keputusan/perpindahan, tetapi tidak otomatis mengubah `students.study_program_id`/`status`. Sinkronisasi hanya terjadi ketika perubahan dilakukan melalui form Mahasiswa. Kebijakan sinkronisasi perlu diputuskan sebelum dipakai untuk mutasi massal.
4. **Import memakai service.** `StudentsImport`/`LecturersImport` memanggil `StudentService`/`LecturerService`, sehingga riwayat awal mahasiswa hasil import ikut dibuat dan aturan service tetap berlaku.
5. **Akun login manual.** Form hanya menawarkan user yang sudah ada dengan role `mahasiswa`/`dosen`. Pembuatan akun otomatis/aktivasi email ditunda sampai alur aktivasi jelas.
6. **Scope tulis diperketat.** Controller Phase 3 memeriksa scope prodi/fakultas sebelum create/update/delete/import; role read-only tetap diblokir lebih awal oleh `CheckPermission`.

---

## 10. Risiko Terbuka

| Risiko | Dampak | Mitigasi |
|---|---|---|
| Belum ada Git | Perubahan tidak dapat di-diff/rollback | `git init` + commit baseline |
| Data fakultas/prodi resmi belum diisi (OQ-11) | Mahasiswa/dosen/kurikulum nyata belum dapat diimpor | Isi master resmi, lalu impor SDM |
| Race condition satu kurikulum aktif | Dua kurikulum aktif pada request bersamaan | Transaksi sudah ada; pertimbangkan constraint DB parsial |
| Riwayat manual tidak menyinkronkan profil | Data riwayat dan profil berjalan bisa berbeda | Putuskan kebijakan sinkronisasi sebelum mutasi resmi |
| Format import belum diuji dengan data resmi | Header/uniqueness mungkin perlu penyesuaian | Validasi template bersama BAAK sebelum impor massal |
| Skala nilai belum diputuskan (OQ-09) | `minimum_grade` prasyarat belum dapat ditegakkan | Tegakkan pada KRS Phase 4 setelah skala final |
| Konsentrasi ditunda | MK peminatan belum dapat dipisahkan per jalur | Tambah modul peminatan pada fase lanjut bila dibutuhkan |

---

## 11. Gate Phase 4

Phase 4 (penawaran kelas, jadwal, registrasi, dan KRS) tetap menunggu keputusan:

1. **OQ-07** — alur approval KRS.
2. **OQ-08** — batas SKS.
3. **OQ-21** — syarat registrasi semester.
4. **OQ-22/OQ-23** — keputusan operasional kelas/KRS terkait.
5. Kebijakan sinkronisasi riwayat manual terhadap profil mahasiswa berjalan.

Sambil menunggu, pekerjaan aman yang dapat dilakukan adalah pengisian data resmi fakultas/prodi, review template import bersama BAAK, dan commit baseline.

---

## 12. Rekomendasi Langkah Berikutnya

1. `git init` dan commit baseline Phase 1.5 + Phase 2 + Phase 3.
2. Lengkapi settings identitas universitas setelah OQ-50.
3. Isi fakultas dan program studi resmi melalui CRUD setelah OQ-11.
4. Review format import Phase 3 bersama BAAK, lalu impor data dosen/mahasiswa resmi.
5. Selesaikan OQ-07, OQ-08, OQ-21, OQ-22, dan OQ-23 sebelum Phase 4.
