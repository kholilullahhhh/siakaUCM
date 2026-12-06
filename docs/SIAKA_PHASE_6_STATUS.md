# SIAKA — Phase 6 Status Report

**Tanggal:** 6 Desember 2026
**Status:** Selesai untuk KHS, IPS/IPK, transkrip dinamis, snapshot transkrip, dan evaluasi kelulusan awal; kop/nomor/tanda tangan resmi masih menunggu format universitas.
**Basis:** `docs/SIAKA_IMPLEMENTATION_ROADMAP.md` section 9

---

## 1. Ringkasan

Phase 6 mengubah nilai published menjadi hasil akademik resmi yang dapat dihitung ulang, dipublikasikan, dicetak, dan diarsipkan:

1. Dua tabel baru: `semester_results` dan `transcript_snapshots`.
2. Perhitungan KHS per semester: total SKS semester, IPS semester, dan IPK kumulatif sampai semester tersebut.
3. Kebijakan mata kuliah ulang: transkrip menampilkan semua percobaan, sedangkan IPK memakai nilai terbaik per mata kuliah melalui setting `academic.retake_ipk_policy` (`best`/`latest`).
4. Publikasi KHS terpisah oleh admin prodi/akademik; mahasiswa hanya melihat KHS published miliknya dan dapat mencetak PDF-nya.
5. Transkrip dinamis per mahasiswa dengan tanda percobaan yang dihitung untuk IPK, total SKS/mutu terhitung, IPK, dan evaluasi syarat kelulusan.
6. Snapshot transkrip manual oleh admin prodi/akademik. Snapshot menyimpan payload JSON dan tidak berubah ketika nilai dinamis berubah.
7. Evaluasi kelulusan awal: total SKS program (fallback setting 144), IPK minimum 2,00, dan seluruh MK wajib aktif pada kurikulum mahasiswa harus lulus (grade point ≥2,00) bila kurikulum terisi.
8. Batas SKS KRS kini dapat memakai IPS published semester sebelumnya melalui setting JSON `academic.max_sks_by_ips`, dengan fallback batas tetap 24.

Keputusan yang dipakai (disetujui Product Owner, 6 Des 2026):

- Semua percobaan MK ditampilkan; IPK memakai nilai terbaik per MK melalui setting.
- IPS semester memakai percobaan yang diambil pada semester itu; IPK kumulatif memakai kebijakan MK ulang.
- KHS dihitung dari nilai `published`, lalu dipublikasikan terpisah.
- Syarat lulus awal: SKS program/fallback 144, IPK ≥2,00, dan MK wajib kurikulum lulus.
- Format PDF memakai nama aplikasi/data dari database; kop resmi, nomor dokumen, dan tanda tangan belum di-hardcode.
- Snapshot untuk arsip/resmi dibuat manual oleh admin berwenang.

---

## 2. Status Task

| ID | Task | Status | Catatan |
|---|---|---|---|
| P6-01 | Migration `semester_results` dan `transcript_snapshots` | Selesai | Additive |
| P6-02 | Model, relasi, cast JSON snapshot | Selesai | Snapshot payload `array` |
| P6-03 | Contract, repository, service hasil akademik | Selesai | `AcademicResultService` sebagai sumber perhitungan tunggal |
| P6-04 | Hitung KHS per semester | Selesai | Total SKS, IPS, IPK kumulatif sampai semester terkait |
| P6-05 | Publikasi KHS | Selesai | Admin prodi/akademik; mahasiswa hanya melihat published |
| P6-06 | KHS PDF | Selesai | Hanya untuk hasil published |
| P6-07 | Riwayat MK ulang | Selesai | Semua percobaan tampil; percobaan penghitung IPK ditandai |
| P6-08 | Transkrip dinamis + PDF | Selesai | Dari nilai published |
| P6-09 | Evaluasi status kelulusan | Selesai | `eligible` / `not_eligible` / `insufficient_data` + rincian checks |
| P6-10 | Snapshot transkrip | Selesai | Create/list/show/print; tidak ada edit/delete route |
| P6-11 | Batas SKS berbasis IPS | Selesai | Membaca KHS published semester sebelumnya; fallback 24 |
| P6-12 | Menu, permission, setting | Selesai | KHS dan Transkrip pada Hasil Akademik |
| P6-13 | Test hasil akademik | Selesai | 8 test baru di `AcademicPhase6Test` |

---

## 3. Skema yang Dibuat

| Tabel | Kolom penting | Constraint |
|---|---|---|
| `semester_results` | `student_id`, `semester_id`, `total_sks`, `ips`, `ipk`, `computed_at`, `is_published` | Unik `(student_id, semester_id)` |
| `transcript_snapshots` | `student_id`, `generated_at`, `total_sks`, `total_grade_points`, `ipk`, `graduation_status`, `payload`, `generated_by` | Index `(student_id, generated_at)`; payload JSON |

Payload snapshot menyimpan identitas mahasiswa/program/fakultas, kebijakan retake saat snapshot dibuat, hasil evaluasi kelulusan, dan seluruh baris percobaan beserta penanda `counted_for_ipk`.

---

## 4. Aturan Bisnis yang Diterapkan

1. KHS dan transkrip hanya memakai `course_grades.status = published`.
2. IPS satu semester dihitung dari seluruh upaya published pada semester itu: `Σ(SKS × grade_point) / Σ SKS semester`.
3. IPK pada `semester_results` bersifat kumulatif sampai akhir semester tersebut.
4. IPK kumulatif/transkrip memilih satu percobaan per mata kuliah sesuai `academic.retake_ipk_policy`:
   - `best`: grade point tertinggi, lalu nilai akhir tertinggi;
   - `latest`: percobaan semester terbaru.
5. Transkrip selalu menampilkan semua percobaan. Percobaan yang sedang dihitung untuk IPK ditandai `Dihitung`; percobaan lain ditandai sebagai percobaan ulang.
6. Menghitung ulang KHS memperbarui total/IPS/IPK dan `computed_at`, tetapi mempertahankan status publikasi yang sudah ada.
7. Publikasi KHS dilakukan admin prodi/akademik. Mahasiswa tidak dapat melihat atau mencetak KHS yang belum dipublikasi.
8. Evaluasi kelulusan:
   - total SKS terhitung harus mencapai `study_programs.total_sks_required` mahasiswa, atau fallback `academic.graduation_min_sks` (144) bila program belum mengisinya;
   - IPK terhitung harus mencapai `academic.graduation_min_ipk` (2,00);
   - bila mahasiswa memiliki kurikulum, seluruh MK wajib aktif pada kurikulum itu harus memiliki percobaan terhitung dengan grade point ≥ `academic.graduation_pass_point` (2,00).
   Statusnya `eligible`, `not_eligible`, atau `insufficient_data` bila belum ada nilai terhitung.
9. Snapshot hanya dibuat oleh admin prodi/akademik (termasuk role admin lama/super-admin) dalam scope-nya. Snapshot tidak menyediakan edit/delete dan tidak berubah ketika grade dinamis berubah.
10. Batas SKS KRS pada semester berjalan memakai KHS published semester sebelumnya bila tersedia:
    - IPS <3,00 → maksimal 18,
    - IPS 3,00–3,49 → maksimal 21,
    - IPS ≥3,50 → maksimal 24,
    melalui setting `academic.max_sks_by_ips`. Tanpa KHS published sebelumnya, batas kembali ke `academic.max_sks_default` (24).

---

## 5. Role dan Permission

Menu KHS (`semester-results.index`) dan Transkrip (`transcripts.index`) berada pada parent Hasil Akademik.

| Role | Phase 6 |
|---|---|
| `super-admin` | Semua (bypass) |
| `admin` | Hitung/publikasi KHS, lihat transkrip, buat snapshot |
| `admin-akademik` | Hitung/publikasi KHS, lihat transkrip, buat snapshot |
| `pimpinan` | Baca KHS dan transkrip sesuai menu |
| `admin-fakultas` | Baca KHS dan transkrip dalam scope fakultas |
| `admin-prodi` | Hitung/publikasi KHS prodinya, lihat transkrip, buat snapshot |
| `dosen` | Baca KHS/transkrip advisee |
| `mahasiswa` | Baca KHS published sendiri dan transkrip sendiri |
| `admin-keuangan` | Tidak ada akses hasil akademik |

Aksi hitung/publikasi KHS dan pembuatan snapshot dipetakan ke `update` pada slug menu masing-masing; cetak dipetakan ke `read`.

---

## 6. Perubahan File

| Area | File |
|---|---|
| Migration | `database/migrations/2026_12_06_000035`, `000036` |
| Model | `SemesterResult.php`, `TranscriptSnapshot.php`, relasi pada `Student.php` dan `Semester.php` |
| Contract/Repository | `SemesterResultRepository`, `TranscriptSnapshotRepository` |
| Service | `AcademicResultService`, `SemesterResultService`, `TranscriptSnapshotService`; batas IPS pada `StudyPlanCardService` |
| Controller | `SemesterResultController`, `TranscriptController` |
| View | `semester-results-index`, `semester-result-show`, `khs-print`, `transcripts-index`, `transcript-show`, `transcript-snapshot-show`, `transcript-print` pada `resources/views/pages/operations/` |
| Route/Middleware/Provider | `routes/web.php`, `CheckPermission.php`, `AppServiceProvider.php` |
| Seeder | `database/seeders/AcademicPhase6Seeder.php`, `DatabaseSeeder.php` |
| Test | `tests/Feature/AcademicPhase6Test.php` |

---

## 7. Bukti Verifikasi

```text
php artisan migrate --force
  DONE  2026_12_06_000035_create_semester_results_table
  DONE  2026_12_06_000036_create_transcript_snapshots_table

php artisan test tests/Feature/AcademicPhase6Test.php
  Tests: 8 passed (35 assertions)

php artisan test
  Tests: 81 passed (427 assertions)
```

File Phase 6 telah lolos `vendor\bin\pint` pada file yang diubah.

Data aktual setelah seeding:

```text
roles=11
menus=47
hasil-akademik children=6
role_menu=275
academic.retake_ipk_policy=best
academic.graduation_min_ipk=2.00
```

Test Phase 6 mencakup:

1. Halaman KHS dan transkrip render.
2. IPS semester 1 = 3,50; IPS semester 2 = 2,50; IPK kumulatif dengan kebijakan terbaik = 3,33.
3. Kebijakan `latest` mengubah IPK kumulatif menjadi 3,00 pada skenario yang sama.
4. KHS mahasiswa tidak terlihat sebelum publikasi, terlihat dan dapat dicetak sesudah publikasi; KHS mahasiswa lain tidak terlihat.
5. Snapshot tetap `eligible` setelah grade dinamis diubah menjadi tidak lulus.
6. KRS menolak total 19 SKS ketika IPS semester sebelumnya 2,50 membatasi ke 18 SKS.
7. Seeder Phase 6 idempotent dan setting ter-seed.
8. Menu KHS/transkrip tampil di sidebar.

---

## 8. Penyimpangan dan Catatan Teknis

1. **KHS published dapat dihitung ulang.** Recompute mempertahankan flag publikasi, sehingga KHS yang sudah terpublikasi dapat berubah angkanya bila nilai published berubah (misalnya setelah reopen lalu publish ulang). Snapshot transkrip adalah mekanisme arsip yang benar-benar immutable.
2. **Syarat lulus adalah evaluasi, bukan transisi status otomatis.** Phase 6 tidak mengubah `students.status` menjadi `graduated` secara otomatis. Status tersebut tetap keputusan administratif terpisah.
3. **MK wajib hanya diterapkan bila kurikulum mahasiswa terisi.** Bila `curriculum_id` kosong, pemeriksaan MK wajib ditandai tidak diterapkan, bukan gagal.
4. **Kop resmi belum final.** PDF memakai nama aplikasi dari setting. Kop universitas, nomor dokumen, dan tanda tangan pejabat menunggu format resmi.
5. **Urutan semester memakai `start_date`.** IPK kumulatif sampai satu semester dihitung dari semester-semester yang `start_date`-nya lebih awal (atau sama dengan ID lebih kecil).
6. **Tidak ada unpublish KHS.** Koreksi dilakukan dengan menghitung ulang dari nilai published terbaru; snapshot lama tetap menjadi arsip pada titik waktu pembuatannya.

---

## 9. Risiko Terbuka

| Risiko | Dampak | Mitigasi |
|---|---|---|
| Belum ada Git | Perubahan tidak dapat di-diff/rollback | Commit baseline Phase 1.5 s.d. 6 |
| Format resmi KHS/transkrip belum final | PDF perlu penyesuaian kop/nomor/tanda tangan | Template dipisah dan memakai setting/data |
| Syarat kelulusan program beragam | Satu IPK minimum global dapat terlalu umum | `total_sks_required` per program sudah dipakai; perketat setting per prodi bila perlu |
| KHS published dapat berubah saat recompute | Dokumen yang sudah dicetak dapat berbeda dari database berjalan | Gunakan snapshot untuk arsip resmi |
| Data nilai nyata belum terisi | Hasil end-to-end belum teruji dengan data BAAK | Isi data resmi, publikasikan nilai, lalu hitung KHS |
| Status lulus mahasiswa tidak otomatis | Mahasiswa eligible tetap berstatus aktif di profil | Tetapkan workflow penetapan kelulusan terpisah sebelum dipakai operasional |

---

## 10. Gate Phase 7

Phase 7 (pendukung) membutuhkan keputusan:

1. **OQ-10/OQ-37/OQ-38** — ruang lingkup keuangan, sumber tagihan, dan bukti pembayaran.
2. **OQ-39 s.d. OQ-43** — pengumuman: target audiens, jadwal tayang, status baca, dan kanal notifikasi.
3. Cakupan laporan resmi dan format ekspornya.
4. Apakah notifikasi awal cukup database/in-app atau perlu email/WhatsApp.
5. Statistik dashboard per role yang resmi dipakai pimpinan.

Setelah keputusan itu dicatat, modul keuangan, pengumuman, laporan, dan notifikasi dapat dibangun tanpa mengunci kebijakan yang salah.
