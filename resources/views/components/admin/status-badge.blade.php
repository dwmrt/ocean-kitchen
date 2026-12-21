@props(['pesanan', 'jenis' => 'bayar'])

@php
    $hijau  = 'bg-[#dcfce7] text-[#166534]';
    $peach  = 'bg-[#ffd0a0] text-[#1a1a1a]';
    $kuning = 'bg-[#ffe9a0] text-[#1a1a1a]';
    $abu    = 'bg-[#dddddd] text-[#1a1a1a]';
    $merah  = 'bg-[#ffb5b5] text-[#1a1a1a]';

    $warnaBayar = [
        'lunas' => $hijau,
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

<span class="inline-block px-3 py-1 text-xs font-semibold whitespace-nowrap {{ $kelas }}">{{ $label }}</span>