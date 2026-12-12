<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\OwnerController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\ShopController;
use App\Http\Controllers\StaffController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Rute publik
|--------------------------------------------------------------------------
*/
Route::get('/', [ShopController::class, 'index'])->name('shops.index');
Route::get('/toko/{slug}', [ShopController::class, 'show'])->name('shops.show');

// Pratinjau tampilan (tetap dapat diakses bila dibutuhkan untuk cek layout)
Route::get('/pratinjau/keranjang', [PageController::class, 'cart'])->name('preview.cart');
Route::get('/pratinjau/checkout', [PageController::class, 'checkout'])->name('preview.checkout');
Route::get('/peta', [PageController::class, 'sitemap'])->name('dev.sitemap');

// Halaman autentikasi tamu
Route::middleware('guest')->group(function () {
    Route::get('/masuk', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/masuk', [AuthController::class, 'login'])->name('login.attempt');
    Route::get('/daftar', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/daftar', [AuthController::class, 'register'])->name('register.store');
});

/*
|--------------------------------------------------------------------------
| Rute terautentikasi (semua pengguna yang sudah login)
|--------------------------------------------------------------------------
| 'role' tanpa argumen hanya memeriksa is_active, sehingga akun yang
| dinonaktifkan tidak bisa memakai sesi lama.
*/
Route::middleware(['auth', 'role'])->group(function () {
    Route::post('/keluar', [AuthController::class, 'logout'])->name('logout');

    // Pelanggan: keranjang, checkout, pesanan, dan riwayat
    Route::get('/keranjang', [CartController::class, 'index'])->name('cart.index');
    Route::post('/keranjang/item', [CartController::class, 'addItem'])->name('cart.items.store');
    Route::patch('/keranjang/item/{cartItem}', [CartController::class, 'updateItem'])->name('cart.items.update');
    Route::delete('/keranjang/item/{cartItem}', [CartController::class, 'removeItem'])->name('cart.items.destroy');
    Route::post('/keranjang/ganti-toko', [CartController::class, 'switchShop'])->name('cart.switch-shop');

    Route::get('/checkout', [CheckoutController::class, 'index'])->name('checkout.index');
    Route::post('/checkout', [CheckoutController::class, 'store'])->name('checkout.store');

    Route::get('/pesanan', [OrderController::class, 'show'])->name('orders.show');
    Route::get('/pesanan/struk', [OrderController::class, 'receipt'])->name('orders.receipt');
    Route::get('/riwayat', [OrderController::class, 'history'])->name('orders.history');

    Route::post('/pesanan/{order}/bayar', [OrderController::class, 'pay'])->name('orders.pay');
    Route::post('/pesanan/{order}/batal', [OrderController::class, 'cancel'])->name('orders.cancel');

    // Pembaruan status & pembayaran pesanan (peran owner/staff sesuai alur kedai)
    Route::middleware('role:owner,staff')->group(function () {
        Route::patch('/pesanan/{order}/status', [OwnerController::class, 'updateOrderStatus'])->name('orders.status');
        Route::patch('/pesanan/{order}/pembayaran', [OwnerController::class, 'confirmPayment'])->name('orders.payment');
    });
});

/*
|--------------------------------------------------------------------------
| Panel pemilik kedai (owner)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'role:owner'])
    ->prefix('owner')
    ->name('owner.')
    ->group(function () {
        Route::get('/', [OwnerController::class, 'dashboard'])->name('dashboard');
        Route::get('/pesanan', [OwnerController::class, 'orders'])->name('orders');

        Route::get('/menu', [OwnerController::class, 'menu'])->name('menu');
        Route::post('/menu', [OwnerController::class, 'storeMenu'])->name('menu.store');
        Route::put('/menu/{menu}', [OwnerController::class, 'updateMenu'])->name('menu.update');
        Route::post('/menu/{menu}/stok', [OwnerController::class, 'restockMenu'])->name('menu.restock');
        Route::patch('/menu/{menu}/arsip', [OwnerController::class, 'archiveMenu'])->name('menu.archive');

        Route::get('/kategori', [OwnerController::class, 'categories'])->name('categories');
        Route::post('/kategori', [OwnerController::class, 'storeCategory'])->name('categories.store');
        Route::put('/kategori/{category}', [OwnerController::class, 'updateCategory'])->name('categories.update');

        Route::get('/toko', [OwnerController::class, 'shop'])->name('shop');
        Route::get('/toko/ajukan', [OwnerController::class, 'createShop'])->name('shop.create');
        Route::post('/toko', [OwnerController::class, 'storeShop'])->name('shop.store');
        Route::put('/toko', [OwnerController::class, 'updateShop'])->name('shop.update');
        Route::put('/toko/penerimaan', [OwnerController::class, 'updateAcceptance'])->name('shop.acceptance');

        Route::get('/staf', [OwnerController::class, 'staff'])->name('staff');
        Route::post('/staf', [OwnerController::class, 'assignStaff'])->name('staff.assign');
        Route::delete('/staf/{user}', [OwnerController::class, 'removeStaff'])->name('staff.remove');

        Route::get('/laporan', [OwnerController::class, 'reports'])->name('reports');
    });

/*
|--------------------------------------------------------------------------
| Panel staf (barista & kasir)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'role:staff,owner'])->group(function () {
    Route::get('/staf', [StaffController::class, 'queue'])->name('staff.queue');
    Route::get('/staf/riwayat', [StaffController::class, 'history'])->name('staff.history');
    Route::get('/kasir', [StaffController::class, 'pos'])->name('staff.pos');
    Route::post('/kasir', [StaffController::class, 'storePos'])->name('pos.store');
});

/*
|--------------------------------------------------------------------------
| Panel admin platform
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'role:admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/', [AdminController::class, 'dashboard'])->name('dashboard');
        Route::get('/toko', [AdminController::class, 'shops'])->name('shops');
        Route::patch('/toko/{coffeeShop}', [AdminController::class, 'updateShopStatus'])->name('shops.status');
        Route::get('/pengguna', [AdminController::class, 'users'])->name('users');
        Route::post('/pengguna', [AdminController::class, 'storeUser'])->name('users.store');
        Route::patch('/pengguna/{user}', [AdminController::class, 'updateUserStatus'])->name('users.status');
    });
