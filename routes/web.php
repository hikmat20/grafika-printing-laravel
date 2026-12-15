<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\ArticleController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\ServiceController;
use Illuminate\Support\Facades\Route;

/* ----------------------------- Situs publik ----------------------------- */
Route::get('/', [PageController::class, 'home'])->name('home');
Route::get('/layanan', [ServiceController::class, 'index'])->name('services.index');
Route::get('/layanan/{service:slug}', [ServiceController::class, 'show'])->name('services.show');
Route::get('/harga', [PageController::class, 'pricing'])->name('pricing');
Route::get('/portofolio', [PageController::class, 'portfolio'])->name('portfolio');
Route::get('/tentang', [PageController::class, 'about'])->name('about');
Route::get('/kontak', [PageController::class, 'contact'])->name('contact');
Route::post('/kontak', [PageController::class, 'contactSend'])->middleware('throttle:6,1')->name('contact.send');
Route::get('/faq', [PageController::class, 'faq'])->name('faq');
Route::get('/blog', [ArticleController::class, 'index'])->name('blog.index');
Route::get('/blog/{article:slug}', [ArticleController::class, 'show'])->name('blog.show');
Route::get('/sitemap.xml', [PageController::class, 'sitemap'])->name('sitemap');

/* ----------------------- Keranjang, checkout, lacak ---------------------- */
Route::get('/keranjang', [CartController::class, 'index'])->name('cart.index');
Route::post('/keranjang', [CartController::class, 'add'])->name('cart.add');
Route::patch('/keranjang/{key}', [CartController::class, 'update'])->name('cart.update');
Route::delete('/keranjang/{key}', [CartController::class, 'remove'])->name('cart.remove');
Route::post('/checkout', [OrderController::class, 'checkout'])->middleware('throttle:10,1')->name('checkout');
Route::get('/ongkir', [OrderController::class, 'quotes'])->middleware('throttle:60,1')->name('shipping.quotes');
Route::get('/status-pesanan', [OrderController::class, 'status'])->middleware('throttle:20,1')->name('order.status');
Route::post('/status-pesanan/{order}/bukti-bayar', [OrderController::class, 'paymentProof'])->middleware('throttle:10,1')->name('order.paymentProof');
Route::get('/status-pesanan/{order}/invoice', [OrderController::class, 'invoice'])->middleware('throttle:20,1')->name('order.invoice');
Route::get('/status-pesanan/{order}/bukti-bayar', [OrderController::class, 'paymentProofFile'])->middleware('throttle:20,1')->name('order.paymentProofFile');
Route::get('/status-pesanan/{order}/berkas/{file}', [OrderController::class, 'file'])->middleware('throttle:30,1')->name('order.files.show');
Route::post('/status-pesanan/{order}/proof', [OrderController::class, 'respondProof'])->middleware('throttle:10,1')->name('order.proof.respond');
Route::post('/status-pesanan/{order}/dummy-payment', [OrderController::class, 'simulatePayment'])->middleware('throttle:10,1')->name('order.dummyPayment');
Route::post('/status-pesanan/{order}/konfirmasi', [OrderController::class, 'confirmReceived'])->middleware('throttle:10,1')->name('order.confirmReceived');

/* ------------------------------- Autentikasi ----------------------------- */
Route::middleware('guest')->group(function () {
    Route::get('/masuk', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/masuk', [AuthController::class, 'login'])->middleware('throttle:10,1')->name('login.store');
});
Route::post('/keluar', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

/* ------------------------------- Panel admin ----------------------------- */
Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::middleware('admin.permission:dashboard')->get('/', [Admin\DashboardController::class, 'index'])->name('dashboard');
    Route::patch('notifications/read-all', [Admin\NotificationController::class, 'readAll'])->name('notifications.readAll');
    Route::patch('notifications/{notification}/retry', [Admin\NotificationController::class, 'retry'])->name('notifications.retry');

    Route::middleware('admin.permission:categories')->group(function () {
        Route::patch('categories/reorder', [Admin\CategoryController::class, 'reorder'])->name('categories.reorder');
        Route::resource('categories', Admin\CategoryController::class)->except('show');
    });
    Route::middleware('admin.permission:services')->group(function () {
        Route::patch('services/reorder', [Admin\ServiceController::class, 'reorder'])->name('services.reorder');
        Route::get('services/{id}/preview', [Admin\ServiceController::class, 'preview'])->name('services.preview');
        Route::resource('services', Admin\ServiceController::class)->except('show');
    });
    Route::middleware('admin.permission:articles')->resource('articles', Admin\ArticleController::class)->except('show');
    Route::middleware('admin.permission:regions')->group(function () {
        Route::patch('regions/reorder', [Admin\RegionController::class, 'reorder'])->name('regions.reorder');
        Route::resource('regions', Admin\RegionController::class)->except('show');
    });
    Route::middleware('admin.permission:banners')->group(function () {
        Route::patch('banners/reorder', [Admin\BannerController::class, 'reorder'])->name('banners.reorder');
        Route::resource('banners', Admin\BannerController::class)->except('show');
    });
    Route::middleware('admin.permission:promo_videos')->group(function () {
        Route::patch('promo-videos/reorder', [Admin\PromoVideoController::class, 'reorder'])->name('promo-videos.reorder');
        Route::resource('promo-videos', Admin\PromoVideoController::class)->except('show');
    });
    Route::middleware('admin.permission:testimonials')->group(function () {
        Route::patch('testimonials/reorder', [Admin\TestimonialController::class, 'reorder'])->name('testimonials.reorder');
        Route::resource('testimonials', Admin\TestimonialController::class)->except('show');
    });
    Route::middleware('admin.permission:faqs')->group(function () {
        Route::patch('faqs/reorder', [Admin\FaqController::class, 'reorder'])->name('faqs.reorder');
        Route::resource('faqs', Admin\FaqController::class)->except('show');
    });
    Route::middleware('admin.permission:portfolio')->group(function () {
        Route::patch('portfolio/reorder', [Admin\PortfolioController::class, 'reorder'])->name('portfolio.reorder');
        Route::resource('portfolio', Admin\PortfolioController::class)->except('show')->parameters(['portfolio' => 'portfolio']);
    });

    Route::middleware('admin.permission:orders')->group(function () {
        Route::get('orders', [Admin\OrderController::class, 'index'])->name('orders.index');
        Route::get('orders/export', [Admin\OrderController::class, 'export'])->name('orders.export');
        Route::get('orders/{order}', [Admin\OrderController::class, 'show'])->name('orders.show');
        Route::get('orders/{order}/payment-proof', [Admin\OrderController::class, 'paymentProof'])->name('orders.paymentProof');
        Route::get('orders/{order}/files/{file}', [Admin\OrderController::class, 'file'])->name('orders.files.show');
        Route::post('orders/{order}/proof', [Admin\OrderController::class, 'uploadProof'])->name('orders.proof.store');
        Route::patch('orders/{order}', [Admin\OrderController::class, 'update'])->name('orders.update');
        Route::patch('orders/{order}/payment', [Admin\OrderController::class, 'updatePayment'])->name('orders.payment.update');
        Route::patch('orders/{order}/adjustment', [Admin\OrderController::class, 'adjustTotal'])->name('orders.adjustment');
        Route::post('orders/{order}/price-confirm', [Admin\OrderController::class, 'confirmPrice'])->name('orders.priceConfirm');
        Route::patch('orders/{order}/cancel', [Admin\OrderController::class, 'cancel'])->name('orders.cancel');
        Route::delete('orders/{order}', [Admin\OrderController::class, 'destroy'])->name('orders.destroy');
        Route::patch('notifications/orders/{order}', [Admin\NotificationController::class, 'readOrder'])->name('notifications.orders.read');
    });
    Route::middleware('admin.permission:messages')->group(function () {
        Route::get('messages', [Admin\MessageController::class, 'index'])->name('messages.index');
        Route::patch('messages/read-all', [Admin\MessageController::class, 'markAllRead'])->name('messages.readAll');
        Route::patch('messages/{message}', [Admin\MessageController::class, 'update'])->name('messages.update');
        Route::delete('messages/{message}', [Admin\MessageController::class, 'destroy'])->name('messages.destroy');
        Route::patch('notifications/messages/{message}', [Admin\NotificationController::class, 'readMessage'])->name('notifications.messages.read');
    });
    Route::middleware('admin.permission:shipping')->group(function () {
        Route::get('shipping', [Admin\ShippingController::class, 'edit'])->name('shipping.edit');
        Route::put('shipping', [Admin\ShippingController::class, 'update'])->name('shipping.update');
    });
    Route::middleware('admin.permission:settings')->group(function () {
        Route::get('settings', [Admin\SettingController::class, 'edit'])->name('settings.edit');
        Route::put('settings', [Admin\SettingController::class, 'update'])->name('settings.update');
    });

    Route::middleware('superadmin')->prefix('users')->name('users.')->group(function () {
        Route::get('/', [Admin\UserController::class, 'index'])->name('index');
        Route::get('/create', [Admin\UserController::class, 'create'])->name('create');
        Route::post('/', [Admin\UserController::class, 'store'])->name('store');
        Route::get('/{user}/edit', [Admin\UserController::class, 'edit'])->name('edit');
        Route::put('/{user}', [Admin\UserController::class, 'update'])->name('update');
        Route::delete('/{user}', [Admin\UserController::class, 'destroy'])->name('destroy');
    });

    Route::get('profile', [Admin\ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('profile', [Admin\ProfileController::class, 'update'])->name('profile.update');
});
