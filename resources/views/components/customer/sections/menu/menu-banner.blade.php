@props([
    'totalDishesCount' => 0,
])

<!-- Banner Top Discovery Notification & Highlights -->
<section class="max-w-7xl mx-auto px-gutter w-full pt-space-lg pb-space-sm">
    <div
        class="relative overflow-hidden rounded-2xl bg-gradient-to-r from-surface-container to-surface-container-low p-space-lg shadow-sm">
        <div
            class="absolute -right-12 -top-12 w-64 h-64 bg-secondary-container/15 rounded-full blur-3xl pointer-events-none">
        </div>
        <div class="absolute right-32 -bottom-10 w-48 h-48 bg-primary/10 rounded-full blur-2xl pointer-events-none">
        </div>
        <div class="relative z-10 flex flex-col md:flex-row items-start md:items-center justify-between gap-space-md">
            <div class="space-y-1">
                <div class="flex items-center gap-space-xs text-primary">
                    <span class="material-symbols-outlined text-[20px]"
                        style="font-variation-settings: 'FILL' 1;">local_fire_department</span>
                    <span class="font-label-sm text-label-sm uppercase tracking-wider font-extrabold text-primary">Thực đơn FoodHub</span>
                </div>
                <h1 class="font-headline-lg text-headline-lg text-on-surface tracking-tight font-extrabold">
                    Khám phá Ẩm thực Tuyển chọn
                </h1>
                <p class="font-body-md text-body-md text-on-surface-variant max-w-2xl">
                    Hiện có <strong class="text-on-surface">{{ number_format((int) $totalDishesCount) }} món ăn</strong> đang mở bán từ các quán đối tác. Tìm kiếm, lọc theo danh mục hoặc mức giá để chọn ngay bữa ngon.
                </p>
            </div>
            <!-- Quick Tag Carousel -->
            <div class="flex items-center flex-wrap gap-space-xs shrink-0">
                <a href="{{ route('menu', ['sort' => 'popular']) }}"
                    class="px-space-md py-1.5 rounded-full bg-surface-container-highest text-on-surface font-label-md text-label-md flex items-center gap-1.5 hover:bg-primary-fixed hover:text-on-primary-fixed transition-colors">
                    <span class="material-symbols-outlined text-[16px] text-secondary-container">stars</span> Bán chạy nhất
                </a>
                <a href="{{ route('menu', ['max_price' => 50000]) }}"
                    class="px-space-md py-1.5 rounded-full bg-surface-container-highest text-on-surface font-label-md text-label-md flex items-center gap-1.5 hover:bg-primary-fixed hover:text-on-primary-fixed transition-colors">
                    <span class="material-symbols-outlined text-[16px] text-tertiary">bolt</span> Giá tốt dưới 50K
                </a>
                <a href="{{ route('deals') }}"
                    class="px-space-md py-1.5 rounded-full bg-surface-container-highest text-on-surface font-label-md text-label-md flex items-center gap-1.5 hover:bg-primary-fixed hover:text-on-primary-fixed transition-colors">
                    <span class="material-symbols-outlined text-[16px] text-primary">sell</span> Săn Voucher
                </a>
            </div>
        </div>
    </div>
</section>
