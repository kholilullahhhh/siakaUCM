# SIAKA — Implementation Roadmap

**Produk:** SIAKA (Sistem Informasi Akademik) Universitas Cokroaminoto Makassar
**Versi:** 0.1 (perencanaan)
**Tanggal:** 6 Desember 2026
**Status:** Draft untuk persetujuan Phase 1
**Basis:** `docs/SIAKA_PRD.md`, `docs/SIAKA_DATABASE_DESIGN.md`, `docs/SIAKA_WORKFLOW.md`, `docs/SIAKA_ROLE_PERMISSION.md`, `docs/SIAKA_SYSTEM_ARCHITECTURE.md`
**Dokumen terkait:** `SIAKA_OPEN_QUESTIONS.md`

> Roadmap ini adalah **usulan urutan**. Estimasi memakai satuan sprint relatif (1 sprint = 1 minggu kerja fokus), bukan tanggal kalender, karena tim dan ketersediaan belum diketahui. Angka bersifat perencanaan, bukan komitmen.

---

## 1. Tujuan Roadmap

1. Menghindari pembangunan modul transaksi di atas fondasi yang belum siap.
2. Memastikan setiap fase menghasilkan modul yang dapat diuji dan dipakai.
3. Menjaga agar perubahan tidak merusak fondasi existing (auth, RBAC, layout).
4. Memberi gate persetujuan yang jelas sebelum fase berisiko tinggi.
5. Menyediakan urutan kerja yang dapat dieksekusi tim kecil.

---

## 2. Prinsip Eksekusi

1. **Fondasi dulu, fitur kemudian.**
2. **Satu fase = satu tujuan yang dapat diverifikasi.**
3. **Setiap modul mengikuti Definition of Done** (section 9).
4. **Tidak ada modul transaksi tanpa data scope dan audit.**
5. **Kebijakan yang belum diputuskan tidak di-hardcode.**
6. **Migrasi bersifat additive**; jangan ubah/hapus kolom existing tanpa persetujuan.
7. **Test ditulis bersama fitur**, bukan setelah semua selesai.
8. **Review di akhir fase** sebelum lanjut.

---

## 3. Ringkasan Fase

| Fase | Nama | Fokus | Perkiraan |
|---|---|---|---|
| 0 | Audit | inventarisasi aset dan risiko | selesai |
| 1 | Perencanaan | PRD, DB, workflow, RBAC, arsitektur | selesai (dokumen ini) |
| 1.5 | Foundation Hardening | migration, build, storage, RBAC index, action map, data scope dasar, academic settings | 2–3 sprint |
| 2 | Master Akademik | fakultas, prodi, jenjang, tahun, semester, kalender, gedung, ruangan, jenis kelas | 4–5 sprint |
| 3 | SDM & Kurikulum | mahasiswa, dosen, kurikulum, mata kuliah, prasyarat, dosen wali | 5–6 sprint |
| 4 | Operasional Akademik | penawaran kelas, jadwal, registrasi, KRS, approval | 6–8 sprint |
| 5 | Perkuliahan & Penilaian | presensi, komponen nilai, input, finalisasi, publikasi | 5–7 sprint |
| 6 | Hasil Akademik | KHS, IPS/IPK, transkrip, kelulusan | 3–4 sprint |
| 7 | Pendukung | keuangan, pengumuman, laporan, export | 5–7 sprint |
| 8 | Finalisasi | security, performance, UAT, deployment | 3–5 sprint |

Total perkiraan: **33–45 sprint** untuk satu tim kecil (2–4 developer + 1 QA/analis). Angka dapat berubah sesuai scope final dan keputusan OPEN QUESTIONS.

```mermaid
flowchart LR
    P0[Phase 0 Audit] --> P1[Phase 1 Planning]
    P1 --> P15[Phase 1.5 Foundation]
    P15 --> P2[Phase 2 Master Akademik]
    P2 --> P3[Phase 3 SDM & Kurikulum]
    P3 --> P4[Phase 4 Operasional]
    P4 --> P5[Phase 5 Perkuliahan & Nilai]
    P5 --> P6[Phase 6 Hasil Akademik]
    P6 --> P7[Phase 7 Pendukung]
    P7 --> P8[Phase 8 Finalisasi]
```

---

## 4. Phase 1.5 — Foundation Hardening

**Tujuan:** memastikan aplikasi benar-benar berjalan dan RBAC siap untuk modul akademik.

### 4.1 Task

| ID | Task | Output | Dependensi |
|---|---|---|---|
| F-01 | Jalankan `php artisan migrate --seed` pada database yang benar | skema + data awal | DB siap |
| F-02 | `npm ci && npm run build` | `public/build/manifest.json` | Node |
| F-03 | `php artisan storage:link` | `public/storage` | — |
| F-04 | Verifikasi `php artisan test` | baseline hijau | F-01, F-02 |
| F-05 | Tambah unique index `role_menu(role_id, menu_id)` | migration additive | dedupe data |
| F-06 | Perluas `CheckPermission` dengan action eksplisit | middleware + test | — |
| F-07 | Tambah permission pada route `activity-log` | route + seeder | F-06 |
| F-08 | Sembunyikan tombol impersonate untuk non-super-admin | Blade | — |
| F-09 | Tambah kolom `faculty_id`, `study_program_id` di `users` | migration + model | Phase 2 tabel fakultas/prodi |
| F-10 | Buat `AcademicScopeService` + value object | service + test | F-09 |
| F-11 | Buat seeder role/menu/permission SIAKA | seeder idempotent | F-05, F-06 |
| F-12 | Buat `AcademicSettingSeeder` (group `academic`/`university`) | settings awal | F-11 |
| F-13 | Perbaiki `DashboardController` mapping role | controller + test | F-11 |
| F-14 | Dokumentasikan checklist deploy | doc | — |

**Catatan urutan:** F-09 bergantung pada tabel `faculties`/`study_programs` yang baru dibuat di Phase 2. Jika ingin menyelesaikan F-09 di Phase 1.5, buat tabel tersebut lebih awal atau pindahkan F-09 ke awal Phase 2.

### 4.2 Exit criteria

- Aplikasi bisa login, membuka dashboard, dan CRUD produk.
- Test baseline hijau (tanpa manifest error).
- Upload file dapat diakses via URL.
- `role_menu` tidak dapat duplikat.
- Aksi khusus dapat dipetakan tanpa 403 tak terduga.
- Role/menu SIAKA ter-seed dan tampil di sidebar sesuai role.
- Activity log tidak lagi terbuka untuk semua user.
- Scope service lolos unit test.

### 4.3 Gate

Sebelum Phase 2, minimal keputusan yang dibutuhkan:

- format NIM/NIDN/NIP,
- role mapping,
- kebijakan registrasi publik,
- apakah `admin` existing dipakai atau ditambah role baru.

---

## 5. Phase 2 — Master Akademik

**Tujuan:** menyediakan seluruh referensi organisasi dan periode.

### 5.1 Modul dan task

| Modul | Task utama | Tabel |
|---|---|---|
| Jenjang | CRUD + seeder + menu/permission | `academic_levels` |
| Fakultas | CRUD + soft delete + validasi hapus | `faculties` |
| Program Studi | CRUD + relasi fakultas/jenjang + total SKS | `study_programs` |
| Tahun Akademik | CRUD + satu aktif + validasi tanggal | `academic_years` |
| Semester | CRUD + relasi tahun + periode registrasi/KRS + satu aktif | `semesters` |
| Kalender Akademik | CRUD event per semester | `academic_calendars` |
| Gedung | CRUD | `buildings` |
| Ruangan | CRUD + kapasitas | `rooms` |
| Jenis Kelas | CRUD | `class_types` |
| Gelombang (opsional) | CRUD | `admission_waves` |
| Scope users | migration `faculty_id`/`study_program_id` + policy dasar | `users` |
| Settings | identitas universitas + konfigurasi awal | `settings` |

### 5.2 Pola implementasi per modul

1. Migration.
2. Model + relasi + `$fillable` + cast + `LogsActivity`.
3. Contract + repository + binding.
4. Service (validasi bisnis).
5. FormRequest.
6. Controller resource.
7. Route + middleware `check.permission`.
8. Seeder menu + permission.
9. Blade index/create/edit/show.
10. Feature test CRUD + authorization.
11. Pint.

### 5.3 Validasi penting

- Kode fakultas/prodi/jenjang/ruangan unik.
- Tidak bisa hapus fakultas yang punya prodi.
- Tidak bisa hapus prodi yang punya mahasiswa/dosen/kurikulum.
- Hanya satu tahun akademik aktif.
- Hanya satu semester aktif.
- `start_date <= end_date`.
- `krs_start <= krs_end` dan berada dalam rentang semester.

### 5.4 Exit criteria

- Master data dapat dikelola penuh.
- Menu tampil sesuai role.
- Data scope admin fakultas/prodi bekerja pada list fakultas/prodi.
- Test CRUD + validasi + authorization hijau.
- Tidak ada query N+1 pada index (review).

### 5.5 Gate

- Struktur fakultas/prodi disetujui.
- Format kode disepakati.
- Kebijakan satu aktif disetujui.

---

## 6. Phase 3 — SDM dan Kurikulum

**Tujuan:** mencatat mahasiswa, dosen, kurikulum, dan mata kuliah.

### 6.1 Modul dan task

| Modul | Task utama | Tabel |
|---|---|---|
| Mahasiswa | CRUD, import/export, foto, filter, soft delete, histori | `students`, `student_academic_histories` |
| Dosen | CRUD, import/export, foto, home prodi | `lecturers` |
| Dosen Wali | penugasan per tahun akademik | `student_academic_advisors` |
| Kurikulum | CRUD + satu aktif per prodi | `curriculums` |
| Mata Kuliah | CRUD + SKS + jenis + prodi | `courses` |
| Kurikulum-MK | attach MK ke kurikulum + semester | `curriculum_courses` |
| Prasyarat | CRUD + validasi siklus | `course_prerequisites` |
| Akun login | opsional create akun mahasiswa/dosen | `users` |

### 6.2 Validasi penting

- NIM unik; NIDN/NIP unik jika diisi.
- `students.user_id` unik nullable.
- Prodi wajib dan aktif.
- SKS > 0.
- Satu kurikulum aktif per prodi (transaksi).
- Prasyarat tidak self-reference dan tidak siklus.
- MK nonaktif tidak dapat ditawarkan (dicek di Phase 4).
- Import: validasi per baris, error report, tidak menyimpan baris invalid.

### 6.3 Data scope

- Admin fakultas: mahasiswa/dosen di fakultasnya.
- Admin prodi: mahasiswa/dosen di prodi.
- Mahasiswa: hanya dirinya.
- Dosen: hanya dirinya.

### 6.4 Exit criteria

- Mahasiswa dan dosen dapat dikelola + diimpor.
- Kurikulum dan MK lengkap dengan prasyarat.
- Dosen wali dapat ditugaskan.
- Test scope dan import hijau.
- Export sesuai filter.

### 6.5 Gate

- Kebijakan kode MK (global/per prodi) diputuskan.
- Kebijakan akun login mahasiswa/dosen diputuskan.
- Format import disetujui.

---

## 7. Phase 4 — Operasional Akademik

**Tujuan:** menjalankan penawaran kelas, jadwal, registrasi, dan KRS.

### 7.1 Modul dan task

| Modul | Task utama | Tabel |
|---|---|---|
| Penawaran Kelas | CRUD, paralel, kuota, ruangan, status buka/tutup | `class_offerings` |
| Dosen Pengampu | assign dosen utama/anggota | `teaching_assignments` |
| Jadwal | CRUD + validasi konflik backend | `schedules` |
| Registrasi Semester | CRUD + workflow submit/verify/approve/reject | `student_registrations` |
| KRS | draft, tambah/hapus kelas, validasi, submit | `study_plan_cards`, `study_plan_details` |
| Approval KRS | approve/reject/revisi + histori | `study_plan_histories` |
| Peserta Kelas | generate dari KRS approved | `class_participants` |
| Cetak KRS | PDF | — |

### 7.2 Validasi penting

**Penawaran/jadwal:**

- Kelas hanya untuk MK di kurikulum prodi.
- Kapasitas kelas ≤ kapasitas ruangan (jika ruangan ditetapkan).
- Jadwal tidak bentrok untuk dosen, ruangan, dan kelas.
- `start_time < end_time`.
- Satu kelas paralel unik per semester/MK/prodi.

**Registrasi:**

- Satu registrasi per mahasiswa/semester.
- Status mahasiswa valid.
- Periode registrasi dibuka.
- Syarat administrasi (jika diaktifkan).

**KRS:**

- Registrasi approved.
- Periode KRS.
- Batas SKS (setting + IPS).
- Prasyarat lulus.
- MK belum lulus.
- Tidak bentrok jadwal.
- Kuota tersedia (lock saat approve).
- Tidak duplikat.

**Approval:**

- Hanya dosen wali/role berwenang.
- Alasan wajib saat reject/revise.
- Histori tersimpan.

### 7.3 Exit criteria

- Kelas dan jadwal dapat dibuat tanpa konflik.
- Mahasiswa dapat registrasi dan mengisi KRS.
- Approval menghasilkan peserta kelas.
- KRS PDF dapat dicetak.
- Test validasi KRS lengkap (termasuk kasus gagal).
- Test konkurensi kuota (jika memungkinkan).

### 7.4 Gate

- Alur approval KRS final.
- Batas SKS final.
- Kebijakan revisi KRS.
- Kebijakan cuti.

---

## 8. Phase 5 — Perkuliahan dan Penilaian

**Tujuan:** mencatat presensi dan menghasilkan nilai final.

### 8.1 Modul dan task

| Modul | Task utama | Tabel |
|---|---|---|
| Sesi Presensi | CRUD sesi per kelas | `attendance_sessions` |
| Presensi | input per mahasiswa + rekap | `attendances` |
| Koreksi Presensi | khusus role berwenang + audit | `attendances` |
| Grade Scale | CRUD + seed + validasi rentang | `grade_scales` |
| Komponen Nilai | CRUD + bobot 100% | `assessment_components` |
| Nilai Komponen | input per mahasiswa | `student_assessments` |
| Nilai Akhir | hitung + konversi | `course_grades` |
| Finalisasi | lock + audit | `course_grades` |
| Publikasi | publish + audit | `course_grades` |
| Reopen | izin khusus + alasan | `course_grades` |

### 8.2 Validasi penting

- Presensi hanya untuk peserta kelas.
- Dosen hanya kelas diampu.
- Satu sesi per meeting.
- Bobot total = 100%.
- Score 0..max_score.
- Konversi memakai `grade_scales` aktif.
- Finalisasi hanya jika komponen lengkap (kebijakan).
- Nilai final tidak dapat diubah tanpa reopen.
- Mahasiswa hanya melihat nilai published miliknya.

### 8.3 Exit criteria

- Dosen dapat mengelola presensi dan nilai kelasnya.
- Nilai akhir dan huruf benar sesuai skala.
- Finalisasi mengunci input.
- Publikasi terlihat mahasiswa.
- Semua aksi tercatat.
- Test perhitungan nilai dan otorisasi hijau.

### 8.4 Gate

- Skala nilai final.
- Bobot komponen default.
- Kebijakan nilai belum lengkap.
- Kebijakan reopen.

---

## 9. Phase 6 — Hasil Akademik

**Tujuan:** KHS, IPS/IPK, transkrip.

### 9.1 Task

| Task | Output |
|---|---|
| Hitung KHS per semester | `semester_results` |
| Hitung IPS/IPK | service + test |
| KHS PDF | Blade + DomPDF |
| Transkrip | halaman + PDF |
| Riwayat MK ulang | tampilan + aturan |
| Status kelulusan | service + setting |
| Snapshot transkrip (opsional) | `transcript_snapshots` |

### 9.2 Validasi

- Hanya nilai published.
- Total SKS dan mutu benar.
- IPK kumulatif benar.
- MK ulang mengikuti kebijakan.
- Transkrip tidak berubah setelah snapshot (jika dipakai).

### 9.3 Exit criteria

- KHS dan transkrip benar untuk data uji.
- PDF rapi dan konsisten.
- Mahasiswa hanya melihat miliknya.
- Pimpinan/admin melihat agregat sesuai scope.

### 9.4 Gate

- Kebijakan nilai ulang.
- Syarat kelulusan.
- Format resmi KHS/transkrip.

---

## 10. Phase 7 — Pendukung

**Tujuan:** keuangan, pengumuman, laporan.

### 10.1 Modul

| Modul | Task |
|---|---|
| Keuangan | jenis tagihan, tagihan, pembayaran, verifikasi, rekap |
| Pengumuman | CRUD, target audience, status baca, notifikasi |
| Laporan | mahasiswa, dosen, akademik, keuangan + export |
| Dashboard | statistik per role + grafik |
| Notifikasi | in-app/database |

### 10.2 Catatan

- Keuangan dapat ditunda jika belum ada keputusan.
- Payment gateway tetap out of scope.
- Laporan wajib memakai scope yang sama dengan index.
- Export besar memakai queue.

### 10.3 Exit criteria

- Tagihan dan pembayaran dapat dikelola + diverifikasi.
- Pengumuman tampil sesuai target.
- Laporan dan export benar.
- Dashboard menampilkan angka yang sesuai.

### 10.4 Gate

- Apakah keuangan masuk scope.
- Apakah keuangan menjadi syarat KRS.
- Format laporan resmi.

---

## 11. Phase 8 — Finalisasi

**Tujuan:** siap produksi.

### 11.1 Task

| Area | Task |
|---|---|
| Security | audit IDOR, rate limit, permission review, impersonate |
| Performance | index, eager loading, pagination, cache, query review |
| Data | migrasi data nyata, validasi, rekonsiliasi |
| UAT | skenario end-to-end bersama user |
| Dokumentasi | manual admin/mahasiswa/dosen, SOP |
| Deployment | build, migrate, storage, queue, backup |
| Training | admin akademik/prodi |
| Monitoring | log, health check, backup restore test |

### 11.2 Exit criteria

- UAT sign-off.
- Tidak ada bug kritis/tinggi terbuka.
- Backup dan restore terbukti.
- Deployment runbook tersedia.
- Monitoring aktif.

---

## 12. Dependensi Antar Fase

```mermaid
flowchart TD
    F15[1.5 Foundation] --> P2[2 Master]
    P2 --> P3[3 SDM & Kurikulum]
    P3 --> P4[4 Operasional]
    P4 --> P5[5 Presensi & Nilai]
    P5 --> P6[6 Hasil]
    P6 --> P7[7 Pendukung]
    P7 --> P8[8 Finalisasi]

    P2 -.->|users scope| F15
    P3 -.->|grade scale dibutuhkan nilai| P5
    P4 -.->|class participants| P5
    P5 -.->|published grades| P6
    P2 -.->|semester| P7
```

Dependensi kritis:

- `users.faculty_id/study_program_id` membutuhkan `faculties`/`study_programs` (Phase 2).
- KRS membutuhkan kelas, jadwal, registrasi (Phase 4).
- Nilai membutuhkan peserta kelas (Phase 4) dan grade scale (bisa Phase 5).
- KHS membutuhkan nilai published (Phase 5).
- Keuangan dapat berjalan paralel setelah mahasiswa/semester ada.

---

## 13. Milestone dan Gate Persetujuan

| Milestone | Gate | Yang harus disetujui |
|---|---|---|
| M0 | Audit selesai | temuan audit |
| M1 | Perencanaan selesai | PRD, DB, workflow, RBAC, arsitektur, roadmap |
| M1.5 | Fondasi siap | migration/build/storage/RBAC/scope |
| M2 | Master siap | struktur organisasi & periode |
| M3 | Data siap | kebijakan NIM, kode MK, akun |
| M4 | Operasional siap | approval KRS, batas SKS, cuti |
| M5 | Nilai siap | skala nilai, bobot, reopen |
| M6 | Hasil siap | nilai ulang, kelulusan, format |
| M7 | Pendukung siap | keuangan, laporan |
| M8 | Produksi | UAT, keamanan, backup |

Setiap gate memerlukan **persetujuan tertulis** dari pemilik produk. Jangan melanjutkan fase berikutnya jika gate belum disetujui.

---

## 14. Peran Tim yang Disarankan

| Peran | Tanggung jawab |
|---|---|
| Product owner | keputusan kebijakan akademik, prioritas |
| Analis akademik | aturan bisnis, validasi lapangan |
| Tech lead | arsitektur, review, keputusan teknis |
| Backend developer | migration, service, repository, test |
| Frontend developer | Blade, UI, form, PDF |
| QA | test manual, UAT, regresi |
| Admin akademik (SME) | data dan proses nyata |
| DevOps | deployment, backup, monitoring |

Tim minimum: 1 tech lead, 1–2 backend, 1 frontend, 1 QA paruh waktu, 1 SME akademik.

---

## 15. Estimasi Relatif per Fase

| Fase | Kompleksitas | Risiko | Catatan |
|---|---|---|---|
| 1.5 | Rendah | Sedang | tergantung kondisi DB/asset |
| 2 | Rendah–Sedang | Rendah | CRUD master |
| 3 | Sedang | Sedang | import + validasi + scope |
| 4 | Tinggi | Tinggi | validasi KRS + konkurensi |
| 5 | Tinggi | Tinggi | perhitungan nilai + otorisasi |
| 6 | Sedang | Sedang | perhitungan + PDF |
| 7 | Sedang–Tinggi | Sedang | laporan + keuangan |
| 8 | Sedang | Tinggi | UAT + data nyata |

Fase 4 dan 5 adalah fase paling berisiko. Jangan mengejar keduanya bersamaan tanpa test yang kuat.

---

## 16. Risk Register

| ID | Risiko | Prob. | Dampak | Mitigasi | Fase |
|---|---|---|---|---|---|
| R-01 | Kebijakan akademik belum diputuskan | Tinggi | Tinggi | selesaikan OPEN QUESTIONS sebelum Phase 4 | 1–4 |
| R-02 | Data lama kotor | Sedang | Tinggi | profiling + staging import | 3, 8 |
| R-03 | Scope data bocor | Sedang | Tinggi | policy + test negatif | 2–5 |
| R-04 | Validasi KRS tidak lengkap | Sedang | Tinggi | test matrix validasi | 4 |
| R-05 | Konkurensi kuota | Sedang | Sedang | transaksi + lock | 4 |
| R-06 | Perhitungan nilai salah | Sedang | Tinggi | unit test + data uji | 5 |
| R-07 | Perubahan kurikulum merusak histori | Sedang | Tinggi | snapshot | 3–6 |
| R-08 | Performa data besar | Sedang | Sedang | index + pagination + queue | 4–8 |
| R-09 | Scope creep (PDDikti, mobile, payment) | Tinggi | Sedang | out of scope + gate | semua |
| R-10 | Tim kurang familiar pola existing | Sedang | Sedang | ikuti Products + review | 1.5 |
| R-11 | Deployment tanpa backup | Rendah | Tinggi | checklist + uji restore | 8 |
| R-12 | UAT tidak melibatkan user nyata | Sedang | Tinggi | jadwalkan SME | 8 |

---

## 17. Backlog Template per Modul

Gunakan format berikut agar konsisten:

```text
Modul: <nama>
Fase: <n>
Tabel: <daftar>
Route: <daftar>
Menu slug: <slug>
Permission: <read/create/update/delete + aksi khusus>

Task:
[ ] migration
[ ] model + relasi + cast + LogsActivity
[ ] contract + repository + binding
[ ] service + validasi + transaksi
[ ] FormRequest
[ ] controller + route + middleware
[ ] seeder menu/permission
[ ] Blade index/create/edit/show
[ ] export/import/PDF (jika ada)
[ ] policy/scope
[ ] feature test (CRUD, validasi, authorization, scope)
[ ] pint
[ ] dokumentasi modul

Acceptance:
- <kriteria>
```

---

## 18. Definition of Done (per Modul)

1. Migration additive dan reversible.
2. Model + relasi + `$fillable` + cast + audit.
3. Contract + repository + binding terdaftar.
4. Service memuat business rule dan transaksi.
5. FormRequest memvalidasi input.
6. Controller tipis.
7. Route + middleware permission.
8. Menu + permission ter-seed.
9. Blade konsisten template + label Indonesia.
10. Policy/scope diterapkan.
11. Audit trail untuk aksi kritikal.
12. Feature test lulus (termasuk kasus gagal).
13. `vendor\bin\pint` bersih.
14. Dokumentasi modul diperbarui.
15. Tidak ada error manifest pada test.

---

## 19. Metrik Progres

| Metrik | Target |
|---|---|
| Modul memenuhi DoD | 100% sebelum gate |
| Test fitur kritis | minimal 1 test sukses + 1 test gagal per aturan |
| Query N+1 pada halaman index | 0 |
| Route tanpa permission | 0 untuk modul SIAKA |
| Aksi kritikal tanpa audit | 0 |
| Bug kritis terbuka saat gate | 0 |
| Waktu index 10k mahasiswa | < 2 detik (target awal) |

---

## 20. Keputusan yang Dibutuhkan Sebelum Mulai Phase 2

| # | Keputusan | Blocking |
|---|---|---|
| 1 | Role mapping (`admin` vs role baru) | Phase 1.5 |
| 2 | Format NIM/NIDN/NIP | Phase 3 |
| 3 | Registrasi publik aktif/nonaktif | Phase 1.5 |
| 4 | Kode MK global/per prodi | Phase 3 |
| 5 | Akun login mahasiswa/dosen | Phase 3 |
| 6 | Approval KRS | Phase 4 |
| 7 | Batas SKS | Phase 4 |
| 8 | Skala nilai | Phase 5 |
| 9 | Kebijakan nilai ulang | Phase 6 |
| 10 | Modul keuangan masuk/tidak | Phase 7 |

Daftar lengkap dan opsi: `docs/SIAKA_OPEN_QUESTIONS.md`.

---

## 21. Penutup

Roadmap ini sengaja konservatif: fondasi dan data master diselesaikan sebelum transaksi, dan transaksi diselesaikan sebelum hasil akademik. Dengan urutan ini, setiap fase dapat diuji dan disetujui secara terpisah, sehingga risiko kegagalan besar dapat ditekan.

Langkah berikutnya setelah persetujuan dokumen:

1. Setujui `docs/SIAKA_OPEN_QUESTIONS.md` minimal untuk item yang memblokir Phase 2.
2. Eksekusi Phase 1.5.
3. Review hasil Phase 1.5 sebelum masuk Phase 2.
