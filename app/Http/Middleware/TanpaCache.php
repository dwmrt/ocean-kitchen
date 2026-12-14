<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Halaman admin (data pelanggan, bukti pembayaran) tidak boleh disimpan di cache browser.
 * Tanpa ini, tombol Back setelah Keluar masih bisa menampilkan halaman admin yang sudah dimuat
 * di komputer bersama. Server tetap menolak pengguna yang tidak login; ini menutup sisi browser.
 */
class TanpaCache
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $response->headers->set('Cache-Control', 'no-store, private');
        $response->headers->set('Pragma', 'no-cache');

        return $response;
    }
}
