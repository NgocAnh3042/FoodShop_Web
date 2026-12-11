@props([
    'dishes' => collect(),
    'categories' => collect(),
])

<section class="w-full max-w-7xl mx-auto px-gutter py-space-xl" x-data="{ activeCat: 'all' }">
    <!-- Tiêu đề & Tab lọc -->
    <div class="flex flex-col md:flex-row md:items-end justify-between gap-space-sm pb-space-lg">
        <div class="flex flex-col">
            <span class="font-label-sm text-label-sm text-primary uppercase font-extrabold tracking-wider">Xu Hướng Đặt
                Nhiều</span>
            <h2 class="font-headline-lg text-headline-lg text-on-surface font-extrabold tracking-tight">Món Ăn
                Nổi Bật Hôm Nay</h2>
        </div>

        <!-- Filter Tabs -->
        <div class="flex items-center gap-space-xs overflow-x-auto pb-2 md:pb-0">
            <button type="button"
                @click="activeCat = 'all'"
                :class="activeCat === 'all' ? 'bg-primary text-on-primary shadow-sm' : 'bg-surface-container hover:bg-surface-container-high text-on-surface-variant'"
                class="px-space-md py-1.5 rounded-full font-label-md text-label-md transition-colors shrink-0">
                Tất cả
            </button>
            @foreach ($categories as $catName)
                <button type="button"
                    @click="activeCat = @js($catName)"
                    :class="activeCat === @js($catName) ? 'bg-primary text-on-primary shadow-sm' : 'bg-surface-container hover:bg-surface-container-high text-on-surface-variant'"
                    class="px-space-md py-1.5 rounded-full font-label-md text-label-md transition-colors shrink-0">
                    {{ $catName }}
                </button>
            @endforeach
            <a href="{{ route('menu') }}"
                class="px-space-md py-1.5 rounded-full bg-primary-fixed text-on-primary-fixed font-label-md text-label-md hover:opacity-90 transition-opacity shrink-0">
                Xem tất cả →
            </a>
        </div>
    </div>

    @if ($dishes->isEmpty())
        <div class="rounded-2xl bg-surface-container-low p-8 text-center text-on-surface-variant">
            Chưa có món ăn nào khả dụng hôm nay.
        </div>
    @else
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-space-lg">
            @foreach ($dishes as $dish)
                @php
                    $catName = $dish->category?->name ?? 'Đặc sản';
                    $price = (float) $dish->price;
                    $orig = $dish->original_price !== null ? (float) $dish->original_price : null;
                    $hasDiscount = $orig !== null && $orig > $price && $orig > 0;
                    $badge = $hasDiscount
                        ? '-'.round((($orig - $price) / $orig) * 100).'%'
                        : (($dish->rating_count ?? 0) > 0 ? 'Đánh giá cao' : '');
                    $rating = $dish->rating_avg !== null ? number_format((float) $dish->rating_avg, 1) : null;
                @endphp
                <div x-show="activeCat === 'all' || activeCat === @js($catName)" class="h-full">
                    <x-customer.cards.product-card
                        :dish-id="$dish->id"
                        :image="$dish->image_url ?? ''"
                        :category="$dish->store?->name ?? $catName"
                        :rating="$rating"
                        :title="$dish->name"
                        :desc="$dish->description ?: $catName"
                        :price="number_format($price, 0, ',', '.').'đ'"
                        :old-price="$hasDiscount ? number_format($orig, 0, ',', '.').'đ' : null"
                        :badge="$badge"
                        badgeBg="bg-secondary-container text-on-secondary-container"
                        :href="route('shop.show', $dish->store_id)" />
                </div>
            @endforeach
        </div>
    @endif
</section>
