<x-seller-layout title="Đơn hàng của quán">
    @php
        $orders = is_array($orders ?? null) ? $orders : [];
        $counts = is_array($counts ?? null) ? $counts : [];
        $activeTab = (string) ($activeTab ?? 'all');
        $selectedOrder = is_array($selectedOrder ?? null) ? $selectedOrder : null;

        $statusLabels = [
            'pending' => 'Chờ nhận',
            'processing' => 'Đang chuẩn bị',
            'accepted' => 'Món xong',
            'shipping' => 'Đang giao',
            'completed' => 'Hoàn tất',
            'cancelled' => 'Đã hủy',
        ];
        $tabs = [
            'all' => 'Tất cả',
            'pending' => 'Chờ nhận',
            'processing' => 'Đang chuẩn bị',
            'accepted' => 'Món xong',
            'shipping' => 'Đang giao',
            'completed' => 'Hoàn tất',
            'cancelled' => 'Đã hủy',
        ];
    @endphp

    <div class="px-space-lg py-space-md max-w-7xl mx-auto w-full flex flex-col gap-space-md">
        <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-space-sm">
            <div>
                <h1 class="font-headline-md text-headline-md text-on-surface">Quản lý đơn hàng</h1>
                <p class="font-body-sm text-on-surface-variant">Tự động kiểm tra đơn mới mỗi 30 giây.</p>
            </div>
            <a href="{{ route('seller.orders.index', ['tab' => $activeTab]) }}"
                class="px-space-md py-space-sm rounded-xl bg-surface-container-high text-on-surface font-label-md flex items-center gap-space-xs">
                <span class="material-symbols-outlined text-[18px]">refresh</span>
                Làm mới
            </a>
        </div>

        <div id="newOrderAlert" class="hidden rounded-xl bg-primary-container text-on-primary-container px-space-md py-space-sm flex items-center justify-between">
            <span>Có đơn hàng mới hoặc cập nhật trạng thái vừa đến!</span>
            <a href="{{ route('seller.orders.index', ['tab' => 'pending']) }}" class="font-label-md underline">Tải lại ngay</a>
        </div>

        @if (session('status'))
            <div class="rounded-xl bg-tertiary-container/40 border border-tertiary/30 text-on-surface px-space-md py-space-sm font-body-md">
                {{ session('status') }}
            </div>
        @endif

        @if (! empty($apiError))
            <div class="rounded-xl bg-error-container text-on-error-container px-space-md py-space-sm font-body-md">
                {{ $apiError }}
            </div>
        @endif

        @if ($errors->any())
            <div class="rounded-xl bg-error-container text-on-error-container px-space-md py-space-sm font-body-md">
                <ul class="list-disc pl-5 space-y-1">
                    @foreach ($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- Tabs trạng thái --}}
        <div class="flex items-center gap-space-xs overflow-x-auto pb-1">
            @foreach ($tabs as $key => $label)
                @php $isActive = $activeTab === $key; @endphp
                <a href="{{ route('seller.orders.index', ['tab' => $key]) }}"
                    class="px-space-md py-space-xs rounded-xl font-label-md whitespace-nowrap {{ $isActive ? 'bg-primary text-on-primary' : 'bg-surface-container-lowest text-on-surface hover:bg-surface-container-high' }}">
                    {{ $label }} ({{ (int) ($counts[$key] ?? 0) }})
                </a>
            @endforeach
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-space-lg items-start">
            {{-- Danh sách đơn --}}
            <div class="lg:col-span-6 flex flex-col gap-space-sm">
                @if ($orders === [])
                    <div class="rounded-xl bg-surface-container-lowest p-space-xl text-center text-on-surface-variant shadow-sm">
                        Không có đơn hàng nào trong mục này.
                    </div>
                @else
                    @foreach ($orders as $order)
                        @php
                            $oid = (string) ($order['id'] ?? '');
                            $st = mb_strtolower((string) ($order['status'] ?? 'pending'));
                            $isSelected = $selectedOrder && (string) ($selectedOrder['id'] ?? '') === $oid;
                        @endphp
                        <a href="{{ route('seller.orders.index', ['tab' => $activeTab, 'order_id' => $oid]) }}"
                            class="block rounded-xl p-space-md shadow-sm transition-colors {{ $isSelected ? 'bg-primary-container/40 border border-primary' : 'bg-surface-container-lowest hover:bg-surface-container-low' }}">
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-title-md text-on-surface">#{{ $order['code'] ?? $oid }}</span>
                                <span class="px-2.5 py-0.5 rounded-full text-label-sm bg-surface-container-high text-on-surface">
                                    {{ $statusLabels[$st] ?? $st }}
                                </span>
                            </div>
                            <p class="font-body-sm text-on-surface-variant mt-1">
                                {{ $order['customerName'] ?? 'Khách hàng' }} • {{ $order['time'] ?? '' }}
                            </p>
                            <div class="flex items-center justify-between mt-2 font-title-sm text-primary">
                                <span>{{ number_format((float) ($order['totalPrice'] ?? 0), 0, ',', '.') }}đ</span>
                                <span class="text-label-sm text-on-surface-variant">{{ strtoupper((string) ($order['paymentMethod'] ?? 'COD')) }}</span>
                            </div>
                        </a>
                    @endforeach
                @endif
            </div>

            {{-- Chi tiết đơn + nút thao tác state machine --}}
            <div class="lg:col-span-6">
                @if ($selectedOrder)
                    @php
                        $selId = (string) ($selectedOrder['id'] ?? '');
                        $selStatus = mb_strtolower((string) ($selectedOrder['status'] ?? ''));
                        $items = is_array($selectedOrder['items'] ?? null) ? $selectedOrder['items'] : [];
                    @endphp
                    <div class="rounded-xl bg-surface-container-lowest p-space-lg shadow-sm flex flex-col gap-space-md">
                        <div class="flex items-center justify-between border-b border-outline-variant/20 pb-space-sm">
                            <div>
                                <h2 class="font-headline-sm text-on-surface">Đơn #{{ $selectedOrder['code'] ?? $selId }}</h2>
                                <p class="font-body-sm text-on-surface-variant">{{ $selectedOrder['time'] ?? '' }}</p>
                            </div>
                            <span class="px-3 py-1 rounded-full bg-secondary-container text-on-secondary-container font-label-md">
                                {{ $statusLabels[$selStatus] ?? $selStatus }}
                            </span>
                        </div>

                        <div class="text-body-sm text-on-surface space-y-1">
                            <p><strong>Khách nhận:</strong> {{ $selectedOrder['customerName'] ?? '—' }} ({{ $selectedOrder['customerPhone'] ?? '—' }})</p>
                            <p><strong>Địa chỉ:</strong> {{ $selectedOrder['customerAddress'] ?? '—' }}</p>
                            <p><strong>Thanh toán:</strong> {{ strtoupper((string) ($selectedOrder['paymentMethod'] ?? 'COD')) }} — {{ ! empty($selectedOrder['isPaid']) ? 'Đã thanh toán' : ($selectedOrder['paymentStatus'] ?? 'Chưa thanh toán') }}</p>
                            @if (! empty($selectedOrder['note']))
                                <p><strong>Ghi chú khách:</strong> {{ $selectedOrder['note'] }}</p>
                            @endif
                            @if (! empty($selectedOrder['cancelReason']))
                                <p class="text-error"><strong>Lý do hủy:</strong> {{ $selectedOrder['cancelReason'] }}</p>
                            @endif
                        </div>

                        <div class="border-t border-outline-variant/20 pt-space-sm flex flex-col gap-2">
                            <h3 class="font-label-md text-on-surface">Danh sách món ({{ count($items) }})</h3>
                            @foreach ($items as $item)
                                <div class="p-2 rounded-lg bg-surface-container-low text-body-sm">
                                    <div class="flex justify-between font-medium">
                                        <span>{{ (int) ($item['quantity'] ?? 1) }}x {{ $item['name'] ?? '' }}</span>
                                        <span>{{ number_format((float) ($item['price'] ?? 0), 0, ',', '.') }}đ</span>
                                    </div>
                                    @if (! empty($item['optionsSummary']))
                                        <p class="text-on-surface-variant text-xs mt-0.5">+ {{ $item['optionsSummary'] }}</p>
                                    @endif
                                    @if (! empty($item['note']))
                                        <p class="text-on-surface-variant text-xs italic">Ghi chú: {{ $item['note'] }}</p>
                                    @endif
                                </div>
                            @endforeach
                        </div>

                        <div class="border-t border-outline-variant/20 pt-space-sm text-body-sm space-y-1">
                            <div class="flex justify-between">
                                <span>Tạm tính món</span>
                                <span>{{ number_format((float) ($selectedOrder['totalDishPrice'] ?? 0), 0, ',', '.') }}đ</span>
                            </div>
                            <div class="flex justify-between">
                                <span>Phí giao hàng</span>
                                <span>{{ number_format((float) ($selectedOrder['shippingFee'] ?? 0), 0, ',', '.') }}đ</span>
                            </div>
                            <div class="flex justify-between">
                                <span>Phí dịch vụ</span>
                                <span>{{ number_format((float) ($selectedOrder['serviceFee'] ?? 0), 0, ',', '.') }}đ</span>
                            </div>
                            <div class="flex justify-between">
                                <span>Giảm giá</span>
                                <span>-{{ number_format((float) ($selectedOrder['discountAmount'] ?? 0), 0, ',', '.') }}đ</span>
                            </div>
                            <div class="flex justify-between font-title-md text-primary pt-1 border-t border-outline-variant/10">
                                <span>Tổng cộng</span>
                                <span>{{ number_format((float) ($selectedOrder['totalPrice'] ?? 0), 0, ',', '.') }}đ</span>
                            </div>
                        </div>

                        {{-- Nút hành động đúng state machine Seller --}}
                        @if (in_array($selStatus, ['pending', 'processing'], true))
                            <div class="border-t border-outline-variant/20 pt-space-sm flex flex-col gap-space-sm">
                                @if ($selStatus === 'pending')
                                    <form method="POST" action="{{ route('seller.orders.update', ['orderId' => $selId]) }}" data-disable-on-submit>
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="_submit_token" value="{{ $submitToken }}" />
                                        <input type="hidden" name="tab" value="{{ $activeTab }}" />
                                        <input type="hidden" name="status" value="processing" />
                                        <button type="submit" data-submit-btn class="w-full px-space-md py-space-sm rounded-xl bg-primary text-on-primary font-label-md disabled:opacity-50">
                                            Nhận đơn (Chuyển sang Đang chuẩn bị)
                                        </button>
                                    </form>
                                @elseif ($selStatus === 'processing')
                                    <form method="POST" action="{{ route('seller.orders.update', ['orderId' => $selId]) }}" data-disable-on-submit>
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="_submit_token" value="{{ $submitToken }}" />
                                        <input type="hidden" name="tab" value="{{ $activeTab }}" />
                                        <input type="hidden" name="status" value="accepted" />
                                        <button type="submit" data-submit-btn class="w-full px-space-md py-space-sm rounded-xl bg-tertiary text-on-tertiary font-label-md disabled:opacity-50">
                                            Món xong (Sẵn sàng giao)
                                        </button>
                                    </form>
                                @endif

                                <form method="POST" action="{{ route('seller.orders.update', ['orderId' => $selId]) }}" data-disable-on-submit
                                    class="flex flex-col sm:flex-row gap-space-xs">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="_submit_token" value="{{ $submitToken }}" />
                                    <input type="hidden" name="tab" value="{{ $activeTab }}" />
                                    <input type="hidden" name="status" value="cancelled" />
                                    <input type="text" name="cancel_reason" required maxlength="255" placeholder="Nhập lý do hủy đơn (bắt buộc)..."
                                        class="flex-1 px-3 py-2 rounded-xl bg-surface-container-low text-body-sm" />
                                    <button type="submit" data-submit-btn class="px-space-md py-2 rounded-xl bg-error-container text-on-error-container font-label-md disabled:opacity-50">
                                        Hủy đơn
                                    </button>
                                </form>
                            </div>
                        @endif
                    </div>
                @else
                    <div class="rounded-xl bg-surface-container-lowest p-space-xl text-center text-on-surface-variant shadow-sm">
                        Chọn một đơn hàng để xem chi tiết.
                    </div>
                @endif
            </div>
        </div>
    </div>

    <script>
        document.querySelectorAll('form[data-disable-on-submit]').forEach(function (form) {
            form.addEventListener('submit', function () {
                setTimeout(function () {
                    form.querySelectorAll('button[type="submit"], [data-submit-btn]').forEach(function (btn) {
                        btn.disabled = true;
                    });
                }, 0);
            });
        });

        (function () {
            var initialPending = {{ (int) ($counts['pending'] ?? 0) }};
            var initialTotal = {{ (int) ($counts['all'] ?? 0) }};
            setInterval(function () {
                fetch('{{ route('seller.orders.poll') }}', { headers: { 'Accept': 'application/json' } })
                    .then(function (r) { return r.ok ? r.json() : null; })
                    .then(function (data) {
                        if (!data || !data.ok) return;
                        if (data.pendingCount > initialPending || data.totalCount > initialTotal) {
                            var alertBox = document.getElementById('newOrderAlert');
                            if (alertBox) alertBox.classList.remove('hidden');
                        }
                    })
                    .catch(function () {});
            }, 30000);
        })();
    </script>
</x-seller-layout>
