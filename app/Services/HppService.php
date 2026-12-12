<?php

namespace App\Services;

use App\Models\Produk;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Perhitungan HPP (biaya bahan untuk 1 satuan jual).
 *
 *   harga per satuan = harga_bahan / jumlah (per kemasan)
 *   HPP              = jumlah dari (jumlah_pakai x harga per satuan)
 *
 * - Produk tanpa komposisi: total null ("belum bisa dihitung"), bukan 0.
 * - Bahan dengan jumlah per kemasan 0 membuat HPP tidak bisa dihitung (pembagi nol),
 *   daripada menghasilkan angka yang terlalu kecil secara diam-diam.
 * - Bahan berstatus harga_estimasi dicatat supaya halaman bisa memberi peringatan "masih perkiraan".
 * - HPP yang tersimpan di produk.hpp dibandingkan dengan hitungan terbaru: kalau beda, statusnya "usang".
 * - Biaya selain bahan (tenaga kerja, gas, listrik) memang belum dihitung.
 */
class HppService
{
    public const STATUS_BELUM_ADA_KOMPOSISI = 'belum_ada_komposisi';
    public const STATUS_TIDAK_VALID = 'tidak_valid';
    public const STATUS_BELUM_DISIMPAN = 'belum_disimpan';
    public const STATUS_USANG = 'usang';
    public const STATUS_TERKINI = 'terkini';

    /** Rincian HPP satu produk. */
    public function rincian(Produk $produk): array
    {
        return $this->hitung($this->ambilBaris($produk->getAttribute('id_produk')));
    }

    /** Rincian HPP semua produk yang punya komposisi, dengan id_produk sebagai kunci. */
    public function semua(): array
    {
        return $this->ambilBaris()->groupBy('id_produk')->map(fn (Collection $g) => $this->hitung($g))->all();
    }

    /**
     * @param  Collection  $baris  baris komposisi + data bahan (lihat ambilBaris)
     * @return array{baris: array, total: ?float, perkiraan: array, masalah: array}
     */
    public function hitung(Collection $baris): array
    {
        $rincian = [];
        $total = 0.0;
        $masalah = [];
        $perkiraan = [];

        foreach ($baris as $b) {
            $kemasan = (float) $b->jumlah;

            if ($kemasan <= 0) {
                $masalah[] = $b->nama_bahan;
                continue;
            }

            $perSatuan = (float) $b->harga_bahan / $kemasan;
            $biaya = (float) $b->jumlah_pakai * $perSatuan;
            $total += $biaya;

            if ($b->harga_estimasi) {
                $perkiraan[] = $b->nama_bahan;
            }

            $rincian[] = [
                'nama_bahan' => $b->nama_bahan,
                'satuan' => $b->satuan,
                'jumlah_kemasan' => (float) $b->jumlah,
                'harga_kemasan' => (float) $b->harga_bahan,
                'per_satuan' => $perSatuan,
                'jumlah_pakai' => (float) $b->jumlah_pakai,
                'biaya' => $biaya,
                'perkiraan' => (bool) $b->harga_estimasi,
            ];
        }

        return [
            'baris' => $rincian,
            'total' => ($baris->isEmpty() || $masalah) ? null : round($total, 2),
            'perkiraan' => $perkiraan,
            'masalah' => $masalah,
        ];
    }

    /** Status HPP tersimpan dibandingkan dengan hitungan terbaru. */
    public function status(mixed $hppTersimpan, array $hasil): string
    {
        return match (true) {
            $hasil['masalah'] !== [] => self::STATUS_TIDAK_VALID,
            $hasil['total'] === null => self::STATUS_BELUM_ADA_KOMPOSISI,
            $hppTersimpan === null => self::STATUS_BELUM_DISIMPAN,
            abs((float) $hppTersimpan - $hasil['total']) < 0.005 => self::STATUS_TERKINI,
            default => self::STATUS_USANG,
        };
    }

    /**
     * Hitung ulang dan simpan ke produk.hpp. Mengembalikan HPP yang tersimpan.
     *
     * @throws ValidationException
     */
    public function simpan(Produk $produk): float
    {
        $hasil = $this->rincian($produk);

        if ($hasil['masalah'] !== []) {
            throw ValidationException::withMessages([
                'hpp' => 'HPP belum bisa dihitung: jumlah per kemasan harus lebih dari 0 untuk '.implode(', ', $hasil['masalah']).'.',
            ]);
        }

        if ($hasil['total'] === null) {
            throw ValidationException::withMessages([
                'hpp' => 'HPP belum bisa dihitung: produk ini belum punya komposisi.',
            ]);
        }

        Produk::where('id_produk', $produk->getAttribute('id_produk'))->update(['hpp' => $hasil['total']]);

        return $hasil['total'];
    }

    private function ambilBaris(?int $idProduk = null): Collection
    {
        return DB::table('komposisi_produk as k')
            ->join('bahan_baku as b', 'b.id_bahan', '=', 'k.id_bahan')
            ->when($idProduk !== null, fn ($q) => $q->where('k.id_produk', $idProduk))
            ->orderBy('k.id_produk')
            ->orderBy('b.nama_bahan')
            ->get(['k.id_produk', 'k.jumlah_pakai', 'b.nama_bahan', 'b.satuan', 'b.jumlah', 'b.harga_bahan', 'b.harga_estimasi']);
    }
}
