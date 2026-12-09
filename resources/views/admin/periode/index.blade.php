@extends('admin.layout-sementara')

@use('App\Models\PeriodePo')

@section('judul', 'Periode PO')

@section('isi')
    <h1>Periode PO</h1>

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

    <p><a href="{{ route('admin.periode.create') }}">+ Tambah periode</a></p>

    <div class="gulir">
        <table>
            <thead>
                <tr>
                    <th>Nama</th><th>Buka</th><th>Tutup</th><th>Terima</th>
                    <th>Status</th><th>Pesanan</th><th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($daftar as $p)
                    <tr>
                        <td>{{ $p->nama_periode }}</td>
                        <td>{{ $p->tanggal_buka->format('d/m/Y') }}</td>
                        <td>{{ $p->tanggal_tutup->format('d/m/Y') }}</td>
                        <td>{{ $p->tanggal_terima->format('d/m/Y') }}</td>
                        <td>
                            @if ($p->status === PeriodePo::STATUS_DITUTUP) Ditutup
                            @elseif ($p->dibuka) Sedang dibuka
                            @elseif (today()->lt($p->tanggal_buka)) Akan dibuka
                            @else Lewat tanggal tutup
                            @endif
                        </td>
                        <td>{{ $p->pesanan_count }}</td>
                        <td>
                            <a href="{{ route('admin.periode.edit', $p) }}">Ubah</a>

                            @if ($p->status === PeriodePo::STATUS_AKTIF)
                                <form method="POST" action="{{ route('admin.periode.tutup', $p) }}" style="display:inline">
                                    @csrf
                                    <button type="submit">Tutup</button>
                                </form>
                            @endif

                            @if ($p->pesanan_count === 0)
                                <form method="POST" action="{{ route('admin.periode.destroy', $p) }}" style="display:inline"
                                      onsubmit="return confirm('Hapus periode ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit">Hapus</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7">Belum ada periode PO.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
