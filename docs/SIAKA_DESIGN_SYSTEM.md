# SIAKA — Design System (Panduan Token & Komponen)

**Tanggal:** 6 Desember 2026
**Status:** Diimplementasikan 6 Desember 2026 (Fase A master prompt UI/UX, setelah approval). Menggantikan arah token lama (`--pl-*`, navy + Fraunces) pada `docs/SIAKA_LANDING_DESIGN_SYSTEM.md` — dokumen lama tetap menjadi arsip transisi.
**Prinsip:** semua komponen WAJIB memakai token; tidak ada hardcode warna/font/spacing di komponen individual.

## 1. Design token (`resources/css/design-tokens.css`)

File baru (Fase A) memuat token persis seperti §4.1 master prompt, **dibatasi scope publik** bila tokennya menimpa Bootstrap global:

```css
/* resources/css/design-tokens.css — direncanakan Fase A */
:root {
  --color-primary-900: #0D2B1F;  /* hijau tua institusi (sementara) */
  --color-primary-700: #1A4D35;
  --color-primary-500: #2D6A4F;
  --color-primary-100: #E8F0EC;
  --color-accent-500: #B8860B;   /* emas */
  --color-accent-100: #FBF3E0;
  --color-surface: #FAFAF8;
  --color-surface-elevated: #FFFFFF;
  --color-text-primary: #1A1A1A;
  --color-text-secondary: #5C5C5C;
  --color-text-inverse: #FFFFFF;
  --color-border: #E0DDD7;
  --color-success: #2D6A4F;
  --color-warning: #B8860B;
  --color-danger: #9B2226;

  --font-heading: 'Fraunces', Georgia, 'Times New Roman', serif;
  --font-body: 'Inter', system-ui, sans-serif;
  --text-hero: clamp(2.5rem, 5vw, 4rem);
  --text-h1: clamp(2rem, 4vw, 3rem);
  --text-h2: clamp(1.75rem, 3vw, 2.5rem);
  --text-h3: clamp(1.25rem, 2vw, 1.5rem);
  --text-body: 1rem;
  --text-small: 0.875rem;
  --leading-tight: 1.2; --leading-normal: 1.6; --leading-relaxed: 1.75;

  --space-1: .25rem; --space-2: .5rem; --space-3: .75rem; --space-4: 1rem;
  --space-6: 1.5rem; --space-8: 2rem; --space-12: 3rem; --space-16: 4rem;
  --space-section: clamp(4rem, 8vw, 7rem);

  --radius-sm: 6px; --radius-card: 12px; --radius-button: 8px; --radius-full: 9999px;
  --shadow-card: 0 4px 24px rgba(0,0,0,.06);
  --shadow-elevated: 0 8px 40px rgba(0,0,0,.10);
  --transition-fast: 150ms ease; --transition-normal: 250ms ease;
  --z-navbar: 100; --z-modal: 200; --z-toast: 300;
}
```

Catatan penerapan:
- Token `:root` menyentuh seluruh aplikasi, maka untuk menghindari efek ke admin: (a) token warna/typografi hanya dioverride **di dalam `.public-landing`** (seperti pola `--pl-*` saat ini), atau (b) `design-tokens.css` dimuat hanya pada layout publik. Rekomendasi: **(a)** — file token global berisi definisi, dan `.public-landing { --bs-*: var(--color-*) }` yang mengikatnya ke Bootstrap hanya di wrapper publik.
- Palet hijau+emas ini **sementara** sampai warna resmi UCM terkonfirmasi (prompt §4.1). Kontras: primary-700/900 di atas putih >8:1; accent-500 hanya untuk aksen besar/dekoratif dan teks di atas latar hijau tua; teks sekunder `#5C5C5C` di atas surface ≈6,7:1.
- Font heading memakai **Fraunces** (serif display yang lembut, dimuat khusus layout publik); body tetap Inter. Kombinasi serif+Sans ini dipilih agar tipografi terasa hangat-akademis dan tidak kaku.

### Pemetaan dari token lama

| Token lama (`--pl-*`) | Token baru |
|---|---|
| `--pl-navy #0C2D4D` | `--color-primary-700 #1A4D35` |
| `--pl-navy-deep #081E36` | `--color-primary-900 #0D2B1F` |
| `--pl-gold #C19A2E` | `--color-accent-500 #B8860B` |
| `--pl-gold-soft #F4EAD2` | `--color-accent-100 #FBF3E0` |
| `--pl-surface-alt #F4F6FA` | `--color-primary-100` / surface turunan |
| `--pl-text / --pl-muted` | `--color-text-primary / secondary` |
| `--pl-border #DCE3EC` | `--color-border #E0DDD7` |
| Fraunces (heading) | Plus Jakarta Sans (heading) |

Transisi dilakukan dengan alias sementara di `public-landing.css` (`--pl-navy: var(--color-primary-700)` dst.) lalu dibersihkan setelah semua komponen memakai token baru.

## 2. Komponen `x-ui.*` (target Fase A)

Semua komponen adalah anonymous Blade components di `resources/views/components/ui/`, presentasional (data selalu dari controller/service), dan wajib memiliki state berikut:

| Komponen | Varian | State wajib | Catatan implementasi |
|---|---|---|---|
| `ui.button` | primary, secondary, ghost, outline · sm/md/lg | default, hover, focus-visible, disabled, loading (spinner + `aria-busy`) | Menggantikan pemakaian langsung kelas `btn-pl-*`; CTA utama = primary |
| `ui.card` | default, elevated, interactive | hover lift hanya pada interactive | Basis kartu prodi/berita/fasilitas |
| `ui.badge` | success, warning, neutral, verification | — | `verification` = badge halus “Sedang diverifikasi” |
| `ui.section-heading` | eyebrow, title, description, CTA | — | Alias dari `landing.section-heading` existing |
| `ui.empty-state` | icon, title, description, CTA opsional | — | Wajib untuk area kosong esensial (berita/galeri/kontak) |
| `ui.stat-item` | value, label, suffix, source | null → item disembunyikan oleh parent (keputusan §4.3) | Counter hanya untuk nilai numerik murni |
| `ui.breadcrumb` | daftar item | current `aria-current` | Diekstrak dari `landing.page-hero` |
| `ui.navbar` | desktop, mobile drawer | focus trap pada drawer, Escape menutup, `aria-expanded` | Mengganti collapse Bootstrap pada mobile |
| `ui.footer` | multi-kolom + sosial + kontak | item kosong disembunyikan / teks status | Dari settings CMS |
| `ui.image` | rasio (4/3, 16/10, 21/9, 3/2), lazy | fallback gradient+monogram bila file tidak ada; `alt` wajib (fallback alt generik) | Satu-satunya jalur `<img>` publik |
| `ui.hero` | media foto / media gradient-pola, slider opsional | pause on hover/focus, reduced-motion | Keputusan media-fallback: lihat D-ASSET di gap analysis |
| `ui.alert` | info, warning, verification | — | Banner transparansi verifikasi bila diperlukan |

Komponen existing `landing.*` tidak dihapus; `ui.*` menjadi lapisan di atasnya dan komponen lama di-alias bertahap agar tidak ada perubahan visual tak terkendali.

## 3. Pola penanganan konten (content states)

Setiap section wajib menerapkan tabel keputusan pada `SIAKA_UIUX_WIREFRAME.md` §6:
`published` tampil normal · `needs_verification`/kosong → sembunyikan section (non-esensial) atau empty-state bermartabat (esensial) · kontak menampilkan status eksplisit. Popup/badge verifikasi hanya dipakai bila section tetap tampil (mis. alamat berstatus perlu-konfirmasi).

## 4. Aksesibilitas & performa (kriteria penerimaan Fase A)

- WCAG 2.1 AA: kontras teks ≥4,5:1, alt deskriptif, navigasi keyboard penuh, focus visible, ARIA pada drawer/lightbox/slider, `prefers-reduced-motion`.
- Responsif terverifikasi pada 320/768/1024/1440px; hero mobile ≤70vh; tidak ada overflow horizontal; CLS dijaga dengan rasio aspek gambar (`x-ui.image`).
- Lazy load below-the-fold; WebP; tidak ada N+1; tidak ada error console; admin/dashboard tidak berubah (token hanya terikat di `.public-landing`).

## 5. Rencana file Fase A (setelah approval)

**Baru:** `resources/css/design-tokens.css`; `resources/views/components/ui/{button,card,badge,section-heading,empty-state,stat-item,breadcrumb,navbar,footer,image,hero,alert}.blade.php`; entri Vite untuk token CSS; test Blade untuk state komponen kunci (badge verifikasi, stat null, button loading).
**Diubah:** `public-landing.css` (alias token lama → baru), `landingLayout` (muat token + Plus Jakarta Sans, hentikan Fraunces), `commonMaster` kondisional font, navbar (drawer), hero (keputusan media), footer (status kontak), halaman kontak & beranda (section CTA penutup, sambutan rektor). **Tidak diubah:** layout/admin/auth/RBAC/schema.
