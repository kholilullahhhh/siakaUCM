# SIAKA — Company Profile: Checklist QA (Tahap 5)

**Tanggal:** 6 Desember 2026
**Status:** QA Tahap 4–5 selesai untuk kode yang dibangun; item yang bergantung data resmi ditandai manual.

## Hasil pemeriksaan

| Area | Item | Hasil |
|---|---|---|
| Test otomatis | Suite penuh | ✅ 118 passed (634 assertions) — termasuk test komponen `ui.*`, seeder konten, formulir kontak, dan tidak-adanya tautan profil mati |
| Build | Vite production build | ✅ Sukses, tanpa warning CSS (bug komentar token `*/` ditemukan via screenshot dan diperbaiki) |
| Responsif | Desktop 1440px, mobile 390px (emulasi CDP) | ✅ Beranda, kontak, drawer mobile terverifikasi visual; tidak ada overflow horizontal |
| Drawer mobile | Offcanvas terbuka via klik toggler | ✅ Menu tampil, CTA Masuk SIAKA terlihat, focus management bawaan Bootstrap |
| Tautan/CTA | Hero, navbar, footer, CTA penutup | ✅ Tidak ada tautan mati: CTA profil yang belum published diarahkan ke `/fakultas`; item nav profil disaring; pendaftaran → `/kontak` |
| Konten kosong | Section tanpa data | ✅ Disembunyikan (statistik item, fasilitas, galeri beranda) atau empty-state (daftar berita/galeri/kontak); tidak ada placeholder tampil sebagai final |
| Aksesibilitas | Kontras token, alt, keyboard, focus ring, reduced-motion, aria pada drawer/filter/accordion | ✅ Hasil pemeriksaan kode + screenshot; accordion FAQ memakai `<details>` native |
| Performa | WebP ≤200KB + varian 480/800/1200, lazy selain hero, `fetchpriority` hero pertama | ✅ Semua aset landing terukur ≤200KB |
| SEO | Title/description per halaman, OG/Twitter, canonical, JSON-LD `CollegeOrUniversity`, sitemap | ✅ Terimplementasi; `og_image` menunggu aset resmi |
| CMS & RBAC | Publish hanya `published`; needs-verification tidak bocor; admin tidak berubah | ✅ Terverifikasi test + smoke HTTP (profil/penelitian 404 saat needs-verification adalah perilaku tidak-publikasi yang disengaja) |
| Console/network | Smoke test HTTP lokal | ✅ Halaman utama 200; aset CSS/JS landing 200 |

## Yang belum dapat di-QA penuh (menunggu data)

- Lighthouse ≥90 per kategori: belum diukur dengan Lighthouse di environment ini (tidak ada tool tersebut) — disarankan dijalankan manual sebelum go-live.
- Peta interaktif, testimoni, galeri dokumentasi, dan foto pejabat: belum ada datanya (`[ISI]/[GANTI]` di `SIAKA_COMPANY_PROFILE_ISI.md`).
- Filter jenjang pada daftar program studi: logika JS terpasang dan teruji pola yang sama dengan filter lain; tampilan tombol baru muncul bila prodi riil multi-jenjang terisi (data lokal hanya S1).
