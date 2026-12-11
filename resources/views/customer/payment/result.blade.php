<x-customer-layout title="Kết quả thanh toán PayOS">
    <div class="max-w-3xl mx-auto px-gutter w-full py-space-xl">
        <div class="bg-surface-container-lowest rounded-3xl p-8 shadow-sm border border-outline-variant/25 flex flex-col items-center text-center gap-4">
            @if ($state === 'paid')
                <div class="w-16 h-16 rounded-full bg-tertiary/15 text-tertiary flex items-center justify-center">
                    <span class="material-symbols-outlined text-4xl">check_circle</span>
                </div>
                <h1 class="font-headline-lg text-headline-lg text-on-surface font-extrabold">
                    Đã thanh toán thành công
                </h1>
                <p class="font-body-md text-on-surface-variant max-w-md">
                    Đơn hàng #{{ $order['id'] }} đã được ghi nhận thanh toán và đang chuyển sang bước xử lý.
                </p>
            @elseif ($state === 'cancelled')
                <div class="w-16 h-16 rounded-full bg-error-container/60 text-error flex items-center justify-center">
                    <span class="material-symbols-outlined text-4xl">cancel</span>
                </div>
                <h1 class="font-headline-lg text-headline-lg text-on-surface font-extrabold">
                    Đơn hàng đã hủy
                </h1>
                <p class="font-body-md text-on-surface-variant max-w-md">
                    Đơn hàng #{{ $order['id'] }} hiện ở trạng thái đã hủy trên hệ thống.
                </p>
            @elseif ($state === 'pending')
                <div class="w-16 h-16 rounded-full bg-secondary-fixed text-on-secondary-fixed flex items-center justify-center">
                    <span class="material-symbols-outlined text-4xl">schedule</span>
                </div>
                <h1 class="font-headline-lg text-headline-lg text-on-surface font-extrabold">
                    Đang chờ xác nhận thanh toán
                </h1>
                <p class="font-body-md text-on-surface-variant max-w-md">
                    @if ($source === 'cancel')
                        Bạn vừa quay lại từ cổng thanh toán PayOS. Hệ thống vẫn chưa ghi nhận thanh toán cho đơn #{{ $order['id'] }}.
                    @else
                        Hệ thống đang đối chiếu kết quả thanh toán thực tế cho đơn #{{ $order['id'] }}. Nếu bạn vừa chuyển khoản xong, trạng thái sẽ cập nhật sau ít giây.
                    @endif
                </p>
            @else
                <div class="w-16 h-16 rounded-full bg-surface-container text-on-surface-variant flex items-center justify-center">
                    <span class="material-symbols-outlined text-4xl">receipt_long</span>
                </div>
                <h1 class="font-headline-lg text-headline-lg text-on-surface font-extrabold">
                    Chưa xác định được đơn hàng
                </h1>
                <p class="font-body-md text-on-surface-variant max-w-md">
                    Vui lòng kiểm tra lại trong lịch sử đơn hàng để xem trạng thái thanh toán mới nhất.
                </p>
            @endif

            @if ($order)
                <div class="w-full max-w-md rounded-2xl bg-surface-container-low p-4 text-left flex flex-col gap-1.5 font-body-sm mt-2">
                    <div class="flex justify-between">
                        <span class="text-on-surface-variant">Mã đơn hàng</span>
                        <span class="font-bold text-on-surface">#{{ $order['id'] }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-on-surface-variant">Trạng thái đơn</span>
                        <span class="font-bold text-on-surface">{{ $order['statusLabel'] }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-on-surface-variant">Thanh toán</span>
                        <span class="font-bold text-on-surface">
                            {{ $payment['paymentStatusLabel'] ?? ($order['isPaid'] ? 'Đã thanh toán' : 'Chưa thanh toán') }}
                        </span>
                    </div>
                    <div class="flex justify-between pt-1 border-t border-outline-variant/20">
                        <span class="text-on-surface-variant">Tổng thanh toán</span>
                        <span class="font-bold text-primary">{{ number_format($order['totalPrice'], 0, ',', '.') }}đ</span>
                    </div>
                </div>
            @endif

            <div class="flex flex-wrap items-center justify-center gap-3 mt-3">
                @if ($canRetryPayos && $order)
                    <form method="POST" action="{{ route('account.orders.pay', $order['id']) }}">
                        @csrf
                        <button type="submit"
                            class="inline-flex items-center gap-2 px-5 py-2.5 rounded-full bg-primary hover:bg-primary-container text-on-primary font-label-md font-bold shadow-sm transition-colors">
                            <span class="material-symbols-outlined text-[20px]">qr_code_2</span>
                            <span>Thanh toán lại</span>
                        </button>
                    </form>
                @endif

                @if ($order)
                    <a href="{{ url()->full() }}"
                        class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-full bg-surface-container-low hover:bg-surface-container text-on-surface font-label-md font-bold transition-colors">
                        <span class="material-symbols-outlined text-[18px]">refresh</span>
                        <span>Kiểm tra lại</span>
                    </a>
                    <a href="{{ route('account.orders.show', $order['id']) }}"
                        class="inline-flex items-center gap-1.5 px-5 py-2.5 rounded-full bg-secondary-fixed text-on-secondary-fixed font-label-md font-bold hover:opacity-90 transition-opacity">
                        <span>Xem chi tiết đơn hàng</span>
                    </a>
                @else
                    <a href="{{ route('account.orders') }}"
                        class="inline-flex items-center gap-1.5 px-5 py-2.5 rounded-full bg-primary text-on-primary font-label-md font-bold">
                        <span>Về lịch sử đơn hàng</span>
                    </a>
                @endif
            </div>

            @if ($shouldAutoReload && $order)
                <p id="payos-auto-reload-hint" class="font-body-sm text-on-surface-variant mt-1">
                    Đang tự động kiểm tra cập nhật từ PayOS...
                </p>
                <script>
                    (function () {
                        const key = 'payos_poll_' + @json($order['id']);
                        const attempts = Number(sessionStorage.getItem(key) || '0');
                        const maxAttempts = 5;
                        if (attempts >= maxAttempts) {
                            const hint = document.getElementById('payos-auto-reload-hint');
                            if (hint) {
                                hint.textContent = 'Nếu bạn đã chuyển khoản, vui lòng bấm "Kiểm tra lại" sau vài giây.';
                            }
                            return;
                        }
                        sessionStorage.setItem(key, String(attempts + 1));
                        setTimeout(function () {
                            window.location.reload();
                        }, 3000);
                    })();
                </script>
            @endif
        </div>
    </div>
</x-customer-layout>
