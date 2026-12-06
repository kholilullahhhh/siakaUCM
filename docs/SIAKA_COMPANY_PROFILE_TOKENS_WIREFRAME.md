# SIAKA — Company Profile: Design Tokens & Wireframe (Tahap 2)

**Tanggal:** 6 Desember 2026
**Status:** TAHAP 2 dari 6 — menunggu konfirmasi sebelum Tahap 3 (daftar aset gambar).
Stack terkonfirmasi Tahap 1: Laravel + Blade (lihat `SIAKA_COMPANY_PROFILE_CONCEPT.md`).
Token dasar yang sudah terimplementasi ada di `resources/css/design-tokens.css`; dokumen ini menetapkan tambahan Tahap 2 (mode gelap, motif lokal, container) dan wireframe per section. Implementasi kode masuk Tahap 4.

---

## 1. Design tokens

### 1.1 Warna (terang — sudah terimplementasi, dipertahankan)

| Token | Nilai | Pakai |
|---|---|---|
| `--color-primary-900` | `#0D2B1F` | Latar gelap (hero overlay, CTA, footer) |
| `--color-primary-700` | `#1A4D35` | Primer (tombol utama, heading, link) |
| `--color-primary-500` | `#2D6A4F` | Hover primer, ikon |
| `--color-primary-100` | `#E8F0EC` | Latar section alt, badge sukses |
| `--color-accent-500` | `#B8860B` | Aksen emas (garis, indikator aktif, CTA di latar gelap) |
| `--color-accent-100` | `#FBF3E0` | Latar badge verification/warning |
| `--color-surface` | `#FAFAF8` | Latar halaman |
| `--color-surface-elevated` | `#FFFFFF` | Kartu, header |
| `--color-text-primary` | `#1A1A1A` | Teks utama (kontras >12:1 di putih) |
| `--color-text-secondary` | `#5C5C5C` | Teks pendukung (≈6,7:1) |
| `--color-border` | `#E0DDD7` | Garis pemisah |

Warna resmi logo `[ISI: warna logo]` — bila diberikan, cukup mengganti nilai token di atas (seluruh komponen mengikuti).

### 1.2 Mode gelap (definisi Tahap 2, implementasi Tahap 4)

Diaktifkan hanya lewat `prefers-color-scheme: dark` (tidak ada toggle manual pada asumsi saat ini). Nilai yang diusulkan:

| Token | Nilai gelap |
|---|---|
| `--color-surface` | `#0E1E17` |
| `--color-surface-elevated` | `#163026` |
| `--color-text-primary` | `#EAF2ED` |
| `--color-text-secondary` | `#AFC6B8` |
| `--color-border` | `#2A4A3A` |
| `--color-primary-100` | `#1E3327` (tint gelap untuk badge/section alt) |

Hero, CTA penutup, dan footer yang sudah gelap tidak berubah pada mode ini.

### 1.3 Tipografi, spacing, radius, bayangan

- Heading: Plus Jakarta Sans 600/700/800; body: Inter 400/500/600. Skala fluid yang sudah berjalan (`--text-hero … --text-h3`), body 17px/1,7 (dalam rentang 16–18px & line-height ≥1,6 yang diminta).
- Spacing skala 4px (`--space-*`), padding section `clamp(4rem, 8vw, 7rem)`.
- Container: diselaraskan ke **1200px** sesuai prompt (sebelumnya 1240px — perubahan satu variabel pada Tahap 4).
- Radius: sm 6px, card 12px, button 8px, full untuk badge/pill.
- Shadow: card & elevated dari token; transisi 150–250ms; `prefers-reduced-motion` mematikan animasi (sudah berjalan).

### 1.4 Motif lokal (baru, halus)

Aksen Sulawesi Selatan sebagai pola geometris SVG kecil (terinspirasi songket/Lontara — **bukan karya turunan langsung motif sakral tertentu**, hanya geometri berulang abstrak):

- Token: `--pattern-geo` (data-URI SVG: belah ketupat bertumpuk, `currentColor` + opacity rendah).
- Pemakaian: strip pemisah setinggi 10–14px di atas footer dan di bawah hero; latar CTA penutup dengan opacity ±8%. Tidak dipakai pada kartu/teks agar keterbacaan terjaga.
- Implementasi Tahap 4 sebagai kelas `.pl-motif` dengan `background-repeat: repeat-x; background-size: auto 100%`.

## 2. Arsitektur navigasi (keputusan Tahap 2)

Prompt meminta single-page dengan menu anchor. Situs existing bersifat multi-halaman dengan menu CMS berbasis route. Keputusan yang diusulkan dan konsisten dengan keduanya:

- **Beranda menjadi halaman panjang satu halaman** dengan section berjangkar (`id="tentang"`, `id="fakultas"`, …) — anchor inilah yang dipakai tombol gulir/CTA internal beranda.
- **Navbar utama tetap berbasis route CMS** (Beranda, Profil, Fakultas & Prodi, Struktur Organisasi, Berita, Galeri, Kontak) karena halaman detailnya nyata dan terindeks SEO; di halaman beranda, item yang merujuk section beranda boleh memakai anchor bila dikelola demikian di CMS (kolom URL `/#fakultas` dst. sudah didukung `navigation_items.url`).
- Indikator section aktif: underline emas mengikuti route/anchor aktif (sudah berjalan untuk route; anchor aktif via IntersectionObserver adalah tambahan kecil Tahap 4 bila menu anchor diaktifkan).

## 3. Wireframe teks per section (urutan §7 prompt)

### 3.1 Navbar sticky
`[Monogram UCM bila logo belum ada] Nama Universitas:UCM | Menu CMS (Beranda · Profil · Fakultas & Prodi · Struktur Organisasi · Berita · Galeri · Kontak) | [Daftar Sekarang → /kontak] [Masuk SIAKA]` — mobile: hamburger → drawer (sudah terimplementasi Tahap Fase-A sebelumnya, tinggal penambahan CTA Daftar di samping Masuk SIAKA).

### 3.2 Hero (`id="beranda"`)
Media foto/ilustrasi latar + overlay hijau tua · eyebrow nama universitas · H1 identitas · subheadline orientasi · deskripsi portal · CTA primer “Informasi Pendaftaran” (`/kontak`) + sekunder “Jelajahi Program Studi” (`/#fakultas`) · badge akreditasi `[ISI: Baik Sekali — dari statistik manual bila disetujui tampil]` · kredit ilustrasi kecil bila media stok.

### 3.3 Sekilas Tentang UCM (`id="tentang"`)
Dua kolom: teks ringkasan (identitas, peran pendidikan tinggi, Tri Dharma) + foto (ilustrasi ber-kredit / foto resmi bila ada) · di bawahnya inti visi–misi: kutipan visi besar + misi bernomor · CTA “Profil Lengkap” → `/profil` **hanya bila sudah published**, bila belum CTA mengarah ke `/fakultas` (hindari tautan mati).

### 3.4 Statistik
Band hijau tua, counter animasi untuk nilai numerik murni: Mahasiswa · Dosen · Fakultas · Program Studi · Alumni `[ISI bila terkonfirmasi]` · item kosong disembunyikan; semua kosong → section sembunyi.

### 3.5 Fakultas & Program Studi (`id="fakultas"`)
Heading section + **filter jenjang** (Semua / per jenjang dari data DB, mis. S1, D3) dengan JS vanilla menyaring kartu via `data-level` · grid kartu: media/fallback monogram → nama → jenjang (badge) → ringkasan → “Detail” · maksimum tampil semua yang published+aktif.

### 3.6 Keunggulan Kampus (`id="keunggulan"`) — BARU
Grid 4–6 poin berisi ikon + judul + 1 kalimat dukungan — poin generik-institusional yang aman (mis. “Lingkungan Akademik”, “Pendidikan, Penelitian, Pengabdian”, “Layanan Informasi Terpadu melalui SIAKA”) **tanpa klaim peringkat/fasilitas/beasiswa spesifik** sampai sumbernya ada. Dikelola dari landing page berkunci `keunggulan` (needs-verification sampai disetujui).

### 3.7 Fasilitas (`id="fasilitas"`)
Baris bergantian gambar–teks dari CMS fasilitas + lightbox; kosong → section disembunyikan di beranda (halaman `/fasilitas` tetap empty-state).

### 3.8 Kehidupan Kampus & Organisasi Mahasiswa (`id="kehidupan"`) — BARU (kondisional)
Sumbernya galeri CMS + berita berkategori Kemahasiswaan bila ada; tanpa dokumentasi → section disembunyikan. Foto stok tidak pernah dilabeli kegiatan UCM.

### 3.9 Testimoni (`id="testimoni"`) — BARU (kondisional)
Carousel hanya bila testimoni asli `[ISI: nama, peran, teks, izin pakai]` diberikan; tanpa itu section tidak dirender. Tidak ada wajah stok sebagai “testimoni asli”.

### 3.10 Berita & Pengumuman (`id="berita"`)
Fitur artikel pertama + 2 kartu; kategori & tanggal; CTA “Semua Berita”. Kosong → section sembunyi di beranda.

### 3.11 Alur Pendaftaran (`id="pendaftaran"`) — BARU
Stepper 5 langkah generik-proses: 1) Kenali program studi, 2) Hubungi kampus, 3) Konsultasi & kelengkapan berkas, 4) Pendaftaran & verifikasi, 5) Daftar ulang & mulai perkuliahan — dirumuskan sebagai langkah umum dengan penanda `[ISI: tahapan & jadwal resmi PMB]`; CTA akhir → `/kontak`. Tidak mencantumkan tanggal/biaya.

### 3.12 FAQ (`id="faq"`) — BARU
Accordion native `<details>/<summary>` (aksesibel tanpa JS): ±5 pertanyaan umum yang jawabannya aman dari data existing (cara menghubungi kampus, cara melihat program studi, cara mengakses SIAKA, di mana struktur organisasi, bagaimana informasi kontak terbaru) — jawaban spesifik PMB menunggu `[ISI]`.

### 3.13 Kontak & Lokasi (`id="kontak"`)
Kartu alamat/telepon/surel (kosong → teks status) · formulir pertanyaan (nama, email, subjek, pesan; pengiriman membuka klien surel/WhatsApp bila nomor tersedia — tanpa backend surat baru) dengan state loading/sukses sederhana · peta Leaflet/OSM hanya bila koordinat terkonfirmasi `[ISI: titik koordinat]`, selain itu tombol “Lihat Peta” bila `landing.maps_url` terisi · jam layanan `[ISI]` · tombol **WhatsApp mengambang** hanya bila nomor diatur di settings (`landing.contact_whatsapp`, baru).

### 3.14 Footer
Empat kolom existing + baris bawah copyright/sitemap; tautan “Kebijakan Privasi” hanya bila halamannya dibuat `[ISI: halaman kebijakan privasi]`.

## 4. Responsive & aksesibilitas (target Tahap 4)

- Uji pada 360 / 768 / 1024 / 1440px (screenshot CDP seperti sesi sebelumnya).
- Drawer mobile dengan focus trap; accordion FAQ native; filter jenjang berupa tombol grup dengan `aria-pressed`; alt wajib via `x-ui.image`.
- Kontras token hijau/emas terpenuhi untuk teks; emas hanya aksen/teks besar.
