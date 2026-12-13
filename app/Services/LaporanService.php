<?php

namespace App\Services;

use App\Models\Pesanan;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Laporan penjualan per periode PO.
 *
 * Aturan (dari rencana): hanya pesanan LUNAS dan TIDAK DIBATALKAN yang dihitung.
 *   Pendapatan     = jumlah total_bayar pesanan yang dihitung (termasuk ongkir)
 *   Produk terlaris = jumlah per produk dari detail_pesanan pesanan yang dihitung
 * COD baru dihitung setelah ditandai lunas (saat pesanan selesai).
 * $idPo = null berarti semua periode.
 */
class LaporanService
{
    /** Pesanan yang dihitung sebagai transaksi. */
    public function dihitung(?int $idPo = null): Builder
    {
        return Pesanan::query()
            ->where('status_bayar', Pesanan::BAYAR_LUNAS)
            ->where('status_pesanan', '!=', Pesanan::PESANAN_DIBATALKAN)
            ->when($idPo !== null, fn ($q) => $q->where('id_po', $idPo));
    }

    /**
     * @return array{jumlah: int, pendapatan: float, ongkir: float, lainnya: int}
     */
    public function ringkasan(?int $idPo = null): array
    {
        $hitung = $this->dihitung($idPo)
            ->selectRaw('count(*) as jumlah, coalesce(sum(total_bayar), 0) as pendapatan, coalesce(sum(ongkir), 0) as ongkir')
            ->toBase()
            ->first();

        $semua = Pesanan::query()->when($idPo !== null, fn ($q) => $q->where('id_po', $idPo))->count();

        return [
            'jumlah' => (int) $hitung->jumlah,
            'pendapatan' => (float) $hitung->pendapatan,
            'ongkir' => (float) $hitung->ongkir,
            'lainnya' => $semua - (int) $hitung->jumlah,   // belum lunas, ditolak, atau dibatalkan
        ];
    }

    /** Produk terlaris: urut jumlah terjual, lalu pendapatan produk, lalu nama. */
    public function produkTerlaris(?int $idPo = null, int $batas = 10): Collection
    {
        return DB::table('detail_pesanan as d')
            ->join('pesanan as p', 'p.id_pesanan', '=', 'd.id_pesanan')
            ->join('produk as pr', 'pr.id_produk', '=', 'd.id_produk')
            ->where('p.status_bayar', Pesanan::BAYAR_LUNAS)
            ->where('p.status_pesanan', '!=', Pesanan::PESANAN_DIBATALKAN)
            ->when($idPo !== null, fn ($q) => $q->where('p.id_po', $idPo))
            ->groupBy('d.id_produk', 'pr.nama_produk')
            ->orderByRaw('SUM(d.jumlah) DESC')
            ->orderByRaw('SUM(d.subtotal) DESC')
            ->orderBy('pr.nama_produk')
            ->limit($batas)
            ->get([
                'd.id_produk',
                'pr.nama_produk',
                DB::raw('SUM(d.jumlah) as terjual'),
                DB::raw('SUM(d.subtotal) as pendapatan'),
            ]);
    }

    /** Daftar transaksi (pesanan yang dihitung), terbaru dulu. */
    public function transaksi(?int $idPo = null): Builder
    {
        return $this->dihitung($idPo)
            ->with('periode')
            ->orderByDesc('created_at')
            ->orderByDesc('id_pesanan');
    }
}
