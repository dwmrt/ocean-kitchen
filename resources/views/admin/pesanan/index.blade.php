@extends('admin.layout-sementara')

@section('judul', 'Kelola Pesanan')

@section('isi')
    <h1>Kelola Pesanan</h1>

    <form method="GET" action="{{ route('admin.pesanan.index') }}" class="filter">
        <input type="search" name="q" value="{{ $filter['q'] }}" placeholder="Cari nama atau kode pesanan">

        <select name="po">
            <option value="">Semua periode PO</option>
            @foreach ($daftarPeriode as $periode)
                <option value="{{ $periode->id_po }}" @selected($filter['po'] === (string) $periode->id_po)>{{ $periode->nama_periode }}</option>
            @endforeach
        </select>

        <select name="bayar">
            <option value="">Semua status bayar</option>
            @foreach ($opsiBayar as $nilai => $label)
                <option value="{{ $nilai }}" @selected($filter['bayar'] === $nilai)>{{ $label }}</option>
            @endforeach
        </select>

        <select name="status">
            <option value="">Semua status pesanan</option>
            @foreach ($opsiPesanan as $nilai => $label)
                <option value="{{ $nilai }}" @selected($filter['status'] === $nilai)>{{ $label }}</option>
            @endforeach
        </select>

        <button type="submit">Cari</button>
        <a href="{{ route('admin.pesanan.index') }}">Atur ulang</a>
    </form>

    <div class="gulir">
        <table>
            <thead>
                <tr>
                    <th>Kode</th>
                    <th>Pelanggan</th>
                    <th>Periode PO</th>
                    <th>Total</th>
                    <th>Status bayar</th>
                    <th>Status pesanan</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($pesanan as $p)
                    <tr>
                        <td><a href="{{ route('admin.pesanan.show', $p->kode_pesanan) }}">{{ $p->kode_pesanan }}</a></td>
                        <td>{{ $p->nama_pelanggan }}</td>
                        <td>{{ $p->periode?->nama_periode }}</td>
                        <td>Rp {{ number_format((float) $p->total_bayar, 0, ',', '.') }}</td>
                        <td>{{ \App\Support\StatusPesanan::bayar($p) }}</td>
                        <td>{{ \App\Support\StatusPesanan::pesanan($p) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6">Belum ada pesanan yang cocok.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <p>
        @unless ($pesanan->onFirstPage())
            <a href="{{ $pesanan->previousPageUrl() }}">&laquo; Sebelumnya</a>
        @endunless
        Halaman {{ $pesanan->currentPage() }} dari {{ $pesanan->lastPage() }}
        @if ($pesanan->hasMorePages())
            <a href="{{ $pesanan->nextPageUrl() }}">Berikutnya &raquo;</a>
        @endif
    </p>
@endsection
