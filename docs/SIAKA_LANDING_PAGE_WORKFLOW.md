# SIAKA — Landing Page Workflow

**Status:** Phase 1 — rancangan untuk persetujuan

---

## 1. Alur Kerja Umum Konten

```mermaid
flowchart TD
    A[Admin membuat konten] --> B[Draft tersimpan]
    B --> C[Pratinjau internal]
    C --> D{Disetujui untuk tayang?}
    D -- Tidak --> B
    D -- Ya --> E[Publish via service]
    E --> F[Cache publik dinaikkan versinya]
    F --> G[Konten tampil di website]
    G --> H[Unpublish / Archive]
    H --> B
```

Aturan:

1. Konten baru selalu mulai dari `draft`, kecuali alur khusus yang disetujui pada implementasi.
2. Preview admin tidak memakai cache publik dan hanya dapat diakses pengguna berpermission.
3. Publish hanya melalui service/route aksi khusus, bukan sekadar mengubah select status secara bebas pada form CRUD biasa.
4. Publish/unpublish mencatat aktor dan waktu; perubahan juga tercatat pada activity log model.
5. Draft dan archived tidak pernah masuk query publik.

## 2. Alur Landing Page per Bagian

### Hero

1. Admin menambah slide dan mengatur urutan.
2. Slide `published + visible` tampil sesuai urutan.
3. Mengganti gambar lama melalui upload service agar media lama tidak yatim.

### Profil, sejarah, visi-misi

1. Admin memilih halaman singleton berdasarkan `page_key`.
2. Konten diedit dengan Quill.
3. Service menyanitasi HTML, menyimpan draft, lalu publish bila disetujui.

### Statistik

1. Admin memilih sumber `auto` atau `manual` per item.
2. Item auto dibaca dari repository agregat existing.
3. Item manual memakai `manual_value`.
4. Sumber aktif terlihat jelas pada data admin.

### Fakultas dan program studi

1. Data inti tetap dikelola dari master SIAKA existing.
2. CMS hanya mengelola field presentasi publik bila disetujui: slug, gambar, dan website.
3. Halaman publik hanya menampilkan fakultas/prodi aktif dan ber-slug valid.

### Berita dan galeri

1. Admin membuat kategori dan konten draft.
2. Thumbnail/gallery image divalidasi dan disimpan ke disk publik.
3. Publish menetapkan `published_at`.
4. Berita archived/draft tidak masuk daftar, detail, sitemap, atau cache publik baru.

### Navigasi, footer, SEO, kontak

1. Nilai singleton disimpan pada `settings` dan cache `SettingService` dibersihkan oleh service yang ada.
2. Item navigasi berulang memakai tabel navigation dengan parent dan urutan.
3. Perubahan publik menaikkan cache version landing.

## 3. Alur Struktur Organisasi

```mermaid
flowchart TD
    A[Buat periode draft] --> B[Isi posisi dan parent]
    B --> C[Tetapkan pejabat via appointment]
    C --> D[Pratinjau bagan]
    D --> E{Validasi hierarki lolos?}
    E -- Tidak --> B
    E -- Ya --> F[Publish periode]
    F --> G[Nonaktifkan periode published sebelumnya]
    G --> H[Tampil sebagai struktur aktif]
    H --> I[Buat periode baru / copy periode]
    I --> B
```

### Copy periode

1. Admin memilih periode sumber.
2. Service menyalin posisi beserta mapping parent lama → parent baru dalam satu transaksi.
3. Appointment tidak disalin secara default.
4. Periode asal tidak berubah.

### Pindah node

1. Admin memindahkan node pada editor visual atau form parent.
2. Browser mengirim usulan parent.
3. Service memvalidasi satu periode, anti-siklus, dan menghitung ulang level pada subtree yang terdampak.
4. Perubahan disimpan hanya setelah konfirmasi/aksi simpan.

## 4. Alur Cache

1. Publik membaca cache ber-versi.
2. Publish/unpublish/update konten publik menaikkan `landing.cache_version`.
3. Request berikutnya membentuk cache baru dari database.
4. Preview admin melewati cache publik.

## 5. Alur Audit

- Perubahan model CMS memakai `LogsActivity` bila relevan.
- Publish/unpublish/archive/copy periode dicatat sebagai aksi service tambahan bila trait standar belum cukup deskriptif.
- Foto pejabat dan gambar konten mengikuti metadata `media` existing.

## 6. Matriks Status Tampil

| Status | Admin CMS | Preview | Publik |
|---|---|---|---|
| draft | Ya | Ya, bila berpermission | Tidak |
| published | Ya | Ya | Ya, bila visible/jadwal/periode terpenuhi |
| archived | Ya sebagai arsip | Menurut kebutuhan admin | Tidak |
