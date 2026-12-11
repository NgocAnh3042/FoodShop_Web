@props([
    'flashDeals' => collect(),
])

<section class="w-full max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
    <div
        class="bg-gradient-to-r from-amber-700 via-orange-600 to-amber-500 rounded-3xl p-6 md:p-10 text-white relative overflow-hidden shadow-xl">

        <!-- Họa tiết nền trang trí -->
        <svg class="absolute -right-16 -top-16 w-80 h-80 text-white/10 pointer-events-none" fill="currentColor"
            viewBox="0 0 200 200">
            <path
                d="M45.7,-64.8C58.9,-54.6,69.1,-41.2,74.5,-26.1C79.8,-11,80.4,5.9,74.8,20.4C69.3,34.9,57.7,47.1,44.2,56.7C30.7,66.4,15.3,73.5,-1.2,75.1C-17.7,76.8,-35.4,72.9,-49.2,63.1C-63,53.4,-72.9,37.8,-77.4,20.7C-81.9,3.6,-81,-15.1,-73.4,-30.3C-65.7,-45.5,-51.4,-57.2,-36.4,-66.6C-21.4,-76,-5.7,-83.1,4.9,-89.9C15.6,-96.7,32.5,-75,45.7,-64.8Z"
                transform="translate(100 100)"></path>
        </svg>

        <!-- Tiêu đề & Bộ đếm thời gian -->
        <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 relative z-10 pb-8">
            <div class="flex flex-col gap-1">
                <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-white/20 backdrop-blur-md w-fit">
                    <span class="text-amber-300 text-lg animate-pulse">⚡</span>
                    <span class="text-xs uppercase font-extrabold tracking-wider text-amber-200">Chớp Nhoáng Giờ
                        Vàng</span>
                </div>
                <h2 class="text-2xl sm:text-3xl font-extrabold tracking-tight">Món Ngon Nổi Bật &amp; Giá Tốt Hôm Nay</h2>
                <p class="text-sm text-white/90">Tuyển chọn những món được yêu thích và ưu đãi mới nhất từ các quán đối tác</p>
            </div>

            <!-- Bộ đếm ngược thời gian -->
            <div
                class="flex items-center gap-2 bg-black/20 backdrop-blur-md px-4 py-2.5 rounded-2xl self-start md:self-auto">
                <span class="text-sm text-white/90 font-medium">Kết thúc sau:</span>
                <div class="flex items-center gap-1 text-base font-black text-amber-300">
                    <span class="bg-black/40 px-2 py-1 rounded-md" id="cd-hours">02</span>
                    <span>:</span>
                    <span class="bg-black/40 px-2 py-1 rounded-md" id="cd-mins">47</span>
                    <span>:</span>
                    <span class="bg-black/40 px-2 py-1 rounded-md" id="cd-secs">39</span>
                </div>
            </div>
        </div>

        @if ($flashDeals->isEmpty())
            <div class="relative z-10 rounded-2xl bg-white/15 backdrop-blur-md p-8 text-center">
                <p class="font-bold text-lg">Chưa có món nổi bật nào khả dụng.</p>
                <a href="{{ route('menu') }}" class="inline-flex items-center gap-1 mt-3 px-4 py-2 rounded-full bg-white text-orange-700 font-semibold text-sm">
                    Khám phá thực đơn
                </a>
            </div>
        @else
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 relative z-10">
                @foreach ($flashDeals as $dish)
                    @php
                        $price = (float) $dish->price;
                        $orig = $dish->original_price !== null ? (float) $dish->original_price : null;
                        $hasDiscount = $orig !== null && $orig > $price && $orig > 0;
                        $discountPct = $hasDiscount ? '-'.round((($orig - $price) / $orig) * 100).'%' : null;
                        $remaining = $dish->stock_quantity !== null ? 'Còn '.$dish->stock_quantity.' suất' : ($dish->prep_minutes ? $dish->prep_minutes.' phút' : null);
                        $descText = trim(($dish->store?->name ? $dish->store->name.' • ' : '').($dish->description ?: ($dish->category?->name ?? 'Món đặc sắc tại quán')));
                    @endphp
                    <x-customer.cards.flash-deal-card
                        :image="$dish->image_url ?? ''"
                        :discount="$discountPct"
                        :remaining="$remaining"
                        :title="$dish->name"
                        :desc="$descText"
                        :price="number_format($price, 0, ',', '.').'đ'"
                        :old-price="$hasDiscount ? number_format($orig, 0, ',', '.').'đ' : null"
                        :href="route('shop.show', $dish->store_id)" />
                @endforeach
            </div>
        @endif
    </div>
</section>

<!-- Script đếm ngược thời gian -->
<script>
    (function initFlashCountdown() {
        var hElem = document.getElementById('cd-hours');
        var mElem = document.getElementById('cd-mins');
        var sElem = document.getElementById('cd-secs');
        if (!hElem || !mElem || !sElem) return;

        var totalSecs = 2 * 3600 + 47 * 60 + 39;

        setInterval(function() {
            if (totalSecs <= 0) {
                totalSecs = 3 * 3600;
            }
            totalSecs--;

            var hrs = Math.floor(totalSecs / 3600);
            var mins = Math.floor((totalSecs % 3600) / 60);
            var secs = totalSecs % 60;

            hElem.textContent = hrs < 10 ? '0' + hrs : hrs;
            mElem.textContent = mins < 10 ? '0' + mins : mins;
            sElem.textContent = secs < 10 ? '0' + secs : secs;
        }, 1000);
    })();
</script>
