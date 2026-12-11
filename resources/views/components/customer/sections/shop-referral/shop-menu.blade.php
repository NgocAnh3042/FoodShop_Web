@props([
    'store',
    'categories' => collect(),
    'dishes' => collect(),
    'allDishesCount' => 0,
    'activeCategory' => null,
    'search' => '',
    'sort' => 'default',
])

@php
    $totalVisibleDishes = $dishes->count();
    $hasToggle = $totalVisibleDishes > 4;

    $renderDish = function ($dish) {
        $price = (float) $dish->price;
        $orig = $dish->original_price !== null ? (float) $dish->original_price : null;
        $hasDiscount = $orig !== null && $orig > $price && $orig > 0;
        $badge = $hasDiscount
            ? '-'.round((($orig - $price) / $orig) * 100).'%'
            : (($dish->rating_count ?? 0) > 0 ? 'Đánh giá cao' : null);
        $badgeClass = $hasDiscount
            ? 'bg-primary text-on-primary'
            : 'bg-secondary text-on-secondary';
        $note = $hasDiscount ? number_format($orig, 0, ',', '.').'đ' : null;
        $noteClass = $hasDiscount ? 'text-outline line-through mt-0.5 leading-none' : 'text-outline';
        $prepTime = $dish->prep_minutes ? $dish->prep_minutes.' phút' : null;
        $rating = $dish->rating_avg !== null ? number_format((float) $dish->rating_avg, 1) : null;

        return [
            'id' => $dish->id,
            'name' => $dish->name,
            'image' => $dish->image_url ?? '',
            'badge' => $badge,
            'badgeClass' => $badgeClass,
            'rating' => $rating,
            'description' => $dish->description ?: ($dish->category?->name ?? ''),
            'price' => number_format($price, 0, ',', '.').'đ',
            'note' => $note,
            'noteClass' => $noteClass,
            'category' => $dish->category?->name,
            'prepTime' => $prepTime,
        ];
    };
@endphp

<section class="max-w-7xl mx-auto px-gutter py-space-lg w-full flex flex-col gap-space-lg" id="shop-menu">
    {{-- Thanh tiêu đề + Bộ lọc danh mục + Tìm kiếm & Sắp xếp trong quán --}}
    <div class="bg-surface-container-lowest rounded-3xl p-space-md md:p-space-lg shadow-sm border border-outline-variant/20 flex flex-col gap-space-md">
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-space-md">
            <div>
                <span class="font-label-sm text-label-sm text-primary uppercase font-bold tracking-widest">Thực đơn quán</span>
                <h2 class="font-headline-lg text-headline-lg text-on-surface font-extrabold mt-0.5">
                    Tất cả món ăn của {{ $store->name }}
                </h2>
            </div>

            {{-- Form tìm kiếm trong quán & sắp xếp --}}
            <form action="{{ route('shop.show', $store->id) }}" method="GET"
                class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5 shrink-0">
                @if ($activeCategory)
                    <input type="hidden" name="category" value="{{ $activeCategory->name }}">
                @endif

                <div class="relative flex items-center">
                    <span class="material-symbols-outlined absolute left-3 text-outline text-[18px] pointer-events-none">search</span>
                    <input type="text" name="q" value="{{ $search }}"
                        placeholder="Tìm món trong quán..."
                        class="w-full sm:w-56 pl-9 pr-3 py-2 rounded-full bg-surface-container-low focus:bg-surface-container-lowest text-on-surface font-body-md text-body-md border-none ring-1 ring-outline-variant/40 focus:ring-2 focus:ring-primary/40 outline-none" />
                </div>

                <select name="sort" onchange="this.form.submit()" aria-label="Sắp xếp món ăn"
                    class="rounded-full bg-surface-container-low text-on-surface font-label-md text-label-md py-2 pl-4 pr-8 border-none ring-1 ring-outline-variant/40 focus:ring-2 focus:ring-primary/40">
                    <option value="default" @selected($sort === 'default')>Mặc định</option>
                    <option value="price_asc" @selected($sort === 'price_asc')>Giá thấp đến cao</option>
                    <option value="price_desc" @selected($sort === 'price_desc')>Giá cao đến thấp</option>
                    <option value="rating" @selected($sort === 'rating')>Đánh giá cao nhất</option>
                </select>

                <button type="submit"
                    class="px-space-md py-2 rounded-full bg-primary hover:bg-primary-container text-on-primary font-label-md text-label-md font-bold transition-colors">
                    Tìm
                </button>
            </form>
        </div>

        {{-- Thanh lọc theo danh mục món của quán --}}
        @if ($categories->isNotEmpty())
            <div class="flex items-center gap-2 overflow-x-auto pb-1 pt-2 border-t border-outline-variant/20" aria-label="Lọc theo danh mục món">
                <a href="{{ route('shop.show', array_filter(['store' => $store->id, 'q' => $search !== '' ? $search : null, 'sort' => $sort !== 'default' ? $sort : null])) }}"
                    class="px-4 py-2 rounded-full font-label-md text-label-md transition-all shrink-0 flex items-center gap-1.5 {{ $activeCategory === null ? 'bg-primary text-on-primary shadow-sm font-bold' : 'bg-surface-container-low hover:bg-surface-container text-on-surface-variant' }}">
                    <span>Tất cả</span>
                    <span class="px-1.5 py-0.5 rounded-full text-[11px] {{ $activeCategory === null ? 'bg-white/20 text-on-primary' : 'bg-surface-container-highest text-on-surface' }}">
                        {{ $allDishesCount }}
                    </span>
                </a>

                @foreach ($categories as $cat)
                    @php
                        $isCurrent = $activeCategory && mb_strtolower($activeCategory->name) === mb_strtolower($cat->name);
                    @endphp
                    <a href="{{ route('shop.show', array_filter(['store' => $store->id, 'category' => $cat->name, 'q' => $search !== '' ? $search : null, 'sort' => $sort !== 'default' ? $sort : null])) }}"
                        class="px-4 py-2 rounded-full font-label-md text-label-md transition-all shrink-0 flex items-center gap-1.5 {{ $isCurrent ? 'bg-primary text-on-primary shadow-sm font-bold' : 'bg-surface-container-low hover:bg-surface-container text-on-surface-variant' }}">
                        <span>{{ $cat->name }}</span>
                        <span class="px-1.5 py-0.5 rounded-full text-[11px] {{ $isCurrent ? 'bg-white/20 text-on-primary' : 'bg-surface-container-highest text-on-surface' }}">
                            {{ $cat->dishes_count }}
                        </span>
                    </a>
                @endforeach
            </div>
        @endif
    </div>

    {{-- Nội dung danh sách món --}}
    @if ($allDishesCount === 0)
        <div class="bg-surface-container-lowest rounded-3xl p-12 text-center shadow-sm">
            <span class="material-symbols-outlined text-5xl text-outline">restaurant_menu</span>
            <h3 class="font-headline-sm text-headline-sm text-on-surface font-bold mt-3">Quán hiện chưa có món ăn nào đang mở bán.</h3>
            <p class="font-body-md text-body-md text-on-surface-variant mt-1">Bạn có thể quay lại thực đơn chung để khám phá các quán đang phục vụ.</p>
            <a href="{{ route('menu') }}"
                class="inline-flex items-center gap-2 mt-4 px-5 py-2.5 rounded-full bg-primary text-on-primary font-label-md font-bold hover:bg-primary-container transition-colors">
                <span>Khám phá thực đơn khác</span>
                <span class="material-symbols-outlined text-[18px]">arrow_forward</span>
            </a>
        </div>
    @elseif ($dishes->isEmpty())
        <div class="bg-surface-container-lowest rounded-3xl p-12 text-center shadow-sm">
            <span class="material-symbols-outlined text-5xl text-outline">search_off</span>
            <h3 class="font-headline-sm text-headline-sm text-on-surface font-bold mt-3">Không tìm thấy món phù hợp trong quán.</h3>
            <p class="font-body-md text-body-md text-on-surface-variant mt-1">Thử đổi từ khóa hoặc xem lại toàn bộ thực đơn của quán.</p>
            <a href="{{ route('shop.show', $store->id) }}"
                class="inline-flex items-center gap-2 mt-4 px-5 py-2.5 rounded-full bg-primary text-on-primary font-label-md font-bold hover:bg-primary-container transition-colors">
                <span class="material-symbols-outlined text-[18px]">refresh</span>
                <span>Xem tất cả món ({{ $allDishesCount }})</span>
            </a>
        </div>
    @else
        <div class="flex flex-col gap-space-md" x-data="{ expanded: false }">
            {{-- Thanh tiêu đề danh sách & nút Xem tất cả / Thu gọn --}}
            <div class="flex flex-wrap items-center justify-between gap-3 px-1">
                <div class="flex flex-wrap items-center gap-2">
                    <h3 class="font-headline-md text-headline-md text-on-surface font-extrabold">
                        {{ $activeCategory ? $activeCategory->name : 'Tất cả món ăn' }}
                    </h3>
                    <span class="px-2.5 py-0.5 rounded-full bg-primary-fixed text-on-primary-fixed font-label-sm font-bold">
                        {{ $totalVisibleDishes }} món
                    </span>
                    @if ($search !== '')
                        <span class="px-3 py-0.5 rounded-full bg-secondary-fixed text-on-secondary-fixed font-label-sm font-bold">
                            Từ khóa: "{{ $search }}"
                        </span>
                    @endif
                    @if ($activeCategory || $search !== '' || $sort !== 'default')
                        <a href="{{ route('shop.show', $store->id) }}" class="font-label-sm text-primary font-bold hover:underline ml-1">
                            Đặt lại
                        </a>
                    @endif
                </div>

                @if ($hasToggle)
                    <button type="button"
                        @click="expanded = !expanded"
                        class="inline-flex items-center gap-1.5 font-label-md text-label-md text-primary hover:text-primary-container font-bold transition-colors cursor-pointer">
                        <span x-show="!expanded">Xem tất cả món ({{ $totalVisibleDishes }})</span>
                        <span x-show="expanded" style="display: none;">Thu gọn</span>
                        <span class="material-symbols-outlined text-[18px]" x-text="expanded ? 'expand_less' : 'arrow_forward'">arrow_forward</span>
                    </button>
                @endif
            </div>

            {{-- Lưới phẳng 4 cột (mặc định hiển thị tối đa 4 món, mở rộng toàn bộ khi nhấn Xem tất cả) --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-space-lg">
                @foreach ($dishes as $index => $dish)
                    @php
                        $d = $renderDish($dish);
                    @endphp
                    <div @if ($index >= 4) x-show="expanded" style="display: none;" @endif>
                        <x-customer.cards.featured-dish-card
                            :dish-id="$d['id']"
                            :name="$d['name']"
                            :image="$d['image']"
                            :badge="$d['badge']"
                            :badge-class="$d['badgeClass']"
                            :rating="$d['rating']"
                            :description="$d['description']"
                            :price="$d['price']"
                            :note="$d['note']"
                            :note-class="$d['noteClass']"
                            :category="$d['category']"
                            :prep-time="$d['prepTime']" />
                    </div>
                @endforeach
            </div>

            {{-- Nút Xem tất cả / Thu gọn ở cuối danh sách --}}
            @if ($hasToggle)
                <div class="flex justify-center pt-2">
                    <button type="button"
                        @click="expanded = !expanded"
                        class="px-6 py-2.5 rounded-full bg-surface-container-lowest hover:bg-surface-container border border-outline-variant/40 text-primary font-label-md text-label-md font-bold shadow-sm transition-all inline-flex items-center gap-2 cursor-pointer">
                        <span x-show="!expanded">Xem tất cả {{ $totalVisibleDishes }} món</span>
                        <span x-show="expanded" style="display: none;">Thu gọn</span>
                        <span class="material-symbols-outlined text-[18px]" x-text="expanded ? 'expand_less' : 'expand_more'">expand_more</span>
                    </button>
                </div>
            @endif
        </div>
    @endif
</section>
