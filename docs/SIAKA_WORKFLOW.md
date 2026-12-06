# SIAKA — Workflow & Business Process

**Produk:** SIAKA (Sistem Informasi Akademik) Universitas Cokroaminoto Makassar
**Versi:** 0.1 (perencanaan)
**Tanggal:** 6 Desember 2026
**Status:** Draft untuk persetujuan Phase 1
**Basis:** `docs/SIAKA_PRD.md`, `docs/SIAKA_DATABASE_DESIGN.md`
**Dokumen terkait:** `SIAKA_ROLE_PERMISSION.md`, `SIAKA_SYSTEM_ARCHITECTURE.md`, `SIAKA_OPEN_QUESTIONS.md`

> Semua alur di dokumen ini adalah **usulan** yang mengikuti struktur data di `SIAKA_DATABASE_DESIGN.md`. Kebijakan akademik yang belum diputuskan ditandai **OPEN QUESTION** dan tidak dianggap final.

---

## 1. Aktor dan Peran

| Aktor | Role slug | Tanggung jawab utama |
|---|---|---|
| Super Admin | `super-admin` | konfigurasi sistem, RBAC, audit, backup |
| Admin Akademik | `admin-akademik` | operasional akademik lintas prodi |
| Pimpinan | `pimpinan` | monitoring dan laporan read-only |
| Admin Fakultas | `admin-fakultas` | data akademik dalam fakultas |
| Admin Prodi | `admin-prodi` | kurikulum, kelas, KRS, nilai prodi |
| Dosen | `dosen` | presensi, nilai, bimbingan KRS |
| Mahasiswa | `mahasiswa` | registrasi, KRS, melihat hasil |
| Admin Keuangan | `admin-keuangan` | tagihan dan verifikasi pembayaran |

Role existing `admin`, `user`, `visitor` dipetakan, bukan dihapus. Detail di `SIAKA_ROLE_PERMISSION.md`.

---

## 2. Use Case Diagram

```mermaid
flowchart LR
    subgraph Aktor
        SA([Super Admin])
        AA([Admin Akademik])
        PI([Pimpinan])
        AF([Admin Fakultas])
        AP([Admin Prodi])
        DS([Dosen])
        MH([Mahasiswa])
        AK([Admin Keuangan])
    end

    subgraph SIAKA["Sistem SIAKA"]
        UC1[Kelola role, menu, permission]
        UC2[Kelola identitas & konfigurasi akademik]
        UC3[Kelola fakultas & prodi]
        UC4[Kelola tahun akademik & semester]
        UC5[Kelola kalender akademik]
        UC6[Kelola gedung & ruangan]
        UC7[Kelola mahasiswa]
        UC8[Kelola dosen]
        UC9[Kelola kurikulum & mata kuliah]
        UC10[Kelola penawaran kelas & jadwal]
        UC11[Registrasi semester]
        UC12[Isi & ajukan KRS]
        UC13[Review & approval KRS]
        UC14[Kelola presensi]
        UC15[Input & finalisasi nilai]
        UC16[Lihat KHS & transkrip]
        UC17[Kelola tagihan & pembayaran]
        UC18[Kelola pengumuman]
        UC19[Lihat dashboard & laporan]
        UC20[Lihat audit log]
    end

    SA --> UC1
    SA --> UC2
    SA --> UC20
    AA --> UC2
    AA --> UC3
    AA --> UC4
    AA --> UC5
    AA --> UC6
    AA --> UC7
    AA --> UC8
    AA --> UC9
    AA --> UC10
    AA --> UC11
    AA --> UC15
    AA --> UC19
    AF --> UC7
    AF --> UC10
    AF --> UC19
    AP --> UC9
    AP --> UC10
    AP --> UC11
    AP --> UC13
    AP --> UC19
    DS --> UC13
    DS --> UC14
    DS --> UC15
    DS --> UC19
    MH --> UC11
    MH --> UC12
    MH --> UC16
    MH --> UC18
    PI --> UC19
    AK --> UC17
    AK --> UC19
```

**Catatan:** use case yang sama dapat memiliki hak berbeda per role (mis. Admin Akademik bisa create/update, Pimpinan hanya read). Matriks detail ada di `SIAKA_ROLE_PERMISSION.md`.

---

## 3. Siklus Akademik Tahunan (End-to-End)

```mermaid
flowchart TD
    A[Setup universitas, fakultas, prodi] --> B[Setup tahun akademik & semester]
    B --> C[Setup kurikulum & mata kuliah]
    C --> D[Penawaran kelas & jadwal]
    D --> E[Registrasi semester mahasiswa]
    E --> F{Registrasi valid?}
    F -- Tidak --> E1[Tolak / minta perbaikan]
    E1 --> E
    F -- Ya --> G[Periode KRS dibuka]
    G --> H[Mahasiswa menyusun KRS]
    H --> I[Validasi SKS, prasyarat, jadwal, kuota]
    I -- Gagal --> H
    I -- Lolos --> J[Submit KRS]
    J --> K[Review dosen wali / admin prodi]
    K -- Reject/Revisi --> H
    K -- Approve --> L[KRS final + class participants]
    L --> M[Perkuliahan & presensi]
    M --> N[Input komponen nilai]
    N --> O[Finalisasi nilai]
    O --> P[Publikasi nilai]
    P --> Q[KHS & IPS/IPK]
    Q --> R[Transkrip & kelulusan]
    R --> S[Laporan akademik]
```

Tahapan wajib memiliki audit log dan status yang jelas. Setiap transisi status harus melalui service, bukan update langsung dari controller.

---

## 4. Alur Registrasi Semester

### 4.1 Activity Diagram

```mermaid
flowchart TD
    Start([Mahasiswa login]) --> CekStatus{Cek status mahasiswa}
    CekStatus -- Tidak aktif --> Tolak1[Tampilkan pesan: status tidak memenuhi syarat]
    CekStatus -- Aktif/Cuti --> CekPeriode{Periode registrasi dibuka?}
    CekPeriode -- Tidak --> Tolak2[Tampilkan pesan: periode belum dibuka]
    CekPeriode -- Ya --> CekSyarat{Syarat administrasi terpenuhi?}
    CekSyarat -- Tidak --> TampilKurang[Tampilkan syarat yang kurang]
    CekSyarat -- Ya --> Buat[Simpan registrasi status draft]
    Buat --> Submit[Mahasiswa submit registrasi]
    Submit --> Verifikasi[Admin prodi/akademik verifikasi]
    Verifikasi --> Keputusan{Setujui?}
    Keputusan -- Tidak --> Reject[Status rejected + catatan]
    Reject --> Perbaiki[Mahasiswa perbaiki]
    Perbaiki --> Submit
    Keputusan -- Ya --> Approve[Status approved]
    Approve --> Aktif[Semester aktif untuk mahasiswa]
    Aktif --> End([KRS dapat diisi])
```

### 4.2 State Machine

```mermaid
stateDiagram-v2
    [*] --> draft
    draft --> submitted: submit
    submitted --> verified: verifikasi admin
    submitted --> rejected: tolak
    verified --> approved: approve
    verified --> rejected: tolak
    rejected --> draft: perbaiki
    approved --> [*]
```

Catatan: apakah `verified` dan `approved` perlu dipisah (dua level approval) adalah **OPEN QUESTION**. Jika tidak, state dapat disederhanakan menjadi `draft → submitted → approved/rejected`.

### 4.3 Aturan Validasi

1. Satu `student_registrations` per `(student_id, semester_id)` — unique.
2. Mahasiswa hanya dapat registrasi pada semester yang periodenya dibuka.
3. Status mahasiswa harus `active` (atau `leave` jika kebijakan mengizinkan cuti).
4. Syarat administrasi (mis. pembayaran) hanya dicek jika setting `academic.registration_requires_payment` aktif.
5. Registrasi `approved` membuka akses KRS.
6. Perubahan status setelah approved harus melalui service dan tercatat di `activity_logs`.

### 4.4 Titik Audit

| Aksi | Level | Data log |
|---|---|---|
| submit registrasi | info | student_id, semester_id |
| verify/approve/reject | warning | aktor, status lama/baru, catatan |
| perubahan status mahasiswa | warning | status lama/baru, alasan |

---

## 5. Alur KRS (Kartu Rencana Studi)

### 5.1 Activity Diagram

```mermaid
flowchart TD
    Start([Mahasiswa buka menu KRS]) --> CekReg{Registrasi approved?}
    CekReg -- Tidak --> Blokir1[Tampilkan: selesaikan registrasi]
    CekReg -- Ya --> CekJadwal{Periode KRS dibuka?}
    CekJadwal -- Tidak --> Blokir2[Tampilkan: di luar periode KRS]
    CekJadwal -- Ya --> Muat[Tampilkan kelas sesuai prodi & semester]
    Muat --> Pilih[Mahasiswa memilih kelas]
    Pilih --> Validasi[Validasi backend]
    Validasi --> V1{SKS total ≤ batas?}
    V1 -- Tidak --> Err1[Tolak: melebihi batas SKS]
    V1 -- Ya --> V2{Prasyarat lulus?}
    V2 -- Tidak --> Err2[Tolak: prasyarat belum lulus]
    V2 -- Ya --> V3{Sudah lulus MK?}
    V3 -- Ya --> Err3[Tolak: MK sudah lulus]
    V3 -- Tidak --> V4{Jadwal bentrok?}
    V4 -- Ya --> Err4[Tolak: jadwal bentrok]
    V4 -- Tidak --> V5{Kuota tersedia?}
    V5 -- Tidak --> Err5[Tolak: kelas penuh]
    V5 -- Ya --> Simpan[Simpan draft detail]
    Simpan --> Lagi{Tambah kelas lain?}
    Lagi -- Ya --> Pilih
    Lagi -- Tidak --> Submit[Submit KRS]
    Submit --> Review[Review dosen wali/admin prodi]
    Review --> Keputusan{Setujui?}
    Keputusan -- Reject --> Revisi[Status rejected + alasan]
    Revisi --> Pilih
    Keputusan -- Revisi --> Revisi
    Keputusan -- Approve --> Final[Status approved]
    Final --> Peserta[Generate class_participants]
    Peserta --> Cetak[Cetak KRS PDF]
    Cetak --> End([Selesai])
```

### 5.2 State Machine KRS

```mermaid
stateDiagram-v2
    [*] --> draft
    draft --> submitted: submit
    submitted --> approved: approve
    submitted --> rejected: reject
    submitted --> revised: minta revisi
    rejected --> draft: perbaiki
    revised --> draft: perbaiki
    approved --> revised: buka kembali (khusus)
    revised --> submitted: submit ulang
    rejected --> submitted: submit ulang
    approved --> [*]
```

Status `approved → revised` hanya boleh oleh role berwenang dan harus tercatat. Ini **OPEN QUESTION** apakah diizinkan.

### 5.3 Validasi KRS (urutan eksekusi di service)

| # | Validasi | Sumber data | Aksi jika gagal |
|---|---|---|---|
| 1 | Registrasi approved | `student_registrations` | tolak |
| 2 | Periode KRS | `semesters.krs_start/krs_end` | tolak |
| 3 | Kelas aktif & sesuai prodi | `class_offerings`, `courses` | tolak |
| 4 | Total SKS ≤ batas | setting `academic.max_sks_*` + IPS | tolak |
| 5 | Prasyarat lulus | `course_prerequisites`, `course_grades` | tolak |
| 6 | MK belum lulus | `course_grades` | tolak |
| 7 | Tidak bentrok jadwal | `schedules` kelas terpilih | tolak |
| 8 | Kuota tersedia | `class_participants` count vs `capacity` | tolak |
| 9 | Tidak duplikat kelas | `study_plan_details` | tolak |

Validasi 4–9 harus dijalankan **di backend** dalam satu transaksi saat submit. Frontend hanya menampilkan pesan lebih awal.

### 5.4 Sinkronisasi ke Peserta Kelas

Saat KRS berstatus `approved`:

1. Service membuka transaksi.
2. Untuk setiap `study_plan_detail` aktif, buat/aktifkan `class_participants`.
3. Cek ulang kuota di dalam transaksi (mencegah race condition).
4. Catat `study_plan_histories` + `activity_logs`.
5. Commit.

Jika salah satu langkah gagal, seluruh transaksi dibatalkan.

### 5.5 Batas SKS

Batas SKS **tidak boleh hardcode**. Usulan konfigurasi:

```text
academic.max_sks_default = 24
academic.max_sks_by_ips = {
  "0.00-2.99": 18,
  "3.00-3.49": 21,
  "3.50-4.00": 24
}
```

Angka di atas hanya contoh. Keputusan final ada di `SIAKA_OPEN_QUESTIONS.md`.

### 5.6 Titik Audit

| Aksi | Data log |
|---|---|
| create draft | mahasiswa, semester |
| tambah/hapus detail | class_offering_id, sks |
| submit | total SKS, jumlah MK |
| approve/reject/revise | aktor, alasan, status lama/baru |
| buka kembali | aktor, alasan |

---

## 6. Alur Perkuliahan dan Presensi

### 6.1 Activity Diagram

```mermaid
flowchart TD
    Start([Dosen login]) --> PilihKelas[Pilih kelas yang diampu]
    PilihKelas --> CekAkses{Punya teaching assignment?}
    CekAkses -- Tidak --> Tolak[Akses ditolak]
    CekAkses -- Ya --> BuatSesi[Buat sesi presensi: meeting_no, tanggal, topik]
    BuatSesi --> Buka[Buka sesi]
    Buka --> Input[Input status: hadir/izin/sakit/alpa]
    Input --> Simpan[Simpan presensi]
    Simpan --> Tutup[Tutup sesi]
    Tutup --> Rekap[Hitung rekap & persentase]
    Rekap --> Mahasiswa[Mahasiswa melihat presensi sendiri]
    Rekap --> Laporan[Laporan per kelas/prodi]
```

### 6.2 Aturan

1. Satu sesi per `(class_offering_id, meeting_no)`.
2. Presensi hanya untuk mahasiswa yang ada di `class_participants`.
3. Dosen hanya dapat mengelola kelas yang ada di `teaching_assignments` miliknya.
4. Koreksi presensi setelah sesi ditutup memerlukan role berwenang (Admin Prodi/Akademik) dan tercatat (`corrected_at`, `correction_note`, activity log).
5. Persentase kehadiran dihitung dari sesi yang sudah dilaksanakan, bukan seluruh rencana pertemuan.
6. Mahasiswa hanya melihat data sendiri.

### 6.3 State Sesi

```mermaid
stateDiagram-v2
    [*] --> scheduled
    scheduled --> open: buka sesi
    open --> closed: tutup sesi
    closed --> open: buka kembali (khusus)
    closed --> [*]
```

---

## 7. Alur Penilaian

### 7.1 Activity Diagram

```mermaid
flowchart TD
    Start([Dosen buka kelas]) --> CekKelas{Kelas diampu?}
    CekKelas -- Tidak --> Tolak[Akses ditolak]
    CekKelas -- Ya --> Setup[Tentukan komponen nilai & bobot]
    Setup --> CekBobot{Total bobot = 100%?}
    CekBobot -- Tidak --> Setup
    CekBobot -- Ya --> Input[Input nilai per komponen]
    Input --> Hitung[Hitung nilai akhir berbobot]
    Hitung --> Konversi[Konversi huruf & grade point dari grade_scales]
    Konversi --> CekFinal{Semua komponen lengkap?}
    CekFinal -- Tidak --> Input
    CekFinal -- Ya --> Finalisasi[Finalisasi nilai]
    Finalisasi --> Lock[Nilai terkunci]
    Lock --> Publikasi[Publikasi nilai]
    Publikasi --> KHS[Generate KHS & IPS/IPK]
    KHS --> Transkrip[Update transkrip]
    Transkrip --> End([Selesai])
```

### 7.2 State Machine Nilai

```mermaid
stateDiagram-v2
    [*] --> draft
    draft --> finalized: finalisasi
    finalized --> published: publikasi
    finalized --> draft: reopen (izin khusus)
    published --> finalized: reopen (izin khusus)
    published --> [*]
```

Aturan:

- `finalized` mengunci input komponen.
- `published` terlihat oleh mahasiswa.
- `reopen` membutuhkan permission khusus (`grades.reopen`) + alasan + audit.
- KHS hanya memakai `course_grades` berstatus `published` (atau `finalized` jika kebijakan mengizinkan). **OPEN QUESTION.**

### 7.3 Perhitungan Nilai

```text
final_score = Σ(score_i / max_score_i × weight_i)
letter_grade, grade_point = lookup(final_score, grade_scales)
mutu = sks × grade_point
IPS = Σ mutu semester / Σ sks semester
IPK = Σ mutu kumulatif / Σ sks kumulatif
```

Bobot dan skala nilai berasal dari konfigurasi, bukan hardcode. Skala nilai final harus disetujui universitas (**OPEN QUESTION**).

### 7.4 Validasi Penilaian

1. Dosen hanya kelas yang diampu.
2. Total bobot komponen aktif = 100%.
3. `score` antara 0 dan `max_score`.
4. Tidak boleh finalisasi jika ada komponen wajib yang belum lengkap (kebijakan dapat diatur).
5. Nilai final tidak dapat diubah tanpa `grades.reopen`.
6. Setiap finalisasi/publikasi/reopen tercatat di `activity_logs` dan `course_grades`.

### 7.5 Titik Audit

| Aksi | Data log |
|---|---|
| create/update komponen | bobot, tipe |
| input nilai | komponen, nilai lama/baru |
| finalisasi | aktor, waktu, jumlah mahasiswa |
| publikasi | aktor, waktu |
| reopen | aktor, alasan, nilai lama |

---

## 8. Alur KHS, Transkrip, dan Kelulusan

```mermaid
flowchart TD
    A[Nilai published] --> B[Ambil course_grades final per semester]
    B --> C[Hitung total SKS & mutu]
    C --> D[Hitung IPS semester]
    D --> E[Hitung IPK kumulatif]
    E --> F[Simpan semester_results]
    F --> G[Render KHS PDF]
    E --> H[Render transkrip]
    G --> I[Mahasiswa unduh]
    H --> I
    I --> J{Memenuhi syarat kelulusan?}
    J -- Ya --> K[Status lulus + arsip transkrip]
    J -- Tidak --> L[Lanjut semester]
```

Aturan:

1. KHS hanya memuat MK dengan nilai published.
2. MK yang diulang: tampilkan seluruh riwayat, gunakan nilai terbaik sesuai kebijakan (**OPEN QUESTION**).
3. IPK dihitung dari seluruh nilai final, bukan hanya semester berjalan.
4. Syarat kelulusan (total SKS, IPK minimum, MK wajib) berasal dari prodi/kurikulum dan kebijakan universitas.
5. Transkrip resmi dapat memakai `transcript_snapshots` agar tidak berubah setelah dicetak.

---

## 9. Alur Keuangan (Opsional, Phase 7)

```mermaid
flowchart TD
    A[Admin keuangan membuat jenis tagihan] --> B[Generate tagihan mahasiswa per semester]
    B --> C[Mahasiswa melihat tagihan]
    C --> D[Mahasiswa membayar / upload bukti]
    D --> E[Admin verifikasi]
    E --> F{Valid?}
    F -- Tidak --> G[Tolak + catatan]
    G --> D
    F -- Ya --> H[Status paid/partial]
    H --> I[Jika diaktifkan: membuka syarat registrasi/KRS]
```

Catatan: payment gateway **out of scope** fase awal. Jika keuangan menjadi syarat KRS, aturannya harus berupa setting, bukan hardcode.

---

## 10. Alur Pengumuman

```mermaid
flowchart LR
    A[Admin membuat pengumuman] --> B[Pilih audience: all/role/fakultas/prodi/angkatan/user]
    B --> C[Set jadwal tayang]
    C --> D[Simpan + target]
    D --> E[Pengumuman tampil sesuai target]
    E --> F[Mahasiswa/dosen membaca]
    F --> G[Catat read_at jika diaktifkan]
```

Aturan:

1. Pengumuman hanya tampil pada rentang `publish_start`–`publish_end`.
2. Target harus divalidasi di service.
3. Pengumuman nonaktif tidak ditampilkan.

---

## 11. Matriks Approval

| Proses | Pengaju | Reviewer | Approver | Escalation |
|---|---|---|---|---|
| Registrasi semester | Mahasiswa | Admin Prodi | Admin Akademik/Prodi | Admin Akademik |
| KRS | Mahasiswa | Dosen Wali | Dosen Wali atau Admin Prodi | Admin Akademik |
| Cuti/nonaktif | Mahasiswa/Admin | Admin Prodi | Admin Akademik | Pimpinan |
| Perubahan nilai setelah final | Dosen | Admin Prodi | Admin Akademik | Pimpinan |
| Koreksi presensi | Dosen | Admin Prodi | Admin Akademik | — |
| Verifikasi pembayaran | Mahasiswa | Admin Keuangan | Admin Keuangan | Pimpinan |
| Publikasi KHS | Sistem/Admin Prodi | Admin Prodi | Admin Akademik | — |

Approval KRS: apakah cukup dosen wali, atau harus admin prodi juga, adalah **OPEN QUESTION**.

---

## 12. Struktur Navigasi

### 12.1 Peta menu utama

```mermaid
flowchart TD
    Root[Sidebar SIAKA]
    Root --> Dash[Dashboard]
    Root --> Master[Master Data]
    Root --> Akademik[Akademik]
    Root --> Perkuliahan[Perkuliahan]
    Root --> Hasil[Hasil Akademik]
    Root --> Keuangan[Keuangan]
    Root --> Informasi[Informasi]
    Root --> Laporan[Laporan]
    Root --> Sistem[Sistem]

    Master --> M1[Fakultas]
    Master --> M2[Program Studi]
    Master --> M3[Jenjang]
    Master --> M4[Tahun Akademik]
    Master --> M5[Semester]
    Master --> M6[Kalender Akademik]
    Master --> M7[Gedung]
    Master --> M8[Ruangan]
    Master --> M9[Jenis Kelas]

    Akademik --> A1[Kurikulum]
    Akademik --> A2[Mata Kuliah]
    Akademik --> A3[Prasyarat]
    Akademik --> A4[Penawaran Kelas]
    Akademik --> A5[Jadwal]
    Akademik --> A6[Dosen]
    Akademik --> A7[Mahasiswa]
    Akademik --> A8[Dosen Wali]

    Perkuliahan --> P1[Registrasi Semester]
    Perkuliahan --> P2[KRS]
    Perkuliahan --> P3[Approval KRS]
    Perkuliahan --> P4[Presensi]

    Hasil --> H1[Komponen Nilai]
    Hasil --> H2[Input Nilai]
    Hasil --> H3[Finalisasi Nilai]
    Hasil --> H4[KHS]
    Hasil --> H5[Transkrip]

    Keuangan --> K1[Jenis Tagihan]
    Keuangan --> K2[Tagihan Mahasiswa]
    Keuangan --> K3[Pembayaran]

    Informasi --> I1[Pengumuman]
    Informasi --> I2[Notifikasi]

    Laporan --> L1[Laporan Mahasiswa]
    Laporan --> L2[Laporan Dosen]
    Laporan --> L3[Laporan Akademik]
    Laporan --> L4[Laporan Keuangan]

    Sistem --> S1[Users]
    Sistem --> S2[Roles]
    Sistem --> S3[Menus]
    Sistem --> S4[Permission]
    Sistem --> S5[Activity Log]
    Sistem --> S6[Settings]
```

### 12.2 Menu per role (ringkas)

| Role | Menu yang terlihat |
|---|---|
| `super-admin` | semua |
| `admin-akademik` | dashboard, master, akademik, perkuliahan, hasil, informasi, laporan |
| `pimpinan` | dashboard, laporan (read-only) |
| `admin-fakultas` | dashboard, mahasiswa, dosen, kelas, laporan (scope fakultas) |
| `admin-prodi` | dashboard, kurikulum, MK, kelas, jadwal, registrasi, KRS approval, presensi, nilai, KHS, laporan (scope prodi) |
| `dosen` | dashboard, jadwal, KRS bimbingan, presensi, nilai |
| `mahasiswa` | dashboard, registrasi, KRS, jadwal, presensi, KHS, transkrip, pengumuman |
| `admin-keuangan` | dashboard, tagihan, pembayaran, laporan keuangan |

Menu hanya tampil jika `role_menu.can_read = true` (perilaku view composer existing).

### 12.3 Slug menu yang diusulkan

| Menu | Slug | Parent |
|---|---|---|
| Dashboard | `dashboard` | — |
| Master Data | `master-data` | — |
| Fakultas | `faculties.index` | `master-data` |
| Program Studi | `study-programs.index` | `master-data` |
| Jenjang | `academic-levels.index` | `master-data` |
| Tahun Akademik | `academic-years.index` | `master-data` |
| Semester | `semesters.index` | `master-data` |
| Kalender Akademik | `academic-calendars.index` | `master-data` |
| Gedung | `buildings.index` | `master-data` |
| Ruangan | `rooms.index` | `master-data` |
| Jenis Kelas | `class-types.index` | `master-data` |
| Akademik | `akademik` | — |
| Kurikulum | `curriculums.index` | `akademik` |
| Mata Kuliah | `courses.index` | `akademik` |
| Prasyarat | `course-prerequisites.index` | `akademik` |
| Penawaran Kelas | `class-offerings.index` | `akademik` |
| Jadwal | `schedules.index` | `akademik` |
| Dosen | `lecturers.index` | `akademik` |
| Mahasiswa | `students.index` | `akademik` |
| Dosen Wali | `academic-advisors.index` | `akademik` |
| Registrasi Semester | `student-registrations.index` | `perkuliahan` |
| KRS | `study-plan-cards.index` | `perkuliahan` |
| Approval KRS | `study-plan-cards.approval` | `perkuliahan` |
| Presensi | `attendance-sessions.index` | `perkuliahan` |
| Komponen Nilai | `assessment-components.index` | `hasil-akademik` |
| Input Nilai | `course-grades.index` | `hasil-akademik` |
| Finalisasi Nilai | `course-grades.finalization` | `hasil-akademik` |
| KHS | `semester-results.index` | `hasil-akademik` |
| Transkrip | `transcripts.index` | `hasil-akademik` |
| Jenis Tagihan | `billing-types.index` | `keuangan` |
| Tagihan Mahasiswa | `student-bills.index` | `keuangan` |
| Pembayaran | `payment-records.index` | `keuangan` |
| Pengumuman | `announcements.index` | `informasi` |
| Laporan | `laporan` | — |
| Users | `users.index` | `sistem` |
| Roles | `roles.index` | `sistem` |
| Menus | `menus.index` | `sistem` |
| Permission | `permissions.index` | `sistem` |
| Activity Log | `activity-log.index` | `sistem` |
| Settings | `settings.index` | `sistem` |

Slug harus **sama persis** dengan `menus.slug` yang di-seed agar middleware `check.permission:{slug}` bekerja.

---

## 13. Notifikasi dan Titik Integrasi

| Event | Penerima | Kanal |
|---|---|---|
| Registrasi disetujui/ditolak | Mahasiswa | in-app/database |
| KRS perlu review | Dosen wali | in-app |
| KRS disetujui/ditolak | Mahasiswa | in-app |
| Nilai dipublikasikan | Mahasiswa | in-app |
| Nilai perlu finalisasi | Admin prodi | in-app |
| Tagihan baru | Mahasiswa | in-app |
| Pembayaran diverifikasi | Mahasiswa | in-app |
| Pengumuman baru | Target audience | in-app |

Implementasi fase awal: database notification. Email/WhatsApp menunggu keputusan (**OPEN QUESTION**).

---

## 14. Penanganan Error dan Edge Case

| Skenario | Perilaku |
|---|---|
| KRS bersamaan mengisi kelas terakhir | Transaksi + re-cek kuota; salah satu gagal dengan pesan jelas |
| Dosen menginput nilai setelah final | Ditolak kecuali `grades.reopen` |
| Mahasiswa pindah prodi di tengah semester | Histori dicatat; KRS baru mengikuti prodi baru |
| Kurikulum berubah | KRS/nilai lama tetap memakai snapshot |
| Semester aktif diganti | Hanya satu aktif; service menonaktifkan yang lama dalam transaksi |
| Kelas dibatalkan | Peserta dipindahkan/ditolak dengan catatan; audit |
| Mahasiswa cuti | Registrasi/KRS dibatasi sesuai kebijakan |
| Nilai belum lengkap | Finalisasi ditolak atau diberi status khusus sesuai kebijakan |
| Import Excel gagal sebagian | Validasi per baris; error report; tidak menyimpan baris invalid (atau mode all-or-nothing — OPEN QUESTION) |

---

## 15. Prinsip Implementasi Workflow

1. Semua transisi status melalui service, bukan controller/Blade.
2. Semua operasi multi-tabel memakai `DB::transaction`.
3. Validasi backend wajib, tidak boleh hanya frontend.
4. Setiap aksi kritikal menulis `activity_logs`.
5. Status disimpan sebagai enum/string terkontrol, bukan angka ajaib.
6. Snapshot data akademik pada hasil agar histori tidak berubah.
7. Data scope diterapkan di query, bukan hanya di tampilan.
8. Workflow yang belum diputuskan diberi setting/kebijakan, bukan hardcode.

---

## 16. Open Questions yang Mempengaruhi Workflow

1. Apakah approval KRS cukup dosen wali atau perlu admin prodi?
2. Apakah registrasi memerlukan dua level verifikasi?
3. Apakah mahasiswa boleh mengubah KRS setelah approved?
4. Apakah nilai `finalized` langsung terlihat atau harus `published`?
5. Apakah nilai MK ulang memakai nilai terbaik, terakhir, atau keduanya?
6. Apakah keuangan menjadi syarat registrasi/KRS?
7. Apakah presensi memengaruhi kelulusan MK (minimum kehadiran)?
8. Apakah dosen dapat mengajar lintas prodi tanpa batasan?
9. Apakah cuti dihitung sebagai semester aktif?
10. Apakah KRS dapat dibuka kembali setelah semester berjalan?

Daftar lengkap: `docs/SIAKA_OPEN_QUESTIONS.md`.
