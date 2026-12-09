@extends('layouts.app')
@section('title', 'Status pesanan '.$pesanan->kode_pesanan.' - Ocean Kitchen')

@push('head')
    <meta name="robots" content="noindex">
    <meta name="referrer" content="no-referrer">
@endpush

@section('content')
@php
    $rp = fn ($n) => 'Rp '.number_format($n, 0, ',', '.');
    $antar = $pesanan->metode_terima === 'antar';
    $batal = $pesanan->status_pesanan === 'dibatalkan';

    $langkah = [
        'baru' => 'Pesanan diterima',
        'diproses' => 'Diproses',
        'siap' => $antar ? 'Siap diantar' : 'Siap diambil',
        'selesai' => 'Selesai',
    ];
    $posisi = array_search($pesanan->status_pesanan, array_keys($langkah), true);

    $warnaBayar = [
        'lunas' => 'bg-[#dcfce7] text-[#166534]',
        'menunggu_verifikasi' => 'bg-[#fef3c7] text-[#92400e]',
        'ditolak' => 'bg-[#fbe3e3] text-[#c33]',
        'belum_dibayar' => 'bg-sand text-ink',
    ][$pesanan->status_bayar] ?? 'bg-sand text-ink';
@endphp

    <a href="{{ route('pesanan.cek') }}" class="text-brand font-semibold">&lt; Cek kode lain</a>
    <h1 class="text-[30px] font-bold mt-3">Status Pesanan</h1>
    <p class="text-[24px] font-bold tracking-wider text-brand mt-1">{{ $pesanan->kode_pesanan }}</p>
    <p class="text-muted text-sm">Dipesan {{ $pesanan->created_at->translatedFormat('j F Y, H.i') }} WIB</p>

    @if ($batal)
        <div class="bg-[#fbe3e3] border border-[#c33] text-[#c33] px-4 py-3 mt-4">
            Pesanan dibatalkan: {{ $pesanan->alasan_batal ?: 'tanpa keterangan.' }}
        </div>
    @elseif ($posisi !== false)
        <ol class="grid grid-cols-2 sm:grid-cols-4 gap-2 mt-5">
            @foreach ($langkah as $kunci => $label)
                @php $capai = array_search($kunci, array_keys($langkah), true) <= $posisi; @endphp
                <li class="px-3 py-3 text-center text-sm font-semibold {{ $capai ? 'bg-brand text-white' : 'bg-sand text-muted' }}">
                    {{ $label }}
                </li>
            @endforeach
        </ol>
    @endif

    <div class="grid gap-6 lg:grid-cols-2 items-start mt-6">
        <div class="border border-brand bg-card p-6">
            <h2 class="text-[22px] font-bold mb-3">Pembayaran</h2>
            <p><span class="inline-block px-3 py-1 font-semibold {{ $warnaBayar }}">{{ $labelBayar }}</span></p>
            <p class="mt-3 text-sm">Cara bayar:
                <b>{{ $pesanan->metode_bayar === 'cod' ? 'Bayar di tempat (COD)' : 'QRIS / transfer bank' }}</b></p>

            @if ($pesanan->status_bayar === 'ditolak')
                <p class="bg-[#fbe3e3] border border-[#c33] text-[#c33] px-4 py-3 mt-3 text-sm">
                    Bukti pembayaran ditolak: {{ $pesanan->alasan_tolak }}</p>
            @endif

            @if ($bisaBayar)
                @if ($pesanan->batas_bayar)
                    <p class="text-sm mt-3">Bayar sebelum <b>{{ $pesanan->batas_bayar->translatedFormat('j F Y, H.i') }} WIB</b>.</p>
                @endif
                <a href="{{ route('pesanan.bayar', $pesanan->kode_pesanan) }}" class="btn inline-block px-6 py-3 mt-4">Bayar / unggah bukti</a>
            @endif

            <h2 class="text-[22px] font-bold mt-6 mb-2">Penerimaan</h2>
            <dl class="text-sm space-y-2">
                <div>
                    <dt class="font-semibold">Jadwal terima</dt>
                    <dd>{{ $pesanan->jadwal_terima->translatedFormat('l, j F Y, H.i') }} WIB</dd>
                </div>
                <div>
                    <dt class="font-semibold">Metode terima</dt>
                    <dd>
                        @if ($antar)
                            Diantar ke alamat yang Anda isi saat memesan
                        @else
                            Ambil di rumah{{ $alamatAmbil ? ': '.$alamatAmbil : '' }}
                        @endif
                    </dd>
                </div>
            </dl>
        </div>

        <div class="border border-brand bg-card p-6">
            <h2 class="text-[22px] font-bold mb-3">Rincian</h2>
            <div class="overflow-x-auto">
                <table class="w-full text-left">
                    <thead>
                        <tr>
                            <th class="pb-3">Produk</th>
                            <th class="pb-3 text-right">Jumlah</th>
                            <th class="pb-3 text-right">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($pesanan->detail as $d)
                            <tr class="border-t border-sand">
                                <td class="py-2.5 pr-3">{{ $d->produk->nama_produk }}</td>
                                <td class="py-2.5 text-right">{{ $d->jumlah }}</td>
                                <td class="py-2.5 text-right">{{ $rp($d->subtotal) }}</td>
                            </tr>
                        @endforeach
                        <tr class="border-t border-sand">
                            <td class="py-2.5" colspan="2">Ongkos kirim</td>
                            <td class="py-2.5 text-right">{{ $rp($pesanan->ongkir) }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <h3 class="flex justify-between border-t border-brand pt-3.5 mt-2 text-[22px] font-bold">
                Total <span class="text-brand">{{ $rp($pesanan->total_bayar) }}</span>
            </h3>
        </div>
    </div>
@endsection