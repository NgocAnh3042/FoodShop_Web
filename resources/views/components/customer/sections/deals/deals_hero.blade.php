@props([
    'vouchersCount' => 0,
    'storesCount' => 0,
    'heroVoucher' => null,
    'heroDish' => null,
])

<!-- Hero Banner: Visual Gastronomy Feast -->
<section class="relative w-full overflow-hidden bg-surface-container-low pt-8 pb-12">
    <!-- Ambient glow shapes -->
    <div class="absolute -top-24 -left-24 w-96 h-96 rounded-full bg-primary/10 blur-3xl pointer-events-none"></div>
    <div class="absolute top-1/2 -right-20 w-80 h-80 rounded-full bg-secondary-container/20 blur-3xl pointer-events-none"></div>
    <div class="max-w-7xl mx-auto px-gutter relative z-10">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
            <!-- Hero Left Typography & CTA -->
            <div class="lg:col-span-7 flex flex-col gap-4">
                <div class="inline-flex items-center gap-2 self-start px-3.5 py-1.5 rounded-full bg-primary-fixed text-on-primary-fixed shadow-sm">
                    <span class="material-symbols-outlined text-sm font-bold text-primary">bolt</span>
                    <span class="font-label-sm uppercase tracking-wider font-extrabold text-primary">Siêu Hội Ưu Đãi FoodHub</span>
                </div>
                <h1 class="font-display-lg text-display-lg text-on-surface leading-tight tracking-tight">
                    Đại tiệc món ngon <br />
                    <span class="text-primary-container relative inline-block">
                        Săn mã giảm giá hot
                        <svg class="absolute -bottom-2 left-0 w-full h-3 text-secondary-container/60" fill="none"
                            preserveaspectratio="none" viewbox="0 0 200 8">
                            <path d="M0 6C50 0 150 0 200 6" stroke="currentColor" stroke-linecap="round"
                                stroke-width="5"></path>
                        </svg>
                    </span>
                    hôm nay!
                </h1>
                <p class="font-body-lg text-body-lg text-on-surface-variant max-w-xl">
                    Tổng hợp {{ number_format((int) $vouchersCount) }} mã giảm giá &amp; freeship đang có hiệu lực từ
                    {{ number_format((int) $storesCount) }} quán đối tác trên hệ thống FoodHub.
                </p>
                <!-- Quick Stats Pills -->
                <div class="grid grid-cols-3 gap-3 pt-2 max-w-md">
                    <div class="bg-surface-container-lowest p-3 rounded-2xl shadow-sm flex flex-col">
                        <span class="font-headline-md text-headline-md text-primary font-extrabold">{{ number_format((int) $vouchersCount) }}</span>
                        <span class="font-label-sm text-label-sm text-on-surface-variant">Mã đang hoạt động</span>
                    </div>
                    <div class="bg-surface-container-lowest p-3 rounded-2xl shadow-sm flex flex-col">
                        <span class="font-headline-md text-headline-md text-tertiary font-extrabold">Freeship</span>
                        <span class="font-label-sm text-label-sm text-on-surface-variant">Giao hàng tiết kiệm</span>
                    </div>
                    <div class="bg-surface-container-lowest p-3 rounded-2xl shadow-sm flex flex-col">
                        <span class="font-headline-md text-headline-md text-secondary font-extrabold">{{ number_format((int) $storesCount) }}</span>
                        <span class="font-label-sm text-label-sm text-on-surface-variant">Quán đối tác</span>
                    </div>
                </div>
                <!-- Fast voucher copy in hero -->
                @if ($heroVoucher)
                    <div class="pt-2 flex flex-wrap items-center gap-3">
                        <div class="flex items-center gap-2 bg-surface-container-lowest px-4 py-2.5 rounded-full shadow-sm">
                            <span class="material-symbols-outlined text-primary text-xl">confirmation_number</span>
                            <span class="font-label-md text-label-md text-on-surface">Mã nổi bật:
                                <strong class="font-mono text-primary font-extrabold">{{ $heroVoucher->code }}</strong></span>
                            <button
                                class="ml-2 px-3 py-1 bg-primary text-on-primary rounded-full font-label-sm text-label-sm hover:bg-primary-container transition-all"
                                onclick="copyCode(this, @js($heroVoucher->code))">
                                Sao chép
                            </button>
                        </div>
                        <span class="font-body-sm text-body-sm text-on-surface-variant">
                            Áp dụng cho đơn từ {{ number_format((float) $heroVoucher->min_order_amount, 0, ',', '.') }}đ
                        </span>
                    </div>
                @endif
            </div>
            <!-- Hero Right Imagery Composition -->
            <div class="lg:col-span-5 relative">
                <div class="relative w-full aspect-[4/3] rounded-3xl overflow-hidden shadow-2xl bg-surface-container flex items-center justify-center">
                    @if ($heroDish?->image_url)
                        <img class="w-full h-full object-cover transform hover:scale-105 transition-transform duration-700"
                            alt="{{ $heroDish->name }}"
                            src="{{ $heroDish->image_url }}" />
                    @else
                        <div class="w-full h-full bg-gradient-to-br from-primary-fixed to-secondary-fixed flex items-center justify-center text-primary">
                            <span class="material-symbols-outlined text-7xl">local_offer</span>
                        </div>
                    @endif
                    <div class="absolute inset-0 bg-gradient-to-t from-black/60 via-transparent to-transparent"></div>
                    <div class="absolute top-4 left-4 bg-primary text-on-primary px-3.5 py-1.5 rounded-full font-label-md text-label-md flex items-center gap-1.5 shadow-lg">
                        <span class="material-symbols-outlined text-base">verified</span>
                        <span>Độc quyền FoodHub</span>
                    </div>
                    @if ($heroDish)
                        <div class="absolute bottom-4 left-4 right-4 bg-surface-container-lowest/95 backdrop-blur-md p-3.5 rounded-2xl flex items-center justify-between shadow-xl">
                            <div class="flex items-center gap-3 min-w-0">
                                <div class="w-12 h-12 rounded-xl bg-primary-fixed flex items-center justify-center shrink-0 text-primary">
                                    <span class="material-symbols-outlined text-2xl">restaurant</span>
                                </div>
                                <div class="flex flex-col min-w-0">
                                    <span class="font-headline-sm text-headline-sm text-on-surface truncate">{{ $heroDish->name }}</span>
                                    @if ($heroDish->rating_avg !== null || $heroDish->store?->name)
                                        <span class="font-body-sm text-body-sm text-on-surface-variant flex items-center gap-1 truncate">
                                            @if ($heroDish->rating_avg !== null)
                                                <span class="material-symbols-outlined text-amber-500 text-sm" style="font-variation-settings: 'FILL' 1;">star</span>
                                                {{ number_format((float) $heroDish->rating_avg, 1) }}
                                                @if ($heroDish->store?->name)
                                                    •
                                                @endif
                                            @endif
                                            {{ $heroDish->store?->name ?? '' }}
                                        </span>
                                    @endif
                                </div>
                            </div>
                            <div class="text-right shrink-0">
                                @if ($heroDish->original_price && (float) $heroDish->original_price > (float) $heroDish->price)
                                    <span class="font-label-sm text-label-sm text-outline line-through block">
                                        {{ number_format((float) $heroDish->original_price, 0, ',', '.') }}đ
                                    </span>
                                @endif
                                <span class="font-headline-md text-headline-md text-primary font-bold">
                                    {{ number_format((float) $heroDish->price, 0, ',', '.') }}đ
                                </span>
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</section>
