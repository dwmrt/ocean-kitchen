<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BahanBaku;
use App\Models\Produk;
use App\Services\KelolaKomposisiService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AdminKomposisiController extends Controller
{
    /** Komposisi satu produk, beserta bahan yang belum dipakai untuk ditambahkan. */
    public function index(Produk $produk): View
    {
        $baris = DB::table('komposisi_produk as k')
            ->join('bahan_baku as b', 'b.id_bahan', '=', 'k.id_bahan')
            ->where('k.id_produk', $produk->getAttribute('id_produk'))
            ->orderBy('b.nama_bahan')
            ->get(['k.id_komposisi', 'k.id_bahan', 'k.jumlah_pakai', 'b.nama_bahan', 'b.satuan']);

        return view('admin.komposisi.index', [
            'produk' => $produk,
            'baris' => $baris,
            'pilihan' => BahanBaku::whereNotIn('id_bahan', $baris->pluck('id_bahan')->all())
                ->orderBy('nama_bahan')
                ->get(['id_bahan', 'nama_bahan', 'satuan']),
        ]);
    }

    public function store(Request $request, Produk $produk, KelolaKomposisiService $service): RedirectResponse
    {
        $data = $request->validate([
            'id_bahan' => ['required', 'integer', 'exists:bahan_baku,id_bahan'],
            'jumlah_pakai' => $this->aturanJumlah(),
        ], $this->pesan(), $this->atribut());

        $service->tambah($produk, (int) $data['id_bahan'], $data['jumlah_pakai']);

        return $this->kembali($produk, 'Bahan ditambahkan ke komposisi.');
    }

    public function update(Request $request, Produk $produk, int $komposisi, KelolaKomposisiService $service): RedirectResponse
    {
        $data = $request->validate(['jumlah_pakai' => $this->aturanJumlah()], $this->pesan(), $this->atribut());

        $service->ubah($produk, $komposisi, $data['jumlah_pakai']);

        return $this->kembali($produk, 'Takaran diperbarui.');
    }

    public function destroy(Produk $produk, int $komposisi, KelolaKomposisiService $service): RedirectResponse
    {
        $service->hapus($produk, $komposisi);

        return $this->kembali($produk, 'Bahan dihapus dari komposisi.');
    }

    /** Takaran per 1 satuan jual; harus lebih dari 0. */
    private function aturanJumlah(): array
    {
        return ['required', 'numeric', 'decimal:0,3', 'gt:0', 'max:999999'];
    }

    private function pesan(): array
    {
        return [
            'required' => ':attribute wajib diisi.',
            'integer' => ':attribute tidak valid.',
            'exists' => ':attribute tidak ditemukan.',
            'numeric' => ':attribute harus berupa angka.',
            'decimal' => ':attribute punya terlalu banyak angka di belakang koma.',
            'gt' => ':attribute harus lebih dari 0.',
            'max' => ':attribute melebihi batas maksimal.',
        ];
    }

    private function atribut(): array
    {
        return ['id_bahan' => 'Bahan', 'jumlah_pakai' => 'Takaran'];
    }

    private function kembali(Produk $produk, string $pesan): RedirectResponse
    {
        return redirect()
            ->route('admin.komposisi.index', $produk->getAttribute('id_produk'))
            ->with('status', $pesan);
    }
}
