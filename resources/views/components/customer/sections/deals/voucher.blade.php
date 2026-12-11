@props([
    'vouchers' => collect(),
])

<section class="flex flex-col gap-6">
    <div class="flex flex-col md:flex-row md:items-end justify-between gap-2">
        <div>
            <div class="flex items-center gap-2 text-primary font-label-sm uppercase tracking-wider font-bold">
                <span class="material-symbols-outlined text-lg">loyalty</span>
                <span>Kho mã giảm giá độc quyền</span>
            </div>
            <h2 class="font-headline-lg text-headline-lg text-on-surface mt-1">Mã giảm giá sẵn sàng sử dụng</h2>
        </div>
        <p class="font-body-md text-body-md text-on-surface-variant max-w-md">
            Nhấn <strong class="text-primary font-semibold">Lưu mã</strong> để sao chép mã voucher và áp dụng khi thanh toán đơn hàng.
        </p>
    </div>

    @if ($vouchers->isEmpty())
        <div class="bg-surface-container-lowest rounded-2xl p-10 text-center shadow-sm">
            <span class="material-symbols-outlined text-5xl text-outline">confirmation_number</span>
            <h3 class="font-headline-sm text-headline-sm text-on-surface font-bold mt-3">Hiện chưa có mã giảm giá nào đang mở</h3>
            <p class="font-body-md text-body-md text-on-surface-variant mt-1">Vui lòng quay lại sau hoặc khám phá thêm các món ngon trong thực đơn.</p>
        </div>
    @else
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6" id="voucher-grid">
            @foreach ($vouchers as $index => $v)
                @php
                    $val = (float) $v->discount_value;
                    $category = match ($v->discount_type) {
                        'free_shipping' => 'freeship',
                        'percentage' => 'percentage',
                        default => 'fixed',
                    };
                    $variant = match ($v->discount_type) {
                        'free_shipping' => 'tertiary',
                        'percentage' => ($index % 2 === 0 ? 'primary' : 'orange'),
                        default => ($index % 2 === 0 ? 'gold' : 'brown'),
                    };
                    if ($v->discount_type === 'percentage') {
                        $amount = (string) (int) round($val);
                        $unit = '%';
                        $label = 'GIẢM NGAY';
                        $icon = 'percent';
                        $tag = 'Giảm theo %';
                    } elseif ($v->discount_type === 'free_shipping') {
                        $amount = $val >= 1000 ? (string) (int) round($val / 1000) : '0';
                        $unit = $val >= 1000 ? 'K' : 'Đ';
                        $label = 'FREESHIP';
                        $icon = 'local_shipping';
                        $tag = 'Freeship';
                    } else {
                        $amount = $val >= 1000 ? (string) (int) round($val / 1000) : (string) (int) round($val);
                        $unit = $val >= 1000 ? 'K' : 'đ';
                        $label = 'GIẢM TRỰC TIẾP';
                        $icon = 'sell';
                        $tag = 'Mã giảm giá';
                    }

                    $stamp = $v->store?->name ?? 'Ưu đãi FoodHub';
                    $expires = $v->ends_at ? 'HSD: '.$v->ends_at->format('d/m/Y') : 'Đang áp dụng';
                    $desc = $v->description ?: ('Đơn tối thiểu '.number_format((float) $v->min_order_amount, 0, ',', '.').'đ'
                        .($v->max_discount ? ' • Tối đa '.number_format((float) $v->max_discount, 0, ',', '.').'đ' : ''));
                @endphp
                <x-customer.cards.voucher-card
                    :variant="$variant"
                    :category="$category"
                    :icon="$icon"
                    :label="$label"
                    :amount="$amount"
                    :unit="$unit"
                    :stamp="$stamp"
                    :tag="$tag"
                    :expires="$expires"
                    :title="$v->title"
                    :desc="$desc"
                    :code="$v->code" />
            @endforeach
        </div>
    @endif
</section>
