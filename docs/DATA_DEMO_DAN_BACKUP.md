# Data Demo Bersih dan Backup (Komputer Lokal)

Untuk persiapan demo dan presentasi. Semua perintah `php` dan `artisan` dijalankan di terminal
Laragon (Cmder, PHP 8.3). Panduan ini belum diuji di komputer lain; catat langkah yang gagal di
bagian "Catatan hasil uji" di akhir.

## 1. Menyiapkan data demo bersih

Ada dua tingkat. Pilih sesuai kebutuhan.

| Tingkat | Perintah | Efek |
|---|---|---|
| **Penyegaran pesanan** | `php artisan demo:siapkan` | Menghapus semua pesanan, bukti bayar, dan periode PO, lalu membuat satu periode PO demo dan 8 pesanan demo. **Produk, bahan baku, komposisi, dan akun admin tidak disentuh.** |
| **Reset penuh** | `php artisan migrate:fresh --seed` lalu `php artisan demo:siapkan --hpp` | Mengembalikan **semua** data ke keadaan awal seeder (16 produk, 41 bahan, 140 komposisi, tarif ongkir, akun admin), lalu membuat data demo dan menyimpan HPP. |

Peringatan reset penuh: seluruh perubahan manual hilang, termasuk harga bahan yang sudah
diperbarui lewat halaman admin, HPP yang sudah disimpan, dan foto produk yang diganti. Kalau ada
data asli dari pemilik toko yang ingin dipertahankan, masukkan dulu ke seeder, jangan hanya ke admin.
Gambar QRIS dan file `.env` tidak terpengaruh.

Pilihan tanggal periode demo (format `Y-m-d`). Periode harus **mencakup tanggal latihan dan
tanggal presentasi**, dan tanggal terima harus setelah tanggal tutup:

```
php artisan demo:siapkan --buka=2026-12-21 --tutup=2026-12-30 --terima=2027-01-02
```

Tanpa opsi, periode dibuka hari ini, ditutup 14 hari lagi, dan diterima 3 hari sesudahnya.
Perintah meminta konfirmasi sebelum menghapus. Tambahkan `--yes` untuk melewatinya.

### Isi 8 pesanan demo

| Demo | Cara bayar | Status bayar | Status pesanan | Untuk memperlihatkan |
|---|---|---|---|---|
| 1 | Non-tunai | Lunas | Selesai | Alur selesai, masuk laporan |
| 2 | Non-tunai, antar | Lunas | Diproses | Ongkir dan pengantaran |
| 3 | Non-tunai | Menunggu verifikasi | Baru | **Verifikasi pembayaran** (ada bukti yang bisa dibuka) |
| 4 | COD, antar | Belum dibayar | Baru | COD boleh langsung diproses |
| 5 | COD | Lunas | Selesai | COD lunas saat selesai, masuk laporan |
| 6 | Non-tunai | Ditolak | Baru | Alasan penolakan dan unggah ulang |
| 7 | Non-tunai | Belum dibayar | Baru | Batas bayar dan pembatalan otomatis |
| 8 | Non-tunai | Lunas | Dibatalkan | Pembatalan dengan alasan |

Yang dihitung Laporan: demo 1, 2, dan 5 (lunas dan tidak dibatalkan).

### Dua hal yang harus diperhatikan menjelang demo

1. **Pesanan 6 dan 7 dibatalkan otomatis 24 jam sesudah dibuat**, karena batas bayarnya habis.
   Jalankan ulang `php artisan demo:siapkan` pada hari presentasi, beberapa jam sebelum mulai.
   Pesanan 1 sampai 5 dan 8 tidak terkena.
2. **Tombol Pesan hanya aktif kalau hari ini berada dalam periode PO yang aktif.** Pastikan
   tanggal tutup periode demo masih sesudah hari presentasi.

Data pelanggan demo semuanya fiktif (nama "Pelanggan Demo N", nomor HP dan alamat contoh).

## 2. Backup

Yang dicadangkan: database, bukti bayar, foto produk, dan gambar QRIS. Berkas cadangan berisi
data pelanggan dan hash password admin, jadi **jangan di-commit ke Git dan jangan dikirim lewat
saluran umum**. Tambahkan satu baris ini di `.gitignore`:

```
/backup
```

Cek sesudah membuat cadangan: `git status --short` tidak boleh menampilkan folder `backup`.

Ganti `2026-12-23` di bawah dengan tanggal hari ini. Jalankan di **Cmder** (bukan PowerShell,
karena pengalihan keluaran di PowerShell bisa merusak berkas SQL), di folder proyek:

```
mkdir backup\2026-12-23
mysqldump -u root --single-transaction --default-character-set=utf8mb4 --result-file=backup/2026-12-23/ocean_kitchen.sql ocean_kitchen
robocopy storage\app\private\bukti backup\2026-12-23\bukti /E
robocopy storage\app\public\produk backup\2026-12-23\produk /E
robocopy storage\app\public\qris backup\2026-12-23\qris /E
```

Catatan: kalau akun MySQL memakai password, tambahkan `-p` setelah `-u root`. Kode keluar
robocopy 0 sampai 7 berarti berhasil (itu perilaku normal robocopy). Kalau folder `bukti` belum ada
karena belum ada bukti diunggah, robocopy melaporkan kesalahan dan itu wajar.

## 3. Uji pemulihan (wajib; cadangan yang belum pernah dipulihkan belum bisa disebut cadangan)

Pulihkan ke database **terpisah**, jangan menimpa database yang sedang dipakai:

```
mysql -u root -e "CREATE DATABASE ocean_kitchen_pulih CHARACTER SET utf8mb4"
mysql -u root -e "source backup/2026-12-23/ocean_kitchen.sql" ocean_kitchen_pulih
```

Bandingkan jumlah barisnya dengan database asli. Dua perintah ini harus menghasilkan angka yang sama:

```
mysql -u root -e "SELECT (SELECT COUNT(*) FROM produk) AS produk, (SELECT COUNT(*) FROM bahan_baku) AS bahan, (SELECT COUNT(*) FROM komposisi_produk) AS komposisi, (SELECT COUNT(*) FROM pesanan) AS pesanan, (SELECT COUNT(*) FROM admin) AS admin" ocean_kitchen
mysql -u root -e "SELECT (SELECT COUNT(*) FROM produk) AS produk, (SELECT COUNT(*) FROM bahan_baku) AS bahan, (SELECT COUNT(*) FROM komposisi_produk) AS komposisi, (SELECT COUNT(*) FROM pesanan) AS pesanan, (SELECT COUNT(*) FROM admin) AS admin" ocean_kitchen_pulih
```

Setelah reset penuh dan `demo:siapkan`, angka yang diharapkan: 16 produk, 41 bahan, 140 komposisi,
8 pesanan, 1 admin. Lalu hapus database uji:

```
mysql -u root -e "DROP DATABASE ocean_kitchen_pulih"
```

### Memulihkan ke database yang dipakai (bila database rusak)

1. Hentikan server (`Ctrl+C` pada `php artisan serve`).
2. `mysql -u root -e "DROP DATABASE ocean_kitchen; CREATE DATABASE ocean_kitchen CHARACTER SET utf8mb4"`
3. `mysql -u root -e "source backup/2026-12-23/ocean_kitchen.sql" ocean_kitchen`
4. Salin kembali berkas dari `backup\2026-12-23\bukti`, `produk`, dan `qris` ke folder `storage` yang sesuai.
5. `php artisan config:clear`, lalu jalankan server dan cek halaman Beranda dan Kelola Pesanan.

## 4. Jadwal yang disarankan

| Kapan | Apa |
|---|---|
| Setelah uji Dewi selesai dan backend dibekukan | Reset penuh, lalu `demo:siapkan --hpp` dengan tanggal periode yang benar |
| Sesudah data demo final | Backup pertama dan **uji pemulihannya** |
| Sehari sebelum latihan dan presentasi | Backup ulang |
| Hari presentasi, beberapa jam sebelum mulai | `php artisan demo:siapkan` (penyegaran) supaya pesanan 6 dan 7 belum kedaluwarsa |

## Catatan hasil uji

(Diisi oleh orang yang menjalankan panduan ini: tanggal, langkah yang gagal, dan perbaikannya.)
