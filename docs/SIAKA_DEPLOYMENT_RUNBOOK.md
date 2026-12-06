# SIAKA — Deployment & Operations Runbook

**Tanggal:** 6 Desember 2026  
**Cakupan:** instalasi produksi, update rilis, backup/restore, scheduler, queue, monitoring, dan keamanan dasar.

> Dokumen ini adalah runbook yang harus dijalankan operator. Keberhasilan deployment production dan UAT tidak dapat dibuktikan hanya dari repository; catat hasil eksekusi nyata pada log perubahanTI/BAAK.

---

## 1. Prasyarat

- PHP sesuai `composer.json` proyek (minimal PHP 8.2) dengan ekstensi Laravel yang diperlukan: BCMath, Ctype, Fileinfo, JSON, MbString, OpenSSL, PDO, Tokenizer, XML, GD untuk Intervention Image.
- Composer 2.
- Node.js + npm untuk build aset production (`npm.cmd run build` pada Windows PowerShell bila `npm.ps1` diblokir).
- MySQL 8 untuk production yang disarankan. SQLite hanya untuk pengembangan/pengujian kecil.
- `mysqldump` tersedia pada PATH bila database MySQL dan backup command/web dipakai.
- Web server (Nginx/Apache) menunjuk document root ke folder `public/`.
- Akses tulis aplikasi ke `storage/` dan `bootstrap/cache/`.
- Folder backup privat di luar document root, idealnya disk/host terpisah (offsite).

---

## 2. Environment Production

Salin `.env.example` ke `.env` lalu atur minimal:

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_URL=https://<domain-siaka>
APP_LOCALE=id
APP_FALLBACK_LOCALE=id
APP_FAKER_LOCALE=id_ID
APP_TIMEZONE=Asia/Makassar

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=<database>
DB_USERNAME=<user>
DB_PASSWORD=<secret>

CACHE_STORE=database
SESSION_DRIVER=database
SESSION_SECURE_COOKIE=true
QUEUE_CONNECTION=database

SIAKA_BACKUP_PATH=/var/backups/siaka
SIAKA_BACKUP_RETENTION=7
SIAKA_ACTIVITY_LOG_RETENTION_DAYS=730

MAIL_MAILER=smtp
# Atur SMTP bila notifikasi email diaktifkan di masa depan.
```

Catatan:

- `SESSION_SECURE_COOKIE=true` hanya bila aplikasi selalu diakses melalui HTTPS.
- Jangan commit `.env`, key aplikasi, kredensial database, atau file backup ke Git.
- Permit `allow_registration` tetap default `0`; akun dibuat admin.

---

## 3. Instalasi Awal

```bash
git clone <repository> siaka
cd siaka
cp .env.example .env
composer install --no-dev --optimize-autoloader
php artisan key:generate
npm ci
npm run build
php artisan storage:link
php artisan migrate --force
php artisan db:seed --force
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

Sesuaikan `npm ci` dengan lockfile dan ketersediaan registry internal. Pada mesin Windows, perintah proyek yang terverifikasi adalah `npm.cmd run build`.

Seeder `DatabaseSeeder` bersifat idempotent untuk role/menu/setting. Jangan menjalankan seeder yang membuat user demo di production kecuali memang diperlukan dan segera ubah kredensialnya.

Verifikasi awal:

```bash
php artisan about
php artisan migrate:status
php artisan route:list --name=semester-results
curl -f https://<domain-siaka>/up
```

Login dengan akun super-admin awal, ubah password, lalu nonaktifkan akun default/demo bila ada.

---

## 4. Update Rilis

1. Catat versi/commit yang akan dirilis dan ambil backup database + file storage penting.
2. Tarik kode rilis.
3. `composer install --no-dev --optimize-autoloader`
4. Build aset: `npm run build`
5. `php artisan migrate --force`
6. Bersihkan cache lama: `php artisan optimize:clear`
7. Cache production: `php artisan config:cache && php artisan route:cache && php artisan view:cache`
8. Restart queue worker dan web server/PHP-FPM bila diperlukan.
9. Smoke test: login, dashboard, mahasiswa, KRS, gradebook, pembayaran, pengumuman.
10. Catat hasil pada log rilis. Bila gagal kritis, rollback ke backup + artefak rilis sebelumnya.

---

## 5. Queue dan Scheduler

Queue saat ini memakai database. Jalankan worker persisten melalui systemd/supervisor, contoh inti perintahnya:

```bash
php artisan queue:work --tries=3 --timeout=120
```

Jadwal aplikasi terdaftar di `routes/console.php`:

- `siaka:backup-database` setiap hari pukul 02:00;
- `siaka:archive-activity-logs --execute --days=730` setiap tanggal 1 pukul 03:00.

Server harus menjalankan scheduler Laravel tiap menit:

```cron
* * * * * cd /path/to/siaka && php artisan schedule:run >> /dev/null 2>&1
```

Periksa jadwal dengan:

```bash
php artisan schedule:list
```

---

## 6. Backup dan Restore

### Backup otomatis/manual

Lokasi default: `storage/app/backups` bila `SIAKA_BACKUP_PATH` kosong. Untuk production, arahkan ke disk privat/offsite.

```bash
php artisan siaka:backup-database
```

Format:

- SQLite: salinan file database `.sqlite`.
- MySQL: output `mysqldump` `.sql`, password diteruskan melalui environment proses (`MYSQL_PWD`), bukan argumen command.

Retensi lokal dikelola service backup melalui `SIAKA_BACKUP_RETENTION` (default 7 file terbaru). Retensi offsite diatur oleh sistem backup host.

### Restore test bulanan

1. Ambil satu file backup terbaru.
2. Buat database sementara terpisah; jangan overwrite production.
3. Restore:
   - SQLite: salin file ke path database sementara lalu atur `DB_DATABASE` pada environment uji.
   - MySQL: `mysql <db-uji> < siaka-backup-YYYYMMDD-HHMMSS.sql`
4. Jalankan `php artisan migrate:status` pada environment uji.
5. Buka aplikasi uji dan smoke test login/dashboard/master data.
6. Catat tanggal, file backup, hasil, dan operator pada log backup.

### Restore production (berisiko)

1. Hentikan worker dan umumkan maintenance (`php artisan down` bila disetujui).
2. Ambil backup kondisi saat ini bila database masih dapat dibaca.
3. Restore file backup yang dipilih ke database production.
4. Jalankan `php artisan migrate --force` hanya bila skema backup lebih lama dari kode.
5. Bersihkan cache, restart worker/PHP-FPM, lalu smoke test.
6. Catat insiden dan penyebabnya.

---

## 7. Arsip Audit Log

Retensi default 730 hari. Dry-run (tidak menghapus):

```bash
php artisan siaka:archive-activity-logs --days=730
```

Eksekusi mengarsipkan baris lama ke `storage/app/private/activity-archives/*.jsonl` pada disk `local`, lalu menghapus baris tersebut dari database:

```bash
php artisan siaka:archive-activity-logs --days=730 --execute
```

Periksa file arsip sebelum eksekusi cron pertama. Jangan menghapus file arsip tanpa kebijakan retensi organisasi.

---

## 8. Monitoring

- Health endpoint aplikasi: `/up`
- Health dashboard internal: `/system/health` (memerlukan permission `system.health`)
- Log aplikasi: `storage/logs/laravel.log`
- Activity log aplikasi: menu Activity Log bagi role berwenang
- Queue: pantau `failed_jobs` bila queue database mulai memakai job yang gagal; restart worker setelah kegagalan konfigurasi diperbaiki.

Alert minimum yang disarankan di luar aplikasi:

- `/up` tidak merespons;
- disk <15% tersisa;
- backup harian tidak terbentuk;
- worker queue mati;
- error rate/log exception meningkat.

---

## 9. Checklist Keamanan Produksi

- `APP_DEBUG=false`, `APP_KEY` kuat dan tidak dibagikan.
- HTTPS aktif dan `SESSION_SECURE_COOKIE=true`.
- Registrasi publik nonaktif kecuali memang disetujui.
- Akun super-admin terbatas; impersonate hanya super-admin, hanya dapat dimulai user non-super-admin, dan selalu melalui POST teraudit.
- Bukti pembayaran berada di disk `local`, bukan `public`.
- File backup berada di luar document root dan tidak dapat diunduh tanpa login/otorisasi.
- Permission menu/role direviu setelah perubahan role.
- Login dan registrasi dibatasi throttle 10 percobaan/menit per sumber.
- Password database hanya ada di `.env`/secret manager server.
- Patch dependensi keamanan mengikuti advisories Composer/NPM.

---

## 10. SOP Singkat Alur Akademik

1. Isi fakultas/prodi resmi.
2. Atur tahun akademik dan semester aktif (tanggal registrasi/KRS wajib diisi).
3. Isi kurikulum dan mata kuliah; tetapkan kurikulum aktif per prodi.
4. Impor/isi dosen dan mahasiswa resmi; tautkan akun login bila sudah dibuat admin.
5. Buat penawaran kelas, dosen pengampu, dan jadwal.
6. Mahasiswa registrasi semester lalu mengisi KRS.
7. Dosen wali memeriksa KRS; peserta kelas terbentuk setelah disetujui.
8. Dosen mencatat presensi/nilai komponen, finalisasi, lalu admin prodi/akademik mempublikasikan.
9. Hitung dan publikasikan KHS; buat snapshot transkrip bila diperlukan sebagai arsip resmi.
10. BAAK/keuangan membuat tagihan, memverifikasi pembayaran, dan memeriksa laporan.
