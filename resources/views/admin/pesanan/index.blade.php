@extends('admin.layout')
@section('tanpa-gaya-otomatis', '1')

@section('judul', 'Kelola Pesanan')

@section('isi')
    <h1 class="text-[28px] font-bold mb-4">Kelola Pesanan</h1>

    <form method="GET" action="{{ route('admin.pesanan.index') }}"
          class="border border-[#955d3c] bg-[#fff8f3] p-4 mb-5 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
        <input type="search" name="q" value="{{ $filter['q'] }}" placeholder="Cari nama atau kode pesanan"
               class="border border-[#decbbe] bg-white px-3 py-2 sm:col-span-2 lg:col-span-4">

        <select name="po" class="border border-[#decbbe] bg-white px-3 py-2">
            <option value="">Semua periode PO</option>
            @foreach ($daftarPeriode as $periode)
                <option value="{{ $periode->id_po }}" @selected($filter['po'] === (string) $periode->id_po)>{{ $periode->nama_periode }}</option>
            @endforeach
        </select>

        <select name="bayar" class="border border-[#decbbe] bg-white px-3 py-2">
            <option value="">Semua status bayar</option>
            @foreach ($opsiBayar as $nilai => $label)
                <option value="{{ $nilai }}" @selected($filter['bayar'] === $nilai)>{{ $label }}</option>
            @endforeach
        </select>

        <select name="status" class="border border-[#decbbe] bg-white px-3 py-2">
            <option value="">Semua status pesanan</option>
            @foreach ($opsiPesanan as $nilai => $label)
                <option value="{{ $nilai }}" @selected($filter['status'] === $nilai)>{{ $label }}</option>
            @endforeach
        </select>

        <div class="flex items-center gap-3">
            <button type="submit" class="btn px-5 py-2">Cari</button>
            <a href="{{ route('admin.pesanan.index') }}" class="text-[#955d3c] font-semibold underline text-sm">Atur ulang</a>
        </div>
    </form>

    <div class="overflow-x-auto border border-[#955d3c] bg-[#fff8f3]">
        <table class="w-full text-left text-sm">
            <thead class="bg-[#efdbce] text-[#1a1a1a]">
                <tr>
                    <th class="px-4 py-3">Kode</th>
                    <th class="px-4 py-3">Pelanggan</th>
                    <th class="px-4 py-3">Periode PO</th>
                    <th class="px-4 py-3 text-right">Total</th>
                    <th class="px-4 py-3">Status bayar</th>
                    <th class="px-4 py-3">Status pesanan</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($pesanan as $p)
                    <tr class="border-t border-[#decbbe] hover:bg-white">
                        <td class="px-4 py-3 whitespace-nowrap">
                            <a href="{{ route('admin.pesanan.show', $p->kode_pesanan) }}" class="text-[#955d3c] font-bold underline">{{ $p->kode_pesanan }}</a>
                        </td>
                        <td class="px-4 py-3">{{ $p->nama_pelanggan }}</td>
                        <td class="px-4 py-3">{{ $p->periode?->nama_periode }}</td>
                        <td class="px-4 py-3 text-right whitespace-nowrap">Rp {{ number_format((float) $p->total_bayar, 0, ',', '.') }}</td>
                        <td class="px-4 py-3"><x-admin.status-badge :pesanan="$p" jenis="bayar" /></td>
                        <td class="px-4 py-3"><x-admin.status-badge :pesanan="$p" jenis="pesanan" /></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-10 text-center text-[#7a6d65]">Belum ada pesanan yang cocok.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="flex items-center justify-between mt-4 text-sm">
        <div>
            @unless ($pesanan->onFirstPage())
                <a href="{{ $pesanan->previousPageUrl() }}" class="border border-[#955d3c] px-3 py-1.5 font-semibold">&laquo; Sebelumnya</a>
            @endunless
        </div>
        <span class="text-[#7a6d65]">Halaman {{ $pesanan->currentPage() }} dari {{ $pesanan->lastPage() }}</span>
        <div>
            @if ($pesanan->hasMorePages())
                <a href="{{ $pesanan->nextPageUrl() }}" class="border border-[#955d3c] px-3 py-1.5 font-semibold">Berikutnya &raquo;</a>
            @endif
        </div>
    </div>
@endsection