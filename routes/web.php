<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\PopupController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\KontakController;
use App\Http\Controllers\ProdukController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\CustomerCartController;
use App\Http\Controllers\CustomerOrderController;
use App\Http\Controllers\Admin\OrderController as AdminOrderController;
use App\Http\Controllers\Admin\ProdukOptionController;
use App\Http\Controllers\Admin\ShippingSettingController;
use App\Http\Controllers\Admin\StockMovementController;
use App\Http\Controllers\Admin\StockOpnameController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\KategoriController;
use App\Http\Controllers\AdminUserController;


Route::get('/', [HomeController::class, 'index'])->name('home');

Route::get('/profile', [ProfileController::class, 'show'])->name('profile');
// Route::get('/profile', function () {
//     return view('profile');
// })->name('profile');

Route::get('/kontak', [KontakController::class, 'show'])->name('kontak');
// Route::get('/kontak', function () {
//     return view('kontak');
// })->name('kontak');

Route::get('/produk/{produk}', [ProdukController::class, 'show'])->name('detail');

Route::get('/produk', [ProdukController::class, 'katalog'])->name('produk');

// Keranjang Pelanggan (Bisa diakses guest & user login)
Route::get('/keranjang', [CustomerCartController::class, 'index'])->name('customer.cart.index');
Route::post('/keranjang/tambah', [CustomerCartController::class, 'add'])
    ->middleware('throttle:20,1')
    ->name('customer.cart.add');
Route::post('/keranjang/hapus-terpilih', [CustomerCartController::class, 'removeSelected'])->name('customer.cart.removeSelected');
Route::post('/keranjang/checkout-terpilih', [CustomerCartController::class, 'proceedToCheckout'])->name('customer.cart.checkoutSelected');
Route::patch('/keranjang/{key}', [CustomerCartController::class, 'update'])->name('customer.cart.update');
Route::put('/keranjang/{key}/edit', [CustomerCartController::class, 'editItem'])
    ->middleware('throttle:20,1')
    ->name('customer.cart.edit');
Route::delete('/keranjang/{key}', [CustomerCartController::class, 'remove'])->name('customer.cart.remove');

// Checkout & Riwayat Pesanan Customer (Wajib login)
Route::middleware('auth')->group(function () {
    Route::get('/checkout', [CustomerOrderController::class, 'checkout'])->name('customer.checkout');
    Route::post('/checkout', [CustomerOrderController::class, 'store'])
        ->middleware('throttle:10,1')
        ->name('customer.checkout.store');
    Route::get('/pesanan-saya', [CustomerOrderController::class, 'index'])->name('customer.orders.index');
    Route::get('/pesanan-saya/{order}', [CustomerOrderController::class, 'show'])->name('customer.orders.show');
    Route::post('/pesanan-saya/{order}/bukti-bayar', [CustomerOrderController::class, 'storeProof'])
        ->middleware('throttle:10,1')
        ->name('customer.orders.proof.store');
});

Route::middleware(['auth', 'admin'])->group(function () {
    // Halaman dashboard operasional (KPI & Low Stock)
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    
    // Routes untuk Pop-up Management
    Route::get('/popups', [PopupController::class, 'index'])->name('admin.popup.index');
    Route::post('/popups', [PopupController::class, 'store'])->name('admin.popup.store');
    Route::post('/popups/{popup}/set-active', [PopupController::class, 'setActive'])->name('admin.popup.setActive');
    Route::delete('/popups/{popup}', [PopupController::class, 'destroy'])->name('admin.popup.destroy');
    
    // Halaman produk (CRUD) 
    Route::get('/admin/kategori', [KategoriController::class, 'index'])->name('admin.kategori.index');
    Route::post('/admin/kategori', [KategoriController::class, 'store'])->name('admin.kategori.store');
    Route::put('/admin/kategori/{kategori}', [KategoriController::class, 'update'])->name('admin.kategori.update');
    Route::delete('/admin/kategori/{kategori}', [KategoriController::class, 'destroy'])->name('admin.kategori.destroy');

    Route::get('/admin/produk', [ProdukController::class, 'index'])->name('admin.produk.index');
    Route::post('/admin/produk', [ProdukController::class, 'store'])->name('admin.produk.store');
    Route::put('/admin/produk/{produk}', [ProdukController::class, 'update'])->name('admin.produk.update');
    Route::get('/admin/produk/{produk}/options', [ProdukOptionController::class, 'edit'])->name('admin.produk.options.edit');
    Route::put('/admin/produk/{produk}/options', [ProdukOptionController::class, 'update'])->name('admin.produk.options.update');
    Route::delete('/admin/produk/{produk}', [ProdukController::class, 'destroy'])->name('admin.produk.destroy');

    Route::get('/admin/kontak', [KontakController::class, 'form'])->name('admin.kontak.index');
    Route::post('/admin/kontak', [KontakController::class, 'storeOrUpdate'])->name('admin.kontak.save');

    Route::get('/admin/ongkir', [ShippingSettingController::class, 'index'])->name('admin.shipping.index');
    Route::post('/admin/ongkir', [ShippingSettingController::class, 'storeOrUpdate'])->name('admin.shipping.save');

    // Admin profil
    Route::get('/admin/profile', [ProfileController::class, 'form'])->name('admin.profile.index');
    Route::post('/admin/profile', [ProfileController::class, 'storeOrUpdate'])->name('admin.profile.update');

    // Input Pesanan Manual & Pembayaran (POS / Job Ticket)
    Route::get('/admin/orders', [AdminOrderController::class, 'index'])->name('admin.orders.index');
    Route::get('/admin/orders/export', [AdminOrderController::class, 'exportExcel'])->name('admin.orders.export');
    Route::get('/admin/orders/create', [AdminOrderController::class, 'create'])->name('admin.orders.create');
    Route::post('/admin/orders', [AdminOrderController::class, 'store'])->name('admin.orders.store');
    Route::get('/admin/orders/{order}', [AdminOrderController::class, 'show'])->name('admin.orders.show');
    Route::patch('/admin/orders/{order}/customer', [AdminOrderController::class, 'updateCustomer'])->name('admin.orders.customer.update');
    Route::post('/admin/orders/{order}/payments', [AdminOrderController::class, 'storePayment'])->name('admin.orders.payments.store');
    Route::patch('/admin/orders/{order}/status', [AdminOrderController::class, 'updateStatus'])->name('admin.orders.status');
    Route::post('/admin/orders/{order}/cancel', [AdminOrderController::class, 'cancel'])->name('admin.orders.cancel');
    Route::post('/admin/orders/{order}/proofs/{proof}/approve', [AdminOrderController::class, 'approveProof'])->name('admin.orders.proofs.approve');
    Route::post('/admin/orders/{order}/proofs/{proof}/reject', [AdminOrderController::class, 'rejectProof'])->name('admin.orders.proofs.reject');
    Route::post('/admin/orders/{order}/send-invoice-email', [AdminOrderController::class, 'sendInvoiceEmail'])
        ->middleware('throttle:10,1')
        ->name('admin.orders.send-invoice-email');
    Route::get('/admin/orders/{order}/receipt', [AdminOrderController::class, 'receipt'])->name('admin.orders.receipt');

    // Kartu Stok & Restock Barang Masuk
    Route::get('/admin/stock-movements', [StockMovementController::class, 'index'])->name('admin.stock-movements.index');
    Route::post('/admin/stock-movements/restock', [StockMovementController::class, 'restock'])->name('admin.stock-movements.restock');
    Route::get('/admin/stock-movements/export', [StockMovementController::class, 'exportExcel'])->name('admin.stock-movements.export');

    // Stock Opname
    Route::get('/admin/stock-opnames', [StockOpnameController::class, 'index'])->name('admin.stock-opnames.index');
    Route::post('/admin/stock-opnames', [StockOpnameController::class, 'store'])->name('admin.stock-opnames.store');
    Route::get('/admin/stock-opnames/{opname}', [StockOpnameController::class, 'show'])->name('admin.stock-opnames.show');
    Route::put('/admin/stock-opnames/{opname}', [StockOpnameController::class, 'update'])->name('admin.stock-opnames.update');
    Route::post('/admin/stock-opnames/{opname}/finalize', [StockOpnameController::class, 'finalize'])->name('admin.stock-opnames.finalize');
    Route::get('/admin/stock-opnames/{opname}/export', [StockOpnameController::class, 'exportExcel'])->name('admin.stock-opnames.export');

    // Manajemen Pelanggan & Pengguna Admin
    Route::get('/admin/users', [AdminUserController::class, 'index'])->name('admin.users.index');
    Route::post('/admin/users', [AdminUserController::class, 'store'])->name('admin.users.store');
    Route::get('/admin/users/{user}', [AdminUserController::class, 'show'])->name('admin.users.show');
    Route::put('/admin/users/{user}', [AdminUserController::class, 'update'])->name('admin.users.update');
    Route::patch('/admin/users/{user}/password', [AdminUserController::class, 'updatePassword'])->name('admin.users.password.update');
    Route::delete('/admin/users/{user}', [AdminUserController::class, 'destroy'])->name('admin.users.destroy');

});

if (app()->environment('local')) {
    Route::middleware(['auth', 'admin'])->get('/dev/preview-invoice/{order}/{type?}', function (\App\Models\Order $order, ?string $type = 'created') {
        $resolvedType = in_array($type, ['created', 'payment_approved'], true) ? $type : 'created';
        return new \App\Mail\OrderInvoiceMail($order, $resolvedType);
    })->name('dev.preview-invoice');

    Route::middleware(['auth', 'admin'])->get('/dev/preview-admin-notif/{order}/{event?}', function (\App\Models\Order $order, ?string $event = 'new_order') {
        $resolvedEvent = in_array($event, ['new_order', 'proof_reuploaded'], true) ? $event : 'new_order';
        return new \App\Mail\AdminOrderNotificationMail($order, $resolvedEvent);
    })->name('dev.preview-admin-notif');
}

require __DIR__.'/auth.php';
