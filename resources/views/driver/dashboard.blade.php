<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @auth
        <meta name="auth-authenticated" content="1">
    @endauth
    <title>Kênh Tài xế - {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap"
        rel="stylesheet" />
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap"
        rel="stylesheet" />
</head>

<body class="bg-surface font-body-md text-body-md text-on-surface antialiased min-h-screen">
    <header class="sticky top-0 z-40 bg-surface-container-lowest/95 backdrop-blur border-b border-outline-variant/40">
        <div class="max-w-5xl mx-auto px-gutter h-16 flex items-center justify-between gap-space-md">
            <div class="flex items-center gap-space-sm">
                <span class="w-9 h-9 rounded-xl bg-primary-fixed text-primary flex items-center justify-center">
                    <span class="material-symbols-outlined text-[22px]">two_wheeler</span>
                </span>
                <div>
                    <h1 class="font-headline-sm text-headline-sm text-on-surface font-bold leading-tight">FoodHub Driver</h1>
                    <p class="font-body-sm text-body-sm text-on-surface-variant">{{ $user->name }}</p>
                </div>
            </div>

            <div class="flex items-center gap-space-sm">
                <a href="{{ route('home') }}"
                    class="px-space-md py-2 rounded-full bg-surface-container-low hover:bg-surface-container text-on-surface font-label-md transition-colors">
                    Trang chủ
                </a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit"
                        class="px-space-md py-2 rounded-full bg-error-container/60 hover:bg-error-container text-on-error-container font-label-md transition-colors inline-flex items-center gap-1.5">
                        <span class="material-symbols-outlined text-[18px]">logout</span>
                        <span>Đăng xuất</span>
                    </button>
                </form>
            </div>
        </div>
    </header>

    <main class="max-w-5xl mx-auto px-gutter py-space-lg flex flex-col gap-space-lg">
        {{-- Thông tin hồ sơ tài xế --}}
        <section class="bg-surface-container-lowest rounded-3xl p-6 shadow-sm border border-outline-variant/30">
            <div class="flex items-center justify-between gap-4 mb-4">
                <div class="flex items-center gap-3">
                    <div class="w-11 h-11 rounded-2xl bg-primary/10 text-primary flex items-center justify-center">
                        <span class="material-symbols-outlined text-[24px]">badge</span>
                    </div>
                    <div>
                        <h2 class="font-headline-sm text-headline-sm font-bold text-on-surface">Hồ sơ tài xế</h2>
                        <p class="font-body-sm text-body-sm text-on-surface-variant">Thông tin phương tiện và trạng thái hoạt động</p>
                    </div>
                </div>
                @if ($driver)
                    <span class="px-3 py-1 rounded-full font-label-sm font-bold {{ $driver->approval_status === 'approved' ? 'bg-tertiary/10 text-tertiary' : 'bg-secondary-container/40 text-on-secondary-container' }}">
                        {{ strtoupper($driver->approval_status) }}
                    </span>
                @endif
            </div>

            @if ($driver)
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    <div class="p-4 rounded-2xl bg-surface-container-low">
                        <p class="font-label-sm text-on-surface-variant uppercase">Phương tiện</p>
                        <p class="font-label-lg text-on-surface font-bold mt-1">{{ $driver->vehicle_model ?: ($driver->vehicle_type ?: 'Chưa cập nhật') }}</p>
                        @if ($driver->vehicle_type)
                            <p class="font-body-sm text-on-surface-variant mt-0.5">{{ $driver->vehicle_type }}</p>
                        @endif
                    </div>
                    <div class="p-4 rounded-2xl bg-surface-container-low">
                        <p class="font-label-sm text-on-surface-variant uppercase">Biển số xe</p>
                        <p class="font-label-lg text-on-surface font-bold mt-1">{{ $driver->license_plate ?: 'Chưa cập nhật' }}</p>
                        <p class="font-body-sm text-on-surface-variant mt-0.5">Trạng thái: {{ $driver->work_status }}</p>
                    </div>
                    <div class="p-4 rounded-2xl bg-surface-container-low">
                        <p class="font-label-sm text-on-surface-variant uppercase">Đánh giá</p>
                        <p class="font-headline-md text-primary font-extrabold mt-1">{{ number_format((float) $driver->rating_avg, 2) }} ★</p>
                    </div>
                    <div class="p-4 rounded-2xl bg-surface-container-low">
                        <p class="font-label-sm text-on-surface-variant uppercase">Chuyến hoàn tất</p>
                        <p class="font-headline-md text-tertiary font-extrabold mt-1">{{ number_format((int) $driver->completed_trips) }}</p>
                    </div>
                </div>
            @else
                <div class="rounded-2xl border border-dashed border-outline-variant p-6 text-center bg-surface-container-low/50">
                    <span class="material-symbols-outlined text-primary text-[36px]">info</span>
                    <p class="font-label-lg text-on-surface font-bold mt-2">Chưa có hồ sơ tài xế được kích hoạt.</p>
                    <p class="font-body-sm text-on-surface-variant mt-1">Vui lòng liên hệ quản trị viên để hoàn tất duyệt hồ sơ phương tiện.</p>
                </div>
            @endif
        </section>

        {{-- Danh sách đơn giao gần đây --}}
        <section class="bg-surface-container-lowest rounded-3xl p-6 shadow-sm border border-outline-variant/30">
            <div class="flex items-center justify-between gap-4 mb-4">
                <div>
                    <h2 class="font-headline-sm text-headline-sm font-bold text-on-surface">Đơn giao hàng gần đây</h2>
                    <p class="font-body-sm text-body-sm text-on-surface-variant">10 chuyến giao mới nhất được phân công cho bạn</p>
                </div>
            </div>

            @if ($deliveries->isEmpty())
                <div class="rounded-2xl border border-dashed border-outline-variant p-8 text-center">
                    <span class="material-symbols-outlined text-outline text-[36px]">local_shipping</span>
                    <p class="font-label-lg text-on-surface font-bold mt-2">Chưa có đơn giao hàng nào được phân công.</p>
                </div>
            @else
                <div class="flex flex-col gap-3">
                    @foreach ($deliveries as $delivery)
                        <div class="p-4 rounded-2xl bg-surface-container-low flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <div class="flex flex-col gap-1">
                                <div class="flex items-center gap-2">
                                    <span class="font-label-lg text-primary font-bold">#{{ $delivery->order?->code ?? 'N/A' }}</span>
                                    <span class="px-2.5 py-0.5 rounded-full bg-surface-container-highest text-on-surface font-label-sm font-semibold">
                                        {{ $delivery->status }}
                                    </span>
                                </div>
                                <p class="font-label-md text-on-surface font-semibold">
                                    {{ $delivery->order?->store?->name ?? 'Quán đối tác' }}
                                </p>
                                <p class="font-body-sm text-on-surface-variant">
                                    Giao đến: {{ $delivery->order?->delivery_address ?? 'Chưa có địa chỉ' }}
                                </p>
                            </div>
                            <div class="sm:text-right shrink-0">
                                <p class="font-label-sm text-on-surface-variant">Phí giao hàng</p>
                                <p class="font-headline-sm text-on-surface font-bold">{{ number_format((float) $delivery->delivery_fee, 0, ',', '.') }}đ</p>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>
    </main>
</body>

</html>
