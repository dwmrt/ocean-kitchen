<?php

namespace App\Http\Controllers;

use App\Http\Requests\CreateOrderRequest;
use App\Http\Requests\HitungTotalRequest;
use App\Http\Requests\UploadBuktiRequest;
use App\Models\Pesanan;
use App\Services\CreateOrderService;
use App\Services\HitungTotalService;
use App\Services\UploadBuktiService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class OrderController extends Controller
{
    /**
     * Halaman Pesan: ringkasan item keranjang.
     * Keranjang disimpan di browser (localStorage), jadi controller ini
     * hanya menyiapkan data periode PO untuk banner dan status tombol.
     */
    public function pesan(ProdukController $produk): View
    {
        return view('pesanan.pesan', [
            'po' => $produk->dataPo(),
        ]);
    }

    /**
     * HitungTotal(): pratinjau total (produk + ongkir) untuk halaman Pesan.
     * Hanya menghitung, tidak menyimpan apa pun. Kesalahan dikembalikan sebagai
     * 422 dengan { message, errors } (diurus Laravel otomatis).
     */
    public function hitungTotal(HitungTotalRequest $request, HitungTotalService $service): JsonResponse
    {
        $hasil = $service->hitung(
            $request->validated('items'),
            $request->validated('metode_terima'),
            $request->validated('id_tarif'),
        );

        return response()->json($hasil);
    }

    /**
     * CreateOrder(): simpan pesanan.
     * - Form biasa: berhasil -> redirect ke halaman bayar; gagal -> kembali dengan pesan error.
     * - Fetch/JSON: berhasil -> 201 + data; gagal -> 422 { message, errors }.
     */
    public function createOrder(CreateOrderRequest $request, CreateOrderService $service): JsonResponse|RedirectResponse
    {
        $pesanan = $service->buat($request->validated());

        if ($request->expectsJson()) {
            return response()->json([
                'kode_pesanan' => $pesanan->kode_pesanan,
                'metode_bayar' => $pesanan->metode_bayar,
                'status_bayar' => $pesanan->status_bayar,
                'total_bayar' => (int) $pesanan->total_bayar,
                'batas_bayar' => $pesanan->batas_bayar?->toIso8601String(),
                'url_bayar' => route('pesanan.bayar', $pesanan->kode_pesanan),
            ], 201);
        }

        return redirect()->route('pesanan.bayar', $pesanan->kode_pesanan);
    }

    /**
     * UploadBukti(): pelanggan mengunggah bukti pembayaran (hanya pesanan non-tunai).
     * - Form biasa: redirect kembali ke halaman bayar dengan pesan sukses.
     * - Fetch/JSON: 200 + status; gagal -> 422 { message, errors: { bukti_bayar: [...] } }.
     * Pesanan yang tidak ditemukan -> 404.
     */
    public function uploadBukti(
        UploadBuktiRequest $request,
        string $kode,
        UploadBuktiService $service
    ): JsonResponse|RedirectResponse {
        $pesanan = Pesanan::where('kode_pesanan', strtoupper($kode))->firstOrFail();

        $pesanan = $service->unggah($pesanan, $request->file('bukti_bayar'));

        $pesan = 'Bukti pembayaran diterima. Pesanan Anda menunggu verifikasi admin.';

        if ($request->expectsJson()) {
            return response()->json([
                'kode_pesanan' => $pesanan->kode_pesanan,
                'status_bayar' => $pesanan->status_bayar,
                'pesan' => $pesan,
            ]);
        }

        return redirect()
            ->route('pesanan.bayar', $pesanan->kode_pesanan)
            ->with('status', $pesan);
    }
}