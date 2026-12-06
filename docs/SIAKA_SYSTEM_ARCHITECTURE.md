# SIAKA — System Architecture

**Produk:** SIAKA (Sistem Informasi Akademik) Universitas Cokroaminoto Makassar
**Versi:** 0.1 (perencanaan)
**Tanggal:** 6 Desember 2026
**Status:** Draft untuk persetujuan Phase 1
**Basis:** `docs/SIAKA_PROJECT_AUDIT.md`, `docs/SIAKA_PRD.md`, `docs/SIAKA_DATABASE_DESIGN.md`, `docs/SIAKA_ROLE_PERMISSION.md`
**Prinsip:** lanjutkan arsitektur Laravel + Service-Repository existing; jangan membuat project, auth, RBAC, atau layout baru.

---

## 1. Gambaran Arsitektur

SIAKA adalah **modular monolith** di atas aplikasi Laravel existing:

```mermaid
flowchart TB
    subgraph Client
        B[Browser - Blade + Bootstrap/Sneat]
        API[API Client - Sanctum]
    end

    subgraph Laravel["Laravel 12 Application"]
        R[Routes web/api]
        MW[Middleware: auth, check.permission, maintenance]
        C[Controllers]
        RQ[FormRequests]
        S[Domain Services]
        P[Policies + AcademicScope]
        RP[Repositories]
        M[Eloquent Models]
        J[Jobs/Queues]
        E[Exports/PDF]
    end

    subgraph Data
        DB[(MySQL)]
        FS[(Storage public/media)]
        CA[(Cache)]
        Q[(Queue)]
    end

    B --> R
    API --> R
    R --> MW --> C
    C --> RQ
    C --> S
    S --> P
    S --> RP --> M --> DB
    S --> J --> Q
    S --> E
    S --> FS
    S --> CA
    M --> CA
```

### 1.1 Karakteristik

- Satu deployable unit (bukan microservice).
- Domain dipisahkan secara logis per namespace/folder.
- Komunikasi antar domain melalui service, bukan query langsung lintas controller.
- Semua operasi multi-tabel memakai transaksi.
- Tidak ada event sourcing / CQRS pada fase awal.
- API opsional; web adalah kanal utama.

---

## 2. Prinsip Arsitektur

1. **Reuse first.** Manfaatkan auth, RBAC, layout, media, audit, settings, export/PDF existing.
2. **Thin controller.** Controller hanya validasi request, panggil service, pilih response.
3. **Service owns business rules.** Validasi akademik, transaksi, workflow ada di service.
4. **Repository owns queries.** Tidak ada query kompleks di controller/service.
5. **Policy owns authorization data.** RBAC menu + policy data scope.
6. **FormRequest owns input validation.** Aturan format/field di request; aturan bisnis di service.
7. **Model owns relations/casts.** Tidak ada business logic berat di model.
8. **Explicit over implicit.** Binding repository eksplisit, status enum jelas, audit eksplisit.
9. **Idempotent seeders.** Aman dijalankan berulang.
10. **Testable.** Service dapat diuji tanpa HTTP; fitur diuji dengan Pest.

---

## 3. Struktur Folder yang Diusulkan

```text
app/
  Contracts/Repositories/
    Academic/
      FacultyRepository.php
      StudyProgramRepository.php
      AcademicYearRepository.php
      SemesterRepository.php
      ...
    Student/
      StudentRepository.php
      StudentRegistrationRepository.php
      StudyPlanCardRepository.php
      ...
    Assessment/
      AssessmentComponentRepository.php
      CourseGradeRepository.php
      GradeScaleRepository.php
      ...
  Repositories/
    Academic/...
    Student/...
    Assessment/...
  Services/
    Academic/
      FacultyService.php
      StudyProgramService.php
      AcademicPeriodService.php
      ScheduleConflictService.php
    Student/
      StudentService.php
      StudentRegistrationService.php
      StudyPlanCardService.php
      StudyPlanValidationService.php
    Teaching/
      ClassOfferingService.php
      AttendanceService.php
    Assessment/
      AssessmentService.php
      GradingService.php
      GradeScaleService.php
      SemesterResultService.php
    Finance/
      StudentBillService.php
      PaymentService.php
    Information/
      AnnouncementService.php
    Report/
      AcademicReportService.php
    Scope/
      AcademicScopeService.php
  Models/
    Academic/
      Faculty.php
      StudyProgram.php
      AcademicYear.php
      Semester.php
      AcademicCalendar.php
    Student/
      Student.php
      StudentRegistration.php
      StudyPlanCard.php
      StudyPlanDetail.php
      StudentAcademicHistory.php
      StudentAcademicAdvisor.php
    Teaching/
      ClassOffering.php
      TeachingAssignment.php
      ClassParticipant.php
      Schedule.php
      AttendanceSession.php
      Attendance.php
    Curriculum/
      Curriculum.php
      Course.php
      CurriculumCourse.php
      CoursePrerequisite.php
    Assessment/
      AssessmentComponent.php
      StudentAssessment.php
      CourseGrade.php
      GradeScale.php
      SemesterResult.php
    Finance/
      BillingType.php
      StudentBill.php
      PaymentRecord.php
    Information/
      Announcement.php
      AnnouncementTarget.php
      AnnouncementRead.php
    Lecturer.php
    Student.php (jika tidak dipisah)
  Policies/
    StudentPolicy.php
    StudyPlanCardPolicy.php
    CourseGradePolicy.php
    AttendanceSessionPolicy.php
    ClassOfferingPolicy.php
    StudentBillPolicy.php
    AnnouncementPolicy.php
  Http/Controllers/
    Academic/...
    Student/...
    Teaching/...
    Assessment/...
    Finance/...
    Report/...
  Http/Requests/
    Academic/...
    Student/...
    Teaching/...
    Assessment/...
    Finance/...
  Exports/
    StudentsExport.php
    CourseGradesExport.php
    ...
  Imports/
    StudentsImport.php
    LecturersImport.php
resources/views/pages/
  academic/...
  students/...
  teaching/...
  assessment/...
  finance/...
  reports/...
database/
  migrations/
  seeders/
    SiaKaRoleSeeder.php
    SiaKaMenuSeeder.php
    SiaKaPermissionSeeder.php
    AcademicLevelSeeder.php
    GradeScaleSeeder.php
    AcademicSettingSeeder.php
  factories/
    StudentFactory.php
    LecturerFactory.php
    ...
```

Catatan:

- Namespace domain memakai subfolder agar `app/Models` tidak menumpuk.
- Generator `make:feature Academic/Faculty` mendukung subfolder; route/slug tetap disesuaikan manual.
- Nama model singular (`Student`, `Course`), bukan plural seperti `Products`.

---

## 4. Lapisan dan Tanggung Jawab

| Lapisan | Lokasi | Boleh berisi | Tidak boleh berisi |
|---|---|---|---|
| Route | `routes/web.php` | definisi URL, middleware, name | logic |
| Middleware | `app/Http/Middleware` | auth, permission, maintenance | business logic |
| Controller | `app/Http/Controllers` | orchestration tipis, response | query kompleks, transaksi besar |
| FormRequest | `app/Http/Requests` | validasi input, normalisasi | business rule lintas tabel |
| Service | `app/Services` | business rule, transaksi, workflow | query mentah, HTML |
| Policy | `app/Policies` | authorization data | query data |
| Repository | `app/Repositories` | query, filter, pagination | business rule |
| Model | `app/Models` | relasi, fillable, cast, scope | orchestration |
| View | `resources/views` | presentasi | query, business rule |

### 4.1 Alur request detail

```text
Request
  → Middleware global (maintenance)
  → Route middleware (auth, check.permission)
  → FormRequest (validasi + authorize dasar)
  → Controller
      → Policy (cek data scope)
      → Service
          → DB::transaction
          → Repository (query)
          → Model
          → ActivityLogService / LogsActivity
      → Response (redirect/JSON/PDF/Excel)
```

### 4.2 Contoh service KRS

```php
class StudyPlanCardService extends BaseService
{
    public function __construct(
        protected StudyPlanCardRepository $repository,
        protected StudyPlanValidationService $validator,
        protected AcademicScopeService $scope,
    ) {}

    public function submit(Student $student, Semester $semester): StudyPlanCard
    {
        return DB::transaction(function () use ($student, $semester) {
            $card = $this->repository->findDraft($student, $semester);
            $this->validator->validate($card);        // SKS, prasyarat, jadwal, kuota
            $card->update(['status' => 'submitted', 'submitted_at' => now()]);
            $this->repository->logHistory($card, 'submitted');
            return $card;
        });
    }
}
```

Controller tidak boleh menghitung SKS, mengecek prasyarat, atau menyentuh beberapa tabel langsung.

---

## 5. Dependency Injection dan Binding

Semua contract repository wajib didaftarkan di `AppServiceProvider::register()`:

```php
$this->app->bind(
    \App\Contracts\Repositories\Academic\FacultyRepository::class,
    \App\Repositories\Academic\FacultyRepository::class
);
```

Risiko: binding terlewat → container error. Mitigasi:

- Tambahkan test yang me-resolve semua service utama.
- Gunakan konvensi namespace agar mudah dicek.
- Jangan memakai auto-binding untuk repository (konsisten dengan existing).

Service tidak perlu di-bind manual jika tidak ada interface; Laravel auto-resolve concrete class.

---

## 6. Middleware dan Otorisasi

### 6.1 Middleware existing

- `auth` — login.
- `check.permission:{menu-slug}` — RBAC menu/aksi.
- `maintenance` — maintenance mode.

### 6.2 Peningkatan `CheckPermission`

Usulan:

```php
// Route definition
Route::post('/study-plan-cards/{card}/approve', [StudyPlanCardController::class, 'approve'])
    ->name('study-plan-cards.approve')
    ->middleware('check.permission:study-plan-cards.index,update');
```

`CheckPermission`:

```php
public function handle(Request $request, Closure $next, string $menuSlug, ?string $action = null): Response
{
    $action ??= $this->resolveAction($request);
    // ...
}
```

Keuntungan:

- Aksi khusus eksplisit.
- Tidak bergantung pada suffix route yang bisa salah.
- Fallback peta existing tetap menjaga kompatibilitas.

### 6.3 Fail closed

Action tidak dikenal → 403. Jangan pernah default ke `read` atau `true`.

### 6.4 Policy

Policy dipanggil setelah middleware:

```php
$this->authorize('view', $student);
```

Untuk list/index, gunakan scope di repository, bukan `authorize` per baris (kecuali data kecil).

---

## 7. Data Scope Architecture

### 7.1 Komponen

```mermaid
flowchart LR
    U[User login] --> S[AcademicScopeService]
    S --> SC[AcademicScope value object]
    SC --> RP[Repository filter]
    SC --> P[Policy]
    RP --> DB[(Query WHERE scope)]
    P --> C[Controller authorization]
```

### 7.2 Aturan

1. Scope dibangun sekali per request dari user.
2. Repository menerima scope pada method list/filter.
3. Detail resource dicek policy.
4. Mahasiswa: `student_id` dari `students.user_id`.
5. Dosen: `lecturer_id` dari `lecturers.user_id` + relasi kelas/advisee.
6. Admin fakultas/prodi: dari kolom scope di `users`.
7. Super-admin/admin-akademik: `all = true`.

### 7.3 Contoh query scope

```php
$scope = $this->scope->for(auth()->user());

$students = $this->repository->paginate($filters, $scope);
// Repository:
if (! $scope->all) {
    $query->when($scope->studyProgramId, fn ($q, $id) => $q->where('study_program_id', $id));
    $query->when($scope->facultyId, fn ($q, $id) => $q->whereHas('studyProgram', fn ($q) => $q->where('faculty_id', $id)));
}
```

---

## 8. Transaksi dan Konsistensi

Operasi wajib transaksi:

| Operasi | Tabel terlibat |
|---|---|
| Aktifkan tahun akademik/semester | `academic_years`, `semesters` |
| Aktifkan kurikulum | `curriculums` |
| Approve KRS | `study_plan_cards`, `study_plan_details`, `class_participants`, `study_plan_histories` |
| Finalisasi nilai | `course_grades`, `assessment_components`, `student_assessments` |
| Publikasi nilai + KHS | `course_grades`, `semester_results` |
| Verifikasi pembayaran | `payment_records`, `student_bills` |
| Import mahasiswa/dosen | tabel master + `media` (jika ada) |
| Registrasi approve | `student_registrations`, `activity_logs` |

Aturan:

1. Jangan memanggil HTTP/email di dalam transaksi.
2. Gunakan `DB::transaction(fn () => ...)`.
3. Lock baris yang dihitung (kuota) dengan `lockForUpdate()` jika perlu.
4. Lempar exception untuk rollback; tangkap di controller untuk pesan.
5. Tulis audit setelah commit atau di dalam transaksi jika audit harus atomik.

---

## 9. Audit dan Logging

### 9.1 Audit trail

- Model master/transaksi penting memakai `LogsActivity`.
- Aksi non-model (approve, finalize, publish, export) memakai `ActivityLogService`.
- Field sensitif dikecualikan (`password`, `remember_token`).
- Log menyimpan `old_values`/`new_values` untuk perubahan status.

### 9.2 Log aplikasi

- Gunakan channel Laravel existing.
- Jangan log password/token/data pribadi berlebihan.
- Untuk import besar, log ringkasan + file error.

### 9.3 Activity log existing

Route `activity-log` saat ini tanpa permission. SIAKA:

- Tambahkan `check.permission:activity-log.index`.
- Batasi ke `super-admin` dan `admin-akademik`.
- Tambahkan filter tanggal/aksi/user (sudah ada sebagian).
- Pertimbangkan retensi/arsip.

---

## 10. File dan Media

- Gunakan `FileUploadService` + tabel `media`.
- Jalankan `php artisan storage:link`.
- Validasi mime, ukuran, ekstensi di FormRequest.
- Simpan path di kolom profil (`photo`) dan catat metadata di `media`.
- Jangan menyimpan file di `public/` langsung.
- Untuk bukti pembayaran, simpan di disk `public` dengan collection `payment-proofs`; akses dibatasi policy (jangan URL publik permanen jika sensitif — pertimbangkan disk privat + controller download).

**OPEN QUESTION:** apakah bukti pembayaran boleh diakses publik via URL atau harus melalui controller ber-otorisasi.

---

## 11. Konfigurasi dan Settings

- Gunakan `SettingService` existing, cache `rememberForever`.
- Group `university` dan `academic`.
- Setelah update, panggil `clearCache()`.
- Jangan membuat tabel setting baru.
- Nilai default harus aman jika setting belum ada (fallback di service).
- Jangan hardcode kebijakan yang sudah bisa dikonfigurasi.

### 11.1 Contoh akses

```php
$maxSks = (int) get_setting('academic.max_sks_default', 24);
$scale = GradeScale::active()->orderByDesc('min_score')->get();
```

---

## 12. Export, Import, dan PDF

| Kebutuhan | Teknologi | Pola |
|---|---|---|
| Export Excel | Maatwebsite Excel | class `...Export` per laporan |
| Import Excel | Maatwebsite Excel | class `...Import`, validasi per baris, error report |
| PDF KHS/transkrip | DomPDF | Blade PDF khusus |
| PDF laporan | DomPDF | filter sama dengan index |
| Export besar | Queue | job + notifikasi |

Aturan:

- Export wajib menerapkan scope dan filter yang sama dengan index.
- Import wajib transaksi per batch dan validasi unik.
- Jangan memuat seluruh data tanpa pagination ke memori untuk dataset besar; gunakan chunk/queue.
- Nama file menyertakan tanggal dan filter.

---

## 13. API (Opsional)

- Gunakan Sanctum existing.
- API resource untuk mobile/eksternal di fase lanjut.
- Rate limit per user/IP.
- Response envelope konsisten (`ResponseHelper`).
- Dokumentasi Swagger (L5-Swagger).
- Jangan mengekspos endpoint admin tanpa ability/token scope.
- API akademik harus memakai policy/scope yang sama dengan web.

Fase awal: web dulu; API menyusul setelah model stabil.

---

## 14. Queue dan Scheduler

Kandidat queue:

- Import mahasiswa/dosen besar.
- Export laporan besar.
- Notifikasi in-app/email.
- Generate KHS/transkrip massal.

Kandidat scheduler:

- Set status semester/tahun akademik otomatis (jika disepakati).
- Pengingat KRS/pembayaran.
- Pembersihan file sementara.
- Backup database.

Konfigurasi existing memakai driver database; pastikan worker berjalan di production (`queue:work`).

---

## 15. Cache

| Data | Cache | Invalidasi |
|---|---|---|
| Settings | `rememberForever` existing | `clearCache()` |
| Master fakultas/prodi | optional `remember` | saat update/delete |
| Grade scale | optional | saat update |
| Menu sidebar | query per request (existing) | tidak perlu |

Jangan cache data transaksional per mahasiswa tanpa strategi invalidasi yang jelas.

---

## 16. Keamanan

| Area | Kontrol |
|---|---|
| Auth | session existing, password hashed |
| CSRF | middleware web |
| RBAC | menu + action |
| Data scope | policy + query |
| Mass assignment | `$fillable` eksplisit |
| XSS | Blade escaping, hindari `{!! !!}` untuk input user |
| SQL injection | Eloquent/query builder binding |
| File upload | validasi mime/size/extension, nama acak |
| IDOR | policy per resource |
| Rate limit | login + API |
| Audit | activity log |
| Session | regenerate saat login; invalidate saat logout |
| Impersonate | khusus super-admin, UI disembunyikan untuk role lain |

### 16.1 Rekomendasi tambahan

- Nonaktifkan registrasi publik untuk SIAKA (`allow_registration = 0`).
- Tambahkan throttle login.
- Tambahkan permission pada activity log.
- Jangan menampilkan stack trace di production (`APP_DEBUG=false`).
- Backup terenkripsi dan uji restore.

---

## 17. Testing Strategy

### 17.1 Piramida

```text
        Feature tests (Pest)         — alur HTTP + DB
      Unit tests (Pest)              — service/validation murni
    Static/format (Pint)             — gaya kode
```

### 17.2 Yang wajib diuji

| Area | Contoh test |
|---|---|
| RBAC | role tanpa izin → 403 |
| Data scope | admin prodi A tidak melihat mahasiswa prodi B |
| KRS | SKS melebihi batas → ditolak |
| KRS | prasyarat belum lulus → ditolak |
| KRS | jadwal bentrok → ditolak |
| KRS | kuota penuh → ditolak |
| KRS | approve → class_participants dibuat |
| Registrasi | registrasi belum approved → KRS ditolak |
| Nilai | total bobot ≠ 100 → ditolak |
| Nilai | finalisasi mengunci input |
| Nilai | mahasiswa hanya melihat nilai published sendiri |
| Presensi | dosen lain tidak bisa input |
| Audit | approve tercatat |
| Seeder | idempotent |

### 17.3 Konfigurasi test

- Pest + `RefreshDatabase` untuk Feature.
- SQLite in-memory (existing).
- Gunakan `withoutVite()` pada test yang merender Blade untuk menghindari manifest error.
- Factory untuk master data; `firstOrCreate` untuk data referensi.
- Jangan mengubah `phpunit.xml` tanpa alasan kuat.

### 17.4 Baseline

Saat audit: 14 lulus, 1 gagal karena Vite manifest. Perbaiki dengan `npm run build` atau `withoutVite()` sebelum menambah test.

---

## 18. Observability dan Operasional

| Kebutuhan | Rekomendasi |
|---|---|
| Log | Laravel log + rotasi |
| Error tracking | opsional (Sentry/Bugsnag) |
| Health check | route `system.health` existing |
| Backup | scheduler + uji restore |
| Migration | `migrate --force` terkontrol |
| Seed | idempotent, dipisah demo/produksi |
| Deployment | build asset, migrate, storage:link, optimize |
| Queue | supervisor/systemd |
| Timezone | `Asia/Makassar` existing |
| Locale | pertimbangkan `id` |

### 18.1 Checklist deploy

```text
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan db:seed --class=SiaKaPermissionSeeder --force
npm ci && npm run build
php artisan storage:link
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan queue:restart
```

Catatan: `route:cache` memerlukan semua route closure-free; existing sudah memakai controller.

---

## 19. Keputusan Arsitektur (ADR Ringkas)

| ID | Keputusan | Alasan | Konsekuensi |
|---|---|---|---|
| ADR-01 | Modular monolith | skala kampus, tim kecil | disiplin namespace |
| ADR-02 | Reuse RBAC existing | hindari duplikasi | perlu perluasan action map |
| ADR-03 | Pisahkan `users` dan `students`/`lecturers` | identitas vs profil | sinkronisasi service |
| ADR-04 | Enum status, bukan tabel master | state machine jelas | perubahan status butuh migration |
| ADR-05 | Snapshot di hasil akademik | histori stabil | duplikasi data terkontrol |
| ADR-06 | Policy + query scope | keamanan data | test tambahan |
| ADR-07 | Transaksi di service | konsistensi | service lebih tebal |
| ADR-08 | Export/PDF per laporan | fleksibel | banyak class |
| ADR-09 | Web first, API later | fokus | API menyusul |
| ADR-10 | Settings untuk kebijakan | configurable | perlu validasi setting |

---

## 20. Risiko Teknis

| Risiko | Dampak | Mitigasi |
|---|---|---|
| Binding repository terlewat | container error | test resolve + checklist |
| N+1 query | halaman lambat | eager loading + review |
| Transaksi tidak lengkap | data tidak konsisten | code review + test rollback |
| Scope bocor | privasi | policy + test negatif |
| Menu/route tidak sinkron | 403 | test permission |
| Migration besar di produksi | downtime | batch + maintenance window |
| Data lama kotor | import gagal | profiling + staging |
| Asset build hilang | UI/test gagal | CI build + `withoutVite` |
| Queue tidak jalan | notifikasi tertunda | monitoring worker |
| Backup tidak diuji | kehilangan data | uji restore berkala |

---

## 21. Ringkasan Komponen Baru

| Komponen | Jumlah perkiraan | Fase |
|---|---|---|
| Model | ~30 | 2–7 |
| Migration | ~40 | 2–7 |
| Contract + Repository | ~20 | 2–7 |
| Service | ~15 | 2–7 |
| Controller | ~25 | 2–7 |
| FormRequest | ~25 | 2–7 |
| Policy | ~7 | 3–5 |
| Seeder | ~8 | 2–7 |
| Blade view | ~60 | 2–7 |
| Export/Import | ~8 | 3–7 |
| Test | ~60+ | 2–8 |

Angka bersifat perkiraan untuk perencanaan, bukan komitmen.

---

## 22. Open Questions Teknis

1. Apakah memakai subfolder namespace domain atau tetap root `app/Models`?
2. Apakah perlu API sejak fase awal?
3. Apakah bukti pembayaran disimpan privat?
4. Apakah audit log perlu retensi/arsip otomatis?
5. Apakah import memakai mode all-or-nothing atau partial success?
6. Apakah perlu feature flag untuk modul keuangan?
7. Apakah deployment memakai queue worker permanen?
8. Apakah locale diubah ke `id`?
9. Apakah `transcript_snapshots` dipakai sejak awal?
10. Apakah multi-role user diperlukan?

Daftar lengkap: `docs/SIAKA_OPEN_QUESTIONS.md`.
