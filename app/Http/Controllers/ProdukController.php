<?php

namespace App\Http\Controllers;

use App\Models\Produk;
use App\Services\KatalogService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProdukController extends Controller
{
    /**
     * GetKatalog(): daftar produk aktif dari database, bisa difilter per kategori.
     * Datanya dari KatalogService, sama dengan yang dipakai Beranda.
     */
    public function getKatalog(Request $request, KatalogService $katalog): View
    {
        return view('katalog', $katalog->data($request->query('kategori', 'Semua')) + [
            'ongkir' => $katalog->dataOngkir(),
        ]);
    }

    /**
     * GetDetailProduk(): detail satu produk aktif. 404 kalau nonaktif atau tidak ada.
     */
    public function getDetailProduk(int $id, KatalogService $katalog): View
    {
        $produk = Produk::aktif()->findOrFail($id);

        return view('produk.detail', [
            'produk' => $katalog->keKartu($produk),
            'po' => $katalog->dataPo(),
        ]);
    }

    /** Data banner PO (dipakai OrderController::pesan). Isinya ada di KatalogService. */
    public function dataPo(): array
    {
        return app(KatalogService::class)->dataPo();
    }
}
