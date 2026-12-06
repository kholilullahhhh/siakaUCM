# SIAKA — Riset Profil Resmi Universitas Cokroaminoto Makassar

**Tanggal riset:** 6 Desember 2026
**Status:** Riset awal — **hampir semua fakta institusional berstatus `NEEDS_VERIFICATION`** (lihat §4). Tidak ada fakta pada dokumen ini yang boleh dipublikasikan sebagai data resmi sebelum diverifikasi terhadap dokumen universitas.

---

## 1. Ringkasan jujur hasil riset

Pada 6 Desember 2026, akses internet dari environment pengembangan sangat terbatas untuk pencarian web: layanan websearch internal mengembalikan HTTP 402, sebagian mesin pencari menolak bot (captcha/403/429), dan endpoint data resmi tidak dapat dijangkau secara programatis. Akibatnya **website resmi universitas tidak berhasil ditemukan dari environment ini**, dan tidak ada satu pun klaim faktual (sejarah, visi-misi, fakultas, akreditasi, pejabat, alamat, statistik) yang dapat diverifikasi dari sumber primer pada tahap ini.

Dokumen ini mencatat dengan tepat apa yang dicoba, apa yang berhasil diverifikasi, dan apa yang masih harus diminta dari pihak universitas. Ini disengaja: mempublikasikan tebakan sebagai fakta resmi jauh lebih buruk daripada mengakui kekosongan.

## 2. Sumber yang dicoba dan hasilnya

| Sumber | URL / metode | Hasil (6 Des 2026) |
|---|---|---|
| Website resmi (dugaan domain) | `ucm.ac.id`, `www.ucm.ac.id`, `cokroaminoto.ac.id`, `www.cokroaminoto.ac.id`, `ucm-makassar.ac.id`, `universitascokroaminoto.ac.id`, `cokroaminotomakassar.ac.id`, `univcokroaminoto.ac.id` | **Tidak ter-resolve di DNS** (uji DNS untuk `ui.ac.id`/`ugm.ac.id` sebagai kontrol berhasil, jadi resolusi DNS environment berfungsi). Domain resmi kemungkinan berbeda — **perlu konfirmasi dari universitas**. |
| Websearch internal | Query “Universitas Cokroaminoto Makassar sejarah pendirian fakultas program studi” | Gagal HTTP 402 (kuota). |
| Bing / Brave / Ecosia / DuckDuckGo / Yahoo / Yandex / Mojeek | Halaman pencarian web | Hasil generik tidak relevan, captcha, 403/429, atau SSL error. Tidak ada hasil yang dapat dipakai sebagai sumber. |
| Wikipedia bahasa Indonesia | `id.wikipedia.org/wiki/Universitas_Cokroaminoto_Makassar` | **404 — tidak ada artikel** untuk institusi Makassar. |
| Wikipedia (kontrol) | `id.wikipedia.org/wiki/Universitas_Cokroaminoto` | Teralihkan ke **Universitas Cokroaminoto Yogyakarta (UCY)** — institusi berbeda di Yogyakarta (lihat §3). |
| PDDikti lama | `pddikti.kemdikbud.go.id` | Tidak ter-resolve dari environment ini. |
| PDDikti baru | `pddikti.kemdiktisaintek.go.id` | Terjangkau (HTTP 200, aplikasi SPA), tetapi bundle JavaScript ter-obfuscate sehingga endpoint API data institusi tidak berhasil diekstrak dalam riset ini. Perlu pencarian manual via browser oleh admin, atau NPSN/kode perguruan tinggi dari universitas. |
| Wikimedia Commons | API pencarian berkas “Cokroaminoto Makassar” | Hasilnya adalah UCM Madrid (Universidad Complutense) — tidak relevan. Tidak ditemukan logo/foto resmi institusi ini di Commons. |

## 3. Peringatan penting: jangan tertukar dengan institusi lain

- **Universitas Cokroaminoto Yogyakarta (UCY)** adalah perguruan tinggi swasta di Yogyakarta di bawah Yayasan Perguruan Tinggi Islam Cokroaminoto Yogyakarta (sumber: artikel Wikipedia UCY, diakses 6 Des 2026). Institusi **berbeda** dari Universitas Cokroaminoto Makassar. Rektor, alamat, fakultas, dan sejarah UCY **tidak boleh** dipakai untuk situs Makassar.
- Singkatan “UCM” di proyek ini adalah singkatan pilihan pengguna untuk Universitas Cokroaminoto Makassar, bukan singkatan resmi yang terverifikasi dari dokumen universitas.

## 4. Fakta yang berhasil diverifikasi

Hanya hal berikut yang dapat dinyatakan, dan alasannya bukan riset web:

| Fakta | Dasar | Catatan |
|---|---|---|
| Nama perguruan tinggi adalah **Universitas Cokroaminoto Makassar**, singkatan proyek **UCM** | Instruksi langsung pengguna (pemilik proyek) dan identitas yang sudah dipakai konsisten pada setting aplikasi | Nama kota “Makassar” adalah bagian dari nama resmi sebagaimana diberikan pengguna |
| Nama ini berbeda dari Universitas Cokroaminoto Yogyakarta | Artikel Wikipedia UCY (diakses 6 Des 2026) | Pencegahan kesalahan atribusi konten |

**Tidak ada fakta lain yang terverifikasi** pada tahap ini: tahun pendirian, sejarah, visi-misi, tujuan, nilai, logo, warna resmi, pimpinan, struktur organisasi, daftar fakultas/program studi, akreditasi, jumlah dosen/mahasiswa/alumni, fasilitas, alamat, kontak, media sosial, dan penerimaan mahasiswa baru **semuanya `NEEDS_VERIFICATION`**.

## 5. Daftar `NEEDS_VERIFICATION` (wajib dikonfirmasi universitas)

Dokumen/data resmi yang harus diminta, dengan format yang membantu verifikasi:

1. **Domain & kanal resmi** — URL website resmi, email domain resmi, akun media sosial resmi.
2. **Identitas visual** — file logo resmi (SVG/PNG), makna logo, warna resmi, tipografi bila ada brand guideline.
3. **Statuta / dokumen profil resmi** — berisi sejarah, visi, misi, tujuan, nilai, dan arah pengembangan.
4. **Struktur organisasi & pimpinan** — SK penetapan periode berjalan: nama, jabatan, dan persetujuan publikasi foto.
5. **Fakultas & program studi resmi** — daftar berdasarkan SK pendirian/izin, jenjang, dekan/kaprodi, akreditasi per program studi (beserta badan akreditasi dan masa berlaku).
6. **Data statistik resmi** — jumlah mahasiswa aktif, dosen, alumni **per tanggal tertentu** beserta sumber datanya (mis. PDDikti per semester).
7. **Alamat kampus & kontak resmi** — alamat, telepon, email, jam layanan, titik peta.
8. **Fasilitas kampus** — inventaris resmi (gedung, laboratorium, perpustakaan, dsb.) yang boleh dipublikasikan.
9. **Kegiatan & prestasi** — dokumentasi resmi Tri Dharma (pendidikan, penelitian, pengabdian) dan prestasi yang boleh dipublikasikan beserta tahun dan buktinya.
10. **Penerimaan mahasiswa baru** — apakah ada halaman/jalur PMB resmi dan tautan yang boleh ditautkan.
11. **NPSN / kode perguruan tinggi PDDikti** — untuk mencocokkan data di PDDikti secara manual.

## 6. Konflik antar-sumber

Tidak ditemukan konflik faktual karena tidak ada sumber primer yang berhasil diakses. Konflik yang **berpotensi** adalah tertukarnya institusi Makassar dengan Universitas Cokroaminoto Yogyakarta (UCY) pada pencarian umum — keduanya memakai nama “Cokroaminoto”. Seluruh konten situs ini harus secara eksplisit merujuk pada institusi Makassar.

## 7. Langkah verifikasi berikutnya (di luar environment ini)

1. Minta dokumen pada §5 langsung dari universitas (cara tercepat dan paling sahih).
2. Admin membuka PDDikti (browser biasa) dan mencari “Cokroaminoto Makassar” untuk memperoleh NPSN, fakultas/prodi, dan akreditasi awal — hasilnya tetap perlu dicocokkan dengan dokumen universitas terkini karena PDDikti dapat tertinggal satu semester.
3. Konfirmasi domain resmi dari kop dokumen universitas (domain email resmi biasanya sama dengan domain situs).

## 8. Update baseline — master prompt UI/UX (6 Desember 2026)

Pemilik proyek memberikan baseline riset berikut pada master prompt terbaru. Provenance dicatat apa adanya: **data dari pemilik proyek**, diperlakukan sebagai terverifikasi dari sisi pemilik untuk item yang ditandai “Terverifikasi”, dan upaya verifikasi ulang independen melalui websearch/Bing pada 6 Desember 2026 tetap tidak berhasil (websearch HTTP 402; Bing mengembalikan hasil generik) — verifikasi dokumen primer (SK/statuta) tetap dianjurkan sebelum publikasi luas.

| Item | Informasi baseline | Status (menurut prompt) | Status penanganan di proyek |
|---|---|---|---|
| Nama | Universitas Cokroaminoto Makassar (UCM) | Terverifikasi | Dipakai (sudah live) |
| Akreditasi institusi | Baik Sekali | Terverifikasi | Kandidat statistik manual Fase B |
| Jumlah fakultas | 5 | Terverifikasi | Nama kelimanya belum diberikan — kartu belum dapat dibuat |
| Jumlah program studi | 10 (9 S1 + 1 D3) | Terverifikasi | Nama prodi belum diberikan |
| Visi & Misi | Disebut memiliki 4 butir misi | Terverifikasi | **Redaksi resminya belum diberikan** — belum dapat dipublikasikan |
| Rektor | Dr. Lukman Daris, S.Pi., M.Si. (periode 2025–2029) | Terverifikasi | Kandidat data pimpinan/org Fase B (tanpa foto) |
| Alamat | Jl. Perintis Kemerdekaan No.7, Tamalanrea, Makassar 90245 | Perlu konfirmasi | Belum dimasukkan; bila Fase B menyetujui, tampil dengan badge verifikasi |
| Jumlah alumni | 3.159 (per Okt 2026) | Perlu konfirmasi | Belum dimasukkan |
| Mahasiswa aktif, dosen, telepon/surel, media sosial, akreditasi per prodi, fasilitas, foto kampus | — | NEEDS_VERIFICATION | Tetap kosong/tersembunyi |

Orientasi yang disebutkan prompt untuk subheadline hero: **Islam, kewirausahaan, keunggulan** (berdasarkan visi) — dicatat sebagai arahan narasi Fase B, bukan kutipan redaksi resmi.

