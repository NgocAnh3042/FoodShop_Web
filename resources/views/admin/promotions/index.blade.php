<x-admin-layout title="Quản lý khuyến mãi toàn sàn">
    @php
        $promotions = is_array($promotions ?? null) ? $promotions : [];
        $stores = is_array($stores ?? null) ? $stores : [];
    @endphp

    <div class="px-space-lg py-space-md max-w-7xl mx-auto w-full flex flex-col gap-space-lg">
        <div>
            <h1 class="font-headline-md text-on-surface">Quản lý khuyến mãi toàn sàn</h1>
            <p class="font-body-sm text-on-surface-variant">Tạo, bật/tắt và xóa khuyến mãi qua `/api/promotions`.</p>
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

        {{-- Form tạo khuyến mãi --}}
        <form method="POST" action="{{ route('admin.promotions.store') }}" data-disable-on-submit
            class="rounded-xl bg-surface-container-lowest p-space-lg shadow-sm grid grid-cols-1 md:grid-cols-3 gap-space-md">
            @csrf
            <input type="hidden" name="_submit_token" value="{{ $submitToken }}" />

            <div>
                <label class="font-label-sm text-on-surface-variant">Mã khuyến mãi *</label>
                <input type="text" name="code" required maxlength="64" value="{{ old('code') }}" placeholder="FOODHUB50"
                    class="w-full px-3 py-2 rounded-xl bg-surface-container-low text-body-sm" />
            </div>
            <div>
                <label class="font-label-sm text-on-surface-variant">Tiêu đề *</label>
                <input type="text" name="title" required maxlength="180" value="{{ old('title') }}" placeholder="Giảm 50% đơn đầu"
                    class="w-full px-3 py-2 rounded-xl bg-surface-container-low text-body-sm" />
            </div>
            <div>
                <label class="font-label-sm text-on-surface-variant">Loại *</label>
                <select name="type" class="w-full px-3 py-2 rounded-xl bg-surface-container-low text-body-sm">
                    <option value="percentage" @selected(old('type') === 'percentage')>Giảm theo % (percentage)</option>
                    <option value="fixed" @selected(old('type') === 'fixed')>Giảm tiền cố định (fixed)</option>
                    <option value="free_shipping" @selected(old('type') === 'free_shipping')>Miễn phí ship (free_shipping)</option>
                </select>
            </div>
            <div>
                <label class="font-label-sm text-on-surface-variant">Giá trị (&gt; 0) *</label>
                <input type="number" name="value" required min="1" step="any" value="{{ old('value') }}"
                    class="w-full px-3 py-2 rounded-xl bg-surface-container-low text-body-sm" />
            </div>
            <div>
                <label class="font-label-sm text-on-surface-variant">Giảm tối đa (VNĐ)</label>
                <input type="number" name="max_discount" min="0" step="1000" value="{{ old('max_discount') }}"
                    class="w-full px-3 py-2 rounded-xl bg-surface-container-low text-body-sm" />
            </div>
            <div>
                <label class="font-label-sm text-on-surface-variant">Đơn tối thiểu (VNĐ)</label>
                <input type="number" name="min_order_value" min="0" step="1000" value="{{ old('min_order_value') }}"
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
                    <option value="active" @selected(old('status', 'active') === 'active')>Hoạt động (active)</option>
                    <option value="inactive" @selected(old('status') === 'inactive')>Tạm tắt (inactive)</option>
                </select>
            </div>
            <div class="md:col-span-3 flex justify-end">
                <button type="submit" data-submit-btn class="px-space-lg py-space-sm rounded-xl bg-primary text-on-primary font-label-md disabled:opacity-50">
                    Tạo khuyến mãi
                </button>
            </div>
        </form>

        {{-- Danh sách khuyến mãi --}}
        <div class="rounded-xl bg-surface-container-lowest p-space-lg shadow-sm">
            <h2 class="font-headline-sm text-on-surface mb-space-md">Danh sách khuyến mãi ({{ count($promotions) }})</h2>
            <div class="flex flex-col gap-space-sm">
                @forelse ($promotions as $promo)
                    @php
                        $pid = (string) ($promo['id'] ?? '');
                        $pStatus = mb_strtolower((string) ($promo['status'] ?? 'active'));
                        $isActive = $pStatus === 'active';
                    @endphp
                    <div class="p-space-md rounded-xl bg-surface-container-low flex flex-col md:flex-row md:items-center justify-between gap-space-sm">
                        <div>
                            <p class="font-title-sm text-on-surface">
                                <span class="px-2 py-0.5 rounded bg-primary-container text-on-primary-container font-mono text-xs">{{ $promo['code'] ?? '' }}</span>
                                {{ $promo['title'] ?? '' }}
                            </p>
                            <p class="text-xs text-on-surface-variant mt-1">
                                Loại: {{ $promo['type'] ?? '' }} • Giá trị: {{ $promo['value'] ?? 0 }} • Trạng thái: {{ $pStatus }}
                            </p>
                        </div>
                        <div class="flex items-center gap-space-xs">
                            <form method="POST" action="{{ route('admin.promotions.update', ['id' => $pid]) }}" data-disable-on-submit>
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="_submit_token" value="{{ $submitToken }}" />
                                <input type="hidden" name="status" value="{{ $isActive ? 'inactive' : 'active' }}" />
                                <button type="submit" data-submit-btn class="px-3 py-1.5 rounded-lg bg-secondary text-on-secondary text-xs disabled:opacity-50">
                                    {{ $isActive ? 'Tạm tắt' : 'Kích hoạt' }}
                                </button>
                            </form>
                            <form method="POST" action="{{ route('admin.promotions.destroy', ['id' => $pid]) }}"
                                onsubmit="return confirm('Xác nhận xóa khuyến mãi này?');" data-disable-on-submit>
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
                    <p class="text-body-sm text-on-surface-variant">Chưa có khuyến mãi nào.</p>
                @endforelse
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
    </script>
</x-admin-layout>
