<?php

use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\KategoriController;
use App\Http\Controllers\Admin\LaporanController;
use App\Http\Controllers\Admin\OrderController;
use App\Http\Controllers\Admin\PelangganController;
use App\Http\Controllers\Admin\PembayaranController;
use App\Http\Controllers\Admin\PengirimanController;
use App\Http\Controllers\Admin\StokController;
use App\Http\Controllers\Admin\UlasanController;
use App\Http\Controllers\AlamatController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\MidtransWebhookController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\OrderPayController;
use App\Http\Controllers\PaymentChangeMethodController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\PaymentQrController;
use App\Http\Controllers\PaymentSyncController;
use App\Http\Controllers\PesananController;
use App\Http\Controllers\ProdukController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RajaOngkirController;
use App\Http\Controllers\StorefrontController;
use App\Http\Controllers\UlasanController as CustomerUlasanController;
use Illuminate\Support\Facades\Route;

Route::get('/', [StorefrontController::class, 'home'])->name('home');
Route::get('/koleksi', [StorefrontController::class, 'koleksi'])->name('koleksi.index');
Route::get('/produk', fn () => redirect()->route('koleksi.index', request()->query()));
Route::get('/produk-detail/{id?}', [StorefrontController::class, 'produkDetail'])->name('produk.detail');

Route::get('/keranjang', [CartController::class, 'index'])->name('keranjang.index');
Route::post('/keranjang/tambah', [CartController::class, 'store'])
    ->middleware('throttle:30,1')
    ->name('keranjang.store');
Route::patch('/keranjang/{cartItem}', [CartController::class, 'update'])->name('keranjang.update');
Route::delete('/keranjang/{cartItem}', [CartController::class, 'destroy'])->name('keranjang.destroy');
Route::get('/keranjang/count', [CartController::class, 'count'])->name('keranjang.count');
Route::post('/keranjang/checkout', [CartController::class, 'checkout'])
    ->middleware('throttle:15,1')
    ->name('keranjang.checkout');
Route::get('/checkout', [CartController::class, 'checkoutPage'])->name('checkout.index');
Route::post('/checkout', [CartController::class, 'checkout'])
    ->middleware('throttle:15,1')
    ->name('checkout.store');
Route::post('/checkout/process', [CartController::class, 'checkout'])
    ->middleware('throttle:15,1')
    ->name('checkout.process');

// RajaOngkir Ongkos Kirim API
Route::prefix('rajaongkir')->name('rajaongkir.')->group(function () {
    Route::get('/provinces', [RajaOngkirController::class, 'provinces'])->name('provinces');
    Route::get('/cities', [RajaOngkirController::class, 'cities'])->name('cities');
    Route::get('/districts', [RajaOngkirController::class, 'districts'])->name('districts');
    Route::get('/postal-codes', [RajaOngkirController::class, 'postalCodes'])->name('postal-codes');
    Route::get('/destinations', [RajaOngkirController::class, 'destinations'])->name('destinations');
    Route::post('/cost', [RajaOngkirController::class, 'calculateCost'])->name('cost');
});

// Geocoding & Reverse Geocoding Proxy (OpenStreetMap Nominatim)
Route::get('/alamat/geocode', [AlamatController::class, 'geocode'])->name('alamat.geocode');
Route::get('/alamat/reverse-geocode', [AlamatController::class, 'reverseGeocode'])->name('alamat.reverse-geocode');
Route::get('/alamat/ip-location', [AlamatController::class, 'ipLocation'])->name('alamat.ip-location');

Route::get('/pesanan', [PesananController::class, 'index'])->name('pesanan.index');
Route::get('/pesanan/{order}', [PesananController::class, 'show'])->name('pesanan.show');

Route::get('/pesanan-detail/{order}', fn ($order) => redirect()->route('pesanan.show', $order));

Route::get('/pembayaran/{id}', [PaymentController::class, 'show'])->name('pembayaran');
Route::get('/pembayaran/{id}/snap-token', [PaymentController::class, 'getSnapToken'])->name('pembayaran.snap-token');
Route::get('/midtrans/finish', [PaymentController::class, 'finish'])->name('midtrans.finish');

// Midtrans webhook / notification (tidak perlu auth, diverifikasi via signature)
Route::post('/midtrans/notification', [MidtransWebhookController::class, 'handle'])
    ->name('midtrans.notification');

Route::post('/midtrans/webhook', [MidtransWebhookController::class, 'handle'])
    ->name('midtrans.webhook');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::post('/profile/avatar', [ProfileController::class, 'updateAvatar'])->name('profile.avatar.update');
    Route::delete('/profile/avatar', [ProfileController::class, 'destroyAvatar'])->name('profile.avatar.destroy');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // ── Midtrans Payment ─────────────────────────────────────────────────────
    // Snap token endpoint (called by JS after order is created)
    Route::post('/payment/token', [PaymentController::class, 'token'])
        ->middleware('throttle:10,1')
        ->name('payment.token');

    // Midtrans finish callback (GET, after user pays)
    Route::get('/payment/finish', [PaymentController::class, 'finish'])->name('payment.finish');

    // Halaman pembayaran per-order
    Route::get('/orders/{order}/pay', [OrderPayController::class, 'show'])->name('orders.pay');

    // Sync status dari Midtrans secara manual
    Route::post('/payment/sync', [PaymentSyncController::class, 'sync'])->name('payment.sync');
    Route::post('/orders/{order}/payment/sync', [PaymentSyncController::class, 'sync'])->name('orders.payment.sync');

    // Ganti metode pembayaran
    Route::post('/payment/change-method', [PaymentChangeMethodController::class, 'change'])->name('payment.change-method');
    Route::post('/orders/{order}/payment/change-method', [PaymentChangeMethodController::class, 'change'])
        ->name('orders.payment.change-method');

    // QR code proxy untuk QRIS
    Route::get('/orders/{order}/payment/qr', [PaymentQrController::class, 'download'])->name('payment.qr');

    // Alamat pelanggan
    Route::get('/alamat', [AlamatController::class, 'index'])->name('alamat.index');
    Route::post('/alamat', [AlamatController::class, 'store'])->name('alamat.store');
    Route::put('/alamat/{alamat}', [AlamatController::class, 'update'])->name('alamat.update');
    Route::patch('/alamat/{alamat}/default', [AlamatController::class, 'setDefault'])->name('alamat.setDefault');
    Route::delete('/alamat/{alamat}', [AlamatController::class, 'destroy'])->name('alamat.destroy');

    // Ulasan pelanggan
    Route::get('/ulasan-saya', [CustomerUlasanController::class, 'index'])->name('ulasan.index');
    Route::post('/ulasan', [CustomerUlasanController::class, 'store'])->name('ulasan.store');
    Route::put('/ulasan/{ulasan}', [CustomerUlasanController::class, 'update'])->name('ulasan.update');
    Route::delete('/ulasan/{ulasan}', [CustomerUlasanController::class, 'destroy'])->name('ulasan.destroy');

    // Konfirmasi / batalkan pesanan oleh pelanggan
    Route::patch('/pesanan/{order}/terima', [PaymentController::class, 'confirmReceived'])->name('pesanan.terima');
    Route::patch('/pesanan/{order}/batal', [PaymentController::class, 'cancelOrder'])->name('pesanan.batal');

    // Notifikasi Pelanggan
    Route::get('/notifikasi', [NotificationController::class, 'index'])->name('notifikasi.index');
    Route::post('/notifikasi/read-all', [NotificationController::class, 'markAllAsRead'])->name('notifikasi.read-all');
    Route::post('/notifikasi/{id}/read', [NotificationController::class, 'markAsRead'])->name('notifikasi.read');
});

// Route Khusus Admin: Kelola Produk, Kelola Pesanan, & Kelola Ulasan
Route::middleware(['auth', 'admin'])->group(function () {
    Route::prefix('admin')->group(function () {
        Route::resource('produk', ProdukController::class);
        Route::patch('/produk/{produk}/archive', [ProdukController::class, 'toggleArchive'])->name('produk.toggle-archive');
        Route::patch('/produk/{produk}/stok', [ProdukController::class, 'updateStock'])->name('produk.update-stock');
        Route::patch('/produk/{produk}/toggle-featured', [ProdukController::class, 'toggleFeatured'])->name('produk.toggle-featured');
    });

    Route::prefix('admin')->name('admin.')->group(function () {
        Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');
        Route::get('/orders/{order}', [OrderController::class, 'show'])->name('orders.show');
        Route::patch('/orders/{order}/status', [OrderController::class, 'updateStatus'])->name('orders.update-status');
        Route::patch('/orders/{order}/cancel', [OrderController::class, 'cancel'])->name('orders.cancel');
        Route::patch('/orders/{order}/reject-cancellation', [OrderController::class, 'rejectCancellation'])->name('orders.reject-cancellation');

        // Kelola Ulasan
        Route::get('/ulasans', [UlasanController::class, 'index'])->name('ulasans.index');
        Route::patch('/ulasans/{ulasan}/status', [UlasanController::class, 'updateStatus'])->name('ulasans.update-status');
        Route::delete('/ulasans/{ulasan}', [UlasanController::class, 'destroy'])->name('ulasans.destroy');

        // Kelola Laporan
        Route::get('/laporan', [LaporanController::class, 'index'])->name('laporan.index');
        Route::delete('/laporan/{laporan}', [LaporanController::class, 'destroy'])->name('laporan.destroy');
        Route::get('/laporan/export/{format}', [LaporanController::class, 'export'])
            ->whereIn('format', ['pdf', 'excel', 'csv'])
            ->name('laporan.export');
        Route::get('/laporan/print', [LaporanController::class, 'print'])->name('laporan.print');

        // Kelola Kategori (halaman tunggal + modal, tanpa create/edit/show terpisah)
        Route::resource('kategori', KategoriController::class)->only(['index', 'store', 'update', 'destroy'])->names('kategori');

        // Kelola Stok & Inventaris Sirkular
        Route::get('/stok', [StokController::class, 'index'])->name('stok.index');

        // Kelola Pelanggan & Patron
        Route::get('/pelanggan', [PelangganController::class, 'index'])->name('pelanggan.index');

        // Kelola Pembayaran & Mutasi Gateway Midtrans
        Route::get('/pembayaran', [PembayaranController::class, 'index'])->name('pembayaran.index');
        Route::post('/pembayaran/sync', [PembayaranController::class, 'sync'])->name('pembayaran.sync');

        // Kelola Pengiriman & Logistik RajaOngkir
        Route::get('/pengiriman', [PengirimanController::class, 'index'])->name('pengiriman.index');

        // Update Pengiriman & Sync Pembayaran Per-Order & Massal
        Route::patch('/orders/{order}/pengiriman', [OrderController::class, 'updatePengiriman'])->name('orders.update-pengiriman');
        Route::post('/orders/{order}/sync-payment', [OrderController::class, 'syncPayment'])->name('orders.sync-payment');
        Route::post('/orders/sync-payments', [OrderController::class, 'syncAllPayments'])->name('orders.sync-all-payments');

    });
});

require __DIR__.'/auth.php';
