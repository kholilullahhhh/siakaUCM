# SIAKA — Landing Page Architecture

**Status:** Phase 1 — rancangan untuk persetujuan

---

## 1. Prinsip Arsitektur

1. Pertahankan pola existing: Controller tipis → Service → Repository → Model.
2. Halaman publik read-only memakai repository yang hanya mengembalikan konten published/visible.
3. CMS admin berada pada dashboard terautentikasi existing dan permission slug menu.
4. Tidak ada query pada Blade dan tidak ada business logic pada Controller.
5. Struktur folder mengikuti konvensi modular yang sudah ada: model, contract, repository, service, request, controller di root namespace aplikasi.

## 2. Komponen yang Diusulkan

### Publik

| Komponen | Tanggung jawab |
|---|---|
| `PublicHomeController` | Mengambil hero/stats/fakultas/berita/galeri terpilih untuk beranda |
| `PublicPageController` | Halaman generik profil/sejarah/visi-misi dan halaman statis terpilih |
| `PublicFacultyController` | Daftar/detail fakultas dari master existing |
| `PublicStudyProgramController` | Daftar/detail program studi dari master existing |
| `PublicOrganizationChartController` | Mengambil periode aktif published dan membangun tree |
| `PublicNewsController` | Daftar/detail berita published |
| `PublicGalleryController` | Galeri published berdasarkan kategori |
| `PublicFacilityController` | Daftar fasilitas published |
| `PublicContactController` | Menampilkan kontak dari settings; form kontak hanya bila disetujui pada fase implementasi |

### CMS admin

| Komponen | Tanggung jawab |
|---|---|
| `LandingHeroSlideController` | CRUD slide dan urutan |
| `LandingPageController` | Singleton pages: profil, sejarah, visi-misi |
| `LandingStatController` | Statistik manual/auto dan visibilitas |
| `LandingFacultyController` | Membungkus master fakultas untuk field presentasi publik |
| `LandingStudyProgramController` | Membungkus master prodi untuk field presentasi publik |
| `NewsCategoryController` | CRUD kategori berita |
| `NewsArticleController` | CRUD, preview, publish/unpublish |
| `GalleryCategoryController`, `GalleryItemController` | CRUD galeri dan upload banyak gambar |
| `CampusFacilityController` | CRUD fasilitas |
| `NavigationItemController` | CRUD navigasi header/footer |
| `OrganizationPeriodController` | CRUD dan copy periode |
| `OrganizationPersonController` | CRUD pejabat |
| `OrganizationPositionController` | CRUD posisi, parent, urutan, penugasan |
| `OrganizationChartController` | Editor visual dan preview tree |
| `LandingSettingController` | General/contact/social/footer/SEO melalui `SettingService` |

Semua controller admin memakai `check.permission:{menu-slug}` existing dan `BaseRequest`. Kontroller publik tidak memakai middleware auth.

## 3. Routing

Route publik yang diusulkan:

| Method | URI | Nama |
|---|---|---|
| GET | `/` | `landing.home` |
| GET | `/profil` | `landing.profile` |
| GET | `/profil/sejarah` | `landing.history` |
| GET | `/profil/visi-misi` | `landing.vision-mission` |
| GET | `/fakultas` | `landing.faculties.index` |
| GET | `/fakultas/{slug}` | `landing.faculties.show` |
| GET | `/program-studi` | `landing.study-programs.index` |
| GET | `/program-studi/{slug}` | `landing.study-programs.show` |
| GET | `/struktur-organisasi` | `landing.organization-chart` |
| GET | `/berita` | `landing.news.index` |
| GET | `/berita/{slug}` | `landing.news.show` |
| GET | `/galeri` | `landing.gallery.index` |
| GET | `/fasilitas` | `landing.facilities.index` |
| GET | `/kontak` | `landing.contact` |
| GET | `/sitemap.xml` | `landing.sitemap` |

Route dashboard saat ini `GET /` perlu dipindah ke `GET /dashboard` dengan nama route tetap `dashboard` bila landing mengambil root. Redirect setelah login harus diarahkan ke dashboard, bukan landing.

## 4. Layout dan Frontend

- Halaman publik memakai `layouts.layoutFront` existing.
- Navbar/footer front template yang berisi copy demo tidak dipakai sebagai konten. Komponennya dapat diadaptasi menjadi partial SIAKA yang membaca navigation/settings dari repository.
- CSS compact yang baru ditambahkan pada dashboard tetap berlaku untuk halaman yang memakai `commonMaster`; keputusan visual publik harus diuji agar tidak terlalu rapat.
- Tidak ada library org-chart di `package.json`. Rekomendasi awal:
  - HTML nested tree dari service/repository;
  - CSS flex/grid untuk level dan connector SVG/pseudo-element;
  - JavaScript vanilla untuk pan, zoom, fit, reset, search highlight, expand/collapse, dan fullscreen;
  - print stylesheet untuk mencetak bagan.
- ApexCharts/Chart.js existing tidak diperlukan untuk org chart. Quill 1.3.7 tersedia untuk editor admin.

Alternatif library org-chart hanya dipertimbangkan bila kebutuhan drag-and-drop visual sangat kompleks; keputusan itu memerlukan persetujuan dependency baru.

## 5. Media

- Gambar publik memakai `FileUploadService` pada disk `public` dan tercatat sebagai `media`.
- Kolom konten hanya menyimpan path hasil upload.
- Upload divalidasi tipe gambar dan ukuran; resize/crop memakai opsi service existing.
- Penggantian gambar menghapus file/record media lama melalui jalur service existing.
- Path eksternal/URL gambar tidak diterima sebagai sumber gambar utama.

## 6. Cache Publik dan Invalidasi

Konten publik jarang berubah, tetapi tidak boleh basi setelah admin publish:

- Gunakan `Cache::remember` dengan key ber-versi, misalnya `landing:home:v{version}`.
- Version dibaca dari setting `landing.cache_version`.
- Setiap publish/unpublish/update konten publik menaikkan version dalam transaksi yang sama dengan perubahan konten atau segera setelah commit.
- Halaman admin/preview tidak membaca cache publik.
- Statistik otomatis penghitungannya murah dan dapat selalu dihitung dari database; hindari cache angka yang harus akurat setiap saat.

## 7. SEO

- Default title/description/OG dari settings landing.
- Override per halaman/artikel/fakultas/prodi bila kolom tersedia.
- Canonical memakai URL route publik saat ini.
- Slug unik dan stabil; perubahan slug artikel lama tidak dibuatkan redirect otomatis pada fase awal kecuali disetujui.
- Sitemap XML dibuat dari route publik published dan detail berkonten/slug.
- Gambar memiliki `alt` dari judul/caption bila tersedia dan `loading="lazy"` di luar hero.

## 8. Keamanan Konten

- HTML Quill disanitasi sebelum disimpan/ditampilkan dengan allowlist tag/atribut aman.
- URL tombol/navigation divalidasi: hanya URL internal, route bernama yang ada, atau `https://` eksternal yang disengaja.
- Publik hanya membaca repository query `published + visible + dalam jadwal`.
- Upload bukti privat existing tidak berubah; gambar CMS publik memang untuk publik.

## 9. Transaksi dan Konsistensi Org Chart

- Copy periode, sync targets, publish periode, dan perubahan parent massal memakai transaksi database.
- Repository menyediakan query posisi per periode terurut `level, parent_id, sort_order, id`.
- Service membangun tree dan memvalidasi parent, siklus, level, serta tumpang tindih penugasan sebelum simpan.
- Perubahan visual editor diterima sebagai payload terstruktur, divalidasi ulang di server, lalu disimpan dalam satu transaksi; drag di browser tidak pernah langsung mengubah database.
