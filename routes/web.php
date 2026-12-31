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
use App\Http\Controllers\Admin;
use App\Http\Controllers\Seller;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Driver;

Route::get('/healthz', fn () => response()->json(['status' => 'ok'], 200))->name('healthz');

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
        Route::patch('/profile', [AccountController::class, 'updateProfile'])->name('profile.update');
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
    Route::get('/', [Seller\DashboardController::class, 'index'])->name('dashboard');
    Route::get('/orders', [Seller\OrderController::class, 'index'])->name('orders.index');
    Route::get('/orders/poll', [Seller\OrderController::class, 'poll'])->name('orders.poll');
    Route::patch('/orders/{orderId}', [Seller\OrderController::class, 'updateStatus'])->whereNumber('orderId')->name('orders.update');
    Route::get('/products', [Seller\ProductController::class, 'index'])->name('products.index');
    Route::post('/products', [Seller\ProductController::class, 'store'])->name('products.store');
    Route::put('/products/{dishId}', [Seller\ProductController::class, 'update'])->whereNumber('dishId')->name('products.update');
    Route::patch('/products/{dishId}/availability', [Seller\ProductController::class, 'toggle'])->whereNumber('dishId')->name('products.toggle');
    Route::delete('/products/{dishId}', [Seller\ProductController::class, 'destroy'])->whereNumber('dishId')->name('products.destroy');
    Route::get('/products/{dishId}/options', [Seller\ProductController::class, 'optionGroups'])->whereNumber('dishId')->name('products.options');
    Route::put('/products/{dishId}/options', [Seller\ProductController::class, 'saveOptionGroups'])->whereNumber('dishId')->name('products.options.save');
    Route::get('/reports', fn () => view('seller.reports.index'))->name('reports.index');
    Route::get('/promotions', [Seller\PromotionController::class, 'index'])->name('promotions.index');
    Route::post('/promotions', [Seller\PromotionController::class, 'store'])->name('promotions.store');
    Route::patch('/promotions/{id}', [Seller\PromotionController::class, 'updateStatus'])->whereNumber('id')->name('promotions.update');
    Route::delete('/promotions/{id}', [Seller\PromotionController::class, 'destroy'])->whereNumber('id')->name('promotions.destroy');
    Route::get('/reviews', [Seller\ReviewController::class, 'index'])->name('reviews.index');
    Route::post('/reviews/{reviewId}/reply', [Seller\ReviewController::class, 'reply'])->whereNumber('reviewId')->name('reviews.reply');
    Route::get('/shop/edit', [Seller\ShopController::class, 'edit'])->name('shop.edit');
    Route::put('/shop', [Seller\ShopController::class, 'update'])->name('shop.update');
    Route::put('/shop/hours', [Seller\ShopController::class, 'updateHours'])->name('shop.hours.update');
    Route::post('/shop/pause', [Seller\ShopController::class, 'pause'])->name('shop.pause');
    Route::get('/delivery', fn () => view('seller.delivery.index'))->name('delivery.index');
    Route::get('/referrals', fn () => view('seller.referrals.index'))->name('referrals.index');
});

// Admin
Route::prefix('admin')->name('admin.')->middleware(['auth', 'role:admin'])->group(function () {
    Route::get('/', [Admin\DashboardController::class, 'index'])->name('dashboard');
    Route::get('/partners', [Admin\PartnerController::class, 'index'])->name('partners.index');
    Route::patch('/partners/users/{firebaseUid}', [Admin\PartnerController::class, 'updateUser'])->name('partners.users.update');
    Route::delete('/partners/users/{firebaseUid}', [Admin\PartnerController::class, 'destroyUser'])->name('partners.users.destroy');
    Route::get('/promotions', [Admin\PromotionController::class, 'index'])->name('promotions.index');
    Route::post('/promotions', [Admin\PromotionController::class, 'store'])->name('promotions.store');
    Route::patch('/promotions/{id}', [Admin\PromotionController::class, 'updateStatus'])->whereNumber('id')->name('promotions.update');
    Route::delete('/promotions/{id}', [Admin\PromotionController::class, 'destroy'])->whereNumber('id')->name('promotions.destroy');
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
        Route::get('/orders/available', [Driver\DashboardController::class, 'availableOrders'])->name('orders.available');
        Route::patch('/availability', [Driver\DashboardController::class, 'toggleAvailability'])->name('availability.update');
        Route::post('/deliveries/{orderId}/accept', [Driver\DashboardController::class, 'accept'])->name('deliveries.accept');
        Route::patch('/orders/{orderId}', [Driver\DashboardController::class, 'updateStatus'])->name('orders.update');
    });

require __DIR__.'/auth.php';
