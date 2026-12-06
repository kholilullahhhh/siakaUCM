# SIAKA — Inventaris Konten Landing Page

**Tanggal:** 6 Desember 2026 (audit database lokal + kode)
**Status:** INVENTARISASI — tidak ada konten baru yang dipublikasikan pada tahap ini.

Legenda status: ✅ terverifikasi · 📝 placeholder/dummy · ⏳ menunggu CMS/data · ❌ kosong · ⚠️ risiko publikasi placeholder.

> Catatan penting: database yang diaudit adalah **database pengembangan lokal** berisi data dummy seeder. Angka di bawah (mis. 6 mahasiswa, 2 fakultas dummy) adalah data lokal untuk pengujian dan **tidak pernah boleh dianggap data universitas**.

## 1. Kondisi database lokal saat audit

| Entity | Isi lokal | Keterangan |
|---|---|---|
| `landing_pages` | 3 baris: `profil`, `sejarah`, `visi-misi` — semuanya **published** berisi teks placeholder | ⚠️ Placeholder saat ini tampil sebagai konten final — pelanggaran QC §12 prompt; rencana: turunkan ke draft/needs-verification pada Phase 5–6 |
| `hero_slides` | 1 slide published: “Selamat Datang di Universitas Cokroaminoto Makassar:UCM”, subtitle “Website profil resmi (placeholder)”, tanpa foto CMS | Judul sesuai nama resmi dari pengguna; subtitle masih placeholder |
| `landing_stats` | 4 item auto (mahasiswa, dosen, fakultas, program studi) | Nilai = hitungan DB lokal dummy (6/3/2/2) — di production akan terisi data riil, tetapi harus dipastikan basis datanya riil sebelum tampil |
| `faculties` | 2 dummy (`DUMMYFT`, `DUMMYFS`), slug terisi setelah backfill QA, deskripsi kosong | 📝 Bukan fakultas riil |
| `study_programs` | 2 dummy (`DUMMYTI`, `DUMMYSI`), akreditasi “Baik (Dummy)” | 📝 Bukan prodi riil |
| `news_categories` | 1: “Pengumuman” | Struktur kategori §5-H perlu ditambah saat Phase 5 |
| `news_articles` | 1 artikel published placeholder “Selamat Datang di Website Universitas” | ⚠️ Placeholder terpublikasi |
| `gallery_categories/items` | 0 | ❌ Halaman galeri kosong (empty-state tampil benar) |
| `campus_facilities` | 0 | ❌ Halaman/section fasilitas kosong |
| `navigation_items` | 7 item header dari route_name | ✅ Fungsional |
| `organization_periods` | 1 periode placeholder published (mulai 1 Jan 2026) | 📝 Nama periode sendiri bertanda placeholder |
| `organization_positions` | 4 posisi placeholder (Rektor, 3 Wakil Rektor) published | 📝 Tanpa pejabat |
| `organization_people` / `appointments` | 0 / 0 | ❌ Akibatnya pratinjau pimpinan di beranda benar tidak tampil |
| Settings `landing.*` | Nama situs, copyright, footer, SEO terisi dari nama resmi; alamat/telepon/email = “Belum terverifikasi”; media sosial & maps kosong | Kontak placeholder sudah disembunyikan view dari tampilan publik |

## 2. Inventaris per halaman & section

| Halaman / Section | Konten saat ini | Status | Kebutuhan |
|---|---|---|---|
| Beranda — Hero | Judul nama resmi + subtitle placeholder + foto ilustrasi CC0 fallback | 📝 | Subheadline & deskripsi resmi dari dokumen profil |
| Beranda — Statistik | 4 statistik auto dari DB | ⏳ | Pastikan di production berbasis data riil; tambah tanggal pembaruan bila tersedia |
| Beranda — Overview profil | Kutipan landing page `profil` (placeholder) + foto ilustrasi perpustakaan CC0 | 📝 | Isi dari profil resmi |
| Beranda — Visi & Misi | Blok visi–misi dari landing page (placeholder) | 📝 | Teks resmi dari statuta — **jangan tulis ulang substansinya** |
| Beranda — Fakultas & Prodi | Maks. 4 fakultas (saat ini dummy lokal) | 📝 | Daftar resmi + deskripsi + foto per fakultas |
| Beranda — Berita terbaru | 3 artikel published terbaru (saat ini 1 placeholder) | 📝 | Berita riil dari redaksi universitas |
| Beranda — Struktur organisasi | Pratinjau pimpinan bila ada appointment published | ❌ (data kosong) | Periode + pejabat resmi terpasang |
| Beranda — Galeri | Grid item galeri CMS | ❌ | Foto dokumentasi resmi |
| Beranda — Fasilitas | Baris fasilitas CMS | ❌ | Inventaris fasilitas terverifikasi |
| Beranda — Penelitian & Pengabdian | **Belum ada section/modul** | ❌ | Rekomendasi Phase 5: landing page key baru + section beranda |
| Beranda — Prestasi | **Belum ada section/modul** | ❌ | Rekomendasi Phase 5: kategori berita “Prestasi” atau landing page khusus |
| Beranda — Sambutan pimpinan | **Belum ada** | ❌ | Butuh teks sambutan + foto + persetujuan pimpinan |
| `/profil` | Landing page placeholder | ⚠️ | Profil resmi lengkap (§6 prompt) |
| `/profil/sejarah` | Placeholder 1 paragraf | ⚠️ | Kronologi resmi — tanpa mengarang tahun |
| `/profil/visi-misi` | Placeholder visi+misi | ⚠️ | Teks resmi persis dokumen |
| `/tentang-kami` | Route ada, **baris landing page `tentang` tidak ada di DB → 404 saat ini** | ❌ | Buat konten `tentang` (draft dulu) atau arahkan ke profil |
| `/fakultas`, `/fakultas/{slug}` | Daftar/detail dari master fakultas (lokal dummy) | 📝 | Data resmi: dekan, deskripsi, visi-misi fakultas, foto |
| `/program-studi`, `/program-studi/{slug}` | Daftar/detail dari master prodi (lokal dummy) | 📝 | Data resmi: kaprodi, akreditasi, deskripsi keilmuan, total SKS riil |
| `/struktur-organisasi` | Org chart interaktif dari CMS (lokal placeholder tanpa pejabat) | 📝 | Jabatan + pejabat + periode resmi |
| `/berita`, `/berita/{slug}` | Daftar/detail artikel published + filter kategori | 📝 | Kategori lengkap + artikel riil |
| `/galeri` | Grid + lightbox (kosong) | ❌ | Foto dokumentasi resmi ber-kategori |
| `/fasilitas` | Baris fasilitas (kosong) | ❌ | Fasilitas terverifikasi |
| `/kontak` | Kartu kontak dari settings (placeholder disembunyikan) | ❌ | Alamat/email/telepon/peta/sosmed resmi |
| Footer & navigasi | Dinamis dari settings + navigation_items | ✅ | Tambahkan kontak/sosmed saat resmi tersedia |
| SEO global | Title/description/OG/canonical dari settings + per halaman | ✅ (struktur) | og_image resmi bila tersedia |

## 3. Modul CMS yang sudah tersedia (tidak perlu dibangun ulang)

Landing Page Management: General Settings, Hero & Slider, Profil & Visi Misi (landing pages), Statistik, Fakultas, Program Studi, Struktur Organisasi (Periode, Pejabat, Jabatan, Penugasan), Kategori Berita, Berita & Artikel, Kategori Galeri, Galeri, Fasilitas Kampus, Navigation Menu. Seluruhnya memakai status `draft/published/archived` + `is_visible` dan hanya `published` yang tampil publik.

Panduan admin: `docs/SIAKA_CMS_CONTENT_GUIDE.md`.
