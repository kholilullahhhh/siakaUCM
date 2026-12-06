# SIAKA — Open Questions & Decision Log

**Produk:** SIAKA (Sistem Informasi Akademik) Universitas Cokroaminoto Makassar
**Versi:** 0.1 (perencanaan)
**Tanggal:** 6 Desember 2026
**Status:** Phase 2 selesai; OQ-01 dan OQ-02 sudah diputuskan, keputusan Phase 3 masih terbuka
**Basis:** `docs/SIAKA_PROJECT_AUDIT.md`, `docs/SIAKA_PRD.md`, `docs/SIAKA_DATABASE_DESIGN.md`, `docs/SIAKA_WORKFLOW.md`, `docs/SIAKA_ROLE_PERMISSION.md`, `docs/SIAKA_SYSTEM_ARCHITECTURE.md`, `docs/SIAKA_IMPLEMENTATION_ROADMAP.md`

> Dokumen ini adalah daftar keputusan yang **tidak boleh diasumsikan** oleh tim teknis. Setiap pertanyaan memiliki opsi, rekomendasi awal, dan fase yang terblokir. Jawaban dicatat di bagian Decision Log.

---

## 1. Cara Menggunakan Dokumen Ini

1. Product owner membaca setiap pertanyaan dan memilih opsi (atau mengusulkan opsi baru).
2. Jawaban ditulis di kolom **Keputusan** pada Decision Log (section 15).
3. Jika keputusan mengubah desain, perbarui dokumen terkait (DB/workflow/RBAC).
4. Item berprioritas **P0** wajib diputuskan sebelum fase yang disebut.
5. Item tanpa keputusan tidak boleh di-hardcode; gunakan setting/default yang aman dan tandai sebagai sementara.

### 1.1 Legenda prioritas

| Prioritas | Arti |
|---|---|
| **P0** | memblokir fase; tanpa keputusan, fase tidak boleh dimulai |
| **P1** | mempengaruhi desain; harus diputuskan sebelum modul terkait selesai |
| **P2** | dapat ditunda; default aman tersedia |
| **P3** | nice to have; tidak memblokir |

### 1.2 Legenda status

| Status | Arti |
|---|---|
| `OPEN` | belum diputuskan |
| `PROPOSED` | ada rekomendasi, menunggu persetujuan |
| `DECIDED` | sudah disetujui |
| `DEFERRED` | sengaja ditunda |

---

## 2. Ringkasan Keputusan P0

| ID | Pertanyaan | Blocking |
|---|---|---|
| OQ-01 | Role mapping: `admin` existing vs role baru | Phase 1.5 |
| OQ-02 | Registrasi publik mahasiswa | Phase 1.5 |
| OQ-03 | Format NIM | Phase 3 |
| OQ-04 | Format NIDN/NIP | Phase 3 |
| OQ-05 | Kode mata kuliah global atau per prodi | Phase 3 |
| OQ-06 | Akun login mahasiswa/dosen | Phase 3 |
| OQ-07 | Alur approval KRS | Phase 4 |
| OQ-08 | Batas SKS | Phase 4 |
| OQ-09 | Skala nilai dan bobot komponen | Phase 5 |
| OQ-10 | Apakah modul keuangan masuk scope | Phase 7 |

---

## 3. Kebijakan Akademik

### OQ-01 — Role mapping

**Prioritas:** P0 · **Status:** DECIDED · **Blocking:** Phase 1.5

**Konteks:** Role existing: `super-admin`, `admin`, `user`, `visitor`. Desain SIAKA mengusulkan role baru (`admin-akademik`, `pimpinan`, `admin-fakultas`, `admin-prodi`, `dosen`, `mahasiswa`, `admin-keuangan`).

**Opsi:**

- A. Pertahankan semua role existing; tambah role baru; `admin` diberi akses terbatas.
- B. Ubah `admin` menjadi `admin-akademik` (rename), role lain ditambah.
- C. Gunakan hanya role existing + `dosen`/`mahasiswa`, tanpa role granular.

**Rekomendasi:** A — paling aman, tidak merusak data/permission existing.

**Keputusan (6 Des 2026):** Opsi A. Tujuh role SIAKA baru ditambahkan; `admin` dipertahankan. Untuk Phase 2, `admin` diberi akses penuh ke master akademik agar operasional tidak terputus. Pembatasan `admin` dapat dilakukan pada Phase 3+ setelah role SIAKA terbukti dipakai.

**Dampak jika ditunda:** seeder permission tidak bisa final; sidebar role baru tidak tampil.

---

### OQ-02 — Registrasi publik

**Prioritas:** P0 · **Status:** DECIDED · **Blocking:** Phase 1.5

**Konteks:** `allow_registration` existing membuat user role `visitor`. SIAKA seharusnya membuat akun mahasiswa/dosen oleh admin.

**Opsi:**

- A. Nonaktifkan registrasi publik total.
- B. Aktifkan tetapi hanya untuk calon mahasiswa dengan verifikasi.
- C. Biarkan seperti sekarang.

**Rekomendasi:** A untuk fase awal.

**Keputusan (6 Des 2026):** Opsi A. `allow_registration` di-set `0`; endpoint registrasi menolak dan link daftar disembunyikan. Akun mahasiswa/dosen dibuat oleh admin.

**Dampak:** risiko akun liar dan data tidak valid.

---

### OQ-03 — Format NIM

**Prioritas:** P0 · **Status:** OPEN · **Blocking:** Phase 3

**Konteks:** NIM harus unik. Format memengaruhi validasi, import, dan tampilan.

**Opsi:**

- A. Bebas unik (divalidasi keunikan saja).
- B. Pola tetap, mis. `{tahun}{kode_prodi}{nomor}`.
- C. Pola dengan prefix angkatan + prodi + urut.

**Rekomendasi:** B/C dengan regex yang dapat dikonfigurasi di setting, bukan hardcode.

**Dampak:** import dan validasi harus disesuaikan.

---

### OQ-04 — Format NIDN/NIP

**Prioritas:** P0 · **Status:** OPEN · **Blocking:** Phase 3

**Opsi:**

- A. NIDN wajib, NIP opsional.
- B. Keduanya opsional.
- C. Salah satu wajib.

**Rekomendasi:** B dengan validasi unik jika diisi (banyak dosen mungkin belum punya NIDN).

---

### OQ-05 — Kode mata kuliah

**Prioritas:** P0 · **Status:** OPEN · **Blocking:** Phase 3

**Opsi:**

- A. Global unik (`courses.code` unique).
- B. Unik per prodi (`unique(study_program_id, code)`).

**Rekomendasi:** A untuk kesederhanaan, kecuali universitas sudah punya kode berbeda per prodi.

**Dampak:** mengubah constraint setelah data masuk lebih mahal.

---

### OQ-06 — Akun login mahasiswa/dosen

**Prioritas:** P0 · **Status:** OPEN · **Blocking:** Phase 3

**Opsi:**

- A. Otomatis dibuat saat mahasiswa/dosen dibuat.
- B. Dibuat manual oleh admin.
- C. Tidak dibuat pada fase awal.
- D. Dibuat via import dengan email.

**Rekomendasi:** B untuk fase awal, A setelah alur email/aktivasi jelas.

**Dampak:** memengaruhi `students.user_id`, notifikasi, dan keamanan.

---

### OQ-07 — Alur approval KRS

**Prioritas:** P0 · **Status:** OPEN · **Blocking:** Phase 4

**Opsi:**

- A. Dosen wali saja.
- B. Admin prodi saja.
- C. Dosen wali lalu admin prodi (dua level).
- D. Otomatis jika validasi lolos.

**Rekomendasi:** A untuk fase awal, dengan opsi C melalui setting.

**Dampak:** state machine, permission, dan UI approval.

---

### OQ-08 — Batas SKS

**Prioritas:** P0 · **Status:** OPEN · **Blocking:** Phase 4

**Konteks:** Batas dapat tetap atau berbasis IPS.

**Opsi:**

- A. Tetap (mis. 24 SKS).
- B. Berbasis IPS (contoh: <3.0 = 18, 3.0–3.49 = 21, ≥3.5 = 24).
- C. Tetap per semester dengan pengecualian manual.

**Rekomendasi:** B dengan setting JSON yang dapat diubah.

**Dampak:** validasi KRS dan test.

---

### OQ-09 — Skala nilai dan bobot

**Prioritas:** P0 · **Status:** OPEN · **Blocking:** Phase 5

**Konteks:** Konversi angka ke huruf dan bobot komponen harus disepakati.

**Opsi:**

- A. Skala standar kampus (perlu data resmi).
- B. Skala default usulan dokumen (A–E dengan A- dan B+).
- C. Skala per prodi.

**Rekomendasi:** B sementara, A setelah data resmi; simpan di `grade_scales`.

**Dampak:** KHS/transkrip dan perhitungan IPK.

---

### OQ-10 — Modul keuangan

**Prioritas:** P0 · **Status:** OPEN · **Blocking:** Phase 7

**Opsi:**

- A. Masuk scope (tagihan + pembayaran manual + verifikasi).
- B. Hanya informasi tagihan read-only dari sistem lain.
- C. Tidak termasuk.

**Rekomendasi:** A jika belum ada sistem keuangan; C jika sudah ada integrasi.

**Dampak:** tabel, menu, laporan, dan syarat registrasi.

---

## 4. Organisasi dan Data Scope

### OQ-11 — Struktur fakultas/prodi

**Prioritas:** P1 · **Status:** OPEN · **Blocking:** Phase 2

**Pertanyaan:** Berapa fakultas dan prodi saat ini? Apakah ada prodi lintas fakultas atau program bersama?

**Rekomendasi:** mulai dari data resmi; rancang relasi satu prodi → satu fakultas, jenjang terpisah.

---

### OQ-12 — Scope admin fakultas/prodi

**Prioritas:** P1 · **Status:** OPEN · **Blocking:** Phase 2–3

**Opsi:**

- A. Admin fakultas read-only, admin prodi operasional.
- B. Keduanya operasional sesuai scope.
- C. Hanya admin akademik yang operasional.

**Rekomendasi:** B dengan policy ketat.

---

### OQ-13 — Multi-role user

**Prioritas:** P1 · **Status:** OPEN · **Blocking:** Phase 2

**Konteks:** Skema `users.role_id` hanya satu role.

**Opsi:**

- A. Tetap satu role.
- B. Tambah pivot `role_user` (perubahan skema RBAC).

**Rekomendasi:** A untuk fase awal; B hanya jika benar-benar dibutuhkan.

**Dampak:** perubahan besar pada RBAC dan UI.

---

### OQ-14 — Multi-home dosen

**Prioritas:** P2 · **Status:** OPEN · **Blocking:** Phase 3

**Pertanyaan:** Apakah dosen boleh menjadi home base lebih dari satu prodi?

**Rekomendasi:** satu home base + teaching assignment lintas prodi.

---

### OQ-15 — Status akademik mahasiswa

**Prioritas:** P1 · **Status:** OPEN · **Blocking:** Phase 3

**Opsi:**

- A. Enum tetap: `active`, `leave`, `inactive`, `graduated`, `dropped_out`.
- B. Tabel referensi yang dapat dikustomisasi.

**Rekomendasi:** A; tambah nilai hanya melalui migration jika perlu.

---

## 5. Kurikulum dan Kelas

### OQ-16 — Versi kurikulum

**Prioritas:** P1 · **Status:** OPEN · **Blocking:** Phase 3

**Pertanyaan:** Apakah mahasiswa terikat pada kurikulum angkatannya atau kurikulum aktif terbaru?

**Rekomendasi:** kurikulum angkatan, dengan opsi perpindahan yang dicatat.

---

### OQ-17 — MK wajib/pilihan dan konsentrasi

**Prioritas:** P1 · **Status:** OPEN · **Blocking:** Phase 3

**Pertanyaan:** Apakah ada konsentrasi/peminatan? Jika ya, perlu tabel peminatan dan aturan pemilihan MK.

**Rekomendasi:** tunda konsentrasi ke fase lanjut jika belum ada data.

---

### OQ-18 — Prasyarat

**Prioritas:** P1 · **Status:** OPEN · **Blocking:** Phase 4

**Pertanyaan:** Apakah prasyarat memakai nilai minimum (mis. minimal C) atau hanya lulus?

**Rekomendasi:** dukung `minimum_grade` opsional.

---

### OQ-19 — Kelas paralel dan kapasitas

**Prioritas:** P1 · **Status:** OPEN · **Blocking:** Phase 4

**Pertanyaan:** Apakah kapasitas kelas harus ≤ kapasitas ruangan, atau boleh lebih dengan alasan?

**Rekomendasi:** validasi ≤ kapasitas ruangan; pengecualian manual dicatat.

---

### OQ-20 — Konflik jadwal

**Prioritas:** P1 · **Status:** OPEN · **Blocking:** Phase 4

**Pertanyaan:** Apakah satu kelas boleh punya lebih dari satu jadwal (mis. teori + praktikum)?

**Rekomendasi:** ya, `schedules` mendukung banyak baris per kelas.

---

## 6. Registrasi dan KRS

### OQ-21 — Persyaratan registrasi

**Prioritas:** P1 · **Status:** OPEN · **Blocking:** Phase 4

**Opsi:**

- A. Status aktif saja.
- B. Status aktif + bebas administrasi keuangan.
- C. Status aktif + bebas keuangan + bebas pustaka.

**Rekomendasi:** A untuk fase awal; B/C melalui setting.

---

### OQ-22 — Dua level verifikasi registrasi

**Prioritas:** P1 · **Status:** OPEN · **Blocking:** Phase 4

**Pertanyaan:** Apakah `verified` dan `approved` perlu dipisah?

**Rekomendasi:** sederhanakan menjadi submitted → approved/rejected jika tidak ada dua petugas berbeda.

---

### OQ-23 — Revisi KRS setelah approved

**Prioritas:** P1 · **Status:** OPEN · **Blocking:** Phase 4

**Opsi:**

- A. Tidak boleh.
- B. Boleh dalam periode KRS dengan izin admin prodi.
- C. Boleh kapan saja dengan izin admin akademik.

**Rekomendasi:** B.

---

### OQ-24 — Drop kelas

**Prioritas:** P1 · **Status:** OPEN · **Blocking:** Phase 4

**Pertanyaan:** Apakah mahasiswa dapat drop kelas setelah KRS approved? Apakah memengaruhi UKT/nilai?

**Rekomendasi:** boleh dalam periode tertentu, tercatat, tidak menghapus histori.

---

### OQ-25 — Mata kuliah yang sudah lulus

**Prioritas:** P1 · **Status:** OPEN · **Blocking:** Phase 4

**Pertanyaan:** Apakah boleh diambil ulang untuk perbaikan nilai? Bagaimana dampaknya ke IPK?

**Rekomendasi:** boleh dengan kebijakan nilai terbaik, tercatat di transkrip.

---

### OQ-26 — Konkurensi kuota

**Prioritas:** P2 · **Status:** OPEN · **Blocking:** Phase 4

**Pertanyaan:** Apakah kuota dikunci saat submit atau saat approve?

**Rekomendasi:** cek saat submit, lock saat approve.

---

## 7. Presensi dan Penilaian

### OQ-27 — Minimum kehadiran

**Prioritas:** P1 · **Status:** OPEN · **Blocking:** Phase 5

**Pertanyaan:** Apakah ada minimum kehadiran (mis. 75%)? Apakah memblokir nilai/finalisasi?

**Rekomendasi:** setting `academic.min_attendance_percentage`, validasi informatif dulu, blokir setelah kebijakan jelas.

---

### OQ-28 — Bobot komponen

**Prioritas:** P1 · **Status:** OPEN · **Blocking:** Phase 5

**Pertanyaan:** Apakah bobot ditentukan per kelas oleh dosen atau seragam per prodi?

**Rekomendasi:** per kelas dengan validasi total 100%.

---

### OQ-29 — Nilai akhir dan pembulatan

**Prioritas:** P1 · **Status:** OPEN · **Blocking:** Phase 5

**Pertanyaan:** Berapa presisi dan aturan pembulatan?

**Rekomendasi:** simpan decimal(5,2), tampilkan 2 desimal, konversi memakai batas yang disepakati.

---

### OQ-30 — Publikasi nilai

**Prioritas:** P1 · **Status:** OPEN · **Blocking:** Phase 5

**Opsi:**

- A. Finalisasi langsung terlihat mahasiswa.
- B. Perlu publikasi terpisah oleh admin prodi.

**Rekomendasi:** B.

---

### OQ-31 — Reopen nilai

**Prioritas:** P1 · **Status:** OPEN · **Blocking:** Phase 5

**Pertanyaan:** Siapa yang boleh reopen, dan apakah nilai lama disimpan?

**Rekomendasi:** admin akademik/prodi, alasan wajib, riwayat nilai lama disimpan di activity log.

---

### OQ-32 — Nilai belum lengkap

**Prioritas:** P2 · **Status:** OPEN · **Blocking:** Phase 5

**Pertanyaan:** Apakah finalisasi boleh dengan komponen kosong (dianggap 0) atau harus lengkap?

**Rekomendasi:** harus lengkap; jika tidak, gunakan status khusus.

---

## 8. Hasil Akademik

### OQ-33 — Nilai MK ulang

**Prioritas:** P1 · **Status:** OPEN · **Blocking:** Phase 6

**Opsi:**

- A. Nilai terbaik.
- B. Nilai terakhir.
- C. Keduanya ditampilkan, IPK memakai kebijakan tertentu.

**Rekomendasi:** C dengan setting.

---

### OQ-34 — Syarat kelulusan

**Prioritas:** P1 · **Status:** OPEN · **Blocking:** Phase 6

**Pertanyaan:** Total SKS, IPK minimum, MK wajib, dan status lain?

**Rekomendasi:** simpan di prodi/kurikulum + setting; validasi di service.

---

### OQ-35 — Format KHS/transkrip

**Prioritas:** P1 · **Status:** OPEN · **Blocking:** Phase 6

**Pertanyaan:** Apakah ada format resmi, tanda tangan, kop, dan nomor dokumen?

**Rekomendasi:** sediakan template yang dapat disesuaikan; jangan hardcode kop.

---

### OQ-36 — Snapshot transkrip

**Prioritas:** P2 · **Status:** OPEN · **Blocking:** Phase 6

**Pertanyaan:** Apakah transkrip resmi perlu snapshot agar tidak berubah?

**Rekomendasi:** ya untuk arsip kelulusan; opsional untuk transkrip sementara.

---

## 9. Keuangan

### OQ-37 — Sumber tagihan

**Prioritas:** P1 · **Status:** OPEN · **Blocking:** Phase 7

**Pertanyaan:** Apakah tagihan dibuat manual, otomatis per semester, atau dari sistem eksternal?

**Rekomendasi:** manual/generate per semester; integrasi eksternal nanti.

---

### OQ-38 — Bukti pembayaran

**Prioritas:** P1 · **Status:** OPEN · **Blocking:** Phase 7

**Pertanyaan:** Apakah upload bukti diperlukan? Apakah file bersifat privat?

**Rekomendasi:** ya, privat + akses via controller ber-otorisasi.

---

### OQ-39 — Keuangan sebagai syarat KRS

**Prioritas:** P1 · **Status:** OPEN · **Blocking:** Phase 7

**Pertanyaan:** Apakah status pembayaran memblokir registrasi/KRS?

**Rekomendasi:** dapat dikonfigurasi, default tidak memblokir sampai kebijakan jelas.

---

### OQ-40 — Payment gateway

**Prioritas:** P2 · **Status:** DEFERRED · **Blocking:** —

**Rekomendasi:** out of scope sampai ada spesifikasi dan kontrak.

---

## 10. Integrasi dan Operasional

### OQ-41 — PDDikti

**Prioritas:** P2 · **Status:** DEFERRED · **Blocking:** —

**Pertanyaan:** Apakah perlu integrasi/export PDDikti?

**Rekomendasi:** tunda; siapkan struktur data yang kompatibel.

---

### OQ-42 — SSO kampus

**Prioritas:** P2 · **Status:** DEFERRED · **Blocking:** —

**Rekomendasi:** tunda sampai ada API/identitas resmi.

---

### OQ-43 — Notifikasi eksternal

**Prioritas:** P2 · **Status:** OPEN · **Blocking:** Phase 7

**Pertanyaan:** Apakah perlu WhatsApp/SMS/email?

**Rekomendasi:** in-app dulu; email jika SMTP tersedia; WhatsApp nanti.

---

### OQ-44 — Retensi audit log

**Prioritas:** P2 · **Status:** OPEN · **Blocking:** Phase 8

**Pertanyaan:** Berapa lama audit log disimpan?

**Rekomendasi:** minimal 1 tahun akademik; arsipkan jika besar.

---

### OQ-45 — Backup dan restore

**Prioritas:** P1 · **Status:** OPEN · **Blocking:** Phase 8

**Pertanyaan:** Siapa pemilik backup, frekuensi, dan lokasi?

**Rekomendasi:** harian + uji restore bulanan.

---

### OQ-46 — Locale dan format tanggal

**Prioritas:** P3 · **Status:** OPEN · **Blocking:** —

**Pertanyaan:** Apakah `APP_LOCALE=id` dan format `d/m/Y`?

**Rekomendasi:** ya untuk konsistensi UI Indonesia.

---

### OQ-47 — API publik

**Prioritas:** P2 · **Status:** OPEN · **Blocking:** Phase 8

**Pertanyaan:** Apakah perlu API untuk mobile/eksternal?

**Rekomendasi:** setelah web stabil; Sanctum + rate limit.

---

### OQ-48 — Import mode

**Prioritas:** P2 · **Status:** OPEN · **Blocking:** Phase 3

**Pertanyaan:** Import all-or-nothing atau partial success?

**Rekomendasi:** partial dengan error report, tetapi validasi baris invalid tidak disimpan.

---

### OQ-49 — Operator akademik

**Prioritas:** P2 · **Status:** OPEN · **Blocking:** Phase 1.5

**Pertanyaan:** Apakah perlu role operator dengan akses input terbatas?

**Rekomendasi:** tunda; mulai dari role yang ada.

---

### OQ-50 — Nama universitas dan identitas

**Prioritas:** P1 · **Status:** OPEN · **Blocking:** Phase 2

**Pertanyaan:** Data resmi nama, alamat, logo, akreditasi, dan kontak?

**Rekomendasi:** isi dari data resmi, bukan placeholder.

---

## 11. Keputusan Teknis

### OQ-51 — Namespace domain

**Prioritas:** P2 · **Status:** PROPOSED · **Blocking:** Phase 2

**Opsi:** subfolder (`app/Models/Academic/...`) vs root.

**Rekomendasi:** subfolder untuk modularitas.

---

### OQ-52 — Soft delete vs arsip

**Prioritas:** P1 · **Status:** OPEN · **Blocking:** Phase 2

**Pertanyaan:** Tabel mana yang memakai soft delete?

**Rekomendasi:** master (`faculties`, `study_programs`, `students`, `lecturers`, `courses`, `curriculums`, `rooms`) memakai soft delete; transaksi memakai status.

---

### OQ-53 — Unique index `role_menu`

**Prioritas:** P1 · **Status:** PROPOSED · **Blocking:** Phase 1.5

**Rekomendasi:** tambah setelah dedupe; lihat audit F-04.

---

### OQ-54 — Action map middleware

**Prioritas:** P1 · **Status:** PROPOSED · **Blocking:** Phase 1.5

**Rekomendasi:** parameter action eksplisit + fallback peta existing.

---

### OQ-55 — Activity log permission

**Prioritas:** P1 · **Status:** PROPOSED · **Blocking:** Phase 1.5

**Rekomendasi:** batasi ke `super-admin` dan `admin-akademik`.

---

## 12. Matriks Dampak Keputusan

| Keputusan | DB | Workflow | RBAC | UI | Test |
|---|---|---|---|---|---|
| OQ-01 role | sedikit | — | tinggi | tinggi | tinggi |
| OQ-05 kode MK | tinggi | sedang | — | rendah | sedang |
| OQ-07 approval KRS | rendah | tinggi | tinggi | tinggi | tinggi |
| OQ-08 batas SKS | rendah | tinggi | — | sedang | tinggi |
| OQ-09 skala nilai | sedang | tinggi | — | sedang | tinggi |
| OQ-10 keuangan | tinggi | tinggi | tinggi | tinggi | tinggi |
| OQ-13 multi-role | tinggi | rendah | tinggi | tinggi | tinggi |
| OQ-21 syarat registrasi | rendah | tinggi | — | sedang | tinggi |
| OQ-30 publikasi nilai | rendah | tinggi | sedang | sedang | tinggi |
| OQ-33 nilai ulang | rendah | tinggi | — | sedang | tinggi |

---

## 13. Rekomendasi Default Sementara (Jika Keputusan Belum Ada)

Nilai berikut **bukan keputusan resmi**; hanya default aman agar pengembangan tidak berhenti. Semua harus dapat diubah lewat setting.

| Setting | Default sementara | Catatan |
|---|---|---|
| `academic.max_sks_default` | 24 | konfirmasi |
| `academic.max_sks_by_ips` | 18/21/24 | konfirmasi |
| `academic.min_attendance_percentage` | 75 | informatif dulu |
| `academic.registration_requires_payment` | 0 | tidak memblokir |
| `academic.krs_requires_advisor_approval` | 1 | sesuai workflow |
| `academic.grade_publish_requires_finalization` | 1 | aman |
| `academic.allow_grade_reopen` | 0 | ketat |
| `academic.active_curriculum_only` | 1 | aman |
| `academic.default_grade_scale` | `default` | seed contoh |

---

## 14. Cara Menutup Pertanyaan

1. Tentukan pemilik keputusan (product owner/SME).
2. Pilih opsi atau tulis opsi baru.
3. Catat alasan singkat.
4. Perbarui status menjadi `DECIDED`.
5. Jika mengubah desain, buat perubahan dokumen terkait.
6. Jika perlu migration, buat task terpisah dengan fase yang jelas.

---

## 15. Decision Log

| ID | Keputusan | Opsi dipilih | Oleh | Tanggal | Status |
|---|---|---|---|---|---|
| OQ-01 | Role mapping | A — pertahankan role existing + 7 role SIAKA; `admin` tetap | Product Owner | 6 Des 2026 | DECIDED |
| OQ-02 | Registrasi publik | A — nonaktifkan; akun dibuat admin | Product Owner | 6 Des 2026 | DECIDED |
| OQ-03 | Format NIM | — | — | — | OPEN |
| OQ-04 | Format NIDN/NIP | — | — | — | OPEN |
| OQ-05 | Kode MK | — | — | — | OPEN |
| OQ-06 | Akun mahasiswa/dosen | — | — | — | OPEN |
| OQ-07 | Approval KRS | — | — | — | OPEN |
| OQ-08 | Batas SKS | — | — | — | OPEN |
| OQ-09 | Skala nilai | — | — | — | OPEN |
| OQ-10 | Modul keuangan | — | — | — | OPEN |
| OQ-21 | Syarat registrasi | — | — | — | OPEN |
| OQ-30 | Publikasi nilai | — | — | — | OPEN |
| OQ-33 | Nilai MK ulang | — | — | — | OPEN |
| OQ-53 | Unique role_menu | — | — | — | PROPOSED |
| OQ-54 | Action map | — | — | — | PROPOSED |
| OQ-55 | Activity log permission | — | — | — | PROPOSED |

> Tambahkan baris saat keputusan diambil. Jangan menghapus riwayat.

---

## 16. Minimum Keputusan Sebelum Phase 2

Phase 2 (master akademik) dapat dimulai tanpa menjawab semua pertanyaan, tetapi **wajib** memiliki keputusan berikut:

1. **OQ-01** — role mapping. **DECIDED 6 Des 2026:** opsi A.
2. **OQ-02** — registrasi publik. **DECIDED 6 Des 2026:** opsi A.
3. **OQ-50** — identitas universitas. **OPEN:** Phase 2 inti berjalan dengan placeholder; settings final menunggu.
4. **OQ-11** — struktur fakultas/prodi. **OPEN:** CRUD tersedia dan dikosongkan; data resmi menunggu.

Phase 2 inti sudah selesai tanpa mengisi data fakultas/prodi resmi. Pengisian data dan settings identitas tetap menunggu OQ-11/OQ-50.

Phase 3 membutuhkan OQ-03, OQ-04, OQ-05, OQ-06.
Phase 4 membutuhkan OQ-07, OQ-08, OQ-21, OQ-22, OQ-23.
Phase 5 membutuhkan OQ-09, OQ-27, OQ-28, OQ-30, OQ-31.
Phase 6 membutuhkan OQ-33, OQ-34, OQ-35.
Phase 7 membutuhkan OQ-10, OQ-37, OQ-38, OQ-43.

---

## 17. Penutup

Dokumen ini adalah **gate** antara perencanaan dan implementasi. Phase 2 sudah selesai untuk scope master akademik inti. Phase 3 hanya boleh dimulai setelah OQ-03, OQ-04, OQ-05, dan OQ-06 diputuskan.

Setelah keputusan dicatat, dokumen PRD/DB/workflow/RBAC harus diperbarui agar tidak ada perbedaan antara keputusan dan implementasi.
