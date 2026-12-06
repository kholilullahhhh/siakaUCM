# SIAKA — Landing Page Design System

**Universitas Cokroaminoto Makassar:UCM**
**Tanggal:** 6 Desember 2026 — **Status: diimplementasikan 6 Desember 2026** (menindaklanjuti approval Tahap 3); token dapat disesuaikan begitu brand guideline resmi tersedia.
Dokumen induk: `docs/SIAKA_LANDING_DESIGN_PROPOSAL.md`.

Seluruh token website publik ter-scope pada namespace **`.public-landing`** dengan prefix CSS variable **`--pl-*`**. Tidak ada token yang ditulis ke `:root` global dan tidak ada stylesheet admin yang ditimpa. Nilai di bawah adalah **palet sementara** — brand guideline resmi UCM belum tersedia di repository (lihat Proposal §11).

---

## 1. Warna

| Token | Nilai | Kontras / pemakaian |
|---|---|---|
| `--pl-navy` | `#0C2D4D` | Primary. Teks di atas putih ≈ 12:1 — aman. CTA primer, footer, band statistik. |
| `--pl-navy-deep` | `#081E36` | Latar hero/CTA/footer paling gelap. |
| `--pl-primary-hover` | `#16406B` | Hover tombol primer & tautan. |
| `--pl-gold` | `#C19A2E` | Aksen murni: garis, indikator, ikon besar, angka misi. **Dilarang untuk teks kecil di atas putih/gold-soft** (kontras ≈ 2.9:1). Di atas navy hanya untuk elemen besar/dekoratif berpendamping teks putih. |
| `--pl-gold-soft` | `#F4EAD2` | Latar chip/eyebrow lembut. |
| `--pl-surface` | `#FFFFFF` | Permukaan utama. |
| `--pl-surface-alt` | `#F4F6FA` | Section berselang. |
| `--pl-text` | `#16233A` | Teks utama (≈ 14:1 di putih). |
| `--pl-muted` | `#5A6B84` | Teks sekunder (≈ 5.4:1 di putih — hanya untuk teks ≥ 4.5:1, bukan caption mini). |
| `--pl-border` | `#DCE3EC` | Garis pemisah & tepi kartu. |
| `--pl-success` | `#18794E` | Status sukses (formulir/ikon). |
| `--pl-warning` | `#9A6700` | Peringatan teks (≥4.5:1 di putih). |
| `--pl-danger` | `#B42318` | Error/destruktif pada konteks publik. |
| `--pl-focus` | `#C19A2E` + outline navy | Cincin fokus 3px; tidak pernah hanya warna (selalu outline/offset). |

Aturan: satu warna primer + satu aksen. Tidak ada gradient multiwarna; satu-satunya gradasi yang diizinkan adalah overlay gelap pada foto hero (navy transparan → pekat) agar teks terbaca.

## 2. Tipografi

- **Display & heading:** `"Fraunces", Georgia, serif` — weight 500/600, `letter-spacing: -0.01em`, optical sizing aktif.
- **Body & UI:** `"Inter", system-ui, -apple-system, "Segoe UI", Roboto, sans-serif` — sudah terpasang di project (Google Fonts `display=swap`).
- **Mono (hanya kode/angka teknis bila perlu):** `ui-monospace, SFMono-Regular, monospace`.

Skala fluid:

| Peran | Ukuran | Line-height | Weight |
|---|---|---|---|
| Display (hero) | `clamp(2.5rem, 5vw, 4rem)` | 1.08 | 600 |
| H1 halaman | `clamp(2rem, 3.4vw, 2.9rem)` | 1.15 | 600 |
| H2 section | `clamp(1.55rem, 2.6vw, 2.1rem)` | 1.2 | 600 |
| H3 kartu besar | `1.25rem` | 1.35 | 600 |
| Lead | `1.2rem` | 1.6 | 400 |
| Body | `1.0625rem` | 1.7 | 400 |
| Small | `0.9375rem` | 1.6 | 400 |
| Eyebrow/caption | `0.78rem`, uppercase, `letter-spacing: .12em` | 1.4 | 600 |

## 3. Spacing & layout

- Basis 4px: `4, 8, 12, 16, 24, 32, 48, 64, 96, 128`.
- Padding section: `clamp(4rem, 8vw, 7rem)` vertikal.
- Container: maks `1240px`, gutter `24px` (12px di mobile). Lebih sempit dari container Bootstrap default (1320px) agar ritme editorial terjaga.
- Grid gap kartu: `24px` desktop, `16px` mobile. Asimetri terkontrol hanya pada section overview/visi-misi/berita fitur — grid reguler di tempat lain.

## 4. Breakpoint

| Nama | Lebar | Perilaku utama |
|---|---|---|
| `xl` | ≥1200 | Layout penuh; hero ±21:9; statistik 4 kolom |
| `lg` | ≥992 | Nav horizontal; kartu 3 kolom |
| `md` | ≥768 | Nav collapse; kartu 2 kolom; statistik 2×2 |
| `sm` | ≥576 | 1 kolom; hero min-height lebih pendek; tombol stretch bila perlu |
| `xs` | <576 | Tipografi mengecil via clamp; tabel org-chart di-pan |

## 5. Radius, border, shadow

- Radius: `--pl-radius-sm: 6px` (chip/tombol kecil), `--pl-radius-md: 10px` (tombol/kartu), `--pl-radius-lg: 16px` (gambar hero & panel). Kartu tidak semuanya membulat besar; gambar memakai radius yang sama dengan wadahnya.
- Border: 1px `--pl-border` sebagai default pemisah; section dibedakan bidang warna, bukan kotak ber-border semua sisi.
- Shadow: `--pl-shadow-sm` (kartu saat hover), `--pl-shadow-md` (header saat scroll & lightbox). Tanpa shadow berwarna.

## 6. Komponen inti

### Tombol

| Varian | Latar | Teks | Hover |
|---|---|---|---|
| `btn-pl-primary` | navy | putih | `--pl-primary-hover` + translateY(-1px) |
| `btn-pl-accent` | gold | navy-deep | gold lebih gelap, hanya untuk CTA di atas latar navy |
| `btn-pl-outline` | transparan | navy, border navy | latar navy, teks putih |
| `btn-pl-ghost` (di hero) | transparan | putih, border putih transparan | latar putih 12% |
| `btn-pl-light` | putih | navy | surface-alt |

Semua tombol: min-height 44px, padding 10/20px, radius md, focus-visible cincin `--pl-focus` 3px + offset 2px, `:active` translateY(0). Loading state tidak diperlukan (tidak ada submit publik); tautan yang sedang dinavigasi tidak dianimasikan.

### Kartu

- **Fakultas:** gambar 4:3 di atas, judul serif 1.15rem, meta kecil (jumlah prodi), permukaan putih, border halus; hover: gambar scale 1.03 + shadow-sm. Seluruh kartu tertaut? Tidak — hanya judul/tautan eksplisit agar fokus keyboard jelas.
- **Berita:** gambar 16:10, kategori chip gold-soft + tanggal muted, judul serif; varian *featured*: dua kolom (gambar besar kiri, teks kanan).
- **Fasilitas:** baris gambar–teks bergantian (bukan kartu grid).
- **Statistik:** tanpa kartu — angka serif besar + label, dipisahkan garis vertikal di atas band navy.

### Navigasi

- Header putih sticky; saat scroll >8px: shadow-sm + padding menyusut (transisi 200ms).
- Tautan: teks `--pl-text`, weight 500; aktif: teks navy + garis bawah gold 2px; dropdown Bootstrap dengan panel putih radius-md shadow-md; item dropdown ≥44px di mobile.
- Mobile: panel collapse selebar container dengan daftar vertikal besar; CTA selalu terlihat di kanan (atau baris pertama panel).

### Gambar

- Rasio: hero `21/9` (min-height 520px desktop, 420px mobile), profil `4/3`, fakultas `4/3`, berita `16/10`, galeri natural (masonry CSS columns 1/2/3 sesuai breakpoint), fasilitas `3/2`.
- Treatment: `object-fit: cover`, tanpa filter warna; hanya overlay navy pada hero. Caption kecil muted di bawah gambar editorial.
- Fallback bila CMS tidak punya gambar: blok `--pl-navy` dengan monogram tipografi inisial + pola garis halus — bukan foto stok acak (lihat Assets).

## 7. Katalog komponen Blade

Semua komponen adalah *anonymous Blade components* presentasional di `resources/views/components/landing/`. Data selalu diteruskan dari controller/service; komponen tidak query database.

| Komponen | Props utama | Catatan |
|---|---|---|
| `section-heading` | `eyebrow`, `title`, `url`, `linkLabel` | Satu-satunya pola judul section di beranda |
| `page-hero` | `title`, `subtitle?`, `breadcrumbs[]` | Header semua halaman sub |
| `hero-slider` | `slides` (koleksi HeroSlide published) | Menyertakan kontrol aksesibel; fallback hero tipografi bila kosong |
| `stat-item` | `value`, `label`, `suffix?` | Counter hanya bila `data-counter` numerik murni |
| `faculty-card` | `faculty` | Dipakai beranda + daftar fakultas |
| `news-card` | `article`, `featured` (bool) | Dipakai beranda, daftar, dan terkait |
| `facility-row` | `facility`, `reversed` (bool) | Baris fasilitas |
| `gallery-grid` | `items`, `categories` | + markup lightbox `<dialog>` |
| `empty-state` | `title`, `message` | Hanya halaman daftar; beranda menyembunyikan section kosong |
| `org-preview` | `period`, `tree` | Cuplikan pimpinan untuk beranda |

## 8. Motion

- Token: `--pl-dur-fast: 200ms`, `--pl-dur-med: 350ms`, `--pl-dur-slow: 600ms`; easing `cubic-bezier(.22,.61,.36,1)`.
- Reveal: elemen `[data-reveal]` opacity 0 → 1 + translateY(16px → 0) sekali saat masuk viewport (stagger maksimal 3 item). Kelas awal hanya dipasang oleh JS (tanpa JS konten tetap terlihat).
- Counter: 900ms ease-out satu kali, hormati `prefers-reduced-motion` (langsung nilai akhir).
- Slider hero: fade 600ms, autoplay 6 dtk hanya bila >1 slide, pause on hover/focus, tidak autoplay bila reduced-motion.
- `@media (prefers-reduced-motion: reduce)`: semua transisi/animasi dimatikan; smooth-scroll diganti auto.

## 9. State & aksesibilitas

- Fokus terlihat selalu (cincin + offset), tidak dihapus di mana pun.
- Skip-link “Lewati ke konten” sebagai elemen pertama di luar header.
- Target sentuh minimum 44×44px untuk nav, tombol, dan kontrol org-chart.
- `aria-current="page"` pada nav aktif; `aria-label` berbahasa Indonesia pada kontrol ikon.
- Teks muted hanya untuk teks ≥ 4.5:1; gold tidak dipakai sebagai teks kecil.

## 10. Yang sengaja tidak ada

Tidak ada glassmorphism, blob/gradient dekoratif, kartu semua-rounded, animasi parallax, custom cursor, atau preloader. Tidak ada library animasi baru; `Swiper`/AOS yang sudah ada di `node_modules` hanya dipakai bila benar-benar perlu dan dimuat khusus halaman landing.
