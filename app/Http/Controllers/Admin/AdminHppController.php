<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Produk;
use App\Services\HppService;
use App\Support\Angka;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class AdminHppController extends Controller
{
    public const LABEL_STATUS = [
        HppService::STATUS_BELUM_ADA_KOMPOSISI => 'Belum ada komposisi',
        HppService::STATUS_TIDAK_VALID => 'Data bahan tidak valid',
        HppService::STATUS_BELUM_DISIMPAN => 'Belum disimpan',
        HppService::STATUS_USANG => 'Usang (harga bahan atau komposisi berubah)',
        HppService::STATUS_TERKINI => 'Terkini',
    ];

    /** Ringkasan HPP semua produk. */
    public function index(HppService $hpp): View
    {
        $semua = $hpp->semua();

        $daftar = Produk::orderBy('kategori')->orderBy('nama_produk')->get()->map(function (Produk $p) use ($semua, $hpp) {
            $hasil = $semua[$p->id_produk] ?? $hpp->hitung(collect());

            return ['produk' => $p, 'hasil' => $hasil, 'status' => $hpp->status($p->hpp, $hasil)];
        });

        return view('admin.hpp.index', ['daftar' => $daftar, 'labelStatus' => self::LABEL_STATUS]);
    }

    /** HitungHPP(): rincian per bahan dan total HPP satu produk. */
    public function show(Produk $produk, HppService $hpp): View
    {
        $hasil = $hpp->rincian($produk);

        return view('admin.hpp.show', [
            'produk' => $produk,
            'hasil' => $hasil,
            'status' => $hpp->status($produk->hpp, $hasil),
            'labelStatus' => self::LABEL_STATUS,
        ]);
    }

    /** Hitung ulang dan simpan HPP ke produk. */
    public function hitung(Produk $produk, HppService $hpp): RedirectResponse
    {
        $total = $hpp->simpan($produk);

        return redirect()
            ->route('admin.hpp.show', $produk->getAttribute('id_produk'))
            ->with('status', 'HPP disimpan: '.Angka::rupiah($total).'.');
    }
}
