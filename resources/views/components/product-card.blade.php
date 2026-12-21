@props([
    'nama',
    'harga',
    'id' => null,
    'deskripsi' => null,
    'gambar' => null,
    'kategori' => null,
    'satuan' => null,
    'ukuran' => null,
    'url' => null,
    'minOrder' => null,
    'poDibuka' => true,
])

<div class="border border-brand bg-card text-center flex flex-col">
    <a href="{{ $url ?? '#' }}">
        @if ($gambar)
            <img src="{{ asset($gambar) }}" alt="{{ $nama }}" class="w-full h-[210px] object-cover">
        @else
            <div class="w-full h-[210px] bg-sand grid place-items-center text-muted text-sm">Foto belum tersedia</div>
        @endif
    </a>
    <h3 class="mt-3.5 mb-1 text-lg font-bold">
        <a href="{{ $url ?? '#' }}">{{ $nama }}</a>
    </h3>
    <p class="text-muted text-[13px] mx-4 flex-1">{{ $deskripsi }}</p>
    @if ($ukuran)
        <p class="text-muted text-xs mt-1.5">{{ $ukuran }}</p>
    @endif
    <b class="text-brand text-lg my-3.5">
        Rp {{ number_format($harga, 0, ',', '.') }}
        @if ($satuan)
            <span class="text-muted text-xs font-normal">/ {{ $satuan }}</span>
        @endif
    </b>
    @if ($poDibuka && $id)
        <button type="button" class="btn w-full py-3.5"
            data-id="{{ $id }}"
            data-nama="{{ $nama }}"
            data-harga="{{ $harga }}"
            data-gambar="{{ $gambar ? asset($gambar) : '' }}"
            data-satuan="{{ $satuan }}"
            data-min="{{ $minOrder ?? 1 }}"
            onclick="tambahKeKeranjang(this)">Pesan</button>
    @else
        <button type="button" disabled title="PO sedang ditutup"
            class="btn w-full py-3.5 opacity-50 cursor-not-allowed">PO ditutup</button>
    @endif
</div>