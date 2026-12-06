# SIAKA — Public Landing Page & CMS PRD

**Status:** Phase 1 — rancangan untuk persetujuan  
**Produk:** Website profil publik dan CMS Universitas Cokroaminoto Makassar  
**Belum diimplementasikan pada tahap ini:** migration, model, route, controller, dan halaman publik/admin.

---

## 1. Tujuan

1. Menyediakan website profil resmi yang dapat diakses publik tanpa login.
2. Mengelola konten landing page melalui dashboard administrator existing.
3. Menampilkan fakultas/program studi dari master data SIAKA tanpa duplikasi.
4. Menyediakan Organizational Chart dinamis berbasis periode, jabatan, pejabat, dan hierarki parent–child.
5. Menjaga konten draft tetap tidak tampil di publik.
6. Mempertahankan template, authentication, RBAC, Service–Repository, settings, media, dan audit log existing.

## 2. Hasil Audit Project Existing

| Area | Temuan | Keputusan rancangan |
|---|---|---|
| Public/front layout | Template sudah memiliki `layoutFront`, `stylesFront`, `navbar-front`, dan `footer-front` untuk demo template | Halaman publik baru memakai layout front existing, tetapi navbar/footer dan copy demo diganti komponen SIAKA |
| Root route | `GET /` saat ini adalah dashboard terproteksi `auth` | Perlu keputusan migrasi: landing publik di `/` dan dashboard di `/dashboard`, atau landing di `/beranda` dengan `/` sebagai pengarah |
| Dashboard | Sudah lengkap sampai Phase 8 | CMS ditambahkan sebagai menu admin baru; tidak mengubah dashboard existing |
| Master fakultas/prodi | Tabel `faculties` dan `study_programs` sudah ada dan menjadi sumber master | Pakai ulang; tambah field presentasi publik secara additive bila disetujui |
| Pengumuman internal | Model `announcements` ditujukan untuk pengguna login tertarget | Jangan campur dengan berita publik; buat tabel berita publik terpisah |
| Settings | `settings` key-value + `SettingService` cache forever | Gunakan untuk general/contact/social/SEO/footer singleton; konten berulang memakai tabel khusus |
| Media/upload | `FileUploadService` membuat record `media` dan mendukung resize/crop | Pakai ulang untuk gambar publik pada disk `public` |
| Permission | `CheckPermission` berbasis slug menu (`check.permission:{menu-slug}`) | Permission CMS dipetakan ke slug menu existing, bukan middleware/permission system baru |
| Audit | `LogsActivity` + `activity_logs` | Model CMS memakai trait yang relevan; publish/unpublish struktur organisasi juga dicatat |
| Editor | Paket `quill` 1.3.7 sudah tersedia | Pakai Quill untuk konten kaya; HTML wajib disanitasi sebelum tampil publik |
| Chart | `apexcharts-clevision` dan `chart.js` tersedia; tidak ada library org-chart | Org chart awal memakai HTML tree + CSS/SVG connector + vanilla JS, tanpa dependency baru |
| Data resmi | Saat ini database lokal hanya berisi data dummy; identitas resmi belum final | Konten awal harus ditandai placeholder/belum diverifikasi dan dapat diedit admin |

## 3. Pengguna

| Pengguna | Kebutuhan |
|---|---|
| Publik/calon mahasiswa | Melihat profil, fakultas/prodi, struktur organisasi, berita, galeri, fasilitas, dan kontak |
| Admin akademik/super-admin | Mengelola seluruh CMS dan publikasi |
| Pimpinan | Read-only/monitoring konten published |
| Admin fakultas/prodi | Read-only konten publik yang relevan; tidak mengelola struktur universitas kecuali diberi permission khusus |
| Dosen/mahasiswa | Read-only konten publik bila menu tersedia bagi role-nya |

## 4. Struktur Website Publik

| Route usulan | Halaman | Sumber konten |
|---|---|---|
| `/` | Beranda | Hero slides, statistik, profil ringkas, visi-misi ringkas, fakultas/prodi unggulan, berita terbaru, galeri, kontak |
| `/profil` | Profil Universitas | `landing_pages` key `profil`, sambutan pimpinan bila tersedia |
| `/profil/sejarah` | Sejarah | `landing_pages` key `sejarah` |
| `/profil/visi-misi` | Visi, Misi, Tujuan | `landing_pages` key `visi-misi` |
| `/fakultas` | Daftar fakultas | `faculties` aktif |
| `/fakultas/{slug}` | Detail fakultas | `faculties` + program studi aktif |
| `/program-studi` | Daftar program studi | `study_programs` aktif |
| `/program-studi/{slug}` | Detail program studi | `study_programs` |
| `/struktur-organisasi` | Bagan organisasi | Periode published aktif + positions/appointments |
| `/berita` | Daftar berita | `news_articles.published` |
| `/berita/{slug}` | Detail berita | `news_articles` published |
| `/galeri` | Galeri | `gallery_items` published/visible |
| `/fasilitas` | Fasilitas kampus | `campus_facilities` published/visible |
| `/kontak` | Kontak dan peta | Settings kontak yang sudah diverifikasi |

Keputusan route root memerlukan persetujuan karena mengubah perilaku `GET /` yang saat ini membuka dashboard.

## 5. Konten CMS

Menu admin usulan **Landing Page Management**:

1. General Settings
2. Hero & Slider
3. Profil Universitas
4. Visi & Misi
5. Statistik Universitas
6. Fakultas & Program Studi
7. Struktur Organisasi
8. Berita & Artikel
9. Galeri
10. Fasilitas Kampus
11. Kontak & Sosial Media
12. Navigation Menu
13. Footer Management
14. SEO Management

Tidak semua submenu memerlukan tabel baru:

- General Settings, Kontak/Sosial Media, Footer, dan SEO default: gunakan `settings`.
- Fakultas & Program Studi: gunakan master existing plus field presentasi additive.
- Profil/Sejarah/Visi-Misi: gunakan tabel halaman generik.
- Hero, Statistik, Berita, Galeri, Fasilitas, Navigasi: tabel khusus.
- Struktur Organisasi: periode, pejabat, jabatan, dan penugasan terpisah.

## 6. Status Konten

Konvensi usulan mengikuti pola project (`string status`, bukan enum database):

- `draft`: hanya admin berwenang yang melihat.
- `published`: tampil di publik bila syarat lain (aktif, jadwal tayang, periode) terpenuhi.
- `archived`: tidak tampil dan dipertahankan sebagai histori.

Aksi publish/unpublish adalah transisi service dan tercatat audit. Unpublish mengembalikan konten ke `draft` atau `archived` sesuai aksi admin.

## 7. Statistik Universitas

Statistik home memiliki sumber yang eksplisit per item:

- `auto`: dihitung dari database SIAKA (mahasiswa, dosen, fakultas aktif, prodi aktif).
- `manual`: nilai dikelola admin.

Tidak menggabungkan kedua sumber dalam satu angka tanpa penanda pada data admin.

## 8. Organizational Chart

Kebutuhan utama dirancang pada `SIAKA_ORGANIZATION_CHART.md`:

- periode struktur;
- pejabat sebagai entitas orang;
- jabatan sebagai slot struktural per periode (`parent_id` opsional);
- penugasan jabatan–pejabat dengan tanggal berlaku;
- validasi anti-siklus dan parent satu periode;
- copy periode tanpa menimpa histori;
- tampilan tree visual yang dapat di-zoom/pan/search/print;
- editor form dan editor visual berbasis data yang sama.

## 9. Batasan dan Risiko

1. Nama pimpinan, sejarah, visi-misi, logo, alamat, kontak, dan akreditasi resmi belum tersedia dalam audit ini. Jangan mengarang; tampilkan placeholder terkelola.
2. Database lokal saat ini berisi data dummy. Halaman publik tidak boleh menganggap data dummy sebagai data resmi.
3. Root route berubah berdampak pada redirect sesudah login dan bookmark lama; perlu keputusan eksplisit.
4. HTML dari Quill harus disanitasi untuk mencegah XSS.
5. Export PNG org-chart memerlukan library tambahan; fase awal cukup print browser/PDF statis.
6. Cache publik harus diinvalidasi/dinaikkan versinya saat publish.

## 10. Kriteria Persetujuan Phase 1

Persetujuan diperlukan untuk:

1. Pemindahan dashboard dari `/` ke `/dashboard` dan landing publik di `/`.
2. Skema database pada dokumen database.
3. Pemisahan berita publik dari pengumuman internal.
4. Pendekatan org-chart tanpa library baru (CSS tree + SVG + vanilla JS).
5. Pemetaan permission ke slug menu existing.
6. Penambahan field presentasi publik secara additive pada `faculties`/`study_programs`.

Setelah disetujui, implementasi dilanjutkan ke Phase 2 (database foundation).
