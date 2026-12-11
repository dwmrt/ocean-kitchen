<?php

namespace App\Services;

use App\Models\Produk;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Komposisi produk: bahan apa dan berapa takarannya untuk 1 satuan jual.
 *
 * - Satu bahan hanya boleh sekali per produk (ubah jumlahnya, jangan tambah dua baris).
 * - Satuan takaran selalu mengikuti satuan bahan (tidak disimpan di komposisi).
 * - HPP produk tidak diubah di sini. Menghitung ulang HPP adalah aksi terpisah di halaman HPP.
 * - Tabel diakses langsung lewat query builder, jadi tidak bergantung pada model KomposisiProduk.
 */
class KelolaKomposisiService
{
    private const TABEL = 'komposisi_produk';

    /**
     * @throws ValidationException
     */
    public function tambah(Produk $produk, int $idBahan, string $jumlahPakai): void
    {
        $idProduk = $produk->getAttribute('id_produk');

        if ($this->baris($idProduk)->where('id_bahan', $idBahan)->exists()) {
            throw $this->sudahAda();
        }

        try {
            DB::table(self::TABEL)->insert([
                'id_produk' => $idProduk,
                'id_bahan' => $idBahan,
                'jumlah_pakai' => $jumlahPakai,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } catch (UniqueConstraintViolationException) {
            throw $this->sudahAda();   // dua klik bersamaan: database yang menjaga
        }
    }

    public function ubah(Produk $produk, int $idKomposisi, string $jumlahPakai): void
    {
        $baris = $this->baris($produk->getAttribute('id_produk'))->where('id_komposisi', $idKomposisi);

        abort_unless($baris->exists(), 404);

        $baris->update(['jumlah_pakai' => $jumlahPakai, 'updated_at' => now()]);
    }

    public function hapus(Produk $produk, int $idKomposisi): void
    {
        $baris = $this->baris($produk->getAttribute('id_produk'))->where('id_komposisi', $idKomposisi);

        abort_unless($baris->exists(), 404);

        $baris->delete();
    }

    private function baris(mixed $idProduk)
    {
        return DB::table(self::TABEL)->where('id_produk', $idProduk);
    }

    private function sudahAda(): ValidationException
    {
        return ValidationException::withMessages([
            'id_bahan' => 'Bahan ini sudah ada di komposisi produk. Ubah jumlahnya saja.',
        ]);
    }
}
