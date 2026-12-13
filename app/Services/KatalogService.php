<?php

namespace App\Services;

use App\Models\PeriodePo;
use App\Models\Produk;
use App\Models\TarifOngkir;

/**
 * Data katalog produk untuk Beranda dan halaman Katalog (satu sumber, dari database).
 * Bentuk data tiap produk sama dengan DataDummy lama supaya view tidak perlu dibongkar.
 */
class KatalogService
{
    /** Urutan tab kategori. */
    private const URUTAN_KATEGORI = [
        'Cake', 'Brownies', 'Cookies & Kue Kering', 'Donat', 'Pie', 'Minuman',
    ];

    /**
     * Produk aktif, daftar kategori, dan banner PO. Kategori yang tidak dikenal
     * (atau bukan teks, mis. ?kategori[]=x) dianggap "Semua".
     *
     * @return array{kategoriList: array, kategori: string, produk: \Illuminate\Support\Collection, po: array}
     */
    public function data(mixed $kategoriDiminta = 'Semua'): array
    {
        $semua = Produk::aktif()->orderBy('id_produk')->get();

        $tersedia = $semua->pluck('kategori')->unique();
        $urutan = collect(self::URUTAN_KATEGORI);

        $kategoriList = array_merge(
            ['Semua'],
            $urutan->filter(fn ($k) => $tersedia->contains($k))->values()->all(),
            $tersedia->diff($urutan)->sort()->values()->all(),   // kategori baru di luar urutan
        );

        $kategori = (is_string($kategoriDiminta) && in_array($kategoriDiminta, $kategoriList, true))
            ? $kategoriDiminta
            : 'Semua';

        $produk = $semua
            ->when($kategori !== 'Semua', fn ($c) => $c->where('kategori', $kategori))
            ->map(fn (Produk $p) => $this->keKartu($p))
            ->values();

        return [
            'kategoriList' => $kategoriList,
            'kategori' => $kategori,
            'produk' => $produk,
            'po' => $this->dataPo(),
        ];
    }

    /** Bentuk data satu produk untuk view (kunci lama + kunci baru). */
    public function keKartu(Produk $p): array
    {
        return [
            // kunci yang sudah dipakai view Elda (sama seperti DataDummy)
            'nama' => $p->nama_produk,
            'id' => $p->id_produk,
            'deskripsi' => $p->deskripsi,
            'harga' => (int) $p->harga_jual,
            'kategori' => $p->kategori,
            // path relatif dari folder public, pakai asset($p['gambar']) (null kalau belum ada foto)
            'gambar' => $p->foto ? 'storage/'.$p->foto : null,
            // kunci baru
            'id_produk' => $p->id_produk,
            'satuan' => $p->satuan,
            'ukuran' => $p->ukuran,
            'min_order' => $p->min_order,
            'lama_pengerjaan' => $p->lama_pengerjaan,
            'daya_tahan' => $p->daya_tahan,
            'url_detail' => route('produk.detail', $p->id_produk),
        ];
    }

    /** Data banner PO. Selalu mengembalikan array supaya view tidak error. */
    public function dataPo(): array
    {
        $po = PeriodePo::terpilih();

        if (! $po) {
            return [
                'nama' => 'Belum ada periode PO',
                'buka' => '-',
                'tutup' => '-',
                'diterima' => '-',
                'dibuka' => false,
            ];
        }

        return [
            'nama' => $po->nama_periode,
            'buka' => $po->tanggal_buka->translatedFormat('j M Y'),
            'tutup' => $po->tanggal_tutup->translatedFormat('j M Y'),
            'diterima' => $po->tanggal_terima->translatedFormat('j M Y'),
            'dibuka' => $po->dibuka,   // dihitung di server dari tanggal + status
        ];
    }

    /**
     * Tarif ongkir antar: Rp 10.000 per 10 km (dibulatkan ke blok terdekat), ditampilkan per tingkat jarak.
     * Rumusnya ada di App\Services\OngkirService. Ambil di rumah gratis.
     */
    public function dataOngkir(): array
    {
        return TarifOngkir::orderBy('biaya')->get()
            ->map(fn (TarifOngkir $t) => [
                'wilayah' => $t->wilayah,
                'biaya' => (int) $t->biaya,
            ])
            ->all();
    }
}
