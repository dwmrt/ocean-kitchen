@use('App\Services\VerifikasiPembayaranService')

{{-- Bagian sementara dari Backend: pesan hasil aksi dan form verifikasi pembayaran. --}}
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

@if (VerifikasiPembayaranService::alasanTidakBisa($pesanan) === null)
    <h3>Verifikasi pembayaran</h3>

    <form method="POST" action="{{ route('admin.pesanan.setuju', $pesanan->kode_pesanan) }}">
        @csrf
        <button type="submit">Setujui (tandai lunas)</button>
    </form>

    <form method="POST" action="{{ route('admin.pesanan.tolak', $pesanan->kode_pesanan) }}">
        @csrf
        <label>Alasan menolak
            <input type="text" name="alasan_tolak" value="{{ old('alasan_tolak') }}" maxlength="255" required>
        </label>
        <button type="submit">Tolak bukti</button>
    </form>
@endif
