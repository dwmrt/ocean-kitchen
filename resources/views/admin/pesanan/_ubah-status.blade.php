@use('App\Http\Controllers\Admin\AdminOrderController')
@use('App\Models\Pesanan')
@use('App\Services\UbahStatusPesananService')

{{-- Bagian sementara dari Backend: form ubah status. Pesan hasil aksi tampil lewat _verifikasi. --}}
@php
    $pilihan = UbahStatusPesananService::pilihan($pesanan);
    $halangan = $pesanan->status_pesanan === Pesanan::PESANAN_BARU
        ? UbahStatusPesananService::alasanTidakBisa($pesanan, Pesanan::PESANAN_DIPROSES)
        : null;
@endphp

@if ($pilihan === [])
    <p>Status akhir: pesanan ini tidak dapat diubah lagi.</p>
@else
    <form method="POST" action="{{ route('admin.pesanan.status', $pesanan->kode_pesanan) }}">
        @csrf
        <label>Ubah status menjadi
            <select name="status_pesanan">
                @foreach ($pilihan as $tujuan)
                    <option value="{{ $tujuan }}" @selected(old('status_pesanan') === $tujuan)>{{ AdminOrderController::OPSI_PESANAN[$tujuan] }}</option>
                @endforeach
            </select>
        </label>
        <label>Alasan (wajib jika dibatalkan)
            <input type="text" name="alasan_batal" value="{{ old('alasan_batal') }}" maxlength="255">
        </label>
        <button type="submit">Simpan status</button>
    </form>
@endif

@if ($halangan)
    <p>{{ $halangan }}</p>
@endif
