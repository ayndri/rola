<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BarangController;
use App\Http\Controllers\DasborController;
use App\Http\Controllers\KatalogController;
use App\Http\Controllers\KategoriController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\LogSuaraController;
use App\Http\Controllers\MerekController;
use App\Http\Controllers\PenggunaController;
use App\Http\Controllers\PerangkatController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\TransaksiController;
use App\Http\Controllers\UjiSuaraController;
use Illuminate\Support\Facades\Route;

Route::get('/', KatalogController::class)->name('landing');

Route::middleware('guest')->group(function () {
    Route::get('/masuk', [AuthController::class, 'create'])->name('login');
    Route::post('/masuk', [AuthController::class, 'store'])->middleware('throttle:10,1');
});

Route::middleware(['auth', 'aktif'])->group(function () {
    Route::post('/keluar', [AuthController::class, 'destroy'])->name('logout');

    Route::get('/dasbor', DasborController::class)->name('dasbor');

    Route::get('/barang', [BarangController::class, 'index'])->name('barang.index');
    Route::get('/transaksi', [TransaksiController::class, 'index'])->name('transaksi.index');
    Route::get('/transaksi/baru/{jenis}', [TransaksiController::class, 'create'])
        ->whereIn('jenis', ['masuk', 'keluar', 'penyesuaian'])->name('transaksi.create');
    Route::post('/transaksi', [TransaksiController::class, 'store'])->name('transaksi.store');
    Route::get('/transaksi/{transaksi}', [TransaksiController::class, 'show'])->name('transaksi.show');
    Route::get('/laporan', LaporanController::class)->name('laporan');

    Route::middleware('pemilik')->group(function () {
        Route::get('/barang/baru', [BarangController::class, 'create'])->name('barang.create');
        Route::post('/barang', [BarangController::class, 'store'])->name('barang.store');
        Route::get('/barang/{barang}/ubah', [BarangController::class, 'edit'])->name('barang.edit');
        Route::put('/barang/{barang}', [BarangController::class, 'update'])->name('barang.update');
        Route::delete('/barang/{barang}', [BarangController::class, 'destroy'])->name('barang.destroy');

        Route::resource('kategori', KategoriController::class)->only(['index', 'store', 'update', 'destroy'])
            ->parameters(['kategori' => 'kategori']);
        Route::resource('merek', MerekController::class)->only(['index', 'store', 'update', 'destroy'])
            ->parameters(['merek' => 'merek']);
        Route::resource('supplier', SupplierController::class)->except(['show']);

        Route::resource('pengguna', PenggunaController::class)->except(['show', 'destroy'])
            ->parameters(['pengguna' => 'user']);

        Route::get('/perangkat', [PerangkatController::class, 'index'])->name('perangkat.index');
        Route::post('/perangkat', [PerangkatController::class, 'store'])->name('perangkat.store');
        Route::put('/perangkat/{perangkat}', [PerangkatController::class, 'update'])->name('perangkat.update');
        Route::post('/perangkat/{perangkat}/token', [PerangkatController::class, 'token'])->name('perangkat.token');

        Route::get('/log-suara', LogSuaraController::class)->name('log-suara');
        Route::get('/uji-suara', [UjiSuaraController::class, 'index'])->name('uji-suara');
        Route::post('/uji-suara', [UjiSuaraController::class, 'store'])->middleware('throttle:30,1')->name('uji-suara.store');
    });

    // Setelah rute /barang/baru supaya "baru" tidak dianggap id barang.
    Route::get('/barang/{barang}', [BarangController::class, 'show'])->name('barang.show')->withTrashed();
});
