<?php

namespace App\Services;

use App\Models\Admin;
use App\Models\Pesanan;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Verifikasi bukti pembayaran non-tunai oleh admin.
 *
 * - Hanya pesanan non-tunai, belum dibatalkan, dengan status bayar "menunggu verifikasi".
 * - Setuju: status bayar menjadi "lunas".
 * - Tolak: alasan wajib, status bayar menjadi "ditolak", batas bayar diperpanjang 24 jam
 *   (dihitung dari saat ditolak) supaya pelanggan sempat mengunggah ulang.
 * - id_admin diisi pada aksi pertama dan tidak ditimpa oleh admin berikutnya.
 * - Baris pesanan dikunci selama proses, supaya klik ganda atau unggah ulang
 *   yang bersamaan tidak saling menimpa.
 */
class VerifikasiPembayaranService
{
    public const PERPANJANGAN_JAM = 24;

    /** Pesan alasan pesanan tidak bisa diverifikasi, atau null kalau bisa. */
    public static function alasanTidakBisa(Pesanan $p): ?string
    {
        return match (true) {
            $p->metode_bayar !== Pesanan::METODE_BAYAR_NON_TUNAI
                => 'Pesanan bayar di tempat (COD) tidak memakai verifikasi bukti.',
            $p->status_pesanan === Pesanan::PESANAN_DIBATALKAN
                => 'Pesanan ini sudah dibatalkan.',
            $p->status_bayar !== Pesanan::BAYAR_MENUNGGU
                => 'Hanya pembayaran berstatus "menunggu verifikasi" yang bisa diverifikasi.',
            ! $p->bukti_bayar
                => 'Bukti pembayaran belum diunggah.',
            default => null,
        };
    }

    public function setuju(Pesanan $pesanan, Admin $admin): Pesanan
    {
        return $this->ubah($pesanan, $admin, [
            'status_bayar' => Pesanan::BAYAR_LUNAS,
            'alasan_tolak' => null,
        ]);
    }

    public function tolak(Pesanan $pesanan, Admin $admin, string $alasan): Pesanan
    {
        return $this->ubah($pesanan, $admin, [
            'status_bayar' => Pesanan::BAYAR_DITOLAK,
            'alasan_tolak' => $alasan,
            'batas_bayar' => now()->addHours(self::PERPANJANGAN_JAM),
        ]);
    }

    /**
     * @throws ValidationException
     */
    private function ubah(Pesanan $pesanan, Admin $admin, array $perubahan): Pesanan
    {
        return DB::transaction(function () use ($pesanan, $admin, $perubahan) {
            $p = Pesanan::whereKey($pesanan->getKey())->lockForUpdate()->firstOrFail();

            if ($pesan = self::alasanTidakBisa($p)) {
                throw ValidationException::withMessages(['verifikasi' => $pesan]);
            }

            if ($p->id_admin === null) {
                $perubahan['id_admin'] = $admin->getKey();
            }

            $p->update($perubahan);

            return $p;
        });
    }
}
