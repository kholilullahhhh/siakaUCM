# SIAKA — Inventaris Aset Landing Page

**Tanggal:** 6 Desember 2026
**Status:** INVENTARISASI aset yang ada dan yang dibutuhkan. Detail lisensi per file ada di `docs/SIAKA_LANDING_ASSETS.md` §5.

## 1. Aset yang sudah ada di repository

| Aset | Lokasi | Sumber / lisensi | Pemakaian & batasan |
|---|---|---|---|
| `hero-01-jembatan-kampus.webp` | `public/assets/img/landing/` | Foto mahasiswa di jembatan kampus — Fons Heijnsbroek, CC0 via Wikimedia Commons | Fallback latar hero bila slide CMS tanpa foto. **Ilustrasi suasana, bukan kampus UCM** |
| `hero-02-ruang-kuliah.webp` | `public/assets/img/landing/` | Ruang kuliah generik — Garden Sprite, CC0 via Wikimedia Commons | Fallback hero slide berikutnya. **Ilustrasi generik** |
| `profil-utama-perpustakaan.webp` | `public/assets/img/landing/` | Suasana ruang baca perpustakaan — CC0 via Rawpixel | Fallback gambar overview profil & halaman profil bila CMS kosong. **Ilustrasi, bukan perpustakaan UCM** |
| Monogram tipografi UCM | Di-render Blade (navbar) | Bukan logo — landasan teks dari nama situs | 🎯 Diganti logo resmi begitu diberikan; **jangan** disebut logo resmi |
| Favicon template | `public/assets/img/favicon/` | Bawaan template Materialize | ❌ Harus diganti dari logo resmi |
| Aset demo template (`public/assets/img/front-pages/*`, ilustrasi dashboard/branding dummy) | `public/assets/img/front-pages/` | Demo template admin | ⛔ **Dilarang dipakai** sebagai foto kampus/konten situs |

## 2. Yang belum ada dan dibutuhkan

| Kebutuhan | Untuk section | Prioritas sumber | Status |
|---|---|---|---|
| Logo resmi (SVG/PNG) + favicon set | Navbar, footer, favicon, OG | Pemberian universitas | ❌ Menunggu |
| Foto kampus/gedung resmi | Hero, profil, halaman profil | Dokumen/foto resmi universitas | ❌ Menunggu |
| Foto perkuliahan, laboratorium, seminar | Overview, galeri, berita | Dokumentasi resmi kegiatan | ❌ Menunggu |
| Foto wisuda & kemahasiswaan | Galeri, berita, beranda aktivitas | Dokumentasi resmi | ❌ Menunggu |
| Foto penelitian & pengabdian | Section Tri Dharma (rencana), berita | Dokumentasi resmi | ❌ Menunggu |
| Foto per fakultas & program studi | Kartu & halaman detail | Unggahan CMS per entitas | ❌ Menunggu data resmi |
| Foto fasilitas per item | Baris fasilitas | Inventaris resmi + foto | ❌ Menunggu |
| Foto pejabat (Rektor dst.) | Pratinjau pimpinan & org chart | Persetujuan individu + foto resmi | ❌ Menunggu |
| `og-image` 1200×630 | Berbagi sosial | Dibuat dari logo+foto resmi | ❌ Menunggu |
| Foto stok tambahan (kelas aktif, diskusi mahasiswa, dosen mengajar, lab) | Ilustrasi suasana bila foto asli belum ada | Openverse CC0/CC BY terkurasi, dikreditkan | ⏳ Kurasi lanjutan Phase 4 bila disetujui |

## 3. Aturan pakai (ringkas)

1. Foto asli universitas selalu didahulukan; stok hanya ilustrasi suasana dengan kredit tampil.
2. Tidak pernah menamai/men-caption foto stok atau kampus lain sebagai UCM.
3. Setiap aset baru wajib dicatat di `docs/SIAKA_LANDING_ASSETS.md` §5 (file, sumber/URL, lisensi, atribusi) sebelum tampil publik.
4. Format WebP terkompresi, `loading="lazy"` selain hero pertama, alt teks deskriptif dari CMS.
5. Aset yang sudah dipakai situs (3 file di atas) tidak dihapus/ditulis ulang tanpa penggantian yang setara.
