# SIAKA — Phase 5 Status Report

**Tanggal:** 6 Desember 2026
**Status:** Selesai untuk presensi dan penilaian inti; KHS/IPS/IPK/transkrip adalah Phase 6.
**Basis:** `docs/SIAKA_IMPLEMENTATION_ROADMAP.md` section 8

---

## 1. Ringkasan

Phase 5 mencatat kehadiran dan menghasilkan nilai final yang terkunci sampai dipublikasikan:

1. Enam tabel baru: `attendance_sessions`, `attendances`, `grade_scales`, `assessment_components`, `student_assessments`, dan `course_grades`.
2. CRUD skala nilai, komponen nilai per kelas, dan sesi presensi.
3. Workflow sesi presensi `scheduled → open → closed`, input hanya untuk peserta aktif, dan koreksi setelah ditutup oleh admin prodi/akademik dengan catatan koreksi.
4. Gradebook per kelas untuk menginput nilai komponen semua peserta dalam satu form.
5. Perhitungan nilai akhir berbobot yang dibulatkan ke 2 desimal dan dikonversi memakai `grade_scales` aktif.
6. Finalisasi per kelas/per mahasiswa yang mengunci input nilai.
7. Publikasi terpisah oleh admin prodi/akademik; mahasiswa hanya melihat nilai `published` miliknya.
8. Reopen nilai oleh admin prodi/akademik dengan alasan wajib dan audit `reopened` pada activity log.
9. Penegakan prasyarat KRS dari nilai published mulai diaktifkan pada Phase ini.
10. Menu Presensi pada parent Perkuliahan dan menu Hasil Akademik (Komponen Nilai, Input Nilai, Finalisasi Nilai, Skala Nilai).

Keputusan yang dipakai (disetujui Product Owner, 6 Des 2026):

- Skala default dokumen dipakai sementara dan dapat diubah: A 85–100 (4,00), A- 80–84,99 (3,75), B+ 75–79,99 (3,50), B 70–74,99 (3,00), B- 65–69,99 (2,75), C+ 60–64,99 (2,50), C 55–59,99 (2,00), D 40–54,99 (1,00), E 0–39,99 (0,00).
- Bobot ditentukan per kelas. Total bobot aktif tidak boleh melebihi 100% saat komponen disusun dan harus tepat 100% sebelum input nilai/finalisasi.
- Nilai akhir: `Σ(score/max_score × weight)`, dibulatkan ke 2 desimal, disimpan sebagai `decimal(5,2)`, lalu dikonversi dari nilai yang sudah dibulatkan.
- Finalisasi wajib lengkap; komponen kosong tidak dianggap 0.
- Publikasi terpisah oleh admin prodi/akademik.
- Reopen hanya admin prodi/akademik dengan alasan wajib.
- Minimum kehadiran 75% melalui setting bersifat informatif saat finalisasi dan tidak memblokir.

---

## 2. Status Task

| ID | Task | Status | Catatan |
|---|---|---|---|
| P5-01 | Migration 6 tabel Phase 5 | Selesai | Additive; index `status` pada `course_grades` tidak diduplikasi agar aman di MySQL |
| P5-02 | Model, relasi, cast | Selesai | Snapshot mata kuliah/SKS pada `course_grades` |
| P5-03 | Contract, repository, service | Selesai | Scope dosen dibatasi kelas yang diampu |
| P5-04 | Skala nilai CRUD + seed | Selesai | Rentang aktif tidak boleh tumpang tindih |
| P5-05 | Sesi presensi | Selesai | Open/close melalui service |
| P5-06 | Input presensi per sesi | Selesai | Hanya peserta aktif; default form `alpa` |
| P5-07 | Koreksi presensi | Selesai | Setelah closed, admin prodi/akademik, catatan koreksi wajib |
| P5-08 | Komponen nilai per kelas | Selesai | Total aktif ≤100 saat disusun; tepat 100 sebelum input/finalisasi |
| P5-09 | Input nilai komponen | Selesai | Gradebook massal per kelas; skor harus 0..max_score |
| P5-10 | Hitung dan konversi nilai akhir | Selesai | Rumus berbobot, pembulatan 2 desimal, lookup skala aktif |
| P5-11 | Finalisasi | Selesai | Per kelas/per mahasiswa; wajib lengkap; mengunci input |
| P5-12 | Publikasi | Selesai | Admin prodi/akademik; mahasiswa hanya melihat published |
| P5-13 | Reopen nilai | Selesai | Admin prodi/akademik, alasan wajib, audit reopened |
| P5-14 | Menu, permission, setting | Selesai | Parent Hasil Akademik + Presensi pada Perkuliahan; minimum kehadiran 75 |
| P5-15 | Penegakan prasyarat KRS | Selesai | Dari nilai published; minimum_grade bila diatur, selain itu grade_point ≥2,00 |
| P5-16 | Test fitur Phase 5 | Selesai | 11 test baru di `AcademicPhase5Test` |

---

## 3. Skema yang Dibuat

| Tabel | Kolom penting | Constraint |
|---|---|---|
| `attendance_sessions` | `class_offering_id`, `meeting_no`, `session_date`, `start_time`, `end_time`, `topic`, `status`, `opened_by`, `closed_by` | Unik `(class_offering_id, meeting_no)` |
| `attendances` | `attendance_session_id`, `student_id`, `status`, `note`, `recorded_by`, `corrected_at`, `correction_note` | Unik `(attendance_session_id, student_id)` |
| `grade_scales` | `letter`, `label`, `min_score`, `max_score`, `grade_point`, `is_active` | `letter` unik; rentang aktif tidak tumpang tindih di service |
| `assessment_components` | `class_offering_id`, `name`, `type`, `weight`, `max_score`, `sort_order`, `is_active` | Unik `(class_offering_id, name)` |
| `student_assessments` | `assessment_component_id`, `student_id`, `score`, `note`, `graded_by`, `graded_at` | Unik `(assessment_component_id, student_id)` |
| `course_grades` | `student_id`, `class_offering_id`, `semester_id`, `course_id`, snapshot MK/SKS, `final_score`, `letter_grade`, `grade_point`, `status`, field finalisasi/publikasi | Unik `(student_id, class_offering_id)` |

---

## 4. Aturan Bisnis yang Diterapkan

### Presensi

1. Satu sesi per nomor pertemuan per kelas.
2. Sesi baru berstatus `scheduled`; hanya sesi terjadwal yang dapat dibuka. Sesi yang sudah ditutup hanya dapat dikoreksi.
3. Input presensi hanya saat sesi `open`, hanya untuk peserta aktif (`class_participants.status = active`), dan hanya oleh dosen pengampu/admin berwenang.
4. Koreksi setelah sesi ditutup hanya oleh admin prodi/akademik (termasuk role admin lama/super-admin) dengan `correction_note` wajib; `corrected_at` terisi.
5. Mahasiswa hanya melihat sesi/catatan kehadirannya sendiri.
6. Persentase kehadiran untuk peringatan finalisasi dihitung dari sesi `open`/`closed`: jumlah `hadir` dibagi sesi yang sudah dilaksanakan.

### Penilaian

7. Skala nilai memakai rentang yang hanya berlaku satu huruf. Rentang aktif tidak boleh tumpang tindih.
8. Komponen nilai dibuat per kelas dengan nama unik per kelas. Penambahan/pengubahan komponen tidak boleh membuat total bobot aktif melebihi 100%.
9. Sebelum input nilai, total bobot komponen aktif harus tepat 100%.
10. Nilai komponen harus numerik dan berada pada rentang 0 sampai `max_score` komponennya.
11. Nilai akhir dihitung berbobot dan dibulatkan ke 2 desimal. Konversi huruf/grade point memakai nilai yang sudah dibulatkan dan skala aktif.
12. `course_grades` menyimpan snapshot kode, nama, dan SKS mata kuliah agar hasil tidak berubah saat master mata kuliah berubah.
13. Finalisasi hanya dilakukan oleh dosen pengampu/admin berwenang dan wajib lengkap: seluruh komponen aktif harus memiliki nilai untuk setiap peserta aktif. Nilai kosong tidak dihitung sebagai 0.
14. Nilai `finalized` dan `published` terkunci dari input komponen dan perubahan komponen kelas. Perubahan hanya melalui reopen.
15. Publikasi hanya oleh admin prodi/akademik dari status `finalized`. Mahasiswa hanya melihat `course_grades` berstatus `published` miliknya.
16. Reopen hanya admin prodi/akademik dengan alasan wajib. Status kembali ke `draft`, field finalisasi/publikasi dikosongkan, dan audit `reopened` berisi nilai/status lama serta alasan.
17. Kehadiran di bawah setting `academic.min_attendance_percentage` (default 75) hanya menghasilkan peringatan saat finalisasi kelas dan tidak memblokir finalisasi/publikasi.

### Integrasi KRS

18. Prasyarat KRS kini ditegakkan dari `course_grades.published`: bila `minimum_grade` diatur, grade point terpublikasi harus mencapai grade point huruf minimum tersebut; bila tidak diatur, syarat lulus adalah grade point ≥2,00.
19. Kebijakan pengulangan mata kuliah untuk perbaikan nilai belum ditegakkan pada Phase 5 dan tetap menjadi keputusan Phase 6 (OQ-33).

---

## 5. Role dan Permission

| Role | Phase 5 |
|---|---|
| `super-admin` | Semua (bypass) |
| `admin` | Baca/tulis seluruh presensi dan penilaian |
| `admin-akademik` | Baca/tulis seluruh presensi dan penilaian |
| `pimpinan` | Baca seluruh modul |
| `admin-fakultas` | Baca seluruh modul dalam scope fakultas |
| `admin-prodi` | Baca komponen/input nilai prodinya; koreksi presensi; finalisasi/publikasi/reopen nilai prodinya |
| `dosen` | Kelola presensi, komponen, input, dan finalisasi hanya pada kelas yang diampu; baca skala nilai |
| `mahasiswa` | Baca presensi sendiri dan nilai published sendiri |
| `admin-keuangan` | Tidak ada akses Phase 5 |

Menu induk `hasil-akademik` berisi Komponen Nilai, Input Nilai, Finalisasi Nilai, dan Skala Nilai. Menu Presensi ditambahkan pada parent `perkuliahan` yang sudah ada.

---

## 6. Perubahan File

| Area | File |
|---|---|
| Migration | `database/migrations/2026_12_06_000029` s.d. `000034` |
| Model | 6 model baru + relasi pada `ClassOffering.php` dan `Student.php` |
| Contract/Repository | 6 pasang baru |
| Service | `GradeScaleService`, `AttendanceSessionService`, `AttendanceService`, `AssessmentComponentService`, `StudentAssessmentService`, `CourseGradeService`; penegakan prasyarat pada `StudyPlanCardService` |
| Request | `GradeScaleRequest`, `AssessmentComponentRequest`, `AttendanceSessionRequest` |
| Controller | `GradeScaleController`, `AssessmentComponentController`, `AttendanceSessionController`, `CourseGradeController`; helper scope pengampu pada trait `EnforcesAcademicScope` |
| View | `resources/views/pages/operations/attendance-*.blade.php`, `course-grade*.blade.php` |
| Route/Middleware/Provider | `routes/web.php`, `CheckPermission.php`, `AppServiceProvider.php` |
| Seeder | `database/seeders/AcademicPhase5Seeder.php`, `DatabaseSeeder.php` |
| Test | `tests/Feature/AcademicPhase5Test.php` |

---

## 7. Bukti Verifikasi

```text
php artisan migrate --force
  DONE  2026_12_06_000029_create_attendance_sessions_table
  DONE  2026_12_06_000030_create_attendances_table
  DONE  2026_12_06_000031_create_grade_scales_table
  DONE  2026_12_06_000032_create_assessment_components_table
  DONE  2026_12_06_000033_create_student_assessments_table
  DONE  2026_12_06_000034_create_course_grades_table

php artisan test tests/Feature/AcademicPhase5Test.php
  Tests: 11 passed (62 assertions)

php artisan test
  Tests: 73 passed (392 assertions)
```

File Phase 5 telah diformat dengan `vendor\bin\pint`.

Data aktual setelah seeding:

```text
roles=11
menus=45
hasil-akademik children=4
role_menu=259
grade_scales=9
academic.min_attendance_percentage=75
```

Test Phase 5 mencakup:

1. Render index/create skala, komponen, presensi, input, dan finalisasi.
2. Skala aktif menolak rentang tumpang tindih.
3. Komponen menolak total bobot di atas 100%.
4. Presensi open → input peserta → close → koreksi admin dengan catatan.
5. Perhitungan 80/90/70 dengan bobot 20/30/50 menghasilkan 78,00/B+/3,50.
6. Finalisasi menolak komponen belum lengkap, mengunci input, lalu publikasi terlihat mahasiswa.
7. Input nilai ditolak sebelum total bobot tepat 100%.
8. Dosen bukan pengampu ditolak membuka gradebook kelas.
9. Reopen published mengembalikan draft dan mencatat audit `reopened`.
10. Prasyarat KRS menolak nilai D di bawah minimum C dan menerima setelah nilai published memenuhi ambang.
11. Seeder skala/menu/setting idempotent dan menu tampil di sidebar.

---

## 8. Penyimpangan dan Catatan Teknis

1. **Skala nilai masih sementara.** Angka yang di-seed adalah usulan dokumen, bukan skala resmi universitas. Ubah melalui CRUD Skala Nilai setelah keputusan resmi diterbitkan.
2. **Komponen dapat disusun bertahap.** Total bobot saat penyusunan boleh kurang dari 100%, tetapi tidak boleh lebih. Gate 100% diterapkan sebelum input nilai dan finalisasi agar dosen dapat menyiapkan komponen secara bertahap.
3. **Reopen langsung ke draft.** Nilai published yang dibuka kembali langsung menjadi draft (bukan finalized), agar dapat diinput ulang tanpa langkah perantara. Audit menyimpan status/nilai lama.
4. **Koreksi presensi tidak memakai halaman terpisah.** Form kelola sesi berubah menjadi mode koreksi bila sesi sudah closed dan pengguna adalah admin prodi/akademik.
5. **Finalisasi kelas bersifat atomik.** Finalisasi per kelas gagal seluruhnya bila masih ada peserta dengan komponen belum lengkap.
6. **Prasyarat memakai nilai terpublikasi.** Nilai draft/finalized yang belum dipublikasi tidak dianggap lulus untuk keperluan KRS.

---

## 9. Risiko Terbuka

| Risiko | Dampak | Mitigasi |
|---|---|---|
| Belum ada Git | Perubahan tidak dapat di-diff/rollback | Commit baseline Phase 1.5 s.d. 5 |
| Skala nilai resmi belum final | Huruf/index dapat berubah saat skala resmi ditetapkan | Skala berada di tabel dan dapat diubah; nilai lama tidak otomatis dihitung ulang |
| Kebijakan MK ulang belum final (OQ-33) | IPK Phase 6 belum dapat dihitung final untuk pengulangan | Putuskan terbaik/terakhir sebelum Phase 6 |
| Syarat kelulusan belum final | Status lulus mahasiswa belum dapat ditentukan | Putuskan total SKS/IPK/MK wajib sebelum Phase 6 |
| Snapshot transkrip belum ada | Transkrip dinamis dapat berubah setelah reopen massal | Pertimbangkan snapshot resmi pada Phase 6 |
| Data operasional nyata belum terisi | Presensi/nilai end-to-end belum teruji dengan data resmi | Isi master + kelas + peserta resmi, lalu uji BAAK |

---

## 10. Gate Phase 6

Phase 6 (KHS, IPS/IPK, dan transkrip) membutuhkan keputusan:

1. **OQ-33** — nilai mata kuliah ulang: terbaik, terakhir, atau keduanya ditampilkan dengan kebijakan IPK tertentu.
2. Syarat kelulusan: total SKS minimum, IPK minimum, dan kewajiban mata kuliah tertentu.
3. Apakah transkrip resmi memerlukan snapshot yang tidak berubah setelah dicetak.
4. Apakah semester cuti dihitung dalam IPK/kumulatif dan bagaimana status kelulusan ditampilkan.

Setelah itu, `semester_results` dapat dihitung dari `course_grades.published` dan batas SKS berbasis IPS pada KRS dapat diaktifkan.
