<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex">
    <title>@yield('judul', 'Admin') - Ocean Kitchen Admin</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Figtree:wght@400;500;600;700&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body class="min-h-screen bg-[#fff1e8] text-[#1a1a1a]">
@php
    // Alamat memakai url() supaya tidak bergantung pada nama route
    $menu = [
        ['url' => '/admin',            'cocok' => 'admin',            'label' => 'Dashboard'],
        ['url' => '/admin/pesanan',    'cocok' => 'admin/pesanan*',   'label' => 'Pesanan'],
        ['url' => '/admin/periode-po', 'cocok' => 'admin/periode-po*','label' => 'Periode PO'],
        ['url' => '/admin/produk',     'cocok' => 'admin/produk*',    'label' => 'Produk'],
        ['url' => '/admin/bahan-baku', 'cocok' => 'admin/bahan-baku*','label' => 'Bahan Baku'],
        ['url' => '/admin/hpp',        'cocok' => 'admin/hpp*',       'label' => 'HPP'],
        ['url' => '/admin/laporan',    'cocok' => 'admin/laporan*',   'label' => 'Laporan'],
    ];
@endphp

<div class="md:flex min-h-screen">
    {{-- Sidebar (di HP menjadi bilah atas) --}}
    <aside class="bg-[#262626] text-white md:w-[230px] md:min-h-screen md:sticky md:top-0 md:self-start p-4 md:p-5">
        <div class="flex items-center justify-between md:block">
            <a href="{{ url('/admin') }}" class="text-[20px] font-bold tracking-wide font-serif">OCEAN KITCHEN</a>
            <p class="text-xs opacity-80 md:mt-1">Panel admin</p>
        </div>

        <nav class="flex flex-wrap md:flex-col gap-1 mt-3 md:mt-6">
            @foreach ($menu as $m)
                <a href="{{ url($m['url']) }}"
                   class="px-3 py-2 text-sm font-semibold {{ request()->is($m['cocok']) ? 'bg-[#955d3c] text-white' : 'text-white hover:bg-white/10' }}">
                    {{ $m['label'] }}
                </a>
            @endforeach
        </nav>

        <div class="mt-3 md:mt-8 md:border-t md:border-white/30 md:pt-4 text-sm">
            <p class="opacity-80 mb-2">{{ auth('admin')->user()?->nama }}</p>
            <form method="POST" action="{{ route('admin.logout') }}">
                @csrf
                <button type="submit" class="border border-white px-3 py-1.5 text-sm hover:bg-white hover:text-[#262626]">Keluar</button>
            </form>
        </div>
    </aside>

    {{-- Isi halaman --}}
    <main class="flex-1 min-w-0 p-5 md:p-8">
        @foreach (['status', 'sukses', 'berhasil'] as $kunci)
            @if (session($kunci))
                <div class="bg-[#dcfce7] border border-[#166534] text-[#166534] px-4 py-3 mb-4">{{ session($kunci) }}</div>
            @endif
        @endforeach
        @if (session('galat'))
            <div class="bg-[#fbe3e3] border border-[#c33] text-[#c33] px-4 py-3 mb-4">{{ session('galat') }}</div>
        @endif
        @if ($errors->any())
            <div class="bg-[#fbe3e3] border border-[#c33] text-[#c33] px-4 py-3 mb-4">
                @foreach ($errors->all() as $pesan)
                    <p>{{ $pesan }}</p>
                @endforeach
            </div>
        @endif

        @hasSection('tanpa-gaya-otomatis')
            {{-- View yang sudah dirapikan manual (memakai kelas Tailwind sendiri) --}}
            <div>@yield('isi')</div>
        @else
            {{-- View polos dari BE: elemen HTML biasa diberi tema otomatis --}}
            <div class="[&_h1]:text-[28px] [&_h1]:font-bold [&_h1]:mb-4 [&_h1]:font-serif
                        [&_h2]:text-[20px] [&_h2]:font-bold [&_h2]:mt-6 [&_h2]:mb-3
                        [&_h3]:text-[17px] [&_h3]:font-bold [&_h3]:mt-4 [&_h3]:mb-2
                        [&_p]:mb-2 [&_a]:text-[#955d3c] [&_a]:underline [&_img]:max-w-full
                        [&_table]:w-full [&_table]:text-left [&_table]:text-sm [&_table]:bg-[#fff8f3] [&_table]:border [&_table]:border-[#955d3c] [&_table]:mb-4
                        [&_th]:px-3 [&_th]:py-2.5 [&_th]:bg-[#efdbce] [&_th]:font-semibold
                        [&_td]:px-3 [&_td]:py-2.5 [&_td]:border-t [&_td]:border-[#decbbe]
                        [&_input:not([type=checkbox])]:border [&_input:not([type=checkbox])]:border-[#decbbe] [&_input:not([type=checkbox])]:bg-white [&_input:not([type=checkbox])]:px-3 [&_input:not([type=checkbox])]:py-2
                        [&_select]:border [&_select]:border-[#decbbe] [&_select]:bg-white [&_select]:px-3 [&_select]:py-2
                        [&_textarea]:border [&_textarea]:border-[#decbbe] [&_textarea]:bg-white [&_textarea]:px-3 [&_textarea]:py-2 [&_textarea]:w-full
                        [&_button]:bg-[#955d3c] [&_button]:text-white [&_button]:px-4 [&_button]:py-2 [&_button]:font-semibold [&_button]:cursor-pointer
                        [&_.filter]:flex [&_.filter]:flex-wrap [&_.filter]:gap-3 [&_.filter]:items-center [&_.filter]:mb-4
                        [&_.gulir]:overflow-x-auto">
                @yield('isi')
            </div>
        @endif
    </main>
</div>
@stack('scripts')
</body>
</html>