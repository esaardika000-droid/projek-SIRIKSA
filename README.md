# SIRIKSA

**Sistem Informasi Respons Kepatuhan dan Perlindungan Masyarakat** adalah portal layanan, pengaduan, pelacakan laporan, serta pengelolaan tindak lanjut petugas.

## Menjalankan aplikasi

1. Pastikan PHP 8.3+, Composer, dan MySQL tersedia, lalu siapkan database `watas_pp`.
2. Salin `.env.example` menjadi `.env` bila belum ada. Konfigurasi bawaan menggunakan MySQL di `127.0.0.1:3306` dengan user `root` dan password kosong; sesuaikan jika lingkungan lokal berbeda.
3. Pasang dependensi dan siapkan aplikasi:

   ```sh
   composer install
   php artisan key:generate
   php artisan migrate --seed
   php artisan storage:link
   php artisan serve
   ```

   Untuk instalasi lokal baru yang memang boleh menghapus seluruh tabel pada database aktif, `php artisan migrate:fresh --seed` akan membuat ulang skema dan data contoh.

4. Buka URL yang ditampilkan oleh `artisan serve`. Antarmuka Tailwind dan ikon dimuat melalui CDN sehingga tidak memerlukan proses build frontend.

## Akses petugas demo

- URL: `/petugas/masuk`
- Email: `admin@siriksa.test`
- Kata sandi: `password`

Akun tersebut hanya untuk pengembangan lokal. Ganti kata sandi dan konfigurasi kredensial sebelum aplikasi digunakan di lingkungan lain.

## Fitur

- Portal publik berisi katalog dan detail standar pelayanan, formulir pengajuan, bukti dan pelacakan nomor tiket, unduhan hasil, serta survei kepuasan.
- Panel petugas untuk ringkasan, pengelolaan layanan, verifikasi/tindak lanjut laporan, unggah hasil, dan cetak rekap bertanggal.
- Instalasi aplikasi web SIRIKSA melalui browser yang mendukung PWA.
- Lampiran disimpan pada disk privat aplikasi dan disajikan melalui endpoint yang sesuai.

## Pengujian

```sh
php artisan test
```
