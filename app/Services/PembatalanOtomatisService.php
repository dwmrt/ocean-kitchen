<?php

namespace App\Services;

use App\Models\Pesanan;
use Illuminate\Database\Eloquent\Builder;

/**
 * Membatalkan pesanan non-tunai yang melewati batas bayar (24 jam sejak dibuat).
 *
 * Yang dibatalkan: pesanan NON-TUNAI, status pesanan "baru", status bayar "belum dibayar"
 * atau "ditolak", dan batas_bayar sudah lewat.
 * TIDAK dibatalkan:
 *   - "menunggu verifikasi" (bukti sudah diunggah; lambatnya admin bukan salah pelanggan)
 *   - "lunas", pesanan COD (tanpa batas bayar), dan pesanan yang sudah dibatalkan/diproses.
 *
 * Memakai SATU perintah UPDATE bersyarat, jadi aman dari balapan dengan UploadBukti:
 * kalau bukti masuk lebih dulu, syaratnya tidak terpenuhi lagi; kalau pembatalan lebih dulu,
 * UploadBukti menolak karena pesanan sudah dibatalkan.
 *
 * Dipanggil dari dua tempat supaya hasilnya benar walau cron terlambat atau tidak tersedia:
 *   1. perintah terjadwal  pesanan:batalkan-kedaluwarsa  (tiap 15 menit)
 *   2. saat pelanggan membuka halaman status/bayar pesanannya
 */
class PembatalanOtomatisService
{
    public const ALASAN = 'Batas waktu pembayaran terlewati';

    /** Batalkan semua pesanan yang kedaluwarsa. Mengembalikan jumlah yang dibatalkan. */
    public function batalkanKedaluwarsa(): int
    {
        return $this->kedaluwarsa()->update($this->perubahan());
    }

    /** Batalkan satu pesanan kalau kedaluwarsa. Mengembalikan true kalau dibatalkan. */
    public function batalkanJikaKedaluwarsa(Pesanan $pesanan): bool
    {
        return $this->kedaluwarsa()
            ->whereKey($pesanan->getKey())
            ->update($this->perubahan()) > 0;
    }

    private function kedaluwarsa(): Builder
    {
        return Pesanan::query()
            ->where('metode_bayar', Pesanan::METODE_BAYAR_NON_TUNAI)
            ->where('status_pesanan', Pesanan::PESANAN_BARU)
            ->whereIn('status_bayar', [Pesanan::BAYAR_BELUM, Pesanan::BAYAR_DITOLAK])
            ->whereNotNull('batas_bayar')
            ->where('batas_bayar', '<', now());
    }

    private function perubahan(): array
    {
        return [
            'status_pesanan' => Pesanan::PESANAN_DIBATALKAN,
            'alasan_batal' => self::ALASAN,
        ];
    }
}
