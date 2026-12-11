@props([
    'categories' => collect(),
    'filters' => [
        'q' => '',
        'categories' => [],
        'store' => null,
        'min_price' => null,
        'max_price' => null,
        'min_rating' => null,
        'sort' => 'popular',
    ],
    'featuredVoucher' => null,
])

@php
    $selectedCats = $filters['categories'] ?? [];
    $sliderMaxPrice = $filters['max_price'] ?? 500000;
    $selectedRating = $filters['min_rating'];
@endphp

<!-- LEFT FILTER SIDEBAR (3 cols on Desktop) -->
<aside class="lg:col-span-3 flex flex-col gap-space-lg sticky top-24">
    <form action="{{ route('menu') }}" method="GET"
        class="bg-surface-container-lowest rounded-2xl p-space-lg shadow-sm space-y-space-lg"
        x-data="{ maxPrice: {{ (int) $sliderMaxPrice }} }">
        @if (!empty($filters['q']))
            <input type="hidden" name="q" value="{{ $filters['q'] }}">
        @endif
        @if (!empty($filters['sort']) && $filters['sort'] !== 'popular')
            <input type="hidden" name="sort" value="{{ $filters['sort'] }}">
        @endif
        @if (!empty($filters['store']))
            <input type="hidden" name="store" value="{{ $filters['store'] }}">
        @endif

        <!-- Filter Header & Reset -->
        <div class="flex items-center justify-between pb-space-xs">
            <div class="flex items-center gap-space-xs">
                <span class="material-symbols-outlined text-primary text-[22px]">tune</span>
                <span class="font-headline-sm text-headline-sm text-on-surface font-bold">Bộ lọc tìm kiếm</span>
            </div>
            <a class="font-label-md text-label-md text-primary hover:text-primary-container transition-colors"
                href="{{ route('menu') }}">
                Thiết lập lại
            </a>
        </div>

        <!-- Section 1: Categories -->
        <div class="space-y-space-sm">
            <span class="font-label-md text-label-md text-on-surface font-bold block uppercase tracking-wider text-xs">
                Danh mục món
            </span>
            @if ($categories->isEmpty())
                <p class="font-body-sm text-body-sm text-on-surface-variant">Chưa có danh mục nào.</p>
            @else
                <div class="flex flex-col gap-1.5 max-h-72 overflow-y-auto pr-1">
                    @foreach ($categories as $cat)
                        @php($checked = in_array($cat->name, $selectedCats, true))
                        <label
                            class="flex items-center justify-between p-2 rounded-xl {{ $checked ? 'bg-surface-container-low' : '' }} hover:bg-surface-container transition-all cursor-pointer">
                            <div class="flex items-center gap-2.5 min-w-0">
                                <span class="material-symbols-outlined text-primary text-[18px] shrink-0">restaurant_menu</span>
                                <span class="font-body-md text-body-md text-on-surface font-medium truncate">{{ $cat->name }}</span>
                                <span class="font-label-sm text-label-sm text-on-surface-variant">({{ $cat->dish_count }})</span>
                            </div>
                            <input name="categories[]" value="{{ $cat->name }}" @checked($checked)
                                class="w-4 h-4 accent-primary rounded cursor-pointer shrink-0" type="checkbox" />
                        </label>
                    @endforeach
                </div>
            @endif
        </div>

        <!-- Section 2: Price Range Slider -->
        <div class="space-y-space-sm pt-space-xs">
            <div class="flex items-center justify-between">
                <span class="font-label-md text-label-md text-on-surface font-bold uppercase tracking-wider text-xs">
                    Giá tối đa (VNĐ)
                </span>
                <span class="font-label-md text-label-md text-primary font-bold"
                    x-text="new Intl.NumberFormat('vi-VN').format(maxPrice) + 'đ'">
                    {{ number_format((int) $sliderMaxPrice, 0, ',', '.') }}đ
                </span>
            </div>
            <div class="pt-2">
                <input name="max_price" x-model.number="maxPrice"
                    class="w-full accent-primary h-2 bg-surface-container rounded-lg cursor-pointer"
                    max="500000" min="0" step="10000" type="range" value="{{ (int) $sliderMaxPrice }}" />
                <div
                    class="flex justify-between items-center text-on-surface-variant font-label-sm text-label-sm pt-1.5">
                    <span>0đ</span>
                    <span>250.000đ</span>
                    <span>500.000đ</span>
                </div>
            </div>
            <!-- Quick price pill buttons -->
            <div class="grid grid-cols-3 gap-1.5 pt-1">
                <a href="{{ route('menu', array_filter(['q' => $filters['q'] ?? null, 'categories' => $selectedCats ?: null, 'max_price' => 50000])) }}"
                    class="py-1 px-2 text-center rounded-lg bg-surface-container-low hover:bg-surface-container font-label-sm text-label-sm text-on-surface transition-colors">
                    Dưới 50k
                </a>
                <a href="{{ route('menu', array_filter(['q' => $filters['q'] ?? null, 'categories' => $selectedCats ?: null, 'min_price' => 50000, 'max_price' => 150000])) }}"
                    class="py-1 px-2 text-center rounded-lg bg-surface-container-low hover:bg-surface-container font-label-sm text-label-sm text-on-surface transition-colors">
                    50k - 150k
                </a>
                <a href="{{ route('menu', array_filter(['q' => $filters['q'] ?? null, 'categories' => $selectedCats ?: null, 'min_price' => 150000])) }}"
                    class="py-1 px-2 text-center rounded-lg bg-surface-container-low hover:bg-surface-container font-label-sm text-label-sm text-on-surface transition-colors">
                    Trên 150k
                </a>
            </div>
        </div>

        <!-- Section 3: Rating (Đánh giá) -->
        <div class="space-y-space-sm pt-space-xs">
            <span class="font-label-md text-label-md text-on-surface font-bold uppercase tracking-wider text-xs">
                Đánh giá chất lượng
            </span>
            <div class="space-y-1.5">
                <label
                    class="flex items-center justify-between p-2 rounded-xl {{ empty($selectedRating) ? 'bg-surface-container-low' : '' }} hover:bg-surface-container cursor-pointer transition-colors">
                    <span class="font-label-md text-label-md text-on-surface font-semibold">Tất cả đánh giá</span>
                    <input class="w-4 h-4 accent-primary cursor-pointer" name="min_rating" value=""
                        @checked(empty($selectedRating)) type="radio" />
                </label>
                <label
                    class="flex items-center justify-between p-2 rounded-xl {{ $selectedRating == 4.5 ? 'bg-surface-container-low' : '' }} hover:bg-surface-container cursor-pointer transition-colors">
                    <div class="flex items-center gap-1.5 text-secondary-container">
                        <span class="material-symbols-outlined text-[18px]"
                            style="font-variation-settings: 'FILL' 1;">star</span>
                        <span class="font-label-md text-label-md text-on-surface font-semibold">Từ 4.5 sao trở lên</span>
                    </div>
                    <input class="w-4 h-4 accent-primary cursor-pointer" name="min_rating" value="4.5"
                        @checked($selectedRating == 4.5) type="radio" />
                </label>
                <label
                    class="flex items-center justify-between p-2 rounded-xl {{ $selectedRating == 4.0 ? 'bg-surface-container-low' : '' }} hover:bg-surface-container cursor-pointer transition-colors">
                    <div class="flex items-center gap-1.5 text-secondary-container">
                        <span class="material-symbols-outlined text-[18px]"
                            style="font-variation-settings: 'FILL' 1;">star</span>
                        <span class="font-label-md text-label-md text-on-surface font-semibold">Từ 4.0 sao trở lên</span>
                    </div>
                    <input class="w-4 h-4 accent-primary cursor-pointer" name="min_rating" value="4.0"
                        @checked($selectedRating == 4.0) type="radio" />
                </label>
            </div>
        </div>

        <button type="submit"
            class="w-full py-2.5 rounded-full bg-primary hover:bg-primary-container text-on-primary font-label-lg text-label-lg font-bold shadow-md transition-all">
            Áp dụng bộ lọc
        </button>

        <!-- Quick Promo Small Banner -->
        @if ($featuredVoucher)
            <a href="{{ route('deals') }}"
                class="block p-space-md rounded-xl bg-gradient-to-br from-primary-fixed to-secondary-fixed text-on-primary-fixed space-y-1 hover:opacity-95 transition-opacity">
                <span class="font-label-sm text-label-sm uppercase font-extrabold tracking-wider block">Ưu đãi nổi bật</span>
                <p class="font-headline-sm text-headline-sm font-bold leading-tight">
                    Mã "{{ $featuredVoucher->code }}"
                </p>
                <p class="font-body-sm text-body-sm opacity-90">
                    {{ $featuredVoucher->title }} • Đơn từ {{ number_format((float) $featuredVoucher->min_order_amount, 0, ',', '.') }}đ
                </p>
            </a>
        @endif
    </form>
</aside>
