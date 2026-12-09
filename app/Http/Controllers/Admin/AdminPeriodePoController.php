<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PeriodePo;
use App\Services\KelolaPeriodePoService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AdminPeriodePoController extends Controller
{
    public function index(): View
    {
        return view('admin.periode.index', [
            'daftar' => PeriodePo::withCount('pesanan')->orderByDesc('tanggal_buka')->get(),
        ]);
    }

    public function create(): View
    {
        return view('admin.periode.form', [
            'periode' => new PeriodePo(['status' => PeriodePo::STATUS_AKTIF]),
        ]);
    }

    public function store(Request $request, KelolaPeriodePoService $service): RedirectResponse
    {
        $service->buat($this->validasi($request));

        return $this->kembali('Periode PO ditambahkan.');
    }

    public function edit(PeriodePo $periode): View
    {
        return view('admin.periode.form', ['periode' => $periode]);
    }

    public function update(Request $request, PeriodePo $periode, KelolaPeriodePoService $service): RedirectResponse
    {
        $service->ubah($periode, $this->validasi($request));

        return $this->kembali('Periode PO diperbarui.');
    }

    public function tutup(PeriodePo $periode, KelolaPeriodePoService $service): RedirectResponse
    {
        $service->tutup($periode);

        return $this->kembali('Periode PO ditutup.');
    }

    /** Hanya periode tanpa pesanan; selain itu cukup ditutup. */
    public function destroy(PeriodePo $periode, KelolaPeriodePoService $service): RedirectResponse
    {
        $service->hapus($periode);

        return $this->kembali('Periode PO dihapus.');
    }

    private function validasi(Request $request): array
    {
        return $request->validate([
            'nama_periode' => ['required', 'string', 'max:100'],
            'tanggal_buka' => ['required', 'date_format:Y-m-d'],
            'tanggal_tutup' => ['required', 'date_format:Y-m-d'],
            'tanggal_terima' => ['required', 'date_format:Y-m-d'],
            'status' => ['required', Rule::in([PeriodePo::STATUS_AKTIF, PeriodePo::STATUS_DITUTUP])],
        ], [
            'required' => ':attribute wajib diisi.',
            'date_format' => ':attribute tidak valid.',
            'max' => ':attribute maksimal :max karakter.',
            'in' => ':attribute tidak dikenal.',
        ], [
            'nama_periode' => 'Nama periode',
            'tanggal_buka' => 'Tanggal buka',
            'tanggal_tutup' => 'Tanggal tutup',
            'tanggal_terima' => 'Tanggal terima',
            'status' => 'Status',
        ]);
    }

    private function kembali(string $pesan): RedirectResponse
    {
        return redirect()->route('admin.periode.index')->with('status', $pesan);
    }
}
