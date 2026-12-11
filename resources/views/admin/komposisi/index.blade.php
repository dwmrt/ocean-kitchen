@extends('admin.layout-sementara')

@use('App\Support\Angka')

@section('judul', 'Komposisi '.$produk->nama_produk)

@section('isi')
    <h1>Komposisi: {{ $produk->nama_produk }}</h1>
    <p><a href="{{ route('admin.produk.index') }}">&laquo; Kembali ke daftar produk</a></p>

    @if (session('status'))
        <p><strong>{{ session('status') }}</strong></p>
    @endif

    @if ($errors->any())
        <ul>
            @foreach ($errors->all() as $galat)
                <li>{{ $galat }}</li>
            @endforeach
        </ul>
    @endif

    <p>
        Isi takaran untuk <strong>1 {{ $produk->satuan }}</strong> produk ini.
        Kalau resepnya untuk 12, bagi dulu dengan 12. Satuan takaran mengikuti satuan bahan.
    </p>

    <div class="gulir">
        <table>
            <thead>
                <tr><th>Bahan</th><th>Takaran per 1 {{ $produk->satuan }}</th><th>Aksi</th></tr>
            </thead>
            <tbody>
                @forelse ($baris as $k)
                    <tr>
                        <td>{{ $k->nama_bahan }}</td>
                        <td>
                            <form method="POST" action="{{ route('admin.komposisi.update', [$produk->id_produk, $k->id_komposisi]) }}" style="display:inline">
                                @csrf
                                @method('PUT')
                                <input type="number" name="jumlah_pakai" min="0" step="any" required value="{{ (float) $k->jumlah_pakai }}">
                                {{ $k->satuan }}
                                <button type="submit">Simpan</button>
                            </form>
                        </td>
                        <td>
                            <form method="POST" action="{{ route('admin.komposisi.destroy', [$produk->id_produk, $k->id_komposisi]) }}" style="display:inline"
                                  onsubmit="return confirm('Hapus bahan ini dari komposisi?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit">Hapus</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="3">Belum ada komposisi. HPP produk ini belum bisa dihitung.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <h2>Tambah bahan</h2>
    @if ($pilihan->isEmpty())
        <p>Semua bahan sudah dipakai di produk ini, atau belum ada bahan baku. <a href="{{ route('admin.bahan.index') }}">Kelola bahan baku</a></p>
    @else
        <form method="POST" action="{{ route('admin.komposisi.store', $produk->id_produk) }}">
            @csrf
            <label>Bahan
                <select name="id_bahan" required>
                    <option value="">Pilih bahan</option>
                    @foreach ($pilihan as $b)
                        <option value="{{ $b->id_bahan }}">{{ $b->nama_bahan }} ({{ $b->satuan }})</option>
                    @endforeach
                </select>
            </label>
            <label>Takaran
                <input type="number" name="jumlah_pakai" min="0" step="any" required>
            </label>
            <button type="submit">Tambah</button>
        </form>
    @endif
@endsection
