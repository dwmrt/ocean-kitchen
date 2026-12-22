@extends('layouts.app')
@section('title', 'Pesanan '.$pesanan->kode_pesanan.' - '.config('app.name'))

@push('head')
    <meta name="robots" content="noindex">
    <meta name="referrer" content="no-referrer">
@endpush

@section('content')
@php
    $rp = fn ($n) => 'Rp '.number_format($n, 0, ',', '.');
@endphp

    <a href="{{ route('katalog') }}" class="inline-block text-brand font-semibold py-1 hover:underline">&lt; Kembali ke katalog</a>

    @if (session('status'))
        <div class="bg-[#dcfce7] border border-[#166534] text-[#166534] px-4 py-3 mt-3 text-sm font-medium" role="status">
            {{ session('status') }}
        </div>
    @endif

    {{-- Kode pesanan & pintasan cek status --}}
    <div class="border border-brand bg-card p-5 mt-3 flex flex-wrap items-center justify-between gap-4">
        <div>
            <p class="text-muted text-sm">Simpan kode ini untuk mengecek status pesanan:</p>
            <p id="kode-pesanan" class="text-[26px] font-bold tracking-wider text-brand mt-0.5">{{ $pesanan->kode_pesanan }}</p>
        </div>
        <div class="flex flex-wrap items-center gap-2.5">
            <button type="button" id="salin-kode" class="btn btn-outline py-2.5 px-4 text-sm">Salin kode</button>
            <a href="{{ route('pesanan.status', $pesanan->kode_pesanan) }}" class="btn py-2.5 px-4 text-sm">Cek status pesanan</a>
        </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-2 items-start mt-6">
        {{-- KIRI: ringkasan pesanan --}}
        <section class="border border-brand bg-card p-6">
            <h1 class="text-[22px] font-bold mb-3">Ringkasan Pesanan</h1>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead>
                        <tr>
                            <th class="pb-2.5 pr-3">Produk</th>
                            <th class="pb-2.5 pr-3 text-right">Jumlah</th>
                            <th class="pb-2.5 pr-3 text-right">Harga</th>
                            <th class="pb-2.5 text-right">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($pesanan->detail as $d)
                            <tr class="border-t border-sand">
                                <td class="py-2.5 pr-3">{{ $d->produk->nama_produk }}</td>
                                <td class="py-2.5 pr-3 text-right">{{ $d->jumlah }}</td>
                                <td class="py-2.5 pr-3 text-right whitespace-nowrap">{{ number_format($d->harga_satuan, 0, ',', '.') }}</td>
                                <td class="py-2.5 text-right whitespace-nowrap">{{ number_format($d->subtotal, 0, ',', '.') }}</td>
                            </tr>
                        @endforeach
                        <tr class="border-t border-sand">
                            <td colspan="3" class="py-2.5 pr-3">Ongkir ({{ $pesanan->metode_terima === 'antar' ? 'antar' : 'ambil di rumah' }})</td>
                            <td class="py-2.5 text-right whitespace-nowrap">{{ number_format($pesanan->ongkir, 0, ',', '.') }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="flex justify-between items-baseline border-t border-brand pt-3.5 mt-2">
                <span class="text-[18px] font-bold">Total bayar</span>
                <span class="text-[24px] font-bold text-brand">{{ $rp($pesanan->total_bayar) }}</span>
            </div>

            <dl class="border-t border-sand mt-4 pt-4 text-sm space-y-2">
                <div>
                    <dt class="font-semibold">Jadwal terima</dt>
                    <dd class="text-muted">{{ $pesanan->jadwal_terima->translatedFormat('l, j F Y, H.i') }} WIB</dd>
                </div>

                @if ($pesanan->metode_terima === 'ambil' && $alamatAmbil)
                    <div>
                        <dt class="font-semibold">Alamat pengambilan</dt>
                        <dd class="text-muted">{{ $alamatAmbil }}</dd>
                    </div>
                @endif
            </dl>
        </section>

        {{-- KANAN: instruksi pembayaran & unggah bukti --}}
        <section class="border border-brand bg-card p-6">
            @if ($pesanan->status_pesanan === 'dibatalkan')
                <h2 class="text-[22px] font-bold mb-3">Pesanan dibatalkan</h2>
                <div class="bg-[#fbe3e3] border border-[#c33] text-[#991b1b] px-4 py-3 text-sm">
                    {{ $pesanan->alasan_batal ?: 'Pesanan ini telah dibatalkan.' }}
                </div>

            @elseif ($pesanan->metode_bayar === 'non_tunai')
                <h2 class="text-[22px] font-bold mb-3">Pembayaran (QRIS atau transfer)</h2>

                @if ($pesanan->status_bayar === 'lunas')
                    <div class="bg-[#dcfce7] border border-[#166534] text-[#166534] px-4 py-3 text-sm font-medium">
                        Pembayaran sudah diterima (lunas). Terima kasih!
                    </div>

                @elseif ($pesanan->status_bayar === 'menunggu_verifikasi')
                    <div class="bg-[#dcfce7] border border-[#166534] text-[#166534] px-4 py-3 text-sm font-medium">
                        Bukti pembayaran sudah diterima dan sedang diverifikasi admin.
                    </div>

                @else
                    @if ($pesanan->status_bayar === 'ditolak')
                        <div class="bg-[#fbe3e3] border border-[#c33] text-[#991b1b] px-4 py-3 mb-4 text-sm">
                            Bukti pembayaran ditolak: {{ $pesanan->alasan_tolak }}. Silakan unggah ulang.
                        </div>
                    @endif

                    <p class="text-sm leading-relaxed">
                        Bayar tepat <strong class="text-brand">{{ $rp($pesanan->total_bayar) }}</strong>@if ($pesanan->batas_bayar)
                            sebelum <strong>{{ $pesanan->batas_bayar->translatedFormat('j F Y, H.i') }} WIB</strong>.
                            Pesanan yang belum dibayar sampai batas itu dibatalkan otomatis.@else.@endif
                    </p>

                    @if ($qrisUrl)
                        <div class="mt-4">
                            <p class="text-sm font-semibold mb-2">Scan QRIS:</p>
                            <img src="{{ $qrisUrl }}"
                                 alt="QRIS Ocean Kitchen"
                                 width="260"
                                 height="260"
                                 class="w-full max-w-[260px] h-auto border border-sand bg-white p-2">
                        </div>
                    @endif

                    @if (! empty($bank['nomor']))
                        <div class="mt-4 bg-cream border border-sand px-4 py-3 text-sm">
                            Atau transfer ke <strong>{{ $bank['nama'] }}</strong>:
                            <strong class="text-brand">{{ $bank['nomor'] }}</strong>
                            a.n. {{ $bank['atas_nama'] }}
                        </div>
                    @endif

                    <div class="border-t border-sand mt-5 pt-5">
                        <h3 class="text-[18px] font-bold mb-2">Unggah bukti pembayaran</h3>

                        @if ($errors->has('bukti_bayar'))
                            <div class="bg-[#fbe3e3] border border-[#c33] text-[#991b1b] px-4 py-3 mb-3 text-sm">
                                {{ $errors->first('bukti_bayar') }}
                            </div>
                        @endif

                        <p id="galat-pratinjau" class="hidden bg-[#fbe3e3] border border-[#c33] text-[#991b1b] px-4 py-3 mb-3 text-sm"></p>

                        <form id="form-bukti" method="POST" action="{{ route('pesanan.bukti', $pesanan->kode_pesanan) }}" enctype="multipart/form-data">
                            @csrf
                            <label for="bukti_bayar" class="block text-sm font-semibold mb-1.5">Pilih foto bukti transfer / QRIS</label>
                            <input id="bukti_bayar"
                                   type="file"
                                   name="bukti_bayar"
                                   accept="image/jpeg,image/png"
                                   required
                                   class="block w-full text-sm border border-sand bg-white px-3 py-2.5 cursor-pointer">
                            <p class="text-muted text-xs mt-1.5">Format JPG atau PNG, maksimal 5 MB.</p>

                            <div id="wadah-pratinjau" class="hidden mt-4 border border-sand bg-white p-3">
                                <div class="flex items-center justify-between gap-2 mb-2">
                                    <span id="nama-berkas" class="text-xs text-muted truncate"></span>
                                    <button type="button" id="hapus-pilihan" class="text-xs font-semibold text-[#991b1b] underline cursor-pointer shrink-0">Hapus pilihan</button>
                                </div>
                                <img id="gambar-pratinjau" src="" alt="Pratinjau bukti pembayaran" width="260" height="260" class="max-w-full max-h-[280px] w-auto h-auto border border-sand">
                            </div>

                            <button id="tombol-unggah" type="submit" class="btn w-full py-3.5 mt-4">Unggah bukti</button>
                        </form>
                    </div>
                @endif

            @else
                <h2 class="text-[22px] font-bold mb-3">Bayar di tempat (COD)</h2>
                <p class="text-sm leading-relaxed">
                    Siapkan <strong class="text-brand">{{ $rp($pesanan->total_bayar) }}</strong>
                    untuk dibayar saat pesanan {{ $pesanan->metode_terima === 'antar' ? 'diantar' : 'diambil' }}.
                </p>
            @endif
        </section>
    </div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const tombolSalin = document.getElementById('salin-kode');
    const kodeEl = document.getElementById('kode-pesanan');
    if (tombolSalin && kodeEl) {
        let timerSalin = null;
        tombolSalin.addEventListener('click', async () => {
            const kode = kodeEl.textContent.trim();
            try {
                await navigator.clipboard.writeText(kode);
            } catch {
                const ta = document.createElement('textarea');
                ta.value = kode;
                document.body.appendChild(ta);
                ta.select();
                document.execCommand('copy');
                ta.remove();
            }
            clearTimeout(timerSalin);
            tombolSalin.textContent = 'Kode tersalin';
            timerSalin = setTimeout(() => { tombolSalin.textContent = 'Salin kode'; }, 1500);
        });
    }

    const input = document.getElementById('bukti_bayar');
    const wadah = document.getElementById('wadah-pratinjau');
    const img = document.getElementById('gambar-pratinjau');
    const namaBerkas = document.getElementById('nama-berkas');
    const hapusBtn = document.getElementById('hapus-pilihan');
    const galatEl = document.getElementById('galat-pratinjau');
    const form = document.getElementById('form-bukti');
    const tombolUnggah = document.getElementById('tombol-unggah');

    if (!input || !wadah || !img) return;

    let urlObjek = null;
    const bersihkan = () => {
        if (urlObjek) { URL.revokeObjectURL(urlObjek); urlObjek = null; }
        img.removeAttribute('src');
        wadah.classList.add('hidden');
        namaBerkas.textContent = '';
    };
    const tampilGalat = (pesan) => {
        galatEl.textContent = pesan || '';
        galatEl.classList.toggle('hidden', !pesan);
    };

    input.addEventListener('change', () => {
        bersihkan();
        tampilGalat('');
        const file = input.files && input.files[0];
        if (!file) return;

        if (!['image/jpeg', 'image/png'].includes(file.type)) {
            tampilGalat('Bukti pembayaran harus berupa foto JPG atau PNG.');
            input.value = '';
            return;
        }
        if (file.size > 5 * 1024 * 1024) {
            tampilGalat('Ukuran foto terlalu besar (maksimal 5 MB).');
            input.value = '';
            return;
        }

        urlObjek = URL.createObjectURL(file);
        img.src = urlObjek;
        namaBerkas.textContent = `${file.name} (${(file.size / 1024 / 1024).toFixed(2)} MB)`;
        wadah.classList.remove('hidden');
    });

    if (hapusBtn) {
        hapusBtn.addEventListener('click', () => {
            input.value = '';
            bersihkan();
            tampilGalat('');
        });
    }

    if (form && tombolUnggah) {
        form.addEventListener('submit', () => {
            tombolUnggah.disabled = true;
            tombolUnggah.textContent = 'Mengunggah...';
        });
    }
});
</script>
@endpush