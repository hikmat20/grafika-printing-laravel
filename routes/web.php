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
Route::get('/status-pesanan', [OrderController::class, 'status'])->name('order.status');

/* ------------------------------- Autentikasi ----------------------------- */
Route::middleware('guest')->group(function () {
    Route::get('/masuk', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/masuk', [AuthController::class, 'login'])->middleware('throttle:10,1')->name('login.store');
});
Route::post('/keluar', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

/* ------------------------------- Panel admin ----------------------------- */
Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [Admin\DashboardController::class, 'index'])->name('dashboard');

    Route::resource('categories', Admin\CategoryController::class)->except('show');
    Route::resource('services', Admin\ServiceController::class)->except('show');
    Route::resource('articles', Admin\ArticleController::class)->except('show');
    Route::resource('regions', Admin\RegionController::class)->except('show');
    Route::resource('banners', Admin\BannerController::class)->except('show');
    Route::resource('testimonials', Admin\TestimonialController::class)->except('show');
    Route::resource('faqs', Admin\FaqController::class)->except('show');
    Route::resource('portfolio', Admin\PortfolioController::class)->except('show')->parameters(['portfolio' => 'portfolio']);

    Route::get('orders', [Admin\OrderController::class, 'index'])->name('orders.index');
    Route::get('orders/{order}', [Admin\OrderController::class, 'show'])->name('orders.show');
    Route::patch('orders/{order}', [Admin\OrderController::class, 'update'])->name('orders.update');
    Route::delete('orders/{order}', [Admin\OrderController::class, 'destroy'])->name('orders.destroy');

    Route::get('messages', [Admin\MessageController::class, 'index'])->name('messages.index');
    Route::patch('messages/read-all', [Admin\MessageController::class, 'markAllRead'])->name('messages.readAll');
    Route::patch('messages/{message}', [Admin\MessageController::class, 'update'])->name('messages.update');
    Route::delete('messages/{message}', [Admin\MessageController::class, 'destroy'])->name('messages.destroy');

    Route::get('shipping', [Admin\ShippingController::class, 'edit'])->name('shipping.edit');
    Route::put('shipping', [Admin\ShippingController::class, 'update'])->name('shipping.update');

    Route::get('settings', [Admin\SettingController::class, 'edit'])->name('settings.edit');
    Route::put('settings', [Admin\SettingController::class, 'update'])->name('settings.update');

    Route::get('profile', [Admin\ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('profile', [Admin\ProfileController::class, 'update'])->name('profile.update');
});
