# SIAKA — Konsep Landing Page Company Profile UCM (Tahap 1)

**Tanggal:** 6 Desember 2026
**Status:** TAHAP 1 dari 6 — stack **terkonfirmasi Laravel Blade** oleh pengguna (6 Des 2026); menunggu konfirmasi Tahap 2.
Mengikuti master prompt “Landing Page Company Profile” (§12 format output berurutan).

---

## 1. Ringkasan konsep

- **Positioning:** Beranda SIAKA dikembangkan menjadi *company profile* satu halaman yang panjang (multi-section, anchor navigation) — wajah publik resmi Universitas Cokroaminoto Makassar:UCM di `/` — sementara halaman detail (fakultas, program studi, berita, struktur organisasi, galeri, fasilitas, kontak) tetap ada sebagai halaman pendamping yang ditautkan dari kartu/CTA. Ini mempertahankan seluruh CMS, RBAC, dan data dinamis yang sudah berjalan, sekaligus memenuhi struktur §7 prompt.
- **Satu tujuan konversi:** pendaftaran. Karena belum ada route PMB, semua CTA “Daftar Sekarang / Informasi Pendaftaran” diarahkan ke halaman **Kontak** (`/kontak`, hidup dan berfungsi) — tidak ada tautan mati. Begitu URL PMB resmi diberikan (`[ISI: URL PMB]`), CTA cukup diubah targetnya.
- **Audiens & nada:** calon mahasiswa 17–24 tahun sebagai pembaca utama, orang tua/alumni/mitra sebagai pembaca kedua. Bahasa Indonesia formal-komunikatif; nada visual profesional, hangat, modern, dengan aksen lokal Sulawesi Selatan yang halus (lihat §4).
- **Kejujuran konten tetap berlaku:** section yang datanya belum terverifikasi disembunyikan atau diganti empty-state/badge sesuai pola yang sudah berjalan — tidak ada statistik/testimoni/klaim karangan. Seluruh placeholder `[ISI: …]`/`[GANTI: …]` didaftarkan pada Tahap 6.

## 2. Pilihan stack

**Dipilih: tetap Laravel + Blade di atas fondasi yang sudah ada (bukan Next.js/Astro baru).**

Alasan (2 kalimat): Situs ini bukan proyek kosong — ia sudah memiliki CMS Admin lengkap (14 modul), data dinamis terverifikasi-status, RBAC, dan halaman publik multi-route yang berjalan di Laravel; membangun ulang dengan Next.js/Astro akan membuang seluruh fondasi itu dan memaksa keputusan data yang belum tersedia. Pendekatan satu-halaman company profile dapat dicapai penuh di dalam beranda Blade yang ada (anchor sections + komponen yang sudah dibangun pada Fase A), dengan biaya migrasi nol.

Implikasi pemetaan opsi prompt:

| Opsi prompt | Padanan di proyek ini |
|---|---|
| Next.js + TypeScript + Tailwind | Tidak dipakai — digantikan Laravel 12 + Blade + design tokens CSS (argumen di atas) |
| Astro + Tailwind | Tidak dipakai — alasan sama |
| HTML + Tailwind + JS murni | Diadaptasi: Blade sebagai “HTML terkomposisi”, Tailwind tidak diaktifkan (CSS design system `.public-landing` yang sudah ada adalah sistemnya) |
| `next/font` | Google Fonts (Plus Jakarta Sans + Inter) yang sudah dimuat khusus layout publik |
| Metadata API / next-seo | Meta/OG/Twitter/canonical Blade yang sudah ada + JSON-LD (Tahap 2/4) |

## 3. Library yang dipakai (versi terpin dari `package.json`/`composer.json`, bukan “latest”)

| Library | Fungsi di situs ini | Versi terpin | Lisensi | Status |
|---|---|---|---|---|
| Laravel Framework | Aplikasi, routing, CMS, Blade | `^12.0` (composer) | MIT | Terpasang (inti) |
| Bootstrap | Grid, navbar/offcanvas, carousel hero, utilitas | `5.3.3` | MIT | Terpasang |
| Swiper | Slider (hero/fasilitas/testimoni bila diaktifkan) | `11.0.7` | MIT | Terpasang di `node_modules`; belum dimuat di layout publik |
| AOS | Scroll-reveal ringan alternatif | `2.3.4` | MIT | Terpasang; saat ini reveal memakai IntersectionObserver vanilla sendiri |
| Remix Icon | Ikon UI (`ri-*`) | `4.3.0` | MIT | Terpasang & termuat di layout publik |
| Leaflet | Peta tanpa API key (OpenStreetMap) — kandidat Tahap 4 untuk peta kontak | `1.9.4` | BSD-2-Clause | Terpasang di `node_modules`; belum dipakai |
| Intervention Image | Resize/crop/konversi WebP aset | `^3.11` (composer) | MIT | Terpasang (dipakai `FileUploadService` & pengolahan aset) |
| Vite + laravel-vite-plugin | Build aset | `^7.1.10` / `^2.0.0` (dev) | MIT | Terpasang |
| Plus Jakarta Sans | Font heading | Google Fonts (variabel per berat 500–800) | SIL OFL 1.1 | Termuat di layout publik |
| Inter | Font body | Google Fonts (300–700) | SIL OFL 1.1 | Termuat (bawaan template) |
| jQuery | Dependensi sisa template | `3.7.1` | MIT | Terpasang; **tidak** dipakai kode landing baru (vanilla JS) |

Tidak ada library baru yang diinstal pada tahap ini. Framer Motion/GSAP/shadcn/Radix/React Hook Form adalah ekosistem React dan tidak berlaku di stack Blade; padanannya adalah Swiper/vanilla JS + formulir kontak GET yang sudah ada (form pertanyaan baru pada Tahap 4 bila disetujui, tanpa dependency baru).

## 4. Pemetaan struktur §7 ke implementasi

| # Section prompt | Status di situs existing | Aksi tahap berikutnya |
|---|---|---|
| 1 Navbar sticky + CTA Daftar | Ada (sticky, CMS tree, drawer mobile). CTA saat ini “Masuk SIAKA” | Tambah CTA “Daftar Sekarang” → `/kontak` di samping CTA SIAKA (Tahap 4) |
| 2 Hero + 2 CTA + badge akreditasi | Ada (slider CMS + ilustrasi CC0 ber-kredit). Badge akreditasi belum ada | Badge dari statistik manual “Baik Sekali” (Tahap 4, sesuai data baseline pemilik) |
| 3 Sekilas Tentang (sejarah, visi-misi) | Ada sebagai section; konten needs-verification (tersembunyi) | Tunggu redaksi resmi `[ISI]` |
| 4 Statistik counter | Ada (auto DB). Belum ada item manual akreditasi/alumni | Tambah item manual terverifikasi pada Fase B konten |
| 5 Fakultas & Prodi grid + filter jenjang | Ada grid kartu; **belum ada tab/filter jenjang** | Tambah filter jenjang berbasis data (Tahap 4) |
| 6 Keunggulan Kampus | Belum ada section | Section baru dari konten CMS (poin generik-institusional, tanpa klaim tak berdasar) |
| 7 Fasilitas galeri+lightbox | Ada halaman fasilitas + galeri/lightbox terpisah | Gabung pola lightbox yang sama (Tahap 4) |
| 8 Kehidupan Kampus | Tersirat via galeri/berita | Section baru hanya bila dokumentasi tersedia |
| 9 Testimoni | Belum ada — **dilarang karangan** | Hanya bila testimoni asli diberikan `[ISI]` |
| 10 Berita 3 kartu | Ada (featured + kartu) | Tetap; kosong → sembunyi di beranda |
| 11 Alur Pendaftaran stepper | Belum ada | Stepper dari CMS/teks umum proses PMB tanpa klaim tanggal — target `/kontak` |
| 12 FAQ accordion | Belum ada | Accordion aksesibel dari konten CMS/landing page |
| 13 Kontak & Lokasi (form, peta, jam) | Ada kartu kontak; belum ada form & peta | Form pertanyaan → mailto/endpoint yang ada; peta Leaflet/OSM bila alamat terkonfirmasi |
| 14 Footer | Ada (4 kolom dinamis) | Tambah tautan kebijakan privasi bila halamannya dibuat `[ISI]` |

## 5. Asumsi eksplisit (sesuai §13 — maksimal 3 pertanyaan penting)

1. **Stack tetap Laravel Blade** (keputusan Tahap 1 ini) — konfirmasi melalui gate di bawah.
2. **CTA pendaftaran → `/kontak`** sampai URL PMB resmi diberikan.
3. **Mode gelap**: token disiapkan mendukung skema gelap (Tahap 2), tetapi toggle manual tidak diasumsikan ada kecuali diminta — `prefers-color-scheme` yang dihormati bila diaktifkan.

## 6. Langkah berikutnya (Tahap 2, setelah konfirmasi)

Design tokens lanjutan (palet dari logo bila diberikan, selain itu token hijau+emas Fase A dipertahankan; motif lokal halus sebagai pola SVG aksen), wireframe teks per section §7, dan peta anchor navigation — selaras dengan `SIAKA_UIUX_WIREFRAME.md` yang sudah ada dan diperbarui seperlunya.
