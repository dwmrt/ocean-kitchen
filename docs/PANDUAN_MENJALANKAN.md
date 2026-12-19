# Panduan Menjalankan Ocean Kitchen di Komputer Lokal

Panduan ini untuk menjalankan sistem pemesanan PO Ocean Kitchen dari nol di komputer Windows
(Laragon). Rekening, QRIS, alamat, dan koordinat toko **tidak ada di repositori**; nilainya
diisi sendiri di file `.env` (lihat langkah 5).

> Catatan: panduan ini belum diuji di komputer yang bersih. Pengujinya mencatat langkah yang
> gagal di bagian "Catatan hasil uji" di akhir dokumen.

## 1. Kebutuhan

| Perangkat lunak | Versi | Keterangan |
|---|---|---|
| PHP | 8.3 atau lebih | Wajib. PHP 8.2 ditolak Composer. |
| Composer | 2.x | Sudah ada di Laragon |
| MySQL | 8 atau MariaDB setara | Sudah ada di Laragon |
| Node.js | 22 | Untuk membangun CSS/JS (Vite) |
| Git | terbaru | Untuk mengambil kode |
| HeidiSQL (opsional) | - | Melihat isi database |

Di Laragon, pastikan versi PHP yang aktif adalah 8.3 (Menu, PHP, Version). Perintah `php`,
`composer`, `artisan`, dan `npm` dijalankan di terminal Laragon (Cmder), bukan di terminal bawaan
VS Code yang mungkin memakai PHP lain. Cek dengan `php -v`.

## 2. Ambil kode

```
git clone https://github.com/dwmrt/ocean-kitchen.git
cd ocean-kitchen
git checkout dev
```

## 3. Pasang pustaka

```
composer install
npm install
npm run build
```

`npm run build` wajib dijalankan. Tanpa itu halaman menampilkan galat "Vite manifest not found",
atau tombol Pesan tidak berfungsi karena memuat JavaScript lama.

## 4. Siapkan database

1. Nyalakan Laragon (Start All).
2. Buat database kosong bernama `ocean_kitchen` (HeidiSQL atau
   `mysql -u root -e "CREATE DATABASE ocean_kitchen"`).

## 5. Atur file `.env`

```
copy .env.example .env
php artisan key:generate
```

Buka `.env`, lalu periksa dan isi:

| Variabel | Isi |
|---|---|
| `DB_DATABASE` | `ocean_kitchen` |
| `DB_USERNAME`, `DB_PASSWORD` | Bawaan Laragon: `root` dan kosong |
| `SESSION_DRIVER` | `database` |
| `TOKO_BANK_NAMA`, `TOKO_BANK_NOREK`, `TOKO_BANK_ATAS_NAMA` | Data rekening toko (diminta dari tim, tidak ada di Git) |
| `TOKO_QRIS_PATH` | `qris/ocean-kitchen.jpg` (relatif terhadap `storage/app/public`, bukan path lengkap). Nilai bawaan sudah benar, jadi boleh tidak diisi |
| `TOKO_ALAMAT_AMBIL` | Alamat pengambilan pesanan (diminta dari tim) |
| `TOKO_LAT`, `TOKO_LNG` | Koordinat dapur (diminta dari tim) |
| `TOKO_JARAK_MAKS_KM` | `10` |
| `TOKO_WHATSAPP` | Nomor WhatsApp penjual, format `62...` tanpa tanda plus (diminta dari tim) |

Jangan pernah memasukkan `.env` ke Git. Nilai yang bersifat pribadi dikirim lewat saluran
pribadi tim, bukan lewat GitHub.

## 6. Buat tabel dan isi data awal

```
php artisan migrate
php artisan db:seed
php artisan storage:link
```

`db:seed` aman dijalankan berulang (tidak menimpa data). Hasilnya: 16 produk beserta foto,
41 bahan baku, 140 baris komposisi, tarif ongkir antar, dan satu akun admin.

Gambar QRIS tidak ada di Git. Letakkan file gambarnya di
`storage/app/public/qris/ocean-kitchen.jpg`. Nilai `TOKO_QRIS_PATH` di `.env` cukup
`qris/ocean-kitchen.jpg` (relatif terhadap `storage/app/public`, bukan path lengkap). Tanpa file ini,
halaman bayar tidak menampilkan QRIS.

## 7. Jalankan

```
php artisan serve
```

Buka `http://127.0.0.1:8000`. Alternatif: `composer dev` menjalankan server dan Vite sekaligus.

## 8. Masuk sebagai admin

Halaman admin tidak punya tombol di website pelanggan. Buka langsung:

```
http://127.0.0.1:8000/admin/login
```

Akun bawaan untuk komputer lokal: username `admin`, password `admin12345`. **Hanya untuk lokal.**
Di lingkungan lain, password akun admin harus diisi lewat variabel `SEED_ADMIN_PASSWORD`.

Menu admin: Dashboard, Kelola Pesanan, Periode PO, Produk, Bahan Baku, Laporan, HPP.

## 9. Agar pelanggan bisa memesan

Tombol Pesan aktif hanya jika ada periode PO yang **aktif** dan tanggal hari ini berada di
antara tanggal buka dan tanggal tutup. Buat lewat menu Periode PO:

1. Admin, Periode PO, Tambah periode.
2. Isi tanggal buka sampai hari ini atau sebelumnya, tanggal tutup hari ini atau sesudahnya,
   tanggal terima setelah tanggal tutup, status Aktif.
3. Muat ulang Beranda. Banner berubah menjadi "PO DIBUKA".

Jadwal terima pesanan harus jatuh pada tanggal terima periode.

## 10. Alur uji singkat

1. Pelanggan: Beranda, Pesan, isi data, kirim, unggah bukti di halaman bayar (pakai gambar bebas).
2. Catat kode pesanan (bentuk `OK-XXXXXXXX`). Cek status lewat menu Cek Pesanan.
3. Admin: Kelola Pesanan, buka detail, Setujui pembayaran, lalu ubah status
   (Diproses, Siap, Selesai).
4. Admin: Laporan menampilkan pendapatan dari pesanan yang lunas dan tidak dibatalkan.
5. Admin: HPP menampilkan HPP per produk dan peringatan bila memakai harga bahan perkiraan.

Membuat pesanan contoh tanpa mengisi form (hanya lokal): `php artisan pesanan:contoh`
(lihat `php artisan pesanan:contoh --help` untuk pilihan).

## 11. Menjalankan tes otomatis

```
php artisan test
```

Hasil yang benar: semua tes lulus. Tes memakai database sementara di memori, bukan database
`ocean_kitchen`.

## 12. Masalah yang sering muncul

| Gejala | Penyebab dan solusi |
|---|---|
| "Your Composer dependencies require a PHP version >= 8.3.0" | Terminal memakai PHP 8.2. Pakai terminal Laragon dengan PHP 8.3. |
| "Vite manifest not found" atau tombol Pesan tidak bereaksi | Jalankan `npm install` lalu `npm run build`. |
| Halaman error soal tabel tidak ditemukan | Jalankan `php artisan migrate` lalu `php artisan db:seed`. |
| Semua tombol produk bertuliskan "PO ditutup" | Belum ada periode PO aktif yang mencakup hari ini (langkah 9). |
| Foto produk tidak muncul | Jalankan `php artisan storage:link`. |
| QRIS dan rekening tidak muncul di halaman bayar | Isi variabel `TOKO_*` di `.env` dan letakkan gambar QRIS di `storage/app/public/qris/ocean-kitchen.jpg` (langkah 5 dan 6). `TOKO_QRIS_PATH` harus `qris/ocean-kitchen.jpg`, bukan path lengkap. Lalu `php artisan config:clear`. |
| Tombol "Hubungi penjual" menuju `wa.me/` kosong | `TOKO_WHATSAPP` belum diisi di `.env`. |
| Login admin gagal berulang | Dibatasi 5 percobaan per menit. Tunggu semenit. |
| Perubahan `.env` tidak berpengaruh | Jalankan `php artisan config:clear`. |

## Catatan hasil uji

(Diisi oleh orang yang mengikuti panduan ini di komputer bersih: tanggal, langkah yang gagal,
dan perbaikannya.)
