# SIAKA — Phase 7 Status Report

**Tanggal:** 6 Desember 2026
**Status:** Selesai untuk keuangan manual, pengumuman, laporan/export, dashboard ringkasan, dan notifikasi in-app; payment gateway dan notifikasi eksternal tetap di luar scope.
**Basis:** `docs/SIAKA_IMPLEMENTATION_ROADMAP.md` section 10

---

## 1. Ringkasan

Phase 7 melengkapi modul pendukung agar sistem dapat dipakai operasional tanpa payment gateway:

1. Tujuh tabel baru: `billing_types`, `student_bills`, `payment_records`, `announcements`, `announcement_targets`, `announcement_reads`, dan `notifications`.
2. CRUD jenis tagihan dan tagihan mahasiswa.
3. Generate tagihan per semester untuk mahasiswa aktif dalam scope yang dipilih, tanpa menduplikasi tagihan yang sudah ada.
4. Pencatatan pembayaran manual oleh mahasiswa/admin dengan bukti opsional di storage lokal privat.
5. Verifikasi/penolakan pembayaran oleh admin keuangan/akademik; status tagihan dihitung ulang dari pembayaran terverifikasi (`unpaid`/`partial`/`paid`/`waived`).
6. Syarat keuangan yang dapat dikonfigurasi: `academic.registration_requires_payment` default `0` (tidak memblokir). Bila diaktifkan, tagihan semester unpaid/partial memblokir registrasi dan pengisian KRS.
7. Pengumuman bertarget `all`/`role`/`faculty`/`study_program`/`cohort`/`user` dengan jadwal tayang, status aktif, dan pencatatan dibaca.
8. Notifikasi in-app/database untuk pengumuman baru, tagihan, verifikasi/penolakan pembayaran, keputusan registrasi, keputusan KRS, dan publikasi nilai.
9. Laporan mahasiswa, dosen, akademik, dan keuangan mengikuti scope akademik serta dapat diekspor ke Excel.
10. Ringkasan SIAKA pada dashboard sesuai scope role: mahasiswa, dosen, KRS menunggu, tagihan aktif, pengumuman terlihat, dan notifikasi belum dibaca.
11. Menu Keuangan, Informasi, dan Laporan.

Keputusan yang dipakai (disetujui Product Owner, 6 Des 2026):

- Keuangan manual masuk scope; payment gateway tetap out of scope.
- Tagihan dibuat manual atau di-generate per semester.
- Bukti pembayaran privat dan hanya dapat diunduh melalui route berotorisasi.
- Syarat pembayaran untuk registrasi/KRS dapat dikonfigurasi, default tidak memblokir.
- Notifikasi awal hanya in-app/database; email/WhatsApp/SMS ditunda.

---

## 2. Status Task

| ID | Task | Status | Catatan |
|---|---|---|---|
| P7-01 | Migration 7 tabel Phase 7 | Selesai | Nama constraint target pengumuman dipersingkat agar aman di MySQL |
| P7-02 | Model dan relasi keuangan/pengumuman | Selesai | Bukti pembayaran memakai `proof_path` pada disk `local` |
| P7-03 | Contract, repository, service | Selesai | `AcademicScope.roleSlug` ditambahkan agar admin keuangan memiliki scope keuangan penuh |
| P7-04 | Jenis tagihan | Selesai | CRUD; tidak dapat dihapus bila sudah dipakai tagihan |
| P7-05 | Tagihan mahasiswa manual | Selesai | Nominal kosong memakai default jenis tagihan |
| P7-06 | Generate tagihan semester | Selesai | Hanya mahasiswa aktif; melewati tagihan yang sudah ada |
| P7-07 | Pembayaran + bukti privat | Selesai | Bukti opsional PDF/JPG/PNG maks 2 MB; download berotorisasi |
| P7-08 | Verifikasi/penolakan pembayaran | Selesai | Penolakan wajib alasan; status tagihan dihitung ulang |
| P7-09 | Syarat keuangan registrasi/KRS | Selesai | Setting default `0`; bila `1`, unpaid/partial memblokir |
| P7-10 | Pengumuman bertarget | Selesai | Target divalidasi service; jadwal dan status aktif dihormati |
| P7-11 | Status baca pengumuman | Selesai | Dibaca tercatat saat pengumuman dibuka |
| P7-12 | Notifikasi in-app | Selesai | Database notification + halaman tandai dibaca/semua |
| P7-13 | Laporan + export Excel | Selesai | Mahasiswa, dosen, akademik, keuangan mengikuti scope |
| P7-14 | Dashboard ringkasan SIAKA | Selesai | Dipakai dashboard admin dan user |
| P7-15 | Menu, permission, setting | Selesai | Parent Keuangan/Informasi/Laporan |
| P7-16 | Test fitur Phase 7 | Selesai | 9 test baru di `AcademicPhase7Test` |

---

## 3. Skema yang Dibuat

| Tabel | Kolom penting | Constraint |
|---|---|---|
| `billing_types` | `code`, `name`, `default_amount`, `is_active` | `code` unik |
| `student_bills` | `student_id`, `semester_id`, `billing_type_id`, `amount`, `due_date`, `status`, `description` | Unik `(student_id, semester_id, billing_type_id)` |
| `payment_records` | `student_bill_id`, `amount`, `paid_at`, `method`, `reference_no`, `proof_path`, `status`, `verified_by`, `verified_at`, `notes` | `reference_no` unik nullable |
| `announcements` | `title`, `slug`, `content`, `audience_scope`, `publish_start`, `publish_end`, `is_active`, `created_by`, soft delete | `slug` unik |
| `announcement_targets` | `announcement_id`, `target_type`, `target_id` | Unik `(announcement_id, target_type, target_id)` dengan nama `announcement_targets_unique_target` |
| `announcement_reads` | `announcement_id`, `user_id`, `read_at` | Unik `(announcement_id, user_id)` |
| `notifications` | UUID, `type`, `notifiable_type/id`, `data`, `read_at` | Standar Laravel database notification |

---

## 4. Aturan Bisnis yang Diterapkan

### Keuangan

1. Tagihan hanya dapat dibuat untuk kombinasi mahasiswa/semester/jenis tagihan satu kali.
2. Generate per semester hanya membuat tagihan untuk mahasiswa berstatus `active` dalam scope yang dipilih; tagihan yang sudah ada dilewati.
3. Nominal tagihan kosong memakai `billing_types.default_amount`.
4. Pembayaran tidak boleh melebihi sisa tagihan berdasarkan pembayaran yang sudah terverifikasi. Status awal pembayaran selalu `pending`.
5. Bukti pembayaran disimpan pada disk `local` (privat) dan hanya dapat diunduh oleh admin keuangan/akademik/super-admin/admin atau mahasiswa pemilik tagihan.
6. Verifikasi hanya admin keuangan/akademik dari `pending`; penolakan wajib alasan. Setelah verifikasi/penolakan, status tagihan ditentukan dari total terverifikasi kecuali tagihan berstatus `waived`.
7. Tagihan terverifikasi sebagian berstatus `partial`; mencapai nominal menjadi `paid`; tanpa verifikasi menjadi `unpaid`.
8. Jenis tagihan/tagihan yang sudah memiliki relasi pembayaran tidak dapat dihapus.
9. Bila `academic.registration_requires_payment = 1`, mahasiswa dengan tagihan semester `unpaid`/`partial` tidak dapat membuat/mengajukan registrasi atau mengisi KRS. Bila `0`, keuangan tidak memblokir.

### Pengumuman dan notifikasi

10. Pengumuman hanya tampil bila aktif dan berada dalam rentang tayang. Target divalidasi service sesuai tipenya.
11. Target `faculty` dan `study_program` mencakup pengguna administratif maupun profil mahasiswa/dosen pada unit tersebut. Target `cohort` memakai `students.entry_year`.
12. Membuka pengumuman mencatat `announcement_reads.read_at` satu kali per pengguna.
13. Notifikasi dibuat untuk pengguna tertaut: mahasiswa penerima tagihan/keputusan/publikasi nilai dan pengguna tertarget pengumuman baru yang sedang tayang.
14. Notifikasi bersifat in-app/database saja pada fase ini. Tidak ada pengiriman email/WhatsApp/SMS.

### Laporan dan dashboard

15. Laporan mahasiswa/dosen memakai filter dan scope yang sama dengan daftar modulnya.
16. Laporan akademik hanya memakai `semester_results.published`.
17. Laporan keuangan memakai tagihan dalam scope keuangan (termasuk admin keuangan lintas prodi) dan total terverifikasi dari pembayaran berstatus `verified`.
18. Export laporan memakai filter yang sama dengan tampilan dan diunduh sebagai `.xlsx`.
19. Ringkasan dashboard memakai scope yang sama: prodi/fakultas dibatasi, dosen pada advisee/kelas diampu, mahasiswa pada data sendiri, dan admin keuangan pada data keuangan penuh.

---

## 5. Role dan Permission

| Role | Phase 7 |
|---|---|
| `super-admin` | Semua (bypass) |
| `admin` | Baca/tulis seluruh modul pendukung |
| `admin-akademik` | CRUD pengumuman; baca keuangan/laporan; baca notifikasi sendiri |
| `pimpinan` | Baca seluruh menu Phase 7 sesuai permission menu |
| `admin-fakultas` | Baca tagihan fakultasnya, pengumuman, notifikasi, laporan mahasiswa/dosen/akademik |
| `admin-prodi` | Baca tagihan prodinya, pengumuman, notifikasi, laporan mahasiswa/dosen/akademik |
| `dosen` | Baca pengumuman dan notifikasi sendiri |
| `mahasiswa` | Baca tagihan sendiri, buat pembayaran sendiri, baca pengumuman tertarget dan notifikasi sendiri |
| `admin-keuangan` | CRUD jenis tagihan/tagihan/pembayaran, verifikasi, baca pengumuman/notifikasi, laporan keuangan |

Menu parent: `keuangan` (Jenis Tagihan, Tagihan Mahasiswa, Pembayaran), `informasi` (Pengumuman, Notifikasi), dan `laporan` (Laporan Mahasiswa, Laporan Dosen, Laporan Akademik, Laporan Keuangan).

---

## 6. Perubahan File

| Area | File |
|---|---|
| Migration | `database/migrations/2026_12_06_000037` s.d. `000043` |
| Model | `BillingType`, `StudentBill`, `PaymentRecord`, `Announcement`, `AnnouncementTarget`, `AnnouncementRead`; relasi pada `Student`, `Semester`, `User` |
| Notification | `app/Notifications/SiakaDatabaseNotification.php` |
| Contract/Repository | 4 pasang baru |
| Service | `BillingTypeService`, `StudentBillService`, `PaymentRecordService`, `FinanceEligibilityService`, `AnnouncementService`, `AnnouncementTargetingService`, `NotificationService`, `ReportService`, `DashboardService`; hook pada registrasi/KRS/publikasi nilai |
| Scope | `AcademicScope.roleSlug` + `AcademicScopeService` |
| Request | `BillingTypeRequest`, `StudentBillRequest`, `PaymentRecordRequest`, `AnnouncementRequest` |
| Export | `app/Exports/ReportExport.php` |
| Controller | `BillingTypeController`, `StudentBillController`, `PaymentRecordController`, `AnnouncementController`, `ReportController`, `NotificationController`, `DashboardController` |
| View | Halaman operations untuk tagihan, pembayaran, pengumuman, laporan, notifikasi; partial dashboard `_siaka-summary` |
| Route/Middleware/Provider/Seeder | `routes/web.php`, `CheckPermission.php`, `AppServiceProvider.php`, `AcademicPhase7Seeder.php`, `DatabaseSeeder.php` |
| Test | `tests/Feature/AcademicPhase7Test.php` |

---

## 7. Bukti Verifikasi

```text
php artisan migrate --force
  DONE  2026_12_06_000037_create_billing_types_table
  DONE  2026_12_06_000038_create_student_bills_table
  DONE  2026_12_06_000039_create_payment_records_table
  DONE  2026_12_06_000040_create_announcements_table
  DONE  2026_12_06_000041_create_announcement_targets_table
  DONE  2026_12_06_000042_create_announcement_reads_table
  DONE  2026_12_06_000043_create_notifications_table

php artisan test tests/Feature/AcademicPhase7Test.php
  Tests: 9 passed (63 assertions)

php artisan test
  Tests: 90 passed (490 assertions)
```

File Phase 7 telah diformat dengan `vendor\bin\pint`.

Data aktual setelah seeding:

```text
roles=11
menus=59
keuangan children=3
informasi children=2
laporan children=4
role_menu=359
academic.registration_requires_payment=0
```

Test Phase 7 mencakup:

1. Render halaman keuangan, pengumuman, laporan, dan notifikasi.
2. Generate tagihan hanya untuk mahasiswa aktif, membuat notifikasi, pembayaran bukti privat terverifikasi sebagian lalu lunas.
3. Penolakan pembayaran wajib alasan dan tidak melunasi tagihan.
4. Setting syarat pembayaran `1` memblokir registrasi sampai tagihan lunas.
5. Pengumuman tertarget prodi terlihat, pengumuman prodi lain dan masa depan tidak terlihat, lalu status baca tercatat.
6. Laporan mahasiswa admin prodi hanya menampilkan prodinya dan export berhasil.
7. Dashboard menampilkan Ringkasan SIAKA semester aktif.
8. Seeder idempotent serta menu Phase 7 tampil di sidebar.

---

## 8. Penyimpangan dan Catatan Teknis

1. **Export laporan synchronous.** Roadmap mencatat export besar sebaiknya queue, tetapi implementasi awal mengunduh langsung. Untuk data produksi besar, export perlu dipindah ke queued job/download terpisah.
2. **Bukti pembayaran opsional.** Mahasiswa dapat mencatat pembayaran tanpa bukti; admin dapat menolaknya melalui workflow verifikasi.
3. **Admin akademik tidak memverifikasi pembayaran.** Menu pembayaran admin akademik hanya read sesuai matriks; verifikasi dibatasi admin keuangan/admin lama/super-admin.
4. **Notifikasi dibuat saat aksi terjadi.** Sistem belum memiliki scheduler yang mengirim notifikasi saat jadwal tayang pengumuman masa depan mulai. Notifikasi pengumuman hanya dikirim bila pengumuman sedang tayang saat dibuat.
5. **Generate tagihan tidak mengisi nominal per prodi.** Nominal memakai isian form atau default jenis tagihan. Tarif berbeda per prodi/angkatan perlu generate per scope atau penyesuaian kemudian.
6. **Dashboard tetap mempertahankan widget template lama.** Ringkasan SIAKA ditambahkan di bagian atas dashboard admin/user tanpa menghapus grafik bawaan.

---

## 9. Risiko Terbuka

| Risiko | Dampak | Mitigasi |
|---|---|---|
| Belum ada Git | Perubahan tidak dapat di-diff/rollback | Commit baseline Phase 1.5 s.d. 7 |
| Tidak ada rekonsiliasi bank/payment gateway | Pembayaran manual dapat salah catat | Verifikasi admin + bukti + nomor referensi unik |
| Export besar synchronous | Permintaan laporan dapat timeout pada data besar | Pindah ke queue pada Phase 8 bila volume nyata besar |
| Notifikasi pengumuman terjadwal | Pengumuman masa depan tidak langsung notified | Tambahkan scheduler/dispatch saat tayang mulai bila dibutuhkan |
| Tarif tagihan per prodi belum ada | Generate lintas prodi memakai satu nominal | Generate per prodi atau tambah override tarif |
| Data keuangan nyata belum ada | Rekap belum teruji dengan data BAAK/keuangan | Isi jenis tagihan resmi dan uji rekonsiliasi |

---

## 10. Gate Phase 8 — Finalisasi

Ruang lingkup implementasi fungsional nama domain sudah lengkap sampai Phase 7. Berikutnya adalah finalisasi produksi:

1. Audit keamanan IDOR, rate limit, permission review, dan impersonate.
2. Performance: index, eager loading, pagination, cache, dan query review.
3. Migrasi serta rekonsiliasi data nyata dari sistem lama.
4. UAT end-to-end bersama BAAK, dosen, mahasiswa, dan keuangan.
5. Rencana backup/restore, deployment, queue, monitoring, dan runbook.
6. Dokumentasi manual/pengguna dan pelatihan admin.

Keputusan yang masih terbuka untuk Phase 8 terutama retensi audit log (OQ-44), pemilik/frekuensi backup (OQ-45), serta locale/format tanggal resmi (OQ-46).
