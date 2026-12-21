@php
    $waToko = (string) config('toko.whatsapp');
@endphp

<footer id="ongkir" class="bg-dark text-white px-[5%] py-6 flex flex-wrap items-center gap-5 mt-10">
    @unless (request()->routeIs('katalog'))
        <b>Informasi ongkos kirim</b>
        <a href="{{ route('katalog') }}#tarif-ongkir" class="underline">Lihat tarif ongkir</a>
    @endunless

    @if ($waToko !== '')
        <a href="{{ \App\Support\NomorWhatsapp::tautan($waToko) }}" target="_blank" rel="noopener" class="ml-auto font-semibold">
            Kontak: {{ \App\Support\NomorWhatsapp::tampil($waToko) }}
        </a>
    @endif
</footer>
