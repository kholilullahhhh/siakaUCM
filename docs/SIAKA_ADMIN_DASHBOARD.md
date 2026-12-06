# SIAKA — Admin Dashboard Documentation

**Tanggal:** 6 Desember 2026  
**Cakupan:** Dashboard administrator untuk role admin (`super-admin`, `admin`, `admin-akademik`, `pimpinan`, `admin-fakultas`, `admin-prodi`, `admin-keuangan`). Dashboard dosen/mahasiswa tetap memakai view user existing.

---

## 1. Tujuan

Dashboard administrator menjadi satu halaman ringkasan operasional Universitas Cokroaminoto Makassar berdasarkan data database aktual. Tidak ada angka dummy/statis pada widget produksi. Setiap statistik berasal dari repository agregat dan tunduk pada scope role pengguna.

---

## 2. Widget dan Sumber Data

| Widget | Sumber data | Catatan |
|---|---|---|
| Header semester/tahun aktif | `semesters.is_active`, `academic_years` | Dipilih dari database; filter dapat menggantinya |
| Total Mahasiswa | `students` | Seluruh record dalam scope |
| Mahasiswa Aktif | `students.status = active` |  |
| Mahasiswa Nonaktif | `students.status = inactive` |  |
| Mahasiswa Cuti | `students.status = leave` |  |
| Total Dosen | `lecturers.is_active = true` | Dalam scope |
| Total Fakultas | `faculties.is_active = true` | Dalam scope |
| Total Program Studi | `study_programs.is_active = true` | Dapat difilter fakultas |
| Total Mata Kuliah | `courses.is_active = true` | Dapat difilter prodi |
| Kelas Semester Ini | `class_offerings.is_active` pada semester terpilih |  |
| Grafik mahasiswa per angkatan | `students.entry_year` GROUP BY | Area chart |
| Distribusi fakultas | join `students → study_programs → faculties` | Bar chart |
| Distribusi program studi | join `students → study_programs` | Donut chart |
| Distribusi status | `students.status` GROUP BY | Donut chart |
| Ringkasan akademik | `student_registrations`, `study_plan_cards`, `class_offerings` | Berdasarkan semester terpilih |
| Statistik presensi | `attendances` join sesi/offering | Donut chart + persentase hadir |
| Aktivitas terbaru | `activity_logs` existing | Tanpa sistem audit baru |
| Informasi akademik | `semesters`, `academic_calendars` | Periode registrasi/KRS dari semester; agenda dari kalender |
| Quick Action | Route existing + permission menu | Hanya tampil bila pengguna memiliki permission |

---

## 3. Rumus Perhitungan

- **Mahasiswa belum registrasi selesai** = mahasiswa aktif dalam scope − registrasi semester berstatus `approved` pada semester terpilih; hasilnya tidak pernah negatif.
- **Persentase kehadiran** = `COUNT(attendances.status = hadir) / COUNT(attendances) × 100`, khusus catatan pada sesi dalam semester terpilih. Semester tanpa catatan menghasilkan `0%` dan empty state.
- **Perubahan antarperiode tidak ditampilkan sebagai persentase** kecuali dapat dihitung dari histori yang tersedia. Dashboard hanya menampilkan keterangan kontekstual seperti status aktif dan semester pilihan.

---

## 4. Filter

Filter GET:

- `academic_year_id`
- `semester_id`
- `faculty_id`
- `study_program_id`

Perilaku:

1. Semester terpilih valid digunakan; bila tidak dipilih, semester aktif database dipakai.
2. Bila tahun akademik dipilih tetapi semester aktif berada di luar tahun itu, semester pertama pada tahun tersebut (urut tanggal terbaru) dipakai.
3. ID yang tidak ada pada daftar opsi dalam scope diabaikan backend.
4. Program studi yang tidak berada pada fakultas terpilih diabaikan.
5. Nilai pilihan dipertahankan oleh form, dan tombol Reset mengarah ke dashboard tanpa query.

---

## 5. Permission dan Scope

Route dashboard tetap di balik autentikasi existing. Kebijakan data diterapkan oleh repository melalui `AcademicScope`:

- `super-admin`, `admin`, `admin-akademik`, `pimpinan`: semua data dalam filter.
- `admin-keuangan`: statistik umum lintas unit untuk dashboard admin, dan data keuangan penuh pada modul keuangan.
- `admin-fakultas`: hanya fakultasnya.
- `admin-prodi`: hanya program studinya.
- Callback dosen/mahasiswa tidak diarahkan ke dashboard admin; mereka tetap menerima dashboard user.

Quick action hanya dirender bila `User::hasPermission(menuSlug, action)` benar. Route tujuan adalah route existing; tidak ada link placeholder.

---

## 6. Struktur File

| Lapisan | File |
|---|---|
| Contract | `app/Contracts/Repositories/DashboardRepository.php` |
| Repository | `app/Repositories/DashboardRepository.php` |
| Service | `app/Services/DashboardService.php` |
| Controller | `app/Http/Controllers/DashboardController.php` |
| View admin | `resources/views/pages/dashboard/admin.blade.php` |
| View user | `resources/views/pages/dashboard/user.blade.php` (tetap memakai ringkasan lama) |
| Test | `tests/Feature/DashboardAdminTest.php` |

Repository hanya berisi query agregat/join. Service menormalisasi filter, memilih semester, memformat data chart/aktivitas/quick action, dan mempertahankan `summary()` untuk dashboard user. Controller hanya meneruskan filter dan memilih view.

---

## 7. Strategi Cache dan Performa

Dashboard **tidak memakai cache statistik**. Alasannya:

- angka harus mencerminkan database aktual saat halaman dibuka;
- kombinasi filter/scope banyak;
- repository memakai aggregate (`COUNT`, `GROUP BY`, join terbatas) dan tidak memuat seluruh record hanya untuk menghitung.

Data option semester/fakultas/prodi juga diambil dalam scope. Chart menerima array teragregasi dari service ke Blade; tidak ada query di Blade.

Bila volume data produksi sangat besar, langkah optimasi berikutnya adalah query count khusus pada repository dan pagination untuk daftar aktivitas, bukan menambah cache tanpa invalidasi.

---

## 8. Empty State

Dashboard tetap render bila data kosong:

- statistik 0;
- grafik menampilkan pesan “Belum ada data…”;
- semester kosong menampilkan “Belum ada semester aktif”;
- kalender dan aktivitas menampilkan empty state.

---

## 9. Hasil Testing

DashboardAdminTest mencakup:

1. Guest diarahkan ke login.
2. Database kosong menampilkan statistik nol dan tidak error.
3. Statistik mahasiswa/dosen/fakultas/prodi/mata kuliah/kelas sesuai data yang dibuat pada test.
4. Persentase presensi sesuai catatan.
5. Filter fakultas, program studi, dan semester berfungsi.
6. Admin prodi hanya melihat agregat prodinya.
7. Mahasiswa tetap menerima dashboard user, bukan dashboard administrator.

Perintah verifikasi:

```bash
php artisan test tests/Feature/DashboardAdminTest.php
php artisan test
vendor\bin\pint <file yang berubah>
```
