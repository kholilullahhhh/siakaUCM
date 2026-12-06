# SIAKA — Company Profile: Daftar `[ISI]` & `[GANTI]` (Tahap 6)

**Tanggal:** 6 Desember 2026
**Status:** Seluruh penanda di bawah **belum terisi** — halaman publik saat ini menampilkan keadaan kosong yang jujur (section disembunyikan / empty-state / badge verifikasi), bukan placeholder sebagai fakta.

## `[ISI: …]` — data resmi yang perlu dilengkapi pemilik proyek

| Penanda | Konteks | Mengisi ke |
|---|---|---|
| `[ISI: sejarah & tahun pendirian]` | Halaman Sejarah + profil | CMS landing page `sejarah` (+ statuta) |
| `[ISI: redaksi visi]` | Visi & Misi | CMS landing page `visi-misi` (persis dokumen) |
| `[ISI: redaksi 4 butir misi]` | Visi & Misi | CMS landing page `visi-misi` |
| `[ISI: tujuan & nilai institusi]` | Profil | CMS landing page `profil` / `tentang` |
| `[ISI: nama 5 fakultas]` | Grid fakultas, statistik | Master Fakultas (CMS) |
| `[ISI: nama 10 program studi (9 S1 + 1 D3)]` | Grid prodi, filter jenjang | Master Program Studi (CMS) |
| `[ISI: dekan & kaprodi]` | Detail fakultas/prodi | Master data CMS |
| `[ISI: akreditasi per program studi + masa berlaku]` | Badge kartu prodi | Master Program Studi |
| `[ISI: dokumen akreditasi institusi Baik Sekali]` | Badge hero & statistik manual | Statistik manual / dokumen pendukung |
| `[ISI: jumlah mahasiswa aktif]` | Statistik | Statistik manual (atau data induk riil) |
| `[ISI: jumlah dosen]` | Statistik | Statistik manual (atau data induk riil) |
| `[ISI: alumni 3.159 — konfirmasi]` | Statistik | Statistik manual setelah dikonfirmasi |
| `[ISI: alamat kampus konfirmasi]` | Kontak & footer | Settings `landing.contact_address` (baseline: Jl. Perintis Kemerdekaan No.7, Tamalanrea, Makassar 90245 — perlu konfirmasi) |
| `[ISI: telepon]` | Kontak | Settings `landing.contact_phone` |
| `[ISI: surel resmi]` | Kontak & formulir | Settings `landing.contact_email` |
| `[ISI: media sosial resmi]` | Footer & kontak | Settings `landing.social_*` |
| `[ISI: URL peta / titik koordinat]` | Kontak (peta Leaflet/OSM) | Settings `landing.maps_url` / koordinat |
| `[ISI: jam layanan]` | Kontak | Settings/hal. kontak |
| `[ISI: nomor WhatsApp PMB]` | Tombol WA mengambang & formulir | Settings `landing.contact_whatsapp` |
| `[ISI: URL PMB resmi]` | CTA Daftar Sekarang (kini ke `/kontak`) | Settings/hero slide button_url |
| `[ISI: alur & jadwal PMB resmi]` | Stepper Alur Pendaftaran | Landing page `pendaftaran`/CMS |
| `[ISI: teks sambutan rektor]` | Section Sambutan (nama Dr. Lukman Daris, S.Pi., M.Si. dari baseline — foto menyusul) | CMS landing page `sambutan` + org people |
| `[ISI: profil pimpinan]` | Struktur organisasi & pratinjau | Modul org chart CMS |
| `[ISI: keunggulan resmi]` | Section Keunggulan | CMS landing page `keunggulan` |
| `[ISI: inventaris fasilitas]` | Fasilitas | Modul Fasilitas CMS |
| `[ISI: dokumentasi kehidupan kampus]` | Kehidupan Kampus & galeri | Modul Galeri CMS |
| `[ISI: testimoni alumni/mahasiswa asli]` | Testimoni (saat ini tidak dirender) | Konten CMS + izin pakai |
| `[ISI: prestasi terverifikasi]` | Kategori berita Prestasi | Berita CMS |
| `[ISI: halaman kebijakan privasi]` | Tautan footer | Halaman teks CMS + route |
| `[ISI: domain & kanal resmi]` | SEO, kontak, kredibilitas | Settings + keputusan D1 gap analysis |

## `[GANTI: …]` — aset yang harus diganti begitu tersedia

| Penanda | Aset saat ini | Diganti dengan |
|---|---|---|
| `[GANTI: logo resmi UCM]` | Monogram tipografi “UCM” pada navbar/footer | File logo resmi (settings `app_logo`) |
| `[GANTI: favicon resmi]` | Favicon bawaan template | Favicon dari logo resmi (settings `app_favicon`) |
| `[GANTI: warna identitas resmi]` | Palet sementara hijau tua + emas | Nilai token `--color-*` dari brand guideline |
| `[GANTI: foto resmi UCM untuk hero]` | `hero-01-jembatan-kampus.webp` (stok CC0 ber-kredit) | Foto kampus resmi lewat CMS Hero Slide |
| `[GANTI: foto ruang kuliah asli]` | `hero-02-ruang-kuliah.webp` (stok CC0) | Foto ruang kuliah resmi (CMS/galeri) |
| `[GANTI: foto perpustakaan asli]` | `profil-utama-perpustakaan.webp` (stok CC0) | Foto perpustakaan resmi (profil/galeri CMS) |
| `[GANTI: foto kehidupan kampus asli]` | `kehidupan-buku-terbuka.webp` (stok CC0) | Dokumentasi kegiatan resmi (galeri CMS) |
| `[GANTI: foto pejabat resmi]` | Tanpa foto (nama/jabatan saja bila terisi) | Foto dengan persetujuan pejabat (org CMS) |
| `[GANTI: og-image resmi]` | Belum ada | Gambar 1200×630 dari logo+foto resmi (settings `landing.og_image`) |

## Cara mengisi (tanpa mengubah kode)

Semua item di atas diisi melalui **CMS Admin → Landing Page Management** (panduan: `docs/SIAKA_CMS_CONTENT_GUIDE.md`). Foto cukup diunggah pada modul terkait; fallback ilustrasi stok otomatis tersisih begitu foto CMS tersedia. Token warna logo cukup diubah nilainya di `resources/css/design-tokens.css`.
