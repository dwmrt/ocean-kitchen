@extends('admin.layout-sementara')

@use('App\Support\Angka')

@section('judul', 'HPP')

@section('isi')
    <h1>HPP Produk</h1>

    <p>HPP = biaya bahan baku untuk 1 satuan jual. Biaya tenaga kerja, gas, dan listrik belum dihitung.</p>

    <div class="gulir">
        <table>
            <thead>
                <tr>
                    <th>Produk</th><th>Harga jual</th><th>HPP tersimpan</th>
                    <th>HPP terbaru</th><th>Status</th><th>Perkiraan</th><th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($daftar as $d)
                    <tr>
                        <td>{{ $d['produk']->nama_produk }}</td>
                        <td>Rp {{ Angka::desimal($d['produk']->harga_jual, 2) }} / {{ $d['produk']->satuan }}</td>
                        <td>{{ $d['produk']->hpp !== null ? 'Rp '.Angka::desimal($d['produk']->hpp, 2) : '-' }}</td>
                        <td>{{ $d['hasil']['total'] !== null ? 'Rp '.Angka::desimal($d['hasil']['total'], 2) : 'Belum bisa dihitung' }}</td>
                        <td>{{ $labelStatus[$d['status']] }}</td>
                        <td>{{ count($d['hasil']['perkiraan']) > 0 ? count($d['hasil']['perkiraan']).' bahan perkiraan' : '-' }}</td>
                        <td><a href="{{ route('admin.hpp.show', $d['produk']->id_produk) }}">Rincian</a></td>
                    </tr>
                @empty
                    <tr><td colspan="7">Belum ada produk.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
