<?php

namespace App\Http\Controllers;

use App\Http\Requests\CreateOrderRequest;
use App\Http\Requests\HitungTotalRequest;
use App\Http\Requests\UploadBuktiRequest;
use App\Models\PeriodePo;
use App\Models\Pesanan;
use App\Models\TarifOngkir;
use App\Services\CreateOrderService;
use App\Services\HitungTotalService;
use App\Services\UploadBuktiService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class OrderController extends Controller
{
    /**
     * Halaman Pesan: ringkasan item keranjang + form data pelanggan.
     * Keranjang disimpan di browser (localStorage). Controller ini menyiapkan:
     * - banner/status PO,
     * - tanggal terima periode yang sedang dibuka (jadwal terima harus pada tanggal ini),
     * - tarif antar (sementara: yang termurah; pelanggan tidak memilih jarak),
     * - tautan WhatsApp penjual untuk pengiriman di luar 10 km.
     */
    public function pesan(ProdukController $produk): View
    {
        $periode = PeriodePo::dibuka()->orderBy('tanggal_buka')->first();
        $tarifAntar = TarifOngkir::orderBy('biaya')->first();

        return view('pesanan.pesan', [
            'po' => $produk->dataPo(),
            'tanggalTerima' => $periode?->tanggal_terima?->toDateString(),
            'tanggalTerimaLabel' => $periode?->tanggal_terima?->translatedFormat('l, j F Y'),
            'idTarifAntar' => $tarifAntar?->id_tarif,
            'waPenjual' => \App\Support\NomorWhatsapp::tautan((string) config('toko.whatsapp')),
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