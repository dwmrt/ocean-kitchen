@extends('admin.layout-sementara')

@section('judul', $produk->exists ? 'Ubah produk' : 'Tambah produk')

@section('isi')
    <h1>{{ $produk->exists ? 'Ubah produk' : 'Tambah produk' }}</h1>

    @if ($errors->any())
        <ul>
            @foreach ($errors->all() as $galat)
                <li>{{ $galat }}</li>
            @endforeach
        </ul>
    @endif

    <form method="POST" enctype="multipart/form-data"
          action="{{ $produk->exists ? route('admin.produk.update', $produk) : route('admin.produk.store') }}">
        @csrf
        @if ($produk->exists)
            @method('PUT')
        @endif

        <p><label>Nama produk<br>
            <input type="text" name="nama_produk" maxlength="255" required value="{{ old('nama_produk', $produk->nama_produk) }}"></label></p>

        <p><label>Kategori<br>
            <input type="text" name="kategori" list="daftar-kategori" maxlength="50" required value="{{ old('kategori', $produk->kategori) }}"></label>
            <datalist id="daftar-kategori">
                @foreach ($daftarKategori as $k)
                    <option value="{{ $k }}">
                @endforeach
            </datalist></p>

        <p><label>Deskripsi<br>
            <textarea name="deskripsi" rows="3" maxlength="2000">{{ old('deskripsi', $produk->deskripsi) }}</textarea></label></p>

        <p><label>Harga jual (Rp, angka bulat)<br>
            <input type="number" name="harga_jual" min="1" step="1" required
                   value="{{ old('harga_jual', $produk->exists ? (int) $produk->harga_jual : '') }}"></label></p>

        <p><label>Satuan (Pcs, Loyang, Toples, ...)<br>
            <input type="text" name="satuan" maxlength="20" required value="{{ old('satuan', $produk->satuan) }}"></label></p>

        <p><label>Ukuran atau isi (opsional)<br>
            <input type="text" name="ukuran" maxlength="50" value="{{ old('ukuran', $produk->ukuran) }}"></label></p>

        <p><label>Minimal order<br>
            <input type="number" name="min_order" min="1" step="1" required value="{{ old('min_order', $produk->min_order) }}"></label></p>

        <p><label>Lama pengerjaan (opsional)<br>
            <input type="text" name="lama_pengerjaan" maxlength="30" value="{{ old('lama_pengerjaan', $produk->lama_pengerjaan) }}"></label></p>

        <p><label>Daya tahan (opsional)<br>
            <input type="text" name="daya_tahan" maxlength="60" value="{{ old('daya_tahan', $produk->daya_tahan) }}"></label></p>

        <p><label>Foto (JPG, PNG, atau WebP, maksimal 2 MB)<br>
            @if ($produk->foto_url)
                <img src="{{ $produk->foto_url }}" alt="Foto saat ini" width="120"><br>
                <small>Kosongkan kalau tidak ingin mengganti foto.</small><br>
            @endif
            <input type="file" name="foto" accept="image/jpeg,image/png,image/webp"></label></p>

        <p><label>Status<br>
            <select name="status">
                @foreach (['aktif' => 'Aktif', 'nonaktif' => 'Nonaktif'] as $nilai => $label)
                    <option value="{{ $nilai }}" @selected(old('status', $produk->status) === $nilai)>{{ $label }}</option>
                @endforeach
            </select></label></p>

        <button type="submit">Simpan</button>
        <a href="{{ route('admin.produk.index') }}">Batal</a>
    </form>
@endsection
