# SIAKA — Landing Page & CMS Implementation Status

**Tanggal:** 6 Desember 2026  
**Status:** Implementasi Phase 2–7 selesai untuk fondasi database, CMS admin, organizational chart builder, website publik, RBAC/SEO/cache dasar, dan pengujian. Konten awal yang di-seed adalah placeholder yang ditandai belum terverifikasi.

## Ringkasan Implementasi

- Public landing page tersedia tanpa login pada `/`, dengan dashboard tetap pada `/dashboard`.
- CMS administrator tersedia melalui parent menu **Landing Page Management**.
- Fakultas/program studi memakai master existing; hanya slug/gambar publik ditambahkan secara additive.
- Berita publik dipisahkan dari pengumuman internal.
- Organizational chart memakai periode, posisi hierarkis, pejabat, dan appointment berhistori.
- Konten publik hanya berasal dari status `published`; hero/statistik/galeri/fasilitas juga memeriksa `is_visible`.
- HTML Quill disanitasi sebelum disimpan.
- Cache beranda memakai versi yang dinaikkan setiap perubahan konten publik.

## Halaman Publik

| Route | Halaman |
|---|---|
| `/` | Beranda |
| `/profil` | Profil Universitas |
| `/profil/sejarah` | Sejarah |
| `/profil/visi-misi` | Visi & Misi |
| `/tentang-kami` | Tentang Kami |
| `/fakultas`, `/fakultas/{slug}` | Fakultas |
| `/program-studi`, `/program-studi/{slug}` | Program studi |
| `/struktur-organisasi` | Org chart interaktif |
| `/berita`, `/berita/{slug}` | Berita |
| `/galeri` | Galeri |
| `/fasilitas` | Fasilitas |
| `/kontak` | Kontak |
| `/sitemap.xml` | Sitemap |

## CMS Admin

CRUD/publish tersedia untuk landing pages, hero slides, landing stats, kategori/artikel berita, kategori/galeri item, fasilitas, navigation items, periode organisasi, pejabat, jabatan, dan penugasan. General/contact/social/footer/SEO dikelola melalui settings landing.

Org chart admin menyediakan mode form melalui CRUD existing dan editor visual berbasis tree yang sama dengan tampilan publik. Pemindahan node dilakukan dengan drag-and-drop, wajib dikonfirmasi, lalu divalidasi ulang di server.

## Redesign Visual (6 Desember 2026)

- Landing publik kini memakai design system terisolasi `.public-landing` (navy–emas sementara, Fraunces + Inter), komponen Blade `resources/views/components/landing/*`, hero slider, band statistik, visi–misi editorial, berita fitur, galeri lightbox, dan footer baru — tanpa mengubah admin, auth, RBAC, atau schema.
- CSS compact admin tidak lagi dimuat pada layout publik; SEO/OG landing terhubung ke setting `landing.*`.
- Detail: `docs/SIAKA_LANDING_DESIGN_PROPOSAL.md`, `docs/SIAKA_LANDING_DESIGN_SYSTEM.md`, `docs/SIAKA_LANDING_ASSETS.md`, `docs/SIAKA_LANDING_IMPLEMENTATION_QA.md`.

## Verifikasi

```text
php artisan test tests/Feature/LandingPageTest.php
  11 passed (52 assertions)

php artisan test
  118 passed (641 assertions)

npm run build
  built successfully
```

## Catatan

- Data awal pada `LandingPageSeeder` adalah placeholder yang jelas ditandai belum terverifikasi. Ganti dengan data resmi melalui CMS.
- Export PNG org chart belum diimplementasikan; bagan dapat dicetak melalui browser.
- Preview draft memakai halaman admin yang sama dengan data yang belum terpublikasi; tidak ada token preview publik terpisah pada implementasi awal.
