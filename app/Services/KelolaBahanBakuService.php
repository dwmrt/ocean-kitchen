<?php

namespace App\Services;

use App\Models\BahanBaku;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Tambah, ubah, dan hapus bahan baku oleh admin.
 *
 * - Data sudah divalidasi controller (daftar kolom tetap), jadi disimpan apa adanya.
 * - Bahan yang sudah dipakai di komposisi produk TIDAK boleh dihapus
 *   (ubah dulu komposisinya). Database juga menjaganya lewat foreign key restrict.
 */
class KelolaBahanBakuService
{
    public function buat(array $data): BahanBaku
    {
        return BahanBaku::forceCreate($data);
    }

    public function ubah(BahanBaku $bahan, array $data): void
    {
        BahanBaku::where('id_bahan', $bahan->getAttribute('id_bahan'))->update($data);
    }

    /**
     * @throws ValidationException
     */
    public function hapus(BahanBaku $bahan): void
    {
        $id = $bahan->getAttribute('id_bahan');

        DB::transaction(function () use ($id) {
            BahanBaku::where('id_bahan', $id)->lockForUpdate()->firstOrFail();

            $dipakai = DB::table('komposisi_produk')->where('id_bahan', $id)->count();

            if ($dipakai > 0) {
                throw ValidationException::withMessages([
                    'bahan' => "Bahan ini dipakai di $dipakai komposisi produk, jadi tidak bisa dihapus. Ubah komposisinya dulu.",
                ]);
            }

            BahanBaku::where('id_bahan', $id)->delete();
        });
    }
}
