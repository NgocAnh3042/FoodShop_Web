@props([
    'store',
    'dishes' => collect(),
    'allDishesCount' => 0,
])

@php
    $badgePalette = [
        ['label' => 'Đề xuất ⭐', 'class' => 'bg-primary text-on-primary'],
        ['label' => 'Món ngon phải thử ⭐', 'class' => 'bg-secondary text-on-secondary'],
        ['label' => 'Bán chạy 🔥', 'class' => 'bg-tertiary text-on-tertiary'],
        ['label' => 'Được yêu thích', 'class' => 'bg-secondary-container text-on-secondary-container'],
    ];
@endphp

<section class="max-w-7xl mx-auto px-gutter py-space-xl w-full" id="signature-dishes">
    <div class="flex flex-col md:flex-row md:items-end justify-between gap-space-md mb-space-lg">
        <div>
            <span class="font-label-sm text-label-sm text-primary uppercase font-bold tracking-widest">
                {{ $store->merchant?->brand_name ?: 'Tinh hoa ẩm thực' }}
            </span>
            <h2 class="font-headline-lg text-headline-lg text-on-surface font-extrabold mt-1">Món nổi bật của quán</h2>
            <p class="font-body-md text-body-md text-on-surface-variant mt-1">
                {{ $store->description ?: 'Những món ăn được thực khách đánh giá cao và gọi nhiều nhất tại '.$store->name.'.' }}
            </p>
        </div>
        <a class="inline-flex items-center gap-1 text-primary font-label-lg text-label-lg font-bold hover:underline shrink-0"
            href="#shop-menu">
            <span>Xem toàn bộ {{ number_format((int) $allDishesCount) }} món ăn của quán {{ $store->name }}</span>
            <span class="material-symbols-outlined text-[20px]">arrow_forward</span>
        </a>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-space-lg">
        @foreach ($dishes as $index => $dish)
            @php
                $price = (float) $dish->price;
                $orig = $dish->original_price !== null ? (float) $dish->original_price : null;
                $hasDiscount = $orig !== null && $orig > $price && $orig > 0;
                $preset = $badgePalette[$index % count($badgePalette)];
                $badge = $hasDiscount ? '-'.round((($orig - $price) / $orig) * 100).'%' : $preset['label'];
                $badgeClass = $hasDiscount ? 'bg-primary text-on-primary' : $preset['class'];
                $note = $hasDiscount ? number_format($orig, 0, ',', '.').'đ' : null;
                $noteClass = $hasDiscount ? 'text-outline line-through mt-0.5 leading-none' : 'text-outline';
                $prepTime = $dish->prep_minutes ? $dish->prep_minutes.' phút' : null;
                $rating = $dish->rating_avg !== null ? number_format((float) $dish->rating_avg, 1) : null;
            @endphp
            <x-customer.cards.featured-dish-card
                :dish-id="$dish->id"
                :name="$dish->name"
                :image="$dish->image_url ?? ''"
                :alt="$dish->name"
                :badge="$badge"
                :badge-class="$badgeClass"
                :rating="$rating"
                :description="$dish->description ?: ($dish->category?->name ?? 'Món đặc sắc tại quán')"
                :price="number_format($price, 0, ',', '.').'đ'"
                :note="$note"
                :note-class="$noteClass"
                :category="$dish->category?->name"
                :prep-time="$prepTime" />
        @endforeach
    </div>
</section>
