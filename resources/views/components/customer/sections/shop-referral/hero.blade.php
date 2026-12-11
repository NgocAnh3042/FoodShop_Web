@props([
    'store',
    'dishesCount' => 0,
    'referralCode' => null,
])

@php
    $coverUrl = $store->cover_url ?: '';
    $logoUrl = $store->logo_url ?: ($store->cover_url ?: '');
    $locationLabel = collect([$store->district, $store->city])->filter()->implode(', ');
    $openTime = $store->open_time ? substr((string) $store->open_time, 0, 5) : null;
    $closeTime = $store->close_time ? substr((string) $store->close_time, 0, 5) : null;
    $hoursText = ($openTime && $closeTime) ? $openTime.' - '.$closeTime : null;
    $prepText = $store->delivery_time ?? ($store->avg_prep_minutes ? $store->avg_prep_minutes.' phút' : null);
@endphp

<section class="relative w-full overflow-hidden bg-surface-container-low pb-space-lg">
    <!-- Atmospheric Ambient Glows -->
    <div class="absolute -top-32 -left-32 w-96 h-96 rounded-full bg-primary/10 blur-3xl pointer-events-none"></div>
    <div class="absolute top-12 right-0 w-80 h-80 rounded-full bg-secondary-container/15 blur-3xl pointer-events-none">
    </div>
    <!-- Shop Cover Banner -->
    <div class="max-w-7xl mx-auto px-gutter pt-space-md">
        <div class="relative w-full h-64 md:h-80 rounded-3xl overflow-hidden shadow-md bg-surface-container flex items-center justify-center">
            @if ($coverUrl)
                <img alt="{{ $store->name }}" class="w-full h-full object-cover" src="{{ $coverUrl }}" />
            @else
                <div class="w-full h-full bg-gradient-to-br from-primary-fixed via-surface-container-high to-secondary-fixed flex items-center justify-center text-primary/60">
                    <span class="material-symbols-outlined text-7xl">storefront</span>
                </div>
            @endif
            <div class="absolute inset-0 bg-gradient-to-t from-inverse-surface/85 via-inverse-surface/30 to-transparent">
            </div>
            <!-- Badges on Cover -->
            <div class="absolute top-4 left-4 flex flex-wrap items-center gap-space-xs">
                <span
                    class="px-space-md py-1 rounded-full bg-surface-container-lowest/90 backdrop-blur-md text-on-surface font-label-md text-label-md shadow-sm flex items-center gap-1">
                    <span class="material-symbols-outlined text-tertiary text-[18px]">verified</span>
                    {{ $store->merchant?->brand_name ?: 'Đối tác FoodHub' }}
                </span>
                <span
                    class="px-space-md py-1 rounded-full bg-primary text-on-primary font-label-md text-label-md shadow-sm flex items-center gap-1">
                    <span class="material-symbols-outlined text-[16px]">restaurant_menu</span>
                    {{ number_format((int) $dishesCount) }} món đang bán
                </span>
            </div>
            @if ($store->is_open !== null)
                <div
                    class="absolute bottom-4 right-4 hidden md:flex items-center gap-2 bg-surface/90 backdrop-blur-md px-space-md py-1.5 rounded-full shadow-sm">
                    <span class="w-2.5 h-2.5 rounded-full {{ $store->is_open ? 'bg-tertiary animate-pulse' : 'bg-outline' }}"></span>
                    <span class="font-label-md text-label-md text-on-surface font-semibold">
                        {{ $store->is_open ? 'Đang nhận đơn' : 'Tạm đóng cửa' }}
                    </span>
                </div>
            @endif
        </div>
    </div>

    <!-- Shop Profile Floating Identity Card -->
    <div class="max-w-7xl mx-auto px-gutter -mt-16 md:-mt-20 relative z-10">
        <div
            class="bg-surface-container-lowest rounded-3xl p-space-md md:p-space-lg shadow-xl flex flex-col md:flex-row md:items-center justify-between gap-space-lg">
            <!-- Shop Identity Details -->
            <div class="flex items-start md:items-center gap-space-md min-w-0">
                <div class="relative shrink-0">
                    @if ($logoUrl)
                        <img alt="{{ $store->name }}"
                            class="w-20 h-20 md:w-24 md:h-24 rounded-2xl object-cover shadow-md shadow-primary/10"
                            src="{{ $logoUrl }}" />
                    @else
                        <div class="w-20 h-20 md:w-24 md:h-24 rounded-2xl bg-primary-fixed text-primary flex items-center justify-center shadow-md shadow-primary/10">
                            <span class="material-symbols-outlined text-4xl">storefront</span>
                        </div>
                    @endif
                    @if ($store->is_open !== null)
                        <span
                            class="absolute -bottom-1 -right-1 w-6 h-6 rounded-full {{ $store->is_open ? 'bg-tertiary text-on-tertiary' : 'bg-outline text-white' }} flex items-center justify-center shadow">
                            <span class="material-symbols-outlined text-[15px]">{{ $store->is_open ? 'check' : 'schedule' }}</span>
                        </span>
                    @endif
                </div>
                <div class="flex flex-col gap-1.5 min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <h1 class="font-headline-lg text-headline-lg text-on-surface font-extrabold tracking-tight">{{ $store->name }}</h1>
                        @if ($locationLabel !== '')
                            <span
                                class="px-2.5 py-0.5 rounded-full bg-surface-container text-on-surface-variant font-label-sm text-label-sm">
                                {{ $locationLabel }}
                            </span>
                        @endif
                    </div>

                    @if ($store->description)
                        <p class="font-body-sm text-body-sm text-on-surface-variant line-clamp-2 max-w-2xl">
                            {{ $store->description }}
                        </p>
                    @endif

                    <!-- Meta tags -->
                    <div
                        class="flex flex-wrap items-center gap-y-1 gap-x-4 font-body-sm text-body-sm text-on-surface-variant">
                        @if ($store->rating_avg !== null)
                            <div class="flex items-center gap-1 text-secondary font-bold">
                                <span class="material-symbols-outlined text-secondary-container text-[18px]"
                                    style="font-variation-settings: 'FILL' 1;">star</span>
                                <span class="font-label-lg text-label-lg">{{ number_format((float) $store->rating_avg, 1) }}</span>
                                @if ($store->rating_count !== null)
                                    <span class="font-body-sm text-body-sm text-on-surface-variant font-normal">({{ number_format((int) $store->rating_count) }} đánh giá)</span>
                                @endif
                            </div>
                        @endif
                        @if ($store->is_open !== null || $hoursText !== null)
                            <div class="flex items-center gap-1 {{ ($store->is_open ?? true) ? 'text-tertiary' : 'text-error' }} font-semibold">
                                <span class="material-symbols-outlined text-[18px]">schedule</span>
                                <span>
                                    @if ($store->is_open !== null && $hoursText !== null)
                                        {{ $store->is_open ? 'Đang mở cửa' : 'Tạm đóng cửa' }} • {{ $hoursText }}
                                    @elseif ($store->is_open !== null)
                                        {{ $store->is_open ? 'Đang mở cửa' : 'Tạm đóng cửa' }}
                                    @else
                                        {{ $hoursText }}
                                    @endif
                                </span>
                            </div>
                        @endif
                        @if ($prepText !== null)
                            <div class="flex items-center gap-1">
                                <span class="material-symbols-outlined text-primary text-[18px]">bolt</span>
                                <span>Giao dự kiến ~{{ $prepText }}</span>
                            </div>
                        @endif
                        @if ($store->address_line)
                            <div class="flex items-center gap-1">
                                <span class="material-symbols-outlined text-primary text-[18px]">location_on</span>
                                <span class="truncate max-w-xs">{{ $store->address_line }}</span>
                            </div>
                        @endif
                        @if ($store->phone)
                            <div class="flex items-center gap-1">
                                <span class="material-symbols-outlined text-primary text-[18px]">call</span>
                                <span>{{ $store->phone }}</span>
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            <!-- Referral Chip or Quick Back Action -->
            <div class="flex flex-col sm:flex-row items-start sm:items-center gap-space-sm self-start md:self-center shrink-0">
                @if ($referralCode)
                    <div
                        class="flex items-center gap-2 px-space-md py-2.5 rounded-2xl bg-primary-fixed text-on-primary-fixed font-label-md text-label-md shadow-sm">
                        <span class="material-symbols-outlined text-[20px] text-primary">qr_code_2</span>
                        <span>Mã giới thiệu: <strong
                                class="tracking-wide uppercase text-primary font-extrabold">{{ $referralCode }}</strong></span>
                        <span
                            class="px-2 py-0.5 rounded-full bg-primary text-on-primary font-label-sm text-label-sm flex items-center gap-0.5">
                            <span class="material-symbols-outlined text-[13px]">check</span> Đã áp dụng
                        </span>
                    </div>
                @else
                    <a href="{{ route('menu') }}"
                        class="inline-flex items-center gap-1.5 px-space-md py-2.5 rounded-full bg-surface-container hover:bg-surface-container-high text-on-surface font-label-md text-label-md transition-colors">
                        <span class="material-symbols-outlined text-[18px]">arrow_back</span>
                        <span>Khám phá quán khác</span>
                    </a>
                @endif
            </div>
        </div>
    </div>

    @if ($referralCode)
        <div class="max-w-4xl mx-auto px-gutter text-center pt-space-lg pb-space-xs">
            <div
                class="inline-flex items-center gap-2 px-space-md py-1 rounded-full bg-secondary-fixed text-on-secondary-fixed font-label-md text-label-md mb-space-sm shadow-sm">
                <span class="material-symbols-outlined text-[18px]">redeem</span>
                <span>Bạn đang xem thực đơn qua mã giới thiệu {{ $referralCode }}</span>
            </div>
        </div>
    @endif
</section>
