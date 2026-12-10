@extends('admin.layout-sementara')

@section('judul', $bahan->exists ? 'Ubah bahan baku' : 'Tambah bahan baku')

@section('isi')
    <h1>{{ $bahan->exists ? 'Ubah bahan baku' : 'Tambah bahan baku' }}</h1>

    @if ($errors->any())
        <ul>
            @foreach ($errors->all() as $galat)
                <li>{{ $galat }}</li>
            @endforeach
        </ul>
    @endif

    <form method="POST"
          action="{{ $bahan->exists ? route('admin.bahan.update', $bahan->id_bahan) : route('admin.bahan.store') }}">
        @csrf
        @if ($bahan->exists)
            @method('PUT')
        @endif

        <p><label>Nama bahan<br>
            <input type="text" name="nama_bahan" maxlength="255" required value="{{ old('nama_bahan', $bahan->nama_bahan) }}"></label></p>

        <p><label>Satuan (gram, ml, butir, ...)<br>
            <input type="text" name="satuan" list="daftar-satuan" maxlength="20" required value="{{ old('satuan', $bahan->satuan) }}"></label>
            <datalist id="daftar-satuan">
                @foreach ($daftarSatuan as $s)
                    <option value="{{ $s }}">
                @endforeach
            </datalist></p>

        <p><label>Jumlah per kemasan (contoh: 1000)<br>
            <input type="number" name="jumlah" min="0" step="any" required
                   value="{{ old('jumlah', $bahan->exists ? (float) $bahan->jumlah : '') }}"></label></p>

        <p><label>Harga kemasan (Rp, contoh: 14000)<br>
            <input type="number" name="harga_bahan" min="0" step="any" required
                   value="{{ old('harga_bahan', $bahan->exists ? (float) $bahan->harga_bahan : '') }}"></label></p>

        <p><label>
            <input type="checkbox" name="harga_estimasi" value="1" @checked(old('harga_estimasi', $bahan->harga_estimasi))>
            Harga atau ukuran kemasan masih perkiraan (HPP akan diberi peringatan)</label></p>

        <button type="submit">Simpan</button>
        <a href="{{ route('admin.bahan.index') }}">Batal</a>
    </form>
@endsection
