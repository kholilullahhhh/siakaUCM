# SIAKA — Phase 2 Status Report

**Tanggal:** 6 Desember 2026
**Status:** Selesai untuk scope master akademik inti; data resmi fakultas/prodi dan kebijakan akademik lanjutan masih menunggu keputusan.
**Basis:** `docs/SIAKA_IMPLEMENTATION_ROADMAP.md` section 5

---

## 1. Ringkasan

Phase 2 menyediakan seluruh referensi organisasi dan periode akademik:

1. Sembilan tabel master akademik baru.
2. Kolom scope fakultas/prodi pada `users`.
3. CRUD lengkap dengan Service-Repository, FormRequest, permission middleware, dan menu sidebar.
4. Role SIAKA baru beserta matriks permission awal.
5. Registrasi publik dinonaktifkan secara default.
6. Data scope admin fakultas/prodi diterapkan pada daftar fakultas dan program studi.

Tidak ada data fakultas/prodi resmi yang di-seed. CRUD sengaja dibuat kosong agar pengisian data resmi tidak tercampur data demo.

---

## 2. Status Task

| ID | Task | Status | Catatan |
|---|---|---|---|
| P2-01 | Migration 9 tabel master | Selesai | Additive; urutan mengikuti foreign key |
| P2-02 | Kolom scope `users` | Selesai | `faculty_id`, `study_program_id` nullable + index |
| P2-03 | Model, relasi, cast, soft delete | Selesai | `LogsActivity` pada seluruh model |
| P2-04 | Contract, repository, service | Selesai | Semua contract terdaftar di `AppServiceProvider` |
| P2-05 | FormRequest + validasi | Selesai | Kode unik, tanggal, relasi, KRS |
| P2-06 | Controller + route resource | Selesai | Middleware `check.permission` per modul |
| P2-07 | Blade index + form | Selesai | Satu kerangka bersama untuk 9 modul |
| P2-08 | Seeder menu/permission | Selesai | `AcademicMasterSeeder`, idempotent |
| P2-09 | Seeder role SIAKA | Selesai | 7 role baru; `admin` lama dipertahankan |
| P2-10 | Nonaktifkan registrasi publik | Selesai | Seeder + migration data + default controller |
| P2-11 | Data scope admin fakultas/prodi | Selesai | Scope baca pada list fakultas/prodi |
| P2-12 | Test CRUD, validasi, authorization | Selesai | 15 test akademik + 2 registrasi + 1 form user |
| P2-13 | Settings identitas universitas | Ditunda | Menunggu OQ-50 dan data resmi |
| P2-14 | Data awal fakultas/prodi | Ditunda | Menunggu OQ-11 dan data resmi |

---

## 3. Skema yang Dibuat

| Tabel | Kolom penting | Constraint |
|---|---|---|
| `academic_levels` | `code`, `name`, `is_active` | `code` unik |
| `faculties` | `code`, `name`, `dean_name`, `description`, `is_active`, soft delete | `code` unik |
| `study_programs` | `faculty_id`, `academic_level_id`, `code`, `name`, `head_name`, `accreditation`, `total_sks_required`, `is_active`, soft delete | FK restrict; `code` unik |
| `academic_years` | `code`, `name`, `start_date`, `end_date`, `is_active` | `code` unik |
| `semesters` | `academic_year_id`, `code`, `name`, `type`, `start_date`, `end_date`, `registration_start/end`, `krs_start/end`, `is_active` | `code` unik; unik `(academic_year_id, type)` |
| `academic_calendars` | `semester_id`, `title`, `event_type`, `start_date`, `end_date`, `is_active` | FK cascade; index `(semester_id, start_date)` |
| `buildings` | `code`, `name`, `location`, `is_active`, soft delete | `code` unik |
| `rooms` | `building_id`, `code`, `name`, `capacity`, `floor`, `is_active`, soft delete | FK null on delete; `code` unik |
| `class_types` | `code`, `name`, `is_active` | `code` unik |
| `users` | `faculty_id`, `study_program_id` | Nullable + index; FK hanya pada driver non-SQLite |

Catatan SQLite: foreign key tidak dapat ditambahkan ke tabel lama, sehingga migration menambahkan index di SQLite dan foreign key di MySQL/PostgreSQL.

---

## 4. Aturan Bisnis yang Diterapkan

1. Kode jenjang, fakultas, prodi, tahun akademik, semester, gedung, ruangan, dan jenis kelas wajib unik.
2. Fakultas tidak dapat dihapus jika masih memiliki program studi, termasuk prodi yang sudah di-soft-delete.
3. Jenjang tidak dapat dihapus jika masih digunakan program studi, termasuk prodi yang sudah di-soft-delete.
4. Program studi tidak dapat dihapus jika masih terhubung pengguna.
5. Tahun akademik tidak dapat dihapus jika masih memiliki semester.
6. Semester tidak dapat dihapus jika masih memiliki agenda kalender.
7. Gedung tidak dapat dihapus jika masih memiliki ruangan.
8. Hanya satu tahun akademik dan satu semester yang aktif; mengaktifkan record baru menonaktifkan yang lain dalam transaksi.
9. `end_date >= start_date` pada tahun akademik, semester, dan kalender.
10. `krs_start`/`krs_end` harus berurutan dan berada dalam rentang semester.
11. Registrasi publik hanya aktif jika `allow_registration = 1`; default sekarang `0`.
12. Admin fakultas hanya melihat fakultasnya dan prodi di dalamnya; admin prodi hanya melihat prodinya.

---

## 5. Role dan Permission

Role baru: `admin-akademik`, `pimpinan`, `admin-fakultas`, `admin-prodi`, `dosen`, `mahasiswa`, `admin-keuangan`. Role lama `super-admin`, `admin`, `user`, `visitor` dipertahankan.

| Role | Master Akademik |
|---|---|
| `super-admin` | Semua (bypass) |
| `admin` | Baca/tulis seluruh modul |
| `admin-akademik` | Baca/tulis seluruh modul |
| `pimpinan` | Baca seluruh modul |
| `admin-fakultas` | Baca jenjang, prodi, tahun, semester, kalender, gedung, ruangan |
| `admin-prodi` | Baca seluruh modul kecuali fakultas |
| `dosen` | Baca kalender akademik dan ruangan |
| `mahasiswa` | Baca kalender akademik |
| `admin-keuangan` | Baca semester |
| `user`, `visitor` | Tidak ada akses master akademik |

Menu induk `master-data` ("Master Akademik") berisi sembilan menu anak. Sidebar hanya menampilkan menu dengan `can_read = true` untuk role pengguna.

---

## 6. Perubahan File

| Area | File |
|---|---|
| Migration | `database/migrations/2026_12_06_000002` s.d. `000012` |
| Model | `app/Models/Academic*.php`, `Faculty.php`, `StudyProgram.php`, `Building.php`, `Room.php`, `ClassType.php`, `User.php` |
| Contract | `app/Contracts/Repositories/*Repository.php` (9 baru) |
| Repository | `app/Repositories/*Repository.php` (9 baru) |
| Service | `app/Services/*Service.php` (9 baru), `AcademicScopeService.php`, `app/Support/AcademicScope.php` |
| Request | `app/Http/Requests/*Request.php` (9 baru), `UserRequest.php` |
| Controller | `app/Http/Controllers/Academic*.php`, `FacultyController.php`, `StudyProgramController.php`, `BuildingController.php`, `RoomController.php`, `ClassTypeController.php` |
| View | `resources/views/pages/academic-master/index.blade.php`, `form.blade.php`, `resources/views/pages/user/_academic-scope-fields.blade.php`, `pages/user/create.blade.php`, `pages/user/edit.blade.php` |
| Route | `routes/web.php` |
| Provider | `app/Providers/AppServiceProvider.php` (binding repository) |
| Seeder | `database/seeders/SiaKaRoleSeeder.php`, `AcademicMasterSeeder.php`, `DatabaseSeeder.php`, `SettingSeeder.php` |
| Registrasi | `app/Http/Controllers/AuthController.php` |
| Dashboard | `app/Http/Controllers/DashboardController.php` |
| Test | `tests/Feature/AcademicMasterTest.php`, `tests/Feature/AuthRegistrationTest.php`, `tests/Feature/UserPostTest.php` |

---

## 7. Bukti Verifikasi

```text
php artisan migrate
  DONE  2026_12_06_000002 ... 2026_12_06_000012

php artisan test
  Tests: 37 passed (171 assertions)
  Duration: 2.84s

vendor\bin\pint --test <file Phase 2>
  passed

php artisan route:list --name=academic-levels -v
  web, Authenticate, CheckPermission:academic-levels.index
```

Data aktual setelah seeding:

```text
roles=11
menus=22
master-data children=9
role_menu=92
allow_registration=0
users.faculty_id, users.study_program_id tersedia
```

Test baru mencakup:

1. Render index/create sembilan modul.
2. CRUD jenjang dan validasi kode unik.
3. Fakultas dengan prodi tidak dapat dihapus.
4. Prodi menyimpan relasi dan menolak kode duplikat.
5. Hanya satu tahun akademik aktif.
6. Validasi tanggal KRS dan hanya satu semester aktif.
7. Validasi rentang tanggal kalender akademik.
8. CRUD gedung/ruangan/jenis kelas dan delete guard.
9. Pemetaan `AcademicScopeService`.
10. List fakultas/prodi mengikuti scope.
11. Permission aksi tulis ditolak untuk role read-only.
12. Seeder idempotent dan matriks permission.
13. Menu hasil seeder tampil di sidebar.
14. Registrasi publik nonaktif, link daftar disembunyikan, dan dapat diaktifkan eksplisit.
15. Assignment fakultas/prodi pada user menolak kombinasi yang tidak konsisten.
16. Prodi yang sudah di-soft-delete tetap memblokir penghapusan fakultas/jenjang.
17. Form create/edit user menampilkan field fakultas dan program studi.

---

## 8. Penyimpangan dan Catatan Teknis

1. **Tanpa halaman show.** CRUD memakai `index`, `create`, `edit`, dan `destroy`, mengikuti modul `Products` yang menjadi referensi utama.
2. **Satu view bersama.** Sembilan modul memakai `pages.academic-master.index` dan `form`; metadata kolom/field didefinisikan di controller masing-masing.
3. **Scope tulis belum dibatasi.** Scoped role saat ini hanya memiliki izin baca, sehingga list sudah difilter. Jika kelak diberi izin update, perlu guard scope tambahan.
4. **Pint seluruh repo belum hijau.** Banyak file lama memang belum sesuai Pint. File Phase 2 sudah diformat dan lolos `pint --test`.
5. **Urutan menu.** `master-data` memakai `order_no = 3`, sama dengan `products.index`; urutan tampil antar-keduanya tidak dijamin. Bersifat kosmetik.

---

## 9. Risiko Terbuka

| Risiko | Dampak | Mitigasi |
|---|---|---|
| Belum ada Git | Perubahan tidak dapat di-diff/rollback | `git init` + commit baseline |
| Data fakultas/prodi belum resmi | Prodi tidak dapat dipakai untuk Phase 3 | Isi via CRUD setelah OQ-11 |
| Identitas universitas belum ada | Settings dan kop dokumen belum final | OQ-50 |
| Race condition satu aktif | Dua record aktif pada request bersamaan | Transaksi sudah ada; pertimbangkan constraint DB di Phase 3 |
| Scope tulis belum ada | Risiko jika scoped role diberi izin update | Tambah policy/guard sebelum grant update |
| Guard hapus prodi terbatas | Belum memeriksa kurikulum/mahasiswa/dosen | Perluas saat tabel terkait dibuat |
| Kalender tidak divalidasi terhadap semester | Agenda bisa di luar rentang semester | Putuskan kebijakan, lalu tambah validasi |

---

## 10. Gate Phase 3

Phase 3 (`lecturers`, `students`, `courses`, `curricula`, dan relasinya) tetap menunggu keputusan:

1. **OQ-03** — format NIM.
2. **OQ-04** — format NIDN/NIP.
3. **OQ-05** — kode mata kuliah global atau per prodi.
4. **OQ-06** — kebijakan akun login mahasiswa/dosen.
5. **OQ-14/OQ-16/OQ-17/OQ-18** — homebase dosen, versi kurikulum, jenis MK, dan prasyarat.

Tanpa keputusan tersebut, tabel Phase 3 berisiko dibuat dengan format yang harus dimigrasikan ulang.

---

## 11. Rekomendasi Langkah Berikutnya

1. `git init` dan commit baseline Phase 1.5 + Phase 2.
2. Isi fakultas dan program studi resmi melalui UI atau seeder data resmi.
3. Lengkapi settings identitas universitas setelah OQ-50.
4. Selesaikan OQ-03 s.d. OQ-06 sebelum Phase 3.
5. Review bersama pimpinan: matriks role, penamaan kode, dan kebijakan satu aktif.
