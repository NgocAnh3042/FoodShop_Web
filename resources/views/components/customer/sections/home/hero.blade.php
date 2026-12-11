@props([
    'heroDishes' => collect(),
    'quickSuggestions' => collect(),
    'stats' => ['stores' => 0, 'dishes' => 0, 'vouchers' => 0],
])

@php
    $mainHeroDish = $heroDishes->first();
    $secondaryHeroDish = $heroDishes->skip(1)->first();
@endphp

<section class="relative w-full overflow-hidden bg-surface-container-low pt-space-xl pb-margin-wide">
    <!-- Ambient Warm Orbs -->
    <div class="absolute -top-32 -right-32 w-96 h-96 rounded-full bg-secondary-fixed/40 blur-3xl pointer-events-none">
    </div>
    <div class="absolute top-1/2 -left-20 w-80 h-80 rounded-full bg-primary-fixed/30 blur-3xl pointer-events-none"></div>
    <div class="max-w-7xl mx-auto px-gutter relative z-10">
        <div class="grid grid-cols-12 gap-space-lg items-center">
            <!-- Hero Text & Search (Col 7) -->
            <div class="col-span-12 lg:col-span-7 flex flex-col gap-space-lg">
                <div
                    class="inline-flex items-center gap-space-xs px-space-md py-1.5 rounded-full bg-primary-fixed text-on-primary-fixed w-fit shadow-sm">
                    <span class="material-symbols-outlined text-[18px] text-primary"
                        style="font-variation-settings: 'FILL' 1;">local_fire_department</span>
                    <span class="font-label-sm text-label-sm tracking-wider uppercase font-extrabold">Ẩm thực nóng sốt
                        hỏa tốc</span>
                </div>
                <h1 class="font-display-lg text-display-lg text-on-surface tracking-tight leading-tight">
                    Thưởng thức món ngon <br />
                    <span class="text-primary-container relative inline-block">
                        chuẩn vị bếp nhà
                        <svg class="absolute -bottom-2 left-0 w-full h-3 text-secondary-container" fill="none"
                            preserveaspectratio="none" viewbox="0 0 200 12">
                            <path d="M2 9C58 2 142 2 198 9" stroke="currentColor" stroke-linecap="round"
                                stroke-width="4"></path>
                        </svg>
                    </span>
                    giao trong 20 phút
                </h1>
                <p class="font-body-lg text-body-lg text-on-surface-variant max-w-xl">
                    Khám phá {{ number_format((int) ($stats['dishes'] ?? 0)) }} món ngon từ
                    {{ number_format((int) ($stats['stores'] ?? 0)) }} quán đối tác đang hoạt động trên FoodHub. Đóng gói
                    chuyên dụng giữ trọn độ giòn nóng và hương vị nguyên bản.
                </p>
                <!-- Interactive Search with Quick Tags -->
                <form action="{{ route('menu') }}" method="GET"
                    class="bg-surface-container-lowest p-space-sm rounded-2xl shadow-xl flex flex-col gap-space-sm max-w-xl">
                    <div class="flex items-center gap-space-sm px-space-sm">
                        <span class="material-symbols-outlined text-primary text-[26px]">restaurant_menu</span>
                        <input
                            class="flex-1 bg-transparent py-space-sm text-on-surface placeholder:text-outline font-body-md text-body-md outline-none border-none ring-0 focus:ring-0 focus:outline-none"
                            id="heroSearchInput" name="q"
                            placeholder="Bạn thèm món gì trưa nay? Gõ tên món hoặc quán ăn..."
                            type="text" />
                        <button
                            class="px-space-lg py-3 rounded-xl bg-primary text-on-primary font-label-lg text-label-lg hover:bg-primary-container shadow-md transition-all flex items-center gap-space-xs shrink-0"
                            type="submit">
                            <span>Tìm món</span>
                            <span class="material-symbols-outlined text-[18px]">arrow_forward</span>
                        </button>
                    </div>
                    <!-- Suggestion Chips -->
                    @if ($quickSuggestions->isNotEmpty())
                        <div
                            class="flex items-center gap-space-xs flex-wrap pt-space-xs px-space-sm border-t border-transparent">
                            <span class="font-label-sm text-label-sm text-on-surface-variant font-medium">Gợi ý
                                nhanh:</span>
                            @foreach ($quickSuggestions as $suggestion)
                                <a href="{{ route('menu', ['q' => $suggestion]) }}"
                                    class="px-space-sm py-1 rounded-full bg-surface-container hover:bg-primary-fixed hover:text-on-primary-fixed font-label-sm text-label-sm text-on-surface-variant transition-colors">
                                    {{ $suggestion }}
                                </a>
                            @endforeach
                        </div>
                    @endif
                </form>
                <!-- Trust Badges -->
                <div class="grid grid-cols-3 gap-space-md pt-space-sm max-w-xl">
                    <div
                        class="flex items-center gap-space-sm p-space-sm rounded-xl bg-surface-container-lowest/80 backdrop-blur-sm shadow-sm">
                        <div class="w-10 h-10 rounded-full bg-primary-fixed flex items-center justify-center shrink-0">
                            <span class="material-symbols-outlined text-primary text-[22px]">storefront</span>
                        </div>
                        <div class="flex flex-col">
                            <span class="font-label-md text-label-md text-on-surface font-bold">{{ number_format((int) ($stats['stores'] ?? 0)) }} quán</span>
                            <span class="font-body-sm text-body-sm text-on-surface-variant">Đối tác sẵn sàng</span>
                        </div>
                    </div>
                    <div
                        class="flex items-center gap-space-sm p-space-sm rounded-xl bg-surface-container-lowest/80 backdrop-blur-sm shadow-sm">
                        <div
                            class="w-10 h-10 rounded-full bg-secondary-fixed flex items-center justify-center shrink-0">
                            <span class="material-symbols-outlined text-secondary text-[22px]">confirmation_number</span>
                        </div>
                        <div class="flex flex-col">
                            <span class="font-label-md text-label-md text-on-surface font-bold">{{ number_format((int) ($stats['vouchers'] ?? 0)) }} ưu đãi</span>
                            <span class="font-body-sm text-body-sm text-on-surface-variant">Voucher đang mở</span>
                        </div>
                    </div>
                    <div
                        class="flex items-center gap-space-sm p-space-sm rounded-xl bg-surface-container-lowest/80 backdrop-blur-sm shadow-sm">
                        <div class="w-10 h-10 rounded-full bg-tertiary-fixed flex items-center justify-center shrink-0">
                            <span class="material-symbols-outlined text-tertiary text-[22px]">soup_kitchen</span>
                        </div>
                        <div class="flex flex-col">
                            <span class="font-label-md text-label-md text-on-surface font-bold">{{ number_format((int) ($stats['dishes'] ?? 0)) }} món</span>
                            <span class="font-body-sm text-body-sm text-on-surface-variant">Thực đơn tươi mỗi ngày</span>
                        </div>
                    </div>
                </div>
            </div>
            <!-- Hero Visual Showcase (Col 5 Bento) -->
            <div class="col-span-12 lg:col-span-5 relative">
                <div class="relative mx-auto w-full max-w-md">
                    <!-- Main Hero Image Showcase -->
                    <div
                        class="relative rounded-3xl overflow-hidden shadow-2xl bg-surface-container-high aspect-square flex items-center justify-center">
                        @if ($mainHeroDish?->image_url)
                            <img class="w-full h-full object-cover"
                                alt="{{ $mainHeroDish->name }}"
                                src="{{ $mainHeroDish->image_url }}" />
                        @else
                            <div class="w-full h-full bg-gradient-to-br from-primary-fixed to-secondary-fixed flex items-center justify-center text-primary">
                                <span class="material-symbols-outlined text-7xl">restaurant</span>
                            </div>
                        @endif
                        <!-- Floating Delivery Guarantee Tag -->
                        <div
                            class="absolute top-4 left-4 bg-surface-container-lowest/95 backdrop-blur-md px-space-md py-space-xs rounded-full shadow-lg flex items-center gap-space-xs">
                            <span class="w-2.5 h-2.5 rounded-full bg-tertiary animate-pulse"></span>
                            <span class="font-label-md text-label-md text-on-surface font-bold">Giao nhanh nóng hổi</span>
                        </div>
                        <!-- Floating Chef Signature Card -->
                        <div class="absolute -bottom-4 right-4 bg-surface-container-lowest p-space-md rounded-2xl shadow-xl flex items-center gap-space-md max-w-[260px] animate-bounce"
                            style="animation-duration: 3s;">
                            <div
                                class="w-12 h-12 rounded-xl bg-primary-fixed flex items-center justify-center shrink-0">
                                <span class="material-symbols-outlined text-primary text-[28px]">award_star</span>
                            </div>
                            <div class="flex flex-col min-w-0">
                                <span
                                    class="font-label-sm text-label-sm text-secondary-container font-extrabold uppercase tracking-wider">Món
                                    Nổi Bật</span>
                                <span class="font-label-md text-label-md text-on-surface font-bold truncate">
                                    {{ $mainHeroDish?->name ?? 'Ẩm thực tuyển chọn' }}
                                </span>
                                <span class="font-body-sm text-body-sm text-on-surface-variant truncate">
                                    {{ $mainHeroDish ? number_format((float) $mainHeroDish->price, 0, ',', '.').'đ • '.($mainHeroDish->store?->name ?? 'FoodHub') : 'Sẵn sàng phục vụ' }}
                                </span>
                            </div>
                        </div>
                    </div>
                    <!-- Overlapping Decorative Dish -->
                    @if ($secondaryHeroDish?->image_url)
                        <div
                            class="absolute -bottom-8 -left-8 w-36 h-36 rounded-2xl overflow-hidden shadow-xl ring-4 ring-surface-container-lowest hidden sm:block bg-surface-container">
                            <img class="w-full h-full object-cover"
                                alt="{{ $secondaryHeroDish->name }}"
                                src="{{ $secondaryHeroDish->image_url }}" />
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</section>
