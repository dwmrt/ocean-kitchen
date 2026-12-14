<?php

namespace App\Http\Controllers;

use App\Services\KatalogService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HomeController extends Controller
{
    /** Beranda: produk, kategori, dan banner PO dari database (sama dengan halaman Katalog). */
    public function index(Request $request, KatalogService $katalog): View
    {
        return view('home', $katalog->data($request->query('kategori', 'Semua')));
    }
}
