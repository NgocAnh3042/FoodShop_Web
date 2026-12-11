@props([
    'dishId'     => null,
    'image'      => '',
    'badge'      => null,     // chữ trên huy hiệu góc trái, để null nếu không có
    'badgeStyle' => 'gold',   // fire | gold | green | orange
    'badgeIcon'  => null,     // tên icon Material Symbols, có thể bỏ trống
    'rating'     => null,
    'reviews'    => null,
    'time'       => null,
    'kcal'       => null,
    'storeName'  => null,
    'title'      => '',
    'desc'       => '',
    'oldPrice'   => null,
    'price'      => '',
    'href'       => '#',
])

@php
    $badgeStyles = [
        'fire'   => 'bg-primary text-on-primary',
        'gold'   => 'bg-secondary-container text-on-secondary-container',
        'green'  => 'bg-tertiary text-on-tertiary',
        'orange' => 'bg-primary-container text-on-primary-container',
    ];
    $badgeClass = $badgeStyles[$badgeStyle] ?? $badgeStyles['gold'];
@endphp

<article class="group bg-surface-container-lowest rounded-2xl overflow-hidden shadow-sm hover:shadow-xl hover:-translate-y-1 transition-all duration-300 flex flex-col justify-between">
    <div>
        {{-- Ảnh + huy hiệu + điểm đánh giá --}}
        <div class="relative w-full aspect-[4/3] overflow-hidden bg-surface-container flex items-center justify-center">
            @if ($image)
                <a href="{{ $href }}" class="w-full h-full block">
                    <img class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500" src="{{ $image }}" alt="{{ $title }}"/>
                </a>
            @else
                <a href="{{ $href }}" class="w-full h-full flex items-center justify-center text-primary/60">
                    <span class="material-symbols-outlined text-5xl">restaurant</span>
                </a>
            @endif

            @if ($badge)
                <div class="absolute top-3 left-3 flex flex-col gap-1.5 items-start">
                    <span class="px-2.5 py-1 rounded-full {{ $badgeClass }} font-label-sm text-label-sm uppercase font-bold tracking-wider shadow-sm flex items-center gap-1">
                        @if ($badgeIcon)
                            <span class="material-symbols-outlined text-[13px]">{{ $badgeIcon }}</span>
                        @endif
                        {{ $badge }}
                    </span>
                </div>
            @endif

            @if ($rating !== null && $rating !== '')
                <div class="absolute bottom-3 right-3 bg-inverse-surface/80 backdrop-blur-md text-inverse-on-surface px-2.5 py-1 rounded-full font-label-sm text-label-sm flex items-center gap-1">
                    <span class="material-symbols-outlined text-secondary-container text-[14px]" style="font-variation-settings: 'FILL' 1;">star</span>
                    <span class="font-bold">{{ $rating }}</span>
                    @if ($reviews)
                        <span class="opacity-75">{{ $reviews }}</span>
                    @endif
                </div>
            @endif
        </div>

        {{-- Thông tin món --}}
        <div class="p-space-md space-y-2">
            @if ($time || $storeName || $kcal)
                <div class="flex items-center justify-between text-on-surface-variant font-label-sm text-label-sm gap-2">
                    @if ($time)
                        <span class="flex items-center gap-1 shrink-0">
                            <span class="material-symbols-outlined text-[15px]">schedule</span> {{ $time }}
                        </span>
                    @endif
                    @if ($storeName)
                        <span class="flex items-center gap-1 font-medium text-primary truncate">
                            <span class="material-symbols-outlined text-[15px]">storefront</span> {{ $storeName }}
                        </span>
                    @elseif ($kcal)
                        <span class="flex items-center gap-1 font-medium text-tertiary">
                            <span class="material-symbols-outlined text-[15px]">fitness_center</span> {{ $kcal }}
                        </span>
                    @endif
                </div>
            @endif
            <h3 class="font-headline-sm text-headline-sm text-on-surface font-bold group-hover:text-primary transition-colors line-clamp-1">
                <a href="{{ $href }}">{{ $title }}</a>
            </h3>
            <p class="font-body-sm text-body-sm text-on-surface-variant line-clamp-2">{{ $desc }}</p>
        </div>
    </div>

    {{-- Giá + nút --}}
    <div class="p-space-md pt-0 flex items-center justify-between gap-2 mt-auto">
        <div>
            @if ($oldPrice)
                <span class="font-label-sm text-label-sm text-outline line-through block">{{ $oldPrice }}</span>
            @endif
            <span class="font-headline-sm text-headline-sm text-primary font-extrabold">{{ $price }}</span>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ $href }}" class="px-3 py-1.5 rounded-full bg-surface-container hover:bg-surface-container-high text-on-surface font-label-md text-label-md transition-colors">
                Xem quán
            </a>
            @if ($dishId)
                <button type="button" aria-label="Thêm vào giỏ"
                    onclick="window.foodhubCart?.openDishModal(@js($dishId))"
                    class="w-10 h-10 rounded-full bg-primary hover:bg-primary-container text-on-primary flex items-center justify-center shadow-md hover:scale-105 active:scale-95 transition-all">
                    <span class="material-symbols-outlined text-[20px]">add_shopping_cart</span>
                </button>
            @else
                <a href="{{ $href }}" aria-label="Xem món" class="w-10 h-10 rounded-full bg-primary hover:bg-primary-container text-on-primary flex items-center justify-center shadow-md hover:scale-105 active:scale-95 transition-all">
                    <span class="material-symbols-outlined text-[20px]">arrow_forward</span>
                </a>
            @endif
        </div>
    </div>
</article>
