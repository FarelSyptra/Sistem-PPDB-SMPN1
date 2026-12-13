# Sistem Informasi PPDB

<p align="center">
  <img src="assets/Logo-Tut-Wuri-Handayani-PNG-Warna.png" alt="Logo Tut Wuri Handayani" width="120">
</p>

<p align="center">
  Aplikasi web untuk mengelola proses <strong>Penerimaan Peserta Didik Baru (PPDB)</strong> secara terintegrasi.
</p>

## Tentang aplikasi

Sistem Informasi PPDB membantu calon siswa, panitia, dan pimpinan menjalankan proses penerimaan siswa baru dalam satu aplikasi, mulai dari pembuatan akun, pendaftaran, unggah berkas, verifikasi, penilaian, seleksi, sampai penerbitan laporan.

Antarmuka dibangun responsif menggunakan Bootstrap 5 dan dapat digunakan dengan baik di desktop maupun perangkat mobile.

## Fitur

- Registrasi akun calon siswa dan login berbasis sesi.
- Pengisian formulir pendaftaran siswa.
- Unggah dan unduh berkas persyaratan.
- Cetak formulir dan bukti pendaftaran.
- Pengelolaan sekolah asal.
- Pengaturan jadwal ujian.
- Verifikasi data dan berkas oleh panitia.
- Input nilai ujian serta proses seleksi.
- Pengumuman hasil seleksi.
- Penerbitan dan cetak laporan PPDB.
- Pembatasan akses berdasarkan peran pengguna.

## Peran pengguna

| Peran | Akses utama |
| --- | --- |
| Calon Siswa | Registrasi, pendaftaran, unggah berkas, cetak dokumen, jadwal, dan hasil seleksi |
| Panitia PPDB | Verifikasi pendaftaran, jadwal, nilai, seleksi, sekolah asal, pengguna, dan laporan |
| Pimpinan | Melihat hasil seleksi dan laporan |

## Teknologi

- PHP dengan PDO
- MySQL / MariaDB
- Bootstrap 5.3 (CDN)
- HTML, CSS, dan JavaScript bawaan browser
- XAMPP untuk lingkungan pengembangan lokal

## Kebutuhan sistem

- PHP 8.0 atau lebih baru dengan ekstensi `pdo_mysql` aktif.
- Apache dan MySQL/MariaDB.
- Akses internet saat pertama membuka aplikasi untuk memuat stylesheet Bootstrap dari CDN.

## Instalasi lokal

1. Clone repositori ini ke folder web server, misalnya `C:\xampp\htdocs\ppdb`.
2. Jalankan Apache dan MySQL/MariaDB dari XAMPP.
3. Buat database dengan nama `ppdb`.
4. Impor struktur dan data database PPDB yang digunakan oleh aplikasi ke database tersebut.
5. Sesuaikan koneksi pada [config/database.php](config/database.php) bila pengaturan lokal Anda berbeda.
6. Pastikan folder `uploads/` dapat ditulis oleh web server.
7. Buka aplikasi melalui `http://localhost/ppdb/`.

> Catatan: dump atau berkas SQL database tidak tersedia pada repositori saat ini. Gunakan dump database PPDB yang digunakan saat pengembangan, atau tambahkan berkas SQL tersebut sebelum menjalankan aplikasi baru.

### Konfigurasi database

Pengaturan koneksi berada di `config/database.php`.

```php
define('DB_HOST', 'localhost');
define('DB_PORT', '3307');
define('DB_NAME', 'ppdb');
define('DB_USER', 'root');
define('DB_PASS', '');
```

Ganti nilai tersebut sesuai konfigurasi MySQL/MariaDB Anda. Jangan menyimpan kredensial produksi di repositori publik.

## Struktur direktori

```text
ppdb/
├── assets/             # Stylesheet dan aset visual
├── config/             # Konfigurasi koneksi database
├── includes/           # Autentikasi serta template header/footer
├── uploads/            # Berkas persyaratan pendaftar (diabaikan Git)
├── login.php           # Halaman autentikasi
├── register.php        # Registrasi calon siswa
├── pendaftaran.php     # Formulir dan unggah pendaftaran
├── verifikasi.php      # Verifikasi oleh panitia
├── nilai.php           # Input nilai ujian
├── seleksi.php         # Proses seleksi
└── laporan.php          # Manajemen laporan
```

## Keamanan dan catatan penggunaan

- Password pengguna disimpan menggunakan `password_hash()` dan diverifikasi menggunakan `password_verify()`.
- Akses halaman dibatasi dengan pemeriksaan sesi dan peran pengguna.
- Validasi server-side tetap digunakan untuk data pendaftaran dan unggahan berkas.
- Folder `uploads/` tidak disertakan ke Git untuk menjaga dokumen pendaftar.

## Lisensi

Proyek ini dibuat untuk kebutuhan pengelolaan PPDB. Silakan sesuaikan lisensi dan informasi institusi sebelum digunakan atau didistribusikan secara publik.
