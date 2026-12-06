# SIAKA — Panduan Pengguna Singkat

**Tanggal:** 6 Desember 2026  
Panduan ini merangkum alur kerja per role. Label menu mengikuti sidebar aplikasi.

---

## 1. Admin Akademik / Super Admin

1. Lengkapi Master Akademik: jenjang, fakultas, program studi, tahun akademik, semester, kalender, gedung, ruangan, jenis kelas.
2. Tetapkan satu tahun akademik dan satu semester aktif.
3. Kelola SDM & Kurikulum: mahasiswa, dosen, dosen wali, kurikulum, mata kuliah, kurikulum-MK, prasyarat.
4. Buat penawaran kelas, dosen pengampu, dan jadwal di menu Perkuliahan.
5. Periksa registrasi/KRS prodi yang membutuhkan override.
6. Di Hasil Akademik: atur skala nilai, finalisasi/publikasi nilai, hitung/publikasikan KHS, dan buat snapshot transkrip bila perlu.
7. Pantau Laporan dan dashboard ringkasan.

## 2. Admin Fakultas

- Melihat daftar mahasiswa, dosen, kelas, KHS, dan laporan dalam fakultas sendiri.
- Menggunakan filter Program Studi/Status/Tahun Masuk sebelum export laporan.
- Data di luar fakultas tidak tampil.

## 3. Admin Prodi

1. Mengelola kurikulum, mata kuliah, kurikulum-MK, prasyarat, kelas, jadwal, dan dosen wali prodinya.
2. Memeriksa registrasi dan KRS mahasiswa prodi.
3. Melakukan koreksi presensi setelah sesi ditutup dengan catatan koreksi.
4. Memfinalisasi/mempublikasikan/reopen nilai prodi.
5. Menghitung dan mempublikasikan KHS, membuka kembali KRS approved bila salah kelas, dan membuat snapshot transkrip.

## 4. Dosen

1. Buka Input Nilai untuk kelas yang diampu.
2. Buat komponen nilai dan pastikan total bobot aktif tepat 100%.
3. Catat kehadiran pada sesi yang dibuka; sesi harus ditutup setelah perkuliahan.
4. Isi nilai komponen di gradebook, simpan, lalu finalisasikan per kelas/per mahasiswa bila lengkap.
5. Periksa KRS advisee pada Approval KRS dan berikan alasan bila menolak/meminta revisi.
6. Mahasiswa yang dibimbing akan muncul pada KHS/Transkrip yang dapat diakses; nilai mahasiswa hanya terlihat setelah dipublikasikan.

## 5. Mahasiswa

1. Registrasi Semester: buat draft, ajukan, lalu tunggu keputusan. KRS hanya dapat diisi setelah registrasi disetujui.
2. KRS: tambah kelas yang tersedia untuk prodi/semester, periksa total SKS dan bentrok jadwal, lalu ajukan. KRS approved dapat dicetak PDF.
3. Jadwal dan kehadiran dapat dilihat sesuai peserta kelas.
4. Tagihan Mahasiswa: lihat nominal/jatuh tempo, catat pembayaran, unggah bukti bila ada. Status berubah setelah pembayaran diverifikasi.
5. KHS dan Transkrip hanya menampilkan hasil published milik sendiri.
6. Pengumuman tertarget tampil sesuai prodi/angkatan/akun; membuka pengumuman menandainya sudah dibaca.
7. Notifikasi in-app menunjukkan keputusan registrasi/KRS, tagihan, pembayaran, dan publikasi nilai.

## 6. Admin Keuangan

1. Buat Jenis Tagihan dan nominal defaultnya.
2. Buat tagihan manual atau Generate per semester untuk mahasiswa aktif dalam scope.
3. Periksa Pembayaran pending: unduh bukti bila ada, verifikasi atau tolak dengan alasan.
4. Status tagihan berubah otomatis menjadi partial/paid dari pembayaran terverifikasi.
5. Gunakan Laporan Keuangan untuk nominal, total terverifikasi, dan sisa piutang.

## 7. Pimpinan

- Memantau ringkasan dashboard dan laporan dalam scope aksesnya.
- Laporan dapat diekspor Excel untuk rapat/monitoring.

---

## Alur Semester yang Benar

```text
Master & kurikulum
→ SDM
→ Kelas + pengampu + jadwal
→ Registrasi mahasiswa
→ KRS + approval dosen wali
→ Presensi + nilai komponen
→ Finalisasi + publikasi nilai
→ Hitung + publikasi KHS
→ Transkrip/snapshot
```

Tagihan dapat dibuat sebelum atau selama semester berjalan. Bila syarat pembayaran diaktifkan oleh BAAK, registrasi/KRS akan tertahan sampai tagihan semester lunas/dibebaskan.
