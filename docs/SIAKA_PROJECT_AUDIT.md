# SIAKA — Project Audit

**Produk:** SIAKA (Sistem Informasi Akademik) Universitas Cokroaminoto Makassar
**Basis proyek:** `D:\laravel\base-laravel`
**Tanggal audit:** 6 Desember 2026
**Status:** Phase 0 selesai — belum ada perubahan kode aplikasi
**Metode:** pembacaan langsung migration, model, controller, service, repository, request, route, middleware, Blade, konfigurasi, seeder, dan test; verifikasi dengan `php artisan about`, `php artisan migrate:status`, `php artisan route:list`, dan `php artisan test`.

> Dokumen ini hanya memuat temuan yang dapat diverifikasi dari repository. Hal-hal yang belum pasti ditandai sebagai **OPEN QUESTION** dan dibahas di `docs/SIAKA_OPEN_QUESTIONS.md`.

---

## 1. Ringkasan Eksekutif

Fondasi proyek sudah layak menjadi basis SIAKA:

- Laravel 12.75.0, PHP 8.3.30, Vite 7, Bootstrap 5 (template Sneat).
- Arsitektur Controller → Service → Repository → Model sudah berjalan.
- RBAC berbasis tabel `roles`, `menus`, `role_menu` dengan permission CRUD per menu.
- Audit trail otomatis melalui trait `LogsActivity`.
- Manajemen file melalui `FileUploadService` + tabel `media`.
- Pengaturan aplikasi melalui tabel `settings` + cache.
- Export Excel, PDF, import Excel, Swagger, dan impersonation sudah tersedia.
- Pola CRUD lengkap dapat dilihat pada modul `Products`.

Namun, kondisi operasional workspace saat audit **belum siap untuk pengembangan fitur**:

1. **Semua migration masih `Pending`** pada koneksi MySQL yang dikonfigurasi (`.env`: `DB_CONNECTION=mysql`, `DB_DATABASE=laravel`). Artinya skema ada di migration, tetapi belum diterapkan ke database lokal ini.
2. **`public/build/manifest.json` belum ada**. Akibatnya test yang merender Blade gagal dengan `Vite manifest not found`.
3. **Symlink `public/storage` belum dibuat**. File upload ke disk `public` tidak akan dapat diakses lewat URL sampai `php artisan storage:link` dijalankan.
4. **Baseline test:** 14 test lulus, 1 test gagal karena Vite manifest (bukan karena logika aplikasi).
5. **Belum ada domain akademik** sama sekali: tidak ada tabel fakultas, prodi, mahasiswa, dosen, kurikulum, KRS, presensi, atau nilai.
6. **Workspace bukan repository Git aktif.** Tidak ada direktori `.git`, sehingga perubahan belum dapat dilacak, di-review, atau di-rollback. Ini harus disiapkan sebelum implementasi Phase 2.

Kesimpulan: SIAKA harus dibangun sebagai **lapisan domain akademik baru** di atas fondasi yang ada, tanpa membuat ulang autentikasi, RBAC, layout, atau service-repository.

---

## 2. Teknologi yang Terverifikasi

| Komponen | Versi / Konfigurasi | Sumber |
|---|---|---|
| PHP | 8.3.30 (requirement `^8.2`) | `php artisan about`, `composer.json` |
| Laravel | 12.75.0 | `php artisan about` |
| Database target | MySQL, database `laravel` | `.env` |
| Database test | SQLite `:memory:` | `phpunit.xml` |
| Frontend | Vite 7, Bootstrap 5.3.3, Sneat template | `package.json`, `vite.config.js` |
| CSS/JS | SCSS + JS assets di `resources/assets` | `vite.config.js` |
| Testing | Pest 3 + PHPUnit 11 | `composer.json`, `tests/Pest.php` |
| Formatter | Laravel Pint 1.24 | `composer.json` |
| Excel | `maatwebsite/excel` ^3.1 | `composer.json` |
| PDF | `barryvdh/laravel-dompdf` ^3.1 | `composer.json` |
| Gambar | `intervention/image` ^3.11 | `composer.json` |
| API Docs | `darkaonline/l5-swagger` ^9.0 | `composer.json` |
| API Auth | Laravel Sanctum ^4.0 | `composer.json` |
| Timezone | `Asia/Makassar` | `php artisan about` |
| Locale | `en` | `php artisan about` |

Catatan: meskipun `package.json` memuat Tailwind, layout utama menggunakan Bootstrap/Sneat dan asset SCSS. Jangan menganggap Tailwind sebagai sistem styling utama.

---

## 3. Struktur Direktori Penting

```text
app/
  Console/Commands/MakeFeature.php       generator CRUD
  Contracts/Repositories/                interface repository
  Exports/                               export Excel
  Helpers/                               ResponseHelper, SettingHelper, ViewConfigHelper
  Http/Controllers/                      controller web + Api/
  Http/Middleware/                       CheckPermission, CheckMaintenanceMode
  Http/Requests/                         FormRequest + BaseRequest
  Imports/                               import Excel
  Models/                                model Eloquent
  Providers/AppServiceProvider.php       binding repository, gate, view composer
  Repositories/                          implementasi repository
  Services/                              business logic
  Traits/LogsActivity.php                audit trail otomatis
bootstrap/app.php                        routing, middleware alias, exception handler
config/                                  konfigurasi Laravel + custom.php + l5-swagger.php
database/migrations/                     16 migration
database/seeders/                        role/menu, user, setting, extra menu
resources/views/layouts/                 layout Sneat
resources/views/pages/                   halaman aplikasi
resources/assets/                        asset template (SCSS, JS, vendor)
routes/web.php                           route web
routes/api.php                           route API
tests/Feature/                           Feature test Pest
tests/Unit/                              Unit test Pest
```

---

## 4. Arsitektur Aplikasi

### 4.1 Alur request

```text
HTTP Request
  → bootstrap/app.php (middleware global/web)
  → Route (routes/web.php)
  → Middleware auth + check.permission
  → Controller (tipis)
  → Service (business logic)
  → Repository (query Eloquent)
  → Model
  → Database
  → Controller mengembalikan redirect/JSON/Blade
```

### 4.2 Lapisan dan tanggung jawab

| Lapisan | Lokasi | Tanggung jawab | Contoh |
|---|---|---|---|
| Controller | `app/Http/Controllers` | menerima request, memanggil service, memilih response | `ProductsController` |
| FormRequest | `app/Http/Requests` | validasi dan normalisasi input | `ProductsRequest` |
| Service | `app/Services` | business logic, workflow, transaksi | `ProductsService`, `UserService` |
| Repository | `app/Repositories` | query database | `BaseRepository`, `UserRepository` |
| Contract | `app/Contracts/Repositories` | interface repository | `ProductsRepository` |
| Model | `app/Models` | relasi, fillable, cast, trait audit | `Products`, `User` |
| Trait | `app/Traits` | audit trail | `LogsActivity` |

### 4.3 Dependency Injection

Binding repository dilakukan manual di `App\Providers\AppServiceProvider::register()`:

```php
$this->app->bind(
    \App\Contracts\Repositories\ProductsRepository::class,
    \App\Repositories\ProductsRepository::class
);
```

Konsekuensi: setiap repository baru **wajib** didaftarkan. Jika tidak, container akan gagal me-resolve service/controller.

### 4.4 Middleware

Alias middleware di `bootstrap/app.php`:

- `check.permission` → `App\Http\Middleware\CheckPermission`
- `maintenance` → `App\Http\Middleware\CheckMaintenanceMode`

`CheckMaintenanceMode` ditambahkan ke group `web`, sehingga dicek pada setiap request web.

### 4.5 Exception handling

`bootstrap/app.php` merender exception sebagai JSON untuk request `api/*` atau yang meminta JSON, menggunakan `ResponseHelper::error()`. Untuk web, `AuthenticationException` dibiarkan ditangani Laravel (redirect ke login).

### 4.6 Response convention

- Web sukses: redirect dengan `->with('success', '...')`.
- Web gagal: redirect dengan `->with('error', '...')`.
- AJAX/JSON: `ResponseHelper::success()` / `error()` dengan envelope:

```json
{ "success": true, "message": "...", "data": null }
```

- Validasi JSON dari `BaseRequest`: `{ "status": false, "message": "Validation error", "errors": {...} }` dengan HTTP 422.

---

## 5. Struktur Database Existing

### 5.1 Status migration

`php artisan migrate:status` pada workspace ini menampilkan **seluruh 16 migration berstatus Pending**. Database MySQL yang dikonfigurasi belum memiliki tabel aplikasi.

Implikasi:

- Skema aktual belum bisa diverifikasi dari database; sumber kebenaran saat ini adalah file migration.
- Sebelum pengembangan, jalankan `php artisan migrate --seed` pada database yang benar.
- Jangan menganggap data produksi sudah ada di workspace ini.

### 5.2 Daftar tabel existing

| Tabel | Jenis | Tujuan | Relasi utama |
|---|---|---|---|
| `users` | auth | akun login | `role_id` → `roles` |
| `password_reset_tokens` | auth | reset password | — |
| `sessions` | auth | session web | `user_id` |
| `cache`, `cache_locks` | sistem | cache database | — |
| `jobs`, `job_batches`, `failed_jobs` | sistem | queue database | — |
| `roles` | RBAC | daftar role | — |
| `menus` | RBAC | menu sidebar | `parent_id` self-reference |
| `role_menu` | RBAC | permission role per menu | `role_id`, `menu_id` |
| `activity_logs` | audit | audit trail | `user_id`, morph `subject` |
| `media` | file | metadata file upload | `user_id` |
| `personal_access_tokens` | API | token Sanctum | morph `tokenable` |
| `products` | contoh | modul CRUD contoh | — |
| `settings` | konfigurasi | key-value setting aplikasi | — |

### 5.3 Detail tabel existing

#### `users`

| Kolom | Tipe | Constraint |
|---|---|---|
| `id` | bigint unsigned | PK |
| `role_id` | bigint unsigned nullable | FK `roles.id` |
| `name` | varchar(255) | required |
| `email` | varchar(255) | unique |
| `email_verified_at` | timestamp nullable | — |
| `avatar` | varchar(255) nullable | path file |
| `password` | varchar(255) | hashed |
| `remember_token` | varchar(100) nullable | — |
| `created_at`, `updated_at` | timestamp | — |

Relasi: `User belongsTo Role`; `User hasMany ActivityLog`; `User hasMany Media`.

#### `roles`

| Kolom | Tipe | Constraint |
|---|---|---|
| `id` | bigint unsigned | PK |
| `name` | varchar(255) | required |
| `slug` | varchar(255) | unique |
| `created_at`, `updated_at` | timestamp | — |

Relasi: `Role hasMany User`; `Role belongsToMany Menu` melalui `role_menu`.

#### `menus`

| Kolom | Tipe | Constraint |
|---|---|---|
| `id` | bigint unsigned | PK |
| `parent_id` | bigint unsigned nullable | FK `menus.id`, cascade delete |
| `name` | varchar(255) | required |
| `icon` | varchar(255) nullable | class icon Remix |
| `path` | varchar(255) nullable | URL/path |
| `slug` | varchar(255) | unique |
| `order_no` | integer | default 0 |
| `is_active` | boolean | default true |
| `created_at`, `updated_at` | timestamp | — |

Relasi: `Menu belongsTo Menu` (parent); `Menu hasMany Menu` (children); `Menu belongsToMany Role`.

#### `role_menu`

| Kolom | Tipe | Constraint |
|---|---|---|
| `id` | bigint unsigned | PK |
| `role_id` | bigint unsigned | FK `roles.id`, cascade |
| `menu_id` | bigint unsigned | FK `menus.id`, cascade |
| `can_create` | boolean | default false |
| `can_read` | boolean | default true |
| `can_update` | boolean | default false |
| `can_delete` | boolean | default false |
| `created_at`, `updated_at` | timestamp | — |

**Catatan penting:** tidak ada unique constraint `(role_id, menu_id)`. Ini berpotensi menghasilkan baris duplikat. Seeder memakai `updateOrInsert`, tetapi operasi lain bisa menambah duplikat.

#### `activity_logs`

| Kolom | Tipe | Constraint |
|---|---|---|
| `id` | bigint unsigned | PK |
| `user_id` | bigint unsigned nullable | FK `users.id`, null on delete |
| `action` | varchar(50) | indexed |
| `description` | varchar(255) nullable | — |
| `subject_type`, `subject_id` | morph | nullable |
| `old_values`, `new_values` | json nullable | — |
| `properties` | json nullable | — |
| `ip_address` | varchar(45) nullable | — |
| `user_agent` | text nullable | — |
| `created_at`, `updated_at` | timestamp | `created_at` indexed |

#### `media`

| Kolom | Tipe | Constraint |
|---|---|---|
| `id` | bigint unsigned | PK |
| `user_id` | bigint unsigned nullable | FK `users.id`, null on delete |
| `filename` | varchar(255) | — |
| `original_name` | varchar(255) | — |
| `mime_type` | varchar(255) | — |
| `size` | bigint unsigned | bytes |
| `disk` | varchar(255) | default `public` |
| `path` | varchar(255) | — |
| `collection` | varchar(255) nullable | contoh `avatars`, `products` |
| `meta` | json nullable | width/height |
| `created_at`, `updated_at` | timestamp | — |

#### `products`

| Kolom | Tipe | Constraint |
|---|---|---|
| `id` | bigint unsigned | PK |
| `cover` | varchar(255) | required |
| `name` | varchar(255) | required |
| `price` | integer | required |
| `quantity` | integer | required |
| `description` | varchar(255) | required |
| `is_active` | boolean | default true |
| `created_at`, `updated_at` | timestamp | — |

Modul ini adalah contoh CRUD, bukan domain akademik. Jangan dihapus tanpa persetujuan; bisa disembunyikan dari menu jika SIAKA sudah berjalan.

#### `settings`

| Kolom | Tipe | Constraint |
|---|---|---|
| `id` | bigint unsigned | PK |
| `key` | varchar(255) | unique |
| `value` | text nullable | — |
| `group` | varchar(255) | default `general` |
| `type` | varchar(255) | default `text` |
| `label` | varchar(255) nullable | — |
| `created_at`, `updated_at` | timestamp | — |

Setting yang sudah di-seed: `app_name`, `app_description`, `app_keywords`, `app_logo`, `app_favicon`, `contact_email`, `contact_phone`, `social_instagram`, `maintenance_mode`, `allow_registration`, `theme_color`.

### 5.4 ERD existing (ringkas)

```mermaid
erDiagram
    ROLES ||--o{ USERS : has
    ROLES ||--o{ ROLE_MENU : grants
    MENUS ||--o{ ROLE_MENU : granted_in
    MENUS ||--o{ MENUS : parent_of
    USERS ||--o{ ACTIVITY_LOGS : performs
    USERS ||--o{ MEDIA : uploads

    ROLES {
        bigint id PK
        string name
        string slug UK
    }
    USERS {
        bigint id PK
        bigint role_id FK
        string name
        string email UK
        string avatar
    }
    MENUS {
        bigint id PK
        bigint parent_id FK
        string name
        string slug UK
        string path
        int order_no
        boolean is_active
    }
    ROLE_MENU {
        bigint id PK
        bigint role_id FK
        bigint menu_id FK
        boolean can_create
        boolean can_read
        boolean can_update
        boolean can_delete
    }
    ACTIVITY_LOGS {
        bigint id PK
        bigint user_id FK
        string action
        string description
        string subject_type
        bigint subject_id
    }
    MEDIA {
        bigint id PK
        bigint user_id FK
        string path
        string collection
    }
```

---

## 6. Sistem Autentikasi

### 6.1 Mekanisme

- Guard default: `web` (session), provider `users` → `App\Models\User`.
- Login: `AuthController::login()` dengan validasi email/password, `Auth::attempt()`, regenerate session, dan log aktivitas `login`.
- Register: hanya jika setting `allow_registration = '1'`; user baru otomatis mendapat role `visitor` (fallback `user`).
- Logout: log aktivitas `logout`, invalidasi session, regenerate CSRF token.
- Impersonation: Super Admin dapat login sebagai user lain; ID admin asli disimpan di session `impersonate_admin_id`.
- Maintenance mode: setting `maintenance_mode = '1'` memblokir request web kecuali login/logout dan Super Admin.

### 6.2 Catatan keamanan

- Login error message masih berbahasa Inggris: “The provided credentials do not match our records.”
- Register publik membuat user dengan role `visitor`. Untuk SIAKA, registrasi publik sebaiknya dinonaktifkan atau dibatasi, karena akun mahasiswa/dosen semestinya dibuat oleh admin akademik.
- `ImpersonateController::start()` hanya mengizinkan `super-admin`, tetapi tombol impersonate di `user/index.blade.php` juga ditampilkan untuk role `admin`. Ini inkonsistensi UI/otorisasi.
- Route `activity-log` tidak memakai `check.permission`, sehingga semua user yang login dapat melihat seluruh audit log. Ini perlu dikaji untuk SIAKA.

---

## 7. Sistem RBAC

### 7.1 Komponen

| Komponen | Lokasi | Fungsi |
|---|---|---|
| Role | `app/Models/Role.php` | daftar role |
| Menu | `app/Models/Menu.php` | menu sidebar + slug permission |
| Pivot `role_menu` | migration | CRUD permission per role/menu |
| `User::hasPermission()` | `app/Models/User.php` | cek `can_{action}` |
| `Gate::before` | `AppServiceProvider` | bypass total untuk `super-admin` |
| `Gate::define('access')` | `AppServiceProvider` | cek permission di Blade |
| `CheckPermission` | middleware | proteksi route berdasarkan slug menu |
| Permission UI | `pages/permission/index.blade.php` | matriks CRUD per role |
| Sidebar | `AppServiceProvider` view composer | hanya menu `can_read` yang tampil |

### 7.2 Cara kerja `CheckPermission`

Route memakai parameter slug menu, contoh:

```php
Route::resource('products', ProductsController::class)
    ->middleware('check.permission:products.index');
```

Middleware memetakan nama route ke action:

| Suffix route | Action |
|---|---|
| `index`, `show`, `health` | `read` |
| `create`, `store`, `backup` | `create` |
| `edit`, `update` | `update` |
| `destroy` | `delete` |

Route tertentu dipetakan eksplisit:

- `products.export.excel` → read
- `products.export.pdf` → read
- `products.import.excel` → create
- `settings.clear-cache` → update

Jika action tidak dikenali, middleware **fail closed** (403).

### 7.3 Keterbatasan RBAC existing

1. **Tidak ada pembatasan data** berdasarkan fakultas/prodi/kelas/kepemilikan. RBAC hanya mengatur akses menu/aksi.
2. **Aksi khusus** seperti `approve`, `reject`, `finalize`, `publish`, `reopen`, `verify`, `correct` belum memiliki pemetaan. Route baru dengan nama aksi tersebut akan ditolak 403.
3. **`role_menu` tidak memiliki unique constraint** `(role_id, menu_id)`.
4. **Menu global**, tidak per fakultas/prodi. Pembatasan data harus di lapisan aplikasi (policy/query scope).
5. **Super Admin bypass** melalui `Gate::before` dan `User::hasPermission()`, tetapi bukan melalui middleware; middleware tetap memanggil `hasPermission()` yang mengembalikan true untuk Super Admin.
6. **Activity log tidak diproteksi permission** (lihat 6.2).
7. **Role `admin`** sudah ada, tetapi seeder hanya memberi akses dashboard, user, dan activity log; produk tidak diberikan ke `admin`. Ini perlu dirapikan saat membuat role SIAKA.

### 7.4 Rekomendasi RBAC SIAKA

- Tetap gunakan `roles`, `menus`, `role_menu`.
- Tambah role SIAKA melalui seeder idempotent, bukan migration baru.
- Tambah menu SIAKA dengan slug yang konsisten.
- Tambah pemetaan aksi khusus di `CheckPermission` atau tambahkan parameter action opsional pada middleware.
- Tambah policy/query scope untuk data fakultas/prodi/kelas/mahasiswa.
- Tambah unique index `role_menu(role_id, menu_id)` setelah deduplikasi.
- Proteksi `activity-log` dengan permission, minimal `activity-log.index` read untuk role tertentu.

---

## 8. Pola Implementasi CRUD Existing (Referensi: Products)

### 8.1 File yang terlibat

| Layer | File |
|---|---|
| Migration | `database/migrations/2026_01_04_043456_create_products_table.php` |
| Model | `app/Models/Products.php` |
| Contract | `app/Contracts/Repositories/ProductsRepository.php` |
| Repository | `app/Repositories/ProductsRepository.php` |
| Service | `app/Services/ProductsService.php` |
| Controller | `app/Http/Controllers/ProductsController.php` |
| Request | `app/Http/Requests/ProductsRequest.php` |
| Views | `resources/views/pages/products/{index,create,edit,pdf}.blade.php` |
| Route | `routes/web.php` |
| Binding | `app/Providers/AppServiceProvider.php` |
| Permission | `database/seeders/RoleAndMenuSeeder.php` |
| Export/Import | `app/Exports/ProductsExport.php`, `app/Imports/ProductsImport.php` |

### 8.2 Alur CRUD

1. Route resource `products` dilindungi `check.permission:products.index`.
2. `ProductsController` menerima request dan memanggil `ProductsService`.
3. `ProductsService` extends `BaseService`, memakai `ProductsRepository`.
4. `ProductsRepository` extends `BaseRepository`, memakai model `Products`.
5. `Products` memakai `LogsActivity` dan cast `is_active` boolean.
6. `ProductsRequest` memvalidasi cover, name, price, quantity, description, is_active.
7. `index` merender tabel Blade; delete memakai AJAX + `AlertHandler.confirm` dan mengembalikan JSON `ResponseHelper::success()` jika `wantsJson()`.
8. Export Excel/PDF dan import Excel tersedia sebagai contoh.

### 8.3 Hal yang perlu diperbaiki saat meniru pola ini

- `ProductsController` masih memuat business logic (upload cover, hapus media, set `is_active`). Untuk SIAKA, pindahkan ke service.
- `BaseRepository::all()` mengembalikan seluruh data tanpa pagination/filter. Untuk data akademik besar, tambahkan method `paginate()`/`filter()`.
- `BaseService` belum membungkus operasi multi-tabel dalam `DB::transaction()`. SIAKA wajib memakai transaksi untuk KRS, registrasi, nilai, presensi.
- Model `Products` memakai nama plural. Untuk SIAKA, gunakan nama singular sesuai konvensi Laravel (`Student`, `Lecturer`, `Course`), kecuali ada alasan kuat.
- `Products` tidak memakai soft delete. Untuk master akademik, pertimbangkan `SoftDeletes`.

### 8.4 Generator `make:feature`

`php artisan make:feature Nama` atau `php artisan make:feature Sub/Nama` menghasilkan:

- Model
- Migration
- Contract repository
- Repository
- Service
- Controller
- FormRequest
- 4 Blade view (index, create, edit, show)
- Binding otomatis di `AppServiceProvider`
- Route resource otomatis di `routes/web.php`

Keterbatasan generator:

- View dan validasi masih stub `name`; wajib disesuaikan.
- Label dan pesan memakai Bahasa Indonesia.
- Route yang dihasilkan memakai slug dari nama fitur/subfolder; untuk SIAKA, route name dan slug menu perlu diselaraskan manual.
- Generator tidak membuat seeder menu/permission.
- Generator tidak membuat test.

---

## 9. Komponen UI/UX Existing

### 9.1 Layout dan template

- Layout utama: `resources/views/layouts/layoutMaster.blade.php`.
- Layout turunan: `contentNavbarLayout`, `horizontalLayout`, `blankLayout`, `layoutFront`.
- Sidebar: `layouts/sections/menu/verticalMenu.blade.php`; menu diambil dari `$menuData` yang di-share `AppServiceProvider`.
- Navbar: `layouts/sections/navbar/navbar.blade.php`.
- Footer: `layouts/sections/footer/footer.blade.php`.
- Asset: `resources/assets` (Sneat), Vite.

### 9.2 Library UI yang tersedia

| Kebutuhan | Library |
|---|---|
| CSS framework | Bootstrap 5.3.3 |
| Icon | Remix Icon |
| Chart | ApexCharts, Chart.js |
| Alert/confirm | SweetAlert2 + Toastr via `window.AlertHandler` |
| Select | Select2 |
| Date/time | Flatpickr, Bootstrap Datepicker, Daterangepicker |
| Table | DataTables (terpasang, belum dipakai konsisten) |
| Form validation | `@form-validation/bundle` |
| File upload | Dropzone |
| Rich text | Quill |
| Tag input | Tagify |
| Calendar | FullCalendar |
| PDF | pdfMake (frontend), DomPDF (backend) |
| Excel | Maatwebsite Excel |

### 9.3 Pola Blade yang sudah dipakai

- `@extends('layouts/layoutMaster')`
- `@section('title', ...)`
- `@section('content')`
- `@section('vendor-style')`, `@section('page-style')`
- `@section('vendor-script')`, `@section('page-script')`
- `@vite([...])` untuk asset
- `@forelse` untuk tabel + empty state
- Modal Bootstrap untuk import/detail
- `window.AlertHandler.confirm()` untuk konfirmasi delete
- `window.AlertHandler.handle(response)` untuk feedback JSON
- `session('success')`, `session('error')` ditampilkan global di `scripts.blade.php`

### 9.4 Komponen yang bisa ditiru untuk SIAKA

- Card statistik dashboard (`pages/dashboard/admin.blade.php`).
- Tabel dengan header, badge status, aksi dropdown, empty state (`pages/user/index.blade.php`, `pages/products/index.blade.php`).
- Form create/edit dengan `@csrf`, `@method`, error feedback.
- Filter form GET (`pages/activity-log/index.blade.php`).
- Matriks permission (`pages/permission/index.blade.php`).
- Tab settings (`pages/settings/index.blade.php`).
- Modal import (`pages/products/index.blade.php`).
- Pagination Laravel Bootstrap 5 (`$logs->links()`).

### 9.5 Keterbatasan UI existing

- Banyak halaman belum memakai DataTables untuk search/sort/pagination client-side.
- `user/index` dan `products/index` memakai `$data`/`$users` dari `all()` tanpa pagination server-side.
- Belum ada komponen Blade reusable untuk filter, status badge, atau empty state; masih duplikasi markup.
- Dashboard admin masih berisi placeholder chart dan teks template.
- Beberapa teks mengandung karakter encoding rusak (emoji) pada README/komentar; jangan meniru.
- Locale aplikasi `en`, tetapi UI utama berbahasa Indonesia. Untuk SIAKA, pertahankan label Indonesia dan pertimbangkan `APP_LOCALE=id`.

---

## 10. Modul yang Dapat Digunakan Kembali

| Modul existing | Reuse untuk SIAKA | Catatan |
|---|---|---|
| Autentikasi session | Login semua role | Jangan buat guard baru |
| RBAC role/menu/permission | Semua modul | Tambah role/menu, jangan tabel baru |
| `LogsActivity` | Audit akademik | Pasang di model transaksi penting |
| `ActivityLogService` | Log manual (approve, finalize, export) | Gunakan untuk aksi non-CRUD |
| `FileUploadService` + `Media` | Foto mahasiswa/dosen, bukti bayar | Jalankan `storage:link` |
| `SettingService` + `settings` | Konfigurasi akademik, identitas universitas | Gunakan group `academic`/`university` |
| `ResponseHelper` | API/AJAX | Konsisten |
| `BaseRequest` | Validasi web/API | Gunakan untuk semua FormRequest |
| `BaseRepository`/`BaseService` | CRUD akademik | Tambah pagination/transaksi |
| `make:feature` | Scaffold modul | Sesuaikan setelah generate |
| Export Excel | Laporan akademik | Buat export class per laporan |
| DomPDF | KHS, transkrip, laporan | Buat Blade PDF |
| Swagger | API akademik (opsional) | Tambah anotasi |
| `AlertHandler` | Feedback UI | Gunakan untuk delete/approve |
| `CheckPermission` | Proteksi route | Tambah action map |
| `DashboardController` | Dashboard per role | Perlu refactor mapping role |
| `ImpersonateService` | Support Super Admin | Batasi UI sesuai otorisasi |

---

## 11. Kekurangan Fondasi Project

| ID | Temuan | Dampak | Prioritas |
|---|---|---|---|
| F-01 | Semua migration `Pending` di database MySQL workspace | Tidak bisa menjalankan aplikasi/test integrasi dengan data nyata | Kritis |
| F-02 | `public/build/manifest.json` tidak ada | Test Blade gagal; UI tidak termuat di production | Kritis |
| F-03 | `public/storage` belum di-link | File upload tidak bisa diakses via URL | Kritis |
| F-04 | `role_menu` tidak punya unique `(role_id, menu_id)` | Duplikasi permission, hasil cek tidak deterministik | Tinggi |
| F-05 | Tidak ada data scope/policy fakultas/prodi/kelas | RBAC hanya menu; risiko data bocor | Tinggi |
| F-06 | `CheckPermission` belum mendukung aksi khusus (`approve`, `finalize`, dll.) | Route workflow SIAKA akan 403 | Tinggi |
| F-07 | `DashboardController` hardcode slug `super-admin`/`admin` | Role SIAKA akan mendapat dashboard user | Tinggi |
| F-08 | `BaseRepository::all()` tanpa pagination/filter | Performa buruk pada data besar | Tinggi |
| F-09 | `BaseService` belum memakai transaksi | Risiko data KRS/nilai tidak konsisten | Tinggi |
| F-10 | Belum ada seed konfigurasi akademik (SKS, grade scale, attendance) | Business rule terpaksa hardcode | Tinggi |
| F-11 | Belum ada factory/seeder domain akademik | Sulit menulis test dan demo | Sedang |
| F-12 | Belum ada konvensi soft delete/arsip | Risiko kehilangan histori akademik | Sedang |
| F-13 | Route `activity-log` tanpa permission | Semua user bisa melihat audit seluruh sistem | Tinggi |
| F-14 | UI impersonate untuk `admin` tidak sesuai otorisasi controller | Kebingungan/kesan bug | Sedang |
| F-15 | Belum ada queue job/scheduler untuk notifikasi/import besar | Proses berat memblokir request | Sedang |
| F-16 | Belum ada API resource/rate limit untuk API akademik | API belum siap produksi | Sedang |
| F-17 | Test view bergantung pada Vite manifest | Test tidak portabel di CI | Sedang |
| F-18 | Belum ada dokumentasi domain (sebelum audit ini) | Onboarding lambat | Sedang |
| F-19 | Locale `en`, timezone `Asia/Makassar` | Format tanggal/bahasa tidak konsisten | Rendah |
| F-20 | Backup MySQL memakai `mysqldump` + password di command line | Risiko keamanan/kompatibilitas Windows | Rendah |
| F-21 | Seeder `RoleAndMenuSeeder` tidak memberi akses produk ke `admin` | Hak akses tidak konsisten | Rendah |
| F-22 | `UserService` meng-uppercase nama | Perlu keputusan untuk nama mahasiswa/dosen | Rendah |
| F-23 | Workspace tidak memiliki `.git` (bukan repository Git aktif) | Tidak ada riwayat, review, atau rollback perubahan | Kritis |

---

## 12. Rekomendasi Pengembangan SIAKA

### 12.1 Prinsip

1. **Reuse** autentikasi, RBAC, layout, audit, media, settings, export/PDF.
2. **Jangan** membuat tabel RBAC baru, guard baru, atau layout baru.
3. **Pisahkan** identitas login (`users`) dari profil akademik (`students`, `lecturers`).
4. **Tambahkan** data scope melalui kolom nullable di `users` + policy/query scope, bukan tabel RBAC duplikat.
5. **Gunakan** transaksi database untuk semua workflow multi-tabel.
6. **Simpan** snapshot data penting (SKS, kode/nama mata kuliah, nilai) di tabel hasil agar histori tidak rusak saat kurikulum berubah.
7. **Hindari** hardcode kebijakan akademik; gunakan `settings` group `academic` dan tabel `grade_scales`.
8. **Validasi konflik jadwal di backend**, bukan hanya UI.
9. **Terapkan ownership** di backend: mahasiswa hanya data sendiri, dosen hanya kelas yang diampu.
10. **Buat test** untuk setiap aturan bisnis kritis.

### 12.2 Urutan fondasi yang disarankan

1. Terapkan migration + seeder yang ada; build asset; storage link.
2. Tambah unique index `role_menu`.
3. Tambah kolom scope akademik di `users` (nullable).
4. Tambah policy/query scope dan test data scope.
5. Tambah konfigurasi akademik di `settings`.
6. Tambah role/menu SIAKA.
7. Baru mulai modul master akademik.

### 12.3 Struktur modul yang disarankan

Gunakan subfolder domain agar tidak menumpuk di root `app/Models`:

```text
app/Models/Academic/        Faculty, StudyProgram, AcademicYear, Semester, ...
app/Models/Student/         Student, StudentRegistration, StudyPlanCard, ...
app/Models/Assessment/      AssessmentComponent, CourseGrade, GradeScale, ...
app/Models/Finance/         BillingType, StudentBill, PaymentRecord
app/Models/Information/     Announcement, AnnouncementTarget
app/Services/...            mengikuti domain
app/Repositories/...        mengikuti domain
app/Contracts/Repositories/ mengikuti domain
app/Http/Controllers/...    mengikuti domain
app/Http/Requests/...       mengikuti domain
resources/views/pages/...   mengikuti domain
```

Generator `make:feature Domain/Name` mendukung namespace subfolder. Setelah generate, selaraskan route name/slug menu secara manual.

---

## 13. Potensi Konflik Database

| Konflik | Dampak | Rekomendasi |
|---|---|---|
| `users` sebagai identitas login vs `students`/`lecturers` sebagai profil | Duplikasi nama/email | `students.user_id`/`lecturers.user_id` nullable unique; data akademik tetap di profil |
| Role existing `admin`, `user`, `visitor` vs role SIAKA | Kebingungan hak akses | Petakan role; tambah role baru; jangan hapus role existing |
| `role_menu` tanpa unique | Duplikasi permission | Tambah unique index setelah dedupe |
| `courses.code` global vs per prodi | Kode bentrok / tidak fleksibel | Rekomendasi global unique; konfirmasi ke universitas (OPEN QUESTION) |
| `semesters` baru vs istilah semester akademik | Nama tabel bisa membingungkan | Gunakan `semesters` untuk periode akademik; `class_offerings` untuk kelas |
| `settings` vs tabel konfigurasi akademik baru | Duplikasi konfigurasi | Gunakan `settings` group `academic`; jangan buat tabel setting baru |
| `products` demo vs menu SIAKA | Sidebar penuh | Sembunyikan menu produk setelah disetujui; jangan hapus modul |
| `media.path` vs kolom foto di profil | Duplikasi path | Simpan path di profil + row `media`; konsisten dengan pola `users.avatar` |
| `activity_logs` volume besar | Query lambat | Index `action`, `created_at`, `subject`; cleanup berkala; arsipkan |
| Soft delete + unique constraint | Baris terhapus menahan unique | Gunakan `is_active`/arsip atau unique parsial; putuskan per tabel |
| `class_participants` vs `study_plan_details` | Duplikasi peserta | `class_participants` = hasil final KRS; `study_plan_details` = rencana; sinkronkan di service |
| Status mahasiswa enum vs tabel master | Permintaan kustomisasi status | Gunakan enum state machine; jika perlu kustom, tambah tabel referensi di fase lanjut |
| Grade scale global vs per prodi | Kebijakan berbeda | Mulai global; jika berbeda, tambah `grade_scale_sets` (OPEN QUESTION) |
| Multi-prodi dosen | `lecturers.study_program_id` tunggal | Gunakan home prodi + `teaching_assignments`; pivot multi-home hanya jika diperlukan |

---

## 14. Rekomendasi Struktur Database Tambahan

Rincian kolom, constraint, dan ERD ada di `docs/SIAKA_DATABASE_DESIGN.md`. Ringkasan tabel baru:

### A. Organisasi
- `academic_levels`
- `faculties`
- `study_programs`

### B. Periode Akademik
- `academic_years`
- `semesters`
- `academic_calendars`
- `admission_waves` (opsional, untuk gelombang penerimaan)

### C. SDM
- `lecturers`

### D. Mahasiswa
- `students`
- `student_academic_histories`
- `student_registrations`
- `student_academic_advisors`

### E. Kurikulum
- `curriculums`
- `courses`
- `curriculum_courses`
- `course_prerequisites`

### F. Kelas dan Jadwal
- `buildings`
- `rooms`
- `class_types`
- `class_offerings`
- `teaching_assignments`
- `class_participants`
- `schedules`

### G. Aktivitas Akademik
- `study_plan_cards`
- `study_plan_details`
- `study_plan_histories`
- `attendance_sessions`
- `attendances`

### H. Penilaian
- `assessment_components`
- `student_assessments`
- `course_grades`
- `grade_scales`

### I. Hasil Akademik
- `semester_results`
- `transcript_snapshots` (opsional)

### J. Keuangan
- `billing_types`
- `student_bills`
- `payment_records`

### K. Informasi
- `announcements`
- `announcement_targets`
- `announcement_reads`
- `notifications` (tabel standar Laravel, opsional)

### L. Konfigurasi
- Gunakan `settings` existing, group `academic` dan `university`.
- Tambah kolom nullable `faculty_id`, `study_program_id` di `users` untuk data scope.

### Tabel existing yang dipakai kembali
`users`, `roles`, `menus`, `role_menu`, `media`, `activity_logs`, `settings`, `personal_access_tokens`, `cache`, `jobs`, `sessions`.

---

## 15. Kesiapan dan Rekomendasi Urutan

### 15.1 Skor kesiapan (kualitatif)

| Aspek | Status | Catatan |
|---|---|---|
| Fondasi Laravel | Siap | Laravel 12, struktur rapi |
| Autentikasi | Siap dipakai | Perlu kebijakan registrasi SIAKA |
| RBAC | Siap dasar | Perlu role/menu SIAKA + data scope |
| UI template | Siap | Banyak komponen tersedia |
| Service-repository | Siap dasar | Perlu pagination + transaksi |
| Audit | Siap | Pasang trait di model akademik |
| File upload | Siap | Perlu `storage:link` |
| Database akademik | Belum ada | Harus dibuat bertahap |
| Data scope | Belum ada | Harus dibuat sebelum modul transaksi |
| Testing | Sebagian | Perlu factory/seeder + `withoutVite()`/build |
| Operasional | Belum siap | Migration pending, asset belum build |

### 15.2 Rekomendasi urutan implementasi

1. **Perbaikan fondasi operasional** (migration, build, storage link, test baseline).
2. **Hardening RBAC** (unique index, action map, proteksi activity log, role/menu SIAKA).
3. **Data scope** (kolom scope di users, policy, query scope, test).
4. **Konfigurasi akademik** (settings group academic, grade scale, status enum).
5. **Phase 2** master akademik (fakultas, prodi, tahun, semester, kalender, ruangan).
6. **Phase 3** mahasiswa, dosen, kurikulum, mata kuliah.
7. **Phase 4** penawaran kelas, jadwal, registrasi, KRS.
8. **Phase 5** presensi, penilaian.
9. **Phase 6** KHS/transkrip.
10. **Phase 7** keuangan, pengumuman, laporan.
11. **Phase 8** finalisasi, keamanan, performa, deployment.

### 15.3 Gate persetujuan

Sebelum Phase 2, perlu keputusan pada `docs/SIAKA_OPEN_QUESTIONS.md`, terutama:

- kebijakan batas SKS,
- skala nilai,
- alur approval KRS,
- persyaratan registrasi,
- pemetaan role dan data scope,
- status akun mahasiswa/dosen.

---

## 16. Kesimpulan

Fondasi proyek **cukup kuat** untuk membangun SIAKA, tetapi belum **siap jalan** karena database, asset build, dan storage link belum disiapkan. Risiko terbesar bukan pada framework, melainkan pada:

1. ketiadaan domain akademik,
2. ketiadaan data scope (fakultas/prodi/kelas/kepemilikan),
3. belum adanya aturan bisnis akademik yang disepakati,
4. duplikasi data yang mungkin terjadi jika `users` dan `students`/`lecturers` tidak dipisahkan dengan benar.

Dengan mengikuti rekomendasi di dokumen ini dan desain di dokumen lanjutan, SIAKA dapat dibangun secara bertahap tanpa merusak fondasi yang sudah ada.
