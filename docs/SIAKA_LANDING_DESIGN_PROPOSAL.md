# SIAKA — Landing Page Design Proposal

**Universitas Cokroaminoto Makassar:UCM — Sistem Informasi Akademik (SIAKA)**
**Tanggal:** 6 Desember 2026
**Tahap:** 1 (Audit), 2 (Proposal), dan 3 (Approval) selesai — implementasi visual Tahap 4–6 selesai pada 6 Desember 2026; lihat `docs/SIAKA_LANDING_IMPLEMENTATION_QA.md`. Palet dan aset foto masih bersifat sementara sampai data resmi tersedia (Proposal §11).

Dokumen pendamping:

- `docs/SIAKA_LANDING_DESIGN_SYSTEM.md` — design token, tipografi, komponen.
- `docs/SIAKA_LANDING_ASSETS.md` — rencana & inventarisasi aset gambar.
- `docs/SIAKA_LANDING_PAGE_STATUS.md` — status implementasi CMS/landing sebelumnya.

---

## 1. Ringkasan Audit (Tahap 1)

### 1.1 Stack yang benar-benar terpasang

Diperiksa dari `package.json`, `composer.json`, `vite.config.js`, layout, dan view — bukan diasumsikan:

| Aspek | Temuan |
|---|---|
| Framework | Laravel 12, Blade, Vite 7 (`laravel-vite-plugin`) |
| CSS framework publik | Bootstrap 5.3.3 (template admin Materialize-like). Tailwind CSS 4 tertera di devDependencies, tetapi `resources/css/app.css` kosong dan tidak dipakai layout publik — **tidak dipilih** sebagai basis redesign agar tidak menambah permukaan perubahan. |
| Icon | Remix Icon 4.3 (`ri-*`) — sudah dipakai di seluruh view publik, dipertahankan. |
| Font | Inter (300–700, Google Fonts, `display=swap`) dimuat `stylesFront.blade.php`. |
| JS tersedia | Bootstrap JS, jQuery 3.7, Swiper 11, AOS 2.3.4, Masonry — **ada di `node_modules`, tetapi layout landing saat ini hanya memuat wrapper Bootstrap + `front-main.js`**. Proposal memakai vanilla JS seminimal mungkin (lihat §8); Swiper hanya dipakai bila slider hero perlu, tanpa menambah dependency baru. |
| Backend | Service–Repository: `LandingPublicService` (cache versi, 300 dtk) → `LandingPublicService::homeData()` memakai repository published-only, eager loading fakultas + program studi. **Arsitektur data sudah benar dan tidak perlu diubah untuk redesign.** |
| CMS | Hero slides, landing pages, stats (manual + auto dari hitungan DB), fakultas/prodi, struktur organisasi (periode–jabatan–pejabat–penugasan), berita terpisah dari pengumuman internal, galeri, fasilitas, navigation items (tree rekursif), dan settings `landing.*` (identitas, kontak, sosial, footer, SEO). |

### 1.2 Kondisi visual saat ini dan masalahnya

1. **CSS compact admin bocor ke halaman publik.** `commonMaster.blade.php` selalu memuat `siaka-compact.css` terakhir: root font 13px dan skala heading sangat kecil. Inilah penyebab utama landing terasa “dashboard yang dipindahkan”.
2. **Layout publik menumpang layout admin.** `landingLayout` extends `commonMaster` dan memuat `front-page.scss` template (aset halaman demo pemasaran). Fungsional, tetapi membawa beban style dan pola demo.
3. **View publik bersifat generik.** `home`, `page`, `news-*`, `gallery-*`, `facilities-*`, `contact`, `faculties-*` masih berupa Bootstrap card standar dengan banyak inline style (`height:160–200px`, `opacity:.55`, warna hex hard-coded `#20264a`). Tidak ada design token, section heading system, atau komponen reusable.
4. **Hero belum menjadi visual utama.** Carousel Bootstrap dengan overlay polos, sampai 4 tombol sekaligus, dan gambar tanpa rasio/aspect-ratio terkontrol.
5. **Section CMS tidak terpakai di beranda.** `homeData()` sudah menyediakan `gallery` dan `facilities`, tetapi `home.blade.php` tidak menampilkannya.
6. **SEO belum terhubung.** Canonical masih membaca config template (kosong), meta description memakai `app_description`, dan setting `landing.seo_*`/`og_image`/`twitter_handle` belum dirender sebagai Open Graph/Twitter Card.
7. **Aset resmi belum tersedia di repo.** Tidak ada file logo resmi UCM (navbar memakai fallback icon), favicon masih bawaan template, dan `storage/app/public` kosong — sebagian path gambar placeholder dari seeder tidak punya file fisik. Foto demo template di `public/assets/img/front-pages/` adalah aset pemasaran template dan **tidak boleh dipakai sebagai foto kampus**.

### 1.3 Skill dan tooling

- Tidak ditemukan file skill UI/UX/frontend di repository (pencarian `**/SKILL.md` kosong). Skill yang tersedia di environment hanya terkait OpenCode dan pelaporan isu — tidak relevan untuk tugas ini, jadi tidak digunakan.
- Tool browser/screenshot tidak tersedia di sesi ini. QA visual Tahap 5 akan dilakukan dengan menjalankan aplikasi (`php artisan serve`) dan pemeriksaan manual pada breakpoint, didukung test suite yang sudah ada (`LandingPageTest`, total 111 test hijau per 6 Desember 2026). Keterbatasan ini dicatat apa adanya.

### 1.4 Riset referensi

Akses web (search/fetch) gagal di environment ini (HTTP 402 / transport error), sehingga riset dilakukan dari pola-pola yang sudah mapan pada situs universitas modern yang dikenal luas — **hanya sebagai inspirasi pola, tanpa menyalin desain, logo, konten, atau kode**:

- **Monash University (monash.edu), University of Oxford (ox.ac.uk), NUS (nus.edu.sg)** — hero fotografi penuh dengan headline institusional singkat, hierarki editorial yang kuat, statistik sebagai band kepercayaan.
- **Universitas Indonesia (ui.ac.id), UGM (ugm.ac.id), ITB (itb.ac.id)** — pola konteks Indonesia: navigasi berjenjang (Profil → Fakultas/Prodi → Berita), CTA portal akademik yang menonjol, berita sebagai bukti aktivitas, footer institusional lengkap.
- Pola umum galeri desain universitas (Awwwards/Behance/Dribbble): whitespace besar, serif display untuk headline institusional, grid editorial asimetris terkontrol, kartu dengan rasio gambar konsisten, dan animasi masuk yang halus.

Keputusan visual di bawah diturunkan dari pola tersebut dan disesuaikan dengan data CMS yang sudah ada.

---

## 2. Design Direction

**Arah: “Modern Academic Editorial”** — institusional, editorial, dan tenang.

Prinsip:

1. **Identitas institusi dulu, dekorasi kemudian.** Satu warna primer navy yang dalam + satu aksen emas akademik yang dipakai hemat. Tanpa gradient mencolok, tanpa glassmorphism, tanpa tumpukan kartu rounded.
2. **Editorial & asimetris terkontrol.** Headline besar kiri, gambar besar dengan caption kecil, section berselang-seling antara bidang putih dan navy polos. Whitespace sebagai pembentuk hierarki, bukan border di mana-mana.
3. **Tipografi adalah branding.** Serif display untuk judul institusional (kesan akademik) dipasangkan Inter untuk UI/teks (sudah terpasang). Lihat §3.
4. **Semua konten dinamis.** Hero, profil, visi-misi, statistik, fakultas/prodi, struktur organisasi, berita, galeri, fasilitas, kontak, navigasi, footer, dan SEO dibaca dari CMS/service yang ada. Section yang datanya kosong **tidak dirender** (bukan menampilkan kotak kosong), kecuali empty-state pada halaman daftar.
5. **Halus, bukan ramai.** Reveal fade-up ringan, counter statistik, hover gambar tipis — semua dimatikan bila pengguna memilih `prefers-reduced-motion`.

### Palet sementara (BELUM TERVERIFIKASI)

Warna resmi/brand guideline UCM belum ditemukan di repository dan situs resmi tidak dapat diakses dari sesi ini. Palet berikut adalah **sementara** dan wajib diganti bila logo/brand guideline resmi tersedia:

| Token | Nilai | Pakai |
|---|---|---|
| `--pl-navy` (primary) | `#0C2D4D` | Header CTA, footer, band statistik, heading penting |
| `--pl-navy-deep` | `#081E36` | Latar hero/CTA/footer paling gelap |
| `--pl-primary-hover` | `#16406B` | Hover elemen primer |
| `--pl-gold` (accent) | `#C19A2E` | Garis aksen, indikator aktif, ikon besar — **bukan teks kecil di atas putih** (kontras rendah) |
| `--pl-gold-soft` | `#F4EAD2` | Latar eyebrow/chip lembut |
| `--pl-surface-alt` | `#F4F6FA` | Section berselang |
| `--pl-text` / `--pl-muted` | `#16233A` / `#5A6B84` | Teks utama / sekunder |
| `--pl-border` | `#DCE3EC` | Garis pemisah, tepi kartu |

Status lengkap token (success/warning/danger, skala tipografi, spacing, radius, shadow, state) ada di `docs/SIAKA_LANDING_DESIGN_SYSTEM.md`.

---

## 3. Tipografi

- **Display/heading:** *Fraunces* (serif, optical sizing) 500–600 — kesan akademik editorial. Fallback: Georgia, "Times New Roman", serif.
- **Body/UI:** *Inter* (sudah terpasang) 400/500/600/700. Fallback: system-ui, Bootstrap font stack.
- Skala fluid dengan `clamp()`: display `clamp(2.4rem, 4.5vw, 3.9rem)`, H1 `clamp(1.9rem, 3.2vw, 2.75rem)`, H2 `clamp(1.5rem, 2.4vw, 2rem)`, H3 1.25rem, body 1.0625rem/1.7, lead 1.2rem, caption/eyebrow 0.78rem uppercase tracked.
- **Keputusan yang perlu disetujui:** menambah satu family font display (Fraunces) — trade-off ukuran muat ±30–50 KB (woff2, subset Latin) demi karakter institusional. Alternatif tanpa font baru: Inter tight semibold untuk semua heading (lebih aman performa, kurang “akademik”).

---

## 4. Layout per Section

### A. Header & Navigasi
- Sticky, putih polos, border bawah halus; padding mengecil dan shadow tipis muncul saat scroll.
- Kiri: lockup logo resmi (bila file logo tersedia) + nama situs dua baris (nama universitas + singkatan/tagline dari setting). Selama logo belum ada: monogram tipografi dari setting, **bukan logo buatan** yang diklaim resmi.
- Tengah: navigasi CMS (`navigation_items`, mendukung dropdown bertingkat) dengan keadaan aktif berwarna emas.
- Kanan: satu CTA primer “Masuk SIAKA” → `login` (guest) / `dashboard` (terautentikasi), sesuai route existing.
- Mobile: tombol menu dengan panel collapse penuh selebar konten, area sentuh ≥44px, `aria-expanded/controls` benar, dapat ditutup dengan Escape dan navigasi keyboard.

### B. Hero
- Full-bleed di dalam container lebar: gambar CMS rasio ±21:9 (desktop), overlay navy solid transparan ke kiri saja (bukan gradient warna-warni), headline serif besar maksimal 2 baris, subtitle pendek, maksimal **dua** CTA (primer dari slide CMS + “Masuk SIAKA”).
- Slider: slide CMS berurutan; transisi fade 600ms; jeda otomatis hanya bila >1 slide, berhenti saat hover/fokus dan saat `prefers-reduced-motion`; indikator berupa garis angka/batang yang dapat diakses keyboard. Tanpa parallax.
- Bila tidak ada slide published: hero tipografi polos navy dengan nama universitas + tagline (bukan kotak “belum dipublikasikan”).

### C. Ringkasan Profil (Overview)
- Layout editorial dua kolom asimetris: teks (judul serif, kutipan konten profil diringkas aman, CTA “Profil lengkap”) + gambar 4:3 dengan caption kecil. Gambar hanya bila CMS menyediakannya.

### D. Visi & Misi
- Bukan dua kartu standar: blok navy dengan visi sebagai kutipan serif besar, misi sebagai daftar bernomor emas di kolom kanan. Isi tetap dari `landing_pages` (key `visi-misi`) yang diparsing per baris/paragraf secara aman.

### E. Statistik
- Band navy polos, angka besar (dari `landing_stats`: manual disetujui **atau** auto hitungan DB `students/lecturers/faculties/study_programs`), label kecil di bawahnya, garis pemisah vertikal tipis. Counter animasi ringan satu kali saat masuk viewport; angka final selalu tertulis di HTML untuk pengguna tanpa JS/SEO.
- **Tidak ada angka fiktif** — hanya nilai CMS/DB sebagaimana sekarang.

### F. Fakultas & Program Studi
- Grid kartu editorial: gambar rasio 4:3 (fallback pola navy + inisial tipografi, bukan foto stok), nama serif, hitungan program studi, tautan ke `landing.faculties.show`. Maksimal 4 di beranda dengan CTA “Semua fakultas”. Halaman daftar/detail memakai page-hero yang sama.

### G. Struktur Organisasi
- Di beranda: bila periode published ada, tampilkan kartu pimpinan teratas (jabatan + nama pejabat dari appointment aktif, foto hanya bila ada di CMS) + CTA ke halaman struktur lengkap. Tanpa data pejabat resmi → section tidak dirender.
- Halaman `/struktur-organisasi`: mempertahankan tree interaktif existing (zoom/pan/search/filter/cetak) dengan kulit visual baru; di mobile tetap dapat di-pan dan di-zoom.

### H. Berita
- Artikel published terbaru: artikel pertama sebagai fitur besar (gambar kiri 16:10, judul serif), sisanya kartu seragam. Selalu menampilkan kategori, tanggal, ringkasan, dan “Baca selengkapnya”. Thumbnail fallback ber monogram bila tidak ada gambar.

### I. Galeri
- Masonry ringan (CSS columns) dari item CMS dengan kategori; klik membuka lightbox dialog sederhana (navigasi prev/next, tombol tutup, Escape, fokus kembali ke pemicu). Gambar non-hero `loading="lazy"`.

### J. Fasilitas & Aktivitas Kampus
- Baris bergantian gambar–teks (bukan grid kartu generik), hanya dari data CMS `campus_facilities` yang published. Selama data belum terverifikasi, section ini **tidak ditampilkan dengan klaim apa pun** (tidak ada fasilitas fiktif).

### K. Kontak & Footer
- Footer navy dalam empat kolom: identitas + teks footer (setting), navigasi utama, tautan SIAKA, kontak & sosial media (hanya yang terisi di CMS). Baris bawah: `landing.copyright_text` dinamis + tautan sitemap.
- Halaman kontak: kartu informasi dari setting + tombol peta bila `maps_url` terisi; nilai placeholder “Belum terverifikasi” tidak ditampilkan sebagai fakta (ditampilkan netral/kosong bila belum resmi).

Halaman sub (profil, sejarah, visi-misi, fakultas, prodi, berita, galeri, fasilitas, kontak, detail) memakai **page-hero** yang konsisten: judul serif besar, breadcrumb kecil, latar putih/alt bergantian.

---

## 5. Komponen yang akan dibuat

Anonymous Blade components (di `resources/views/components/landing/`), murni presentasional — data tetap dari service:

| Komponen | Fungsi |
|---|---|
| `landing.section-heading` | Eyebrow + judul serif + tautan “lihat semua” |
| `landing.page-hero` | Header halaman sub (judul, breadcrumb, subjudul) |
| `landing.hero-slider` | Slider hero dari `$slides` CMS |
| `landing.stat-band` / `landing.stat-item` | Band statistik + counter |
| `landing.faculty-card` | Kartu fakultas/program |
| `landing.news-card` (+ varian `featured`) | Kartu & fitur berita |
| `landing.facility-row` | Baris fasilitas |
| `landing.gallery-grid` + lightbox markup | Galeri masonry + dialog |
| `landing.empty-state` | Keadaan kosong yang tetap rapi (halaman daftar saja) |
| `landing.org-preview` | Cuplikan pimpinan dari data org chart |

Detail props/state tiap komponen didokumentasikan di Design System §7.

---

## 6. Rencana aset gambar (ringkas)

Rencana lengkap: `docs/SIAKA_LANDING_ASSETS.md`. Intinya:

- Prioritas: aset resmi universitas → kanal resmi legal → stok berlisensi (Unsplash/Pexels) sebagai ilustrasi suasana → ilustrasi AI hanya bila perlu.
- Foto stok **tidak pernah** diberi keterangan seolah-olah kampus/fasilitas UCM.
- Slot yang dibutuhkan: hero (1–3), profil (1), fakultas (per fakultas), galeri (6–10), fasilitas (per data), latar visi-misi opsional. Semua berstatus **menunggu sumber terverifikasi/berlisensi**; untuk fallback awal dipakai blok tipografi/pola (bukan foto orang lain).
- Format WebP (dengan fallback bila perlu), lebar hero ±2400w, kartu ±1200w, lazy selain hero pertama, alt text dari CMS.

---

## 7. Responsive & Accessibility (target)

- Breakpoint acuan Bootstrap: ≥1400, 1200, 992, 768, 576. Container landing 1240px.
- Tidak ada horizontal overflow; hero tidak terpotong (rasio + `object-fit` + tinggi minimum adaptif); tombol ≥44px; org chart tetap bisa dioperasikan di mobile.
- Semantik HTML (`header/nav/main/section/article/figure/footer`), satu H1 per halaman, urutan heading benar, alt relevan, fokus terlihat jelas, skip-link ke konten, kontras teks teks ≥4.5:1 untuk teks normal.
- SEO: title/description per halaman dari CMS, canonical `url()->current()`, Open Graph/Twitter dari setting `landing.*`, struktur tetap pada sitemap existing.

---

## 8. Motion & interaksi

- Reveal on scroll (IntersectionObserver + class), counter statistik, hover gambar (scale 1.03 pelan), transisi dropdown & slider, header shadow saat scroll — semua dalam satu file JS vanilla `public-landing.js`, **tanpa jQuery baru** dan tanpa menambah dependency.
- Semua animasi dibungkus pemeriksaan `prefers-reduced-motion` (di JS dan CSS `@media`), dan konten tetap terlihat penuh bila JS mati (progressive enhancement: kelas reveal hanya ditambah JS).

---

## 9. Daftar file (usulan Tahap 4)

**Dibuat**

- `resources/assets/css/landing/public-landing.css` — satu-satunya stylesheet landing; token `--pl-*` + komponen, ter-scope di `.public-landing`.
- `resources/assets/js/landing/public-landing.js` — reveal, counter, lightbox, slider a11y, header state.
- `resources/views/components/landing/*.blade.php` — komponen §5.
- `public/assets/img/landing/` — hanya setelah sumber aset disetujui/diunduh secara legal.
- Docs: proposal ini, `SIAKA_LANDING_DESIGN_SYSTEM.md`, `SIAKA_LANDING_ASSETS.md` (ketiga sudah dibuat pada tahap ini sebagai dokumen hidup).

**Diubah (minimal & terisolasi dari admin)**

- `vite.config.js` — tambah 2 input landing.
- `resources/views/layouts/landingLayout.blade.php` — buka `<div class="public-landing">`, skip-link, blok meta/OG, muat CSS/JS landing.
- `resources/views/layouts/commonMaster.blade.php` — **satu perubahan bersyarat**: `siaka-compact.css` hanya dimuat bila layout bukan landing publik (flag khusus landing publik, bukan `$isFront` umum, agar halaman demo template lain tidak berubah). Admin tidak tersentuh.
- `resources/views/layouts/sections/navbar/landing-navbar.blade.php` + partial `landing-nav-items` — kulit baru, active state, a11y; sumber data tetap CMS.
- `resources/views/layouts/sections/footer/landing-footer.blade.php` — footer editorial dinamis.
- `resources/views/pages/public/*.blade.php` — memakai komponen baru; struktur data & route tidak berubah. Org chart mempertahankan ID/hook JS yang ada.
- `tests/Feature/LandingPageTest.php` — tambah assertion keberadaan section/komponen (judul hero, statistik, kartu) tanpa mengubah kontrak route.

**Tidak diubah:** layout & view admin/dashboard, autentikasi, RBAC/`CheckPermission`, migration/schema, controller/service/repository (kecuali bila ditemukan kebutuhan nyata yang disetujui), dan data produksi.

---

## 10. Tahap implementasi yang diusulkan (setelah approval)

1. **Fondasi:** token CSS + isolasi `siaka-compact` untuk landing + navbar/footer/page-hero.
2. **Beranda:** hero slider, overview, visi-misi, statistik, fakultas, berita, galeri, fasilitas, org preview — memakai data `homeData()` yang ada.
3. **Halaman sub:** page, fakultas/prodi, berita/detail, galeri+lightbox, fasilitas, kontak, org chart (kulit).
4. **Aset:** unduh/letakkan hanya aset yang sumber & lisensinya terdokumentasi; sisanya fallback tipografi.
5. **QA:** `php artisan test`, `npm run build`, pemeriksaan visual 4 breakpoint, keyboard, kontras, console/network, status publikasi CMS; perbaikan lalu dokumentasi akhir.

---

## 11. Keputusan & pertanyaan terbuka

Butuh jawaban/persetujuan sebelum Tahap 4:

1. **Identitas visual resmi:** apakah logo resmi UCM, warna brand, dan foto kampus resmi tersedia untuk diberikan? (Palet di §2 bersifat sementara sampai ada.)
2. **Tipografi:** setuju menambah font display serif (Fraunces), atau tetap Inter semua?
3. **Arah palet:** navy + emas hemat seperti §2 dapat diterima sebagai interim?
4. **Hero:** foto penuh + overlay navy kiri seperti §4-B menjadi arah utama?
5. **Isolasi CSS compact:** menyetujui perubahan bersyarat satu baris di `commonMaster` (§9) agar admin tidak berubah sama sekali?
6. **Statistik:** nilai manual CMS yang disetujui, auto dari DB, atau campuran per item (default saat ini: campuran didukung)?
7. **Konten resmi yang belum terverifikasi** (alamat, kontak, foto pejabat, fasilitas): tetap disembunyikan dari publik sampai data resmi diberikan — setuju?

---

## 12. Status

Tahap 1 dan 2 selesai melalui dokumen ini beserta Design System dan Assets. **Implementasi visual menyeluruh belum dimulai**, menunggu persetujuan Tahap 3 atas §2–§4 dan jawaban §11.
