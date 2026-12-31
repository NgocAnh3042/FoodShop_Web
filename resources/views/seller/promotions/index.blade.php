<x-seller-layout title="Khuyến mãi của quán">
    @php
        $vouchers = is_array($vouchers ?? null) ? $vouchers : [];
    @endphp

    <div class="px-space-lg py-space-md max-w-7xl mx-auto w-full flex flex-col gap-space-lg">
        <div>
            <h1 class="font-headline-md text-on-surface">Voucher riêng của quán</h1>
            <p class="font-body-sm text-on-surface-variant">Tạo và quản lý mã giảm giá riêng do cửa hàng tài trợ (`/api/stores/mine/vouchers`).</p>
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

        {{-- Form tạo voucher mới --}}
        <form method="POST" action="{{ route('seller.promotions.store') }}" data-disable-on-submit
            class="rounded-xl bg-surface-container-lowest p-space-lg shadow-sm grid grid-cols-1 md:grid-cols-3 gap-space-md">
            @csrf
            <input type="hidden" name="_submit_token" value="{{ $submitToken }}" />

            <div>
                <label class="font-label-sm text-on-surface-variant">Mã voucher *</label>
                <input type="text" name="code" required maxlength="64" value="{{ old('code') }}" placeholder="QUANGIAM20"
                    class="w-full px-3 py-2 rounded-xl bg-surface-container-low text-body-sm" />
            </div>
            <div>
                <label class="font-label-sm text-on-surface-variant">Tiêu đề *</label>
                <input type="text" name="title" required maxlength="180" value="{{ old('title') }}" placeholder="Giảm 20k cho đơn từ 100k"
                    class="w-full px-3 py-2 rounded-xl bg-surface-container-low text-body-sm" />
            </div>
            <div>
                <label class="font-label-sm text-on-surface-variant">Loại giảm giá *</label>
                <select name="type" class="w-full px-3 py-2 rounded-xl bg-surface-container-low text-body-sm">
                    <option value="percentage" @selected(old('type') === 'percentage')>Phần trăm (%)</option>
                    <option value="fixed" @selected(old('type') === 'fixed')>Tiền cố định (VNĐ)</option>
                    <option value="free_shipping" @selected(old('type') === 'free_shipping')>Miễn phí ship</option>
                </select>
            </div>
            <div>
                <label class="font-label-sm text-on-surface-variant">Giá trị (&gt; 0) *</label>
                <input type="number" name="value" required min="1" step="any" value="{{ old('value') }}"
                    class="w-full px-3 py-2 rounded-xl bg-surface-container-low text-body-sm" />
            </div>
            <div>
                <label class="font-label-sm text-on-surface-variant">Đơn tối thiểu (VNĐ)</label>
                <input type="number" name="min_order_value" min="0" step="1000" value="{{ old('min_order_value') }}"
                    class="w-full px-3 py-2 rounded-xl bg-surface-container-low text-body-sm" />
            </div>
            <div>
                <label class="font-label-sm text-on-surface-variant">Giới hạn lượt dùng</label>
                <input type="number" name="usage_limit" min="0" value="{{ old('usage_limit') }}"
                    class="w-full px-3 py-2 rounded-xl bg-surface-container-low text-body-sm" />
            </div>
            <div>
                <label class="font-label-sm text-on-surface-variant">Ngày bắt đầu *</label>
                <input type="datetime-local" name="start_date" required value="{{ old('start_date') }}"
                    class="w-full px-3 py-2 rounded-xl bg-surface-container-low text-body-sm" />
            </div>
            <div>
                <label class="font-label-sm text-on-surface-variant">Ngày kết thúc *</label>
                <input type="datetime-local" name="end_date" required value="{{ old('end_date') }}"
                    class="w-full px-3 py-2 rounded-xl bg-surface-container-low text-body-sm" />
            </div>
            <div>
                <label class="font-label-sm text-on-surface-variant">Trạng thái</label>
                <select name="status" class="w-full px-3 py-2 rounded-xl bg-surface-container-low text-body-sm">
                    <option value="active" @selected(old('status', 'active') === 'active')>Hoạt động</option>
                    <option value="inactive" @selected(old('status') === 'inactive')>Tạm tắt</option>
                </select>
            </div>
            <div class="md:col-span-3 flex justify-end">
                <button type="submit" data-submit-btn class="px-space-lg py-space-sm rounded-xl bg-primary text-on-primary font-label-md disabled:opacity-50">
                    Tạo voucher
                </button>
            </div>
        </form>

        {{-- Danh sách voucher của quán --}}
        <div class="rounded-xl bg-surface-container-lowest p-space-lg shadow-sm flex flex-col gap-space-sm">
            <h2 class="font-headline-sm text-on-surface">Danh sách voucher của quán ({{ count($vouchers) }})</h2>
            @forelse ($vouchers as $voucher)
                @php
                    $vid = (string) ($voucher['id'] ?? '');
                    $vStatus = mb_strtolower((string) ($voucher['status'] ?? 'active'));
                    $isActive = $vStatus === 'active';
                @endphp
                <div class="p-space-md rounded-xl bg-surface-container-low flex flex-col md:flex-row md:items-center justify-between gap-space-sm">
                    <div>
                        <p class="font-title-sm text-on-surface">
                            <span class="px-2 py-0.5 rounded bg-primary-container text-on-primary-container font-mono text-xs">{{ $voucher['code'] ?? '' }}</span>
                            {{ $voucher['title'] ?? '' }}
                        </p>
                        <p class="text-xs text-on-surface-variant mt-1">
                            Loại: {{ $voucher['type'] ?? '' }} • Giá trị: {{ $voucher['value'] ?? 0 }} • Đã dùng: {{ (int) ($voucher['usageCount'] ?? 0) }}/{{ (int) ($voucher['usageLimit'] ?? 0) }} • Trạng thái: {{ $vStatus }}
                        </p>
                    </div>
                    <div class="flex items-center gap-space-xs">
                        <form method="POST" action="{{ route('seller.promotions.update', ['id' => $vid]) }}" data-disable-on-submit>
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="_submit_token" value="{{ $submitToken }}" />
                            <input type="hidden" name="status" value="{{ $isActive ? 'inactive' : 'active' }}" />
                            <button type="submit" data-submit-btn class="px-3 py-1.5 rounded-lg bg-secondary text-on-secondary text-xs disabled:opacity-50">
                                {{ $isActive ? 'Tạm tắt' : 'Kích hoạt' }}
                            </button>
                        </form>
                        <form method="POST" action="{{ route('seller.promotions.destroy', ['id' => $vid]) }}"
                            onsubmit="return confirm('Xác nhận xóa voucher này?');" data-disable-on-submit>
                            @csrf
                            @method('DELETE')
                            <input type="hidden" name="_submit_token" value="{{ $submitToken }}" />
                            <button type="submit" data-submit-btn class="px-3 py-1.5 rounded-lg bg-error-container text-on-error-container text-xs disabled:opacity-50">
                                Xóa
                            </button>
                        </form>
                    </div>
                </div>
            @empty
                <p class="text-body-sm text-on-surface-variant">Quán chưa có voucher riêng nào.</p>
            @endforelse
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
    </script>
</x-seller-layout>
