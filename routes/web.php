<?php
use Illuminate\Http\Request;
use App\Http\Controllers\Customer\AccountController;
use App\Http\Controllers\Customer\AddressController;
use App\Http\Controllers\Customer\CartController;
use App\Http\Controllers\Customer\CheckoutController;
use App\Http\Controllers\Customer\DealsController;
use App\Http\Controllers\Customer\GeocodeController;
use App\Http\Controllers\Customer\HomeController;
use App\Http\Controllers\Customer\MenuController;
use App\Http\Controllers\Customer\OrderController;
use App\Http\Controllers\Customer\PaymentController;
use App\Http\Controllers\Customer\ShopController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Driver;

Route::get('/dashboard', fn (Request $request) => redirect()->route($request->user()->role->homeRoute()))
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

// Trang quán: chi tiết quán + thực đơn & lọc danh mục
Route::get('/shop/{store}', [ShopController::class, 'show'])->name('shop.show');

// Giỏ hàng lưu trong session & chi tiết món kèm tùy chọn
Route::get('/catalog/dishes/{dish}', [CartController::class, 'dishDetail'])->name('catalog.dish.show');
Route::post('/cart/items', [CartController::class, 'add'])->name('cart.items.add');
Route::patch('/cart/items/{lineId}', [CartController::class, 'update'])->name('cart.items.update');
Route::delete('/cart/items/{lineId}', [CartController::class, 'remove'])->name('cart.items.remove');
Route::delete('/cart', [CartController::class, 'clear'])->name('cart.clear');

// Tài khoản là dữ liệu cá nhân, bắt buộc phải đăng nhập.
Route::middleware('auth')->group(function () {
    Route::get('/account', [AccountController::class, 'profile'])->name('account');

    Route::prefix('account')->name('account.')->group(function () {
        Route::get('/profile', [AccountController::class, 'profile'])->name('profile');
        Route::get('/orders', [OrderController::class, 'index'])->name('orders');
        Route::get('/orders/{id}', [OrderController::class, 'show'])->whereNumber('id')->name('orders.show');
        Route::post('/orders/{id}/cancel', [OrderController::class, 'cancel'])->whereNumber('id')->name('orders.cancel');
        Route::post('/orders/{id}/pay', [PaymentController::class, 'retry'])
            ->whereNumber('id')
            ->middleware('role:customer')
            ->name('orders.pay');
        Route::get('/vouchers', [AccountController::class, 'vouchers'])->name('vouchers');
        Route::get('/addresses', [AccountController::class, 'addresses'])->name('addresses');
        Route::post('/addresses', [AddressController::class, 'store'])->name('addresses.store');
        Route::put('/addresses/{id}', [AddressController::class, 'update'])->whereNumber('id')->name('addresses.update');
        Route::delete('/addresses/{id}', [AddressController::class, 'destroy'])->whereNumber('id')->name('addresses.destroy');
        Route::get('/favorites', [AccountController::class, 'favorites'])->name('favorites');
    });

    // Giỏ hàng & Đặt hàng (chỉ khách hàng mới được gửi POST /orders và báo giá)
    Route::get('/cart-checkout', [CheckoutController::class, 'index'])->name('cart');
    Route::post('/cart-checkout/quote', [CheckoutController::class, 'quote'])
        ->middleware('role:customer')
        ->name('cart.quote');
    Route::post('/orders', [CheckoutController::class, 'store'])
        ->middleware('role:customer')
        ->name('orders.store');

    // Geocode proxy (OpenStreetMap Nominatim có User-Agent hợp lệ và giới hạn tần suất)
    Route::get('/geocode/search', [GeocodeController::class, 'search'])
        ->middleware('throttle:20,1')
        ->name('geocode.search');
    Route::get('/geocode/reverse', [GeocodeController::class, 'reverse'])
        ->middleware('throttle:30,1')
        ->name('geocode.reverse');

    // Kết quả chuyển hướng từ cổng thanh toán PayOS (luôn kiểm tra API thật)
    Route::get('/payment/return', [PaymentController::class, 'handleReturn'])->name('payment.return');
    Route::get('/payment/cancel', [PaymentController::class, 'handleCancel'])->name('payment.cancel');
});

// Trang chủ & Các trang công khai cho Customer
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/home', [HomeController::class, 'index']);
Route::get('/deals', [DealsController::class, 'index'])->name('deals');
Route::get('/menu', [MenuController::class, 'index'])->name('menu');


// Seller (Người bán / Chủ quán)
Route::prefix('seller')->name('seller.')->middleware(['auth', 'role:seller'])->group(function () {
    Route::get('/', fn () => view('seller.dashboard'))->name('dashboard');
    Route::get('/orders', fn () => view('seller.orders.index'))->name('orders.index');
    Route::get('/products', fn () => view('seller.products.index'))->name('products.index');
    Route::get('/reports', fn () => view('seller.reports.index'))->name('reports.index');
    Route::get('/promotions', fn () => view('seller.promotions.index'))->name('promotions.index');
    Route::get('/reviews', fn () => view('seller.reviews.index'))->name('reviews.index');
    Route::get('/shop/edit', fn () => view('seller.shop.edit'))->name('shop.edit');
    Route::get('/delivery', fn () => view('seller.delivery.index'))->name('delivery.index');
    Route::get('/referrals', fn () => view('seller.referrals.index'))->name('referrals.index');
});

// Admin
Route::prefix('admin')->name('admin.')->middleware(['auth', 'role:admin'])->group(function () {
    Route::get('/', fn () => view('admin.dashboard'))->name('dashboard');
    Route::get('/partners', fn () => view('admin.partners.index'))->name('partners.index');
    Route::get('/drivers', fn () => view('admin.drivers.index'))->name('drivers.index');
    Route::get('/disputes', fn () => view('admin.disputes.index'))->name('disputes.index');
    Route::get('/settings', fn () => view('admin.settings.index'))->name('settings.index');
    Route::get('/theme',    fn () => view('admin.theme.index'))->name('theme.index');
    Route::get('/finance',  fn () => view('admin.finance.index'))->name('finance.index');
});

// ---------- DRIVER ----------
Route::middleware(['auth', 'role:driver'])
    ->prefix('driver')->name('driver.')
    ->group(function () {
        Route::get('/', [Driver\DashboardController::class, 'index'])->name('dashboard');
    });

require __DIR__.'/auth.php';
