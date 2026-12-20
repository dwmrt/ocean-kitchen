@use('App\Services\VerifikasiPembayaranService')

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
