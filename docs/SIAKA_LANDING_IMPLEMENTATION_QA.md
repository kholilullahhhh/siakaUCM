# SIAKA — Landing Page Implementation & Visual QA

**Universitas Cokroaminoto Makassar:UCM**
**Tanggal:** 6 Desember 2026
**Status:** Tahap 3 (approval) diberikan pengguna; Tahap 4 (implementasi), Tahap 5 (QA), dan Tahap 6 (dokumentasi) selesai pada tanggal di atas.
Dokumen induk: `docs/SIAKA_LANDING_DESIGN_PROPOSAL.md`, `docs/SIAKA_LANDING_DESIGN_SYSTEM.md`, `docs/SIAKA_LANDING_ASSETS.md`.

---

## 1. Yang diimplementasikan

Design direction **Modern Academic Editorial** (navy `#0C2D4D` + aksen emas hemat, *Fraunces* untuk display, *Inter* untuk body) diterapkan pada seluruh halaman publik tanpa mengubah data, route, atau arsitektur Service–Repository:

- **Fondasi terisolasi:** satu stylesheet `resources/assets/css/landing/public-landing.css` (19,1 KB; gzip ±4 KB) dan satu script vanilla `resources/assets/js/landing/public-landing.js` (2,4 KB), keduanya ter-scope `.public-landing`. CSS compact admin (`siaka-compact.css`) kini hanya dimuat untuk layout non-publik melalui flag `$isPublicLanding` di `commonMaster` — halaman admin/login tidak berubah.
- **Komponen Blade baru** di `resources/views/components/landing/`: `section-heading`, `page-hero`, `hero-slider`, `stat-item`, `faculty-card`, `program-card`, `news-card` (+featured), `facility-row`, `gallery-grid` (+lightbox `<dialog>`), `empty-state`, `org-preview`.
- **Beranda:** hero slider CMS (maks. 2 CTA, fade, pause on hover/focus/reduced-motion), band statistik (nilai manual CMS atau hitungan DB, counter animasi ringan), overview profil editorial, blok visi–misi navy (visi sebagai kutipan serif, misi bernomor emas), fakultas, berita terbaru (fitur pertama + kartu), galeri, fasilitas bergantian, dan pratinjau pimpinan dari struktur organisasi. Section tanpa data published tidak dirender.
- **Halaman sub:** page-hero + breadcrumb konsisten (profil/sejarah/visi-misi/tentang, berita & detail, galeri + lightbox, fasilitas, fakultas & detail, program studi & detail, kontak, struktur organisasi). Org chart mempertahankan seluruh ID/hook JS existing (zoom/pan/search/filter/fullscreen/cetak).
- **Navigasi & footer:** header sticky dengan active state emas dari CMS navigation tree; footer navy empat kolom (identitas, navigasi, SIAKA, kontak/sosial dari setting). Nilai kontak placeholder “Belum terverifikasi” tidak ditampilkan sebagai fakta.
- **SEO:** meta description per halaman (section `meta-description` dengan fallback `landing.seo_*`), canonical `url()->current()`, Open Graph & Twitter Card dari setting landing ditambahkan khusus layout publik.
- **Data:** `LandingPublicService::homeData()` ditambah `orgPeriod` + `orgLeaders` (maks. 4 node teratas berpejabat dari `OrganizationChartService`) untuk pratinjau pimpinan; cache beranda tetap berversi (versi lokal dinaikkan 3 → 4 saat QA).

## 2. File yang dibuat / diubah

**Baru:** `resources/assets/css/landing/public-landing.css`, `resources/assets/js/landing/public-landing.js`, 11 komponen di `resources/views/components/landing/`, dokumen design system/proposal/assets/QA ini.

**Diubah:** `vite.config.js` (2 input), `layouts/landingLayout.blade.php`, `layouts/commonMaster.blade.php` (kondisional publik saja), `sections/navbar/landing-navbar.blade.php`, `sections/navbar/partials/landing-nav-items.blade.php`, `sections/footer/landing-footer.blade.php`, 13 view di `pages/public/`, `app/Services/LandingPublicService.php`, `tests/Feature/LandingPageTest.php` (+1 test).

**Tidak diubah:** layout/view admin & dashboard, autentikasi, RBAC, migration/schema, controller CMS, dan data produksi.

## 3. Hasil QA (Tahap 5)

### Otomatis

```text
php artisan test tests/Feature/LandingPageTest.php
  10 passed (44 assertions) — termasuk test baru markup .public-landing + OG/canonical

php artisan test
  112 passed (605 assertions)

npm run build
  ✓ built — public-landing.css 19.23 kB (gzip 4.08 kB), public-landing.js 2.41 kB (gzip 1.00 kB)
```

Pint pada file PHP yang diubah: passed.

### HTTP smoke test (server lokal `127.0.0.1:8123`, data dummy lokal)

| URL | Status | Markup `.public-landing` | `og:title` |
|---|---|---|---|
| `/` | 200 | ✓ | ✓ |
| `/profil`, `/profil/visi-misi` | 200 | ✓ | ✓ |
| `/fakultas`, `/program-studi` | 200 | ✓ | ✓ |
| `/struktur-organisasi` | 200 | ✓ | ✓ |
| `/berita`, `/galeri`, `/fasilitas`, `/kontak` | 200 | ✓ | ✓ |
| `/login` (kontrol) | 200 | ✗ (benar) | compact CSS admin tetap termuat |

Aset `public-landing-*.css/.js` ter-hash dan terlayani HTTP 200. Symlink `public/storage` sudah ada; path gambar placeholder pada data dummy bernilai `null`, sehingga fallback tipografi/pola yang dirancang tampil tanpa gambar rusak.

### Responsif & aksesibilitas (pemeriksaan kode + smoke)

- Breakpoint Bootstrap dengan penyesuaian khusus landing: nav collapse <992px, statistik 2×2 <768px, hero min-height adaptif, grid 1 kolom di mobile, org chart tetap pan/zoom.
- Semantik (`header/nav/main/section/article/figure`), satu H1 per halaman (slide hero berikutnya memakai `<p>`), skip-link, `aria-current` pada nav aktif, label form filter, dialog lightbox dengan pengembalian fokus, target sentuh ≥44px pada kontrol utama, cincin fokus terlihat.
- `prefers-reduced-motion` menghormati: autoplay slider mati, reveal/counter langsung ke keadaan akhir, transisi dinetralkan.
- Kontras: navy/teks utama di atas putih >12:1; gold hanya aksen/dekoratif (bukan teks kecil).

### Inspeksi visual nyata (Edge headless + emulasi perangkat CDP)

Setelah QA awal, screenshot diambil dengan Microsoft Edge headless dan emulasi perangkat via Chrome DevTools Protocol (desktop 1440px, mobile 390×844 dsf 2 dengan scroll bertahap agar animasi reveal terpicu). Temuan dan perbaikan yang dilakukan:

1. **Tombol gear customizer template** muncul di pojok kanan atas halaman publik → dimatikan khusus layout publik (`hasCustomizer/displayCustomizer = false` di `landingLayout`); admin tidak berubah.
2. **Garis pemisah antar-statistik tidak tampil** (selector lama tidak cocok dengan struktur kolom Bootstrap) → diperbaiki menjadi aturan per-kolom pada ≥768px dan kolom genap pada mobile.
3. **Item navigasi membungkus dua baris** di 1440px → padding tautan dikecilkan dan `white-space: nowrap` pada ≥992px; kini satu baris.
4. **Toggler mobile turun baris** → ukuran brand dikecilkan pada <576px dan toggler `margin-left:auto`; kini sebaris dengan logo.
5. **Animasi reveal berisiko pada cetak** (section di bawah fold bisa tercetak tak terlihat) → `@media print` kini selalu menampilkan konten.
6. **Mobile 390px terverifikasi tanpa horizontal overflow** melalui emulasi perangkat yang sebenarnya; clipping pada tangkapan `--window-size` biasa terbukti artefak minimum window headless, bukan layout.
7. **Section fakultas** awalnya tidak tampil pada data lokal karena fakultas/prodi dummy tidak memiliki slug (syarat `publicActive`); slug diisi pada `DummyAcademicSeeder` dan data lokal di-backfill — section kini tampil dan terverifikasi visual (kartu FS/FT).
8. **Pratinjau pimpinan di beranda** tidak tampil pada data lokal karena tabel appointment pejabat memang kosong (posisi placeholder tanpa pejabat terpasang) — perilaku yang benar; section akan muncul otomatis begitu ada appointment published dengan pejabat.
9. **Ilustrasi stok CC0 dipasang** (6 Des 2026): hero memakai foto mahasiswa di jembatan kampus dan ruang kuliah sebagai fallback bila slide CMS belum punya foto, overview profil memakai foto suasana perpustakaan — semuanya berlisensi CC0, dioptimalkan ke WebP, diperiksa visual per kandidat, dan kreditnya tampil di halaman. Detail sumber/lisensi di `docs/SIAKA_LANDING_ASSETS.md` §5. Foto CMS asli tetap didahulukan otomatis bila diunggah.

Screenshot akhir (desktop & mobile) menunjukkan: hero, band statistik dengan pemisah, overview, visi–misi, kartu fakultas, berita fitur, footer, serta halaman struktur organisasi (page-hero, kontrol, dan pohon) semuanya ter-render sesuai design system pada data dummy lokal. Dianjurkan tetap melakukan cek manual singkat dengan foto/data resmi sebelum go-live.

## 4. Lanjutan yang disengaja (bukan bagian implementasi ini)

1. **Logo, warna, dan foto resmi UCM belum terverifikasi.** Palet navy–emas adalah interim terdokumentasi; ganti token `--pl-*` dan isi slot `public/assets/img/landing/` (atau unggah via CMS) begitu aset resmi diberikan. Tabel lisensi di `docs/SIAKA_LANDING_ASSETS.md` wajib diisi per aset.
2. **Konten placeholder** dari seeder (teks profil/berita, kontak “Belum terverifikasi”, pejabat placeholder) tetap ditandai belum terverifikasi dan diganti melalui CMS.
3. **Deploy production:** jalankan `npm run build`, lalu publikasikan satu konten landing (atau naikkan `landing.cache_version`) agar cache beranda memakai struktur data baru, dan pastikan `storage:link` aktif untuk gambar CMS.
