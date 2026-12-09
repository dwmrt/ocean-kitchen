<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\Pesanan;
use App\Services\VerifikasiPembayaranService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class VerifikasiPembayaranController extends Controller
{
    /** VerifikasiPembayaran (setuju): pembayaran ditandai lunas. */
    public function setuju(Pesanan $pesanan, VerifikasiPembayaranService $service): RedirectResponse
    {
        $service->setuju($pesanan, $this->admin());

        return $this->kembali($pesanan, 'Pembayaran diverifikasi. Pesanan ditandai lunas.');
    }

    /** VerifikasiPembayaran (tolak): alasan wajib, batas bayar diperpanjang 24 jam. */
    public function tolak(Request $request, Pesanan $pesanan, VerifikasiPembayaranService $service): RedirectResponse
    {
        $data = $request->validate([
            'alasan_tolak' => ['required', 'string', 'min:5', 'max:255'],
        ], [
            'alasan_tolak.required' => 'Alasan penolakan wajib diisi.',
            'alasan_tolak.min' => 'Alasan penolakan minimal :min karakter.',
            'alasan_tolak.max' => 'Alasan penolakan maksimal :max karakter.',
        ]);

        $service->tolak($pesanan, $this->admin(), $data['alasan_tolak']);

        return $this->kembali($pesanan, 'Bukti pembayaran ditolak. Batas bayar diperpanjang 24 jam.');
    }

    private function admin(): Admin
    {
        return auth('admin')->user();
    }

    private function kembali(Pesanan $pesanan, string $pesan): RedirectResponse
    {
        return redirect()
            ->route('admin.pesanan.show', $pesanan->kode_pesanan)
            ->with('status', $pesan);
    }
}
