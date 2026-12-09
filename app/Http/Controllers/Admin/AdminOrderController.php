<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PeriodePo;
use App\Models\Pesanan;
use Illuminate\Http\Request;
use Illuminate\View\View;
use App\Services\UploadBuktiService;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;
use App\Services\PembatalanOtomatisService;

class AdminOrderController extends Controller
{
    public const OPSI_BAYAR = [
        Pesanan::BAYAR_BELUM => 'Belum dibayar',
        Pesanan::BAYAR_MENUNGGU => 'Menunggu verifikasi',
        Pesanan::BAYAR_LUNAS => 'Lunas',
        Pesanan::BAYAR_DITOLAK => 'Ditolak',
    ];

    public const OPSI_PESANAN = [
        Pesanan::PESANAN_BARU => 'Baru',
        Pesanan::PESANAN_DIPROSES => 'Diproses',
        Pesanan::PESANAN_SIAP => 'Siap diambil/diantar',
        Pesanan::PESANAN_SELESAI => 'Selesai',
        Pesanan::PESANAN_DIBATALKAN => 'Dibatalkan',
    ];

    private const PER_HALAMAN = 15;

    public function getPesananMasuk(Request $request, PembatalanOtomatisService $pembatalan): View
    {
        $pembatalan->batalkanKedaluwarsa();

        $filter = [
            'q' => $this->teks($request, 'q'),
            'po' => $this->teks($request, 'po'),
            'bayar' => $this->teks($request, 'bayar'),
            'status' => $this->teks($request, 'status'),
        ];

        $pesanan = Pesanan::with('periode')
            ->when(ctype_digit($filter['po']), fn ($kueri) => $kueri->where('id_po', $filter['po']))
            ->when(isset(self::OPSI_BAYAR[$filter['bayar']]), fn ($kueri) => $kueri->where('status_bayar', $filter['bayar']))
            ->when(isset(self::OPSI_PESANAN[$filter['status']]), fn ($kueri) => $kueri->where('status_pesanan', $filter['status']))
            ->when($filter['q'] !== '', function ($kueri) use ($filter) {
         
                $like = '%'.addcslashes($filter['q'], '\\%_').'%';

                $kueri->where(fn ($w) => $w
                    ->where('nama_pelanggan', 'like', $like)
                    ->orWhere('kode_pesanan', 'like', $like));
            })
            ->latest('id_pesanan')
            ->paginate(self::PER_HALAMAN)
            ->withQueryString();

        return view('admin.pesanan.index', [
            'pesanan' => $pesanan,
            'filter' => $filter,
            'daftarPeriode' => PeriodePo::orderByDesc('tanggal_buka')->get(['id_po', 'nama_periode']),
            'opsiBayar' => self::OPSI_BAYAR,
            'opsiPesanan' => self::OPSI_PESANAN,
        ]);
    }

    public function getDetailPesanan(Pesanan $pesanan, PembatalanOtomatisService $pembatalan): View
    {
        if ($pembatalan->batalkanJikaKedaluwarsa($pesanan)) {
            $pesanan->refresh();
        }

        $pesanan->load(['periode', 'admin', 'detail.produk']);

        return view('admin.pesanan.show', ['pesanan' => $pesanan]);
    }

    public function getBuktiBayar(Pesanan $pesanan): StreamedResponse
    {
        $path = $pesanan->bukti_bayar;
        $disk = Storage::disk(UploadBuktiService::DISK);

        abort_unless($path && $disk->exists($path), 404);

        return $disk->response($path, null, [
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    private function teks(Request $request, string $kunci): string
    {
        $nilai = $request->query($kunci);

        return is_string($nilai) ? trim($nilai) : '';
    }
}