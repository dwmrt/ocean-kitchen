<?php

namespace App\Services;

use App\Models\Admin;
use App\Models\Pesanan;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Perubahan status pesanan oleh admin.
 *
 * - Alur maju satu langkah: baru -> diproses -> siap -> selesai.
 *   "dibatalkan" boleh dari status mana pun yang belum final (alasan wajib).
 *   "selesai" dan "dibatalkan" adalah status akhir.
 * - "diproses" hanya jika lunas, kecuali COD (boleh langsung diproses).
 * - COD yang diselesaikan otomatis ditandai lunas (uang diterima saat serah terima).
 * - id_admin diisi pada aksi pertama dan tidak ditimpa admin berikutnya.
 * - Baris pesanan dikunci selama proses, supaya aksi yang bersamaan tidak saling menimpa.
 */
class UbahStatusPesananService
{
    public const ALUR = [
        Pesanan::PESANAN_BARU => [Pesanan::PESANAN_DIPROSES, Pesanan::PESANAN_DIBATALKAN],
        Pesanan::PESANAN_DIPROSES => [Pesanan::PESANAN_SIAP, Pesanan::PESANAN_DIBATALKAN],
        Pesanan::PESANAN_SIAP => [Pesanan::PESANAN_SELESAI, Pesanan::PESANAN_DIBATALKAN],
    ];

    /** Pesan alasan perubahan ke status $tujuan tidak bisa dilakukan, atau null kalau bisa. */
    public static function alasanTidakBisa(Pesanan $p, string $tujuan): ?string
    {
        return match (true) {
            ! in_array($tujuan, self::ALUR[$p->status_pesanan] ?? [], true)
                => 'Status pesanan tidak bisa diubah ke status tersebut dari status saat ini.',
            $tujuan === Pesanan::PESANAN_DIPROSES
                && $p->metode_bayar === Pesanan::METODE_BAYAR_NON_TUNAI
                && $p->status_bayar !== Pesanan::BAYAR_LUNAS
                => 'Pesanan non-tunai baru bisa diproses setelah pembayarannya lunas.',
            default => null,
        };
    }

    /** Status tujuan yang tersedia untuk pesanan ini. */
    public static function pilihan(Pesanan $p): array
    {
        return array_values(array_filter(
            self::ALUR[$p->status_pesanan] ?? [],
            fn (string $tujuan) => self::alasanTidakBisa($p, $tujuan) === null,
        ));
    }

    /**
     * @throws ValidationException
     */
    public function ubah(Pesanan $pesanan, Admin $admin, string $tujuan, ?string $alasan = null): Pesanan
    {
        return DB::transaction(function () use ($pesanan, $admin, $tujuan, $alasan) {
            $p = Pesanan::whereKey($pesanan->getKey())->lockForUpdate()->firstOrFail();

            if ($pesan = self::alasanTidakBisa($p, $tujuan)) {
                throw ValidationException::withMessages(['ubah_status' => $pesan]);
            }

            if ($tujuan === Pesanan::PESANAN_DIBATALKAN && blank($alasan)) {
                throw ValidationException::withMessages(['alasan_batal' => 'Alasan pembatalan wajib diisi.']);
            }

            $data = ['status_pesanan' => $tujuan];

            if ($tujuan === Pesanan::PESANAN_DIBATALKAN) {
                $data['alasan_batal'] = $alasan;
            }

            if ($tujuan === Pesanan::PESANAN_SELESAI
                && $p->metode_bayar === Pesanan::METODE_BAYAR_COD
                && $p->status_bayar !== Pesanan::BAYAR_LUNAS) {
                $data['status_bayar'] = Pesanan::BAYAR_LUNAS;
            }

            if ($p->id_admin === null) {
                $data['id_admin'] = $admin->getKey();
            }

            $p->update($data);

            return $p;
        });
    }
}
