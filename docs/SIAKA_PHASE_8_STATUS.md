# SIAKA — Phase 8 Status Report

**Tanggal:** 6 Desember 2026  
**Status:** Hardening dan kesiapan rilis di sisi kode/dokumen selesai. Migrasi data nyata, UAT sign-off, training, dan pengaktifan monitoring produksi tetap memerlukan eksekusi operator di luar repository.  
**Basis:** `docs/SIAKA_IMPLEMENTATION_ROADMAP.md` section 11

---

## 1. Ringkasan

Phase 8 memperkuat sistem yang dibangun pada Phase 1.5–7 dan menyiapkan artefak operasional:

1. Impersonate kini hanya melalui POST, hanya super-admin yang dapat memulai, dan tidak dapat menargetkan super-admin lain. Setiap mulai/stop tetap teraudit.
2. Endpoint login dan registrasi dibatasi throttle 10 percobaan/menit per sumber.
3. Backup database dipusatkan pada `DatabaseBackupService`:
   - SQLite disalin dari file sumber;
   - MySQL memakai `mysqldump` dengan password melalui environment proses (`MYSQL_PWD`), bukan argumen command;
   - file hasil backup berada pada path privat yang diatur `SIAKA_BACKUP_PATH` dengan retensi file terbaru yang dapat dikonfigurasi.
4. Command `siaka:backup-database` dan endpoint web backup memakai service yang sama.
5. Command `siaka:archive-activity-logs` dry-run secara default. Mode `--execute` mengarsipkan log lebih tua dari retensi ke JSONL privat sebelum menghapusnya dari database.
6. Scheduler mendaftarkan backup harian dan arsip audit log bulanan.
7. Migration index pelengkap untuk query hasil akademik, tagihan/pembayaran, pengumuman, notifikasi, peserta, presensi, dan audit log.
8. Default locale aplikasi/fallback/faker diarahkan ke Indonesia.
9. Runbook deployment/operasi dan panduan pengguna per role.
10. Test regresi keamanan dan operasional Phase 8.

Keputusan yang dipakai (disetujui Product Owner, 6 Des 2026):

- Retensi audit log database 730 hari, diarsipkan ke JSONL privat sebelum dihapus.
- Backup harian via scheduler ke path privat/offsite yang diatur environment; uji restore bulanan pada database sementara.
- Locale default Indonesia (`id`/`id_ID`); production mengatur `APP_LOCALE=id`.
- Tidak ada API publik baru pada Phase 8.
- Import tetap partial success dengan error report per baris.

---

## 2. Status Task

| ID | Task | Status | Catatan |
|---|---|---|---|
| P8-01 | Audit IDOR/scope | Selesai di kode | Scope mahasiswa hanya data sendiri, dosen hanya kelas diampu/advisee, admin prodi/fakultas dibatasi unitnya; regresi teruji lintas fase |
| P8-02 | Impersonate hardening | Selesai | POST start/stop, hanya super-admin, target super-admin ditolak, teraudit |
| P8-03 | Rate limit auth | Selesai | Login/registrasi POST: throttle 10/menit |
| P8-04 | Permission review | Selesai di kode | `CheckPermission` fail-closed; aksi khusus Phase 4–7 terpetakan |
| P8-05 | Backup aman | Selesai | Service bersama command + web; password MySQL tidak menjadi argumen proses |
| P8-06 | Retensi audit log | Selesai | Command arsip dry-run default + scheduler bulanan |
| P8-07 | Performance indexes | Selesai | Migration 000044 |
| P8-08 | Eager loading/pagination review | Sebagian | Relasi list utama sudah eager-loaded pada repository; beberapa daftar masih memuat koleksi penuh dan perlu pagination pada volume besar |
| P8-09 | Build aset production | Terverifikasi | `npm.cmd run build` selesai: 1374 modules transformed |
| P8-10 | Deployment runbook | Selesai | `docs/SIAKA_DEPLOYMENT_RUNBOOK.md` |
| P8-11 | Panduan pengguna | Selesai | `docs/SIAKA_USER_GUIDE.md` |
| P8-12 | Migrasi data nyata | Di luar kode | Memerlukan data resmi, mapping, dan rekonsiliasi BAAK |
| P8-13 | UAT sign-off pengguna | Di luar kode | Memerlukan sesi dengan BAAK/dosen/mahasiswa/keuangan |
| P8-14 | Training operator | Di luar kode | Panduan tersedia; sesi training perlu dijadwalkan |
| P8-15 | Monitoring produksi | Siap konfigurasi | `/up` dan `/system/health` tersedia; alert eksternal diatur operator server |
| P8-16 | Restore test produksi | Di luar kode | Prosedur tersedia; bukti restore nyata harus dicatat operator |

---

## 3. Perubahan Teknis

| Area | Perubahan |
|---|---|
| Backup | `DatabaseBackupService`, command `siaka:backup-database`, `SystemController::backup` memakai service bersama, `config/siaka.php`, scheduling harian |
| Audit log | Command `siaka:archive-activity-logs`, scheduling bulanan, retensi 730 hari |
| Impersonate | Route start/stop POST, form POST pada daftar user dan banner, target super-admin ditolak service |
| Auth | Throttle login/registrasi 10/menit |
| Locale | Default `id`/`id_ID` pada `config/app.php` dan `.env.example` |
| Index | Migration `000044` untuk course grades, bills, payments, announcements, notifications, activity logs, participants, attendances |
| Dokumentasi | Deployment runbook dan panduan pengguna |
| Test | `tests/Feature/AcademicPhase8Test.php` |

---

## 4. Bukti Verifikasi

```text
php artisan migrate --force
  DONE  2026_12_06_000044_add_phase8_performance_indexes

php artisan test tests/Feature/AcademicPhase8Test.php
  Tests: 6 passed (36 assertions)

php artisan test
  Tests: 96 passed (526 assertions)

npm.cmd run build
  ✓ 1374 modules transformed
  ✓ built in 2m 49s
```

Test Phase 8 mencakup:

1. Impersonate GET ditolak, admin non-super-admin ditolak, target super-admin ditolak, super-admin dapat mulai/stop melalui POST.
2. Percobaan login ke-11 mendapatkan HTTP 429.
3. Command backup SQLite membuat file pada path privat terkonfigurasi.
4. Endpoint web backup mengunduh backup SQLite bagi super-admin berpermission.
5. Arsip audit log dry-run tidak menghapus; mode execute hanya mengarsipkan/menghapus log kedaluwarsa dan menyimpan log baru.
6. Scheduler memuat command backup dan arsip audit log.

> Angka suite penuh pada laporan ini diperbarui setelah runbook/status selesai; lihat output test terakhir pada sesi pengerjaan bila angka berubah karena penambahan test dokumentasi/di luar fitur.

---

## 5. Risiko yang Tersisa

| Risiko | Dampak | Tindakan lanjutan |
|---|---|---|
| Data resmi belum dimigrasikan | Sistem belum berisi data BAAK nyata | Buat mapping, validasi import, dan rekonsiliasi count/nominal |
| UAT belum ditandatangani | Alur nyata dapat menemukan perbedaan kebijakan/UI | Jalankan skenario pada `SIAKA_USER_GUIDE.md` bersama per role |
| Backup offsite belum dikonfigurasi di server nyata | Kegagalan disk dapat menghilangkan backup lokal | Atur `SIAKA_BACKUP_PATH` ke disk/host terpisah dan buktikan restore |
| Daftar besar masih memuat koleksi penuh | Dashboard/laporan dapat lambat pada volume produksi besar | Tambahkan pagination/count query khusus bila data nyata besar |
| Export laporan synchronous | Export besar dapat timeout | Pindah ke queued export pada kebutuhan volume nyata |
| Monitoring eksternal belum aktif | Kegagalan server tidak otomatis diketahui | Pasang alert untuk `/up`, disk, queue, dan backup harian |
| Retensi arsip di luar database belum diatur organisasi | File JSONL dapat menumpuk | Tetapkan masa simpan arsip di luar aplikasi oleh TI/BAAK |

---

## 6. Exit Criteria Roadmap — Penilaian Jujur

| Kriteria | Penilaian |
|---|---|
| UAT sign-off | **Belum** — checklist dan panduan siap, tanda tangan UAT memerlukan sesi pengguna nyata |
| Tidak ada bug kritis/tinggi terbuka | **Terpenuhi berdasarkan automated test** (seluruh suite hijau); bug dari UAT nyata tetap dapat muncul |
| Backup dan restore terbukti | **Sebagian** — pembuatan backup teruji otomatis; restore produksi harus dibuktikan operator pada infrastruktur nyata |
| Deployment runbook tersedia | **Terpenuhi** — `docs/SIAKA_DEPLOYMENT_RUNBOOK.md` |
| Monitoring aktif | **Siap, belum aktif di production** — endpoint health tersedia; alert eksternal adalah konfigurasi server |

Dengan batasan tersebut, pekerjaan kode untuk Phase 1.5–8 selesai. Langkah berikutnya adalah operasional: isi data resmi, jalankan UAT, buktikan satu siklus backup/restore, aktifkan scheduler/worker/monitoring di server production, lalu tanda tangani kesiapan rilis.
