<x-seller-layout title="Tổng quan cửa hàng">
    @php
        $store = is_array($store ?? null) ? $store : [];
        $kpis = is_array($kpis ?? null) ? $kpis : [];
        $liveOrders = is_array($liveOrders ?? null) ? $liveOrders : [];
        $dishes = is_array($dishes ?? null) ? $dishes : [];
        $sampleSize = (int) ($kpis['sampleSize'] ?? 0);
        $dailyRevenue = is_array($kpis['dailyRevenue'] ?? null) ? $kpis['dailyRevenue'] : [];
    @endphp

    <div class="px-space-lg py-space-md max-w-7xl mx-auto w-full flex flex-col gap-space-lg">
        <div class="rounded-xl bg-surface-container-low p-space-lg shadow-sm flex flex-col md:flex-row justify-between items-start md:items-center gap-space-md">
            <div>
                <h1 class="font-headline-md text-headline-md text-on-surface">
                    Tổng quan — {{ $store['name'] ?? 'Cửa hàng của bạn' }}
                </h1>
                <p class="font-body-sm text-on-surface-variant">
                    Số liệu KPI tính trong <strong>{{ $sampleSize }} đơn gần nhất</strong> từ API.
                </p>
            </div>
            <div class="flex gap-space-xs">
                <a href="{{ route('seller.orders.index') }}" class="px-space-md py-space-sm rounded-xl bg-primary text-on-primary font-label-md">Quản lý đơn hàng</a>
                <a href="{{ route('seller.products.index') }}" class="px-space-md py-space-sm rounded-xl bg-surface-container-high text-on-surface font-label-md">Thực đơn</a>
            </div>
        </div>

        @if (! empty($apiError))
            <div class="rounded-xl bg-error-container text-on-error-container px-space-md py-space-sm font-body-md">
                {{ $apiError }}
            </div>
        @endif

        {{-- KPI Cards (chỉ từ dữ liệu thật) --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-space-md">
            <div class="rounded-xl bg-surface-container-lowest p-space-md shadow-sm">
                <p class="font-label-sm text-on-surface-variant">Đơn chờ nhận (trong {{ $sampleSize }} đơn gần nhất)</p>
                <p class="font-headline-lg text-primary mt-1">{{ (int) ($kpis['pendingCount'] ?? 0) }}</p>
            </div>
            <div class="rounded-xl bg-surface-container-lowest p-space-md shadow-sm">
                <p class="font-label-sm text-on-surface-variant">Đang chuẩn bị (trong {{ $sampleSize }} đơn gần nhất)</p>
                <p class="font-headline-lg text-secondary mt-1">{{ (int) ($kpis['processingCount'] ?? 0) }}</p>
            </div>
            <div class="rounded-xl bg-surface-container-lowest p-space-md shadow-sm">
                <p class="font-label-sm text-on-surface-variant">Doanh thu hoàn tất hôm nay (trong {{ $sampleSize }} đơn gần nhất)</p>
                <p class="font-headline-lg text-tertiary mt-1">{{ number_format((float) ($kpis['todayRevenue'] ?? 0), 0, ',', '.') }}đ</p>
            </div>
            <div class="rounded-xl bg-surface-container-lowest p-space-md shadow-sm">
                <p class="font-label-sm text-on-surface-variant">Doanh thu hoàn tất 7 ngày (trong {{ $sampleSize }} đơn gần nhất)</p>
                <p class="font-headline-lg text-on-surface mt-1">{{ number_format((float) ($kpis['weekRevenue'] ?? 0), 0, ',', '.') }}đ</p>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-space-lg">
            {{-- Đơn trực tiếp --}}
            <div class="lg:col-span-7 rounded-xl bg-surface-container-lowest p-space-lg shadow-sm flex flex-col gap-space-sm">
                <div class="flex items-center justify-between">
                    <h2 class="font-headline-sm text-on-surface">Đơn hàng đang xử lý</h2>
                    <a href="{{ route('seller.orders.index') }}" class="font-label-sm text-primary">Xem tất cả</a>
                </div>
                @if ($liveOrders === [])
                    <p class="font-body-md text-on-surface-variant">Hiện chưa có đơn đang chờ hoặc đang chuẩn bị.</p>
                @else
                    <div class="flex flex-col gap-space-xs">
                        @foreach ($liveOrders as $order)
                            <a href="{{ route('seller.orders.index', ['order_id' => $order['id'] ?? '']) }}"
                                class="p-space-sm rounded-xl bg-surface-container-low flex items-center justify-between hover:bg-surface-container-high">
                                <div>
                                    <p class="font-title-sm text-on-surface">#{{ $order['code'] ?? ($order['id'] ?? '') }} — {{ $order['customerName'] ?? 'Khách hàng' }}</p>
                                    <p class="font-body-sm text-on-surface-variant">{{ $order['status'] ?? '' }} • {{ $order['time'] ?? '' }}</p>
                                </div>
                                <span class="font-title-sm text-primary">{{ number_format((float) ($order['totalPrice'] ?? 0), 0, ',', '.') }}đ</span>
                            </a>
                        @endforeach
                    </div>
                @endif

                {{-- Doanh thu 7 ngày tính từ đơn completed --}}
                @if ($dailyRevenue !== [])
                    <div class="mt-space-md pt-space-md border-t border-outline-variant/20">
                        <h3 class="font-label-md text-on-surface mb-2">Doanh thu hoàn tất 7 ngày (trong {{ $sampleSize }} đơn gần nhất)</h3>
                        <div class="grid grid-cols-7 gap-2 text-center text-xs">
                            @foreach ($dailyRevenue as $day => $rev)
                                <div class="p-2 rounded-lg bg-surface-container-low">
                                    <p class="text-on-surface-variant">{{ substr((string) $day, 5) }}</p>
                                    <p class="font-medium text-on-surface mt-1">{{ number_format((float) $rev / 1000, 0) }}k</p>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>

            {{-- Món của quán --}}
            <div class="lg:col-span-5 rounded-xl bg-surface-container-lowest p-space-lg shadow-sm flex flex-col gap-space-sm">
                <div class="flex items-center justify-between">
                    <h2 class="font-headline-sm text-on-surface">Món trong thực đơn</h2>
                    <a href="{{ route('seller.products.index') }}" class="font-label-sm text-primary">Quản lý món</a>
                </div>
                @if ($dishes === [])
                    <p class="font-body-md text-on-surface-variant">Chưa có món ăn nào.</p>
                @else
                    <div class="flex flex-col gap-space-xs">
                        @foreach ($dishes as $dish)
                            <div class="p-space-sm rounded-xl bg-surface-container-low flex items-center justify-between">
                                <span class="font-body-md text-on-surface truncate">{{ $dish['name'] ?? '' }}</span>
                                <span class="font-label-sm {{ ! empty($dish['available']) ? 'text-tertiary' : 'text-error' }}">
                                    {{ number_format((float) ($dish['price'] ?? 0), 0, ',', '.') }}đ • {{ ! empty($dish['available']) ? 'Đang bán' : 'Tạm hết' }}
                                </span>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </div>
</x-seller-layout>
