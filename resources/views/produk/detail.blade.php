@extends('layouts.app')
@section('title', $produk['nama'].' - '.config('app.name'))

@section('content')
    <a href="{{ route('katalog') }}" class="inline-block text-brand font-semibold py-1 hover:underline">&lt; Kembali ke katalog</a>

    <div class="grid gap-6 lg:grid-cols-2 items-start mt-4">
        {{-- KIRI: foto produk --}}
        <div class="border border-brand bg-card overflow-hidden">
            @if ($produk['gambar'])
                <img src="{{ asset($produk['gambar']) }}"
                     alt="{{ $produk['nama'] }}"
                     width="800"
                     height="600"
                     fetchpriority="high"
                     class="w-full aspect-[4/3] object-cover block">
            @else
                <div class="w-full aspect-[4/3] bg-sand grid place-items-center text-muted text-sm">
                    Foto belum tersedia
                </div>
            @endif
        </div>

        {{-- KANAN: detail dan tombol pesan --}}
        <div class="border border-brand bg-card p-6">
            <p class="text-muted text-sm font-semibold">{{ $produk['kategori'] }}</p>
            <h1 class="font-display text-[28px] sm:text-[32px] font-bold leading-tight mt-1">{{ $produk['nama'] }}</h1>

            <p class="text-brand text-[24px] font-bold mt-3">
                Rp {{ number_format($produk['harga'], 0, ',', '.') }}
                <span class="text-muted text-sm font-normal">/ {{ $produk['satuan'] }}</span>
            </p>

            @if ($produk['deskripsi'])
                <p class="text-ink text-sm leading-relaxed mt-4">{{ $produk['deskripsi'] }}</p>
            @endif

            <dl class="border-t border-sand mt-5 pt-4 text-sm space-y-2.5">
                @if ($produk['ukuran'])
                    <div class="flex justify-between gap-4">
                        <dt class="text-muted">Ukuran / isi</dt>
                        <dd class="font-semibold text-right">{{ $produk['ukuran'] }}</dd>
                    </div>
                @endif

                <div class="flex justify-between gap-4">
                    <dt class="text-muted">Minimal order</dt>
                    <dd class="font-semibold text-right">{{ $produk['min_order'] }} {{ $produk['satuan'] }}</dd>
                </div>

                @if ($produk['lama_pengerjaan'])
                    <div class="flex justify-between gap-4">
                        <dt class="text-muted">Lama pengerjaan</dt>
                        <dd class="font-semibold text-right">{{ $produk['lama_pengerjaan'] }}</dd>
                    </div>
                @endif

                @if ($produk['daya_tahan'])
                    <div class="flex justify-between gap-4">
                        <dt class="text-muted">Daya tahan</dt>
                        <dd class="font-semibold text-right">{{ $produk['daya_tahan'] }}</dd>
                    </div>
                @endif
            </dl>

            <div class="mt-5 px-4 py-3 text-sm {{ $po['dibuka'] ? 'bg-[#efdbce] border border-brand' : 'bg-cream border border-sand text-muted' }}">
                @if ($po['dibuka'])
                    <b class="text-brand">{{ $po['nama'] }}</b> sedang dibuka sampai <b>{{ $po['tutup'] }}</b>
                    (pesanan diterima {{ $po['diterima'] }}).
                @elseif (($po['buka'] ?? '-') !== '-')
                    PO belum dibuka. Periode berikutnya dibuka <b>{{ $po['buka'] }}</b> sampai <b>{{ $po['tutup'] }}</b>.
                @else
                    PO belum dibuka. Jadwal pre-order berikutnya akan diumumkan di beranda.
                @endif
            </div>

            <div class="mt-5 flex flex-col gap-2.5">
                @if ($po['dibuka'] && ! empty($produk['id']))
                    <button type="button"
                        class="btn w-full py-3.5"
                        data-id="{{ $produk['id'] }}"
                        data-nama="{{ $produk['nama'] }}"
                        data-harga="{{ $produk['harga'] }}"
                        data-gambar="{{ $produk['gambar'] ? asset($produk['gambar']) : '' }}"
                        data-satuan="{{ $produk['satuan'] }}"
                        data-min="{{ $produk['min_order'] ?? 1 }}"
                        onclick="tambahKeKeranjang(this)">Pesan</button>
                    <a href="{{ route('pesan') }}" class="btn btn-outline w-full py-3 text-center block">
                        Buka keranjang &amp; lanjut pesan
                    </a>
                @else
                    <button type="button" disabled title="PO sedang ditutup"
                        class="btn w-full py-3.5 opacity-50 cursor-not-allowed">PO ditutup</button>
                @endif
            </div>
        </div>
    </div>
@endsection