<?php

namespace App\Http\Controllers;

use App\Http\Requests\HitungTotalRequest;
use App\Services\HitungTotalService;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function pesan(ProdukController $produk): View
    {
        return view('pesanan.pesan', [
            'po' => $produk->dataPo(),
        ]);
    }

    public function hitungTotal(HitungTotalRequest $request, HitungTotalService $service): JsonResponse
    {
        $hasil = $service->hitung(
            $request->validated('items'),
            $request->validated('metode_terima'),
            $request->validated('id_tarif'),
        );

        return response()->json($hasil);
    }
}