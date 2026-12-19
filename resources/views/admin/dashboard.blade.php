@extends('admin.layout-sementara')

@section('judul', 'Dashboard')

{{-- Halaman sementara dari Backend. Frontend akan menggantinya dengan dashboard asli. --}}
@section('isi')
    <h1>Dashboard Admin</h1>
    <p>Halo, {{ auth('admin')->user()->nama }}.</p>
    <p>Pilih menu di atas untuk mengelola pesanan, periode PO, produk, bahan baku, HPP, dan laporan.</p>
@endsection
