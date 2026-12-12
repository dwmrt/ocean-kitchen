@extends('admin.layout-sementara')

@use('App\Support\Angka')

@section('judul', 'HPP '.$produk->nama_produk)

@section('isi')
    <h1>HPP: {{ $produk->nama_produk }}</h1>
    <p>
        <a href="{{ route('admin.hpp.index') }}">&laquo; Kembali ke daftar HPP</a> |
        <a href="{{ route('admin.komposisi.index', $produk->id_produk) }}">Atur komposisi</a>
    </p>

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
        Harga jual: Rp {{ Angka::desimal($produk->harga_jual, 2) }} / {{ $produk->satuan }}.
        HPP dihitung per 1 {{ $produk->satuan }}.
    </p>
    <p>Status HPP: <strong>{{ $labelStatus[$status] }}</strong></p>

    @if ($hasil['masalah'])
        <p>
            Jumlah per kemasan harus lebih dari 0 untuk: {{ implode(', ', $hasil['masalah']) }}.
            <a href="{{ route('admin.bahan.index') }}">Perbaiki di bahan baku</a>.
        </p>
    @endif

    @if (count($hasil['perkiraan']) > 0)
        <p>
            <strong>HPP masih perkiraan.</strong>
            {{ count($hasil['perkiraan']) }} bahan memakai harga atau ukuran kemasan perkiraan:
            {{ implode(', ', $hasil['perkiraan']) }}.
            <a href="{{ route('admin.bahan.index') }}">Perbarui harga bahan</a>.
        </p>
    @endif

    <div class="gulir">
        <table>
            <thead>
                <tr>
                    <th>Bahan</th><th>Harga kemasan</th><th>Per satuan</th><th>Pakai</th><th>Biaya</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($hasil['baris'] as $r)
                    <tr>
                        <td>{{ $r['nama_bahan'] }} @if ($r['perkiraan']) <em>(perkiraan)</em> @endif</td>
                        <td>Rp {{ Angka::desimal($r['harga_kemasan'], 2) }} per {{ Angka::desimal($r['jumlah_kemasan'], 3) }} {{ $r['satuan'] }}</td>
                        <td>Rp {{ Angka::desimal($r['per_satuan'], 2) }} / {{ $r['satuan'] }}</td>
                        <td>{{ Angka::desimal($r['jumlah_pakai'], 3) }} {{ $r['satuan'] }}</td>
                        <td>Rp {{ Angka::desimal($r['biaya'], 2) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5">Belum ada komposisi.</td></tr>
                @endforelse
            </tbody>
            <tfoot>
                <tr>
                    <th colspan="4">HPP terbaru</th>
                    <td>
                        @if ($hasil['total'] !== null)
                            <strong>Rp {{ Angka::desimal($hasil['total'], 2) }}</strong>
                        @else
                            <strong>HPP belum bisa dihitung</strong>
                        @endif
                    </td>
                </tr>
                <tr>
                    <th colspan="4">HPP tersimpan di produk</th>
                    <td>{{ $produk->hpp !== null ? 'Rp '.Angka::desimal($produk->hpp, 2) : 'Belum ada' }}</td>
                </tr>
            </tfoot>
        </table>
    </div>

    @if ($hasil['total'] !== null)
        <form method="POST" action="{{ route('admin.hpp.hitung', $produk->id_produk) }}">
            @csrf
            <button type="submit">Hitung ulang dan simpan HPP</button>
        </form>
    @endif

    <p>Biaya selain bahan baku (tenaga kerja, gas, listrik) belum masuk perhitungan HPP.</p>
@endsection
