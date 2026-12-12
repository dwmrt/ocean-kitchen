@extends('admin.layout-sementara')

@use('App\Support\Angka')

@section('judul', 'Laporan Penjualan')

@section('isi')
    <h1>Laporan Penjualan</h1>

    <form method="GET" action="{{ route('admin.laporan.index') }}" class="filter">
        <label>Periode PO
            <select name="po">
                <option value="">Semua periode</option>
                @foreach ($periode as $p)
                    <option value="{{ $p->id_po }}" @selected($idPo === (int) $p->id_po)>{{ $p->nama_periode }}</option>
                @endforeach
            </select>
        </label>
        <button type="submit">Tampilkan</button>
    </form>

    <p>
        <strong>Jumlah pesanan:</strong> {{ $ringkasan['jumlah'] }}<br>
        <strong>Total pendapatan:</strong> {{ Angka::rupiah($ringkasan['pendapatan']) }}
        (termasuk ongkir {{ Angka::rupiah($ringkasan['ongkir']) }})<br>
        <strong>Pesanan yang tidak dihitung:</strong> {{ $ringkasan['lainnya'] }} (belum lunas, ditolak, atau dibatalkan)
    </p>

    <h2>Produk terlaris</h2>
    <div class="gulir">
        <table>
            <thead>
                <tr><th>#</th><th>Produk</th><th>Terjual</th><th>Pendapatan produk</th></tr>
            </thead>
            <tbody>
                @forelse ($terlaris as $t)
                    <tr>
                        <td>{{ $loop->iteration }}</td>
                        <td>{{ $t->nama_produk }}</td>
                        <td>{{ (int) $t->terjual }}</td>
                        <td>{{ Angka::rupiah($t->pendapatan) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4">Belum ada produk terjual.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <h2>Daftar transaksi</h2>
    <div class="gulir">
        <table>
            <thead>
                <tr><th>Kode</th><th>Dipesan</th><th>Pelanggan</th><th>Periode PO</th><th>Bayar</th><th>Total</th></tr>
            </thead>
            <tbody>
                @forelse ($transaksi as $p)
                    <tr>
                        <td>{{ $p->kode_pesanan }}</td>
                        <td>{{ $p->created_at?->format('d/m/Y H:i') }}</td>
                        <td>{{ $p->nama_pelanggan }}</td>
                        <td>{{ $p->periode?->nama_periode }}</td>
                        <td>{{ $p->metode_bayar === 'cod' ? 'COD' : 'QRIS / transfer' }}</td>
                        <td>{{ Angka::rupiah($p->total_bayar) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6">Belum ada transaksi.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <p>
        @unless ($transaksi->onFirstPage())
            <a href="{{ $transaksi->previousPageUrl() }}">&laquo; Sebelumnya</a>
        @endunless
        Halaman {{ $transaksi->currentPage() }} dari {{ $transaksi->lastPage() }}
        @if ($transaksi->hasMorePages())
            <a href="{{ $transaksi->nextPageUrl() }}">Berikutnya &raquo;</a>
        @endif
    </p>

    <p>
        Hanya pesanan lunas yang tidak dibatalkan yang dihitung sebagai pendapatan.
        Pesanan COD baru dihitung setelah ditandai lunas (saat pesanan selesai).
    </p>
@endsection
