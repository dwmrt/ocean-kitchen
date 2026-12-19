@props(['pesanan', 'jenis' => 'bayar'])

@php
    // Palet dari mockup: peach = proses/aman, kuning = belum dibayar, abu = selesai, merah muda = ditolak/batal
    $peach = 'bg-[#ffd0a0]';
    $kuning = 'bg-[#ffe9a0]';
    $abu = 'bg-[#dddddd]';
    $merah = 'bg-[#ffb5b5]';

    $warnaBayar = [
        'lunas' => $peach,
        'menunggu_verifikasi' => $peach,
        'ditolak' => $merah,
        'belum_dibayar' => $kuning,
    ];
    $warnaPesanan = [
        'baru' => $peach,
        'diproses' => $peach,
        'siap' => $peach,
        'selesai' => $abu,
        'dibatalkan' => $merah,
    ];

    if ($jenis === 'bayar') {
        $kelas = $warnaBayar[$pesanan->status_bayar] ?? $abu;
        $label = \App\Support\StatusPesanan::bayar($pesanan);
    } else {
        $kelas = $warnaPesanan[$pesanan->status_pesanan] ?? $abu;
        $label = \App\Support\StatusPesanan::pesanan($pesanan);
    }
@endphp

<span class="inline-block px-3 py-1 text-xs font-semibold whitespace-nowrap text-[#1a1a1a] {{ $kelas }}">{{ $label }}</span>