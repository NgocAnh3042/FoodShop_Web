@props([
    'dishes' => collect(),
])

@if ($dishes->isEmpty())
    <div class="bg-surface-container-lowest rounded-2xl p-10 text-center shadow-sm">
        <span class="material-symbols-outlined text-5xl text-outline">search_off</span>
        <h3 class="font-headline-sm text-headline-sm text-on-surface font-bold mt-3">Không tìm thấy món ăn phù hợp</h3>
        <p class="font-body-md text-body-md text-on-surface-variant mt-1">
            Thử thay đổi từ khóa, khoảng giá hoặc thiết lập lại bộ lọc để xem toàn bộ thực đơn.
        </p>
        <a href="{{ route('menu') }}"
            class="inline-flex items-center gap-2 mt-4 px-5 py-2.5 rounded-full bg-primary text-on-primary font-label-md font-bold hover:bg-primary-container transition-colors">
            <span class="material-symbols-outlined text-[18px]">refresh</span>
            <span>Xem toàn bộ thực đơn</span>
        </a>
    </div>
@else
    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-space-lg">
        @foreach ($dishes as $dish)
            @php
                $price = (float) $dish->price;
                $orig = $dish->original_price !== null ? (float) $dish->original_price : null;
                $hasDiscount = $orig !== null && $orig > $price && $orig > 0;
                $badge = $hasDiscount
                    ? '-'.round((($orig - $price) / $orig) * 100).'%'
                    : ($dish->category?->name);
                $badgeStyle = $hasDiscount ? 'fire' : 'gold';
                $timeText = $dish->prep_minutes ? $dish->prep_minutes.' phút' : null;
                $ratingText = $dish->rating_avg !== null ? number_format((float) $dish->rating_avg, 1) : null;
                $reviewsText = $dish->rating_count !== null ? '('.number_format((int) $dish->rating_count).')' : null;
            @endphp
            <x-customer.cards.food-card
                :dish-id="$dish->id"
                :image="$dish->image_url ?? ''"
                :badge="$badge"
                :badge-style="$badgeStyle"
                :rating="$ratingText"
                :reviews="$reviewsText"
                :time="$timeText"
                :store-name="$dish->store?->name"
                :title="$dish->name"
                :desc="$dish->description ?: ($dish->category?->name ?? 'Món ngon tại FoodHub')"
                :old-price="$hasDiscount ? number_format($orig, 0, ',', '.').'đ' : null"
                :price="number_format($price, 0, ',', '.').'đ'"
                :href="route('shop.show', $dish->store_id)" />
        @endforeach
    </div>
@endif
