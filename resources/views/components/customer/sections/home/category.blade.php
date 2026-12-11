@props([
    'categories' => collect(),
    'totalCategoriesCount' => 0,
])

@php
    $palettes = [
        ['bg' => 'bg-secondary-fixed', 'text' => 'text-on-secondary-fixed', 'icon' => 'bento'],
        ['bg' => 'bg-primary-fixed', 'text' => 'text-on-primary-fixed', 'icon' => 'ramen_dining'],
        ['bg' => 'bg-secondary-fixed-dim', 'text' => 'text-on-secondary-fixed', 'icon' => 'lunch_dining'],
        ['bg' => 'bg-primary-fixed-dim', 'text' => 'text-on-primary-fixed', 'icon' => 'local_cafe'],
        ['bg' => 'bg-tertiary-fixed', 'text' => 'text-on-tertiary-fixed', 'icon' => 'psychiatry'],
        ['bg' => 'bg-surface-variant', 'text' => 'text-on-surface', 'icon' => 'cake'],
    ];

    $resolveIcon = function (string $name, string $fallback): string {
        $lower = mb_strtolower($name);
        return match (true) {
            str_contains($lower, 'nước') || str_contains($lower, 'trà') || str_contains($lower, 'cà phê') || str_contains($lower, 'sinh tố') => 'local_cafe',
            str_contains($lower, 'chay') => 'psychiatry',
            str_contains($lower, 'tráng miệng') || str_contains($lower, 'chè') || str_contains($lower, 'bánh') => 'cake',
            str_contains($lower, 'hải sản') => 'set_meal',
            str_contains($lower, 'bún') || str_contains($lower, 'phở') || str_contains($lower, 'mì') => 'ramen_dining',
            str_contains($lower, 'ăn vặt') || str_contains($lower, 'khai vị') => 'tapas',
            default => $fallback,
        };
    };
@endphp

<section class="w-full max-w-7xl mx-auto px-gutter py-space-xl">
    <div class="flex items-center justify-between pb-space-lg">
        <div class="flex flex-col">
            <span class="font-label-sm text-label-sm text-primary uppercase font-extrabold tracking-wider">Khám Phá Hương
                Vị</span>
            <h2 class="font-headline-lg text-headline-lg text-on-surface font-extrabold tracking-tight">Danh Mục Ẩm Thực
                Nổi Bật</h2>
        </div>
        <a class="font-label-lg text-label-lg text-primary hover:text-primary-container flex items-center gap-1 font-bold group transition-colors"
            href="{{ route('menu') }}">
            <span>Xem tất cả {{ $totalCategoriesCount > 0 ? $totalCategoriesCount.' thể loại' : 'thực đơn' }}</span>
            <span
                class="material-symbols-outlined text-[20px] group-hover:translate-x-1 transition-transform">arrow_forward</span>
        </a>
    </div>

    @if ($categories->isEmpty())
        <div class="rounded-2xl bg-surface-container-low p-8 text-center text-on-surface-variant">
            Chưa có danh mục món ăn nào được kích hoạt.
        </div>
    @else
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-space-md">
            @foreach ($categories as $index => $cat)
                @php
                    $palette = $palettes[$index % count($palettes)];
                    $icon = $resolveIcon($cat->name, $palette['icon']);
                @endphp
                <x-customer.cards.category-card
                    :title="$cat->name"
                    :count="$cat->dish_count.' món'"
                    :icon="$icon"
                    :bgColor="$palette['bg']"
                    :textColor="$palette['text']"
                    :href="route('menu', ['category' => $cat->name])" />
            @endforeach
        </div>
    @endif
</section>
