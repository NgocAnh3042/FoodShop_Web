<?php

namespace App\Providers;

use App\Auth\SessionApiUserProvider;
use App\Services\CartService;
use App\Services\ShopApiProfiler;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->scoped(ShopApiProfiler::class);
        $this->app->scoped(CartService::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Ép sinh URL HTTPS khi chạy production hoặc APP_URL dùng https
        if ($this->app->environment('production') || str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }

        // Đăng ký provider đọc user từ session API thay cho Eloquent
        Auth::provider('session_api', fn () => new SessionApiUserProvider());
    }
}
