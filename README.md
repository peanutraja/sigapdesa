<p align="center">
  <img src="public/img/sigapdesa_logo.png" alt="Logo Sigapdesa" height="110">
  &nbsp;&nbsp;
  <img src="public/img/gmls_logo.png" alt="Logo Gugus Mitigasi Lebak Selatan" height="110">
</p>

<h1 align="center">Sigapdesa</h1>
<p align="center"><b>Sistem Informasi Geografis Penanggulangan Bencana Desa</b><br>
<i>"Melindungi Desa Melalui Data"</i></p>

<p align="center">
  <a href="https://sigapdesa.gmls.org">sigapdesa.gmls.org</a> ·
  Dikembangkan untuk Gugus Mitigasi Lebak Selatan (GMLS)
</p>

---

## Tentang

Sigapdesa adalah aplikasi web untuk mendata penduduk desa per rumah dan memetakannya. Dengan Sigapdesa, petugas dapat langsung melihat rumah mana yang dihuni lansia, balita, ibu hamil, atau penyandang disabilitas, serta rumah mana yang berada di zona rawan bencana. Saat bencana datang, warga yang paling perlu ditolong dapat ditemukan lebih cepat.

Wilayah awal penerapan: Kecamatan Panggarangan, Kabupaten Lebak, Banten.

## Fitur

| Modul | Fungsi |
| --- | --- |
| Login dan sesi | Satu halaman login untuk pengelola, warga (NIK + tanggal lahir), dan pendatang |
| Dashboard | Ringkasan penduduk dan kelompok rentan sesuai peran dan wilayah akun |
| Input data penduduk | Formulir per Kartu Keluarga, titik rumah di peta, cek nomor KK, impor/ekspor CSV |
| Daftar warga | Cari, ubah, hapus (satuan/massal), dan tandai warga meninggal |
| Peta sebaran penduduk | Peta rumah warga dengan filter kelompok rentan dan peta dasar citra satelit |
| Zona rawan bencana | Tingkat bahaya tiap rumah dari InaRISK BNPB (7 jenis bahaya) dan rekap zona rawan |
| Verifikasi pengajuan | Warga mengajukan perubahan data, Ketua RT menyetujui atau menolak |
| Pendatang | Pendaftaran mandiri, verifikasi Ketua RT, lapor kepulangan |
| Kelola akun dan log | Akun pengelola berjenjang dan Log Aktivitas perubahan data warga |

## Peran pengguna

| Peran | Cakupan | Hak utama |
| --- | --- | --- |
| GMLS | Seluruh wilayah | Semua fitur, membuat semua akun, Log Aktivitas |
| BPBD | Seluruh Indonesia | Hanya melihat |
| Bupati / Camat | Kabupaten / kecamatan | Melihat dashboard, daftar warga, peta |
| Pemerintah Desa | Satu desa | Melihat data desa; bila diberi hak, membuat akun Kepala Desa, RW, RT |
| Kepala Desa / Ketua RW | Desa / RW | Melihat data wilayahnya |
| Ketua RT | Satu RT | Input dan ubah data warga, verifikasi pengajuan dan pendatang |
| Warga | Data dirinya | Mengajukan perubahan data |
| Pendatang | Data dirinya | Mendaftar dan lapor kepulangan |

## Alur kerja

1. GMLS membuat akun Pemerintah Desa, lalu Pemerintah Desa membuat akun Ketua RT.
2. Ketua RT login dan menginput data warga, Kartu Keluarga, serta titik rumah di peta.
3. Data langsung tampil di Peta Sebaran dan dianalisis tingkat bahayanya dengan InaRISK.
4. Warga login untuk mengajukan perubahan data; Ketua RT menyetujui atau menolak.
5. Pendatang mendaftar sendiri; Ketua RT memverifikasi; pendatang melapor saat pulang.

## Teknologi

- **Backend:** PHP 8.0, Laravel 8
- **Database:** MySQL / MariaDB
- **Tampilan:** Blade, Tailwind CSS, Alpine.js, DataTables, Select2, Chart.js, Font Awesome
- **Peta:** Leaflet 1.9.4, Leaflet.markercluster, peta dasar Esri
- **Data bahaya:** [InaRISK BNPB](https://inarisk.bnpb.go.id)

## Instalasi lokal

Kebutuhan: PHP 8.0, Composer, MySQL/MariaDB (misalnya XAMPP), Git.

```bash
git clone https://github.com/peanutraja/sigapdesa.git
cd sigapdesa
composer install
cp .env.example .env
php artisan key:generate
```

1. Buat database `sigapdesa`, lalu isi `DB_DATABASE`, `DB_USERNAME`, dan `DB_PASSWORD` di `.env`.
2. Impor file [`database/sigapdesa.sql`](database/sigapdesa.sql) (struktur tabel dan data wilayah, tanpa data penduduk) lewat phpMyAdmin.
   **Akun login awal tidak dicantumkan.** Untuk mendapatkannya, hubungi pemilik repo [peanutraja](https://github.com/peanutraja).
3. Jalankan migrasi terbaru dan server:

```bash
php artisan migrate
php artisan serve
```

4. Buka `http://127.0.0.1:8000/login`.

Pengaturan opsional InaRISK di `.env`: `INARISK_BASE_URL`, `INARISK_TIMEOUT`, `INARISK_ZONA_LAYER`.

## Struktur folder penting

| Folder | Isi |
| --- | --- |
| `app/Http/Controllers` | Logika tiap modul (warga, penduduk, peta, InaRISK, akun, log) |
| `app/Services/WilayahAkses.php` | Pembatasan data per wilayah dan peran |
| `config/inarisk.php` | Daftar layer bahaya InaRISK dan batas tingkat bahaya |
| `database/migrations` | Perubahan struktur tabel |
| `resources/views` | Tampilan (Blade) |
| `routes/web.php` | Daftar halaman dan hak akses sesi |

## Pengembang

Dikembangkan untuk **Gugus Mitigasi Lebak Selatan (GMLS)**.
