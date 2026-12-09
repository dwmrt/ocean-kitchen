<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Produk;
use App\Services\KelolaProdukService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AdminProdukController extends Controller
{
    public function index(): View
    {
        return view('admin.produk.index', [
            'daftar' => Produk::orderBy('kategori')->orderBy('nama_produk')->get(),
        ]);
    }

    public function create(): View
    {
        return $this->form(new Produk([
            'status' => Produk::STATUS_AKTIF,
            'satuan' => 'Pcs',
            'min_order' => 1,
        ]));
    }

    public function store(Request $request, KelolaProdukService $service): RedirectResponse
    {
        $data = $this->validasi($request);

        $service->buat(Arr::except($data, 'foto'), $request->file('foto'));

        return $this->kembali('Produk ditambahkan.');
    }

    public function edit(Produk $produk): View
    {
        return $this->form($produk);
    }

    public function update(Request $request, Produk $produk, KelolaProdukService $service): RedirectResponse
    {
        $data = $this->validasi($request);

        $service->ubah($produk, Arr::except($data, 'foto'), $request->file('foto'));

        return $this->kembali('Produk diperbarui.');
    }

    private function form(Produk $produk): View
    {
        return view('admin.produk.form', [
            'produk' => $produk,
            'daftarKategori' => Produk::distinct()->orderBy('kategori')->pluck('kategori'),
        ]);
    }

    private function validasi(Request $request): array
    {
        return $request->validate([
            'nama_produk' => ['required', 'string', 'max:255'],
            'kategori' => ['required', 'string', 'max:50'],
            'deskripsi' => ['nullable', 'string', 'max:2000'],
            'harga_jual' => ['required', 'integer', 'min:1', 'max:99999999'],
            'satuan' => ['required', 'string', 'max:20'],
            'ukuran' => ['nullable', 'string', 'max:50'],
            'min_order' => ['required', 'integer', 'min:1', 'max:1000'],
            'lama_pengerjaan' => ['nullable', 'string', 'max:30'],
            'daya_tahan' => ['nullable', 'string', 'max:60'],
            'status' => ['required', Rule::in([Produk::STATUS_AKTIF, Produk::STATUS_NONAKTIF])],
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], [
            'required' => ':attribute wajib diisi.',
            'integer' => ':attribute harus berupa angka bulat.',
            'min' => ':attribute kurang dari batas minimal (:min).',
            'max' => ':attribute melebihi batas maksimal (:max).',
            'in' => ':attribute tidak dikenal.',
            'image' => ':attribute harus berupa gambar.',
            'mimes' => ':attribute harus berformat JPG, PNG, atau WebP.',
        ], [
            'nama_produk' => 'Nama produk',
            'kategori' => 'Kategori',
            'deskripsi' => 'Deskripsi',
            'harga_jual' => 'Harga jual',
            'satuan' => 'Satuan',
            'ukuran' => 'Ukuran',
            'min_order' => 'Minimal order',
            'lama_pengerjaan' => 'Lama pengerjaan',
            'daya_tahan' => 'Daya tahan',
            'status' => 'Status',
            'foto' => 'Foto',
        ]);
    }

    private function kembali(string $pesan): RedirectResponse
    {
        return redirect()->route('admin.produk.index')->with('status', $pesan);
    }
}
