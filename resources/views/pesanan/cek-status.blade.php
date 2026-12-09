@extends('layouts.app')
@section('title', 'Cek Status Pesanan - Ocean Kitchen')

@section('content')
    <h1 class="text-[30px] font-bold mb-2">Cek Status Pesanan</h1>
    <p class="text-muted mb-5">Masukkan kode pesanan yang kamu terima setelah memesan.</p>

    <form method="POST" action="{{ route('pesanan.cari') }}" class="border border-brand bg-card p-6 max-w-[520px]">
        @csrf
        <label for="kode" class="block font-semibold">Kode pesanan</label>
        <input id="kode" name="kode" type="text" value="{{ old('kode') }}" placeholder="Contoh: OK-7K2M9QXA"
            maxlength="20" autocomplete="off" autocapitalize="characters" required
            class="w-full border border-sand bg-white px-3 py-2.5 mt-1 uppercase">

        @error('kode')
            <p class="text-[#c33] text-sm mt-2">{{ $message }}</p>
        @enderror

        <button type="submit" class="btn w-full py-3.5 mt-4">Cek status</button>
        <p class="text-muted text-xs mt-3">
            Kode ada di halaman setelah pesanan dikirim. Halaman status tidak menampilkan nama, nomor HP, atau alamat.
        </p>
    </form>
@endsection