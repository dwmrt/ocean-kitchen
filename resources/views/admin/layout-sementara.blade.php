<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('judul') | Admin {{ config('app.name') }}</title>
    <style>
        body { font-family: system-ui, sans-serif; margin: 1.5rem; color: #1c1917; }
        nav { display: flex; gap: 1rem; align-items: center; margin-bottom: 1.5rem; }
        table { border-collapse: collapse; width: 100%; }
        th, td { border: 1px solid #d6d3d1; padding: .4rem .6rem; text-align: left; }
        .filter { display: flex; flex-wrap: wrap; gap: .5rem; margin-bottom: 1rem; }
        button { padding: .4rem .9rem; border: 0; border-radius: 8px; background: #1c1917; color: #fff; cursor: pointer; }
        .gulir { overflow-x: auto; }
    </style>
</head>
<body>
    {{-- Kerangka sementara dari Backend. Frontend akan menggantinya dengan layout admin asli. --}}
    <nav>
        <a href="{{ route('admin.dashboard') }}">Dashboard</a>
        <a href="{{ route('admin.pesanan.index') }}">Kelola Pesanan</a>
        <a href="{{ route('admin.periode.index') }}">Periode PO</a>
        <a href="{{ route('admin.produk.index') }}">Produk</a>
        <a href="{{ route('admin.bahan.index') }}">Bahan Baku</a>
        <a href="{{ route('admin.laporan.index') }}">Laporan</a>
        <a href="{{ route('admin.hpp.index') }}">HPP</a>
        <form method="POST" action="{{ route('admin.logout') }}">
            @csrf
            <button type="submit">Keluar</button>
        </form>
    </nav>

    @yield('isi')
</body>
</html>
