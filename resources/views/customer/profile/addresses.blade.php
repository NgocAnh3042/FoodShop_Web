<x-customer.account-layout title="Địa chỉ đã lưu" :user="$user">
    <section class="bg-surface-container-lowest rounded-xl p-space-lg shadow-sm flex flex-col gap-space-md"
        x-data="{ showAdd: false, editingId: null }">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="font-headline-lg text-headline-lg text-on-surface font-extrabold tracking-tight">Địa chỉ đã lưu</h1>
                <p class="font-body-md text-body-md text-on-surface-variant mt-1">Quản lý các địa chỉ nhận đơn hàng của bạn.</p>
            </div>
            <button type="button" @click="showAdd = !showAdd"
                class="px-5 py-2 rounded-full bg-primary hover:bg-primary-container text-on-primary font-label-md font-bold transition-colors">
                <span x-text="showAdd ? 'Đóng form' : '+ Thêm địa chỉ'"></span>
            </button>
        </div>

        @if (session('status'))
            <div class="rounded-xl bg-tertiary-fixed/60 border border-tertiary/30 px-4 py-3 text-on-surface font-body-md font-medium">
                {{ session('status') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="rounded-xl bg-error-container/50 border border-error/30 px-4 py-3 text-error font-body-md">
                <ul class="list-disc list-inside space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if (! empty($apiError))
            <div class="rounded-xl bg-error-container/40 px-4 py-3 text-error font-body-md flex items-center justify-between gap-3">
                <span>{{ $apiError }}</span>
                <a href="{{ route('account.addresses') }}" class="font-label-md font-bold underline shrink-0">Thử lại</a>
            </div>
        @endif

        <form x-show="showAdd" style="display: none;" method="POST" action="{{ route('account.addresses.store') }}"
            class="p-4 rounded-2xl bg-surface-container-low border border-outline-variant/40 flex flex-col gap-3">
            @csrf
            <h2 class="font-headline-sm text-on-surface font-bold">Thêm địa chỉ mới</h2>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                <input type="text" name="label" placeholder="Nhãn (Nhà, Công ty)"
                    class="px-3 py-2 rounded-xl bg-surface-container-lowest border border-outline-variant/40 text-sm" />
                <input type="text" name="receiver_name" required placeholder="Tên người nhận *"
                    class="px-3 py-2 rounded-xl bg-surface-container-lowest border border-outline-variant/40 text-sm" />
                <input type="text" name="receiver_phone" required placeholder="Số điện thoại *"
                    class="px-3 py-2 rounded-xl bg-surface-container-lowest border border-outline-variant/40 text-sm" />
            </div>
            <input type="text" name="address_detail" required placeholder="Số nhà, tên đường *"
                class="px-3 py-2 rounded-xl bg-surface-container-lowest border border-outline-variant/40 text-sm" />
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                <input type="text" name="ward" placeholder="Phường/Xã"
                    class="px-3 py-2 rounded-xl bg-surface-container-lowest border border-outline-variant/40 text-sm" />
                <input type="text" name="district" placeholder="Quận/Huyện"
                    class="px-3 py-2 rounded-xl bg-surface-container-lowest border border-outline-variant/40 text-sm" />
                <input type="text" name="city" placeholder="Tỉnh/TP"
                    class="px-3 py-2 rounded-xl bg-surface-container-lowest border border-outline-variant/40 text-sm" />
            </div>
            <x-customer.address-map-picker />
            <div class="flex items-center justify-between">
                <label class="inline-flex items-center gap-2 text-sm text-on-surface-variant">
                    <input type="checkbox" name="is_default" value="1" class="accent-primary" />
                    Đặt làm mặc định
                </label>
                <button type="submit" class="px-5 py-2 rounded-full bg-primary text-on-primary font-label-md font-bold">
                    Lưu địa chỉ
                </button>
            </div>
        </form>

        @if (empty($addresses))
            <div class="rounded-xl border border-dashed border-outline-variant p-space-lg text-center">
                <span class="material-symbols-outlined text-primary text-[36px]">location_on</span>
                <p class="font-label-lg text-label-lg text-on-surface mt-2">Chưa có địa chỉ nào được lưu</p>
                <p class="font-body-sm text-body-sm text-on-surface-variant mt-1">Nhấn "+ Thêm địa chỉ" để lưu địa chỉ nhận hàng nhanh.</p>
            </div>
        @else
            <div class="flex flex-col gap-3">
                @foreach ($addresses as $addr)
                    <div class="p-4 rounded-2xl bg-surface-container-low border border-outline-variant/30">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <div>
                                <div class="flex items-center gap-2">
                                    <span class="font-label-lg font-bold text-on-surface">{{ $addr['label'] ?: 'Địa chỉ' }}</span>
                                    @if ($addr['isDefault'])
                                        <span class="px-2.5 py-0.5 rounded-full bg-primary text-on-primary font-label-sm font-bold">Mặc định</span>
                                    @endif
                                </div>
                                <p class="font-body-md text-on-surface font-semibold mt-1">
                                    {{ $addr['receiverName'] }} • {{ $addr['receiverPhone'] }}
                                </p>
                                <p class="font-body-sm text-on-surface-variant mt-0.5">{{ $addr['fullAddress'] }}</p>
                                @if ($addr['latitude'] !== null && $addr['longitude'] !== null)
                                    <span class="inline-flex items-center gap-1 mt-1 px-2 py-0.5 rounded-full bg-tertiary/15 text-tertiary text-[11px] font-bold">
                                        Đã có tọa độ ({{ number_format($addr['latitude'], 4, '.', '') }}, {{ number_format($addr['longitude'], 4, '.', '') }})
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 mt-1 px-2 py-0.5 rounded-full bg-secondary-fixed text-on-secondary-fixed text-[11px] font-bold">
                                        Chưa ghim tọa độ bản đồ
                                    </span>
                                @endif
                            </div>
                            <div class="flex items-center gap-2 shrink-0">
                                <button type="button" @click="editingId = (editingId === @js($addr['id']) ? null : @js($addr['id']))"
                                    class="px-3.5 py-1.5 rounded-full bg-surface-container-lowest border border-outline-variant/40 text-on-surface font-label-sm font-bold">
                                    Sửa
                                </button>
                                <form method="POST" action="{{ route('account.addresses.destroy', $addr['id']) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit"
                                        class="px-3.5 py-1.5 rounded-full bg-error-container/50 text-error font-label-sm font-bold">
                                        Xóa
                                    </button>
                                </form>
                            </div>
                        </div>

                        <form x-show="editingId === @js($addr['id'])" style="display: none;"
                            method="POST" action="{{ route('account.addresses.update', $addr['id']) }}"
                            class="mt-3 pt-3 border-t border-outline-variant/30 flex flex-col gap-2.5">
                            @csrf
                            @method('PUT')
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                                <input type="text" name="label" value="{{ $addr['label'] }}" placeholder="Nhãn"
                                    class="px-3 py-1.5 rounded-lg bg-surface-container-lowest border border-outline-variant/40 text-sm" />
                                <input type="text" name="receiver_name" value="{{ $addr['receiverName'] }}" required placeholder="Tên người nhận"
                                    class="px-3 py-1.5 rounded-lg bg-surface-container-lowest border border-outline-variant/40 text-sm" />
                                <input type="text" name="receiver_phone" value="{{ $addr['receiverPhone'] }}" required placeholder="Số điện thoại"
                                    class="px-3 py-1.5 rounded-lg bg-surface-container-lowest border border-outline-variant/40 text-sm" />
                            </div>
                            <input type="text" name="address_detail" value="{{ $addr['addressDetail'] }}" required placeholder="Số nhà, tên đường"
                                class="px-3 py-1.5 rounded-lg bg-surface-container-lowest border border-outline-variant/40 text-sm" />
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                                <input type="text" name="ward" value="{{ $addr['ward'] }}" placeholder="Phường/Xã"
                                    class="px-3 py-1.5 rounded-lg bg-surface-container-lowest border border-outline-variant/40 text-sm" />
                                <input type="text" name="district" value="{{ $addr['district'] }}" placeholder="Quận/Huyện"
                                    class="px-3 py-1.5 rounded-lg bg-surface-container-lowest border border-outline-variant/40 text-sm" />
                                <input type="text" name="city" value="{{ $addr['city'] }}" placeholder="Tỉnh/TP"
                                    class="px-3 py-1.5 rounded-lg bg-surface-container-lowest border border-outline-variant/40 text-sm" />
                            </div>
                            <x-customer.address-map-picker
                                :initial-lat="$addr['latitude']"
                                :initial-lng="$addr['longitude']"
                                compact />
                            <div class="flex items-center justify-between">
                                <label class="inline-flex items-center gap-2 text-xs text-on-surface-variant">
                                    <input type="checkbox" name="is_default" value="1" @checked($addr['isDefault']) class="accent-primary" />
                                    Đặt làm mặc định
                                </label>
                                <button type="submit" class="px-4 py-1.5 rounded-full bg-primary text-on-primary font-label-sm font-bold">
                                    Cập nhật
                                </button>
                            </div>
                        </form>
                    </div>
                @endforeach
            </div>
        @endif
    </section>
</x-customer.account-layout>
