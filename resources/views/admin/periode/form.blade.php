@extends('admin.layout-sementara')

@section('judul', $periode->exists ? 'Ubah periode PO' : 'Tambah periode PO')

@section('isi')
    <h1>{{ $periode->exists ? 'Ubah periode PO' : 'Tambah periode PO' }}</h1>

    @if ($errors->any())
        <ul>
            @foreach ($errors->all() as $galat)
                <li>{{ $galat }}</li>
            @endforeach
        </ul>
    @endif

    <form method="POST" action="{{ $periode->exists ? route('admin.periode.update', $periode) : route('admin.periode.store') }}">
        @csrf
        @if ($periode->exists)
            @method('PUT')
        @endif

        <p><label>Nama periode<br>
            <input type="text" name="nama_periode" maxlength="100" required
                   value="{{ old('nama_periode', $periode->nama_periode) }}"></label></p>
        <p><label>Tanggal buka<br>
            <input type="date" name="tanggal_buka" required
                   value="{{ old('tanggal_buka', $periode->tanggal_buka?->toDateString()) }}"></label></p>
        <p><label>Tanggal tutup<br>
            <input type="date" name="tanggal_tutup" required
                   value="{{ old('tanggal_tutup', $periode->tanggal_tutup?->toDateString()) }}"></label></p>
        <p><label>Tanggal terima<br>
            <input type="date" name="tanggal_terima" required
                   value="{{ old('tanggal_terima', $periode->tanggal_terima?->toDateString()) }}"></label></p>
        <p><label>Status<br>
            <select name="status">
                @foreach (['aktif' => 'Aktif', 'ditutup' => 'Ditutup'] as $nilai => $label)
                    <option value="{{ $nilai }}" @selected(old('status', $periode->status) === $nilai)>{{ $label }}</option>
                @endforeach
            </select></label></p>

        <button type="submit">Simpan</button>
        <a href="{{ route('admin.periode.index') }}">Batal</a>
    </form>
@endsection
