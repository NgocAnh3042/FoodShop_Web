@props([
    'cart',
    'defaultAddress' => null,
    'vouchers' => null,
    'vouchersError' => null,
    'submitToken' => '',
    'isCustomer' => true,
])

@php
    $vouchers = $vouchers ?? collect();
    $subtotal = (float) ($cart['subtotal'] ?? 0);
    $baseShipping = $cart['store']?->shipping_fee ?? null;
    $canSubmit = ($cart['canCheckout'] ?? false) && $isCustomer;
    $selectedVoucherId = (string) old('applied_promotion_id', '');
    $initialLat = old('customer_lat', $defaultAddress['latitude'] ?? '');
    $initialLng = old('customer_lng', $defaultAddress['longitude'] ?? '');
@endphp

<div class="lg:col-span-5 flex flex-col gap-space-md sticky top-24">
    <form id="checkout-order-form" method="POST" action="{{ route('orders.store') }}"
        x-data="{
            submitting: false,
            quoteLoading: false,
            quoteOk: false,
            quoteError: '',
            quoteController: null,
            selectedVoucherId: @js($selectedVoucherId),
            customerLat: @js($initialLat !== null ? (string) $initialLat : ''),
            customerLng: @js($initialLng !== null ? (string) $initialLng : ''),
            quotedShipping: null,
            quotedServiceFee: null,
            quotedDiscount: null,
            quotedTotal: null,
            vouchers: @js($vouchers->map(fn ($v) => [
                'id' => (string) $v->id,
                'code' => $v->code,
                'title' => $v->title,
                'type' => $v->discount_type,
                'value' => $v->discount_value,
                'maxDiscount' => $v->max_discount,
                'minOrderValue' => $v->min_order_amount,
            ])->values()->all()),
            subtotal: {{ json_encode($subtotal) }},
            init() {
                this.requestQuote();
            },
            hasCoordinates() {
                return String(this.customerLat || '').trim() !== '' && String(this.customerLng || '').trim() !== '';
            },
            async requestQuote() {
                if (this.quoteController) {
                    this.quoteController.abort();
                }
                this.quoteController = new AbortController();
                this.quoteLoading = true;
                this.quoteError = '';

                try {
                    const csrf = document.querySelector('meta[name=&quot;csrf-token&quot;]')?.getAttribute('content') || '';
                    const response = await fetch(@js(route('cart.quote')), {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrf,
                        },
                        body: JSON.stringify({
                            customer_lat: this.hasCoordinates() ? this.customerLat : null,
                            customer_lng: this.hasCoordinates() ? this.customerLng : null,
                            applied_promotion_id: this.selectedVoucherId || null,
                        }),
                        signal: this.quoteController.signal,
                    });
                    const data = await response.json();
                    if (!response.ok || !data.ok) {
                        this.quoteOk = false;
                        this.quotedShipping = null;
                        this.quotedServiceFee = null;
                        this.quotedDiscount = null;
                        this.quotedTotal = null;
                        this.quoteError = data.message || 'Không lấy được báo giá chính xác lúc này.';
                        return;
                    }
                    this.quoteOk = true;
                    this.subtotal = Number(data.subtotal ?? this.subtotal);
                    this.quotedShipping = Number(data.shippingFee ?? 0);
                    this.quotedServiceFee = Number(data.serviceFee ?? 0);
                    this.quotedDiscount = Number(data.discountAmount ?? 0);
                    this.quotedTotal = Number(data.totalPrice ?? this.subtotal);
                } catch (err) {
                    if (err?.name === 'AbortError') {
                        return;
                    }
                    this.quoteOk = false;
                    this.quotedShipping = null;
                    this.quotedServiceFee = null;
                    this.quotedDiscount = null;
                    this.quotedTotal = null;
                    this.quoteError = 'Không kết nối được máy chủ báo giá.';
                } finally {
                    this.quoteLoading = false;
                }
            },
            estimateDiscount() {
                const v = this.vouchers.find(item => item.id === this.selectedVoucherId);
                if (!v || this.subtotal < Number(v.minOrderValue || 0)) return 0;
                if (v.type === 'percentage') {
                    let disc = this.subtotal * Number(v.value || 0) / 100;
                    if (v.maxDiscount && Number(v.maxDiscount) > 0) {
                        disc = Math.min(disc, Number(v.maxDiscount));
                    }
                    return Math.min(disc, this.subtotal);
                }
                if (v.type === 'fixed') {
                    return Math.min(Number(v.value || 0), this.subtotal);
                }
                return 0;
            },
            displayDiscount() {
                return this.quoteOk && this.quotedDiscount !== null ? this.quotedDiscount : this.estimateDiscount();
            },
            displayTotal() {
                if (this.quoteOk && this.quotedTotal !== null) {
                    return this.quotedTotal;
                }
                return Math.max(0, this.subtotal - this.estimateDiscount());
            },
            formatVnd(val) {
                return new Intl.NumberFormat('vi-VN').format(Math.round(val || 0)) + 'đ';
            }
        }"
        @foodhub:checkout-location-changed.window="
            customerLat = String($event.detail?.lat || '');
            customerLng = String($event.detail?.lng || '');
            requestQuote();
        "
        @submit="if (submitting) { $event.preventDefault(); return; } submitting = true;"
        class="bg-surface-container-lowest rounded-xl p-space-lg shadow-md flex flex-col gap-space-md">
        @csrf
        <input type="hidden" name="_submit_token" value="{{ $submitToken }}" />

        <div class="flex items-center justify-between pb-2">
            <h2 class="font-headline-md text-on-surface font-bold">Tóm tắt đơn hàng</h2>
            <span class="px-2.5 py-0.5 rounded-full bg-secondary-fixed text-on-secondary-fixed font-label-sm font-bold">
                {{ (int) ($cart['totalQuantity'] ?? 0) }} Món
            </span>
        </div>

        <!-- Chọn Voucher / Khuyến mãi -->
        <div class="flex flex-col gap-space-xs p-space-md bg-surface rounded-xl">
            <label for="applied-promotion-select" class="font-label-sm text-on-surface-variant font-bold uppercase tracking-wider">
                Mã giảm giá &amp; Ưu đãi
            </label>
            @if ($vouchersError)
                <p class="font-body-sm text-on-surface-variant">Không tải được voucher ({{ $vouchersError }}).</p>
            @elseif ($vouchers->isEmpty())
                <p class="font-body-sm text-on-surface-variant">Hiện chưa có voucher khả dụng.</p>
            @else
                <select id="applied-promotion-select" name="applied_promotion_id" x-model="selectedVoucherId"
                    @change="requestQuote()"
                    class="w-full px-3 py-2 bg-surface-container-lowest rounded-lg font-label-md text-on-surface border border-outline-variant/40 outline-none">
                    <option value="">Không áp dụng voucher</option>
                    @foreach ($vouchers as $voucher)
                        @php($eligible = $subtotal >= (float) $voucher->min_order_amount)
                        <option value="{{ $voucher->id }}" @disabled(! $eligible)>
                            {{ $voucher->code }} — {{ $voucher->title }}
                            (Đơn từ {{ number_format((float) $voucher->min_order_amount, 0, ',', '.') }}đ)
                            {{ $eligible ? '' : ' [Chưa đủ tối thiểu]' }}
                        </option>
                    @endforeach
                </select>
            @endif
        </div>

        <template x-if="!hasCoordinates()">
            <div class="rounded-xl bg-secondary-fixed/70 border border-secondary px-3 py-2 text-xs text-on-surface font-medium">
                Chọn vị trí trên bản đồ để tính phí ship chính xác.
            </div>
        </template>

        <template x-if="quoteError">
            <div class="rounded-xl bg-surface-container-low border border-outline-variant/40 px-3 py-2 text-xs text-on-surface-variant">
                <strong class="text-on-surface">Đang hiển thị tạm tính:</strong>
                <span x-text="quoteError"></span>
            </div>
        </template>

        <!-- Breakdown chi phí -->
        <div class="flex flex-col gap-2.5 pt-2 font-body-md text-on-surface-variant">
            <div class="flex items-center justify-between">
                <span>Tạm tính món ăn</span>
                <span class="text-on-surface font-semibold" x-text="formatVnd(subtotal)">{{ number_format($subtotal, 0, ',', '.') }}đ</span>
            </div>

            <div class="flex items-center justify-between">
                <span>Phí giao hàng</span>
                <span class="text-on-surface font-semibold"
                    x-text="quoteLoading ? 'Đang tính...' : (quoteOk && quotedShipping !== null ? formatVnd(quotedShipping) : @js($baseShipping !== null ? 'Tạm tính từ '.number_format($baseShipping, 0, ',', '.').'đ' : 'Tạm tính khi xác nhận đơn'))">
                    @if ($baseShipping !== null)
                        Từ {{ number_format($baseShipping, 0, ',', '.') }}đ
                    @else
                        Tạm tính khi xác nhận đơn
                    @endif
                </span>
            </div>

            <div class="flex items-center justify-between" x-show="quoteOk && quotedServiceFee > 0" style="display: none;">
                <span>Phí dịch vụ</span>
                <span class="text-on-surface font-semibold" x-text="formatVnd(quotedServiceFee)"></span>
            </div>

            <div class="flex items-center justify-between text-tertiary" x-show="displayDiscount() > 0" style="display: none;">
                <span x-text="quoteOk ? 'Giảm giá khuyến mãi' : 'Giảm giá dự kiến'"></span>
                <span class="font-bold" x-text="'-' + formatVnd(displayDiscount())"></span>
            </div>

            <div class="w-full h-px bg-surface-container-highest my-2"></div>

            <div class="flex items-baseline justify-between">
                <span class="font-headline-md text-on-surface font-extrabold" x-text="quoteOk ? 'Tổng thanh toán' : 'Tạm tính thanh toán'">
                    Tạm tính thanh toán
                </span>
                <span class="font-display-sm text-primary font-extrabold tracking-tight"
                    x-text="formatVnd(displayTotal())">
                    {{ number_format($subtotal, 0, ',', '.') }}đ
                </span>
            </div>
        </div>

        <button type="submit"
            @disabled(! $canSubmit)
            :disabled="submitting || {{ $canSubmit ? 'false' : 'true' }}"
            :class="{ 'opacity-60 cursor-not-allowed': submitting || {{ $canSubmit ? 'false' : 'true' }} }"
            class="w-full py-3.5 px-space-lg rounded-full bg-primary text-on-primary font-headline-sm font-bold shadow-[0_4px_16px_rgba(163,57,0,0.35)] hover:bg-primary-container transition-all flex items-center justify-center gap-2 mt-2">
            <span x-text="submitting ? 'Đang gửi đơn hàng...' : 'Xác nhận đặt đơn hàng'">Xác nhận đặt đơn hàng</span>
            <span class="material-symbols-outlined text-[22px]">arrow_forward</span>
        </button>
    </form>
</div>
