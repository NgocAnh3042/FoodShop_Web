<x-customer.account-layout :title="'Đơn hàng #' . $order['id']" :user="$user">
    <div class="flex flex-col gap-space-lg">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <a href="{{ route('account.orders') }}" class="inline-flex items-center gap-1 font-label-md text-primary font-bold hover:underline">
                    <span class="material-symbols-outlined text-[18px]">arrow_back</span>
                    <span>Quay lại lịch sử đơn hàng</span>
                </a>
                <h1 class="font-headline-lg text-headline-lg text-on-surface font-extrabold mt-2">
                    Chi tiết đơn hàng #{{ $order['id'] }}
                </h1>
                @if ($order['time'])
                    <p class="font-body-sm text-on-surface-variant mt-0.5">Đặt lúc {{ $order['time'] }}</p>
                @endif
            </div>

            <span class="px-4 py-1.5 rounded-full font-label-md font-bold {{ $order['statusBadge'] }}">
                {{ $order['statusLabel'] }}
            </span>
        </div>

        @if (session('status'))
            <div class="rounded-2xl bg-tertiary-fixed/60 border border-tertiary/30 px-4 py-3 text-on-surface font-body-md font-medium">
                {{ session('status') }}
            </div>
        @endif

        @if (session('warning'))
            <div class="rounded-2xl bg-secondary-fixed/70 border border-secondary px-4 py-3 text-on-surface font-body-md font-medium">
                {{ session('warning') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="rounded-2xl bg-error-container/50 border border-error/30 px-4 py-3 text-error font-body-md">
                @foreach ($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif

        <!-- Thông tin quán & người nhận -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div class="bg-surface-container-lowest rounded-2xl p-5 shadow-sm border border-outline-variant/25 flex flex-col gap-1.5">
                <span class="font-label-sm text-on-surface-variant uppercase font-bold">Cửa hàng</span>
                <p class="font-headline-sm text-on-surface font-bold">{{ $order['restaurantName'] ?: 'Quán đối tác' }}</p>
                @if ($order['restaurantId'])
                    <a href="{{ route('shop.show', $order['restaurantId']) }}" class="font-label-sm text-primary font-bold hover:underline mt-1">
                        Xem trang quán →
                    </a>
                @endif
            </div>

            <div class="bg-surface-container-lowest rounded-2xl p-5 shadow-sm border border-outline-variant/25 flex flex-col gap-1.5">
                <span class="font-label-sm text-on-surface-variant uppercase font-bold">Thông tin giao nhận</span>
                <p class="font-body-md text-on-surface font-semibold">{{ $order['customerName'] }} • {{ $order['customerPhone'] }}</p>
                <p class="font-body-sm text-on-surface-variant">{{ $order['customerAddress'] }}</p>
                @if ($order['note'] !== '')
                    <p class="font-body-sm text-on-surface mt-1 pt-1.5 border-t border-outline-variant/20">
                        <span class="font-semibold">Ghi chú:</span> {{ $order['note'] }}
                    </p>
                @endif
            </div>
        </div>

        <!-- Danh sách món -->
        <div class="bg-surface-container-lowest rounded-2xl p-5 shadow-sm border border-outline-variant/25 flex flex-col gap-4">
            <h2 class="font-headline-sm text-on-surface font-bold">Món đã đặt</h2>
            <div class="flex flex-col gap-3">
                @foreach ($order['items'] as $item)
                    <div class="flex items-center justify-between gap-3 p-3 rounded-xl bg-surface-container-low">
                        <div class="flex items-center gap-3 min-w-0">
                            @if ($item['imageUrl'])
                                <img src="{{ $item['imageUrl'] }}" alt="{{ $item['name'] }}" class="w-14 h-14 rounded-lg object-cover shrink-0" />
                            @else
                                <div class="w-14 h-14 rounded-lg bg-surface-container flex items-center justify-center text-primary/60 shrink-0">
                                    <span class="material-symbols-outlined">restaurant</span>
                                </div>
                            @endif
                            <div class="min-w-0">
                                <p class="font-label-lg text-on-surface font-bold truncate">{{ $item['name'] }}</p>
                                @if (! empty($item['options']))
                                    <p class="font-body-sm text-on-surface-variant mt-0.5">
                                        {{ collect($item['options'])->map(fn (array $opt) => $opt['name'].($opt['extraPrice'] > 0 ? ' (+'.number_format($opt['extraPrice'], 0, ',', '.').'đ)' : ''))->implode(', ') }}
                                    </p>
                                @endif
                                <p class="font-body-sm text-on-surface-variant">
                                    {{ number_format($item['price'], 0, ',', '.') }}đ × {{ $item['quantity'] }}
                                </p>
                            </div>
                        </div>
                        <span class="font-label-lg text-on-surface font-bold shrink-0">
                            {{ number_format($item['lineTotal'], 0, ',', '.') }}đ
                        </span>
                    </div>
                @endforeach
            </div>

            <div class="pt-3 border-t border-outline-variant/30 flex flex-col gap-2 font-body-md">
                <div class="flex justify-between text-on-surface-variant">
                    <span>Phương thức thanh toán</span>
                    <span class="text-on-surface font-semibold">
                        {{ $order['paymentMethodLabel'] }} ({{ $order['isPaid'] ? 'Đã thanh toán' : 'Chưa thanh toán' }})
                    </span>
                </div>
                <div class="flex justify-between text-on-surface-variant">
                    <span>Tiền món ăn</span>
                    <span class="text-on-surface font-semibold">{{ number_format($order['totalDishPrice'], 0, ',', '.') }}đ</span>
                </div>
                <div class="flex justify-between text-on-surface-variant">
                    <span>Phí giao hàng</span>
                    <span class="text-on-surface font-semibold">{{ number_format($order['shippingFee'], 0, ',', '.') }}đ</span>
                </div>
                @if ($order['serviceFee'] > 0)
                    <div class="flex justify-between text-on-surface-variant">
                        <span>Phí dịch vụ</span>
                        <span class="text-on-surface font-semibold">{{ number_format($order['serviceFee'], 0, ',', '.') }}đ</span>
                    </div>
                @endif
                @if ($order['discountAmount'] > 0)
                    <div class="flex justify-between text-tertiary">
                        <span>Giảm giá khuyến mãi</span>
                        <span class="font-bold">-{{ number_format($order['discountAmount'], 0, ',', '.') }}đ</span>
                    </div>
                @endif
                <div class="flex justify-between items-baseline pt-2 border-t border-outline-variant/20">
                    <span class="font-headline-sm text-on-surface font-extrabold">Tổng thanh toán</span>
                    <span class="font-headline-md text-primary font-extrabold">{{ number_format($order['totalPrice'], 0, ',', '.') }}đ</span>
                </div>
            </div>
        </div>

        <!-- Trạng thái thanh toán (GET /api/payments) & Thanh toán lại PayOS -->
        <div class="bg-surface-container-lowest rounded-2xl p-5 shadow-sm border border-outline-variant/25 flex flex-col gap-3">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="font-headline-sm text-on-surface font-bold">Thông tin thanh toán</h2>
                    <p class="font-body-sm text-on-surface-variant">{{ $order['paymentMethodLabel'] }}</p>
                </div>

                @if (! empty($payment))
                    <span class="px-3.5 py-1 rounded-full font-label-sm font-bold {{ $payment['paymentStatusBadge'] }}">
                        {{ $payment['paymentStatusLabel'] }}
                    </span>
                @else
                    <span class="px-3.5 py-1 rounded-full font-label-sm font-bold {{ $order['isPaid'] ? 'bg-tertiary/15 text-tertiary' : 'bg-secondary-fixed text-on-secondary-fixed' }}">
                        {{ $order['isPaid'] ? 'Đã thanh toán' : 'Chưa thanh toán' }}
                    </span>
                @endif
            </div>

            @if (! empty($payment['transactionId']))
                <p class="font-body-sm text-on-surface-variant">
                    Mã giao dịch: <strong class="text-on-surface">{{ $payment['transactionId'] }}</strong>
                </p>
            @endif

            @if (! empty($paymentError))
                <p class="font-body-sm text-on-surface-variant">Không tải được chi tiết giao dịch ({{ $paymentError }}).</p>
            @endif

            @if ($canRetryPayos)
                <form method="POST" action="{{ route('account.orders.pay', $order['id']) }}" class="pt-1">
                    @csrf
                    <button type="submit"
                        class="inline-flex items-center gap-2 px-5 py-2.5 rounded-full bg-primary hover:bg-primary-container text-on-primary font-label-md font-bold shadow-sm transition-colors">
                        <span class="material-symbols-outlined text-[20px]">qr_code_2</span>
                        <span>Thanh toán lại (PayOS)</span>
                    </button>
                </form>
            @endif
        </div>

        <!-- Hủy đơn hàng khi trạng thái còn hợp lệ -->
        @if ($canCancel)
            <form method="POST" action="{{ route('account.orders.cancel', $order['id']) }}"
                class="bg-surface-container-lowest rounded-2xl p-5 shadow-sm border border-error/30 flex flex-col gap-3">
                @csrf
                <h2 class="font-headline-sm text-error font-bold">Hủy đơn hàng</h2>
                <p class="font-body-sm text-on-surface-variant">Bạn chỉ có thể hủy đơn khi đơn đang chờ thanh toán hoặc chờ quán xác nhận.</p>
                <input type="text" name="cancel_reason" maxlength="500"
                    placeholder="Lý do hủy đơn (tùy chọn)..."
                    class="px-3.5 py-2.5 rounded-xl bg-surface-container-low border border-outline-variant/40 text-on-surface font-body-md" />
                <div>
                    <button type="submit"
                        class="px-5 py-2.5 rounded-full bg-error text-white font-label-md font-bold hover:opacity-90 transition-opacity">
                        Xác nhận hủy đơn
                    </button>
                </div>
            </form>
        @endif
    </div>
</x-customer.account-layout>
