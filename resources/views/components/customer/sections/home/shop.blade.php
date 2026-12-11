@props([
    'stores' => collect(),
])

<section class="w-full bg-surface-container-low py-space-xl">
    <div class="max-w-7xl mx-auto px-gutter">
        <div class="flex items-center justify-between pb-space-lg">
            <div class="flex flex-col">
                <div class="flex items-center gap-space-xs">
                    <span class="material-symbols-outlined text-secondary text-[22px]">stars</span>
                    <span class="font-label-sm text-label-sm text-secondary font-extrabold uppercase tracking-wider">Lựa
                        Chọn Chất Lượng</span>
                </div>
                <h2 class="font-headline-lg text-headline-lg text-on-surface font-extrabold tracking-tight">Quán Ngon Đề
                    Xuất Hàng Đầu</h2>
            </div>
            <a href="{{ route('menu') }}"
                class="font-label-lg text-label-lg text-primary hover:text-primary-container flex items-center gap-1 font-bold group transition-colors">
                <span>Khám phá món</span>
                <span class="material-symbols-outlined text-[20px] group-hover:translate-x-1 transition-transform">arrow_forward</span>
            </a>
        </div>

        @if ($stores->isEmpty())
            <div class="rounded-2xl bg-surface-container-lowest p-8 text-center text-on-surface-variant shadow-sm">
                Hiện chưa có quán ăn đối tác nào đang hoạt động.
            </div>
        @else
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-space-lg">
                @foreach ($stores as $store)
                    @php
                        $categoryLabel = $store->categories->first()?->name
                            ?: ($store->dishes_count ? $store->dishes_count.' món sẵn có' : 'Đối tác FoodHub');
                        $locationLabel = $store->district ?: ($store->city ?: ($store->address_line ?: null));
                        $timeLabel = $store->delivery_time ?? ($store->avg_prep_minutes ? $store->avg_prep_minutes.' phút' : null);
                        $badgeLabel = $store->is_open === null ? null : ($store->is_open ? 'Đang mở cửa' : 'Tạm đóng');
                        $ratingLabel = $store->rating_avg !== null ? number_format((float) $store->rating_avg, 1) : null;
                        $reviewsLabel = $store->rating_count !== null ? '('.number_format((int) $store->rating_count).')' : null;
                    @endphp
                    <x-customer.cards.shop-card
                        :slug="$store->id"
                        :image="$store->cover_url ?: ($store->logo_url ?: '')"
                        :badge="$badgeLabel"
                        :badgeColor="$store->is_open ? 'bg-tertiary' : 'bg-outline'"
                        :category="$categoryLabel"
                        :distance="$locationLabel"
                        :name="$store->name"
                        :rating="$ratingLabel"
                        :reviews="$reviewsLabel"
                        :time="$timeLabel" />
                @endforeach
            </div>
        @endif
    </div>
</section>
