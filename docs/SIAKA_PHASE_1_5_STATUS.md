# SIAKA — Phase 1.5 Status Report

**Tanggal:** 6 Desember 2026
**Status:** Sebagian selesai — fondasi operasional dan hardening RBAC selesai; item yang bergantung pada keputusan akademik ditunda.
**Basis:** `docs/SIAKA_IMPLEMENTATION_ROADMAP.md` section 4

---

## 1. Ringkasan

Phase 1.5 dijalankan setelah database dimigrasikan dan di-seed. Fokus pekerjaan:

1. Memastikan aplikasi dapat dijalankan (asset, storage, test).
2. Menutup celah RBAC yang teridentifikasi di audit.
3. Menyiapkan middleware untuk aksi khusus SIAKA.
4. Memperbaiki bug Blade yang muncul saat layout dirender berulang di test.

Tidak ada tabel domain akademik yang dibuat pada tahap ini.

---

## 2. Status Task

| ID | Task | Status | Catatan |
|---|---|---|---|
| F-01 | `migrate --seed` | Selesai | 15 migration `Ran`; 4 role, 12 menu, 3 user, 11 setting |
| F-02 | `npm run build` | Selesai | `public/build/manifest.json` tersedia; build 56,82 detik |
| F-03 | `storage:link` | Selesai | `public/storage` terhubung ke `storage/app/public` |
| F-04 | Baseline test | Selesai | **19 passed, 58 assertions** |
| F-05 | Unique index `role_menu` | Selesai | Migration `2026_12_06_000001...`; dedupe sebelum index |
| F-06 | Action eksplisit `CheckPermission` | Selesai | Parameter ke-4 opsional; fallback peta lama |
| F-07 | Permission activity log | Selesai | 3 route diproteksi `check.permission:activity-log.index` |
| F-08 | Impersonate hanya super-admin | Selesai | Tombol di `user/index.blade.php` diperbaiki |
| F-09 | Kolom scope di `users` | Ditunda | Butuh tabel `faculties`/`study_programs` (Phase 2) |
| F-10 | `AcademicScopeService` | Ditunda | Bergantung F-09 |
| F-11 | Seeder role/menu SIAKA | Ditunda | Butuh keputusan OQ-01 (role mapping) |
| F-12 | Academic settings seeder | Ditunda | Butuh identitas universitas dan kebijakan (OQ-50, OQ-08, OQ-09) |
| F-13 | Dashboard role mapping | Ditunda | Butuh role SIAKA dari F-11 |
| F-14 | Checklist deploy | Selesai | Ada di `SIAKA_SYSTEM_ARCHITECTURE.md` section 18 |

---

## 3. Perubahan File

| File | Perubahan |
|---|---|
| `database/migrations/2026_12_06_000001_add_unique_index_to_role_menu_table.php` | Baru: dedupe `role_menu` + unique `(role_id, menu_id)` |
| `app/Http/Middleware/CheckPermission.php` | Parameter action eksplisit; map `activity-log.data`/`statistics`; route name nullable |
| `routes/web.php` | Middleware permission pada 3 route activity log; format Pint |
| `resources/views/pages/user/index.blade.php` | Tombol impersonate hanya untuk `super-admin` |
| `resources/views/layouts/sections/menu/verticalMenu.blade.php` | Guard `function_exists` untuk `isMenuItemActive` dan `hasActiveChild` |
| `tests/Feature/RbacHardeningTest.php` | Baru: 4 test RBAC |

---

## 4. Bukti Verifikasi

```text
php artisan migrate
  DONE  2026_12_06_000001_add_unique_index_to_role_menu_table

php artisan test
  Tests: 19 passed (58 assertions)
  Duration: 1.49s

vendor\bin\pint --test <changed files>
  passed

php artisan route:list --name=activity-log -v
  activity-log.index       web, auth, CheckPermission:activity-log.index
  activity-log.data        web, auth, CheckPermission:activity-log.index
  activity-log.statistics  web, auth, CheckPermission:activity-log.index
```

Test baru:

1. Activity log ditolak tanpa permission.
2. Activity log read mengizinkan index, data, dan statistics.
3. Action eksplisit `update` menimpa pemetaan suffix route.
4. Unique index menolak duplikat `(role_id, menu_id)`.

---

## 5. Temuan Tambahan

### 5.1 Bug layout Blade

`verticalMenu.blade.php` mendeklarasikan fungsi global `isMenuItemActive()` dan `hasActiveChild()` di dalam view. Saat layout dirender lebih dari sekali dalam satu proses (mis. beberapa test), PHP gagal dengan:

```text
Cannot redeclare isMenuItemActive()
```

Perbaikan: deklarasi dibungkus `function_exists()`. Ini membuat test suite dan render berulang aman.

### 5.2 Eksekusi npm di PowerShell

`npm` gagal karena execution policy (`npm.ps1` diblokir). Workaround: `npm.cmd run build`. Dokumentasikan untuk developer Windows.

### 5.3 Build warning

Vite melaporkan beberapa chunk > 500 kB (mapbox, datatables, highlight). Bukan kegagalan; optimasi code-splitting dapat dilakukan di Phase 8.

### 5.4 Belum ada Git

Workspace masih bukan repository Git. Perubahan Phase 1.5 belum dapat di-diff/rollback. Sangat disarankan `git init` + commit baseline sebelum Phase 2.

---

## 6. Risiko yang Masih Terbuka

| Risiko | Status | Mitigasi |
|---|---|---|
| Data scope belum ada | Terbuka | F-09/F-10 di Phase 2 |
| Role SIAKA belum di-seed | Terbuka | F-11 setelah OQ-01 |
| Dashboard belum sadar role SIAKA | Terbuka | F-13 setelah F-11 |
| Konfigurasi akademik belum ada | Terbuka | F-12 setelah keputusan kebijakan |
| Belum ada version control | Terbuka | `git init` sebelum Phase 2 |
| Test masih bergantung `public/build` | Terbuka | Pertimbangkan `withoutVite()` di CI |

---

## 7. Keputusan yang Dibutuhkan Sebelum Phase 2

Minimal:

1. **OQ-01** — role mapping (`admin` existing vs role baru).
2. **OQ-02** — registrasi publik.
3. **OQ-11** — struktur fakultas/prodi.
4. **OQ-50** — identitas universitas.

Untuk Phase 3–5, lihat `docs/SIAKA_OPEN_QUESTIONS.md`.

---

## 8. Rekomendasi Langkah Berikutnya

1. `git init` dan commit baseline (jika disetujui).
2. Putuskan OQ-01, OQ-02, OQ-11, OQ-50.
3. Mulai Phase 2: `academic_levels`, `faculties`, `study_programs`, `academic_years`, `semesters`, `academic_calendars`, `buildings`, `rooms`, `class_types`.
4. Setelah tabel fakultas/prodi ada, kerjakan F-09/F-10 (scope users + `AcademicScopeService`).
5. Lanjut F-11/F-12/F-13 (role SIAKA, settings, dashboard).

---

## 9. Kesimpulan

Fondasi operasional sudah siap: aplikasi dapat di-build, storage aktif, test hijau, activity log tidak lagi terbuka, dan middleware siap menerima action khusus. Phase 2 membutuhkan keputusan struktur organisasi dan role sebelum modul master akademik dibuat.
