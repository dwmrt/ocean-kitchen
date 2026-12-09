<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\Pesanan;
use App\Services\UbahStatusPesananService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class UbahStatusController extends Controller
{
    /** UpdateStatus(): ubah status pesanan; alasan wajib untuk pembatalan. */
    public function ubah(Request $request, Pesanan $pesanan, UbahStatusPesananService $service): RedirectResponse
    {
        $data = $request->validate([
            'status_pesanan' => ['required', Rule::in(array_keys(AdminOrderController::OPSI_PESANAN))],
            'alasan_batal' => ['nullable', 'required_if:status_pesanan,'.Pesanan::PESANAN_DIBATALKAN, 'string', 'min:5', 'max:255'],
        ], [
            'status_pesanan.required' => 'Pilih status pesanan yang baru.',
            'status_pesanan.in' => 'Status pesanan tidak dikenal.',
            'alasan_batal.required_if' => 'Alasan pembatalan wajib diisi.',
            'alasan_batal.min' => 'Alasan pembatalan minimal :min karakter.',
            'alasan_batal.max' => 'Alasan pembatalan maksimal :max karakter.',
        ]);

        $service->ubah($pesanan, $this->admin(), $data['status_pesanan'], $data['alasan_batal'] ?? null);

        return redirect()
            ->route('admin.pesanan.show', $pesanan->kode_pesanan)
            ->with('status', 'Status pesanan diperbarui.');
    }

    private function admin(): Admin
    {
        return auth('admin')->user();
    }
}
