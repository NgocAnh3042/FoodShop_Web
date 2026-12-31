<x-seller-layout title="Cài đặt quán">
    @php
        $store = is_array($store ?? null) ? $store : [];
        $weeklyHours = is_array($weeklyHours ?? null) ? $weeklyHours : [];
        $dayNames = [
            1 => 'Thứ 2',
            2 => 'Thứ 3',
            3 => 'Thứ 4',
            4 => 'Thứ 5',
            5 => 'Thứ 6',
            6 => 'Thứ 7',
            0 => 'Chủ nhật',
        ];
        $hoursByDay = [];
        foreach ($weeklyHours as $item) {
            if (is_array($item) && array_key_exists('weekday', $item)) {
                $hoursByDay[(int) $item['weekday']] = $item;
            }
        }
        $coverUrl = trim((string) ($store['coverImage'] ?? ''));
        $avatarUrl = trim((string) ($store['avatarUrl'] ?? ''));
        $isOpen = (bool) ($store['isOpen'] ?? true);
        $opLabel = (string) ($store['operationalStatusLabel'] ?? ($isOpen ? 'Đang mở cửa' : 'Đang đóng cửa'));
        $isPaused = strtoupper((string) ($store['operationalStatus'] ?? '')) === 'PAUSED';
    @endphp

    <div class="flex flex-col w-full">
        <div class="p-space-lg max-w-7xl mx-auto w-full flex flex-col gap-space-lg">
            {{-- Header trạng thái quán --}}
            <div class="rounded-xl bg-surface-container-low p-space-lg shadow-sm flex flex-col md:flex-row justify-between items-start md:items-center gap-space-md">
                <div class="flex items-center gap-space-md">
                    <div class="w-14 h-14 rounded-xl bg-primary-container text-on-primary-container flex items-center justify-center shadow-sm overflow-hidden">
                        @if ($avatarUrl !== '')
                            <img src="{{ $avatarUrl }}" alt="Ảnh đại diện quán" class="w-full h-full object-cover" />
                        @else
                            <span class="material-symbols-outlined text-[32px]">storefront</span>
                        @endif
                    </div>
                    <div>
                        <div class="flex flex-wrap items-center gap-space-xs">
                            <h1 class="font-headline-md text-headline-md text-on-surface">
                                {{ $store['name'] ?? 'Thông tin cửa hàng' }}
                            </h1>
                            <span class="px-space-xs py-0.5 rounded-full text-label-sm {{ $isPaused ? 'bg-error-container text-on-error-container' : 'bg-tertiary-container text-on-tertiary-container' }}">
                                {{ $opLabel }}
                            </span>
                        </div>
                        <p class="font-body-md text-body-md text-on-surface-variant">
                            @if (! empty($store['id']))
                                Mã cửa hàng: #{{ $store['id'] }}
                            @endif
                            @if (! empty($store['address']))
                                • {{ $store['address'] }}
                            @endif
                        </p>
                    </div>
                </div>
            </div>

            {{-- Thông báo thành công / lỗi --}}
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

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-space-lg">
                {{-- Cột trái: Hồ sơ quán & Giờ mở cửa --}}
                <div class="lg:col-span-7 flex flex-col gap-space-lg">
                    {{-- Form 1: Thông tin quán --}}
                    <form method="POST" action="{{ route('seller.shop.update') }}" data-disable-on-submit
                        class="rounded-xl bg-surface-container-lowest p-space-lg shadow-sm flex flex-col gap-space-md">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="_submit_token" value="{{ $submitToken }}" />

                        <div class="flex items-center justify-between">
                            <h2 class="font-headline-sm text-headline-sm text-on-surface flex items-center gap-space-xs">
                                <span class="material-symbols-outlined text-primary text-[22px]">restaurant</span>
                                1. Hồ sơ quán ăn
                            </h2>
                            <label class="inline-flex items-center gap-space-xs cursor-pointer">
                                <input type="checkbox" name="is_open" value="1" class="accent-primary w-4 h-4"
                                    @checked(old('is_open', $isOpen)) />
                                <span class="font-label-md text-on-surface">Mở cửa bán hàng</span>
                            </label>
                        </div>

                        <div class="relative w-full h-40 rounded-xl overflow-hidden bg-surface-container-low">
                            <img src="{{ $coverUrl !== '' ? $coverUrl : asset('images/placeholders/store.svg') }}"
                                alt="Ảnh bìa quán" class="w-full h-full object-cover" />
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-space-md">
                            <div class="sm:col-span-2 flex flex-col gap-space-xs">
                                <label class="font-label-sm text-on-surface-variant uppercase">Tên cửa hàng *</label>
                                <input type="text" name="name" required maxlength="180"
                                    value="{{ old('name', $store['name'] ?? '') }}"
                                    class="w-full px-space-md py-space-sm rounded-xl bg-surface-container-low text-on-surface" />
                            </div>

                            <div class="sm:col-span-2 flex flex-col gap-space-xs">
                                <label class="font-label-sm text-on-surface-variant uppercase">Địa chỉ</label>
                                <input type="text" name="address" maxlength="500"
                                    value="{{ old('address', $store['address'] ?? '') }}"
                                    class="w-full px-space-md py-space-sm rounded-xl bg-surface-container-low text-on-surface" />
                            </div>

                            <div class="flex flex-col gap-space-xs">
                                <label class="font-label-sm text-on-surface-variant uppercase">Số điện thoại</label>
                                <input type="text" name="phone" maxlength="32"
                                    value="{{ old('phone', $store['phone'] ?? '') }}"
                                    class="w-full px-space-md py-space-sm rounded-xl bg-surface-container-low text-on-surface" />
                            </div>

                            <div class="flex flex-col gap-space-xs">
                                <label class="font-label-sm text-on-surface-variant uppercase">Thời gian chuẩn bị TB (phút)</label>
                                <input type="number" name="avg_prep_minutes" min="5" max="180"
                                    value="{{ old('avg_prep_minutes', $store['avgPrepMinutes'] ?? 15) }}"
                                    class="w-full px-space-md py-space-sm rounded-xl bg-surface-container-low text-on-surface" />
                            </div>

                            <div class="flex flex-col gap-space-xs">
                                <label class="font-label-sm text-on-surface-variant uppercase">Giờ mở cửa mặc định</label>
                                <input type="time" name="open_time"
                                    value="{{ old('open_time', substr((string) ($store['openTime'] ?? '08:00'), 0, 5)) }}"
                                    class="w-full px-space-md py-space-sm rounded-xl bg-surface-container-low text-on-surface" />
                            </div>

                            <div class="flex flex-col gap-space-xs">
                                <label class="font-label-sm text-on-surface-variant uppercase">Giờ đóng cửa mặc định</label>
                                <input type="time" name="close_time"
                                    value="{{ old('close_time', substr((string) ($store['closeTime'] ?? '22:00'), 0, 5)) }}"
                                    class="w-full px-space-md py-space-sm rounded-xl bg-surface-container-low text-on-surface" />
                            </div>

                            <div class="sm:col-span-2 flex flex-col gap-space-xs">
                                <label class="font-label-sm text-on-surface-variant uppercase">URL ảnh bìa (chỉ nhập URL)</label>
                                <input type="url" name="cover_image" maxlength="1024" placeholder="https://..."
                                    value="{{ old('cover_image', $coverUrl) }}"
                                    class="w-full px-space-md py-space-sm rounded-xl bg-surface-container-low text-on-surface" />
                            </div>

                            <div class="sm:col-span-2 flex flex-col gap-space-xs">
                                <label class="font-label-sm text-on-surface-variant uppercase">URL ảnh đại diện (chỉ nhập URL)</label>
                                <input type="url" name="avatar_url" maxlength="1024" placeholder="https://..."
                                    value="{{ old('avatar_url', $avatarUrl) }}"
                                    class="w-full px-space-md py-space-sm rounded-xl bg-surface-container-low text-on-surface" />
                            </div>

                            <div class="sm:col-span-2 flex flex-col gap-space-xs">
                                <label class="font-label-sm text-on-surface-variant uppercase">Mô tả quán</label>
                                <textarea name="description" rows="3" maxlength="2000"
                                    class="w-full px-space-md py-space-sm rounded-xl bg-surface-container-low text-on-surface resize-none">{{ old('description', $store['description'] ?? '') }}</textarea>
                            </div>
                        </div>

                        <div class="flex justify-end">
                            <button type="submit" data-submit-btn
                                class="px-space-lg py-space-sm rounded-xl bg-primary text-on-primary font-label-md shadow-sm hover:opacity-95 disabled:opacity-50">
                                Lưu thông tin quán
                            </button>
                        </div>
                    </form>

                    {{-- Form 2: Lịch mở cửa hàng tuần --}}
                    <form method="POST" action="{{ route('seller.shop.hours.update') }}" data-disable-on-submit
                        class="rounded-xl bg-surface-container-lowest p-space-lg shadow-sm flex flex-col gap-space-md">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="_submit_token" value="{{ $submitToken }}" />

                        <h2 class="font-headline-sm text-headline-sm text-on-surface flex items-center gap-space-xs">
                            <span class="material-symbols-outlined text-primary text-[22px]">schedule</span>
                            2. Giờ mở cửa hàng tuần
                        </h2>

                        <div class="flex flex-col gap-space-xs">
                            @foreach ($dayNames as $weekday => $label)
                                @php
                                    $row = $hoursByDay[$weekday] ?? [];
                                    $rowClosed = (bool) old("weekly_hours.{$weekday}.is_closed", $row['isClosed'] ?? false);
                                    $rowOpen = (string) old("weekly_hours.{$weekday}.open_time", substr((string) ($row['openTime'] ?? '08:00'), 0, 5));
                                    $rowClose = (string) old("weekly_hours.{$weekday}.close_time", substr((string) ($row['closeTime'] ?? '22:00'), 0, 5));
                                @endphp
                                <div class="grid grid-cols-12 items-center gap-space-xs p-space-sm rounded-xl bg-surface-container-low">
                                    <input type="hidden" name="weekly_hours[{{ $weekday }}][weekday]" value="{{ $weekday }}" />
                                    <div class="col-span-3 font-label-md text-on-surface">{{ $label }}</div>
                                    <div class="col-span-3">
                                        <input type="time" name="weekly_hours[{{ $weekday }}][open_time]" value="{{ $rowOpen }}"
                                            class="w-full px-2 py-1 rounded-lg bg-surface-container-lowest text-body-sm" />
                                    </div>
                                    <div class="col-span-3">
                                        <input type="time" name="weekly_hours[{{ $weekday }}][close_time]" value="{{ $rowClose }}"
                                            class="w-full px-2 py-1 rounded-lg bg-surface-container-lowest text-body-sm" />
                                    </div>
                                    <label class="col-span-3 flex items-center justify-end gap-1 text-body-sm cursor-pointer">
                                        <input type="checkbox" name="weekly_hours[{{ $weekday }}][is_closed]" value="1"
                                            class="accent-primary" @checked($rowClosed) />
                                        <span>Nghỉ</span>
                                    </label>
                                </div>
                            @endforeach
                        </div>

                        <div class="flex justify-end">
                            <button type="submit" data-submit-btn
                                class="px-space-lg py-space-sm rounded-xl bg-secondary text-on-secondary font-label-md shadow-sm hover:opacity-95 disabled:opacity-50">
                                Lưu giờ mở cửa
                            </button>
                        </div>
                    </form>
                </div>

                {{-- Cột phải: Tạm nghỉ nhận đơn --}}
                <div class="lg:col-span-5 flex flex-col gap-space-lg">
                    <form method="POST" action="{{ route('seller.shop.pause') }}" data-disable-on-submit
                        class="rounded-xl bg-surface-container-lowest p-space-lg shadow-sm flex flex-col gap-space-md">
                        @csrf
                        <input type="hidden" name="_submit_token" value="{{ $submitToken }}" />

                        <h2 class="font-headline-sm text-headline-sm text-on-surface flex items-center gap-space-xs">
                            <span class="material-symbols-outlined text-primary text-[22px]">pause_circle</span>
                            3. Tạm nghỉ nhận đơn
                        </h2>

                        <p class="font-body-sm text-on-surface-variant">
                            Trạng thái hiện tại: <strong>{{ $opLabel }}</strong>
                            @if (! empty($store['closedUntil']))
                                (đến {{ $store['closedUntil'] }})
                            @endif
                        </p>

                        <div class="flex flex-col gap-space-xs">
                            <label class="font-label-sm text-on-surface-variant uppercase">Lý do tạm nghỉ (không bắt buộc)</label>
                            <input type="text" name="reason" maxlength="255"
                                value="{{ old('reason', $store['closureReason'] ?? '') }}"
                                placeholder="Ví dụ: Bếp đang quá tải đơn"
                                class="w-full px-space-md py-space-sm rounded-xl bg-surface-container-low text-on-surface" />
                        </div>

                        <div class="grid grid-cols-2 gap-space-xs">
                            <button type="submit" name="preset" value="15m" data-submit-btn
                                class="px-space-sm py-space-sm rounded-xl bg-surface-container-high text-on-surface font-label-md hover:bg-primary-container">
                                Nghỉ 15 phút
                            </button>
                            <button type="submit" name="preset" value="30m" data-submit-btn
                                class="px-space-sm py-space-sm rounded-xl bg-surface-container-high text-on-surface font-label-md hover:bg-primary-container">
                                Nghỉ 30 phút
                            </button>
                            <button type="submit" name="preset" value="60m" data-submit-btn
                                class="px-space-sm py-space-sm rounded-xl bg-surface-container-high text-on-surface font-label-md hover:bg-primary-container">
                                Nghỉ 60 phút
                            </button>
                            <button type="submit" name="preset" value="end_of_day" data-submit-btn
                                class="px-space-sm py-space-sm rounded-xl bg-error-container text-on-error-container font-label-md">
                                Hết hôm nay
                            </button>
                        </div>

                        <button type="submit" name="preset" value="resume" data-submit-btn
                            class="w-full px-space-md py-space-sm rounded-xl bg-tertiary text-on-tertiary font-label-md shadow-sm">
                            Mở lại nhận đơn ngay
                        </button>
                    </form>
                </div>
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
</x-seller-layout>
