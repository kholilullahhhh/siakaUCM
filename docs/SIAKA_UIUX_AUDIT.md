# SIAKA — Audit UI/UX & Konten Landing Page

**Tanggal:** 6 Desember 2026
**Status:** Phase 1 (Audit & Research) untuk master prompt UI/UX + konten. Dokumen ini adalah output audit; implementasi Fase A menunggu approval (gate Phase 2).
Metode: inspeksi kode (layout, komponen, CSS/JS, CMS), audit database lokal, dan inspeksi visual browser pada sesi sebelumnya (desktop 1440px & mobile 390px terverifikasi).

## 1. Ringkasan temuan utama

1. **Fondasi visual sudah terimplementasi rapi tetapi dengan sistem token lama**: semua style publik ter-scope `.public-landing` dengan token `--pl-*` (navy `#0C2D4D` + emas, Fraunces + Inter) dalam satu file `public-landing.css`. Master prompt baru menetapkan palet hijau tua + emas, token `--color-*` di `resources/css/design-tokens.css`, dan font heading Plus Jakarta Sans — **migrasi token adalah pekerjaan Fase A utama**.
2. **Komponen sudah ada tetapi belum memakai namespace/varian yang ditetapkan prompt baru** (`x-ui.button/card/badge/...`). Yang sudah setara: section-heading, page-hero (termasuk breadcrumb), hero-slider, stat-item, faculty-card, program-card, news-card, facility-row, gallery-grid+lightbox, empty-state, org-preview, navbar & footer khusus landing.
3. **Pola konten sudah berjalan benar**: konten `published` tampil; `needs_verification` tersembunyi (section disembunyikan, halaman teks 404, halaman daftar menampilkan empty-state). Gap terhadap §4.3: (a) CTA hero “Profil Universitas” saat ini mengarah ke `/profil` yang sedang needs-verification (404) — tautan mati sementara; (b) badge verifikasi belum ada di UI publik (memang tidak ditampilkan karena kontennya disembunyikan); (c) `stat-item` belum mengenal state null (saat ini section statistik disembunyikan bila tidak ada item — sesuai §4.3, bertentangan dengan §4.2 yang meminta “—” + badge; perlu keputusan).
4. **Konten riil universitas belum terisi** (lihat `SIAKA_LANDING_CONTENT_INVENTORY.md`): baseline baru dari pemilik proyek (akreditasi Baik Sekali, 5 fakultas, 10 prodi, rektor 2025–2029) belum tercermin di DB karena **nama fakultas/prodi, redaksi visi-misi, dan dokumen pendukungnya belum diberikan** — jumlahnya saja tidak cukup untuk mengisi kartu.
5. **Aksesibilitas & performa sudah baik**: semantic HTML, skip-link, fokus terlihat, `prefers-reduced-motion`, lazy load, WebP, kontras navy; celah: mobile nav masih Bootstrap collapse (bukan drawer dengan focus trap), belum ada `x-ui.image` terpusat untuk fallback, belum ada komponen alert/badge.

## 2. Tabel audit (format wajib §2)

| Halaman/Section | Komponen Existing | State Konten | Gap UI/UX | Gap Konten | Prioritas |
|---|---|---|---|---|---|
| Global layout & token | `landingLayout`, `commonMaster` (kondisional publik), `public-landing.css` token `--pl-*` | — | Token belum `--color-*` di `design-tokens.css`; palet navy→hijau tua (prompt baru); font heading Fraunces→Plus Jakarta Sans | — | P0 (Fase A) |
| Navbar | `landing-navbar` + partial `landing-nav-items` (CMS tree, active state emas, CTA SIAKA) | Published-only dari `navigation_items` | Mobile masih collapse, belum drawer + focus trap; belum ada topbar kontak | Item kontak/sosmed resmi belum ada | P1 |
| Hero beranda | `landing.hero-slider` (Bootstrap fade carousel, fallback ilustrasi CC0 + kredit) | Slide published; subtitle/deskripsi sudah dibersihkan dari placeholder | Belum ada varian media gradient/pola (prompt baru meminta fallback gradient bila foto asli tidak ada); CTA profil saat ini 404 | Headline/subheadline resmi (orientasi Islam, kewirausahaan, keunggulan) belum final; foto asli belum ada | P0 |
| Statistik | `landing.stat-item` + band navy, counter animasi | Item auto (DB) / manual | Belum ada state null “—” (§4.2) — keputusan: ikut §4.3 sembunyikan item; belum ada badge sumber/tanggal | Angka riil (mahasiswa/dosen) belum ada; akreditasi & jumlah fakultas/prodi baseline belum dimasukkan sebagai statistik manual | P0 |
| Overview profil | Section di `home.blade.php` dari landing page `profil` + foto ilustrasi | `needs_verification` → section tersembunyi | — | Teks profil resmi belum ada | P1 |
| Sambutan pimpinan | Section baru di beranda dari kunci `sambutan` | `needs_verification` → tersembunyi | Belum ada tampilan nama/foto rektor khusus (subtitle dipakai sebagai tanda tangan bila diisi) | Nama rektor baseline ada (Dr. Lukman Daris, S.Pi., M.Si., 2025–2029); teks sambutan DRAFT; foto belum ada | P0 |
| Visi & Misi (beranda + halaman) | Blok navy visi kutipan + misi bernomor; halaman `page.blade.php` | `needs_verification` → tersembunyi/404 | Komposisi sudah kuat; tinggal isi | **Redaksi resmi belum diberikan** (baseline hanya menyebut ada 4 butir misi) | P0 |
| Fakultas & Program Studi (grid) | `faculty-card`, `program-card` | Dari master data (lokal dummy) | Kartu belum memakai `x-ui.card/badge` (badge jenjang/akreditasi masih chip ad-hoc) | Daftar resmi 5 fakultas / 10 prodi belum diberikan (nama, dekan, akreditasi per prodi) | P0 |
| Struktur organisasi (preview + halaman) | `org-preview`; halaman org chart interaktif (zoom/pan/search/filter/cetak) | Periode/jabatan placeholder → needs-verification; pejabat kosong | Org chart sudah aksesibel-terbatas (kontrol keyboard dasar) | Periode, jabatan, dan pejabat riil belum ada (rektor baseline bisa mulai dari satu appointment) | P1 |
| Berita terbaru | `news-card` + varian featured | Artikel placeholder sudah needs-verification → section tersembunyi; halaman daftar empty-state | Belum ada badge kategori terstandardisasi `x-ui.badge` | Artikel riil belum ada; kategori struktural sudah dibuat | P1 |
| Galeri | `gallery-grid` + lightbox `<dialog>` | Kosong → halaman empty-state, section beranda sembunyi | Lightbox belum memakai komponen `x-ui.image` | Foto dokumentasi resmi belum ada | P2 |
| Fasilitas | `facility-row` | Kosong → section & halaman empty-state | — | Inventaris resmi belum ada | P2 |
| Penelitian & Pengabdian | Section beranda dari kunci `penelitian-pengabdian` + route | `needs_verification` → tersembunyi/404 | — | Program/publikasi riil belum ada | P1 |
| Prestasi | Kategori berita “Prestasi” (belum ada section khusus) | Kosong | Belum ada section prestasi di beranda | Data prestasi terverifikasi belum ada | P2 |
| CTA penutup | **Belum ada** | — | Wireframe prompt meminta CTA penutup “Siap Bergabung?” → arahkan ke kontak (route pendaftaran tidak ada) | Teks CTA menunggu keputusan route | P1 |
| Footer | `landing-footer` 4 kolom dari settings | Kolom kontak menyembunyikan nilai kosong | Belum ada tampilan status “sedang dikonfirmasi” eksplisit untuk kontak kosong | Alamat baseline ada (perlu konfirmasi); telepon/surel/sosmed belum ada | P1 |
| Halaman Profil & sub-nav | `page.blade.php` + `page-hero` breadcrumb | Needs-verification → 404 | Belum ada sub-navigation antar sub-halaman profil | Konten profil/sejarah/tentang resmi belum ada | P1 |
| Halaman Fakultas | `faculty-show` (hero, deskripsi, grid prodi) | Data lokal dummy | Belum ada section visi-misi fakultas, pimpinan fakultas, berita fakultas, kontak fakultas | Semua data fakultas riil belum ada | P1 |
| Halaman Program Studi | `program-show` (info jenjang/fakultas/SKS) | Data lokal dummy | Belum ada profil keilmuan, kurikulum, prospek karier | Data prodi riil belum ada | P1 |
| Halaman Berita (daftar/detail) | `news-index/show` + filter kategori | Published-only + empty-state | Pagination belum ada (query ambil semua published) | Artikel riil belum ada | P2 |
| Halaman Kontak | Kartu kontak kondisional + empty-state | Kontak kosong → empty-state | Belum ada baris status “Informasi kontak sedang dikonfirmasi” per item (§4.3) | Alamat/telepon/surel/peta resmi belum terkonfirmasi | P1 |
| SEO & performa | Meta per halaman + OG/canonical + sitemap; lazy/WebP | — | `og_image` belum ada; belum ada audit CLS formal | — | P2 |

## 3. Komponen existing vs target §4.2

| Target `x-ui.*` | Existing | Keputusan Fase A |
|---|---|---|
| `button` (primary/secondary/ghost/outline × sm/md/lg × disabled/loading) | Kelas CSS `btn-pl-*` dipakai langsung di view | Buat `x-ui.button` sebagai wrapper resmi; `btn-pl` menjadi implementasi internalnya |
| `card` (default/elevated/interactive) | `pl-card` + komponen kartu khusus entitas | Buat `x-ui.card` generik; kartu entitas tetap di atasnya |
| `badge` (success/warning/neutral/verification) | Chip ad-hoc `.pl-chip` | Buat `x-ui.badge`; varian verification untuk status/transparansi |
| `section-heading` | `landing.section-heading` ✅ | Pindahkan/alias ke `ui.section-heading` |
| `empty-state` | `landing.empty-state` ✅ | Sama — alias ke `ui.empty-state` |
| `stat-item` | `landing.stat-item` (counter) | Tambah state null sesuai keputusan §4.3 (sembunyikan item) + opsi badge sumber |
| `breadcrumb` | Di dalam `landing.page-hero` | Ekstrak ke `ui.breadcrumb` |
| `navbar` | `landing-navbar` (sticky, CMS tree) | Upgrade mobile menjadi drawer + focus trap |
| `footer` | `landing-footer` ✅ | Sesuaikan token baru; tambah status kontak |
| `image` | Tag `<img>` tersebar + fallback monogram per komponen | Buat `x-ui.image` (lazy, rasio, alt wajib, fallback gradient) |
| `hero` | `landing.hero-slider` | Refactor: varian media foto (CMS/ilustrasi) vs gradient+pola — keputusan D-ASSET di gap analysis |
| `alert` | Belum ada | Baru: info/warning/verification untuk banner transparansi |

## 4. Temuan aksesibilitas & performa

- Kontras teks utama terpenuhi untuk palet lama; token baru hijau tua `#0D2B1F/#1A4D35` di atas putih kontras tinggi, emas `#B8860B` hanya untuk elemen besar/dekoratif (bukan teks kecil).
- `prefers-reduced-motion` sudah dihormati (slider, reveal, counter). Reveal dicetak paksa-tampil pada print.
- Gambar: lazy selain hero pertama (`fetchpriority`), WebP terkompresi, OG belum ada gambar.
- Tidak ada error console pada smoke test sebelumnya; tidak ada N+1 pada query publik (eager loading fakultas-prodi terverifikasi di service).

## 5. Prioritas perbaikan (untuk rencana Fase A)

- **P0**: migrasi token ke `design-tokens.css` (palet hijau+emas, Plus Jakarta Sans), komponen `x-ui.button/badge/alert/image`, perbaikan CTA hero agar tidak menunjuk route 404, state statistik & sambutan sesuai baseline.
- **P1**: mobile drawer + focus trap, sub-nav profil, section CTA penutup ke kontak, status kontak eksplisit, badge akreditasi terstandardisasi.
- **P2**: pagination berita, `og_image`, section prestasi bila data ada, audit CLS.
