# SIAKA — Dynamic Organizational Chart Design

**Status:** Phase 1 — rancangan untuk persetujuan  
**Prioritas:** fitur utama CMS landing page

---

## 1. Prinsip

Struktur organisasi **tidak hardcoded**. Admin membangunnya dari data hierarki di database:

- **Periode** menyimpan versi struktur yang berlaku pada rentang waktu tertentu.
- **Posisi/jabatan** adalah slot struktural milik satu periode dan dapat memiliki satu parent opsional.
- **Pejabat** adalah entitas orang yang terpisah dari jabatan.
- **Penugasan (appointment)** menghubungkan pejabat ke posisi pada rentang tanggal tertentu, sehingga histori pergantian pejabat tidak menimpa data lama.

Contoh nama jabatan pada prompt hanya ilustrasi. Struktur resmi harus dimasukkan admin berdasarkan dokumen resmi universitas.

## 2. Model Data

Lihat skema lengkap pada `SIAKA_LANDING_PAGE_DATABASE.md`. Ringkasannya:

```text
organization_periods 1 ──< organization_positions >── 1 organization_people (melalui appointments)
organization_positions: self-referencing parent_id
organization_appointments: position_id + person_id + start_date + end_date + status
```

### Aturan periode

1. Hanya satu periode `published + is_active` yang dipilih sebagai struktur publik aktif.
2. Periode yang sudah published tidak diubah strukturnya secara diam-diam untuk masa lalu; perubahan dilakukan pada periode draft baru atau dengan publish ulang yang teraudit bila memang koreksi.
3. Copy periode menyalin posisi dan relasi parent ke periode baru dalam transaksi. Penugasan pejabat **tidak** disalin otomatis kecuali admin memilih opsi yang disetujui pada implementasi; secara default periode baru mulai kosong agar pejabat ditetapkan secara sadar.
4. Struktur lama tetap dapat dilihat admin sebagai arsip.

### Aturan jabatan

1. `parent_id` harus kosong atau menunjuk posisi pada periode yang sama.
2. Posisi tidak boleh menjadi parent bagi dirinya sendiri atau salah satu descendants-nya.
3. `level` dihitung service dari kedalaman parent (`root = 0/1` sesuai konvensi implementasi yang disetujui).
4. `sort_order` mengatur urutan antar-saudara.
5. Posisi yang memiliki children tidak dapat dihapus; gunakan nonaktifkan/arsipkan agar referensi tidak putus.
6. Posisi yang memiliki histori appointment tidak dapat dihapus fisik bila histori itu masih dibutuhkan; service menolak atau mengarahkan ke arsip.

### Aturan pejabat dan penugasan

1. Satu posisi pada satu waktu hanya boleh memiliki satu appointment published yang berlaku.
2. Satu pejabat boleh memiliki banyak appointment, kecuali kebijakan rangkap jabatan diubah kemudian.
3. Appointment yang akan tampil publik harus berstatus published, aktif pada tanggal acuan, dan posisinya visible.
4. Jabatan tanpa pejabat tetap dapat tampil sebagai node jabatan bila `is_visible = true`.

## 3. Contoh Bagan Illustratif

Struktur berikut **bukan struktur resmi**; hanya menunjukkan bentuk tree yang dihasilkan model parent–child:

```text
Rektor
├── Wakil Rektor Bidang Akademik
│   ├── Fakultas A
│   └── Unit Akademik
├── Wakil Rektor Bidang Umum dan Keuangan
│   ├── Biro Umum
│   └── Biro Keuangan
└── Wakil Rektor Bidang Kemahasiswaan
    ├── Unit Kemahasiswaan
    └── Unit Alumni
```

Admin dapat mengganti nama, menambah/menghapus simpul, memindahkan cabang, dan mengisi pejabat sesuai data resmi.

## 4. Tampilan Publik

Halaman `/struktur-organisasi` menampilkan:

- nama dan rentang periode aktif published;
- tree dari atas ke bawah;
- card per posisi: foto pejabat (bila ada), nama jabatan, nama pejabat, dan periode menjabat bila tersedia;
- connector antar-parent dan children;
- kontrol zoom in/out, fit-to-screen, reset, pan/drag, fullscreen, search jabatan/pejabat, filter level, expand/collapse, dan print;
- tampilan mobile dengan scroll/pan horizontal dan kontrol yang tetap dapat disentuh.

Data pribadi hanya tampil bila admin mengisinya untuk publik (mis. `email_public`).

## 5. Editor Admin

### Mode form

Form memakai pola tabel/form existing:

- kelola periode;
- kelola pejabat;
- kelola posisi: nama, kode, parent, urutan, deskripsi, visibilitas, status;
- tetapkan pejabat melalui appointment: orang, tanggal mulai/selesai, catatan;
- upload foto pejabat/posisi pendukung melalui `FileUploadService`.

### Mode visual

Visual editor membaca tree yang sama dengan publik:

- klik node untuk detail;
- tombol tambah child pada node;
- edit node membuka form yang sama;
- drag node ke node lain mengirim usulan parent baru;
- perubahan hanya disimpan setelah admin menekan simpan dan server memvalidasi anti-siklus;
- urutan saudara diatur melalui tombol naik/turun atau payload urutan yang tervalidasi.

Preview admin dapat menampilkan draft tanpa cache publik.

## 6. Rekomendasi Render dan Interaksi

Tidak ada library org-chart pada `package.json` saat audit. Rekomendasi fase awal:

1. Server mengirim tree terstruktur dari service.
2. Blade merender nested HTML dan konektor CSS/SVG.
3. JavaScript vanilla menangani transform pan/zoom dan pencarian.
4. Print memakai stylesheet khusus.

Keuntungan: tidak ada dependency baru, mudah diuji tanpa browser penuh, dan struktur tetap dapat diakses tanpa JavaScript untuk pencarian dasar.

Export PNG tidak tersedia pada fase awal karena belum ada library capture. Bila export PNG disyaratkan, keputusan dependency `html2canvas` atau library sejenis harus disetujui terpisah.

## 7. Validasi yang Wajib Diuji

- Parent dari periode lain ditolak.
- Parent diri sendiri ditolak.
- Siklus A → B → C → A ditolak saat create/update/move.
- Copy periode mempertahankan parent mapping dan tidak mengubah periode asal.
- Dua appointment published yang tumpang tindih pada posisi yang sama ditolak.
- Posisi beranak tidak dapat dihapus.
- Periode draft tidak tampil publik.
- Periode published lama tidak menjadi struktur aktif setelah periode baru diaktifkan.
- Tree kosong menghasilkan empty state, bukan error.
