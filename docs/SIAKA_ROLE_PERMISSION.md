# SIAKA — Role & Permission Design

**Produk:** SIAKA (Sistem Informasi Akademik) Universitas Cokroaminoto Makassar
**Versi:** 0.1 (perencanaan)
**Tanggal:** 6 Desember 2026
**Status:** Draft untuk persetujuan Phase 1
**Basis:** `docs/SIAKA_PROJECT_AUDIT.md`, `docs/SIAKA_PRD.md`, `docs/SIAKA_WORKFLOW.md`
**Prinsip:** gunakan kembali `roles`, `menus`, `role_menu`, `User::hasPermission()`, `Gate::before`, middleware `check.permission`. Jangan membuat tabel RBAC baru.

---

## 1. Ringkasan Model Otorisasi

SIAKA memakai **tiga lapis otorisasi**:

| Lapis | Mekanisme | Menjawab pertanyaan |
|---|---|---|
| 1. Autentikasi | guard `web` existing | siapa yang login? |
| 2. RBAC menu/aksi | `roles`, `menus`, `role_menu`, `CheckPermission` | boleh membuka menu/aksi apa? |
| 3. Data scope/ownership | policy + query scope | boleh melihat/mengubah data **milik siapa**? |

Lapis 1 dan 2 sudah ada. Lapis 3 **belum ada** dan wajib dibangun sebelum modul transaksi.

```mermaid
flowchart TD
    A[User login] --> B{Role?}
    B --> C[Menu read permission]
    C -->|tidak punya| D[Menu tidak tampil / 403]
    C -->|punya| E[Route check.permission]
    E --> F{Action map: read/create/update/delete}
    F -->|tidak izin| G[403]
    F -->|izin| H[Controller/Service]
    H --> I[Policy + data scope]
    I -->|di luar scope| J[403 / data difilter]
    I -->|dalam scope| K[Eksekusi + audit]
```

---

## 2. Pemetaan Role Existing

Role yang sudah di-seed: `super-admin`, `admin`, `user`, `visitor`.

| Role existing | Perlakuan | Alasan |
|---|---|---|
| `super-admin` | dipertahankan sebagai bypass teknis | sudah dipakai `Gate::before` dan `hasPermission()` |
| `admin` | dipertahankan; diberi akses akademik sesuai kebutuhan atau dijadikan alias `admin-akademik` | sudah ada user/admin; jangan hapus |
| `user` | dipertahankan sebagai role generik; tidak otomatis jadi mahasiswa/dosen | kompatibilitas |
| `visitor` | dipertahankan; registrasi publik sebaiknya dinonaktifkan | keamanan |

Rekomendasi: **tambah role baru** untuk SIAKA, jangan rename role existing yang mungkin sudah dipakai data. Jika ingin merapikan, lakukan mapping eksplisit dan dokumentasikan.

---

## 3. Daftar Role SIAKA

| Slug | Nama tampilan | Level | Deskripsi |
|---|---|---|---|
| `super-admin` | Super Admin | 0 | akses teknis penuh |
| `admin-akademik` | Admin Akademik | 1 | operasional akademik universitas |
| `pimpinan` | Pimpinan | 2 | monitoring read-only |
| `admin-fakultas` | Admin Fakultas | 3 | operasional fakultas |
| `admin-prodi` | Admin Program Studi | 4 | operasional prodi |
| `dosen` | Dosen | 5 | kelas dan bimbingan |
| `mahasiswa` | Mahasiswa | 6 | layanan mandiri |
| `admin-keuangan` | Admin Keuangan | 3 | tagihan dan pembayaran |
| `operator-akademik` | Operator Akademik (opsional) | 6 | input terbatas |

Catatan:

- `operator-akademik` hanya dibuat jika universitas membutuhkan delegasi input. Default: tidak dibuat.
- Satu user hanya punya satu `role_id` (skema existing). Jikabutuh multi-role, itu perubahan desain besar — **OPEN QUESTION**.
- Pimpinan dapat memakai role existing `pimpinan`; jangan menumpuk ke `admin`.

---

## 4. Katalog Menu dan Slug

Menu harus di-seed ke tabel `menus` dengan `parent_id`, `slug`, `path`, `icon`, `order_no`, `is_active`.

### 4.1 Struktur

| Parent | Slug parent | Anak | Slug anak | Path |
|---|---|---|---|---|
| — | `dashboard` | — | — | `/` |
| — | `master-data` | Fakultas | `faculties.index` | `/faculties` |
| | | Program Studi | `study-programs.index` | `/study-programs` |
| | | Jenjang | `academic-levels.index` | `/academic-levels` |
| | | Tahun Akademik | `academic-years.index` | `/academic-years` |
| | | Semester | `semesters.index` | `/semesters` |
| | | Kalender Akademik | `academic-calendars.index` | `/academic-calendars` |
| | | Gedung | `buildings.index` | `/buildings` |
| | | Ruangan | `rooms.index` | `/rooms` |
| | | Jenis Kelas | `class-types.index` | `/class-types` |
| — | `akademik` | Kurikulum | `curriculums.index` | `/curriculums` |
| | | Mata Kuliah | `courses.index` | `/courses` |
| | | Prasyarat | `course-prerequisites.index` | `/course-prerequisites` |
| | | Penawaran Kelas | `class-offerings.index` | `/class-offerings` |
| | | Jadwal | `schedules.index` | `/schedules` |
| | | Dosen | `lecturers.index` | `/lecturers` |
| | | Mahasiswa | `students.index` | `/students` |
| | | Dosen Wali | `academic-advisors.index` | `/academic-advisors` |
| — | `perkuliahan` | Registrasi Semester | `student-registrations.index` | `/student-registrations` |
| | | KRS | `study-plan-cards.index` | `/study-plan-cards` |
| | | Approval KRS | `study-plan-cards.approval` | `/study-plan-cards/approval` |
| | | Presensi | `attendance-sessions.index` | `/attendance-sessions` |
| — | `hasil-akademik` | Komponen Nilai | `assessment-components.index` | `/assessment-components` |
| | | Input Nilai | `course-grades.index` | `/course-grades` |
| | | Finalisasi Nilai | `course-grades.finalization` | `/course-grades/finalization` |
| | | KHS | `semester-results.index` | `/semester-results` |
| | | Transkrip | `transcripts.index` | `/transcripts` |
| — | `keuangan` | Jenis Tagihan | `billing-types.index` | `/billing-types` |
| | | Tagihan Mahasiswa | `student-bills.index` | `/student-bills` |
| | | Pembayaran | `payment-records.index` | `/payment-records` |
| — | `informasi` | Pengumuman | `announcements.index` | `/announcements` |
| — | `laporan` | Laporan Mahasiswa | `reports.students` | `/reports/students` |
| | | Laporan Dosen | `reports.lecturers` | `/reports/lecturers` |
| | | Laporan Akademik | `reports.academic` | `/reports/academic` |
| | | Laporan Keuangan | `reports.finance` | `/reports/finance` |
| — | `sistem` | Users | `users.index` | `/users` |
| | | Roles | `roles.index` | `/roles` |
| | | Menus | `menus.index` | `/menus` |
| | | Permission | `permissions.index` | `/permissions` |
| | | Activity Log | `activity-log.index` | `/activity-log` |
| | | Settings | `settings.index` | `/settings` |

### 4.2 Aturan slug

1. Slug anak memakai pola `{resource}.index`.
2. Route resource memakai middleware `check.permission:{slug}`.
3. Route aksi khusus (approval, finalization, export, import) harus dipetakan eksplisit di `CheckPermission` atau memakai middleware action khusus.
4. Jangan memakai slug parent untuk route anak.
5. Nama menu dan slug harus stabil; perubahan slug = perubahan permission.

---

## 5. Matriks Permission CRUD

Legend: **R** = read, **C** = create, **U** = update, **D** = delete, **—** = tidak ada. `super-admin` memiliki semua akses dan **tidak ditampilkan** di setiap baris.

### 5.1 Master Data

| Menu | admin-akademik | pimpinan | admin-fakultas | admin-prodi | dosen | mahasiswa | admin-keuangan |
|---|---|---|---|---|---|---|---|
| Dashboard | R | R | R | R | R | R | R |
| Fakultas | CRUD | R | — | — | — | — | — |
| Program Studi | CRUD | R | R | R | — | — | — |
| Jenjang | CRUD | R | R | R | — | — | — |
| Tahun Akademik | CRUD | R | R | R | — | — | — |
| Semester | CRUD | R | R | R | — | — | R |
| Kalender Akademik | CRUD | R | R | R | R | R | — |
| Gedung | CRUD | R | R | R | — | — | — |
| Ruangan | CRUD | R | R | R | R | — | — |
| Jenis Kelas | CRUD | R | — | R | — | — | — |

### 5.2 Akademik

| Menu | admin-akademik | pimpinan | admin-fakultas | admin-prodi | dosen | mahasiswa | admin-keuangan |
|---|---|---|---|---|---|---|---|
| Kurikulum | CRUD | R | R | CRUD | R | — | — |
| Mata Kuliah | CRUD | R | R | CRUD | R | — | — |
| Prasyarat | CRUD | R | R | CRUD | R | — | — |
| Penawaran Kelas | CRUD | R | R | CRUD | R | — | — |
| Jadwal | CRUD | R | R | CRUD | R | R | — |
| Dosen | CRUD | R | R | R | — | — | — |
| Mahasiswa | CRUD | R | R | R | R | — | — |
| Dosen Wali | CRUD | R | R | CRUD | R | — | — |

### 5.3 Perkuliahan dan Hasil

| Menu | admin-akademik | pimpinan | admin-fakultas | admin-prodi | dosen | mahasiswa | admin-keuangan |
|---|---|---|---|---|---|---|---|
| Registrasi Semester | CRUD | R | R | CRUD | R | C/R | — |
| KRS | R | R | R | R | R | CRUD (draft) | — |
| Approval KRS | U | R | — | U | U (advisee) | — | — |
| Presensi | R | R | R | R | CRUD (kelas) | R (sendiri) | — |
| Komponen Nilai | R | R | R | R | CRUD (kelas) | — | — |
| Input Nilai | R | R | R | R | CRUD (kelas) | R (published) | — |
| Finalisasi Nilai | U | R | — | U | U (kelas) | — | — |
| KHS | R | R | R | R | — | R (sendiri) | — |
| Transkrip | R | R | R | R | — | R (sendiri) | — |

Catatan:

- Mahasiswa **tidak** mendapat `can_create` pada KRS secara teknis route; KRS dibuat otomatis saat pertama kali membuka halaman atau melalui aksi `store`. Middleware map `store` → create, jadi `can_create = true` diperlukan untuk mahasiswa pada `study-plan-cards.index`.
- Approval KRS memakai route name khusus (`study-plan-cards.approval`) yang harus dipetakan ke `update`.
- Finalisasi nilai memakai route name khusus (`course-grades.finalization`) yang harus dipetakan ke `update`.

### 5.4 Keuangan, Informasi, Laporan, Sistem

| Menu | admin-akademik | pimpinan | admin-fakultas | admin-prodi | dosen | mahasiswa | admin-keuangan |
|---|---|---|---|---|---|---|---|
| Jenis Tagihan | R | R | — | — | — | — | CRUD |
| Tagihan Mahasiswa | R | R | R | R | — | R (sendiri) | CRUD |
| Pembayaran | R | R | — | — | — | C/R (sendiri) | CRUD |
| Pengumuman | CRUD | R | R | R | R | R | R |
| Laporan Mahasiswa | R | R | R | R | — | — | — |
| Laporan Dosen | R | R | R | R | — | — | — |
| Laporan Akademik | R | R | R | R | — | — | — |
| Laporan Keuangan | R | R | — | — | — | — | R |
| Users | CRUD | — | — | — | — | — | — |
| Roles | CRUD | — | — | — | — | — | — |
| Menus | CRUD | — | — | — | — | — | — |
| Permission | CRUD | — | — | — | — | — | — |
| Activity Log | R | — | — | — | — | — | — |
| Settings | CRUD | — | — | — | — | — | — |

Catatan:

- `admin-akademik` dapat diberi akses Users terbatas (create/update mahasiswa/dosen) jika akun dibuat oleh akademik. Alternatif: pisahkan `users.index` (teknis) dan pembuatan akun via modul mahasiswa/dosen. **OPEN QUESTION.**
- Akses Activity Log saat ini terbuka untuk semua user login; desain SIAKA membatasinya ke `super-admin` dan `admin-akademik`.

---

## 6. Aksi Khusus (Non-CRUD)

Middleware existing hanya memetakan `index/show/create/store/edit/update/destroy/health/backup` dan beberapa route name. Aksi SIAKA berikut membutuhkan pemetaan baru:

| Route name | Method | Action yang diusulkan | Permission yang dicek |
|---|---|---|---|
| `student-registrations.submit` | POST | `update` | `can_update` |
| `student-registrations.verify` | POST | `approve` | `can_update` + policy |
| `student-registrations.approve` | POST | `approve` | `can_update` + policy |
| `study-plan-cards.submit` | POST | `update` | `can_update` |
| `study-plan-cards.approval` | GET | `read` | `can_read` |
| `study-plan-cards.approve` | POST | `approve` | `can_update` + policy |
| `study-plan-cards.reject` | POST | `reject` | `can_update` + policy |
| `study-plan-cards.revise` | POST | `reopen` | `can_update` + policy |
| `study-plan-cards.print` | GET | `read` | `can_read` |
| `attendance-sessions.open` | POST | `update` | `can_update` |
| `attendance-sessions.close` | POST | `update` | `can_update` |
| `attendances.correct` | POST | `correct` | `can_update` + policy |
| `course-grades.finalization` | GET | `read` | `can_read` |
| `course-grades.finalize` | POST | `finalize` | `can_update` |
| `course-grades.publish` | POST | `publish` | `can_update` |
| `course-grades.reopen` | POST | `reopen` | permission khusus + audit |
| `semester-results.publish` | POST | `publish` | `can_update` |
| `payment-records.verify` | POST | `verify` | `can_update` |
| `payment-records.reject` | POST | `reject` | `can_update` |
| `reports.*.export` | GET | `read` | `can_read` |
| `students.import` | POST | `create` | `can_create` |
| `students.export` | GET | `read` | `can_read` |
| `lecturers.import` | POST | `create` | `can_create` |
| `lecturers.export` | GET | `read` | `can_read` |

Dua opsi implementasi:

### Opsi A — Perluas peta aksi di `CheckPermission`

Tambahkan suffix/route name ke `$actionMap`. Kelebihan: perubahan kecil, konsisten dengan pola existing. Kekurangan: peta menjadi panjang dan mudah lupa.

### Opsi B — Middleware action eksplisit

Tambahkan middleware parameter kedua:

```php
->middleware('check.permission:course-grades.index,update')
```

`CheckPermission` memakai action eksplisit jika diberikan, fallback ke peta lama. Kelebihan: eksplisit dan aman. Kekurangan: perlu ubah signature dan semua route baru harus konsisten.

**Rekomendasi:** Opsi B untuk route aksi khusus, Opsi A tetap sebagai fallback. Detail teknis di `SIAKA_SYSTEM_ARCHITECTURE.md`.

---

## 7. Data Scope Matrix

RBAC menu **tidak cukup**. Setiap role memiliki batas data:

| Role | Fakultas | Prodi | Mahasiswa | Dosen | Kelas | Nilai |
|---|---|---|---|---|---|---|
| `super-admin` | semua | semua | semua | semua | semua | semua |
| `admin-akademik` | semua | semua | semua | semua | semua | semua |
| `pimpinan` | semua (read) | semua (read) | agregat | agregat | agregat | agregat |
| `admin-fakultas` | sendiri | prodi di fakultas | prodi di fakultas | prodi di fakultas | prodi di fakultas | read |
| `admin-prodi` | — | sendiri | prodi sendiri | prodi sendiri | prodi sendiri | prodi sendiri |
| `dosen` | — | — | advisee | diri | kelas diampu | kelas diampu |
| `mahasiswa` | — | — | diri | — | kelas diikuti | diri (published) |
| `admin-keuangan` | — | — | identitas read | — | — | — |

### 7.1 Sumber scope

| Role | Sumber |
|---|---|
| `admin-fakultas` | `users.faculty_id` → `faculties.id` |
| `admin-prodi` | `users.study_program_id` → `study_programs.id` |
| `dosen` | `lecturers.user_id` → `teaching_assignments` / `student_academic_advisors` |
| `mahasiswa` | `students.user_id` |
| `admin-keuangan` | tanpa scope akademik; hanya modul keuangan |

Kolom `users.faculty_id` dan `users.study_program_id` ditambahkan nullable (lihat `SIAKA_DATABASE_DESIGN.md`).

### 7.2 Implementasi scope

Usulan service/value object:

```php
final class AcademicScope
{
    public function __construct(
        public readonly bool $all = false,
        public readonly ?int $facultyId = null,
        public readonly ?int $studyProgramId = null,
        public readonly ?int $lecturerId = null,
        public readonly ?int $studentId = null,
    ) {}
}
```

`AcademicScopeService::for(User $user): AcademicScope` memetakan role ke scope. Repository menerima scope dan menerapkan `where`. Policy memakai scope yang sama.

### 7.3 Policy per model

| Model | Policy | Aturan inti |
|---|---|---|
| `Student` | `StudentPolicy` | admin fakultas/prodi sesuai scope; mahasiswa hanya dirinya; dosen hanya advisee |
| `Lecturer` | `LecturerPolicy` | admin sesuai scope; dosen hanya dirinya |
| `ClassOffering` | `ClassOfferingPolicy` | admin sesuai prodi; dosen hanya yang diampu |
| `StudyPlanCard` | `StudyPlanCardPolicy` | mahasiswa hanya miliknya; dosen wali hanya advisee; admin sesuai scope |
| `AttendanceSession` | `AttendanceSessionPolicy` | dosen hanya kelas diampu; mahasiswa read jika peserta |
| `CourseGrade` | `CourseGradePolicy` | dosen hanya kelas diampu; mahasiswa hanya published miliknya |
| `StudentBill` | `StudentBillPolicy` | mahasiswa hanya miliknya; admin keuangan semua |
| `Announcement` | `AnnouncementPolicy` | target audience + role |

Policy harus dipanggil di controller/service, bukan hanya di Blade (`@can`).

---

## 8. Matriks Hak Aksi Khusus per Role

| Aksi | super-admin | admin-akademik | pimpinan | admin-fakultas | admin-prodi | dosen | mahasiswa | admin-keuangan |
|---|---|---|---|---|---|---|---|---|
| Approve registrasi | ✓ | ✓ | — | — | ✓ | — | — | — |
| Approve KRS | ✓ | ✓ | — | — | ✓ | ✓ (advisee) | — | — |
| Reopen KRS | ✓ | ✓ | — | — | ✓ | — | — | — |
| Koreksi presensi | ✓ | ✓ | — | — | ✓ | — | — | — |
| Finalisasi nilai | ✓ | ✓ | — | — | ✓ | ✓ (kelas) | — | — |
| Publikasi nilai | ✓ | ✓ | — | — | ✓ | — | — | — |
| Reopen nilai | ✓ | ✓ | — | — | — | — | — | — |
| Verifikasi pembayaran | ✓ | — | — | — | — | — | — | ✓ |
| Publikasi pengumuman | ✓ | ✓ | — | ✓ | ✓ | — | — | — |
| Export laporan | ✓ | ✓ | ✓ | ✓ | ✓ | — | — | ✓ |
| Lihat activity log | ✓ | ✓ | — | — | — | — | — | — |
| Kelola settings | ✓ | — | — | — | — | — | — | — |

---

## 9. Seeder Role dan Menu

### 9.1 Prinsip

1. Idempotent (`updateOrCreate`/`updateOrInsert`), aman dijalankan berulang.
2. Jangan menghapus role/menu existing.
3. Tetapkan `can_read = true` untuk parent jika anaknya readable.
4. Parent menu tidak perlu route; hanya grouping.
5. Setelah seeder, panggil cache clear jika ada cache menu (saat ini menu di-query tiap request; tetap aman).
6. Super Admin tidak perlu baris `role_menu`; bypass di kode.

### 9.2 Struktur seeder

```text
database/seeders/
  SiaKaRoleSeeder.php          // role baru
  SiaKaMenuSeeder.php          // menu + parent
  SiaKaPermissionSeeder.php    // role_menu matrix
  SiaKaAcademicSeeder.php      // jenjang, grade scale, settings
```

Atau satu `SiaKaAccessSeeder` yang memanggil semuanya. Rekomendasi: pisahkan role/menu/permission agar mudah diuji.

### 9.3 Template permission

```php
foreach ($menus as $slug => $actions) {
    foreach ($roles as $roleSlug => $grants) {
        // updateOrInsert role_menu
        // can_read, can_create, can_update, can_delete
    }
}
```

Matriks di section 5 menjadi sumber data seeder. Simpan matriks sebagai array PHP di seeder, bukan tersebar di Blade.

### 9.4 Verifikasi

Test yang disarankan:

1. Semua role SIAKA ada.
2. Semua menu SIAKA ada dan slug unik.
3. Setiap role memiliki minimal dashboard read.
4. `admin-prodi` tidak punya akses `users.index`.
5. `mahasiswa` tidak punya akses `students.index`.
6. Seeder idempotent: dijalankan dua kali tidak menambah duplikat.
7. `CheckPermission` menolak action tak dikenal.
8. `CheckPermission` mengizinkan aksi khusus yang dipetakan.

---

## 10. Perubahan Kode yang Diperlukan

| Komponen | Perubahan | Fase |
|---|---|---|
| `CheckPermission` | dukung parameter action eksplisit; tambah peta aksi khusus | 1.5 |
| `role_menu` | unique index `(role_id, menu_id)` setelah dedupe | 1.5 |
| `users` | tambah `faculty_id`, `study_program_id` | 2 |
| `AcademicScopeService` | baru | 2 |
| Policy | baru per model | 3–5 |
| `DashboardController` | mapping role SIAKA, bukan hardcode | 2 |
| `activity-log` route | tambah `check.permission` | 1.5 |
| Sidebar | otomatis dari `menus`; tidak perlu kode baru | — |
| Impersonate UI | sembunyikan untuk non-super-admin | 1.5 |

---

## 11. Risiko dan Mitigasi

| Risiko | Dampak | Mitigasi |
|---|---|---|
| Role existing dipakai data produksi | Rename merusak akses | Tambah role baru, jangan rename |
| Menu slug berubah | Permission hilang | Perlakukan slug sebagai kontrak; migration data jika berubah |
| Data scope hanya di UI | Kebocoran data | Policy + query scope + test |
| `role_menu` duplikat | Hasil cek tidak deterministik | Unique index + seeder idempotent |
| Super-admin bypass disalahgunakan | Risiko audit | Batasi akun, log impersonate |
| Terlalu banyak role | Kebingungan | Mulai 8 role, evaluasi |
| Satu user satu role | Fleksibilitas kurang | OPEN QUESTION; jangan ubah skema tanpa keputusan |
| Permission matrix tidak sinkron dengan route | 403 tak terduga | Test route–menu–permission |

---

## 12. Open Questions RBAC

1. Apakah `admin` existing dijadikan `admin-akademik` atau dipertahankan terpisah?
2. Apakah satu user boleh memiliki lebih dari satu role?
3. Apakah admin fakultas boleh create/update mahasiswa di fakultasnya atau hanya read?
4. Apakah dosen wali otomatis mendapat akses approval KRS, atau perlu penugasan eksplisit?
5. Apakah pimpinan boleh melihat data individual atau hanya agregat?
6. Apakah admin keuangan boleh melihat nilai akademik?
7. Apakah operator akademik diperlukan?
8. Apakah activity log boleh dilihat admin fakultas/prodi?
9. Siapa yang boleh reopen nilai: admin prodi, admin akademik, atau keduanya?
10. Apakah mahasiswa boleh mengubah data profil sendiri (alamat, telepon) atau harus via admin?

Daftar lengkap: `docs/SIAKA_OPEN_QUESTIONS.md`.
