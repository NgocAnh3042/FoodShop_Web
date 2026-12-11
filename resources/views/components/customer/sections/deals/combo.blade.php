@props([
    'dishes' => collect(),
])

@php
    $colors = ['primary', 'secondary', 'tertiary', 'orange'];
@endphp

<section class="flex flex-col gap-6 pt-4">
    <div class="flex flex-col md:flex-row md:items-end justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 text-primary font-label-sm uppercase tracking-wider font-bold">
                <span class="material-symbols-outlined text-lg">local_fire_department</span>
                <span>Món ngon đề xuất hôm nay</span>
            </div>
            <h2 class="font-headline-lg text-headline-lg text-on-surface mt-1">Món nổi bật &amp; Combo ưu đãi
            </h2>
        </div>
        <a class="self-start md:self-auto flex items-center gap-1 text-primary hover:text-primary-container font-label-lg text-label-lg transition-colors"
            href="{{ route('menu') }}">
            <span>Xem tất cả thực đơn</span>
            <span class="material-symbols-outlined text-lg">arrow_forward</span>
        </a>
    </div>

    @if ($dishes->isEmpty())
        <div class="bg-surface-container-lowest rounded-2xl p-8 text-center text-on-surface-variant shadow-sm">
            Chưa có món ăn ưu đãi nào khả dụng.
        </div>
    @else
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
            @foreach ($dishes as $index => $dish)
                @php
                    $price = (float) $dish->price;
                    $orig = $dish->original_price !== null ? (float) $dish->original_price : null;
                    $hasDiscount = $orig !== null && $orig > $price && $orig > 0;
                    $discount = $hasDiscount ? '-'.round((($orig - $price) / $orig) * 100).'%' : null;
                    $typeLabel = ($dish->store?->name ? $dish->store->name : 'FoodHub')
                        .($dish->category?->name ? ' • '.$dish->category->name : '');
                    $ratingText = $dish->rating_avg !== null
                        ? number_format((float) $dish->rating_avg, 1).($dish->rating_count !== null ? ' ('.number_format((int) $dish->rating_count).')' : '')
                        : null;
                @endphp
                <x-customer.cards.combo-card
                    :dish-id="$dish->id"
                    :image="$dish->image_url ?? ''"
                    :discount="$discount"
                    :rating="$ratingText"
                    :type="$typeLabel"
                    :color="$colors[$index % count($colors)]"
                    :title="$dish->name"
                    :desc="$dish->description ?: ($dish->category?->name ?? 'Món ngon tại quán')"
                    :old-price="$hasDiscount ? number_format($orig, 0, ',', '.').'đ' : null"
                    :price="number_format($price, 0, ',', '.').'đ'"
                    :href="route('shop.show', $dish->store_id)" />
            @endforeach
        </div>
    @endif
</section>
