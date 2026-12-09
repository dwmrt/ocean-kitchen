<?php

use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\AdminOrderController;
use App\Http\Controllers\Admin\VerifikasiPembayaranController;
use App\Http\Controllers\Admin\UbahStatusController;
use Illuminate\Support\Facades\Route;

Route::prefix('admin')->name('admin.')->group(function () {

    Route::middleware('guest:admin')->group(function () {
        Route::get('login', [AuthController::class, 'showLogin'])->name('login');

        Route::post('login', [AuthController::class, 'login'])
            ->middleware('throttle:5,1')
            ->name('login.submit');
    });

    Route::middleware('auth:admin')->group(function () {
        Route::get('/', fn () => view('admin.dashboard'))->name('dashboard');
        Route::post('logout', [AuthController::class, 'logout'])->name('logout');
        Route::get('pesanan', [AdminOrderController::class, 'getPesananMasuk'])->name('pesanan.index');
        Route::get('pesanan/{pesanan:kode_pesanan}', [AdminOrderController::class, 'getDetailPesanan'])->name('pesanan.show');
        Route::get('pesanan/{pesanan:kode_pesanan}/bukti', [AdminOrderController::class, 'getBuktiBayar'])->name('pesanan.bukti');
        Route::post('pesanan/{pesanan:kode_pesanan}/verifikasi/setuju', [VerifikasiPembayaranController::class, 'setuju'])->name('pesanan.setuju');
        Route::post('pesanan/{pesanan:kode_pesanan}/verifikasi/tolak', [VerifikasiPembayaranController::class, 'tolak'])->name('pesanan.tolak');
        Route::post('pesanan/{pesanan:kode_pesanan}/status', [UbahStatusController::class, 'ubah'])->name('pesanan.status');
    });
});
