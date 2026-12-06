# SIAKA — Product Requirement Document (PRD)

**Produk:** SIAKA (Sistem Informasi Akademik) Universitas Cokroaminoto Makassar
**Versi dokumen:** 0.1 (perencanaan)
**Tanggal:** 6 Desember 2026
**Status:** Draft untuk persetujuan Phase 1
**Basis:** `docs/SIAKA_PROJECT_AUDIT.md`
**Dokumen terkait:** `SIAKA_DATABASE_DESIGN.md`, `SIAKA_WORKFLOW.md`, `SIAKA_ROLE_PERMISSION.md`, `SIAKA_SYSTEM_ARCHITECTURE.md`, `SIAKA_IMPLEMENTATION_ROADMAP.md`, `SIAKA_OPEN_QUESTIONS.md`

---

## 1. Product Overview

### 1.1 Nama produk

**SIAKA — Sistem Informasi Akademik Universitas Cokroaminoto Makassar.**

### 1.2 Tujuan produk

Membangun platform akademik terintegrasi untuk mengelola seluruh aktivitas administrasi dan akademik perguruan tinggi dalam satu sistem, dengan memanfaatkan fondasi Laravel Admin Template yang sudah dimiliki.

SIAKA harus:

- Menjadi sumber data akademik tunggal (single source of truth).
- Mengurangi proses manual dan duplikasi data.
- Menyediakan alur kerja akademik yang terlacak dan dapat diaudit.
- Memberi informasi akademik yang cepat dan akurat kepada mahasiswa, dosen, prodi, fakultas, dan pimpinan.
- Menjaga integritas histori akademik meskipun kurikulum berubah.

### 1.3 Target pengguna

| Pengguna | Kebutuhan utama |
|---|---|
| Administrator sistem | konfigurasi teknis, role, menu, permission, audit, backup |
| Administrator akademik | operasional akademik lintas fakultas/prodi |
| Pimpinan universitas | dashboard dan laporan agregat |
| Admin fakultas | data akademik dalam fakultasnya |
| Admin program studi | kurikulum, penawaran kelas, data prodi |
| Dosen | jadwal, presensi, nilai, bimbingan KRS |
| Mahasiswa | registrasi, KRS, jadwal, presensi, nilai, KHS, transkrip |
| Admin keuangan | tagihan dan status pembayaran akademik |
| Operator akademik (opsional) | input operasional terbatas sesuai penugasan |

Role final dan matriks hak akses ada di `docs/SIAKA_ROLE_PERMISSION.md`. Role existing (`super-admin`, `admin`, `user`, `visitor`) harus dipetakan, bukan dihapus.

### 1.4 Prinsip produk

1. **Satu data, satu sumber.** Data master tidak boleh diduplikasi di banyak tabel.
2. **Histori tidak boleh rusak.** Perubahan kurikulum tidak boleh mengubah KHS/transkrip lama.
3. **Validasi di backend.** Frontend hanya membantu; keputusan akhir di server.
4. **Terlacak.** Aksi akademik penting dicatat di audit log.
5. **Berbasis peran dan konteks.** Hak akses bukan hanya role, tetapi juga fakultas/prodi/kelas/kepemilikan.
6. **Konfigurasi, bukan hardcode.** Batas SKS, bobot nilai, dan konversi huruf harus dapat diatur.

---

## 2. Permasalahan yang Diselesaikan

| Masalah | Dampak saat ini | Solusi SIAKA |
|---|---|---|
| Data akademik tersebar | Rekap lambat, data tidak konsisten | Database akademik terpusat |
| Pengelolaan mahasiswa manual | Kesalahan NIM, status, dan prodi | Master mahasiswa + validasi + import/export |
| KRS manual | Bentrok jadwal, SKS melebihi batas, prasyarat terlewat | KRS digital dengan validasi backend |
| Jadwal tidak terkoordinasi | Dosen/ruangan bentrok | Penawaran kelas + validasi konflik jadwal |
| Presensi manual | Rekap sulit, kehadiran tidak transparan | Sesi presensi + rekap per kelas |
| Nilai tersebar | KHS/transkrip lambat | Komponen nilai + finalisasi + KHS |
| Data dosen tidak terpusat | Riwayat mengajar sulit dilacak | Master dosen + teaching assignment |
| Aktivitas tidak terlacak | Sulit audit | Activity log existing + log workflow |
| Laporan lambat | Pimpinan tidak mendapat informasi cepat | Dashboard + laporan + export |
| Informasi tidak terpusat | Mahasiswa/dosen ketinggalan info | Pengumuman + notifikasi |

---

## 3. Tujuan Sistem (Measurable Goals)

1. Menyediakan master data fakultas, prodi, tahun akademik, semester, ruangan, dan mata kuliah yang konsisten.
2. Memungkinkan pengelolaan mahasiswa dan dosen beserta riwayat akademiknya.
3. Memungkinkan registrasi semester dengan status yang jelas.
4. Memungkinkan pengisian KRS dengan validasi SKS, prasyarat, jadwal, kuota, dan status registrasi.
5. Memungkinkan persetujuan KRS oleh dosen wali/admin prodi.
6. Memungkinkan pengelolaan jadwal tanpa konflik dosen/ruangan/kelas.
7. Memungkinkan presensi per sesi dan rekap kehadiran.
8. Memungkinkan input nilai per komponen, finalisasi, dan publikasi.
9. Menyediakan KHS, IPS, IPK, dan transkrip dari nilai yang sudah final.
10. Menyediakan laporan akademik dengan filter dan export.
11. Menjaga keamanan dan integritas data melalui validasi, policy, transaksi, dan audit.

### 3.1 Metrik keberhasilan (contoh, perlu disepakati)

- Waktu penyusunan KRS turun dari manual menjadi < 15 menit per mahasiswa.
- 100% KRS final memiliki jejak approval.
- 0 bentrok jadwal pada data yang disetujui.
- 100% nilai yang dipublikasikan berasal dari KHS yang sudah final.
- Laporan akademik dapat dihasilkan < 30 detik untuk satu prodi (target awal).
- 100% aksi kritikal tercatat di `activity_logs`.

---

## 4. Ruang Lingkup

### 4.1 In scope

- Dashboard per role.
- Master data akademik.
- Manajemen mahasiswa.
- Manajemen dosen.
- Kurikulum dan mata kuliah.
- Penawaran mata kuliah dan kelas.
- Registrasi akademik.
- KRS dan approval.
- Jadwal perkuliahan.
- Presensi.
- Penilaian.
- KHS dan transkrip.
- Keuangan akademik (informasi tagihan/status pembayaran).
- Pengumuman dan notifikasi.
- Laporan akademik.
- Audit dan keamanan.

### 4.2 Out of scope (untuk fase awal)

- Pembayaran online/payment gateway.
- Integrasi PDDikti.
- Integrasi SSO kampus.
- Integrasi WhatsApp/SMS.
- Aplikasi mobile native.
- Manajemen penerimaan mahasiswa baru secara penuh (pendaftaran, seleksi, ujian masuk).
- Akuntansi keuangan penuh.
- Payroll dosen.
- Perpustakaan, e-learning, dan LMS.
- Tanda tangan digital tersertifikasi.

Integrasi eksternal hanya boleh dibuat setelah API resmi dan kebutuhan dikonfirmasi.

### 4.3 Batasan

- Aplikasi web Laravel, mengikuti template existing.
- Database MySQL.
- Tidak membuat project baru, autentikasi baru, RBAC baru, atau layout baru.
- Tidak menghapus tabel/fitur existing tanpa persetujuan.
- Tidak mengasumsikan kebijakan akademik universitas.
- Tidak menggunakan data dummy sebagai data resmi.

---

## 5. Asumsi dan Dependensi

### 5.1 Asumsi

- Setiap mahasiswa dan dosen dapat memiliki akun `users` (opsional tetapi disarankan).
- Satu mahasiswa memiliki satu prodi aktif pada satu waktu; perpindahan prodi dicatat di histori.
- Satu dosen memiliki satu home base prodi; penugasan mengajar bisa lintas prodi.
- Satu semester memiliki satu tahun akademik.
- Satu kurikulum berlaku untuk satu prodi dan satu tahun kurikulum.
- Nilai final dihitung dari komponen nilai yang bobotnya disepakati.
- KHS/transkrip hanya menampilkan nilai yang sudah final dan dipublikasikan.
- Tagihan dan pembayaran bersifat informasi akademik, bukan sistem akuntansi penuh.

### 5.2 Dependensi

- Database MySQL yang sudah dimigrasikan dan di-seed.
- `npm run build` untuk asset Vite.
- `php artisan storage:link` untuk file upload.
- Queue worker untuk notifikasi/import besar (opsional).
- Konfigurasi akademik yang disepakati (lihat OPEN QUESTIONS).

---

## 6. Kebutuhan Fungsional per Modul

Prioritas menggunakan MoSCoW: **M** = Must, **S** = Should, **C** = Could, **W** = Won't (fase ini).

### 6.1 MODUL 1 — Dashboard

| ID | Requirement | Prioritas | Acceptance criteria |
|---|---|---|---|
| DASH-01 | Dashboard administrator: total mahasiswa, dosen, prodi, fakultas, mata kuliah, status mahasiswa | M | Angka sesuai data; dapat difilter semester/angkatan bila relevan |
| DASH-02 | Statistik mahasiswa per prodi dan angkatan | M | Grafik/tabel menampilkan data agregat yang benar |
| DASH-03 | Informasi semester aktif dan ringkasan aktivitas | M | Semester aktif terbaca dari data; aktivitas dari `activity_logs` |
| DASH-04 | Dashboard dosen: jadwal mengajar, MK diampu, jumlah mahasiswa, status nilai | M | Hanya menampilkan kelas yang diampu dosen login |
| DASH-05 | Dashboard mahasiswa: profil akademik, status registrasi, SKS, IPS/IPK, KRS, jadwal, presensi, nilai | M | Hanya data milik mahasiswa login |
| DASH-06 | Dashboard pimpinan: statistik universitas, kelulusan, rekap akademik | S | Read-only, agregat, dapat difilter |
| DASH-07 | Dashboard admin fakultas/prodi | S | Data terbatas pada fakultas/prodi |

**Catatan:** `DashboardController` existing hardcode `super-admin`/`admin`. Perlu mapping role SIAKA.

### 6.2 MODUL 2 — Master Data Akademik

| ID | Requirement | Prioritas | Acceptance criteria |
|---|---|---|---|
| MD-01 | CRUD fakultas | M | Kode unik, nama wajib, aktif/nonaktif, audit |
| MD-02 | CRUD program studi | M | Terhubung fakultas + jenjang, kode unik |
| MD-03 | CRUD jenjang pendidikan | M | Kode unik (D3/S1/S2/S3) |
| MD-04 | CRUD tahun akademik | M | Kode unik, tanggal mulai/selesai, satu aktif |
| MD-05 | CRUD semester | M | Terhubung tahun akademik, tipe ganjil/genap/antara, tanggal registrasi/KRS |
| MD-06 | CRUD kalender akademik | S | Event per semester, tanggal mulai/selesai |
| MD-07 | CRUD gedung | S | Kode unik, lokasi |
| MD-08 | CRUD ruangan | M | Kapasitas, gedung, kode unik |
| MD-09 | CRUD jenis kelas | S | Reguler/Karyawan/Internasional, kode unik |
| MD-10 | CRUD gelombang penerimaan | C | Terhubung tahun akademik, tanggal |
| MD-11 | Data universitas | M | Menggunakan `settings` group `university`: nama, alamat, kontak, logo, akreditasi |
| MD-12 | Status akademik | M | State machine mahasiswa: aktif, cuti, nonaktif, lulus, putus studi; bukan tabel master bebas |
| MD-13 | Validasi relasi & duplikasi | M | Tidak bisa hapus fakultas yang masih punya prodi; tidak bisa hapus prodi yang masih punya mahasiswa |

### 6.3 MODUL 3 — Manajemen Mahasiswa

| ID | Requirement | Prioritas | Acceptance criteria |
|---|---|---|---|
| STU-01 | CRUD mahasiswa | M | NIM unik; prodi wajib; status valid |
| STU-02 | Detail mahasiswa | M | Menampilkan profil, prodi, status, riwayat akademik |
| STU-03 | Import Excel | S | Template jelas; validasi per baris; error report |
| STU-04 | Export Excel | S | Sesuai filter aktif |
| STU-05 | Pencarian & filter | M | Nama/NIM, fakultas, prodi, angkatan, status |
| STU-06 | Upload foto | S | File divalidasi; path tersimpan; media tercatat |
| STU-07 | Riwayat akademik | S | Perubahan prodi/status tercatat |
| STU-08 | Arsip/hapus | S | Soft delete/arsip; tidak menghapus transaksi terkait |
| STU-09 | Akun login mahasiswa | S | Opsional; role `mahasiswa`; email unik |
| STU-10 | Pembatasan data | M | Admin fakultas/prodi hanya melihat scope-nya; mahasiswa hanya dirinya |

**Data minimum:** NIM, nama, tempat/tanggal lahir, jenis kelamin, alamat, email, telepon, prodi, angkatan, jalur masuk, tanggal masuk, status akademik, foto (opsional).

### 6.4 MODUL 4 — Manajemen Dosen

| ID | Requirement | Prioritas | Acceptance criteria |
|---|---|---|---|
| LEC-01 | CRUD dosen | M | NIDN/NIP opsional unik; prodi wajib |
| LEC-02 | Detail dosen | M | Profil, prodi, jabatan, status, riwayat mengajar |
| LEC-03 | Import/export | S | Sama seperti mahasiswa |
| LEC-04 | Pencarian/filter | M | Nama, NIDN/NIP, prodi, status |
| LEC-05 | Penempatan prodi | M | Home base prodi; penugasan mengajar via class offering |
| LEC-06 | Status dosen | S | Aktif/nonaktif/cuti/tugas belajar |
| LEC-07 | Akun login dosen | S | Opsional; role `dosen` |
| LEC-08 | Riwayat mengajar | S | Dari teaching assignments |

**Data:** NIDN/NIDK (jika ada), NIP (jika ada), nama, email, telepon, prodi, jabatan akademik, status, foto.

### 6.5 MODUL 5 — Manajemen Kurikulum

| ID | Requirement | Prioritas | Acceptance criteria |
|---|---|---|---|
| CUR-01 | CRUD kurikulum | M | Terhubung prodi + tahun kurikulum; kode unik |
| CUR-02 | Aktifkan kurikulum | M | Hanya satu kurikulum aktif per prodi; histori tetap |
| CUR-03 | CRUD mata kuliah | M | Kode unik, SKS, semester rekomendasi, jenis, prodi |
| CUR-04 | Atur mata kuliah dalam kurikulum | M | Semester, wajib/pilihan; tidak duplikat |
| CUR-05 | Prasyarat mata kuliah | M | Relasi many-to-many; tidak boleh self-reference/cycle |
| CUR-06 | Perubahan kurikulum tidak merusak histori | M | KRS/nilai lama tetap memakai snapshot |
| CUR-07 | Status aktif mata kuliah | M | Nonaktif tidak ditawarkan |
| CUR-08 | Validasi SKS | M | SKS > 0; total SKS kelulusan per prodi |

**Data mata kuliah:** kode, nama, SKS, semester rekomendasi, jenis (wajib/pilihan), prodi, kurikulum, deskripsi, status aktif.

### 6.6 MODUL 6 — Penawaran Mata Kuliah dan Kelas

| ID | Requirement | Prioritas | Acceptance criteria |
|---|---|---|---|
| OFF-01 | CRUD penawaran mata kuliah | M | Terhubung semester, kurikulum, prodi, mata kuliah |
| OFF-02 | Kelas paralel | M | Kode kelas unik per penawaran |
| OFF-03 | Dosen pengampu | M | Bisa lebih dari satu dosen; role utama/anggota |
| OFF-04 | Kuota mahasiswa | M | Tidak boleh melebihi kapasitas ruangan |
| OFF-05 | Ruangan | M | Terhubung master ruangan |
| OFF-06 | Jadwal | M | Hari, jam mulai/selesai; validasi konflik |
| OFF-07 | Daftar peserta | M | Dari KRS approved/class participants |
| OFF-08 | Validasi konflik | M | Dosen, ruangan, kelas tidak bentrok; validasi backend |
| OFF-09 | Validasi kurikulum | M | Mata kuliah harus ada di kurikulum prodi |
| OFF-10 | Buka/tutup penawaran | S | Status aktif per semester |

### 6.7 MODUL 7 — Registrasi Akademik

| ID | Requirement | Prioritas | Acceptance criteria |
|---|---|---|---|
| REG-01 | Registrasi semester mahasiswa | M | Satu registrasi per mahasiswa/semester |
| REG-02 | Verifikasi status mahasiswa | M | Hanya status aktif/cuti sesuai aturan |
| REG-03 | Aktivasi semester | M | Status approved/verified membuka KRS |
| REG-04 | Pengelolaan cuti/nonaktif | S | Perubahan status tercatat + audit |
| REG-05 | Riwayat registrasi | M | Dapat dilihat mahasiswa/admin |
| REG-06 | Validasi persyaratan | M | Persyaratan dapat dikonfigurasi (mis. pembayaran) |
| REG-07 | Status workflow | M | draft → submitted → verified/approved/rejected |

**Aturan:** mahasiswa tidak otomatis bisa KRS; harus punya registrasi yang memenuhi syarat.

### 6.8 MODUL 8 — KRS

| ID | Requirement | Prioritas | Acceptance criteria |
|---|---|---|---|
| KRS-01 | Tampilkan penawaran sesuai prodi/semester | M | Hanya kelas yang dibuka |
| KRS-02 | Pilih kelas | M | Simpan draft; total SKS dihitung |
| KRS-03 | Validasi batas SKS | M | Batas dari konfigurasi, bukan hardcode |
| KRS-04 | Validasi prasyarat | M | Prasyarat harus lulus/sesuai aturan |
| KRS-05 | Validasi MK sudah lulus | M | Tidak boleh mengambil MK yang sudah lulus (kecuali perbaikan nilai sesuai kebijakan) |
| KRS-06 | Validasi jadwal bentrok | M | Antar kelas yang dipilih |
| KRS-07 | Validasi kuota | M | Tidak melebihi kapasitas |
| KRS-08 | Draft/submit | M | Status draft → submitted |
| KRS-09 | Approval dosen wali | M | Approve/reject dengan catatan |
| KRS-10 | Revisi | M | Revisi setelah reject/revised; histori tersimpan |
| KRS-11 | Cetak KRS | S | PDF resmi dari data approved |
| KRS-12 | Histori perubahan | M | Tercatat di `study_plan_histories` + activity log |
| KRS-13 | Validasi registrasi | M | Hanya mahasiswa dengan registrasi valid |

**Status:** `draft`, `submitted`, `approved`, `rejected`, `revised` (dapat disesuaikan).

### 6.9 MODUL 9 — Jadwal Perkuliahan

| ID | Requirement | Prioritas | Acceptance criteria |
|---|---|---|---|
| SCH-01 | Jadwal per mahasiswa | M | Dari KRS approved |
| SCH-02 | Jadwal per dosen | M | Dari teaching assignments |
| SCH-03 | Jadwal per kelas | M | Dari class offering |
| SCH-04 | Jadwal per prodi | M | Filter prodi/semester |
| SCH-05 | Kalender perkuliahan | S | Tampilan kalender |
| SCH-06 | Filter semester/hari/ruangan | M | Kombinasi filter |
| SCH-07 | Validasi konflik | M | Backend menolak bentrok dosen/ruangan/kelas |

### 6.10 MODUL 10 — Presensi

| ID | Requirement | Prioritas | Acceptance criteria |
|---|---|---|---|
| ATT-01 | Buat sesi perkuliahan | M | Meeting no unik per kelas |
| ATT-02 | Input presensi | M | Hadir/izin/sakit/alpa per mahasiswa |
| ATT-03 | Rekap presensi | M | Per sesi, per kelas, per mahasiswa |
| ATT-04 | Persentase kehadiran | M | Dihitung dari sesi yang ada |
| ATT-05 | Cetak laporan | S | PDF per kelas/mahasiswa |
| ATT-06 | Koreksi presensi | S | Hanya role berwenang; tercatat audit |
| ATT-07 | Akses mahasiswa | M | Hanya presensi sendiri |
| ATT-08 | Akses dosen | M | Hanya kelas yang diampu |

### 6.11 MODUL 11 — Penilaian

| ID | Requirement | Prioritas | Acceptance criteria |
|---|---|---|---|
| ASM-01 | Komponen nilai | M | Tugas/kuis/UTS/UAS/praktikum, bobot dapat diatur |
| ASM-02 | Input nilai komponen | M | Dosen hanya kelasnya |
| ASM-03 | Hitung nilai akhir | M | Berdasarkan bobot; validasi total bobot |
| ASM-04 | Konversi nilai huruf | M | Dari `grade_scales`, bukan hardcode |
| ASM-05 | Validasi nilai | M | 0–100 (atau skala yang disepakati) |
| ASM-06 | Publikasi nilai | M | Hanya setelah finalisasi |
| ASM-07 | Finalisasi | M | Lock; perubahan setelah final butuh izin khusus |
| ASM-08 | Buka kembali nilai | S | Otorisasi khusus + audit |
| ASM-09 | Histori perubahan | M | Activity log + status finalisasi |
| ASM-10 | KHS | M | Dari nilai final, bukan draft |

### 6.12 MODUL 12 — KHS dan Transkrip

| ID | Requirement | Prioritas | Acceptance criteria |
|---|---|---|---|
| RES-01 | KHS per semester | M | MK, SKS, nilai angka/huruf, bobot, mutu |
| RES-02 | IPS | M | Dihitung dari KHS semester |
| RES-03 | IPK | M | Kumulatif dari semua nilai final |
| RES-04 | Transkrip | M | Seluruh riwayat MK, total SKS, IPK |
| RES-05 | MK diulang | S | Tampilkan riwayat perbaikan |
| RES-06 | Status kelulusan | S | Berdasarkan aturan prodi |
| RES-07 | Cetak PDF | M | KHS dan transkrip |
| RES-08 | Hanya nilai final | M | Tidak menampilkan draft |

### 6.13 MODUL 13 — Keuangan dan Status Pembayaran

| ID | Requirement | Prioritas | Acceptance criteria |
|---|---|---|---|
| FIN-01 | Jenis tagihan | S | Kode, nama, nominal default |
| FIN-02 | Tagihan mahasiswa | S | Per mahasiswa/semester/jenis |
| FIN-03 | Riwayat pembayaran | S | Nominal, tanggal, metode, referensi |
| FIN-04 | Status pembayaran | S | unpaid/partial/paid/waived |
| FIN-05 | Verifikasi pembayaran | S | Admin keuangan; audit |
| FIN-06 | Rekapitulasi | S | Filter semester/prodi/status |
| FIN-07 | Integrasi payment gateway | W | Hanya setelah spesifikasi |
| FIN-08 | Pemisahan status vs transaksi | M | Status tagihan tidak sama dengan transaksi pembayaran |

### 6.14 MODUL 14 — Pengumuman dan Informasi

| ID | Requirement | Prioritas | Acceptance criteria |
|---|---|---|---|
| ANN-01 | CRUD pengumuman | M | Judul, isi, jadwal tayang, aktif |
| ANN-02 | Target penerima | M | Role/fakultas/prodi/angkatan/user |
| ANN-03 | Pengumuman universitas/fakultas/prodi | M | Scope target |
| ANN-04 | Notifikasi mahasiswa/dosen | S | In-app/database notification |
| ANN-05 | Status baca | C | Tandai sudah dibaca |
| ANN-06 | Filter dan pencarian | S | Berdasarkan target/tanggal |

### 6.15 MODUL 15 — Laporan Akademik

| ID | Requirement | Prioritas | Acceptance criteria |
|---|---|---|---|
| REP-01 | Laporan mahasiswa | M | Filter fakultas/prodi/angkatan/status |
| REP-02 | Laporan dosen | M | Filter prodi/status |
| REP-03 | Laporan fakultas/prodi | M | Agregat |
| REP-04 | Laporan mahasiswa aktif/nonaktif/cuti | M | Status terkini |
| REP-05 | Rekap KRS | M | Per semester/prodi |
| REP-06 | Rekap presensi | M | Per kelas/mahasiswa |
| REP-07 | Rekap nilai | M | Per kelas/prodi |
| REP-08 | IPS/IPK | M | Per mahasiswa/prodi |
| REP-09 | Transkrip | M | PDF |
| REP-10 | Kelulusan | S | Berdasarkan aturan prodi |
| REP-11 | Statistik akademik | S | Dashboard/export |
| REP-12 | Export Excel/PDF | M | Sesuai filter dan hak akses |

**Aturan:** laporan wajib menerapkan scope data; jangan hanya menyembunyikan tombol.

---

## 7. Business Rules Utama

### 7.1 Registrasi dan KRS

1. KRS hanya dapat diisi jika:
   - mahasiswa berstatus aktif (atau cuti sesuai kebijakan),
   - registrasi semester sudah memenuhi syarat,
   - semester berada dalam periode KRS,
   - kurikulum aktif tersedia.
2. Batas SKS diambil dari konfigurasi akademik, dapat berbasis IPS semester sebelumnya.
3. Prasyarat dicek terhadap nilai final (lulus), bukan nilai draft.
4. Mata kuliah yang sudah lulus tidak boleh diambil lagi, kecuali kebijakan perbaikan nilai mengizinkan.
5. Jadwal bentrok dicek terhadap seluruh kelas yang dipilih.
6. Kuota kelas dicek saat submit dan saat approval; jika penuh, KRS ditolak/revisi.
7. Perubahan KRS setelah submit harus melalui revisi dan tercatat.
8. KRS approved menghasilkan `class_participants`.

### 7.2 Presensi

1. Presensi hanya untuk mahasiswa yang terdaftar di kelas.
2. Dosen hanya dapat mengelola sesi/kelas yang diampu.
3. Koreksi presensi harus dicatat (siapa, kapan, alasan).
4. Persentase kehadiran dihitung dari sesi yang sudah dilaksanakan.
5. Mahasiswa hanya melihat presensi sendiri.

### 7.3 Penilaian

1. Bobot komponen per kelas harus 100% (atau aturan yang disepakati).
2. Nilai akhir dihitung dari komponen aktif.
3. Konversi huruf memakai `grade_scales`.
4. Nilai final harus difinalisasi sebelum dipublikasikan.
5. Nilai yang sudah final tidak dapat diubah tanpa izin `grades.reopen` dan audit.
6. KHS/transkrip hanya memakai nilai final yang dipublikasikan.

### 7.4 Keuangan

1. Status tagihan (`unpaid`, `partial`, `paid`, `waived`) terpisah dari transaksi pembayaran.
2. Verifikasi pembayaran oleh admin keuangan.
3. Jika modul keuangan diaktifkan sebagai syarat KRS, aturannya harus dikonfigurasi, bukan hardcode.
4. Payment gateway tidak termasuk fase awal.

### 7.5 Data dan Audit

1. NIM unik.
2. NIDN/NIP unik jika diisi.
3. Kode fakultas/prodi/mata kuliah/ruangan unik.
4. Perubahan master yang sudah dipakai transaksi tidak boleh menghapus histori.
5. Aksi approve/reject/finalize/publish/reopen/verify/correct dicatat di activity log.
6. Soft delete/arsip untuk master; transaksi memakai status, bukan delete fisik.

---

## 8. Non-Functional Requirements

### 8.1 Keamanan

- Autentikasi session existing.
- RBAC existing + policy data scope.
- CSRF untuk semua form web.
- Validasi server-side di FormRequest + service.
- Mass assignment protection.
- XSS prevention (Blade escaping).
- SQL injection prevention (Eloquent/query builder).
- Secure file upload (mime, size, ekstensi, path).
- Audit trail untuk aksi kritikal.
- Rate limit untuk login/API (perlu ditambahkan).
- Jangan menampilkan data mahasiswa lain ke mahasiswa.

### 8.2 Performa

- Pagination server-side untuk data besar.
- Index pada kolom filter/join.
- Eager loading untuk relasi yang sering dipakai.
- Cache untuk master reference yang jarang berubah (dengan invalidasi).
- Queue untuk import/export/notifikasi besar.
- Target awal: halaman index < 2 detik untuk 10.000 mahasiswa (dengan pagination).

### 8.3 Usability

- Bahasa Indonesia untuk label dan pesan.
- Konsisten dengan template Sneat.
- Form validation jelas.
- Empty state, loading state, confirmation, feedback success/error.
- Responsif.
- Aksesibilitas dasar (label, focus, kontras).

### 8.4 Reliabilitas dan Integritas

- Transaksi database untuk KRS, registrasi, nilai, presensi.
- Unique constraint untuk data kunci.
- Foreign key untuk integritas.
- Backup database berkala.
- Audit log tidak boleh hilang saat user dihapus (`nullOnDelete`).

### 8.5 Maintainability

- Service-repository.
- FormRequest.
- Test Pest untuk aturan bisnis.
- Dokumentasi modul.
- Tidak ada business logic di controller/Blade.
- Penamaan konsisten.

### 8.6 Compliance dan Privasi

- Data pribadi mahasiswa/dosen dilindungi.
- Akses berdasarkan kebutuhan (least privilege).
- Audit akses/Perubahan.
- Retensi data sesuai kebijakan universitas (OPEN QUESTION).

---

## 9. Kebutuhan Data (Ringkasan)

Tabel baru utama (detail di `SIAKA_DATABASE_DESIGN.md`):

- Organisasi: `faculties`, `study_programs`, `academic_levels`
- Periode: `academic_years`, `semesters`, `academic_calendars`, `admission_waves`
- SDM: `lecturers`
- Mahasiswa: `students`, `student_academic_histories`, `student_registrations`, `student_academic_advisors`
- Kurikulum: `curriculums`, `courses`, `curriculum_courses`, `course_prerequisites`
- Kelas: `buildings`, `rooms`, `class_types`, `class_offerings`, `teaching_assignments`, `class_participants`, `schedules`
- Aktivitas: `study_plan_cards`, `study_plan_details`, `study_plan_histories`, `attendance_sessions`, `attendances`
- Penilaian: `assessment_components`, `student_assessments`, `course_grades`, `grade_scales`
- Hasil: `semester_results`, `transcript_snapshots` (opsional)
- Keuangan: `billing_types`, `student_bills`, `payment_records`
- Informasi: `announcements`, `announcement_targets`, `announcement_reads`, `notifications` (opsional)
- Konfigurasi: `settings` group `academic`/`university`, kolom scope di `users`

Tabel existing yang dipakai kembali: `users`, `roles`, `menus`, `role_menu`, `media`, `activity_logs`, `settings`, `personal_access_tokens`.

---

## 10. Integrasi

| Integrasi | Status | Catatan |
|---|---|---|
| PDDikti | Future | Butuh API/spesifikasi resmi |
| SSO kampus | Future | Butuh identitas/API |
| Payment gateway | Future | Butuh spesifikasi keuangan |
| WhatsApp/SMS | Future | Butuh provider |
| Sistem keuangan | Future | Batas integrasi: status tagihan/pembayaran |
| Excel/PDF | In scope | Maatwebsite Excel + DomPDF |
| API eksternal | Optional | Sanctum + Swagger |

---

## 11. Role dan Hak Akses (Ringkasan)

| Role | Fokus | Data scope |
|---|---|---|
| `super-admin` | teknis, RBAC, seluruh modul | semua |
| `admin-akademik` | operasional akademik | semua akademik |
| `pimpinan` | dashboard/laporan | semua read-only |
| `admin-fakultas` | akademik fakultas | fakultas sendiri |
| `admin-prodi` | akademik prodi | prodi sendiri |
| `dosen` | kelas yang diampu, bimbingan | kelas/advisee sendiri |
| `mahasiswa` | layanan mandiri | dirinya sendiri |
| `admin-keuangan` | tagihan/pembayaran | semua keuangan |
| `operator-akademik` (opsional) | input terbatas | sesuai penugasan |

Matriks lengkap: `docs/SIAKA_ROLE_PERMISSION.md`.

---

## 12. Alur Bisnis Utama

1. Setup universitas/fakultas/prodi/tahun akademik/semester.
2. Pencatatan mahasiswa dan dosen.
3. Penyusunan kurikulum dan mata kuliah.
4. Penawaran kelas dan jadwal.
5. Registrasi semester mahasiswa.
6. Pengisian dan approval KRS.
7. Pelaksanaan perkuliahan dan presensi.
8. Input dan finalisasi nilai.
9. Penerbitan KHS/transkrip.
10. Pelaporan akademik.

Diagram lengkap: `docs/SIAKA_WORKFLOW.md`.

---

## 13. Rencana Rilis Bertahap

| Fase | Fokus | Output utama |
|---|---|---|
| Phase 0 | Audit | `SIAKA_PROJECT_AUDIT.md` |
| Phase 1 | PRD & desain | PRD, DB design, workflow, role/permission, architecture, roadmap, open questions |
| Phase 1.5 | Foundation hardening | migration/build/storage, RBAC index, data scope, academic settings |
| Phase 2 | Foundation akademik | fakultas, prodi, tahun, semester, kalender, ruangan |
| Phase 3 | Data master | mahasiswa, dosen, kurikulum, mata kuliah |
| Phase 4 | Operasional | penawaran kelas, jadwal, registrasi, KRS |
| Phase 5 | Perkuliahan | presensi, penilaian |
| Phase 6 | Hasil akademik | KHS, IPS/IPK, transkrip |
| Phase 7 | Pendukung | keuangan, pengumuman, laporan, export |
| Phase 8 | Finalisasi | testing, security, performance, deployment |

Detail: `docs/SIAKA_IMPLEMENTATION_ROADMAP.md`.

---

## 14. Risiko Produk

| Risiko | Dampak | Mitigasi |
|---|---|---|
| Kebijakan akademik belum disepakati | Implementasi salah, rework | Selesaikan OPEN QUESTIONS sebelum Phase 4 |
| Data lama tidak bersih | Migrasi/import gagal | Profiling data, validasi, staging import |
| Kurikulum berubah | Histori KRS/nilai rusak | Snapshot SKS/kode/nama di hasil |
| Beban data besar | Halaman lambat | Pagination, index, queue, cache |
| Akses data bocor | Risiko privasi | Policy + query scope + test |
| Konflik jadwal tidak terdeteksi | Jadwal tidak valid | Validasi backend + test |
| Nilai diubah setelah final | Sengketa akademik | Finalisasi + izin reopen + audit |
| Integrasi eksternal dipaksakan | Scope creep | Pisahkan sebagai future |
| Role terlalu banyak | Kebingungan | Mulai 8 role, evaluasi |
| Tidak ada backup | Kehilangan data | Backup rutin + uji restore |

---

## 15. Open Questions

Daftar lengkap dan prioritas ada di `docs/SIAKA_OPEN_QUESTIONS.md`. Yang paling berdampak:

1. Batas SKS default dan berdasarkan IPS.
2. Skala nilai dan bobot komponen.
3. Alur approval KRS (dosen wali, admin prodi, atau keduanya).
4. Persyaratan registrasi (status, pembayaran, administrasi).
5. Apakah mahasiswa/dosen otomatis memiliki akun `users`.
6. Format NIM/NIDN/NIP.
7. Kode mata kuliah global atau per prodi.
8. Kebijakan nilai ulang/perbaikan.
9. Scope data admin fakultas/prodi.
10. Status akademik yang diizinkan.

---

## 16. Definisi Selesai (Definition of Done) untuk Setiap Modul

Sebuah modul dianggap selesai jika:

- Migration + model + relasi + seeder/factory tersedia.
- Contract + repository + service + controller + FormRequest tersedia.
- Binding repository terdaftar.
- Route + menu + permission terdaftar.
- Blade index/create/edit/show (jika relevan) tersedia dan konsisten template.
- Validasi backend lengkap.
- Data scope/ownership diterapkan.
- Audit trail terpasang untuk model penting.
- Feature test lulus (termasuk authorization dan validasi).
- `vendor\bin\pint` bersih.
- Dokumentasi singkat modul diperbarui.
- Tidak ada error Vite manifest saat test (gunakan `withoutVite()` atau build asset).
