# SIAKA — Content Gap Analysis & Rencana Pengisian (Output Awal Phase 1–2)

**Tanggal:** 6 Desember 2026
**Status:** OUTPUT AWAL — audit & rencana. **Belum ada publikasi massal, belum ada konten baru yang dibuat.** Menunggu persetujuan atas rencana ini sebelum Phase 3–7 dilaksanakan.
Dokumen pendamping: `SIAKA_UNIVERSITY_PROFILE_RESEARCH.md`, `SIAKA_LANDING_CONTENT_INVENTORY.md`, `SIAKA_LANDING_ASSET_INVENTORY.md`, `SIAKA_CMS_CONTENT_GUIDE.md`, `SIAKA_LANDING_ASSETS.md`.

---

## 1. Ringkasan hasil audit konten

- **Infrastruktur konten sudah lengkap dan berfungsi**: 14 modul CMS landing (settings, hero, halaman teks, statistik, fakultas, prodi, org chart 4 entitas, berita 2 entitas, galeri 2 entitas, fasilitas, navigasi), publikasi bertingkat (draft/published/archived), cache berarsitektur benar, dan seluruh halaman publik sudah dirender dinamis dari CMS.
- **Isi kontennya belum ada yang asli universitas.** Pada database pengembangan lokal (6 Des 2026): 3 halaman teks semuanya placeholder dan berstatus *published*; 1 hero published dengan subtitle placeholder; 1 berita placeholder published; fakultas/prodi adalah dummy seeder; galeri & fasilitas kosong; struktur organisasi hanya posisi placeholder tanpa pejabat; kontak masih “Belum terverifikasi”.
- **Risiko QC §12 prompt sudah terjadi dalam bentuk ringan**: placeholder terpublikasi tampil sebagai konten final. Perbaikan pertama dalam rencana (Phase 5) adalah menurunkan placeholder ke draft/needs-verification — bukan menutupinya dengan teks karangan baru.
- Tidak ada migration/tabel baru yang diperlukan untuk memulai Phase 3–5 selain dua penyesuaian kecil yang diusulkan di §8 (status `needs_verification` dan kunci halaman/section baru), keduanya diputuskan di gerbang approval ini.

## 2. Daftar sumber resmi yang ditemukan

Hasil riset lengkap di `SIAKA_UNIVERSITY_PROFILE_RESEARCH.md`. Ringkasnya:

| Prioritas sumber | Hasil |
|---|---|
| Website resmi universitas | ❌ Tidak ditemukan dari environment ini — 8 variasi domain yang ditebak tidak ter-resolve di DNS (kontrol DNS `ui.ac.id` berfungsi). Domain resmi **harus dikonfirmasi universitas**. |
| Kanal resmi / dokumen profil | ❌ Tidak dapat diakses (mesin pencari terblokir untuk bot; websearch internal HTTP 402). |
| PDDikti | ⚠️ Domain baru `pddikti.kemdiktisaintek.go.id` terjangkau tetapi API-nya ter-obfuscate; data institusi belum berhasil ditarik secara programatis. Perlu pencarian manual via browser + NPSN dari universitas. |
| Wikipedia | ❌ Tidak ada artikel institusi Makassar (404). Artikel “Universitas Cokroaminoto” adalah UCY Yogyakarta — institusi berbeda, **tidak boleh dipakai**. |
| Wikimedia Commons | ❌ Tidak ada logo/foto institusi ini (hasil pencarian adalah UCM Madrid). |

## 3. Daftar fakta universitas yang berhasil diverifikasi

Hanya dua hal, keduanya berasal dari instruksi pemilik proyek, bukan riset web:

1. Nama perguruan tinggi: **Universitas Cokroaminoto Makassar** (singkatan proyek: UCM) — kota “Makassar” adalah bagian dari nama resmi sebagaimana diberikan.
2. Institusi ini **berbeda** dari Universitas Cokroaminoto Yogyakarta (UCY) — diverifikasi dari artikel Wikipedia UCY (6 Des 2026) sebagai pagar agar konten UCY tidak tertukar.

**Fakta institusional lain: belum ada yang terverifikasi.**

## 4. Daftar informasi yang belum tersedia (`NEEDS_VERIFICATION`)

Seluruhnya harus diminta dari universitas (rincian di Research §5): domain & kanal resmi; logo & brand guideline; statuta (sejarah, visi, misi, tujuan, nilai); struktur & pimpinan beserta foto dan izin publikasi; daftar fakultas/program studi resmi beserta dekan, kaprodi, akreditasi, dan masa berlakunya; statistik resmi (mahasiswa, dosen, alumni) beserta tanggal sumber; alamat, kontak, media sosial, jam layanan, dan titik peta; inventaris fasilitas; dokumentasi Tri Dharma dan prestasi; informasi penerimaan mahasiswa baru; NPSN.

## 5. Daftar halaman dan section yang masih kosong

Detail di `SIAKA_LANDING_CONTENT_INVENTORY.md`. Ringkas:

- **Placeholder terpublikasi (perlu diturunkan statusnya)**: halaman Profil, Sejarah, Visi-Misi; hero (subtitle); berita “Selamat Datang…”.
- **Kosong**: Galeri (kategori & item), Fasilitas, semua pejabat/penugasan org, kontak & media sosial riil, `og_image`.
- **Route tanpa konten**: `/tentang-kami` (kunci `tentang` belum ada di DB → 404).
- **Belum ada section/modul**: Sambutan pimpinan, Penelitian & Pengabdian, Prestasi, Aktivitas Kehidupan Kampus (di luar galeri/berita), informasi PMB.

## 6. Daftar asset yang tersedia dan yang dibutuhkan

Detail di `SIAKA_LANDING_ASSET_INVENTORY.md` dan `SIAKA_LANDING_ASSETS.md` §5.

- **Tersedia**: 3 foto ilustrasi stok CC0 (hero jembatan mahasiswa, ruang kuliah, perpustakaan) — seluruhnya lisensi jelas, terkurasi visual, dan terpakai sebagai fallback ber-kredit. Monogram tipografi sebagai pengganti sementara logo.
- **Dibutuhkan**: logo resmi + favicon set; foto kampus/kegiatan resmi (hero, profil, galeri, berita, fakultas, fasilitas, wisuda, lab, seminar); foto pejabat dengan izin; `og-image`; opsional stok CC tambahan (kelas aktif, diskusi, dosen mengajar) untuk ilustrasi suasana.

## 7. Rekomendasi narasi untuk setiap section (tanpa mengarang fakta)

Prinsip: bahasa institusional yang jelas dan bermanfaat; klaim faktual hanya dari dokumen resmi; bila fakta belum ada, struktur disiapkan sebagai **draft editorial** yang jujur (menguraikan peran umum perguruan tinggi tanpa menyebut angka/nama/tahun spesifik kampus).

| Section | Rekomendasi narasi (Phase 3) | Fakta yang tetap menunggu dokumen |
|---|---|---|
| Hero | Headline berbasis identitas terverifikasi: nama resmi + orientasi “Sistem Informasi Akademik” (tagline proyek yang sudah disetujui pengguna). Deskripsi diarahkan sebagai pintu informasi resmi kampus. Hindari slogan superlatif. | Subheadline karakter khas kampus dari dokumen profil |
| Sambutan pimpinan | Struktur sambutan (sapaan, peran SIAKA, ajakan menjelajah profil) disiapkan sebagai draft; nama/foto rektor hanya setelah SK & izin ada | Teks & foto pimpinan riil |
| Overview profil | Paragraf pembuka generik-institusional yang aman (“perguruan tinggi … di Makassar”) lalu blok fakta yang diisi belakangan dari dokumen profil | Sejarah singkat, peran & arah pengembangan resmi |
| Sejarah | **Tidak ditulis dulu** — timeline hanya dari dokumen resmi | Semua tahun/peristiwa |
| Visi, Misi, Tujuan | Layout sudah memisahkan visi (kutipan) dan misi (daftar); teks diisi persis statuta | Teks resmi |
| Statistik | Tetap auto dari DB riil; tampilkan label tanggal pembaruan bila sumbernya manual | Angka & tanggal resmi |
| Fakultas & Prodi | Template deskripsi netral (“… menyelenggarakan pendidikan …”) diisi per entitas dari dokumen fakultas/prodi; akreditasi hanya bila bersumber | Nama resmi, dekan/kaprodi, akreditasi |
| Struktur organisasi | Sudah dinamis; cukup isi data resmi | Periode & pejabat |
| Berita | Kategori resmi diusulkan: Berita Universitas, Kegiatan Akademik, Kemahasiswaan, Penelitian, Pengabdian Masyarakat, Prestasi, Pengumuman (sudah ada). Artikel hanya dari redaksi | Konten berita riil |
| Galeri & Fasilitas | Hanya dokumentasi/inventaris resmi; selama itu kosong, section disembunyikan secara benar oleh desain | Foto & inventaris |
| Penelitian & Pengabdian | Section naratif berbasis program riil; tanpa itu, section tidak dibuat (jangan mengisi dengan kegiatan rekaan) | Program, publikasi, dokumentasi |
| Prestasi | Ditampilkan per item (judul, pihak, tahun, bukti) hanya dari sumber resmi | Daftar prestasi |
| Kontak & Footer | Sudah dinamis; isi dari data resmi | Alamat dsb. |

## 8. Daftar modul CMS yang perlu digunakan atau dikembangkan

**Sudah tersedia — gunakan apa adanya:** Website Settings, Hero Slider, University Profile/History/Vision-Mission (landing pages berkunci), Statistics, Faculties, Study Programs, Organization Structure (4 entitas), News & Articles (2 entitas), Gallery (2 entitas), Facilities, Navigation, Footer, SEO.

**Gap dan rekomendasi (perlu keputusan pada gerbang ini):**

| Gap | Rekomendasi minimal (disarankan) | Alternatif penuh |
|---|---|---|
| Status `needs_verification` belum ada (hanya draft/published/archived) | Tambahkan nilai status tersebut pada 10 model landing (kolom `string(20)` sudah muat, scope publik otomatis mengecualikannya) — perubahan kode kecil, tanpa migration | Tetap draft + label teks pada judul konten |
| Sambutan pimpinan belum ada wadahnya | Kunci landing page baru `sambutan` (CMS sudah mendukung kunci bebas) + section beranda bila disetujui | Modul Leadership khusus |
| Penelitian & Pengabdian belum ada section | Kunci landing page `penelitian-pengabdian` + section beranda dari halaman itu | Modul khusus dengan tabel program/publikasi |
| Prestasi belum ada wadah item | Kategori berita “Prestasi” + sorotan di beranda | Modul Achievements khusus |
| Field bukti kerja konten (`source_reference`, `published_by`, `last_reviewed_at`) belum ada | Cukupkan dulu dengan activity log bawaan model + catatan sumber di isi konten | Migration additive menambah kolom-kolom tersebut (perlu persetujuan terpisah) |
| Route `/tentang-kami` tanpa konten | Buat konten draft `tentang` pada Phase 5 | Arahkan menu ke `/profil` |

## 9. Rencana pengisian database dan seeder (Phase 3–6, setelah approval)

Urutan yang diusulkan, semuanya idempotent dan anti-timpa-admin:

1. **Phase 3 — Content draft:** tulis naskah draft per section sesuai §7 (tanpa fakta karangan) sebagai dokumen kerja, bukan langsung ke DB publik.
2. **Phase 4 — Asset curation:** kurasi tambahan foto stok CC0 hanya untuk ilustrasi suasana yang masih kosong (mis. kelas aktif/diskusi) dengan kredit; foto dokumentasi resmi tetap menunggu universitas.
3. **Phase 5 — CMS population (aman):**
   - Tambahkan status `needs_verification` (10 konstanta model) bila disetujui.
   - Seeder konten baru (`LandingContentSeeder`, terdaftar setelah `LandingPageSeeder`) yang: (a) membuat kunci halaman baru (`tentang`, `sambutan`, `penelitian-pengabdian`) sebagai **draft** bila belum ada; (b) **hanya** memperbarui baris yang isinya masih mengandung penanda placeholder — baris hasil edit admin tidak disentuh; (c) tidak pernah menyetel status published untuk konten baru.
   - Turunkan konten placeholder yang saat ini published (profil, sejarah, visi-misi, hero subtitle, berita selamat datang) menjadi draft/needs-verification melalui seeder yang sama **hanya bila** isinya masih placeholder (deteksi penanda teks “placeholder”/“belum terverifikasi” pada teks resmi wilayah itu), sehingga situs publik tidak lagi menampilkan placeholder sebagai konten final.
   - Tambahkan kategori berita struktural (nama kategori bukan klaim faktual) sebagai data awal non-publik (kategori tidak tampil sendiri tanpa artikel).
   - Statistik: biarkan auto; di production pastikan data induknya riil sebelum band ditampilkan, atau sembunyikan item yang basisnya belum riil.
4. **Phase 6 — Publication:** hanya konten yang cocok dengan dokumen resmi yang ditemukan/diberikan pada §4 yang dinaikkan ke published — idealnya oleh admin melalui CMS (bukan seeder), agar persetujuannya eksplisit dan tercatat di activity log.
5. **Phase 7 — QA:** ulang smoke test + screenshot + cek tidak ada placeholder terpublikasi, semua CTA/link benar, draft tidak bocor, admin tidak berubah.

Seeder dummy ke-3 (`DummyAcademicSeeder`, data “(Dummy)” untuk pengembangan lokal) **tidak diubah maknanya** dan tidak akan pernah dijalankan di production (ia sudah menolak environment production).

## 10. Risiko dan hal yang membutuhkan konfirmasi pihak universitas

| # | Keputusan / data yang dibutuhkan | Dampak bila tidak ada |
|---|---|---|
| D1 | Domain & kanal resmi universitas (situs, email, media sosial) | SEO/kontak tetap generik; tidak dapat menautkan kanal asli |
| D2 | Logo resmi + brand guideline (warna/font) | Monogram tipografi & palet sementara tetap dipakai |
| D3 | Statuta/dokumen profil resmi (sejarah, visi-misi, tujuan) | Halaman profil/sejarah/visi-misi tetap draft — situs tidak menampilkan visi-misi (lebih jujur daripada placeholder) |
| D4 | Daftar fakultas & prodi resmi + dekan/kaprodi + akreditasi | Section akademik hanya berisi data yang sudah terinput; dummy lokal tidak pernah naik ke production |
| D5 | Struktur organisasi + nama/foto pejabat + izin publikasi | Pratinjau pimpinan tetap tersembunyi; org chart hanya jabatan |
| D6 | Statistik resmi per tanggal (mahasiswa/dosen/alumni) atau kepastian data induk riil di production | Band statistik disembunyikan sementara |
| D7 | Alamat, kontak, jam layanan, titik peta | Halaman kontak tetap menampilkan keadaan kosong yang jujur |
| D8 | Inventaris fasilitas + foto dokumentasi resmi | Section fasilitas/galeri tetap kosong-terstruktur |
| D9 | Persetujuan arah §8 (status needs_verification, kunci sambutan/penelitian, kategori prestasi) | Phase 5 berhenti pada konten yang ada |
| D10 | Persetujuan penurunan status placeholder terpublikasi menjadi draft pada Phase 5 | Situs interim tetap menampilkan placeholder (tidak disarankan) |
| D11 | NPSN/kode PDDikti | Verifikasi prodi/akreditasi dari PDDikti tidak dapat dilakukan programatis |
| D12 | Informasi PMB resmi (apakah ada halaman/tautan yang boleh ditautkan) | CTA “penerimaan” tidak dibuat |

**Risiko utama:** mempublikasikan konten karangan akan merusak kredibilitas situs dan sulit ditarik kembali; karena itu seluruh rencana di atas menempatkan `draft/needs_verification` sebagai default dan publikasi sebagai keputusan manusia per item.

---

*Menunggu persetujuan atas rencana ini (terutama D9–D10 dan §8) sebelum Phase 3–7 dilaksanakan.*

## 11. Log implementasi Phase 3–7 (6 Desember 2026, setelah approval)

- **Status baru `needs_verification`** (“Perlu Verifikasi”) ditambahkan pada 10 model landing (kolom `string(20)` yang ada, tanpa migration); scope publik otomatis mengecualikannya.
- **`LandingContentSeeder` baru** (terdaftar setelah `LandingPageSeeder`, idempotent & marker-safe): menurunkan halaman placeholder (`profil`, `sejarah`, `visi-misi`), artikel placeholder, serta periode/jabatan org placeholder ke `needs_verification` **hanya bila** teksnya masih mengandung penanda placeholder; mengganti isi halaman tersebut dengan naskah draft editorial Phase 3 (tanpa fakta tak terverifikasi); membuat kunci baru `tentang`, `sambutan`, `penelitian-pengabdian` sebagai needs-verification; membersihkan subtitle/deskripsi hero & `landing.description`; menambahkan kategori berita struktural (Berita Universitas, Kegiatan Akademik, Kemahasiswaan, Penelitian, Pengabdian kepada Masyarakat, Prestasi).
- **Section baru beranda**: Sambutan Pimpinan dan Penelitian & Pengabdian (masing-masing hanya tampil bila halamannya published) + route publik `/penelitian-dan-pengabdian`.
- **Phase 6 (publication) disengaja tidak mengangkat apa pun ke published** dari seeder: tidak ada dokumen resmi yang tersedia saat ini (Research §2), jadi konten terverifikasi belum ada untuk dipublikasikan. Halaman yang kini needs-verification menjawab 404 pada route halamannya (`/profil`, `/profil/visi-misi`, `/penelitian-dan-pengabdian`, `/tentang-kami`) — perilaku tidak-publikasi yang disengaja, bukan error.
- **QA (Phase 7)**: `LandingPageTest` 11 passed (52 assertions, termasuk test perilaku seeder), suite penuh 113 passed (613 assertions), Pint bersih pada file yang diubah, screenshot desktop/mobile terverifikasi (hero bersih dari teks placeholder; section placeholder tidak lagi tampil).
- **Yang tetap menunggu universitas**: seluruh butir D1–D12 pada §10. Begitu dokumen resmi tersedia, admin menaikkan konten terkait dari Perlu Verifikasi ke Dipublikasi melalui CMS.

## 12. Update Output Awal — Master Prompt UI/UX & Konten (6 Desember 2026)

Ditulis sebelum implementasi penuh sesuai §13 prompt baru. Dokumen detail: `SIAKA_UIUX_AUDIT.md`, `SIAKA_UIUX_WIREFRAME.md`, `SIAKA_DESIGN_SYSTEM.md`, pembaruan `SIAKA_UNIVERSITY_PROFILE_RESEARCH.md` §8.

1. **Ringkasan audit UI/UX & konten** — Fondasi visual sudah jalan (token `--pl-*` navy/emas, komponen `landing.*`, konten needs-verification tersembunyi rapi), tetapi master prompt menetapkan sistem baru: token `--color-*` hijau tua+emas di `design-tokens.css`, heading Plus Jakarta Sans, dan komponen `x-ui.*`. Gap terbesar UI/UX: belum ada badge/alert/image terpusat, mobile nav belum drawer+focus trap, CTA hero menunjuk `/profil` yang sedang 404, belum ada CTA penutup. Gap konten: isi riil universitas belum ada di DB (selain baseline baru §3).
2. **Sumber resmi ditemukan** — Tetap tidak ada sumber primer yang berhasil diakses dari environment ini (domain resmi tidak ter-resolve, search terblokir, PDDikti API ter-obfuscate; percobaan ulang 6 Des 2026: websearch 402, Bing generik). Sumber baseline faktual saat ini adalah **prompt pemilik proyek** (tabel §3 prompt), dicatat sebagai provenance di Research §8. URL yang berhasil diakses hanya untuk konteks pembanding: en.wikipedia.org (UCY, institusi berbeda) dan pddikti.kemdiktisaintek.go.id (SPA, tanpa data terambil).
3. **Fakta terverifikasi** — Nama resmi (pemilik proyek). Ditambah **baseline pemilik proyek** yang diperlakukan terverifikasi dari sisi pemilik: akreditasi institusi Baik Sekali; 5 fakultas; 10 program studi (9 S1 + 1 D3); visi-misi dengan 4 butir misi (redaksi belum diberikan); Rektor Dr. Lukman Daris, S.Pi., M.Si. periode 2025–2029. Verifikasi dokumen primer (SK akreditasi/statuta) tetap direkomendasikan.
4. **Belum tersedia (`NEEDS_VERIFICATION`)** — Nama kelima fakultas & kesepuluh prodi beserta dekan/kaprodi dan akreditasi per prodi; redaksi resmi visi-misi/tujuan/nilai; sejarah & tahun pendirian; mahasiswa aktif & dosen (jumlah); telepon/surel/media sosial resmi; fasilitas; foto kampus/pejabat; teks sambutan rektor; profil keilmuan, kurikulum, prospek karier; berita & prestasi terdokumentasi; info PMB & route-nya. Alamat (Jl. Perintis Kemerdekaan No.7…) dan alumni 3.159 berstatus **perlu konfirmasi** menurut baseline prompt.
5. **Halaman/section kosong + penanganan UI** — Profil/sejarah/visi-misi/tentang/penelitian: needs-verification (404 di route halaman, section beranda sembunyi); galeri/fasilitas/prestasi: sembunyikan; berita: empty-state di halaman daftar; statistik: sembunyikan item kosong; sambutan: nama rektor tampil, teks kosong → pesan segera-publikasi; kontak: alamat (bila dimasukkan) + badge, telepon/surel kosong → teks status. Detail per section di Wireframe §6.
6. **Asset tersedia & dibutuhkan** — Tersedia: 3 ilustrasi stok CC0 (hero ×2, perpustakaan) ber-kredit. Dibutuhkan: logo resmi+favicon, foto kampus/kegiatan resmi, foto rektor/pejabat, foto per fakultas/prodi/fasilitas, `og-image`. Keputusan D-ASSET: pertahankan ilustrasi CC0 ber-kredit sebagai media hero interim **atau** ganti ke gradient+pola sesuai §5.3 prompt baru — diusulkan tetap ilustrasi ber-kredit sampai foto asli ada (sudah terpasang & jujur), kecuali pemilik menghendaki gradient.
7. **Rekomendasi narasi** — Hero: headline identitas + subheadline orientasi (Islam, kewirausahaan, keunggulan sebagai arahan pemilik) + deskripsi portal; CTA pendaftaran diarahkan ke `/kontak` (tidak ada route PMB — jangan tautan mati). Sambutan: sapaan rektor singkat (nama/jabatan dari baseline), teks lengkap DRAFT berlabel. Visi-misi: persis dokumen resmi begitu redaksi diberikan. Fakultas/prodi: deskripsi netral per entitas dari dokumen resmi. Berita: hanya kegiatan terdokumentasi. Detail di UIUX Audit §2 & Wireframe.
8. **Modul CMS** — Sudah ada: settings, hero, landing pages (termasuk kunci baru), statistik, fakultas, prodi, org (4 entitas), berita, galeri, fasilitas, navigasi, footer, SEO, status needs-verification. Gap Fase A (UI, bukan schema): komponen `x-ui.*`, token baru, drawer mobile, badge/alert. Gap Fase B (data): entri orang rektor+appointment, statistik manual (akreditasi, alumni bila terkonfirmasi), 5 fakultas & 10 prodi (setelah nama diberikan), alamat pada settings (dengan badge perlu-konfirmasi di UI kontak).
9. **Rencana database & seeder Fase B** — Perpanjang `LandingContentSeeder` (atau seeder pendamping baru) dengan pola marker-safe yang sama: (a) statistik manual “Akreditasi Institusi = Baik Sekali” (source manual, needs-verification→published hanya setelah Fase A/B approval ini), fakultas/prodi tidak dibuat dari jumlah saja — menunggu nama resmi; (b) orang rektor + appointment pada posisi Rektor (tanpa foto) di periode aktif yang baru (periode placeholder tetap needs-verification/ar sipkan terpisah); (c) alamat ke settings dengan status tampil-berbadge; (d) tidak ada seeder yang mempublikasikan otomatis di luar keputusan gate ini. Seluruhnya `firstOrCreate/update-bila-masih-placeholder`, tidak menimpa editan admin.
10. **Risiko & konfirmasi** — D1–D12 sebelumnya tetap berlaku, ditambah: **D13** redaksi resmi visi-misi & daftar nama fakultas/prodi (tanpa ini Fase B tidak dapat mengisi section wajib §4.3); **D14** keputusan palet hijau+emas & Plus Jakarta Sans (menggantikan navy/Fraunces yang sudah terpasang) dan D-ASSET (ilustrasi CC0 vs gradient); **D15** konfirmasi alamat & angka alumni sebelum tampil; **D16** teks sambutan rektor (atau cukup nama+jabatan+pesan segera-publikasi).

*Gate: presentasi output awal ini menunggu persetujuan sebelum Fase A diimplementasikan; Fase B hanya dimulai setelah Fase A selesai dan disetujui.*

## 13. Log implementasi Fase A (6 Desember 2026, setelah approval)

- **Token system baru** `resources/css/design-tokens.css` (palet hijau tua `#0D2B1F/#1A4D35` + emas `#B8860B`, Plus Jakarta Sans) terhubung sebagai alias `--pl-*` di dalam `.public-landing`; gradient/overlay lama diselaraskan ke rgb hijau tua. Sebuah bug komentar CSS (`*/` di dalam komentar header token memutus blok `:root`) ditemukan lewat screenshot dan diperbaiki.
- **Komponen `x-ui.*` baru**: button (primary/secondary/ghost/outline/accent, sm/md/lg, disabled, loading+spinner), card, badge (success/warning/neutral/verification/accent), section-heading, empty-state, stat-item (state null “—” + badge), breadcrumb, navbar (drawer offcanvas mobile + focus trap bawaan Bootstrap), footer, image (lazy, rasio, fallback gradient/monogram), hero (delegasi slider existing), alert (info/warning/verification).
- **Migrasi pemakaian**: navbar/footer layout memakai `x-ui.navbar/footer`; CTA navbar & footer memakai `x-ui.button`; chip berita/prodi memakai `x-ui.badge`; breadcrumb halaman memakai `x-ui.breadcrumb`; statistik beranda memakai `x-ui.stat-item`; gambar profil fallback memakai `x-ui.image`; section CTA penutup “Siap Bergabung dengan UCM?” ditambahkan (ke `/kontak` dan `/fakultas`).
- **Tidak ada tautan mati**: item navigasi yang rutenya belum published (profil/sejarah/visi-misi/tentang/penelitian) disaring di `LandingPublicService::navigation()`; CTA hero yang menunjuk halaman needs-verification diarahkan ke `/fakultas`; tautan Profil/Visi-Misi di footer hanya tampil bila published (terverifikasi via screenshot & curl: href hero = `/fakultas`, nav tanpa item Profil).
- **Status kontak transparan**: halaman kontak menampilkan `x-ui.alert` verification bila telepon/surel belum terisi.
- **QA**: `LandingUiComponentsTest` baru (3 test) + suite penuh **117 passed (628 assertions)**; build bersih (warning CSS `*/` hilang); screenshot desktop 1440px, mobile 390px, dan drawer mobile terbuka terverifikasi visual (palet hijau+emas, drawer berfungsi, tombol CTA tampil).
- **Fase B belum dimulai** — menunggu Fase A dinyatakan selesai pada gate ini; isi konten riil tetap menunggu dokumen universitas (D13 dst. pada §10/§12).
