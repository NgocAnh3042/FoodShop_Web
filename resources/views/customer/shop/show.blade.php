<x-customer-layout :title="$store->name">

    {{-- Thông tin tổng quan quán --}}
    <x-customer.sections.shop-referral.hero :store="$store" :dishes-count="$allDishesCount" :referral-code="$referralCode" />

    {{-- Voucher riêng của quán (nếu có) --}}
    @if ($storeVouchers->isNotEmpty())
        <section class="max-w-7xl mx-auto px-gutter pt-space-lg w-full">
            <div class="flex items-center justify-between gap-2 mb-space-sm">
                <div class="flex items-center gap-2 text-primary">
                    <span class="material-symbols-outlined text-[20px]">confirmation_number</span>
                    <h2 class="font-headline-sm text-headline-sm font-bold text-on-surface">Ưu đãi tại {{ $store->name }}</h2>
                </div>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-space-md">
                @foreach ($storeVouchers as $v)
                    <div class="bg-surface-container-lowest rounded-2xl p-4 shadow-sm border border-primary/15 flex items-center justify-between gap-3">
                        <div class="min-w-0">
                            <span class="inline-block px-2 py-0.5 rounded bg-primary-fixed text-on-primary-fixed font-mono font-bold text-xs">
                                {{ $v->code }}
                            </span>
                            <p class="font-label-lg text-label-lg text-on-surface font-bold mt-1 truncate">{{ $v->title }}</p>
                            <p class="font-body-sm text-body-sm text-on-surface-variant truncate">
                                {{ $v->description ?: ('Đơn tối thiểu '.number_format((float) $v->min_order_amount, 0, ',', '.').'đ') }}
                            </p>
                        </div>
                        <button type="button" onclick="copyShopVoucher(this, @js($v->code))"
                            class="px-3.5 py-2 rounded-full bg-primary hover:bg-primary-container text-on-primary font-label-sm font-bold shrink-0 transition-colors">
                            Sao chép
                        </button>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    {{-- Đề xuất món nổi bật của quán (nằm trên thực đơn) --}}
    @if ($signatureDishes->isNotEmpty())
        <x-customer.sections.shop-referral.signature-dishes
            :store="$store"
            :dishes="$signatureDishes"
            :all-dishes-count="$allDishesCount" />
    @endif

    {{-- Toàn bộ món ăn của quán + Bộ lọc danh mục --}}
    <x-customer.sections.shop-referral.shop-menu
        :store="$store"
        :categories="$categories"
        :dishes="$dishes"
        :all-dishes-count="$allDishesCount"
        :active-category="$activeCategory"
        :search="$search"
        :sort="$sort" />

    {{-- Dải cam kết --}}
    <x-customer.sections.shop-referral.assurance-strip :store="$store" />

    @push('scripts')
        <script>
            function showShopToast(message) {
                let toast = document.getElementById('shop-toast');
                if (!toast) {
                    toast = document.createElement('div');
                    toast.id = 'shop-toast';
                    toast.className = 'fixed bottom-6 left-1/2 -translate-x-1/2 z-50 bg-inverse-surface text-inverse-on-surface px-5 py-3 rounded-full shadow-2xl font-body-md text-sm flex items-center gap-2 transition-all duration-300 opacity-0 translate-y-4 pointer-events-none';
                    document.body.appendChild(toast);
                }
                toast.innerHTML = `<span class="material-symbols-outlined text-tertiary-fixed text-lg">check_circle</span><span>${message}</span>`;
                toast.classList.remove('opacity-0', 'translate-y-4');
                toast.classList.add('opacity-100', 'translate-y-0');
                setTimeout(() => {
                    toast.classList.remove('opacity-100', 'translate-y-0');
                    toast.classList.add('opacity-0', 'translate-y-4');
                }, 2200);
            }

            function addToCartAnimation(btn, dishName = 'món ăn') {
                const orig = btn.innerHTML;
                btn.innerHTML = '<span class="material-symbols-outlined text-[18px]">check</span><span>Đã chọn</span>';
                btn.classList.remove('bg-primary-fixed', 'text-on-primary-fixed');
                btn.classList.add('bg-tertiary', 'text-on-tertiary');
                showShopToast(`Đã chọn "${dishName}"`);
                setTimeout(() => {
                    btn.innerHTML = orig;
                    btn.classList.remove('bg-tertiary', 'text-on-tertiary');
                    btn.classList.add('bg-primary-fixed', 'text-on-primary-fixed');
                }, 1400);
            }

            function copyShopVoucher(btn, code) {
                if (navigator.clipboard) {
                    navigator.clipboard.writeText(code).catch(() => {});
                }
                const orig = btn.innerText;
                btn.innerText = 'Đã chép';
                btn.classList.add('bg-tertiary');
                showShopToast(`Đã sao chép mã ${code}`);
                setTimeout(() => {
                    btn.innerText = orig;
                    btn.classList.remove('bg-tertiary');
                }, 1800);
            }
        </script>
    @endpush

</x-customer-layout>
