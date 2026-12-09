<?php

namespace App\Services;

use App\Models\PeriodePo;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Kelola periode PO oleh admin (memakai PeriodePoService untuk aturan tanggal).
 *
 * - Urutan tanggal: tutup tidak sebelum buka, terima tidak sebelum tutup.
 * - Periode berstatus "aktif" tidak boleh bertumpuk dengan periode aktif lain.
 *   Periode "ditutup" tidak dihitung, jadi boleh dibuat atau ditutup kapan saja.
 * - Tanggal terima tidak bisa diubah kalau periode sudah punya pesanan
 *   (jadwal terima pesanan harus jatuh pada tanggal terima periodenya).
 * - Periode yang sudah punya pesanan tidak dihapus, cukup ditutup.
 */
class KelolaPeriodePoService
{
    public function __construct(private PeriodePoService $aturan)
    {
    }

    /**
     * @throws ValidationException
     */
    public function buat(array $data): PeriodePo
    {
        $this->periksa($data);

        return PeriodePo::create($data);
    }

    /**
     * @throws ValidationException
     */
    public function ubah(PeriodePo $periode, array $data): PeriodePo
    {
        return DB::transaction(function () use ($periode, $data) {
            $p = PeriodePo::whereKey($periode->getKey())->lockForUpdate()->firstOrFail();

            $this->periksa($data, $p);

            if ($p->tanggal_terima->toDateString() !== $data['tanggal_terima'] && $p->pesanan()->exists()) {
                throw ValidationException::withMessages([
                    'tanggal_terima' => 'Tanggal terima tidak bisa diubah karena sudah ada pesanan di periode ini.',
                ]);
            }

            $p->update($data);

            return $p;
        });
    }

    public function tutup(PeriodePo $periode): PeriodePo
    {
        $periode->update(['status' => PeriodePo::STATUS_DITUTUP]);

        return $periode;
    }

    /**
     * @throws ValidationException
     */
    public function hapus(PeriodePo $periode): void
    {
        DB::transaction(function () use ($periode) {
            $p = PeriodePo::whereKey($periode->getKey())->lockForUpdate()->firstOrFail();

            if ($p->pesanan()->exists()) {
                throw ValidationException::withMessages([
                    'periode' => 'Periode ini sudah punya pesanan, jadi tidak bisa dihapus. Tutup saja periodenya.',
                ]);
            }

            $p->delete();
        });
    }

    private function periksa(array $data, ?PeriodePo $lama = null): void
    {
        $buka = Carbon::parse($data['tanggal_buka']);
        $tutup = Carbon::parse($data['tanggal_tutup']);
        $terima = Carbon::parse($data['tanggal_terima']);

        if ($pesan = $this->aturan->cekRentang($buka, $tutup, $terima)) {
            throw ValidationException::withMessages([
                ($tutup->lt($buka) ? 'tanggal_tutup' : 'tanggal_terima') => $pesan,
            ]);
        }

        if ($data['status'] === PeriodePo::STATUS_AKTIF
            && $this->aturan->bertumpuk($buka, $tutup, $lama?->getKey())) {
            throw ValidationException::withMessages([
                'tanggal_buka' => 'Rentang tanggal bertumpuk dengan periode aktif lain.',
            ]);
        }
    }
}
