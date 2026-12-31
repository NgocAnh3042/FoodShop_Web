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
            <div class="flex items-center gap-space-sm min-w-0">
                <span class="w-9 h-9 rounded-xl bg-primary-fixed text-primary flex items-center justify-center shrink-0">
                    <span class="material-symbols-outlined text-[22px]">two_wheeler</span>
                </span>
                <div class="min-w-0">
                    <h1 class="font-headline-sm text-headline-sm text-on-surface font-bold leading-tight truncate">FoodHub Driver</h1>
                    <p class="font-body-sm text-body-sm text-on-surface-variant truncate">{{ $user->name }}</p>
                </div>
            </div>

            <div class="flex items-center gap-space-xs sm:gap-space-sm shrink-0">
                <a href="{{ route('driver.dashboard', ['tab' => $activeTab]) }}"
                    class="px-3.5 py-2 rounded-full bg-surface-container-low hover:bg-surface-container text-on-surface font-label-md transition-colors inline-flex items-center gap-1.5">
                    <span class="material-symbols-outlined text-[18px]">refresh</span>
                    <span class="hidden sm:inline">Làm mới</span>
                </a>
                <a href="{{ route('home') }}"
                    class="px-3.5 py-2 rounded-full bg-surface-container-low hover:bg-surface-container text-on-surface font-label-md transition-colors">
                    Trang chủ
                </a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit"
                        class="px-3.5 py-2 rounded-full bg-error-container/60 hover:bg-error-container text-on-error-container font-label-md transition-colors inline-flex items-center gap-1.5">
                        <span class="material-symbols-outlined text-[18px]">logout</span>
                        <span class="hidden sm:inline">Đăng xuất</span>
                    </button>
                </form>
            </div>
        </div>
    </header>

    <main class="max-w-5xl mx-auto px-gutter py-space-lg flex flex-col gap-space-lg">
        @if (session('status'))
            <div class="rounded-2xl bg-tertiary-fixed/40 text-on-tertiary-fixed px-5 py-4 flex items-center gap-3 shadow-sm" role="status">
                <span class="material-symbols-outlined text-tertiary text-[22px]">check_circle</span>
                <span class="font-label-md text-label-md font-bold">{{ session('status') }}</span>
            </div>
        @endif

        @if ($errors->has('driver') || $apiError)
            <div class="rounded-2xl bg-error-container text-on-error-container px-5 py-4 flex items-center gap-3 shadow-sm" role="alert">
                <span class="material-symbols-outlined text-error text-[22px]">error</span>
                <span class="font-label-md text-label-md font-semibold">{{ $errors->first('driver') ?: $apiError }}</span>
            </div>
        @endif

        {{-- Hồ sơ tài xế + nút bật/tắt nhận đơn --}}
        @php
            $isAvailable = $driver['isAvailable'] ?? (bool) ($user->is_available ?? false);
        @endphp
        <section class="bg-surface-container-lowest rounded-3xl p-6 shadow-sm border border-outline-variant/30">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-5">
                <div class="flex items-center gap-3">
                    <div class="w-11 h-11 rounded-2xl bg-primary/10 text-primary flex items-center justify-center shrink-0">
                        <span class="material-symbols-outlined text-[24px]">badge</span>
                    </div>
                    <div>
                        <h2 class="font-headline-sm text-headline-sm font-bold text-on-surface">Hồ sơ tài xế</h2>
                        <p class="font-body-sm text-body-sm text-on-surface-variant">Thông tin phương tiện và trạng thái nhận đơn</p>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2.5">
                    <span class="px-3 py-1 rounded-full font-label-sm font-bold {{ $isAvailable ? 'bg-tertiary/10 text-tertiary' : 'bg-surface-container-high text-on-surface-variant' }}">
                        {{ $isAvailable ? 'Đang bật nhận đơn' : 'Đang tắt nhận đơn' }}
                    </span>

                    <form method="POST" action="{{ route('driver.availability.update') }}"
                        onsubmit="this.querySelector('button[type=submit]').disabled=true;">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="is_available" value="{{ $isAvailable ? '0' : '1' }}">
                        <input type="hidden" name="tab" value="{{ $activeTab }}">
                        <button type="submit"
                            class="px-4 py-2 rounded-full font-label-md font-bold transition-colors shadow-sm cursor-pointer {{ $isAvailable ? 'bg-surface-container-high hover:bg-surface-container-highest text-on-surface' : 'bg-primary hover:bg-primary-container text-on-primary' }}">
                            {{ $isAvailable ? 'Tạm tắt nhận đơn' : 'Bật nhận đơn' }}
                        </button>
                    </form>
                </div>
            </div>

            @if ($driver)
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    <div class="p-4 rounded-2xl bg-surface-container-low">
                        <p class="font-label-sm text-on-surface-variant uppercase">Phương tiện</p>
                        <p class="font-label-lg text-on-surface font-bold mt-1">{{ $driver['vehicleModel'] ?: ($driver['vehicleType'] ?: 'Chưa cập nhật') }}</p>
                        @if ($driver['vehicleType'])
                            <p class="font-body-sm text-on-surface-variant mt-0.5">{{ $driver['vehicleType'] }}</p>
                        @endif
                    </div>
                    <div class="p-4 rounded-2xl bg-surface-container-low">
                        <p class="font-label-sm text-on-surface-variant uppercase">Biển số xe</p>
                        <p class="font-label-lg text-on-surface font-bold mt-1">{{ $driver['licensePlate'] ?: 'Chưa cập nhật' }}</p>
                        <p class="font-body-sm text-on-surface-variant mt-0.5">
                            Duyệt: {{ $driver['approvalStatus'] === 'approved' ? 'Đã duyệt' : $driver['approvalStatus'] }}
                        </p>
                    </div>
                    <div class="p-4 rounded-2xl bg-surface-container-low">
                        <p class="font-label-sm text-on-surface-variant uppercase">Đánh giá</p>
                        <p class="font-headline-md text-primary font-extrabold mt-1">
                            {{ $driver['ratingAvg'] !== null ? number_format($driver['ratingAvg'], 2).' ★' : 'Chưa có' }}
                        </p>
                    </div>
                    <div class="p-4 rounded-2xl bg-surface-container-low">
                        <p class="font-label-sm text-on-surface-variant uppercase">Chuyến hoàn tất</p>
                        <p class="font-headline-md text-tertiary font-extrabold mt-1">
                            {{ $driver['completedTrips'] !== null ? number_format($driver['completedTrips']) : '0' }}
                        </p>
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

        {{-- Thanh Tab Đơn hàng --}}
        <section class="bg-surface-container-lowest rounded-3xl p-6 shadow-sm border border-outline-variant/30 flex flex-col gap-5">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-outline-variant/30 pb-4">
                <div class="flex items-center gap-2 overflow-x-auto pb-1 sm:pb-0">
                    <a href="{{ route('driver.dashboard', ['tab' => 'available']) }}"
                        class="px-4 py-2 rounded-full font-label-md font-bold transition-colors shrink-0 inline-flex items-center gap-2 {{ $activeTab === 'available' ? 'bg-primary text-on-primary shadow-sm' : 'bg-surface-container-low hover:bg-surface-container text-on-surface-variant' }}">
                        <span>Đơn chờ nhận</span>
                        <span id="available-count-badge" class="px-2 py-0.5 rounded-full text-xs {{ $activeTab === 'available' ? 'bg-white/20 text-on-primary' : 'bg-surface-container-highest text-on-surface' }}">
                            {{ count($availableOrders) }}
                        </span>
                    </a>
                    <a href="{{ route('driver.dashboard', ['tab' => 'active']) }}"
                        class="px-4 py-2 rounded-full font-label-md font-bold transition-colors shrink-0 inline-flex items-center gap-2 {{ $activeTab === 'active' ? 'bg-primary text-on-primary shadow-sm' : 'bg-surface-container-low hover:bg-surface-container text-on-surface-variant' }}">
                        <span>Đang giao</span>
                        <span class="px-2 py-0.5 rounded-full text-xs {{ $activeTab === 'active' ? 'bg-white/20 text-on-primary' : 'bg-surface-container-highest text-on-surface' }}">
                            {{ count($activeOrders) }}
                        </span>
                    </a>
                    <a href="{{ route('driver.dashboard', ['tab' => 'history']) }}"
                        class="px-4 py-2 rounded-full font-label-md font-bold transition-colors shrink-0 inline-flex items-center gap-2 {{ $activeTab === 'history' ? 'bg-primary text-on-primary shadow-sm' : 'bg-surface-container-low hover:bg-surface-container text-on-surface-variant' }}">
                        <span>Lịch sử</span>
                        <span class="px-2 py-0.5 rounded-full text-xs {{ $activeTab === 'history' ? 'bg-white/20 text-on-primary' : 'bg-surface-container-highest text-on-surface' }}">
                            {{ count($historyOrders) }}
                        </span>
                    </a>
                </div>

                @if ($activeTab === 'available')
                    <span class="font-body-sm text-body-sm text-on-surface-variant flex items-center gap-1.5 shrink-0">
                        <span class="w-2 h-2 rounded-full bg-tertiary animate-pulse"></span>
                        Tự làm mới mỗi 30 giây
                    </span>
                @endif
            </div>

            @php
                $displayOrders = match ($activeTab) {
                    'active' => $activeOrders,
                    'history' => $historyOrders,
                    default => $availableOrders,
                };
            @endphp

            <div id="driver-orders-container" class="flex flex-col gap-3">
                @if ($displayOrders === [])
                    <div class="rounded-2xl border border-dashed border-outline-variant p-8 text-center">
                        <span class="material-symbols-outlined text-outline text-[36px]">local_shipping</span>
                        <p class="font-label-lg text-on-surface font-bold mt-2">
                            @if ($activeTab === 'available')
                                Hiện chưa có đơn chờ nhận nào.
                            @elseif ($activeTab === 'active')
                                Bạn chưa có đơn đang giao nào.
                            @else
                                Chưa có lịch sử giao hàng nào.
                            @endif
                        </p>
                    </div>
                @else
                    @foreach ($displayOrders as $order)
                        <div class="p-4 rounded-2xl bg-surface-container-low flex flex-col md:flex-row md:items-center justify-between gap-4 border border-outline-variant/20">
                            <div class="flex flex-col gap-1.5 min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="font-label-lg text-primary font-bold">{{ $order['code'] }}</span>
                                    <span class="px-2.5 py-0.5 rounded-full bg-surface-container-highest text-on-surface font-label-sm font-semibold">
                                        {{ $order['statusLabel'] }}
                                    </span>
                                    @if ($order['isCod'])
                                        <span class="px-2.5 py-0.5 rounded-full bg-secondary-fixed text-on-secondary-fixed font-label-sm font-bold">
                                            Thu hộ (COD): {{ number_format($order['codAmount'], 0, ',', '.') }}đ
                                        </span>
                                    @elseif ($order['isPaid'])
                                        <span class="px-2.5 py-0.5 rounded-full bg-tertiary-fixed/60 text-on-tertiary-fixed font-label-sm font-semibold">
                                            Đã thanh toán
                                        </span>
                                    @endif
                                </div>

                                <p class="font-label-md text-on-surface font-semibold">
                                    Quán: {{ $order['restaurantName'] ?: 'Quán đối tác' }}
                                    @if ($order['restaurantAddress'])
                                        <span class="font-body-sm font-normal text-on-surface-variant">• {{ $order['restaurantAddress'] }}</span>
                                    @endif
                                </p>

                                <p class="font-body-sm text-on-surface-variant">
                                    Khách:
                                    @if ($order['receiverName'])
                                        <strong class="text-on-surface">{{ $order['receiverName'] }}</strong>
                                    @endif
                                    @if ($order['receiverPhone'])
                                        <span>({{ $order['receiverPhone'] }})</span>
                                    @endif
                                    <span>{{ $order['deliveryAddress'] ?: 'Chưa có địa chỉ giao' }}</span>
                                </p>

                                <div class="flex flex-wrap items-center gap-4 font-body-sm text-on-surface-variant pt-0.5">
                                    <span>Phí giao: <strong class="text-on-surface">{{ number_format($order['shippingFee'], 0, ',', '.') }}đ</strong></span>
                                    <span>Tổng đơn: <strong class="text-on-surface">{{ number_format($order['totalPrice'], 0, ',', '.') }}đ</strong></span>
                                    @if ($order['time'])
                                        <span>{{ $order['time'] }}</span>
                                    @endif
                                </div>
                            </div>

                            <div class="flex items-center gap-2 shrink-0">
                                @if ($activeTab === 'available')
                                    <form method="POST" action="{{ route('driver.deliveries.accept', $order['id']) }}"
                                        onsubmit="this.querySelector('button[type=submit]').disabled=true;">
                                        @csrf
                                        <input type="hidden" name="_submit_token" value="{{ $submitToken }}">
                                        <button type="submit"
                                            class="px-5 py-2.5 rounded-full bg-primary hover:bg-primary-container text-on-primary font-label-md font-bold shadow-sm transition-colors cursor-pointer">
                                            Nhận đơn
                                        </button>
                                    </form>
                                @elseif ($activeTab === 'active')
                                    @if ($order['status'] !== 'shipping')
                                        <form method="POST" action="{{ route('driver.orders.update', $order['id']) }}"
                                            onsubmit="this.querySelector('button[type=submit]').disabled=true;">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="_submit_token" value="{{ $submitToken }}">
                                            <input type="hidden" name="status" value="shipping">
                                            <button type="submit"
                                                class="px-5 py-2.5 rounded-full bg-secondary hover:opacity-90 text-on-secondary font-label-md font-bold shadow-sm transition-colors cursor-pointer">
                                                Bắt đầu giao
                                            </button>
                                        </form>
                                    @else
                                        <form method="POST" action="{{ route('driver.orders.update', $order['id']) }}"
                                            onsubmit="this.querySelector('button[type=submit]').disabled=true;">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="_submit_token" value="{{ $submitToken }}">
                                            <input type="hidden" name="status" value="completed">
                                            <button type="submit"
                                                class="px-5 py-2.5 rounded-full bg-tertiary hover:bg-tertiary-container text-on-tertiary font-label-md font-bold shadow-sm transition-colors cursor-pointer">
                                                Hoàn tất giao
                                            </button>
                                        </form>
                                    @endif
                                @endif
                            </div>
                        </div>
                    @endforeach
                @endif
            </div>
        </section>
    </main>

    @if ($activeTab === 'available')
        <script>
            (function () {
                const pollUrl = @js(route('driver.orders.available'));
                const loginUrl = @js(route('login'));
                const acceptTemplate = @js(route('driver.deliveries.accept', ['orderId' => '__ID__']));
                const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';
                const submitToken = @js($submitToken);
                const container = document.getElementById('driver-orders-container');
                const badge = document.getElementById('available-count-badge');

                const escapeHtml = (val) => String(val ?? '')
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;')
                    .replace(/'/g, '&#039;');

                const formatVnd = (n) => new Intl.NumberFormat('vi-VN').format(Math.round(Number(n || 0))) + 'đ';

                const renderOrders = (orders) => {
                    if (!container) return;
                    if (badge) badge.textContent = String(orders.length);

                    if (!orders.length) {
                        container.innerHTML = `
                            <div class="rounded-2xl border border-dashed border-outline-variant p-8 text-center">
                                <span class="material-symbols-outlined text-outline text-[36px]">local_shipping</span>
                                <p class="font-label-lg text-on-surface font-bold mt-2">Hiện chưa có đơn chờ nhận nào.</p>
                            </div>`;
                        return;
                    }

                    container.innerHTML = orders.map((order) => {
                        const codBadge = order.isCod
                            ? `<span class="px-2.5 py-0.5 rounded-full bg-secondary-fixed text-on-secondary-fixed font-label-sm font-bold">Thu hộ (COD): ${formatVnd(order.codAmount)}</span>`
                            : (order.isPaid
                                ? `<span class="px-2.5 py-0.5 rounded-full bg-tertiary-fixed/60 text-on-tertiary-fixed font-label-sm font-semibold">Đã thanh toán</span>`
                                : '');

                        const storeAddr = order.restaurantAddress
                            ? `<span class="font-body-sm font-normal text-on-surface-variant">• ${escapeHtml(order.restaurantAddress)}</span>`
                            : '';

                        const receiver = [
                            order.receiverName ? `<strong class="text-on-surface">${escapeHtml(order.receiverName)}</strong>` : '',
                            order.receiverPhone ? `<span>(${escapeHtml(order.receiverPhone)})</span>` : '',
                            `<span>${escapeHtml(order.deliveryAddress || 'Chưa có địa chỉ giao')}</span>`,
                        ].filter(Boolean).join(' ');

                        const actionUrl = acceptTemplate.replace('__ID__', encodeURIComponent(order.id));

                        return `
                            <div class="p-4 rounded-2xl bg-surface-container-low flex flex-col md:flex-row md:items-center justify-between gap-4 border border-outline-variant/20">
                                <div class="flex flex-col gap-1.5 min-w-0">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="font-label-lg text-primary font-bold">${escapeHtml(order.code)}</span>
                                        <span class="px-2.5 py-0.5 rounded-full bg-surface-container-highest text-on-surface font-label-sm font-semibold">${escapeHtml(order.statusLabel)}</span>
                                        ${codBadge}
                                    </div>
                                    <p class="font-label-md text-on-surface font-semibold">Quán: ${escapeHtml(order.restaurantName || 'Quán đối tác')} ${storeAddr}</p>
                                    <p class="font-body-sm text-on-surface-variant">Khách: ${receiver}</p>
                                    <div class="flex flex-wrap items-center gap-4 font-body-sm text-on-surface-variant pt-0.5">
                                        <span>Phí giao: <strong class="text-on-surface">${formatVnd(order.shippingFee)}</strong></span>
                                        <span>Tổng đơn: <strong class="text-on-surface">${formatVnd(order.totalPrice)}</strong></span>
                                        ${order.time ? `<span>${escapeHtml(order.time)}</span>` : ''}
                                    </div>
                                </div>
                                <div class="flex items-center gap-2 shrink-0">
                                    <form method="POST" action="${actionUrl}" onsubmit="this.querySelector('button[type=submit]').disabled=true;">
                                        <input type="hidden" name="_token" value="${escapeHtml(csrfToken)}">
                                        <input type="hidden" name="_submit_token" value="${escapeHtml(submitToken)}">
                                        <button type="submit" class="px-5 py-2.5 rounded-full bg-primary hover:bg-primary-container text-on-primary font-label-md font-bold shadow-sm transition-colors cursor-pointer">
                                            Nhận đơn
                                        </button>
                                    </form>
                                </div>
                            </div>`;
                    }).join('');
                };

                setInterval(async () => {
                    try {
                        const res = await fetch(pollUrl, {
                            headers: { Accept: 'application/json' },
                            credentials: 'same-origin',
                        });
                        if (res.status === 401) {
                            window.location.assign(loginUrl);
                            return;
                        }
                        if (!res.ok) return;
                        const data = await res.json();
                        if (data && data.ok && Array.isArray(data.orders)) {
                            renderOrders(data.orders);
                        }
                    } catch (_) {
                        // Bỏ qua lỗi mạng tạm thời khi polling
                    }
                }, 30000);
            })();
        </script>
    @endif
</body>

</html>
