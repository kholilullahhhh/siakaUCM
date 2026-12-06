# SIAKA — Landing Page Permission Design

**Status:** Phase 1 — rancangan untuk persetujuan  
**Prinsip:** gunakan RBAC dan `CheckPermission` existing; jangan membuat middleware permission baru.

---

## 1. Pemetaan ke Konvensi Existing

Prompt meminta nama permission seperti `landing-page.read`, tetapi project existing memeriksa permission melalui slug menu:

```php
->middleware('check.permission:{menu-slug}')
```

dan action route dipetakan menjadi `read/create/update/delete` pada pivot `role_menu`.

Karena itu rancangan ini **tidak membuat sistem permission dot-notation baru**. Kebutuhan bisnis dipetakan sebagai berikut:

| Kebutuhan prompt | Pemetaan existing |
|---|---|
| `landing-page.read` | `can_read` pada menu CMS terkait |
| `landing-page.create` | `can_create` pada menu CMS terkait |
| `landing-page.update` | `can_update` pada menu CMS terkait |
| `landing-page.delete` | `can_delete` pada menu CMS terkait |
| `landing-page.publish` | Aksi publish dipetakan ke `update` pada menu terkait + guard role di service/controller |
| `organization.read` | `can_read` pada menu Struktur Organisasi |
| `organization.create` | `can_create` pada menu Struktur Organisasi |
| `organization.update` | `can_update` pada menu Struktur Organisasi |
| `organization.delete` | `can_delete` pada menu Struktur Organisasi |
| `organization.publish` | Aksi publish periode dipetakan ke `update` + guard admin CMS di service |

Bila disetujui, pemetaan ini menghindari perubahan middleware dan tetap memakai menu management existing.

## 2. Menu Admin Usulan

Parent usulan: **Landing Page Management** (`landing-page`).

| Submenu | Slug menu | Aksi utama |
|---|---|---|
| General Settings | `landing-settings.index` | read/update settings |
| Hero & Slider | `landing-hero-slides.index` | CRUD + publish |
| Profil Universitas | `landing-pages.index` | read/update halaman generik |
| Visi & Misi | `landing-pages.index` | sama dengan profil; dapat dibatasi filter `page_key` pada implementasi |
| Statistik Universitas | `landing-stats.index` | CRUD + publish |
| Fakultas & Program Studi | `landing-faculties.index` | read/update field presentasi master |
| Struktur Organisasi | `organization-chart.index` | CRUD periode/posisi/pejabat + publish |
| Berita & Artikel | `news-articles.index` | CRUD + publish |
| Galeri | `gallery-items.index` | CRUD + publish |
| Fasilitas Kampus | `campus-facilities.index` | CRUD + publish |
| Kontak & Sosial Media | `landing-settings.index` | read/update settings |
| Navigation Menu | `navigation-items.index` | CRUD + publish |
| Footer Management | `landing-settings.index` | read/update settings |
| SEO Management | `landing-settings.index` | read/update settings |

Catatan: beberapa submenu berbagi satu menu permission (`landing-settings.index`, `landing-pages.index`). Ini mengikuti pola awal project dan mengurangi ledakan menu permission; controller/service tetap membatasi halaman/grup yang dapat diakses.

## 3. Matriks Role Usulan

| Role | CMS umum | Struktur organisasi | Publish |
|---|---|---|---|
| `super-admin` | CRUD penuh (bypass existing) | CRUD penuh | Ya |
| `admin` | CRUD penuh | CRUD penuh | Ya |
| `admin-akademik` | CRUD penuh | CRUD penuh | Ya |
| `pimpinan` | Read | Read | Tidak |
| `admin-fakultas` | Read konten yang relevan; tidak mengelola struktur universitas | Read | Tidak |
| `admin-prodi` | Read konten yang relevan; tidak mengelola struktur universitas | Read | Tidak |
| `dosen` | Tidak ada menu CMS | Read publik/internal sesuai menu bila diberikan | Tidak |
| `mahasiswa` | Tidak ada menu CMS | Publik saja | Tidak |
| `admin-keuangan` | Tidak ada menu CMS landing | Tidak | Tidak |

Detail permission per menu akan difinalisasi pada seeder implementasi dan dicatat pada dokumen ini bila disetujui.

## 4. Aksi Tertentu

Route aksi yang bukan suffix CRUD standar harus dipetakan pada `CheckPermission::$routeNameMap`, mengikuti pola Phase 4–7:

- publish/unpublish konten: `update` pada menu konten terkait;
- publish periode organisasi: `update` pada `organization-chart.index`;
- preview admin: `read`;
- copy periode: `create` pada `organization-chart.index`.

Service juga melakukan guard tambahan untuk publish struktur organisasi agar hanya role CMS yang disetujui yang dapat menayangkan periode.

## 5. Batasan Publik

- Route publik tidak memakai middleware auth atau `check.permission`.
- Repository publik wajib menyaring `status = published` dan syarat visible/jadwal yang relevan.
- File bukti privat existing tidak terpengaruh; gambar CMS memang berada pada disk publik.
