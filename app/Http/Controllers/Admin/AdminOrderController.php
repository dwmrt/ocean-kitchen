<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PeriodePo;
use App\Models\Pesanan;
use Illuminate\Http\Request;
use Illuminate\View\View;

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

    /**
     * GetPesananMasuk(): daftar pesanan untuk admin.
     * Filter: periode PO (po), status bayar (bayar), status pesanan (status),
     * dan pencarian nama pelanggan atau kode pesanan (q).
     * Nilai filter yang tidak dikenal diabaikan, bukan menyebabkan error.
     */
    public function getPesananMasuk(Request $request): View
    {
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
                // Karakter khusus LIKE (% dan _) dianggap huruf biasa.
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

    /**
     * GetDetailPesanan(): data pelanggan, item, ongkir, total, dan status pembayaran.
     * Pesanan dicari lewat kode_pesanan; kode yang tidak ada menghasilkan 404.
     */
    public function getDetailPesanan(Pesanan $pesanan): View
    {
        $pesanan->load(['periode', 'admin', 'detail.produk']);

        return view('admin.pesanan.show', ['pesanan' => $pesanan]);
    }

    /** Nilai query string sebagai teks; selain teks (misal q[]=x) dianggap kosong. */
    private function teks(Request $request, string $kunci): string
    {
        $nilai = $request->query($kunci);

        return is_string($nilai) ? trim($nilai) : '';
    }
}