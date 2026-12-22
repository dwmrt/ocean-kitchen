# Laporan Pengujian Black Box — Website Ocean Kitchen

- **Aplikasi:** Website UMKM Ocean Kitchen (Pre-Order)
- **Branch yang diuji:** `dev` (uji awal PR #63 pada 17 Des 2026; uji ulang PR #66 pada 19 Des; PR #68 & #70 pada 20 Des; PR #71 & verifikasi QRIS/env pada 21 Des; verifikasi ulang setelah PR #73 `chore/data-demo-dan-backup` & PR #74 `feature/ui-detail-dan-bayar` pada 22 Des 2026)
- **Tanggal pengujian:** 17 Desember 2026 *(uji ulang terbaru: 22 Desember 2026)*
- **Penguji:** Dewi Murtafi'ah (Project Manager)
- **Lingkungan uji:** Windows, PHP 8.3.36, Laravel 13, SQLite terisolasi (salinan migrasi & `DatabaseSeeder` penuh), serta `.env` & storage proyek aktual
- **Hasil Tes Otomatis Tambahan (`php artisan test`):** **259 / 259 tes lulus** (1.127 assertions)

---

## A. Halaman Pelanggan — Beranda, Katalog, Detail Produk, & Ongkir

| Kode | Fitur | Skenario Uji | Langkah Pengujian | Hasil yang Diharapkan | Hasil Aktual | Status |
|---|---|---|---|---|---|---|
| BB-01 | Banner PO (Dibuka) | Menampilkan status PO saat periode aktif mencakup hari ini | Periode PO aktif mencakup hari ini, lalu buka `/` dan `/katalog`. | Banner menampilkan **PO DIBUKA** beserta tanggal buka, tutup, dan terima; tombol **Pesan** aktif. | Beranda (`/`) dan Katalog (`/katalog`) mengembalikan HTTP 200, menampilkan banner **PO DIBUKA** beserta tanggal periode aktif, dan tombol **Pesan** aktif (`onclick="tambahKeKeranjang(this)"`). | **Lulus** |
| BB-02 | Banner PO (Ditutup) | Menampilkan status PO saat tidak ada periode dibuka | Tutup semua periode PO aktif, lalu muat ulang `/` dan `/katalog`. | Banner menampilkan **PO BELUM DIBUKA** atau **PO DITUTUP**; seluruh tombol produk menjadi **PO ditutup** (nonaktif). | Banner berubah menjadi **PO DITUTUP** dan seluruh tombol produk menjadi nonaktif (**PO ditutup**). | **Lulus** |
| BB-03 | Filter Kategori | Menyaring produk berdasarkan tab kategori | Akses `/katalog?kategori=Cake` dan `/katalog?kategori=Donat`. | Hanya produk aktif pada kategori terpilih yang ditampilkan. | Filter `Cake` hanya menampilkan produk Cake (mis. *Mocca Jadul*) tanpa *Donat toping*; filter `Donat` hanya menampilkan produk Donat (*Donat toping*) tanpa *Mocca Jadul*. | **Lulus** |
| BB-04 | Detail Produk | Membuka detail produk aktif & produk nonaktif | Akses `/produk/{id}` produk aktif dan produk berstatus nonaktif. | Produk aktif tampil lengkap; produk nonaktif mengembalikan halaman **404**. | Detail produk aktif (`/produk/5`) tampil lengkap (HTTP 200, termasuk minimal order); produk nonaktif mengembalikan **HTTP 404**. | **Lulus** |
| BB-05 | Informasi Ongkir | Melihat tabel ongkos kirim | Buka `/katalog` dan cek bagian **Tarif Ongkos Kirim**. | Menampilkan tarif **Antar maks. 10 km: Rp 10.000** dan **Ambil di toko: Gratis**. | Tabel ongkir di `/katalog` menampilkan **Antar maks. 10 km** (`Rp 10.000`) dan **Ambil di toko** (`Gratis`). | **Lulus** |

---

## B. Keranjang & Form Pemesanan (`/pesan`)

| Kode | Fitur | Skenario Uji | Langkah Pengujian | Hasil yang Diharapkan | Hasil Aktual | Status |
|---|---|---|---|---|---|---|
| BB-06 | Tambah ke Keranjang | Memilih produk dengan minimal order > 1 | Cek atribut tombol *Donat toping* (min. order 6) & uji `POST /api/hitung-total` jumlah < 6 vs = 6. | Produk memuat `min_order = 6`; server menolak jumlah < 6 dan menghitung subtotal benar saat jumlah 6. | Tombol Pesan memuat `data-min="6"` untuk *Donat toping*; server menolak jumlah 1 (HTTP 422) dan menghitung subtotal benar saat jumlah 6 (`Rp 30.000`). | **Lulus** |
| BB-07 | Ubah & Hapus Item | Menambah & mengubah jumlah item | Kirim perubahan jumlah item ke `POST /api/hitung-total` (6 → 7) dan cek logika hapus di `keranjang.js`. | Jumlah bertambah/berkurang dan total diperbarui server; jika di bawah minimal order item terhapus. | `/api/hitung-total` memperbarui subtotal & total dari server dengan tepat; logika `ubahJumlah()` di `keranjang.js` menghapus item saat `< minOrder`. *(Bug rate limiter berbagi counter yang sempat ditemukan saat uji awal sudah diperbaiki BE pada PR #68.)* | **Lulus** |
| BB-08 | Hitung Total (Ambil vs Antar) | Perbedaan ongkir saat ganti metode terima | Uji `POST /api/hitung-total` untuk `ambil` vs `antar` dengan `id_tarif`. | Ambil di rumah: ongkir **Rp 0**; Antar: ongkir **Rp 10.000**. | Ambil di rumah ongkir `Rp 0`; Antar ongkir `Rp 10.000` (`total = subtotal + 10.000`). Tautan WhatsApp penjual tampil sesuai `TOKO_WHATSAPP` di `.env`. | **Lulus** |
| BB-09 | Validasi Input Pesan | Mengirim form dengan data kosong / nomor HP salah / alamat pendek | Kirim `POST /pesan` dengan nama kosong, HP `12345`, metode `antar` + alamat pendek, jadwal & metode bayar kosong. | Pesanan ditolak dan muncul pesan error yang jelas di masing-masing kolom. | Server menolak dengan **HTTP 422** dan mengembalikan pesan error untuk `nama_pelanggan`, `no_hp`, `alamat`, `id_tarif`, `jadwal_terima`, `metode_bayar`, dan `items`. | **Lulus** |
| BB-10 | Buat Pesanan (Non-Tunai) | Membuat pesanan valid dengan metode non-tunai | Kirim `POST /pesan` dengan data valid, metode `ambil`, dan `non_tunai`. | Pesanan tersimpan, mendapat kode `OK-XXXXXXXX`, batas bayar 24 jam, dan URL halaman bayar. | Tersimpan (**HTTP 201**), kode `OK-E8B2WSFZ`, `batas_bayar` 24 jam tercatat, dan mengarah ke `/pesanan/OK-E8B2WSFZ/bayar`. | **Lulus** |
| BB-11 | Buat Pesanan (COD) | Membuat pesanan valid dengan metode COD & Antar | Kirim `POST /pesan` dengan data valid, metode `antar`, alamat lengkap, dan `cod`, lalu buka halaman bayar. | Pesanan tersimpan dengan ongkir Rp 10.000, tanpa batas bayar, dan halaman bayar tanpa form unggah bukti. | Tersimpan (**HTTP 201**, kode `OK-79X69LZU`), ongkir `Rp 10.000`, `batas_bayar = null`, dan halaman bayar tampil dengan info COD tanpa form unggah bukti. | **Lulus** |
| BB-12 | Tolak Saat PO Tutup | Mencoba memesan ketika periode PO ditutup | Tutup periode PO aktif, lalu kirim `POST /pesan`. | Server menolak pesanan dengan pesan bahwa pemesanan sedang ditutup. | Ditolak (**HTTP 422**) dengan pesan: *"Maaf, pemesanan sedang ditutup. Silakan tunggu periode PO berikutnya."* | **Lulus** |

---

## C. Pembayaran, Unggah Bukti, & Pembatalan Otomatis

| Kode | Fitur | Skenario Uji | Langkah Pengujian | Hasil yang Diharapkan | Hasil Aktual | Status |
|---|---|---|---|---|---|---|
| BB-13 | Halaman Bayar | Memeriksa informasi pembayaran non-tunai | Konfigurasi `TOKO_QRIS_PATH` & `TOKO_BANK_*` di `.env`, taruh file QRIS di `storage/app/public/qris/`, lalu buka `/pesanan/{kode}/bayar`. | Menampilkan kode pesanan, rincian item, total, batas bayar 24 jam, gambar QRIS, nomor rekening, dan form unggah bukti. | Sempat gagal pada uji awal karena `.env` & file QRIS lokal belum dipasang. Setelah `.env` dan file QRIS terpasang (21 Des), kode pesanan, rincian, total, batas bayar 24 jam, gambar QRIS, nomor rekening bank, dan form unggah bukti seluruhnya tampil benar (HTTP 200). | **Lulus** |
| BB-14 | Unggah Bukti Valid | Mengunggah foto PNG asli ≤ 5 MB | Unggah gambar PNG valid ke `POST /pesanan/{kode}/bukti`, lalu buka ulang halaman bayar. | Unggahan berhasil, status bayar jadi **Menunggu verifikasi**, nama file diacak, dan form unggah disembunyikan. | Foto PNG diterima (redirect ke halaman bayar), status menjadi `menunggu_verifikasi`, nama file diacak (`bukti/...png`), dan form unggah disembunyikan. | **Lulus** |
| BB-15 | Validasi File Bukti | Mengunggah file `.pdf` dan file teks menyamar `.jpg` | Kirim file `.pdf` dan file teks `palsu.jpg` ke `POST /pesanan/{kode}/bukti`. | Server menolak file; status bayar tetap `belum_dibayar` dan tidak ada file tersimpan. | Keduanya ditolak server (**HTTP 422**); status bayar tetap `belum_dibayar` dan tidak ada file tersimpan. | **Lulus** |
| BB-16 | Privasi File Bukti | Memastikan file bukti tidak bisa diakses publik | Cek lokasi penyimpanan file bukti dan akses `/admin/pesanan/{kode}/bukti` tanpa login. | File tersimpan di disk privat (`storage/app/private`), tidak ada di disk `public`, dan ditolak tanpa login. | Tersimpan hanya di disk privat (`local`), tidak ada di disk `public`, dan akses `/admin/pesanan/{kode}/bukti` tanpa login dialihkan ke login (HTTP 302). | **Lulus** |
| BB-17 | Pembatalan Otomatis | Pesanan non-tunai melewati batas bayar 24 jam | Buat pesanan non-tunai (`OK-GVJMTDRU`), set `batas_bayar` ke masa lampau, jalankan `php artisan pesanan:batalkan-kedaluwarsa`. | Status pesanan otomatis berubah menjadi **Dibatalkan** dengan alasan *"Batas waktu pembayaran terlewati"*. | Pesanan otomatis berubah ke `dibatalkan` dengan alasan *"Batas waktu pembayaran terlewati"*. | **Lulus** |

---

## D. Cek Status Pesanan (`/cek-status` & `/pesanan/{kode}`)

| Kode | Fitur | Skenario Uji | Langkah Pengujian | Hasil yang Diharapkan | Hasil Aktual | Status |
|---|---|---|---|---|---|---|
| BB-18 | Akses Menu Navbar | Membuka Cek Pesanan dari menu navigasi atas | Periksa tautan menu **Cek Pesanan** di navbar (`partials/navbar.blade.php`) setelah PR #71. | Mengarah ke halaman `/cek-status`. | Sempat gagal pada uji awal (17 Des) karena `href="#"`. Setelah PR #71 (21 Des), menu **Cek Pesanan** di navbar mengarah langsung ke `/cek-status` (`route('pesanan.cek')`) beserta penanda aktif. | **Lulus** |
| BB-19 | Cari Kode Valid | Mencari kode pesanan dengan huruf kecil dan spasi | Kirim `POST /cek-status` dengan input `ok-e8b 2wsfz`. | Kode dirapikan otomatis dan dialihkan ke `/pesanan/OK-E8B2WSFZ`. | Input dirapikan otomatis dan diarahkan ke `/pesanan/OK-E8B2WSFZ` (HTTP 302). | **Lulus** |
| BB-20 | Cari Kode Tidak Ada | Mencari kode pesanan asal | Kirim `POST /cek-status` dengan `OK-TIDAKADA`. | Muncul pesan bahwa kode pesanan tidak ditemukan. | Dikembalikan ke `/cek-status` dengan pesan: *"Kode pesanan tidak ditemukan. Periksa kembali kode Anda."* | **Lulus** |
| BB-21 | Privasi Halaman Status | Memeriksa data pribadi di halaman status | Buka `/pesanan/OK-79X69LZU` (pesanan antar) dan cek konten HTML. | **Tidak menampilkan** nama pelanggan, nomor HP, maupun alamat lengkap. | Halaman dimuat (HTTP 200) menampilkan kode, tahapan, status bayar, dan rincian; nama, nomor HP, dan alamat lengkap tidak ditampilkan. | **Lulus** |

---

## E. Autentikasi & Keamanan Admin (`/admin`)

| Kode | Fitur | Skenario Uji | Langkah Pengujian | Hasil yang Diharapkan | Hasil Aktual | Status |
|---|---|---|---|---|---|---|
| BB-22 | Proteksi Rute Admin | Mengakses halaman admin tanpa login | Akses `/admin`, `/admin/pesanan`, dan `/admin/laporan` tanpa login. | Seluruhnya langsung dialihkan ke `/admin/login`. | Ketiganya dialihkan ke `/admin/login` (HTTP 302). | **Lulus** |
| BB-23 | Login Gagal & Rate Limit | Salah password berulang kali (6x dalam 1 menit) | Kirim `POST /admin/login` dengan password salah sebanyak 6 kali berturut-turut. | Muncul pesan umum *"Username atau password salah."*; percobaan ke-6 diblokir (**HTTP 429**). | Pesan umum *"Username atau password salah."* muncul, dan percobaan ke-6 diblokir dengan **HTTP 429 (Too Many Requests)**. | **Lulus** |
| BB-24 | Login Berhasil | Masuk dengan akun admin valid | Kirim `POST /admin/login` dengan `admin` / `admin12345`, lalu buka `/admin`. | Masuk ke `/admin` (Dashboard) dan semua menu navigasi admin terlihat. | Berhasil masuk ke `/admin` (HTTP 200) dengan seluruh menu navigasi admin (*Kelola Pesanan, Periode PO, Produk, Bahan Baku, Laporan, HPP*) tampil. | **Lulus** |
| BB-25 | Logout & Anti-Cache | Cek header anti-cache & akses kembali setelah Keluar | Periksa header `Cache-Control` halaman admin, klik `POST /admin/logout`, lalu akses `/admin`. | Header anti-cache aktif (`no-store`) dan akses `/admin` setelah logout dialihkan ke `/admin/login`. | Header `Cache-Control: no-store, private` aktif, dan setelah logout akses `/admin` langsung dialihkan ke `/admin/login` (HTTP 302). | **Lulus** |

---

## F. Panel Admin — Kelola Pesanan, Verifikasi, & Ubah Status

| Kode | Fitur | Skenario Uji | Langkah Pengujian | Hasil yang Diharapkan | Hasil Aktual | Status |
|---|---|---|---|---|---|---|
| BB-26 | Filter & Cari Pesanan | Menyaring daftar pesanan masuk | Akses `/admin/pesanan?q=OK-E8B2WSFZ&bayar=menunggu_verifikasi`. | Hanya pesanan yang cocok filter yang ditampilkan. | Menampilkan pesanan `OK-E8B2WSFZ` dan mengecualikan pesanan lain (`OK-79X69LZU`) dengan HTTP 200. | **Lulus** |
| BB-27 | Lihat Detail & Bukti Privat | Membuka detail pesanan dan file bukti bayar | Akses `/admin/pesanan/OK-E8B2WSFZ` dan `/admin/pesanan/OK-E8B2WSFZ/bukti`. | Data pelanggan (dengan tautan WA), rincian item, dan gambar bukti bayar tampil dengan benar. | Detail menampilkan nama, tautan WA (`wa.me/6281234567890`), rincian item, dan endpoint bukti privat mengembalikan file gambar (HTTP 200). | **Lulus** |
| BB-28 | Tolak Bukti Pembayaran | Tolak dengan alasan pendek (< 5 karakter) lalu alasan valid, dan pelanggan unggah ulang | Kirim alasan `"abc"`, lalu `"Nominal transfer tidak sesuai"`, lalu pelanggan unggah ulang foto PNG. | Alasan < 5 karakter ditolak; alasan valid ubah status ke **Ditolak** + perpanjang 24 jam; unggah ulang kembalikan ke **Menunggu verifikasi**. | Alasan `"abc"` ditolak; alasan valid mengubah status ke `ditolak` + perpanjang 24 jam; unggah ulang pelanggan berhasil kembali ke `menunggu_verifikasi` dengan `alasan_tolak` dibersihkan. | **Lulus** |
| BB-29 | Setujui Pembayaran | Menyetujui bukti pembayaran non-tunai | Kirim `POST /admin/pesanan/OK-E8B2WSFZ/verifikasi/setuju`. | Status bayar menjadi **Lunas** dan `id_admin` tercatat. | Status bayar berubah menjadi `lunas` dan `id_admin` penanggung jawab tercatat. | **Lulus** |
| BB-30 | Aturan Status Non-Tunai | Proses non-tunai sebelum lunas vs setelah lunas | Coba ubah ke `diproses` sebelum lunas; lalu setelah lunas ubah `diproses → siap → selesai`. | Sebelum lunas ditolak; setelah lunas maju satu langkah hingga **Selesai**. | Sebelum lunas ditolak (status tetap `baru`); setelah lunas berhasil maju bertahap `diproses → siap → selesai`. | **Lulus** |
| BB-31 | Aturan Status COD | Memproses & menyelesaikan pesanan COD | Pada pesanan COD `OK-79X69LZU`, ubah status `diproses → siap → selesai`. | COD boleh langsung diproses; saat **Selesai** status bayar otomatis menjadi **Lunas**. | COD berhasil langsung `diproses` tanpa lunas dulu, dan otomatis menjadi `status_bayar = lunas` saat diubah ke `selesai`. | **Lulus** |
| BB-32 | Batalkan Pesanan | Membatalkan tanpa alasan vs dengan alasan | Ubah status ke `dibatalkan` dengan alasan kosong, lalu dengan alasan `"Pelanggan meminta pembatalan"`. | Tanpa alasan ditolak; dengan alasan berhasil menjadi **Dibatalkan**. | Alasan kosong ditolak (tetap `baru`); alasan valid berhasil mengubah ke `dibatalkan` beserta catatan alasannya. | **Lulus** |

---

## G. Panel Admin — Periode PO, Produk, Bahan Baku, Komposisi, HPP, & Laporan

| Kode | Fitur | Skenario Uji | Langkah Pengujian | Hasil yang Diharapkan | Hasil Aktual | Status |
|---|---|---|---|---|---|---|
| BB-33 | CRUD & Validasi Periode PO | Tambah periode bertumpuk, tanggal terbalik, dan rentang valid | Kirim periode bertumpuk & tanggal tutup < tanggal buka; lalu kirim periode valid. | Periode bertumpuk & tanggal terbalik ditolak; periode valid tersimpan. | Periode bertumpuk dan tanggal tutup < buka sama-sama ditolak; periode dengan rentang valid tersimpan. | **Lulus** |
| BB-34 | Proteksi Periode Berpesanan | Ubah tanggal terima / hapus periode berpesanan, lalu tutup periode | Coba `PUT` ubah `tanggal_terima` & `DELETE` pada periode berpesanan; lalu `POST .../tutup`. | Ubah tanggal terima & hapus ditolak; aksi **Tutup** berhasil. | Perubahan tanggal terima dan penghapusan ditolak; aksi `tutup` berhasil mengubah status ke `ditutup`. | **Lulus** |
| BB-35 | Kelola Produk | Tambah + upload foto, lalu nonaktifkan produk | Tambah *Kue Uji BlackBox* dengan foto PNG, cek di `/katalog`, lalu ubah status ke `nonaktif`. | Produk aktif tampil di katalog; setelah dinonaktifkan hilang dari katalog tapi tetap ada di admin. | Produk beserta foto berhasil ditambah dan tampil di katalog; setelah dinonaktifkan hilang dari `/katalog` dan tetap tercatat di `/admin/produk`. | **Lulus** |
| BB-36 | Kelola Bahan Baku | Tambah, proteksi hapus bahan terpakai, & hapus bahan baru | Coba `DELETE` bahan yang dipakai komposisi; tambah bahan baru (`Satuan: Gram`), lalu hapus bahan baru tersebut. | Bahan dipakai komposisi tidak bisa dihapus; bahan baru tersimpan (satuan diseragamkan) & bisa dihapus. | Bahan terpakai komposisi ditolak saat dihapus; bahan baru tersimpan (satuan diseragamkan jadi `gram`) dan berhasil dihapus. | **Lulus** |
| BB-37 | Komposisi Produk | Tambah, anti-duplikat, ubah takaran, & hapus | Tambah bahan ke komposisi, coba tambah bahan sama lagi, ubah takaran ke 250, lalu hapus. | Bahan duplikat ditolak; ubah takaran & hapus berhasil. | Tambah berhasil, duplikat bahan ditolak (tetap 1 baris), ubah takaran ke `250` berhasil, dan hapus berhasil. | **Lulus** |
| BB-38 | Perhitungan & Status HPP | Simpan HPP, ubah harga bahan → status Usang, lalu hitung ulang | Simpan HPP produk berkomposisi, naikkan harga bahannya Rp 5.000, cek status HPP, lalu hitung ulang. | Status jadi **Terkini**, berubah **Usang** saat harga bahan naik, kembali **Terkini** usai hitung ulang (+ peringatan perkiraan tampil). | Simpan HPP → status **Terkini**; setelah harga bahan dinaikkan status otomatis jadi **Usang**; setelah hitung ulang kembali **Terkini**. | **Lulus** |
| BB-39 | Produk Tanpa Komposisi | Membuka HPP produk tanpa komposisi | Buka `/admin/hpp/{id}` milik produk baru tanpa komposisi. | Menampilkan **"HPP belum bisa dihitung"** (bukan Rp 0) dan tanpa tombol simpan. | Menampilkan *"HPP belum bisa dihitung"* dan tombol simpan HPP disembunyikan. | **Lulus** |
| BB-40 | Laporan Penjualan | Total pendapatan, produk terlaris, & filter periode PO | Buka `/admin/laporan?po={id_po}` setelah ada 2 pesanan lunas & 2 pesanan dibatalkan. | Hanya menghitung 2 pesanan lunas & tidak dibatalkan; pesanan dibatalkan dikecualikan. | Hanya menghitung 2 pesanan lunas (`OK-E8B2WSFZ` & `OK-79X69LZU`, total `Rp 70.000`), mengecualikan 2 pesanan dibatalkan. | **Lulus** |

---

## H. Uji Responsif (Ponsel & Komputer)

> *Catatan: Pemeriksaan responsif berbasis markup/CSS aktual; untuk `BB-41` disarankan 1x pemeriksaan visual langsung di browser ukuran 375px.*

| Kode | Fitur | Skenario Uji | Langkah Pengujian | Hasil yang Diharapkan | Hasil Aktual | Status |
|---|---|---|---|---|---|---|
| BB-41 | Responsif Pelanggan | Akses halaman pelanggan di layar ponsel (375px) | Cek markup & CSS responsif `/`, `/katalog`, `/pesan`, `/cek-status`, `/pesanan/{kode}`. | Tata letak rapi, tidak terpotong ke samping, teks & tombol mudah ditekan. | Secara kode Tailwind sudah menggunakan `flex-wrap`, `overflow-x-auto`, dan grid responsif (`lg:grid-cols-2`, `grid-cols-2 sm:grid-cols-4`). Perlu 1x cek visual langsung di Chrome 375px. | **Perlu Uji Visual** |
| BB-42 | Responsif Admin | Akses halaman admin di layar ponsel (375px) | Cek markup & CSS responsif `admin/layout.blade.php` & halaman admin setelah PR #66 (`feature/admin-ui`). | Tabel dapat digulir horizontal dan navigasi tetap rapi tanpa meluap keluar layar. | Sempat gagal pada uji awal (17 Des) karena `nav` lama tidak `flex-wrap`. Setelah PR #66 (19 Des), `admin/layout-sementara.blade.php` mewarisi `admin/layout.blade.php` dengan sidebar gelap yang menjadi bilah atas `flex-wrap` di HP, `min-w-0`, dan tabel `overflow-x-auto`. | **Lulus** |

---

## Ringkasan Hasil Pengujian

| Keterangan | Jumlah |
|---|---|
| Total Skenario | 42 |
| **Lulus** | **41** |
| **Gagal** | **0** |
| **Perlu Uji Visual Manual (Browser 375px)** | **1** (`BB-41`) |
| **Tingkat Keberhasilan (dari 41 skenario teruji)** | **100%** *(41 / 41)* |
| **Tes Otomatis PHPUnit (`php artisan test`)** | **259 / 259 Lulus (100%)** |

---

## Daftar Temuan Bug & Perbaikan Selama Pengujian

| No | Kode Uji | Deskripsi Temuan | Bagian | Status Perbaikan |
|---|---|---|---|---|
| 1 | `BB-18` | Menu **Cek Pesanan** di `resources/views/partials/navbar.blade.php` sebelumnya masih `href="#"`. | FE | **Sudah diperbaiki (PR #71)** |
| 2 | `BB-13` & `BB-08` | Variabel `TOKO_BANK_*`, `TOKO_ALAMAT_AMBIL`, `TOKO_WHATSAPP`, dan file QRIS lokal belum dikonfigurasi saat uji awal. Contoh `TOKO_QRIS_PATH` di `docs/PANDUAN_MENJALANKAN.md` juga telah diperbaiki BE pada PR #65. | Setup Lokal / Docs | **Sudah terverifikasi di lingkungan lokal (`.env` & gambar QRIS dipasang)** |
| 3 | `BB-42` | Navigasi admin di `resources/views/admin/layout-sementara.blade.php` lama memakai `display: flex` tanpa `flex-wrap: wrap` sehingga meluap di layar HP 375px. | FE | **Sudah diperbaiki (PR #66)** |
| 4 | `BB-07`–`BB-15` | **Rate limiter berbagi counter antar rute di `routes/web.php`**: penggunaan `throttle:60,1` dan `throttle:10,1` tanpa prefix membuat klik `+`/`-` ≥ 10 kali di `/pesan` memblokir `POST /pesan` dengan HTTP 429. | BE | **Sudah diperbaiki (PR #68)** *(tiap rute publik & login admin diberi prefix unik + `RateLimiterRutePublikTest`)* |
| 5 | PR #66 | **Pesan sukses (`session('status')`) & error (`$errors`) muncul ganda (2x)** di 9 view admin karena sudah tampil terpusat di `admin/layout.blade.php`. | BE / FE | **Sudah diperbaiki (PR #70)** *(blok duplikat di 9 view admin dihapus + `PesanAdminTunggalTest`)* |
| 6 | PR #66 | Warna badge `Lunas` dan `Menunggu verifikasi` di `components/admin/status-badge.blade.php` sebelumnya sama (`#ffd0a0`), serta selector `[&_input]` di `admin/layout.blade.php` ikut terkena checkbox form bahan baku. | FE | **Sudah diperbaiki (PR #71)** |
