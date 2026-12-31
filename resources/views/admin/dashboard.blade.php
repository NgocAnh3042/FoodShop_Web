<x-admin-layout title="Tổng quan hệ thống">
    @php
        $roleCounts = is_array($roleCounts ?? null) ? $roleCounts : [];
        $orderCounts = is_array($orderCounts ?? null) ? $orderCounts : [];
        $sampleSize = (int) ($orderSampleSize ?? 0);
    @endphp

    <div class="px-space-lg py-space-md max-w-7xl mx-auto w-full flex flex-col gap-space-lg">
        <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-space-md">
            <div>
                <h1 class="font-headline-md text-on-surface">Tổng quan hệ thống FoodHub</h1>
                <p class="font-body-sm text-on-surface-variant">Số liệu tổng hợp trực tiếp từ Spring Boot API.</p>
            </div>
            <div class="flex gap-space-xs">
                <a href="{{ route('admin.partners.index') }}" class="px-space-md py-space-sm rounded-xl bg-primary text-on-primary font-label-md">Quản lý người dùng &amp; Quán</a>
                <a href="{{ route('admin.promotions.index') }}" class="px-space-md py-space-sm rounded-xl bg-secondary text-on-secondary font-label-md">Khuyến mãi toàn sàn</a>
            </div>
        </div>

        @if (! empty($apiError))
            <div class="rounded-xl bg-error-container text-on-error-container px-space-md py-space-sm font-body-md">
                {{ $apiError }}
            </div>
        @endif

        {{-- KPI Người dùng & Cửa hàng --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-space-md">
            <div class="rounded-xl bg-surface-container-lowest p-space-md shadow-sm">
                <p class="font-label-sm text-on-surface-variant">Tổng người dùng</p>
                <p class="font-headline-lg text-primary mt-1">{{ (int) ($totalUsers ?? 0) }}</p>
                <p class="text-xs text-on-surface-variant mt-1">
                    Khách: {{ (int) ($roleCounts['user'] ?? 0) }} • Quán: {{ (int) ($roleCounts['restaurant'] ?? 0) }} • Shipper: {{ (int) ($roleCounts['shipper'] ?? 0) }} • Admin: {{ (int) ($roleCounts['admin'] ?? 0) }}
                </p>
            </div>
            <div class="rounded-xl bg-surface-container-lowest p-space-md shadow-sm">
                <p class="font-label-sm text-on-surface-variant">Tổng cửa hàng</p>
                <p class="font-headline-lg text-secondary mt-1">{{ (int) ($totalStores ?? 0) }}</p>
            </div>
            <div class="rounded-xl bg-surface-container-lowest p-space-md shadow-sm">
                <p class="font-label-sm text-on-surface-variant">Đơn hoàn tất (trong {{ $sampleSize }} đơn gần nhất)</p>
                <p class="font-headline-lg text-tertiary mt-1">{{ (int) ($orderCounts['completed'] ?? 0) }}</p>
            </div>
            <div class="rounded-xl bg-surface-container-lowest p-space-md shadow-sm">
                <p class="font-label-sm text-on-surface-variant">Đơn đang xử lý / giao (trong {{ $sampleSize }} đơn gần nhất)</p>
                <p class="font-headline-lg text-on-surface mt-1">
                    {{ (int) (($orderCounts['pending'] ?? 0) + ($orderCounts['processing'] ?? 0) + ($orderCounts['accepted'] ?? 0) + ($orderCounts['shipping'] ?? 0)) }}
                </p>
            </div>
        </div>
    </div>
</x-admin-layout>
