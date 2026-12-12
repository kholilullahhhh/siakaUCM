# 🎓 SIAKA — Sistem Informasi Akademik Universitas Cokroaminoto Makassar

**Sistem Informasi Akademik Terintegrasi Universitas Cokroaminoto Makassar**

SIAKA (Sistem Informasi Akademik) merupakan aplikasi berbasis web yang dikembangkan untuk mendukung digitalisasi dan pengelolaan administrasi akademik Universitas Cokroaminoto Makassar. Sistem ini dirancang untuk mengintegrasikan berbagai aktivitas akademik dan administrasi universitas dalam satu platform yang terstruktur, terpusat, dan mudah digunakan.

Dibangun menggunakan Laravel dengan arsitektur **Service Repository Pattern**, sistem ini mengutamakan maintainability, scalability, security, dan efisiensi pengelolaan data perguruan tinggi.

---

## 🌟 Key Features

### 🏛️ 1. Academic Management System

Pengelolaan seluruh aktivitas akademik universitas secara terintegrasi.

- **Student Management** — Pengelolaan data mahasiswa, identitas, status akademik, dan riwayat pendidikan.
- **Lecturer Management** — Pengelolaan data dosen dan informasi akademik.
- **Faculty & Study Program** — Manajemen fakultas dan program studi.
- **Academic Year & Semester** — Pengaturan tahun akademik dan periode semester.
- **Curriculum Management** — Pengelolaan kurikulum dan struktur mata kuliah.
- **Course Management** — Pengelolaan mata kuliah, SKS, dan distribusi mata kuliah.
- **Class & Schedule Management** — Pengaturan kelas perkuliahan dan jadwal akademik.

### 📚 2. Student Academic Services

Fasilitas untuk mendukung proses administrasi akademik mahasiswa.

- **KRS (Kartu Rencana Studi)** — Pengisian rencana studi mahasiswa.
- **KRS Approval** — Workflow pemeriksaan dan persetujuan KRS.
- **Class Attendance** — Pengelolaan kehadiran perkuliahan.
- **Grade Management** — Penginputan dan pengelolaan nilai mahasiswa.
- **Grade Finalization** — Proses finalisasi nilai oleh pihak berwenang.
- **KHS (Kartu Hasil Studi)** — Informasi hasil studi setiap semester.
- **Academic Transcript** — Riwayat dan rekapitulasi hasil studi mahasiswa.

### 📊 3. Academic Reporting

Menyediakan informasi dan laporan untuk mendukung kebutuhan administrasi dan pengambilan keputusan.

- Laporan data mahasiswa.
- Laporan dosen.
- Laporan akademik per semester.
- Rekapitulasi KRS dan KHS.
- Rekapitulasi nilai mahasiswa.
- Laporan aktivitas akademik.
- Penyajian data berdasarkan fakultas dan program studi.

### 🌐 4. University Website & CMS

Pengelolaan informasi publik universitas melalui halaman website yang terintegrasi dengan sistem administrasi.

- **University Profile** — Informasi profil, sejarah, visi, dan misi universitas.
- **Faculty & Study Programs** — Informasi fakultas dan program studi.
- **News & Announcements** — Pengelolaan berita dan pengumuman universitas.
- **Gallery Management** — Pengelolaan dokumentasi dan galeri kegiatan.
- **Facilities Management** — Informasi fasilitas universitas.
- **Contact Information** — Pengelolaan informasi kontak.
- **SEO Management** — Pengaturan metadata dan informasi SEO halaman publik.

### 🏢 5. Dynamic Organizational Structure

Modul untuk mengelola dan menampilkan struktur organisasi Universitas Cokroaminoto Makassar secara dinamis.

- Pengelolaan periode kepengurusan.
- Manajemen jabatan dan posisi organisasi.
- Pengelolaan data pejabat dan personel.
- Relasi hierarki parent-child antarjabatan.
- Pengaturan publikasi struktur organisasi.
- Visualisasi struktur organisasi secara interaktif.
- Fitur zoom, pan, pencarian, dan cetak struktur organisasi.

### ⚙️ 6. System Administration

Fitur administrasi inti untuk mendukung pengelolaan aplikasi.

- **Role-Based Access Control (RBAC)** — Pengaturan hak akses berdasarkan role dan permission.
- **Granular Permissions** — Pengaturan izin Create, Read, Update, dan Delete pada setiap menu.
- **Activity Log (Audit Trail)** — Pencatatan aktivitas pengguna dengan snapshot Before/After.
- **Global Settings** — Pengaturan nama aplikasi, logo, favicon, dan konfigurasi sistem.
- **User Management** — Pengelolaan akun pengguna.
- **Personal Profile** — Pengaturan profil, password, dan foto avatar.
- **User Impersonation** — Fasilitas Super Admin untuk mengakses akun pengguna dalam kebutuhan troubleshooting.
- **File Upload Manager** — Pengelolaan file terpusat dengan optimasi gambar.
- **Role-Based Dashboard** — Dashboard berdasarkan hak akses pengguna.
- **System Health Monitoring** — Monitoring status aplikasi dan database.

---

## 👥 User Roles & Access Management

SIAKA menggunakan sistem Role-Based Access Control (RBAC) untuk mengatur hak akses pengguna sesuai tanggung jawab masing-masing.

| Role | Responsibilities |
|---|---|
| Super Admin | Pengelolaan keseluruhan sistem, konfigurasi, dan administrasi akses. |
| Admin Akademik | Pengelolaan administrasi dan proses akademik universitas. |
| Pimpinan Universitas | Pemantauan informasi dan laporan akademik. |
| Admin Fakultas | Pengelolaan administrasi akademik tingkat fakultas. |
| Program Studi | Pengelolaan kegiatan akademik program studi. |
| Dosen | Pengelolaan aktivitas perkuliahan, presensi, dan nilai. |
| Mahasiswa | Akses informasi akademik, KRS, KHS, dan riwayat studi. |
| Operator | Pengelolaan data sesuai kewenangan yang diberikan. |

*Hak akses setiap role dapat dikonfigurasi melalui modul RBAC. Daftar role dan kewenangan final mengikuti konfigurasi sistem.*

---

## 🏗️ Architecture & Development Standards

SIAKA dikembangkan menggunakan pendekatan modular dengan pemisahan tanggung jawab setiap lapisan aplikasi.

### Service Repository Pattern

Struktur pengembangan menggunakan pemisahan antara Controller, Service, Repository, dan Model.

```text
Request
   │
   ▼
Controller
   │
   ▼
Service
   │
   ▼
Repository
   │
   ▼
Model
   │
   ▼
Database
```

**Tanggung jawab setiap layer:**

- **Controller** — Menangani HTTP request dan response.
- **Service** — Menangani business logic dan proses aplikasi.
- **Repository** — Menangani komunikasi dan query database.
- **Model** — Merepresentasikan struktur dan relasi data.

### Development Principles

- Modular Feature Development.
- Separation of Concerns.
- Reusable Components.
- Centralized Authorization.
- Consistent Validation.
- Database Transaction Management.
- Activity Logging.
- Maintainable and Scalable Codebase.

---

## 📁 Project Documentation

Dokumentasi pengembangan sistem tersedia dalam beberapa panduan berikut.

| Documentation | Description |
|---|---|
| `README.md` | Gambaran umum sistem, fitur, dan instalasi. |
| `FEATURES_GUIDE.md` | Dokumentasi fitur dan modul aplikasi. |
| `DEVELOPMENT_GUIDE.md` | Standar coding dan panduan pengembangan modul. |
| `ACTIVITY_LOG_GUIDE.md` | Dokumentasi audit trail dan monitoring aktivitas. |
| `ALERT_SYSTEM_GUIDE.md` | Panduan penggunaan SweetAlert2 dan Toastr. |

---

## 🚀 Installation & Setup

### 1. Clone Repository

```bash
[git clone <repository-url>](https://github.com/kholilullahhhh/siakaUCM.git)
cd siakaUCM
```

### 2. Install Dependencies

```bash
composer install
npm install
```

### 3. Configure Environment

Salin file konfigurasi environment:

```bash
cp .env.example .env
```

Generate application key:

```bash
php artisan key:generate
```

Sesuaikan konfigurasi database pada file `.env`.

```env
APP_NAME="SIAKA Universitas Cokroaminoto Makassar"
APP_ENV=local
APP_DEBUG=true
APP_URL=http://localhost:8000
APP_TIMEZONE=Asia/Makassar

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=siaka_universitas
DB_USERNAME=root
DB_PASSWORD=
```

### 4. Database Migration & Seeding

Jalankan migrasi database:

```bash
php artisan migrate
```

Jika ingin melakukan instalasi ulang database sekaligus menjalankan seeder:

```bash
php artisan migrate:fresh --seed
```

**Warning:** `migrate:fresh` akan menghapus seluruh tabel beserta data yang tersimpan. Gunakan hanya pada lingkungan pengembangan atau database yang memang boleh di-reset.

### 5. Build Frontend Assets

```bash
npm run build
```

### 6. Run Application

Jalankan aplikasi:

```bash
php artisan serve
```

Jalankan Vite dalam mode development jika diperlukan:

```bash
npm run dev
```

Akses aplikasi melalui:

```text
http://localhost:8000
```

---

## 🛠️ Creating New Modules

SIAKA menggunakan custom feature generator untuk mempercepat pengembangan modul baru.

Contoh membuat modul Mahasiswa:

```bash
php artisan make:feature Student
```

Membuat modul di dalam subdirektori:

```bash
php artisan make:feature Academic/Student
```

Generator akan membuat struktur dasar yang mencakup:

- Repository
- Service
- Controller
- Form Request
- CRUD Blade Views

Setelah proses scaffolding, sesuaikan implementasi dengan kebutuhan business logic modul akademik.

---

## 📦 Technology Stack

| Category | Technology |
|---|---|
| Backend Framework | Laravel 12.x |
| Programming Language | PHP 8.2+ |
| Frontend | Bootstrap 5 |
| Admin Template | Sneat Bootstrap 5 |
| JavaScript | jQuery |
| Asset Bundler | Vite |
| Database | MySQL / PostgreSQL / SQLite |
| Architecture | Service Repository Pattern |
| Authorization | Role-Based Access Control |
| API Documentation | Swagger / OpenAPI (L5-Swagger) |
| Alert & Notification | SweetAlert2 & Toastr |
| File Management | Centralized File Upload Manager |

---

## 🔐 Security & Data Management

Keamanan dan integritas data menjadi bagian penting dalam pengembangan SIAKA.

- Authentication dan authorization.
- Role-based menu access.
- Granular CRUD permissions.
- Request validation.
- CSRF protection.
- Password hashing.
- Activity audit trail.
- Controlled file uploads.
- Database transaction handling.
- Protected administrative routes.

---

## 🎯 Project Objectives

Pengembangan SIAKA bertujuan untuk:

1. Mengintegrasikan pengelolaan administrasi akademik Universitas Cokroaminoto Makassar.
2. Meningkatkan efisiensi pengelolaan data mahasiswa, dosen, fakultas, dan program studi.
3. Mempermudah proses administrasi perkuliahan dan layanan akademik.
4. Menyediakan akses informasi akademik secara terpusat.
5. Meningkatkan transparansi dan akuntabilitas melalui audit trail.
6. Mendukung digitalisasi informasi dan publikasi universitas.
7. Menyediakan platform yang scalable untuk pengembangan fitur akademik selanjutnya.

---

## 📄 License

Proyek ini dikembangkan untuk mendukung digitalisasi sistem informasi akademik Universitas Cokroaminoto Makassar.

© 2026 Universitas Cokroaminoto Makassar. Seluruh hak cipta dilindungi.

---

<p align="center">
  <strong>SIAKA — Universitas Cokroaminoto Makassar</strong><br>
  Integrated Academic Information System
</p>
