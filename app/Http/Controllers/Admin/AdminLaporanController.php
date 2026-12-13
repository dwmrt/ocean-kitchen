<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PeriodePo;
use App\Services\LaporanService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminLaporanController extends Controller
{
    private const PER_HALAMAN = 20;

    /**
     * GetLaporan() dan FilterPeriodePO(): ringkasan, produk terlaris, dan daftar transaksi.
     * Filter periode (po) yang tidak dikenal dianggap "semua periode", bukan error.
     */
    public function index(Request $request, LaporanService $laporan): View
    {
        $periode = PeriodePo::orderByDesc('tanggal_buka')->get(['id_po', 'nama_periode']);

        $po = $request->query('po');
        $idPo = (is_string($po) && ctype_digit($po) && $periode->contains('id_po', (int) $po)) ? (int) $po : null;

        return view('admin.laporan.index', [
            'periode' => $periode,
            'idPo' => $idPo,
            'ringkasan' => $laporan->ringkasan($idPo),
            'terlaris' => $laporan->produkTerlaris($idPo),
            'transaksi' => $laporan->transaksi($idPo)->paginate(self::PER_HALAMAN)->withQueryString(),
        ]);
    }
}
