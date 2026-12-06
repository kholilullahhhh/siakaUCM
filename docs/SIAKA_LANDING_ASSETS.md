# SIAKA — Landing Page Assets

**Universitas Cokroaminoto Makassar:UCM**
**Tanggal:** 6 Desember 2026
**Status: INVENTARISASI & RENCANA — belum ada aset resmi yang terverifikasi di repository.** Tiga ilustrasi stok CC0 sudah dipasang sebagai fallback hero/profil (§5); foto resmi kampus tetap menunggu pemberian universitas.

Dokumen ini mencatat kebutuhan gambar landing page, sumber, lisensi, dan status verifikasi. Aturan utama: **foto stok tidak pernah dinyatakan sebagai kampus/fasilitas/aktivitas aktual UCM**, dan tidak ada logo buatan yang menggantikan logo resmi.

---

## 1. Kondisi saat ini (hasil audit)

| Hal | Temuan |
|---|---|
| Logo resmi UCM | **Tidak ada file logo di repository.** Navbar publik memakai fallback ikon Remix (avatar) + teks nama situs. Dibutuhkan file logo resmi (PNG/SVG) dari universitas untuk dipakai di navbar/footer/favicon. |
| Favicon | Masih favicon bawaan template (`assets/img/favicon`). Harus diganti dari logo resmi (16/32/180px + `.ico`). |
| Foto kampus resmi | **Tidak ada.** `storage/app/public` kosong (hanya `.gitignore`); sebagian path gambar pada konten seeder placeholder tidak memiliki file fisik — berpotensi 404 di view yang menampilkannya. |
| Gambar di `public/assets/img/front-pages/` | Aset demo pemasaran template (branding palsu, dashboard, ilustrasi). **Dilarang dipakai sebagai foto kampus** dan tidak akan dipakai sebagai konten landing UCM. |
| Sumber gambar CMS | Semua gambar konten (hero, profil, fakultas, berita, galeri, fasilitas, pejabat) seharusnya diunggah admin lewat CMS ke storage dan ditampilkan dari sana — inilah jalur utama. Aset statis di `public/assets/img/landing/` hanya untuk fallback/hero awal yang disetujui. |

## 2. Urutan prioritas sumber

1. Aset resmi UCM yang diberikan universitas (logo, foto kampus, foto kegiatan) — status: **menunggu pemberian**.
2. Website/kanal resmi universitas yang dapat diakses secara legal — butuh verifikasi izin penggunaan per aset.
3. Stok berlisensi jelas (Unsplash, Pexels, Pixabay) — hanya untuk ilustrasi suasana pendidikan, dengan atribusi bila lisensi mensyaratkan, dan caption tidak boleh mengklaim lokasi UCM.
4. Ilustrasi hasil generate AI — hanya untuk pola/tekstur latar bila foto tidak tersedia; tidak untuk foto orang/fasilitas yang tampak nyata.

Dilarang: mengambil gambar dari situs tanpa lisensi yang jelas, memakai foto universitas lain seolah kampus UCM, dan menautkan URL gambar eksternal langsung sebagai solusi permanen.

## 3. Slot gambar yang dibutuhkan

| ID slot | Pemakaian | Rasio & ukuran target | Jumlah | Sumber direncanakan | Status verifikasi |
|---|---|---|---|---|---|
| `logo-resmi` | Navbar, footer, favicon | SVG/PNG transparan, tinggi tampil 40px | 1 set | Pemberian universitas (CMS: `app_logo`/`favicon` yang sudah ada) | ❌ Belum tersedia — fallback tipografi |
| `hero-01…03` | Slider beranda | 21:9, lebar 2400px, WebP | 1–3 | Foto kampus resmi / stok suasana kampus berlisensi | ✅ Ilustrasi stok CC0 terpasang sebagai fallback bila slide CMS belum punya foto (lihat §5) — **bukan foto kampus UCM** |
| `profil-utama` | Overview & Profil | 4:3, 1600px, WebP | 1 | Foto kampus resmi / stok gedung universitas | ✅ Ilustrasi perpustakaan CC0 terpasang sebagai fallback (lihat §5) — **bukan perpustakaan UCM** |
| `fakultas-*` | Kartu fakultas | 4:3, 1200px, WebP | per fakultas | CMS per fakultas (`faculties.image_path`) | ⏳ Menunggu unggahan CMS |
| `prodi-*` | Detail program studi | 16:10, 1200px, WebP | per prodi | CMS per program studi | ⏳ Menunggu unggahan CMS |
| `berita-*` | Thumbnail & fitur berita | 16:10, 1200px, WebP | per artikel | CMS per artikel (`thumbnail_path`) | ⏳ Menunggu unggahan CMS |
| `galeri-01…10` | Galeri & lightbox | Natural, maks lebar 1600px | 6–10 | CMS galery items | ⏳ Menunggu unggahan CMS |
| `fasilitas-*` | Baris fasilitas | 3:2, 1200px, WebP | per fasilitas terverifikasi | CMS facilities | ⏳ Menunggu data resmi |
| `pejabat-*` | Org preview & bagan | Potret 3:4 atau persegi, 800px | per pejabat | CMS people/appointments | ⏳ Menunggu data resmi — **tanpa foto palsu** |
| `og-image` | Open Graph default | 1200×630 | 1 | Setting `landing.og_image` | ❌ Belum ada |

Kategori suasana untuk stok berlisensi bila diperlukan: gedung kampus, mahasiswa berjalan/berdiskusi, perkuliahan kelas, dosen mengajar, laboratorium/penelitian, perpustakaan, organisasi kemahasiswaan, seminar/wisuda — selalu sebagai ilustrasi suasana umum.

## 4. Konvensi file (bila aset statis disetujui)

- Folder: `public/assets/img/landing/`
- Nama deskriptif: `{slot}-{deskripsi-singkat}.webp`, contoh: `hero-01-gedung-kampus-utara.webp`, `profil-utama-suasana-kampus.webp`
- Format: WebP utama; sediakan JPEG hanya bila WebP tidak cukup (browser modern semua mendukung WebP). Kompresi target: hero ≤ 300 KB, kartu ≤ 150 KB.
- `loading="lazy"` untuk semua gambar non-hero; hero pertama `fetchpriority="high"` dan tanpa lazy.
- Alt text dari CMS; untuk aset statis tanpa CMS, alt deskriptif umum (mis. “Suasana gedung perkuliahan” — bukan “Gedung X UCM”).

## 5. Tabel lisensi & atribusi (diisi saat aset diperoleh)

| Nama file | Section | Sumber & URL asal | Lisensi | Atribusi wajib | Status verifikasi |
|---|---|---|---|---|---|
| `hero-01-jembatan-kampus.webp` (utama 1920px, ≤200KB; varian 480/800/1200) | Fallback hero slide ke-1 (bila slide CMS tanpa foto) | “A photo of students walking over the bridge on the campus Roeterseiland, Amsterdam” oleh Fons Heijnsbroek — https://commons.wikimedia.org/w/index.php?curid=27035180 (via Openverse) | CC0 1.0 | Tidak wajib (CC0); tetap dicantumkan di hero: “Ilustrasi suasana kampus · Foto oleh Fons Heijnsbroek (CC0) via Wikimedia Commons” | ✅ Lisensi terverifikasi 6 Des 2026. **Ilustrasi suasana — bukan kampus UCM** |
| `hero-02-ruang-kuliah.webp` (utama 1920px, ≤200KB; varian 480/800/1200) | Fallback hero slide ke-2 dst. | “Ohio University Lecture Hall” oleh Garden Sprite — https://commons.wikimedia.org/w/index.php?curid=149049984 (via Openverse) | CC0 1.0 | Tidak wajib (CC0); tetap dicantumkan di hero: “Ilustrasi ruang kuliah · Foto oleh Garden Sprite (CC0) via Wikimedia Commons” | ✅ Lisensi terverifikasi 6 Des 2026. **Ilustrasi ruang kuliah generik** |
| `profil-utama-perpustakaan.webp` (912px, ≤200KB; varian 480/800) | Fallback gambar overview profil & halaman profil bila CMS belum punya gambar | “Students reading library” via Rawpixel — https://www.rawpixel.com/image/6035184/photo-image-public-domain-person-room (via Openverse) | CC0 1.0 | Tidak wajib (CC0); tetap dicantumkan pada caption: “Ilustrasi suasana perpustakaan · Foto … (CC0) via Rawpixel” | ✅ Lisensi terverifikasi 6 Des 2026. **Ilustrasi suasana — bukan perpustakaan UCM** |

| `kehidupan-buku-terbuka.webp` (960px, ≤200KB; varian 480/800) | Ilustrasi section Kehidupan Kampus/Penelitian (Tahap 4) | “Open Books” oleh Matt Bango — https://stocksnap.io/photo/open-books-HECYA5SP1L (via Openverse) | CC0 1.0 | Tidak wajib (CC0); kredit dicantumkan pada caption section | ✅ Lisensi terverifikasi 6 Des 2026. **Ilustrasi literasi — bukan dokumentasi UCM** |

Kandidat yang **ditolak** setelah inspeksi visual: foto gedung Rutgers University (papan nama institusi terbaca jelas) — tidak dipakai agar tidak menyiratkan identitas kampus lain. Ditolak juga: foto laboratorium berwatermark Rawpixel dan foto wisuda close-up (wajah teridentifikasi, konteks kurang sesuai). Kurasi tambahan sempat terhambat batas unduhan Wikimedia (429).

Setiap aset yang masuk wajib dicatat di tabel ini sebelum dipakai. Aset tanpa baris di tabel ini tidak boleh tampil di halaman publik.

## 6. Fallback visual (sementara, tanpa foto)

Selama aset resmi belum ada, desain memakai fallback yang tidak menyesatkan:

- Hero: latar navy polos + tipografi serif + garis aksen emas — **kini dengan foto ilustrasi stok CC0** (§5) sebagai latar bila slide CMS belum punya foto; kredit lisensi selalu tampil.
- Kartu fakultas/berita/fasilitas tanpa gambar: blok navy/gold-soft dengan monogram inisial tipografi dari nama item.
- Galeri tanpa item published: section tidak dirender di beranda; di halaman galeri memakai empty-state netral.
- Overview/halaman profil tanpa gambar CMS: foto ilustrasi perpustakaan CC0 (§5) dengan caption kredit.

Fallback ini diganti per slot begitu aset terverifikasi tersedia melalui CMS atau folder statis.

## 7. Kebutuhan konten dari universitas

1. File logo resmi (SVG/PNG transparan) + versi favicon.
2. Brand guideline bila ada (warna resmi, font resmi) untuk mengganti palet sementara.
3. Foto kampus resmi (hero/profil/galeri) beserta izin publikasinya.
4. Data resmi terverifikasi: alamat, telepon, email, kontak sosial media; nama & foto pejabat; daftar fasilitas yang benar-benar tersedia; statistik resmi yang boleh dipublikasikan.
5. Persetujuan pemakaian foto stok berlisensi untuk ilustrasi suasana sebelum slot hero/galeri diisi darinya.
