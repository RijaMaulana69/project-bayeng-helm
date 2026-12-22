<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes - Bayeng Putra Helm (E-Commerce Store Pickup)
|--------------------------------------------------------------------------
*/

// ============================================================
// PUBLIK (Landing Page & Katalog)
// ============================================================
Route::get('/', [\App\Http\Controllers\HomeController::class, 'index'])->name('home');
Route::get('/beranda', fn() => redirect()->route('home'))->name('pelanggan.beranda');

// Katalog (bisa diakses publik, tapi cart butuh login)
Route::get('katalog', [\App\Http\Controllers\Pelanggan\KatalogController::class, 'index'])->name('katalog');
Route::get('katalog-helm', fn() => redirect()->route('katalog'))->name('pelanggan.katalog');
Route::get('katalog/{helm}', [\App\Http\Controllers\Pelanggan\KatalogController::class, 'show'])->name('katalog.detail');
Route::get('katalog-helm/{helm}', fn($helm) => redirect()->route('katalog.detail', $helm))->name('pelanggan.katalog.detail');

// Short aliases for customer pages
Route::get('cart', fn() => redirect()->route('pelanggan.cart'))->name('cart');
Route::get('checkout', fn() => redirect()->route('pelanggan.checkout'))->name('checkout');

// ============================================================
// AUTH PELANGGAN (Guard: pelanggan)
// ============================================================
Route::prefix('pelanggan')->name('pelanggan.')->group(function () {
    // Guest only
    Route::middleware('guest:pelanggan')->group(function () {
        Route::get('login', [\App\Http\Controllers\Pelanggan\AuthController::class, 'showLogin'])->name('login');
        Route::post('login', [\App\Http\Controllers\Pelanggan\AuthController::class, 'login'])->name('login.post');
        Route::get('register', [\App\Http\Controllers\Pelanggan\AuthController::class, 'showRegister'])->name('register');
        Route::post('register', [\App\Http\Controllers\Pelanggan\AuthController::class, 'register'])->name('register.post');
    });

    // Authenticated pelanggan
    Route::middleware('auth:pelanggan')->group(function () {
        Route::post('logout', [\App\Http\Controllers\Pelanggan\AuthController::class, 'logout'])->name('logout');
        Route::get('profil', [\App\Http\Controllers\Pelanggan\ProfilController::class, 'index'])->name('profil');
        Route::put('profil', [\App\Http\Controllers\Pelanggan\ProfilController::class, 'update'])->name('profil.update');

        // Keranjang & Checkout
        Route::get('cart', [\App\Http\Controllers\Pelanggan\CartController::class, 'index'])->name('cart');
        Route::get('checkout', [\App\Http\Controllers\Pelanggan\CheckoutController::class, 'index'])->name('checkout');
        Route::post('checkout', [\App\Http\Controllers\Pelanggan\CheckoutController::class, 'store'])->name('checkout.store');
        Route::get('checkout/sukses/{pesanan}', [\App\Http\Controllers\Pelanggan\CheckoutController::class, 'sukses'])->name('checkout.sukses');

        // Pesanan
        Route::get('pesanan', [\App\Http\Controllers\Pelanggan\PesananController::class, 'index'])->name('pesanan');
        Route::get('pesanan/{pesanan}', [\App\Http\Controllers\Pelanggan\PesananController::class, 'show'])->name('pesanan.show');
        Route::get('pesanan/{pesanan}/detail', [\App\Http\Controllers\Pelanggan\PesananController::class, 'show'])->name('pesanan.detail');
        Route::post('pesanan/{pesanan}/upload-bukti', [\App\Http\Controllers\Pelanggan\PesananController::class, 'uploadBukti'])->name('pesanan.upload-bukti');
        Route::post('pesanan/{pesanan}/batal', [\App\Http\Controllers\Pelanggan\PesananController::class, 'cancel'])->name('pesanan.cancel');
    });
});

// ============================================================
// AUTH ADMIN (Guard: web) - Owner & Karyawan
// ============================================================
Route::prefix('admin')->name('admin.')->group(function () {
    // Guest only
    Route::middleware('guest:web')->group(function () {
        Route::get('login', [\App\Http\Controllers\Admin\AuthController::class, 'showLogin'])->name('login');
        Route::post('login', [\App\Http\Controllers\Admin\AuthController::class, 'login'])->name('login.post');
    });

    // Authenticated admin (owner + karyawan)
    Route::middleware('auth:web')->group(function () {
        Route::post('logout', [\App\Http\Controllers\Admin\AuthController::class, 'logout'])->name('logout');
        Route::get('dashboard', [\App\Http\Controllers\Admin\DashboardController::class, 'index'])->name('dashboard');

        // Profil admin
        Route::get('profil', [\App\Http\Controllers\Admin\ProfilController::class, 'index'])->name('profil');
        Route::put('profil', [\App\Http\Controllers\Admin\ProfilController::class, 'update'])->name('profil.update');

        // ============================================================
        // KARYAWAN ONLY (Operasional Harian Gerai)
        // ============================================================
        Route::middleware('role:karyawan')->group(function () {
            // Cek & Restok Stok Rak (Khusus Karyawan)
            Route::resource('stok', \App\Http\Controllers\Admin\StokController::class)->only(['index', 'store']);

            // Manajemen Pesanan Online & Kasir Gerai
            Route::get('pesanan', [\App\Http\Controllers\Admin\PesananController::class, 'index'])->name('pesanan.index');
            Route::get('pesanan/{pesanan}', [\App\Http\Controllers\Admin\PesananController::class, 'show'])->name('pesanan.show');
            Route::put('pesanan/{pesanan}/status', [\App\Http\Controllers\Admin\PesananController::class, 'updateStatus'])->name('pesanan.update-status');

            // Riwayat & Buku Kasir Karyawan (Hari ini & Bulan ini)
            Route::get('riwayat-kasir', [\App\Http\Controllers\Admin\KaryawanRiwayatController::class, 'index'])->name('karyawan.riwayat');

            // Chat Pelanggan (Khusus Karyawan Gerai)
            Route::get('chat', fn () => view('admin.chat.index'))->name('chat.index');
            Route::get('chat-redirect', fn () => redirect()->route('admin.chat.index'))->name('chat');

            // Validasi Pickup (kasir scan/input kode)
            Route::get('pickup', [\App\Http\Controllers\Admin\PickupController::class, 'index'])->name('pickup.index');
            Route::match(['get', 'post'], 'pickup/validasi', [\App\Http\Controllers\Admin\PickupController::class, 'validasi'])->name('pickup.validasi');
            Route::post('pickup/{pesanan}/serahkan', [\App\Http\Controllers\Admin\PickupController::class, 'serahkan'])->name('pickup.serahkan');
        });

        // ============================================================
        // OWNER ONLY
        // ============================================================
        Route::middleware('role:owner')->group(function () {
            // Manajemen Produk, Harga Jual & HPP (Owner Only)
            Route::resource('produk', \App\Http\Controllers\Admin\ProdukController::class)->except(['show']);

            // Master Atribut & Taksonomi Produk (Owner Only)
            Route::get('atribut', [\App\Http\Controllers\Admin\AtributController::class, 'index'])->name('atribut.index');
            Route::resource('merk', \App\Http\Controllers\Admin\MerkController::class)->except(['show']);
            Route::resource('kategori', \App\Http\Controllers\Admin\KategoriController::class)->except(['show']);
            Route::resource('warna', \App\Http\Controllers\Admin\WarnaController::class)->except(['show', 'create', 'edit']);
            Route::put('warna/{warna}', [\App\Http\Controllers\Admin\WarnaController::class, 'update'])->name('warna.update');

            // FITUR OWNER 1: Monitoring & Transaksi Karyawan
            Route::get('transaksi-karyawan', [\App\Http\Controllers\Admin\OwnerTransaksiController::class, 'index'])->name('owner.transaksi-karyawan.index');
            Route::get('transaksi-karyawan/{pesanan}', [\App\Http\Controllers\Admin\OwnerTransaksiController::class, 'show'])->name('owner.transaksi-karyawan.show');

            // FITUR OWNER 2: Riwayat & Log Barang Masuk
            Route::get('barang-masuk', [\App\Http\Controllers\Admin\OwnerBarangMasukController::class, 'index'])->name('owner.barang-masuk.index');

            // User / Karyawan (supports both admin.user.* and admin.owner.user.*)
            Route::resource('user', \App\Http\Controllers\Admin\UserController::class)->except(['show']);

            // Laporan
            Route::get('laporan-penjualan', [\App\Http\Controllers\Admin\LaporanController::class, 'penjualan'])->name('laporan.penjualan');
            Route::get('laporan-penjualan/preview-pdf', [\App\Http\Controllers\Admin\LaporanController::class, 'previewPdf'])->name('laporan.preview-pdf');
            Route::get('laporan-penjualan/export-pdf', [\App\Http\Controllers\Admin\LaporanController::class, 'exportPdf'])->name('laporan.export-pdf');

            // Activity Log
            Route::get('activity-log', [\App\Http\Controllers\Admin\ActivityLogController::class, 'index'])->name('activity-log.index');
            Route::get('activity-log-alias', fn() => redirect()->route('admin.activity-log.index'))->name('activity-log');

            // Pengaturan Toko
            Route::get('pengaturan', [\App\Http\Controllers\Admin\PengaturanController::class, 'index'])->name('pengaturan');
            Route::get('pengaturan-index', fn() => redirect()->route('admin.pengaturan'))->name('pengaturan.index');
            Route::put('pengaturan', [\App\Http\Controllers\Admin\PengaturanController::class, 'update'])->name('pengaturan.update');

            // Owner prefix aliases to ensure complete compatibility
            Route::prefix('owner')->name('owner.')->group(function () {
                Route::get('transaksi-karyawan', fn() => redirect()->route('admin.owner.transaksi-karyawan.index'))->name('transaksi-karyawan');
                Route::get('barang-masuk', fn() => redirect()->route('admin.owner.barang-masuk.index'))->name('barang-masuk');
                Route::get('user', fn() => redirect()->route('admin.user.index'))->name('user.index');
                Route::get('laporan-penjualan', fn() => redirect()->route('admin.laporan.penjualan'))->name('laporan.penjualan');
                Route::get('activity-log', fn() => redirect()->route('admin.activity-log.index'))->name('activity-log');
                Route::get('pengaturan', fn() => redirect()->route('admin.pengaturan'))->name('pengaturan');
            });
        });
    });
});
