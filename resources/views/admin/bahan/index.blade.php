@extends('admin.layout-sementara')

@use('App\Support\Angka')

@section('judul', 'Bahan Baku')

@section('isi')
    <h1>Bahan Baku</h1>

    @if (session('status'))
        <p><strong>{{ session('status') }}</strong></p>
    @endif

    @if ($errors->any())
        <ul>
            @foreach ($errors->all() as $galat)
                <li>{{ $galat }}</li>
            @endforeach
        </ul>
    @endif

    <p>{{ $jumlahEstimasi }} dari {{ $daftar->count() }} bahan masih perkiraan.</p>
    <p><a href="{{ route('admin.bahan.create') }}">+ Tambah bahan</a></p>

    <div class="gulir">
        <table>
            <thead>
                <tr>
                    <th>Nama</th><th>Kemasan</th><th>Harga kemasan</th><th>Harga per satuan</th>
                    <th>Dipakai di</th><th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($daftar as $b)
                    <tr>
                        <td>{{ $b->nama_bahan }}</td>
                        <td>{{ Angka::desimal($b->jumlah, 3) }} {{ $b->satuan }}</td>
                        <td>
                            Rp {{ Angka::desimal($b->harga_bahan, 2) }}
                            @if ($b->harga_estimasi) <em>(Perkiraan)</em> @endif
                        </td>
                        <td>
                            @if ((float) $b->jumlah > 0)
                                Rp {{ Angka::desimal((float) $b->harga_bahan / (float) $b->jumlah, 2) }} / {{ $b->satuan }}
                            @else
                                -
                            @endif
                        </td>
                        <td>{{ $b->dipakai_count }} komposisi</td>
                        <td>
                            <a href="{{ route('admin.bahan.edit', $b->id_bahan) }}">Ubah</a>

                            @if ((int) $b->dipakai_count === 0)
                                <form method="POST" action="{{ route('admin.bahan.destroy', $b->id_bahan) }}" style="display:inline"
                                      onsubmit="return confirm('Hapus bahan ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit">Hapus</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6">Belum ada bahan baku.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <p>Harga per satuan = harga kemasan dibagi jumlah per kemasan. Bahan yang sudah dipakai di komposisi tidak bisa dihapus.</p>
@endsection
