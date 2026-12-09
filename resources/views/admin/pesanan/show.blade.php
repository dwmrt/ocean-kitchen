@extends('admin.layout-sementara')

@use('App\Models\Pesanan')
@use('App\Support\NomorWhatsapp')
@use('App\Support\StatusPesanan')

@section('judul', 'Pesanan '.$pesanan->kode_pesanan)

@section('isi')
    @php
        $rp = fn ($angka) => 'Rp '.number_format((float) $angka, 0, ',', '.');
    @endphp

    <p><a href="{{ route('admin.pesanan.index') }}">&laquo; Kembali ke daftar</a></p>
    <h1>Pesanan {{ $pesanan->kode_pesanan }}</h1>

    <h2>Pelanggan</h2>
    <table>
        <tr><th>Nama</th><td>{{ $pesanan->nama_pelanggan }}</td></tr>
        <tr>
            <th>No. HP</th>
            <td>{{ $pesanan->no_hp }} (<a href="{{ NomorWhatsapp::tautan($pesanan->no_hp) }}" target="_blank" rel="noopener">WhatsApp</a>)</td>
        </tr>
        <tr><th>Periode PO</th><td>{{ $pesanan->periode?->nama_periode }}</td></tr>
        <tr><th>Cara terima</th><td>{{ $pesanan->metode_terima === Pesanan::METODE_ANTAR ? 'Diantar' : 'Ambil di rumah' }}</td></tr>
        @if ($pesanan->alamat)
            <tr><th>Alamat</th><td>{!! nl2br(e($pesanan->alamat)) !!}</td></tr>
        @endif
        <tr><th>Jadwal terima</th><td>{{ $pesanan->jadwal_terima->format('d/m/Y H:i') }}</td></tr>
    </table>

    <h2>Item pesanan</h2>
    <div class="gulir">
        <table>
            <thead>
                <tr><th>Produk</th><th>Harga satuan</th><th>Jumlah</th><th>Subtotal</th></tr>
            </thead>
            <tbody>
                @foreach ($pesanan->detail as $d)
                    <tr>
                        <td>{{ $d->produk?->nama_produk ?? '-' }}</td>
                        <td>{{ $rp($d->harga_satuan) }}</td>
                        <td>{{ $d->jumlah }}</td>
                        <td>{{ $rp($d->subtotal) }}</td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr><th colspan="3">Subtotal produk</th><td>{{ $rp($pesanan->detail->sum('subtotal')) }}</td></tr>
                <tr><th colspan="3">Ongkir</th><td>{{ $rp($pesanan->ongkir) }}</td></tr>
                <tr><th colspan="3">Total bayar</th><td><strong>{{ $rp($pesanan->total_bayar) }}</strong></td></tr>
            </tfoot>
        </table>
    </div>

    <h2>Pembayaran</h2>
    <table>
        <tr>
            <th>Metode</th>
            <td>{{ $pesanan->metode_bayar === Pesanan::METODE_BAYAR_COD ? 'COD (bayar di tempat)' : 'QRIS / transfer' }}</td>
        </tr>
        <tr><th>Status bayar</th><td>{{ StatusPesanan::bayar($pesanan) }}</td></tr>
        @if ($pesanan->batas_bayar)
            <tr><th>Batas bayar</th><td>{{ $pesanan->batas_bayar->format('d/m/Y H:i') }}</td></tr>
        @endif
        @if ($pesanan->alasan_tolak)
            <tr><th>Alasan ditolak</th><td>{{ $pesanan->alasan_tolak }}</td></tr>
        @endif
        <tr>
            <th>Bukti bayar</th>
            <td>
                @if ($pesanan->bukti_bayar)
                    <a href="{{ route('admin.pesanan.bukti', $pesanan->kode_pesanan) }}" target="_blank" rel="noopener">Buka bukti</a><br>
                    <img src="{{ route('admin.pesanan.bukti', $pesanan->kode_pesanan) }}" alt="Bukti pembayaran" style="max-width: 320px;">
                @else
                    Belum ada
                @endif
            </td>
        </tr>
    </table>

    @include('admin.pesanan._verifikasi')
    <h2>Status pesanan</h2>
    <table>
        <tr><th>Status</th><td>{{ StatusPesanan::pesanan($pesanan) }}</td></tr>
        @if ($pesanan->alasan_batal)
            <tr><th>Alasan batal</th><td>{{ $pesanan->alasan_batal }}</td></tr>
        @endif
        @if ($pesanan->admin)
            <tr><th>Ditangani oleh</th><td>{{ $pesanan->admin->nama }}</td></tr>
        @endif
    </table>
    @include('admin.pesanan._ubah-status')
@endsection
