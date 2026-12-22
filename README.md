# Ocean Kitchen — Website Pemesanan Pre-Order (PO) UMKM

Website pemesanan roti rumahan berbasis sistem **Pre-Order (PO)** untuk UMKM **Ocean Kitchen**, dikembangkan sebagai proyek mata kuliah *Software Development*, Program Studi Teknik Informatika, Fakultas Teknik dan Ilmu Komputer, **Universitas Nusantara PGRI Kediri** (2026/2027).

---

## Tim Pengembang

| Nama | NPM | Peran |
|---|---|---|
| Dewi Murtafi'ah | 2413020070 | Project Manager |
| Akwila Oktan Elyada | 2413020065 | Front-End Developer |
| Gita Oktaviana | 2413020079 | Back-End Developer |

---

## Fitur Utama

### Sisi Pelanggan (Tanpa Login)
- **Beranda & Katalog Produk:** Banner status periode PO (dibuka / belum dibuka / ditutup), daftar produk aktif dengan filter kategori, detail produk, dan ketentuan ongkos kirim.
- **Pemesanan Online (`/pesan`):** Keranjang belanja (minimal order otomatis), pilihan metode terima (*Ambil di rumah* gratis atau *Antar maks. 10 km* Rp 10.000; di luar 10 km diarahkan ke WhatsApp penjual), jadwal sesuai tanggal terima periode PO, pilihan pembayaran (*Non-tunai* QRIS/transfer atau *COD*), dan perhitungan total di server.
- **Pembayaran & Unggah Bukti (`/pesanan/{kode}/bayar`):** Menampilkan kode pesanan acak (`OK-XXXXXXXX`), rincian pesanan, batas bayar 24 jam, QRIS/rekening toko, dan unggah foto bukti pembayaran (JPG/PNG maks. 5 MB) ke penyimpanan privat.
- **Cek Status Pesanan (`/cek-status`):** Pemantauan tahapan pesanan dan status pembayaran memakai kode pesanan tanpa menampilkan data pribadi pelanggan.

### Sisi Admin (`/admin`, Wajib Login)
- **Keamanan Admin:** Autentikasi berbasis sesi, rate limit 5 percobaan/menit, dan middleware anti-cache browser (`Cache-Control: no-store`).
- **Kelola Pesanan & Verifikasi:** Pencarian dan filter pesanan, akses bukti bayar privat, setujui/tolak bukti (dengan alasan dan perpanjangan batas bayar 24 jam), serta pembaruan status pesanan (`Baru → Diproses → Siap → Selesai` atau `Dibatalkan` dengan alasan).
- **Kelola Periode PO:** Tambah, ubah, tutup, dan hapus periode PO (dengan validasi rentang tanggal dan anti-tumpuk).
- **Kelola Produk:** Tambah, ubah, unggah foto, dan nonaktifkan produk (tidak dihapus agar riwayat pesanan terjaga).
- **Bahan Baku, Komposisi, & HPP:** Pencatatan bahan baku beserta penanda harga perkiraan, pengaturan komposisi bahan per produk, dan perhitungan HPP otomatis dengan deteksi status *Usang* saat harga bahan berubah.
- **Laporan Penjualan:** Ringkasan jumlah pesanan, total pendapatan (pesanan lunas & tidak dibatalkan), 10 produk terlaris, dan daftar transaksi per periode PO.

### Otomasi Sistem
- **Pembatalan Otomatis 24 Jam:** Membatalkan pesanan non-tunai berstatus baru yang belum dibayar/ditolak jika melewati batas bayar (dijalankan melalui scheduler `pesanan:batalkan-kedaluwarsa` tiap 15 menit dan dicek ulang saat halaman status/bayar/admin dibuka).

---

## Teknologi yang Digunakan

- **Backend:** PHP 8.3+, Laravel 13
- **Frontend:** Blade Template, Tailwind CSS 4, JavaScript, Vite
- **Database:** MySQL
- **Pengujian:** PHPUnit (Feature & Unit Test)

---

## Cara Menjalankan (Ringkas)

> Panduan lengkap dari nol untuk Windows (Laragon) tersedia di [`docs/PANDUAN_MENJALANKAN.md`](docs/PANDUAN_MENJALANKAN.md).

```powershell
# 1. Pasang dependensi dan bangun aset Vite
composer install
npm install
npm run build

# 2. Siapkan .env (salin dari .env.example, lalu isi DB dan variabel TOKO_*)
copy .env.example .env
php artisan key:generate

# 3. Migrasi database, data awal, dan tautan storage
php artisan migrate
php artisan db:seed
php artisan storage:link

# 4. Jalankan server lokal
php artisan serve
# atau jalankan server + Vite bersamaan:
composer dev
```

- **Halaman pelanggan:** `http://127.0.0.1:8000`
- **Login admin:** `http://127.0.0.1:8000/admin/login` (lokal: `admin` / `admin12345`)

> **Catatan keamanan:** File `.env` dan gambar QRIS (`storage/app/public/qris/...`) tidak disimpan di repositori Git.

---

## Pengujian Otomatis

```powershell
php artisan test
```

Seluruh pengujian berjalan menggunakan SQLite in-memory (`phpunit.xml`), sehingga tidak memengaruhi database MySQL lokal.

---

## Dokumentasi Proyek

- [`docs/PANDUAN_MENJALANKAN.md`](docs/PANDUAN_MENJALANKAN.md) — Panduan instalasi dan menjalankan proyek di komputer lokal.
- [`docs/DATA_DEMO_DAN_BACKUP.md`](docs/DATA_DEMO_DAN_BACKUP.md) — Panduan menyiapkan data demo (`php artisan demo:siapkan`) serta backup dan pemulihan database lokal.
- [`docs/PENGUJIAN_BLACKBOX.md`](docs/PENGUJIAN_BLACKBOX.md) — Daftar skenario dan hasil pengujian Black Box aplikasi.

---

## Alur Kerja Git Tim

1. Selalu ambil kode terbaru dari branch `dev` sebelum mulai mengerjakan tugas.
2. Buat branch baru per tugas (misal `feature/...`, `fix/...`, atau `docs/...`).
3. Push branch lalu buka **Pull Request** ke `dev` untuk direview anggota lain sebelum di-merge.
4. Jangan pernah meng-commit `.env`, `vendor/`, `node_modules/`, atau file sensitif toko.
