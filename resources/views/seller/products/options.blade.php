<x-seller-layout title="Nhóm topping món ăn">
    @php
        $groups = is_array($groups ?? null) ? $groups : [];
    @endphp

    <div class="px-space-lg py-space-md max-w-5xl mx-auto w-full flex flex-col gap-space-lg">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="font-headline-md text-headline-md text-on-surface">Nhóm topping — Món #{{ $dishId }}</h1>
                <p class="font-body-sm text-on-surface-variant">
                    Lưu ý: Khi cập nhật, hệ thống gửi đầy đủ tất cả nhóm hiện có để tránh ghi đè mất dữ liệu.
                </p>
            </div>
            <a href="{{ route('seller.products.index') }}" class="px-space-md py-space-sm rounded-xl bg-surface-container-high text-on-surface font-label-md">
                Quay lại thực đơn
            </a>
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

        {{-- Form sửa toàn bộ nhóm hiện có --}}
        <form method="POST" action="{{ route('seller.products.options.save', ['dishId' => $dishId]) }}" data-disable-on-submit
            class="rounded-xl bg-surface-container-lowest p-space-lg shadow-sm flex flex-col gap-space-md">
            @csrf
            @method('PUT')
            <input type="hidden" name="_submit_token" value="{{ $submitToken }}" />
            <input type="hidden" name="mode" value="replace" />

            <h2 class="font-headline-sm text-on-surface">Danh sách nhóm topping hiện có ({{ count($groups) }})</h2>

            @if ($groups === [])
                <p class="font-body-md text-on-surface-variant">Món này chưa có nhóm topping nào.</p>
            @else
                @foreach ($groups as $gIdx => $group)
                    <div class="p-space-md rounded-xl bg-surface-container-low flex flex-col gap-space-sm">
                        @if (! empty($group['id']))
                            <input type="hidden" name="groups[{{ $gIdx }}][id]" value="{{ $group['id'] }}" />
                        @endif
                        <div class="grid grid-cols-1 md:grid-cols-4 gap-space-sm">
                            <div class="md:col-span-2">
                                <label class="font-label-sm text-on-surface-variant">Tên nhóm *</label>
                                <input type="text" name="groups[{{ $gIdx }}][name]" required value="{{ $group['name'] ?? '' }}"
                                    class="w-full px-3 py-1.5 rounded-lg bg-surface-container-lowest text-body-sm" />
                            </div>
                            <div>
                                <label class="font-label-sm text-on-surface-variant">Chọn tối thiểu</label>
                                <input type="number" name="groups[{{ $gIdx }}][min_select]" min="0" value="{{ (int) ($group['minSelect'] ?? 0) }}"
                                    class="w-full px-3 py-1.5 rounded-lg bg-surface-container-lowest text-body-sm" />
                            </div>
                            <div>
                                <label class="font-label-sm text-on-surface-variant">Chọn tối đa</label>
                                <input type="number" name="groups[{{ $gIdx }}][max_select]" min="1" value="{{ (int) ($group['maxSelect'] ?? 1) }}"
                                    class="w-full px-3 py-1.5 rounded-lg bg-surface-container-lowest text-body-sm" />
                            </div>
                        </div>

                        <div class="flex flex-col gap-space-xs pl-space-sm border-l-2 border-primary/30">
                            @foreach (($group['options'] ?? []) as $oIdx => $opt)
                                <div class="grid grid-cols-12 gap-space-xs items-center">
                                    @if (! empty($opt['id']))
                                        <input type="hidden" name="groups[{{ $gIdx }}][options][{{ $oIdx }}][id]" value="{{ $opt['id'] }}" />
                                    @endif
                                    <div class="col-span-6">
                                        <input type="text" name="groups[{{ $gIdx }}][options][{{ $oIdx }}][name]" required
                                            value="{{ $opt['name'] ?? '' }}" placeholder="Tên lựa chọn"
                                            class="w-full px-3 py-1.5 rounded-lg bg-surface-container-lowest text-body-sm" />
                                    </div>
                                    <div class="col-span-4">
                                        <input type="number" name="groups[{{ $gIdx }}][options][{{ $oIdx }}][extra_price]" min="0" step="1000"
                                            value="{{ (int) ($opt['extraPrice'] ?? 0) }}" placeholder="Phụ thu (đ)"
                                            class="w-full px-3 py-1.5 rounded-lg bg-surface-container-lowest text-body-sm" />
                                    </div>
                                    <label class="col-span-2 flex items-center gap-1 text-body-sm">
                                        <input type="checkbox" name="groups[{{ $gIdx }}][options][{{ $oIdx }}][available]" value="1"
                                            @checked((bool) ($opt['available'] ?? true)) />
                                        <span>Còn</span>
                                    </label>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endforeach

                <div class="flex justify-end">
                    <button type="submit" data-submit-btn class="px-space-lg py-space-sm rounded-xl bg-primary text-on-primary font-label-md disabled:opacity-50">
                        Lưu toàn bộ nhóm topping
                    </button>
                </div>
            @endif
        </form>

        {{-- Form thêm nhóm mới (tự động đọc & giữ đủ nhóm hiện có) --}}
        <form method="POST" action="{{ route('seller.products.options.save', ['dishId' => $dishId]) }}" data-disable-on-submit
            class="rounded-xl bg-surface-container-lowest p-space-lg shadow-sm flex flex-col gap-space-md">
            @csrf
            @method('PUT')
            <input type="hidden" name="_submit_token" value="{{ $submitToken }}" />
            <input type="hidden" name="mode" value="append" />

            <h2 class="font-headline-sm text-on-surface">Thêm nhóm topping mới</h2>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-space-sm">
                <input type="text" name="group[name]" required placeholder="Tên nhóm (vd: Kích cỡ)"
                    class="px-3 py-2 rounded-xl bg-surface-container-low text-body-sm" />
                <input type="number" name="group[min_select]" min="0" value="0" placeholder="Chọn tối thiểu"
                    class="px-3 py-2 rounded-xl bg-surface-container-low text-body-sm" />
                <input type="number" name="group[max_select]" min="1" value="1" placeholder="Chọn tối đa"
                    class="px-3 py-2 rounded-xl bg-surface-container-low text-body-sm" />
            </div>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-space-sm">
                <input type="text" name="group[options][0][name]" required placeholder="Lựa chọn đầu tiên (vd: Size L)"
                    class="px-3 py-2 rounded-xl bg-surface-container-low text-body-sm" />
                <input type="number" name="group[options][0][extra_price]" min="0" step="1000" value="0" placeholder="Phụ thu (đ)"
                    class="px-3 py-2 rounded-xl bg-surface-container-low text-body-sm" />
                <label class="flex items-center gap-2 text-body-sm">
                    <input type="checkbox" name="group[options][0][available]" value="1" checked />
                    <span>Còn hàng</span>
                </label>
            </div>
            <div class="flex justify-end">
                <button type="submit" data-submit-btn class="px-space-lg py-space-sm rounded-xl bg-secondary text-on-secondary font-label-md disabled:opacity-50">
                    Thêm nhóm topping
                </button>
            </div>
        </form>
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
