@extends('admin.layout-sementara')

@use('App\Models\Produk')

@section('judul', 'Produk')

@section('isi')
    <h1>Produk</h1>

    @if (session('status'))
        <p><strong>{{ session('status') }}</strong></p>
    @endif

    <p><a href="{{ route('admin.produk.create') }}">+ Tambah produk</a></p>

    <div class="gulir">
        <table>
            <thead>
                <tr>
                    <th>Foto</th><th>Nama</th><th>Kategori</th><th>Harga</th>
                    <th>Min. order</th><th>Status</th><th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($daftar as $p)
                    <tr>
                        <td>@if ($p->foto_url)<img src="{{ $p->foto_url }}" alt="" width="60">@endif</td>
                        <td>{{ $p->nama_produk }}</td>
                        <td>{{ $p->kategori }}</td>
                        <td>Rp {{ number_format((float) $p->harga_jual, 0, ',', '.') }} / {{ $p->satuan }}</td>
                        <td>{{ $p->min_order }}</td>
                        <td>{{ $p->status === Produk::STATUS_AKTIF ? 'Aktif' : 'Nonaktif' }}</td>
                        <td>
                            <a href="{{ route('admin.produk.edit', $p) }}">Ubah</a> |
                            <a href="{{ route('admin.komposisi.index', $p->id_produk) }}">Komposisi</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7">Belum ada produk.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <p>Produk tidak dihapus: produk yang pernah dipesan harus tetap tercatat, jadi cukup dinonaktifkan lewat menu Ubah.</p>
@endsection
