# SIAKA — Panduan Admin CMS Konten Website

**Tanggal:** 6 Desember 2026
**Untuk:** admin/pengelola konten landing page publik (`/` dan halaman turunannya). Dashboard SIAKA (`/dashboard`) adalah area internal terpisah dan tidak dibahas di sini.

> Prinsip utama: **konten yang belum terverifikasi tidak boleh berstatus Dipublikasi.** Gunakan Draft selama menunggu dokumen resmi, lalu publikasikan hanya bila sumbernya jelas. Setiap halaman publik hanya menampilkan konten berstatus `published` (dan `is_visible` aktif).

## 1. Di mana mengelola apa

Menu induk **Landing Page Management** di sidebar berisi:

| Menu | Mengelola | Tampil di |
|---|---|---|
| General Settings | Identitas situs, tagline, deskripsi, kontak, media sosial, teks footer & hak cipta, SEO default, URL peta | Navbar, footer, kontak, meta SEO |
| Hero & Slider | Slide beranda: judul, subjudul, deskripsi, tombol (label + URL), foto, urutan | Hero beranda |
| Profil & Visi Misi | Halaman teks bebas per kunci halaman (`profil`, `sejarah`, `visi-misi`, `tentang`, dll.): judul, subjudul, isi (editor), foto | `/profil`, `/profil/sejarah`, `/profil/visi-misi`, `/tentang-kami`, ringkasan beranda |
| Statistik Universitas | Label, sumber nilai (**Otomatis** dari DB: Mahasiswa/Dosen/Fakultas/Program Studi, atau **Manual**), sufiks, urutan | Band statistik beranda |
| Fakultas | Master fakultas: kode, nama, slug, deskripsi, dekan, foto, status aktif | `/fakultas`, kartu beranda |
| Program Studi | Master prodi: kode, nama, slug, fakultas, jenjang, ketua prodi, akreditasi, total SKS, deskripsi, foto | `/program-studi` & detail |
| Periode Organisasi / Pejabat / Jabatan / Penugasan | Struktur organisasi: periode aktif, orang, jabatan hierarkis (`parent_id`), masa tugas pejabat | `/struktur-organisasi` & pratinjau pimpinan beranda |
| Kategori Berita | Pengelompokan berita | Filter & label berita |
| Berita & Artikel | Judul, slug, kategori, ringkasan, isi, thumbnail, penulis, tanggal publikasi | Beranda & `/berita` |
| Kategori Galeri / Galeri | Item foto berkategori | `/galeri` & section galeri beranda |
| Fasilitas Kampus | Nama, deskripsi, lokasi, foto | `/fasilitas` & section beranda |
| Navigation Menu | Item navigasi (dapat bertingkat), label, route/URL, target, urutan | Navbar publik |

## 2. Alur status konten

1. **Draft** — default saat membuat. Tidak tampil publik. Pakai untuk semua konten yang menunggu verifikasi dokumen.
2. **Perlu Verifikasi** (`needs_verification`) — konten sudah ditulis (termasuk hasil seeder konten awal) tetapi belum cocok dengan dokumen resmi. Tidak tampil publik. Naikkan ke Dipublikasi hanya setelah isinya diverifikasi.
3. **Dipublikasi** — hanya setelah isi berasal dari dokumen resmi/sumber yang dapat dipertanggungjawabkan dan sudah dibaca ulang. Perubahan konten publik otomatis menaikkan versi cache beranda.
4. **Diarsipkan** — konten lama yang tidak lagi berlaku; tetap tersimpan untuk histori, tidak tampil publik.

Kolom **Tampil** (`is_visible`) adalah sakelar tambahan: konten published tetapi tidak tampil tetap tidak muncul. Gunakan untuk menyembunyikan sementara tanpa mengubah status.

## 3. Panduan per jenis konten

### Halaman teks (Profil, Sejarah, Visi-Misi)
- Ubah judul/subjudul/isi lewat editor; sisipkan foto lewat kolom gambar halaman.
- **Visi dan misi harus persis dokumen resmi** — jangan parafrase substansinya.
- Sejarah: tulis kronologis hanya dari dokumen resmi; bila tahun tidak terverifikasi, jangan cantumkan.

### Hero slide
- Judul = headline institusional (hindari superlatif tanpa bukti); deskripsi 1–2 kalimat informatif.
- ≤ 2 tombol; URL tombol harus route/URL yang benar-benar ada.
- Foto: landscape ≥2160px lebih baik; bila belum ada foto resmi, kosongkan foto (fallback ilustrasi berlisensi akan tampil dengan kredit) — jangan unggah foto kampus lain.

### Statistik
- Otomatis hanya benar bila data induknya riil (mahasiswa/dosen terinput dari sumber resmi). Di lingkungan dummy/demo angka otomatis adalah angka dummy.
- Manual hanya untuk angka resmi yang disetujui (mis. alumni per tanggal tertentu) — catat tanggalnya di deskripsi internal/sumber sebelum dipublikasi.

### Fakultas & Program Studi
- Isi slug unik (huruf kecil, tanda hubung). Deskripsi, dekan/kaprodi, dan akreditasi hanya dari dokumen resmi; kosongkan bila belum ada (halaman menyembunyikan nilai kosong).
- Foto per entitas lewat kolom gambar masing-masing.

### Struktur organisasi
- Buat **Periode** baru untuk periode berjalan dan tandai aktif; jangan timpa periode lama (riwayat jabatan tetap tersimpan).
- **Jabatan** dibuat hierarkis dengan induk yang valid; sistem menolak induk dari periode lain dan siklus.
- **Pejabat** dibuat sekali sebagai orang; **Penugasan** menghubungkan pejabat ke jabatan dengan tanggal mulai/selesai. Nama hanya terpilih bila penugasan published aktif pada periode aktif.
- Foto pejabat hanya dengan persetujuan yang bersangkutan.

### Berita & Galeri & Fasilitas
- Berita: hanya kegiatan yang benar terjadi dan terdokumentasi; thumbnail konsisten (rasio ±16:10).
- Galeri: hanya foto dokumentasi yang boleh dipublikasikan; beri judul deskriptif (dipakai juga sebagai alt text).
- Fasilitas: hanya yang terbukti ada dari inventaris resmi.

### Pengaturan umum & SEO
- Nama situs, tagline, deskripsi, teks footer/hak cipta, kontak, media sosial, URL peta, SEO title/description, gambar OG, dan handle Twitter/X dikelola di General Settings.
- Kontak yang belum resmi dikosongkan saja — halaman kontak/footer otomatis menyembunyikan yang kosong (jangan isi “belum terverifikasi” sebagai alamat).

## 4. Checklist sebelum menekan “Publikasi”

- [ ] Isi berasal dari dokumen resmi/sumber yang dapat ditunjuk (sebutkan sumbernya di catatan internal bila ada).
- [ ] Tidak ada angka, nama pejabat, akreditasi, atau klaim yang belum terverifikasi.
- [ ] Foto yang diunggah memang milik/izin universitas; bukan foto kampus lain.
- [ ] Judul, slug, dan tautan tombol benar.
- [ ] Buka halaman publiknya dan pastikan tampil sesuai harapan (termasuk mobile).
