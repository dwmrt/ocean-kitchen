@extends('admin.layout')
@section('tanpa-gaya-otomatis', '1')

@use('App\Models\Pesanan')
@use('App\Support\NomorWhatsapp')
@use('App\Support\StatusPesanan')

@section('judul', 'Pesanan '.$pesanan->kode_pesanan)

@section('isi')
    @php
        $rp = fn ($angka) => 'Rp '.number_format((float) $angka, 0, ',', '.');
        // Gaya untuk form bawaan BE (_verifikasi dan _ubah-status): nama field dan route tidak diubah
        $gayaForm = 'mt-4 border-t border-[#decbbe] pt-4 text-sm [&_h2]:text-[17px] [&_h2]:font-bold [&_h2]:mb-2 [&_h3]:text-[17px] [&_h3]:font-bold [&_h3]:mb-2 [&_p]:text-[13px] [&_p]:text-[#7a6d65] [&_p]:mt-2 [&_form]:flex [&_form]:flex-col [&_form]:gap-2 [&_form]:mb-4 [&_form+form]:border-t [&_form+form]:border-[#decbbe] [&_form+form]:pt-4 [&_label]:block [&_label]:font-semibold [&_label]:text-sm [&_input]:w-full [&_input]:border [&_input]:border-[#decbbe] [&_input]:bg-white [&_input]:px-3 [&_input]:py-2 [&_select]:w-full [&_select]:border [&_select]:border-[#decbbe] [&_select]:bg-white [&_select]:px-3 [&_select]:py-2 [&_textarea]:w-full [&_textarea]:min-h-[84px] [&_textarea]:border [&_textarea]:border-[#decbbe] [&_textarea]:bg-white [&_textarea]:px-3 [&_textarea]:py-2 [&_button]:self-start [&_button]:bg-[#955d3c] [&_button]:text-white [&_button]:px-5 [&_button]:py-2.5 [&_button]:font-semibold [&_button]:cursor-pointer [&_form[action$=tolak]_button]:bg-white [&_form[action$=tolak]_button]:text-[#c33] [&_form[action$=tolak]_button]:border [&_form[action$=tolak]_button]:border-[#c33]';
    @endphp

    <a href="{{ route('admin.pesanan.index') }}" class="text-[#955d3c] font-semibold">&laquo; Kembali ke daftar</a>
    <div class="flex flex-wrap items-center gap-3 mt-3 mb-5">
        <h1 class="text-[28px] font-bold">Pesanan {{ $pesanan->kode_pesanan }}</h1>
        <x-admin.status-badge :pesanan="$pesanan" jenis="bayar" />
        <x-admin.status-badge :pesanan="$pesanan" jenis="pesanan" />
    </div>

    <div class="grid gap-6 xl:grid-cols-2 items-start">

        {{-- KIRI: pelanggan dan item --}}
        <div class="space-y-6">
            <section class="border border-[#955d3c] bg-[#fff8f3] p-5">
                <h2 class="text-[20px] font-bold mb-3">Pelanggan</h2>
                <dl class="text-sm grid grid-cols-[130px_1fr] gap-y-2">
                    <dt class="font-semibold">Nama</dt>
                    <dd>{{ $pesanan->nama_pelanggan }}</dd>

                    <dt class="font-semibold">No. HP</dt>
                    <dd>{{ $pesanan->no_hp }}
                        <a href="{{ NomorWhatsapp::tautan($pesanan->no_hp) }}" target="_blank" rel="noopener"
                           class="text-[#955d3c] font-semibold underline ml-1">WhatsApp</a></dd>

                    <dt class="font-semibold">Periode PO</dt>
                    <dd>{{ $pesanan->periode?->nama_periode }}</dd>

                    <dt class="font-semibold">Cara terima</dt>
                    <dd>{{ $pesanan->metode_terima === Pesanan::METODE_ANTAR ? 'Diantar' : 'Ambil di rumah' }}</dd>

                    @if ($pesanan->alamat)
                        <dt class="font-semibold">Alamat</dt>
                        <dd>{!! nl2br(e($pesanan->alamat)) !!}</dd>
                    @endif

                    <dt class="font-semibold">Jadwal terima</dt>
                    <dd>{{ $pesanan->jadwal_terima->format('d/m/Y H:i') }}</dd>
                </dl>
            </section>

            <section class="border border-[#955d3c] bg-[#fff8f3] p-5">
                <h2 class="text-[20px] font-bold mb-3">Item pesanan</h2>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead>
                            <tr>
                                <th class="pb-2">Produk</th>
                                <th class="pb-2 text-right">Harga satuan</th>
                                <th class="pb-2 text-right">Jumlah</th>
                                <th class="pb-2 text-right">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($pesanan->detail as $d)
                                <tr class="border-t border-[#decbbe]">
                                    <td class="py-2 pr-3">{{ $d->produk?->nama_produk ?? '-' }}</td>
                                    <td class="py-2 text-right whitespace-nowrap">{{ $rp($d->harga_satuan) }}</td>
                                    <td class="py-2 text-right">{{ $d->jumlah }}</td>
                                    <td class="py-2 text-right whitespace-nowrap">{{ $rp($d->subtotal) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot class="border-t border-[#955d3c]">
                            <tr><td colspan="3" class="pt-3 text-right font-semibold">Subtotal produk</td>
                                <td class="pt-3 text-right whitespace-nowrap">{{ $rp($pesanan->detail->sum('subtotal')) }}</td></tr>
                            <tr><td colspan="3" class="py-1 text-right font-semibold">Ongkir</td>
                                <td class="py-1 text-right whitespace-nowrap">{{ $rp($pesanan->ongkir) }}</td></tr>
                            <tr><td colspan="3" class="text-right text-[18px] font-bold">Total bayar</td>
                                <td class="text-right text-[18px] font-bold text-[#955d3c] whitespace-nowrap">{{ $rp($pesanan->total_bayar) }}</td></tr>
                        </tfoot>
                    </table>
                </div>
            </section>
        </div>

        {{-- KANAN: pembayaran dan status --}}
        <div class="space-y-6">
            <section class="border border-[#955d3c] bg-[#fff8f3] p-5">
                <h2 class="text-[20px] font-bold mb-3">Pembayaran</h2>
                <dl class="text-sm grid grid-cols-[130px_1fr] gap-y-2">
                    <dt class="font-semibold">Metode</dt>
                    <dd>{{ $pesanan->metode_bayar === Pesanan::METODE_BAYAR_COD ? 'COD (bayar di tempat)' : 'QRIS / transfer' }}</dd>

                    <dt class="font-semibold">Status bayar</dt>
                    <dd>{{ StatusPesanan::bayar($pesanan) }}</dd>

                    @if ($pesanan->batas_bayar)
                        <dt class="font-semibold">Batas bayar</dt>
                        <dd>{{ $pesanan->batas_bayar->format('d/m/Y H:i') }}</dd>
                    @endif

                    @if ($pesanan->alasan_tolak)
                        <dt class="font-semibold">Alasan ditolak</dt>
                        <dd class="text-[#c33]">{{ $pesanan->alasan_tolak }}</dd>
                    @endif

                    <dt class="font-semibold">Bukti bayar</dt>
                    <dd>
                        @if ($pesanan->bukti_bayar)
                            <a href="{{ route('admin.pesanan.bukti', $pesanan->kode_pesanan) }}" target="_blank" rel="noopener"
                               class="text-[#955d3c] font-semibold underline">Buka bukti</a>
                            <img src="{{ route('admin.pesanan.bukti', $pesanan->kode_pesanan) }}" alt="Bukti pembayaran"
                                 class="mt-2 max-w-full w-[260px] border border-[#decbbe]">
                        @else
                            <span class="text-[#7a6d65]">Belum ada</span>
                        @endif
                    </dd>
                </dl>

                <div class="{{ $gayaForm }}">
                    @include('admin.pesanan._verifikasi')
                </div>
            </section>

            <section class="border border-[#955d3c] bg-[#fff8f3] p-5">
                <h2 class="text-[20px] font-bold mb-3">Status pesanan</h2>
                <dl class="text-sm grid grid-cols-[130px_1fr] gap-y-2">
                    <dt class="font-semibold">Status</dt>
                    <dd>{{ StatusPesanan::pesanan($pesanan) }}</dd>

                    @if ($pesanan->alasan_batal)
                        <dt class="font-semibold">Alasan batal</dt>
                        <dd class="text-[#c33]">{{ $pesanan->alasan_batal }}</dd>
                    @endif

                    @if ($pesanan->admin)
                        <dt class="font-semibold">Ditangani oleh</dt>
                        <dd>{{ $pesanan->admin->nama }}</dd>
                    @endif
                </dl>

                <div class="{{ $gayaForm }}">
                    @include('admin.pesanan._ubah-status')
                </div>
            </section>
        </div>
    </div>
@endsection