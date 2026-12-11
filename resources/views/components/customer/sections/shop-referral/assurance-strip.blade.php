@props([
    'store' => null,
])

@php
    $areaText = collect([$store?->district, $store?->city])->filter()->implode(', ') ?: 'Hệ thống FoodHub';
@endphp

<section class="max-w-7xl mx-auto px-gutter pb-space-xl w-full">
    <div
        class="rounded-3xl bg-surface-container-high p-space-lg md:p-space-xl flex flex-col md:flex-row items-center justify-between gap-space-lg shadow-sm">
        <div class="flex items-center gap-space-md">
            <div
                class="w-16 h-16 rounded-2xl bg-primary text-on-primary flex items-center justify-center shrink-0 shadow-md">
                <span class="material-symbols-outlined text-[34px]">verified_user</span>
            </div>
            <div>
                <span
                    class="px-2.5 py-0.5 rounded-full bg-primary-fixed text-on-primary-fixed font-label-sm text-label-sm uppercase font-bold tracking-wider">
                    Cam kết độc quyền FoodHub
                </span>
                <h3 class="font-headline-md text-headline-md text-on-surface font-bold mt-1">
                    Giao trễ quá 15 phút — Hỗ trợ tận tâm 24/7
                </h3>
                <p class="font-body-md text-body-md text-on-surface-variant max-w-xl mt-0.5">
                    Bảo đảm món ăn nóng sốt, đúng chuẩn vị như tại {{ $store?->name ?? 'quán' }}. Hỗ trợ chăm sóc khách hàng trực tiếp qua ứng dụng.
                </p>
            </div>
        </div>
        <div class="flex items-center gap-space-md shrink-0">
            <div class="flex -space-x-3 overflow-hidden">
                <div class="h-10 w-10 rounded-full bg-primary-fixed text-primary flex items-center justify-center ring-2 ring-surface">
                    <span class="material-symbols-outlined text-[20px]">verified</span>
                </div>
                <div
                    class="h-10 w-10 rounded-full bg-secondary-fixed text-on-secondary-fixed flex items-center justify-center font-label-sm text-label-sm font-bold ring-2 ring-surface">
                    5★</div>
            </div>
            <div class="flex flex-col text-left">
                <span class="font-label-md text-label-md text-on-surface font-bold">Đối tác xác thực</span>
                <span class="font-body-sm text-body-sm text-on-surface-variant">{{ $areaText }}</span>
            </div>
        </div>
    </div>
</section>
