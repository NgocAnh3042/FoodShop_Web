@props([
    'dishes',
    'filters' => [],
    'selectedStore' => null,
])

@php
    $hasActiveFilter = !empty($filters['q'])
        || !empty($filters['categories'])
        || !empty($filters['store'])
        || ($filters['min_price'] ?? null) !== null
        || ($filters['max_price'] ?? null) !== null
        || ($filters['min_rating'] ?? null) !== null;
@endphp

<div class="bg-surface-container-lowest rounded-2xl p-space-md shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-space-md">
    <div class="flex flex-wrap items-center gap-2">
        <p class="font-body-md text-body-md text-on-surface-variant">
            Tìm thấy <strong class="text-on-surface">{{ number_format($dishes->total()) }}</strong> món ăn
        </p>

        @if (!empty($filters['q']))
            <span class="px-3 py-1 rounded-full bg-primary-fixed text-on-primary-fixed font-label-sm font-semibold">
                Từ khóa: "{{ $filters['q'] }}"
            </span>
        @endif

        @if ($selectedStore)
            <span class="px-3 py-1 rounded-full bg-secondary-fixed text-on-secondary-fixed font-label-sm font-semibold">
                Quán: {{ $selectedStore->name }}
            </span>
        @endif

        @foreach (($filters['categories'] ?? []) as $catName)
            <span class="px-3 py-1 rounded-full bg-surface-container text-on-surface font-label-sm font-semibold">
                {{ $catName }}
            </span>
        @endforeach

        @if ($hasActiveFilter)
            <a href="{{ route('menu') }}" class="font-label-sm text-primary hover:underline font-bold ml-1">
                Xóa lọc
            </a>
        @endif
    </div>

    <form action="{{ route('menu') }}" method="GET" class="flex items-center gap-2 shrink-0">
        @if (!empty($filters['q']))
            <input type="hidden" name="q" value="{{ $filters['q'] }}">
        @endif
        @foreach (($filters['categories'] ?? []) as $catName)
            <input type="hidden" name="categories[]" value="{{ $catName }}">
        @endforeach
        @if (!empty($filters['store']))
            <input type="hidden" name="store" value="{{ $filters['store'] }}">
        @endif
        @if (($filters['min_price'] ?? null) !== null)
            <input type="hidden" name="min_price" value="{{ $filters['min_price'] }}">
        @endif
        @if (($filters['max_price'] ?? null) !== null)
            <input type="hidden" name="max_price" value="{{ $filters['max_price'] }}">
        @endif
        @if (($filters['min_rating'] ?? null) !== null)
            <input type="hidden" name="min_rating" value="{{ $filters['min_rating'] }}">
        @endif

        <label for="menu-sort" class="font-label-md text-label-md text-on-surface-variant shrink-0">Sắp xếp:</label>
        <select id="menu-sort" name="sort" onchange="this.form.submit()"
            class="rounded-xl bg-surface-container-low border-none text-on-surface font-label-md text-label-md py-2 pl-3 pr-8 focus:ring-2 focus:ring-primary/40">
            <option value="popular" @selected(($filters['sort'] ?? 'popular') === 'popular')>Phổ biến nhất</option>
            <option value="price_asc" @selected(($filters['sort'] ?? '') === 'price_asc')>Giá thấp đến cao</option>
            <option value="price_desc" @selected(($filters['sort'] ?? '') === 'price_desc')>Giá cao đến thấp</option>
            <option value="newest" @selected(($filters['sort'] ?? '') === 'newest')>Mới nhất</option>
        </select>
    </form>
</div>
