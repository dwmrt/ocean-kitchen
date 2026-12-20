<?php

use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\AdminOrderController;
use App\Http\Controllers\Admin\VerifikasiPembayaranController;
use App\Http\Controllers\Admin\UbahStatusController;
use App\Http\Controllers\Admin\AdminPeriodePoController;
use App\Http\Controllers\Admin\AdminProdukController;
use App\Http\Controllers\Admin\AdminBahanBakuController;
use App\Http\Controllers\Admin\AdminKomposisiController;
use App\Http\Controllers\Admin\AdminHppController;
use App\Http\Controllers\Admin\AdminLaporanController;
use App\Http\Middleware\TanpaCache;
use Illuminate\Support\Facades\Route;

Route::prefix('admin')->name('admin.')->group(function () {

    Route::middleware('guest:admin')->group(function () {
        Route::get('login', [AuthController::class, 'showLogin'])->name('login');

        Route::post('login', [AuthController::class, 'login'])
            ->middleware('throttle:5,1,login')
            ->name('login.submit');
    });

    Route::middleware([TanpaCache::class, 'auth:admin'])->group(function () {
        Route::get('/', fn () => view('admin.dashboard'))->name('dashboard');
        Route::post('logout', [AuthController::class, 'logout'])->name('logout');
        Route::get('pesanan', [AdminOrderController::class, 'getPesananMasuk'])->name('pesanan.index');
        Route::get('pesanan/{pesanan:kode_pesanan}', [AdminOrderController::class, 'getDetailPesanan'])->name('pesanan.show');
        Route::get('pesanan/{pesanan:kode_pesanan}/bukti', [AdminOrderController::class, 'getBuktiBayar'])->name('pesanan.bukti');
        Route::post('pesanan/{pesanan:kode_pesanan}/verifikasi/setuju', [VerifikasiPembayaranController::class, 'setuju'])->name('pesanan.setuju');
        Route::post('pesanan/{pesanan:kode_pesanan}/verifikasi/tolak', [VerifikasiPembayaranController::class, 'tolak'])->name('pesanan.tolak');
        Route::post('pesanan/{pesanan:kode_pesanan}/status', [UbahStatusController::class, 'ubah'])->name('pesanan.status');
        Route::controller(AdminPeriodePoController::class)->prefix('periode-po')->name('periode.')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('buat', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::get('{periode}/ubah', 'edit')->name('edit');
            Route::put('{periode}', 'update')->name('update');
            Route::post('{periode}/tutup', 'tutup')->name('tutup');
            Route::delete('{periode}', 'destroy')->name('destroy');
        });
        Route::controller(AdminProdukController::class)->prefix('produk')->name('produk.')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('buat', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::get('{produk}/ubah', 'edit')->name('edit');
            Route::put('{produk}', 'update')->name('update');
        });
        Route::controller(AdminBahanBakuController::class)->prefix('bahan-baku')->name('bahan.')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('buat', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::get('{bahan:id_bahan}/ubah', 'edit')->name('edit');
            Route::put('{bahan:id_bahan}', 'update')->name('update');
            Route::delete('{bahan:id_bahan}', 'destroy')->name('destroy');
        });
        Route::controller(AdminKomposisiController::class)->prefix('produk/{produk}/komposisi')->name('komposisi.')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('/', 'store')->name('store');
            Route::put('{komposisi}', 'update')->whereNumber('komposisi')->name('update');
            Route::delete('{komposisi}', 'destroy')->whereNumber('komposisi')->name('destroy');
        });
        Route::get('laporan', [AdminLaporanController::class, 'index'])->name('laporan.index');
        Route::controller(AdminHppController::class)->prefix('hpp')->name('hpp.')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('{produk}', 'show')->name('show');
            Route::post('{produk}/hitung', 'hitung')->name('hitung');
        });
    });
});
