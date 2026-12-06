# SIAKA — Wireframe & Information Architecture Landing Page

**Tanggal:** 6 Desember 2026
**Status:** Wireframe Fase A (usulan, menunggu approval gate Phase 2). Mengikuti §4.4 master prompt.
Legenda: `[CMS]` = konten dinamis dari modul CMS · `[VERIFY]` = tampil dengan badge/status verifikasi · `[HIDE]` = section disembunyikan bila kosong · `[EMPTY]` = empty-state bermartabat.

## 1. Information architecture

```text
/ (Beranda)
├─ Hero [CMS slides / fallback ilustrasi ber-kredit]
├─ Statistik [CMS stats]
├─ Sambutan / Pengenalan [CMS page: sambutan + pimpinan org]
├─ Visi & Misi [CMS page: visi-misi]
├─ Fakultas & Program Studi [master data]
├─ Pimpinan (Rektor) [org CMS]            [HIDE bila kosong]
├─ Berita Terbaru [news published]        [EMPTY bila kosong di halaman daftar]
├─ Penelitian & Pengabdian [CMS page]     [HIDE bila kosong]
├─ CTA Penutup → /kontak (bukan tautan mati)
└─ Footer [settings + navigation]

/profil (sub-nav: Profil | Sejarah | Visi & Misi | Struktur Organisasi | Pimpinan | Fakultas & Prodi)
├─ Overview [CMS profil]
├─ Sejarah [CMS sejarah] [VERIFY]
├─ Visi, Misi, Tujuan, Nilai [CMS visi-misi + tujuan bila ada]
├─ Sambutan & Profil Pimpinan [org CMS]
├─ Struktur Organisasi → /struktur-organisasi
└─ Fakultas & Program Studi → /fakultas

/fakultas/{slug}        hero → deskripsi → daftar prodi → pimpinan → berita fakultas → kontak
/program-studi/{slug}   hero → deskripsi/keilmuan → akreditasi → kurikulum → prospek karier → kontak
/berita (+/{slug})      filter kategori → kartu (16:10) → detail artikel
/galeri                 masonry + lightbox [EMPTY bila kosong]
/fasilitas              baris fasilitas [HIDE/EMPTY bila kosong]
/struktur-organisasi    org chart interaktif
/kontak                 kartu kontak [VERIFY untuk yang belum terkonfirmasi]
/penelitian-dan-pengabdian  halaman teks CMS [VERIFY]
/tentang-kami           halaman teks CMS [VERIFY]
```

## 2. Wireframe Beranda (desktop ≥1024)

```text
┌──────────────────────────────────────────────────────────────────────┐
│ NAVBAR sticky: [logo UCM] Nama Universitas   Menu CMS…   [Masuk SIAKA]│
├──────────────────────────────────────────────────────────────────────┤
│ HERO (media foto/gradient, overlay)                                   │
│  eyebrow: UNIVERSITAS COKROAMINOTO MAKASSAR:UCM                       │
│  H1 serif/sans besar (headline identitas)                             │
│  Subheadline orientasi (Islam · kewirausahaan · keunggulan) [VERIFY]  │
│  Deskripsi 1–2 kalimat                                                │
│  [Informasi Pendaftaran → /kontak] [Kenali UCM → /profil]             │
├──────────────────────────────────────────────────────────────────────┤
│ STATISTIK (band hijau tua): 5 Fakultas · 10 Prodi · Baik Sekali · …   │
│  (hanya item terisi; kosong → item disembunyikan)                     │
├──────────────────────────────────────────────────────────────────────┤
│ SAMBUTAN/PENGENALAN   [foto rektor bila ada]                          │
│  Judul · teks sambutan (DRAFT→VERIFY) · Nama & jabatan rektor         │
├──────────────────────────────────────────────────────────────────────┤
│ VISI & MISI (blok hijau tua): visi kutipan besar | misi bernomor      │
├──────────────────────────────────────────────────────────────────────┤
│ FAKULTAS & PROGRAM STUDI  (grid kartu 4:3, badge jenjang/akreditasi)  │
├──────────────────────────────────────────────────────────────────────┤
│ PIMPINAN (Rektor) — kartu nama/jabatan/foto bila data org ada [HIDE]  │
├──────────────────────────────────────────────────────────────────────┤
│ BERITA TERBARU  (fitur 1 besar + 2 kartu)  → Semua Berita             │
├──────────────────────────────────────────────────────────────────────┤
│ PENELITIAN & PENGABDIAN (ringkasan + CTA) [HIDE bila kosong]          │
├──────────────────────────────────────────────────────────────────────┤
│ CTA PENUTUP: “Siap Bergabung dengan UCM?” → Hubungi kami (/kontak)    │
├──────────────────────────────────────────────────────────────────────┤
│ FOOTER: identitas · navigasi · SIAKA · kontak/sosial · copyright      │
└──────────────────────────────────────────────────────────────────────┘
```

Mobile (≤390px): hero ≤70vh dengan 2 CTA terlihat di layar pertama; statistik 2×2; kartu 1 kolom; navbar menjadi drawer (focus trap, tombol ≥44px). Tidak ada overflow horizontal (terverifikasi pada 390px).

## 3. Wireframe Halaman Profil (dengan sub-nav)

```text
┌──────────────────────────────────────────────────────────────────────┐
│ NAVBAR                                                               │
├──────────────────────────────────────────────────────────────────────┤
│ PAGE-HERO: breadcrumb Beranda / Profil · H1 · subjudul                │
│ SUB-NAV (sticky): Profil | Sejarah | Visi & Misi | Struktur | Pimpinan│
├──────────────────────────────────────────────────────────────────────┤
│ 1 Overview            → ringkasan + foto + CTA fakultas               │
│ 2 Sejarah             → kronologi dari dokumen resmi [VERIFY]         │
│ 3 Visi, Misi, Tujuan  → kutipan visi + misi bernomor                  │
│ 4 Sambutan & Pimpinan → nama/jabatan/foto bila tersedia               │
│ 5 Struktur Organisasi → CTA ke /struktur-organisasi                   │
│ 6 Fakultas & Prodi    → CTA ke /fakultas                              │
└──────────────────────────────────────────────────────────────────────┘
```
Catatan: sub-nav menunjuk anchor/route yang ada; sub-halaman yang masih needs-verification tidak ditautkan secara agresif dari beranda (hindari tautan mati — item menu profil saat ini mengarah ke `/profil` yang 404 sampai konten terverifikasi published; pada Fase A CTA diarahkan ke halaman yang hidup).

## 4. Wireframe Fakultas & Program Studi

```text
FAKULTAS                          PROGRAM STUDI
┌──────────────────────────┐      ┌──────────────────────────┐
│ HERO: foto + nama        │      │ HERO: nama + jenjang     │
│ Deskripsi fakultas       │      │ Deskripsi & keilmuan     │
│ Grid program studi:      │      │ Akreditasi [badge]       │
│  kartu prodi (jenjang,   │      │ Kurikulum/bidang keilmuan│
│  badge akreditasi)       │      │ Prospek karier (umum)    │
│ Pimpinan fakultas [VERIFY]│     │ Kontak prodi             │
│ Berita fakultas [EMPTY]  │      └──────────────────────────┘
│ Kontak fakultas          │
└──────────────────────────┘
```

## 5. Wireframe Berita, Kontak, Galeri

```text
BERITA: page-hero → filter kategori → grid kartu (thumb 16:10,
kategori+badge, tanggal, judul, ringkasan, Baca selengkapnya)
        kosong → EMPTY-STATE “Informasi akan segera hadir”
        detail: hero judul → meta → gambar → isi → kembali

KONTAK: page-hero → kartu Alamat [VERIFY-bila-perlu-konfirmasi]
        → Telepon/Surel (kosong → “Informasi kontak sedang dikonfirmasi”)
        → tombol Peta bila maps_url ada → Media Sosial (bila terisi)

GALERI: page-hero → filter → masonry + lightbox
        kosong → EMPTY-STATE; FASILITAS kosong → section disembunyikan
```

## 6. Content-state per section (keputusan desain)

| Section | published | needs_verification | empty |
|---|---|---|---|
| Hero | Normal | — (slide tidak published tidak pernah tampil) | Fallback tipografi + ilustrasi ber-kredit / gradient |
| Statistik | Item tampil | Item disembunyikan | Semua kosong → section sembunyi |
| Visi-Misi / Fakultas-Prodi | Normal | Disembunyikan (404 di halamannya) sampai terverifikasi | — |
| Sambutan Rektor | Nama/jabatan tampil; teks kosong → pesan “Sambutan lengkap akan segera dipublikasikan” | Sembunyi | Sembunyi |
| Berita (beranda) | Fitur + kartu | — | Section sembunyi di beranda; halaman daftar empty-state |
| Fasilitas, Prestasi, Galeri (beranda) | Normal | — | Sembunyi sepenuhnya |
| Kontak | Item terisi tampil | Item baseline-perlu-konfirmasi tampil + badge | Item telepon/surel kosong → teks status |
