<x-customer.account-layout title="Đơn hàng của tôi" :user="$user">
    <div class="flex flex-col gap-space-lg">
        <div>
            <h1 class="font-headline-lg text-headline-lg text-on-surface font-extrabold tracking-tight">Đơn hàng của tôi</h1>
            <p class="font-body-md text-body-md text-on-surface-variant mt-1">
                Theo dõi trạng thái đơn hàng, xem chi tiết món đã đặt và hủy đơn khi quán chưa giao.
            </p>
        </div>

        @if (session('status'))
            <div class="rounded-2xl bg-tertiary-fixed/60 border border-tertiary/30 px-4 py-3 text-on-surface font-body-md font-medium">
                {{ session('status') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="rounded-2xl bg-error-container/50 border border-error/30 px-4 py-3 text-error font-body-md">
                @foreach ($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif

        @php
            $tabs = [
                'all' => 'Tất cả đơn',
                'active' => 'Đang xử lý',
                'completed' => 'Hoàn thành',
                'cancelled' => 'Đã hủy',
            ];
        @endphp

        <div class="bg-surface-container-lowest rounded-xl p-space-md shadow-sm flex items-center gap-2 overflow-x-auto">
            @foreach ($tabs as $key => $label)
                @php($isActive = ($activeTab ?? 'all') === $key)
                <a href="{{ route('account.orders', $key === 'all' ? [] : ['status' => $key]) }}"
                    class="px-space-md py-2 rounded-full font-label-md transition-all flex items-center gap-1.5 shrink-0 {{ $isActive ? 'bg-primary text-on-primary font-bold shadow-sm' : 'text-on-surface-variant hover:text-on-surface hover:bg-surface-container' }}">
                    <span>{{ $label }}</span>
                    <span class="px-2 py-0.5 rounded-full font-label-sm font-bold {{ $isActive ? 'bg-white/20 text-on-primary' : 'bg-surface-container-highest text-on-surface-variant' }}">
                        {{ $counts[$key] ?? 0 }}
                    </span>
                </a>
            @endforeach
        </div>

        @if (! empty($apiError))
            <div class="bg-surface-container-lowest rounded-2xl p-8 text-center shadow-sm flex flex-col items-center gap-3">
                <span class="material-symbols-outlined text-5xl text-error">cloud_off</span>
                <p class="font-headline-sm text-on-surface font-bold">Không tải được danh sách đơn hàng</p>
                <p class="font-body-md text-on-surface-variant">{{ $apiError }}</p>
                <a href="{{ url()->full() }}"
                    class="px-5 py-2 rounded-full bg-primary text-on-primary font-label-md font-bold">
                    Thử lại
                </a>
            </div>
        @elseif (empty($orders))
            <div class="bg-surface-container-lowest rounded-2xl p-10 text-center shadow-sm flex flex-col items-center gap-3">
                <span class="material-symbols-outlined text-5xl text-outline">receipt_long</span>
                <p class="font-headline-sm text-on-surface font-bold">Chưa có đơn hàng nào</p>
                <p class="font-body-md text-on-surface-variant">Khám phá thực đơn và đặt món ngon ngay hôm nay.</p>
                <a href="{{ route('menu') }}"
                    class="px-5 py-2.5 rounded-full bg-primary text-on-primary font-label-md font-bold">
                    Đặt món ngay
                </a>
            </div>
        @else
            <div class="flex flex-col gap-4">
                @foreach ($orders as $order)
                    <article class="bg-surface-container-lowest rounded-2xl p-5 shadow-sm border border-outline-variant/25 flex flex-col gap-4">
                        <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-outline-variant/20">
                            <div class="flex items-center gap-2.5 min-w-0">
                                <span class="material-symbols-outlined text-primary text-[22px]">storefront</span>
                                <div class="min-w-0">
                                    <h2 class="font-headline-sm text-on-surface font-bold truncate">
                                        {{ $order['restaurantName'] ?: 'Quán đối tác' }}
                                    </h2>
                                    <p class="font-body-sm text-on-surface-variant">
                                        Đơn #{{ $order['id'] }} @if ($order['time']) • {{ $order['time'] }} @endif
                                    </p>
                                </div>
                            </div>
                            <span class="px-3 py-1 rounded-full font-label-sm font-bold {{ $order['statusBadge'] }}">
                                {{ $order['statusLabel'] }}
                            </span>
                        </div>

                        <div class="flex flex-col gap-1.5">
                            @foreach (array_slice($order['items'], 0, 3) as $item)
                                <div class="flex items-center justify-between gap-2 font-body-md">
                                    <span class="text-on-surface truncate">{{ $item['quantity'] }}x {{ $item['name'] }}</span>
                                    <span class="text-on-surface-variant font-semibold shrink-0">{{ number_format($item['lineTotal'], 0, ',', '.') }}đ</span>
                                </div>
                            @endforeach
                            @if (count($order['items']) > 3)
                                <p class="font-body-sm text-on-surface-variant">+ {{ count($order['items']) - 3 }} món khác</p>
                            @endif
                        </div>

                        <div class="flex flex-wrap items-center justify-between gap-3 pt-3 border-t border-outline-variant/20">
                            <div>
                                <span class="font-body-sm text-on-surface-variant">{{ $order['paymentMethodLabel'] }}</span>
                                <p class="font-headline-sm text-primary font-extrabold">
                                    Tổng: {{ number_format($order['totalPrice'], 0, ',', '.') }}đ
                                </p>
                            </div>
                            <a href="{{ route('account.orders.show', $order['id']) }}"
                                class="inline-flex items-center gap-1.5 px-4 py-2 rounded-full bg-primary-fixed hover:bg-primary text-on-primary-fixed hover:text-on-primary font-label-md font-bold transition-colors">
                                <span>Xem chi tiết</span>
                                <span class="material-symbols-outlined text-[18px]">arrow_forward</span>
                            </a>
                        </div>
                    </article>
                @endforeach
            </div>
        @endif
    </div>
</x-customer.account-layout>
