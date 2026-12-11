<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BahanBaku;
use App\Services\KelolaBahanBakuService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AdminBahanBakuController extends Controller
{
    /** GetBahanBaku(): daftar bahan, harga per satuan, dan berapa komposisi yang memakainya. */
    public function index(): View
    {
        $daftar = BahanBaku::query()
            ->addSelect('bahan_baku.*')
            ->selectSub(
                DB::table('komposisi_produk')->selectRaw('count(*)')
                    ->whereColumn('komposisi_produk.id_bahan', 'bahan_baku.id_bahan'),
                'dipakai_count'
            )
            ->orderBy('nama_bahan')
            ->get();

        return view('admin.bahan.index', [
            'daftar' => $daftar,
            'jumlahEstimasi' => $daftar->filter(fn ($b) => (bool) $b->harga_estimasi)->count(),
        ]);
    }

    public function create(): View
    {
        return $this->form(new BahanBaku());
    }

    public function store(Request $request, KelolaBahanBakuService $service): RedirectResponse
    {
        $service->buat($this->validasi($request));

        return $this->kembali('Bahan baku ditambahkan.');
    }

    public function edit(BahanBaku $bahan): View
    {
        return $this->form($bahan);
    }

    public function update(Request $request, BahanBaku $bahan, KelolaBahanBakuService $service): RedirectResponse
    {
        $service->ubah($bahan, $this->validasi($request, (int) $bahan->getAttribute('id_bahan')));

        return $this->kembali('Bahan baku diperbarui.');
    }

    public function destroy(BahanBaku $bahan, KelolaBahanBakuService $service): RedirectResponse
    {
        $service->hapus($bahan);

        return $this->kembali('Bahan baku dihapus.');
    }

    private function form(BahanBaku $bahan): View
    {
        return view('admin.bahan.form', [
            'bahan' => $bahan,
            'daftarSatuan' => BahanBaku::distinct()->orderBy('satuan')->pluck('satuan'),
        ]);
    }

    /**
     * Satuan disamakan (huruf kecil, tanpa spasi tepi) supaya "Gram" dan "gram" tidak jadi dua satuan.
     * harga_bahan adalah harga untuk sejumlah "jumlah" satuan; jumlah wajib lebih dari 0
     * karena menjadi pembagi harga per satuan. Harga boleh 0 (mis. air), tetapi tidak negatif.
     */
    private function validasi(Request $request, ?int $idSendiri = null): array
    {
        $satuan = $request->input('satuan');
        if (is_string($satuan)) {
            $request->merge(['satuan' => mb_strtolower(trim($satuan))]);
        }

        $data = $request->validate([
            'nama_bahan' => ['required', 'string', 'max:255', Rule::unique('bahan_baku', 'nama_bahan')->ignore($idSendiri, 'id_bahan')],
            'satuan' => ['required', 'string', 'max:20'],
            'jumlah' => ['required', 'numeric', 'decimal:0,3', 'gt:0', 'max:999999999'],
            'harga_bahan' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:9999999999'],
            'harga_estimasi' => ['nullable', 'boolean'],
        ], [
            'required' => ':attribute wajib diisi.',
            'numeric' => ':attribute harus berupa angka.',
            'decimal' => ':attribute punya terlalu banyak angka di belakang koma.',
            'gt' => ':attribute harus lebih dari 0.',
            'min' => ':attribute tidak boleh negatif.',
            'max' => ':attribute melebihi batas maksimal.',
            'unique' => ':attribute sudah ada.',
            'boolean' => ':attribute tidak valid.',
        ], [
            'nama_bahan' => 'Nama bahan',
            'satuan' => 'Satuan',
            'jumlah' => 'Jumlah per kemasan',
            'harga_bahan' => 'Harga kemasan',
            'harga_estimasi' => 'Penanda perkiraan',
        ]);

        $data['harga_estimasi'] = $request->boolean('harga_estimasi');

        return $data;
    }

    private function kembali(string $pesan): RedirectResponse
    {
        return redirect()->route('admin.bahan.index')->with('status', $pesan);
    }
}
