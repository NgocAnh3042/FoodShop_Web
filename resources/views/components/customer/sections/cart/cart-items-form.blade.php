@props([
    'cart',
    'addresses' => [],
    'defaultAddress' => null,
    'addressesError' => null,
    'user' => null,
])

@php
    $store = $cart['store'];
    $storeName = $store?->name ?? ('Quán #'.$cart['restaurantId']);
    $initialName = old('customer_name', $defaultAddress['receiverName'] ?? ($user?->name ?? ''));
    $initialPhone = old('customer_phone', $defaultAddress['receiverPhone'] ?? ($user?->phone ?? ''));
    $initialAddress = old('customer_address', $defaultAddress['fullAddress'] ?? ($user?->address ?? ''));
    $initialLat = old('customer_lat', $defaultAddress['latitude'] ?? '');
    $initialLng = old('customer_lng', $defaultAddress['longitude'] ?? '');
@endphp

<div class="lg:col-span-7 flex flex-col gap-space-xl"
    x-data="{
        showNewAddress: false,
        showCheckoutMap: {{ ($initialLat === null || $initialLat === '' || $initialLng === null || $initialLng === '') ? 'true' : 'false' }},
        editingAddressId: null,
        selectedAddressId: @js($defaultAddress['id'] ?? ''),
        paymentMethod: @js(old('payment_method', 'cash')),
        customerName: @js($initialName),
        customerPhone: @js($initialPhone),
        customerAddress: @js($initialAddress),
        customerLat: @js($initialLat !== null ? (string) $initialLat : ''),
        customerLng: @js($initialLng !== null ? (string) $initialLng : ''),
        hasCoordinates() {
            return String(this.customerLat || '').trim() !== '' && String(this.customerLng || '').trim() !== '';
        },
        notifyLocationChanged() {
            window.dispatchEvent(new CustomEvent('foodhub:checkout-location-changed', {
                detail: { lat: this.customerLat, lng: this.customerLng }
            }));
        },
        pickAddress(addr) {
            this.selectedAddressId = addr.id;
            this.customerName = addr.receiverName || this.customerName;
            this.customerPhone = addr.receiverPhone || this.customerPhone;
            this.customerAddress = addr.fullAddress || '';
            this.customerLat = addr.latitude !== null ? String(addr.latitude) : '';
            this.customerLng = addr.longitude !== null ? String(addr.longitude) : '';
            if (this.hasCoordinates()) {
                window.dispatchEvent(new CustomEvent('foodhub:sync-checkout-map', {
                    detail: { lat: this.customerLat, lng: this.customerLng }
                }));
            } else {
                this.showCheckoutMap = true;
            }
            this.notifyLocationChanged();
        }
    }"
    @foodhub:checkout-location-changed.window="
        if ($event.detail && typeof $event.detail.lat !== 'undefined' && typeof $event.detail.lng !== 'undefined') {
            customerLat = String($event.detail.lat || '');
            customerLng = String($event.detail.lng || '');
        }
    ">

    <!-- SECTION 1: Danh sách món trong giỏ -->
    <div class="bg-surface-container-lowest rounded-xl p-space-lg shadow-sm flex flex-col gap-space-lg">
        <div class="flex items-center justify-between pb-space-xs">
            <div class="flex items-center gap-space-sm">
                <span class="material-symbols-outlined text-primary text-[26px]">restaurant_menu</span>
                <div>
                    <h2 class="font-headline-md text-on-surface">Món đã chọn</h2>
                    <p class="font-body-sm text-on-surface-variant">
                        Từ quán: <strong class="text-on-surface">{{ $storeName }}</strong>
                    </p>
                </div>
            </div>
            @if ($cart['restaurantId'])
                <a href="{{ route('shop.show', $cart['restaurantId']) }}"
                    class="text-on-surface-variant hover:text-primary font-label-sm transition-colors flex items-center gap-1 font-semibold">
                    <span class="material-symbols-outlined text-[16px]">add_circle</span> Thêm món khác
                </a>
            @endif
        </div>

        @if ($cart['storeClosed'])
            <div class="rounded-xl bg-error-container/50 border border-error/30 px-4 py-3 text-error font-body-sm font-semibold">
                Cửa hàng hiện đang tạm đóng cửa hoặc không còn hoạt động. Bạn chưa thể đặt đơn lúc này.
            </div>
        @endif

        @if ($cart['invalidCount'] > 0)
            <div class="rounded-xl bg-error-container/50 border border-error/30 px-4 py-3 text-error font-body-sm font-semibold">
                Có {{ $cart['invalidCount'] }} món hoặc tùy chọn trong giỏ đã ngừng bán. Vui lòng xóa món không hợp lệ trước khi đặt đơn.
            </div>
        @endif

        <div class="flex flex-col gap-space-md" id="cart-item-list">
            @foreach ($cart['items'] as $item)
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-space-md p-space-sm rounded-xl {{ $item->available ? 'bg-surface hover:bg-surface-container-low' : 'bg-error-container/25 border border-error/40' }} transition-colors">
                    <div class="flex items-start gap-space-md flex-1 min-w-0">
                        @if ($item->image_url)
                            <img class="w-20 h-20 rounded-lg object-cover shrink-0" src="{{ $item->image_url }}" alt="{{ $item->name }}" />
                        @else
                            <div class="w-20 h-20 rounded-lg bg-surface-container flex items-center justify-center text-primary/60 shrink-0">
                                <span class="material-symbols-outlined text-3xl">restaurant</span>
                            </div>
                        @endif

                        <div class="flex flex-col min-w-0 flex-1">
                            <h3 class="font-headline-sm text-on-surface truncate">{{ $item->name }}</h3>

                            @if ($item->selected_options->isNotEmpty())
                                <p class="font-body-sm text-on-surface-variant mt-0.5">
                                    {{ $item->selected_options->map(fn ($o) => $o->name.($o->extra_price > 0 ? ' (+'.number_format($o->extra_price, 0, ',', '.').'đ)' : ''))->implode(', ') }}
                                </p>
                            @endif

                            @if ($item->note !== '')
                                <p class="font-body-sm text-on-surface-variant italic mt-0.5">Ghi chú: {{ $item->note }}</p>
                            @endif

                            @if ($item->available)
                                <div class="flex items-center gap-2 mt-1">
                                    <span class="font-label-md text-primary font-bold">{{ number_format($item->unit_price, 0, ',', '.') }}đ</span>
                                    <span class="font-body-sm text-on-surface-variant">• Thành tiền: <strong class="text-on-surface">{{ number_format($item->line_total, 0, ',', '.') }}đ</strong></span>
                                </div>
                            @else
                                <p class="font-body-sm text-error font-semibold mt-1">{{ $item->issue }}</p>
                            @endif
                        </div>
                    </div>

                    <div class="flex items-center justify-end gap-2 shrink-0">
                        @if ($item->available)
                            <form method="POST" action="{{ route('cart.items.update', $item->line_id) }}" class="inline">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="quantity" value="{{ $item->quantity - 1 }}" />
                                <button class="w-8 h-8 rounded-full bg-surface-container-highest hover:bg-surface-container flex items-center justify-center text-on-surface"
                                    type="submit" aria-label="Giảm số lượng">
                                    <span class="material-symbols-outlined text-[16px]">remove</span>
                                </button>
                            </form>

                            <span class="w-7 text-center font-label-md text-on-surface font-bold">{{ $item->quantity }}</span>

                            <form method="POST" action="{{ route('cart.items.update', $item->line_id) }}" class="inline">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="quantity" value="{{ min(99, $item->quantity + 1) }}" />
                                <button class="w-8 h-8 rounded-full bg-surface-container-highest hover:bg-surface-container flex items-center justify-center text-on-surface"
                                    type="submit" aria-label="Tăng số lượng">
                                    <span class="material-symbols-outlined text-[16px]">add</span>
                                </button>
                            </form>
                        @endif

                        <form method="POST" action="{{ route('cart.items.remove', $item->line_id) }}" class="inline">
                            @csrf
                            @method('DELETE')
                            <button class="px-2.5 py-1.5 rounded-full text-error hover:bg-error-container/30 font-label-sm font-semibold flex items-center gap-1 transition-colors"
                                type="submit" aria-label="Xóa món">
                                <span class="material-symbols-outlined text-[18px]">delete_outline</span>
                                @if (! $item->available)
                                    <span>Bỏ món</span>
                                @endif
                            </button>
                        </form>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    <!-- SECTION 2: Địa chỉ giao nhận & Thông tin người nhận -->
    <div class="bg-surface-container-lowest rounded-xl p-space-lg shadow-sm flex flex-col gap-space-md">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div class="flex items-center gap-space-sm">
                <span class="material-symbols-outlined text-primary text-[26px]">pin_drop</span>
                <div>
                    <h2 class="font-headline-md text-on-surface">Địa chỉ giao nhận</h2>
                    <p class="font-body-sm text-on-surface-variant">Chọn địa chỉ đã lưu hoặc nhập trực tiếp bên dưới</p>
                </div>
            </div>
            <button type="button" @click="showNewAddress = !showNewAddress"
                class="px-4 py-1.5 rounded-full bg-primary-fixed hover:bg-primary hover:text-on-primary text-on-primary-fixed font-label-sm font-bold transition-colors">
                <span x-text="showNewAddress ? 'Đóng form địa chỉ' : '+ Thêm địa chỉ mới'"></span>
            </button>
        </div>

        @if ($addressesError)
            <div class="rounded-xl bg-secondary-fixed/50 px-4 py-2.5 font-body-sm text-on-surface">
                Không tải được danh sách địa chỉ đã lưu ({{ $addressesError }}). Bạn vẫn có thể nhập trực tiếp địa chỉ bên dưới.
            </div>
        @endif

        @if (! empty($addresses))
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                @foreach ($addresses as $addr)
                    <div class="p-3 rounded-xl border transition-all"
                        :class="selectedAddressId === @js($addr['id']) ? 'border-primary bg-primary-fixed/20' : 'border-outline-variant/40 bg-surface-container-low'">
                        <div class="flex items-start justify-between gap-2">
                            <button type="button" @click='pickAddress(@json($addr))' class="text-left flex-1 min-w-0">
                                <div class="flex items-center gap-1.5">
                                    <span class="font-label-md font-bold text-on-surface">{{ $addr['label'] ?: 'Địa chỉ' }}</span>
                                    @if ($addr['isDefault'])
                                        <span class="px-2 py-0.5 rounded-full bg-primary text-on-primary text-[11px] font-bold">Mặc định</span>
                                    @endif
                                </div>
                                <p class="font-body-sm text-on-surface font-semibold mt-0.5 truncate">
                                    {{ $addr['receiverName'] }} • {{ $addr['receiverPhone'] }}
                                </p>
                                <p class="font-body-sm text-on-surface-variant line-clamp-2 mt-0.5">{{ $addr['fullAddress'] }}</p>
                            </button>

                            <div class="flex items-center gap-1 shrink-0">
                                <button type="button" @click="editingAddressId = (editingAddressId === @js($addr['id']) ? null : @js($addr['id']))"
                                    class="p-1 text-on-surface-variant hover:text-primary" aria-label="Sửa địa chỉ">
                                    <span class="material-symbols-outlined text-[18px]">edit</span>
                                </button>
                                <form method="POST" action="{{ route('account.addresses.destroy', $addr['id']) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="p-1 text-on-surface-variant hover:text-error" aria-label="Xóa địa chỉ">
                                        <span class="material-symbols-outlined text-[18px]">delete</span>
                                    </button>
                                </form>
                            </div>
                        </div>

                        <form x-show="editingAddressId === @js($addr['id'])" style="display: none;"
                            method="POST" action="{{ route('account.addresses.update', $addr['id']) }}"
                            class="mt-3 pt-3 border-t border-outline-variant/30 flex flex-col gap-2">
                            @csrf
                            @method('PUT')
                            <input type="text" name="label" value="{{ $addr['label'] }}" placeholder="Nhãn (Nhà, Công ty...)"
                                class="px-3 py-1.5 rounded-lg bg-surface-container-lowest border border-outline-variant/40 text-sm" />
                            <div class="grid grid-cols-2 gap-2">
                                <input type="text" name="receiver_name" value="{{ $addr['receiverName'] }}" required placeholder="Tên người nhận"
                                    class="px-3 py-1.5 rounded-lg bg-surface-container-lowest border border-outline-variant/40 text-sm" />
                                <input type="text" name="receiver_phone" value="{{ $addr['receiverPhone'] }}" required placeholder="Số điện thoại"
                                    class="px-3 py-1.5 rounded-lg bg-surface-container-lowest border border-outline-variant/40 text-sm" />
                            </div>
                            <input type="text" name="address_detail" value="{{ $addr['addressDetail'] }}" required placeholder="Số nhà, tên đường"
                                class="px-3 py-1.5 rounded-lg bg-surface-container-lowest border border-outline-variant/40 text-sm" />
                            <div class="grid grid-cols-3 gap-2">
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
                            <label class="inline-flex items-center gap-2 text-xs text-on-surface-variant">
                                <input type="checkbox" name="is_default" value="1" @checked($addr['isDefault']) class="accent-primary" />
                                Đặt làm mặc định
                            </label>
                            <button type="submit" class="px-3 py-1.5 rounded-full bg-primary text-on-primary font-label-sm font-bold self-end">
                                Lưu thay đổi
                            </button>
                        </form>
                    </div>
                @endforeach
            </div>
        @endif

        <!-- Form thêm địa chỉ mới -->
        <form x-show="showNewAddress" style="display: none;" method="POST" action="{{ route('account.addresses.store') }}"
            class="p-4 rounded-2xl bg-surface-container-low border border-outline-variant/40 flex flex-col gap-3">
            @csrf
            <h3 class="font-label-lg text-on-surface font-bold">Thêm địa chỉ giao hàng</h3>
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
                <input type="text" name="city" placeholder="Tỉnh/Thành phố"
                    class="px-3 py-2 rounded-xl bg-surface-container-lowest border border-outline-variant/40 text-sm" />
            </div>
            <x-customer.address-map-picker compact />
            <div class="flex items-center justify-between gap-2">
                <label class="inline-flex items-center gap-2 text-sm text-on-surface-variant">
                    <input type="checkbox" name="is_default" value="1" class="accent-primary" />
                    Đặt làm địa chỉ mặc định
                </label>
                <button type="submit" class="px-5 py-2 rounded-full bg-primary text-on-primary font-label-md font-bold">
                    Lưu địa chỉ
                </button>
            </div>
        </form>

        <!-- Thông tin nhận hàng gắn vào form đặt đơn checkout-order-form -->
        <div id="checkout-delivery-fields" class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-2 border-t border-outline-variant/30">
            <div class="sm:col-span-2 flex flex-wrap items-center justify-between gap-2 rounded-xl px-3.5 py-2.5 border"
                :class="hasCoordinates() ? 'bg-tertiary-fixed/40 border-tertiary/30 text-on-surface' : 'bg-secondary-fixed/70 border-secondary text-on-surface'">
                <div class="flex items-center gap-2 text-xs font-semibold">
                    <span class="material-symbols-outlined text-[18px]" x-text="hasCoordinates() ? 'my_location' : 'warning'">warning</span>
                    <span x-show="!hasCoordinates()">Chọn vị trí trên bản đồ để tính phí ship chính xác</span>
                    <span x-show="hasCoordinates()" style="display: none;"
                        x-text="'Đã xác định tọa độ giao hàng: ' + customerLat + ', ' + customerLng"></span>
                </div>
                <button type="button" @click="showCheckoutMap = !showCheckoutMap"
                    class="px-3 py-1 rounded-full bg-surface-container-lowest border border-outline-variant/40 font-label-sm font-bold text-primary">
                    <span x-text="showCheckoutMap ? 'Ẩn bản đồ' : 'Chọn vị trí trên bản đồ'"></span>
                </button>
            </div>

            <div class="sm:col-span-2" x-show="showCheckoutMap" style="display: none;">
                <x-customer.address-map-picker
                    :lat-input-name="null"
                    :lng-input-name="null"
                    :initial-lat="$initialLat"
                    :initial-lng="$initialLng"
                    target-form-selector="#checkout-delivery-fields"
                    emit-checkout-event
                    compact />
            </div>

            <div class="flex flex-col gap-1">
                <label for="checkout-customer-name" class="font-label-md text-on-surface font-semibold">Tên người nhận *</label>
                <input id="checkout-customer-name" form="checkout-order-form" name="customer_name" x-model="customerName" required
                    type="text" placeholder="Nguyễn Văn A"
                    class="px-3.5 py-2.5 rounded-xl bg-surface-container-low border border-outline-variant/40 text-on-surface font-body-md" />
            </div>

            <div class="flex flex-col gap-1">
                <label for="checkout-customer-phone" class="font-label-md text-on-surface font-semibold">Số điện thoại *</label>
                <input id="checkout-customer-phone" form="checkout-order-form" name="customer_phone" x-model="customerPhone" required
                    type="text" placeholder="090xxxxxxx"
                    class="px-3.5 py-2.5 rounded-xl bg-surface-container-low border border-outline-variant/40 text-on-surface font-body-md" />
            </div>

            <div class="sm:col-span-2 flex flex-col gap-1">
                <label for="checkout-customer-address" class="font-label-md text-on-surface font-semibold">Địa chỉ nhận hàng *</label>
                <input id="checkout-customer-address" form="checkout-order-form" name="customer_address" x-model="customerAddress" required
                    type="text" placeholder="Số nhà, đường, phường/xã, quận/huyện, thành phố"
                    class="px-3.5 py-2.5 rounded-xl bg-surface-container-low border border-outline-variant/40 text-on-surface font-body-md" />
            </div>

            <input form="checkout-order-form" type="hidden" name="customer_lat" x-model="customerLat" />
            <input form="checkout-order-form" type="hidden" name="customer_lng" x-model="customerLng" />

            <div class="sm:col-span-2 flex flex-col gap-1">
                <label for="checkout-order-note" class="font-label-md text-on-surface font-semibold">Ghi chú cho quán / tài xế</label>
                <textarea id="checkout-order-note" form="checkout-order-form" name="note" rows="2"
                    placeholder="Ví dụ: Giao tới cổng chính, gọi trước khi đến..."
                    class="px-3.5 py-2 rounded-xl bg-surface-container-low border border-outline-variant/40 text-on-surface font-body-md">{{ old('note') }}</textarea>
            </div>
        </div>
    </div>

    <!-- SECTION 3: Phương thức thanh toán -->
    <div class="bg-surface-container-lowest rounded-xl p-space-lg shadow-sm flex flex-col gap-space-md">
        <div class="flex items-center gap-space-sm">
            <span class="material-symbols-outlined text-primary text-[26px]">account_balance_wallet</span>
            <div>
                <h2 class="font-headline-md text-on-surface">Phương thức thanh toán</h2>
                <p class="font-body-sm text-on-surface-variant">Chọn thanh toán tiền mặt (COD) hoặc thanh toán trực tuyến qua PayOS</p>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-space-sm">
            <label class="flex items-center gap-space-md p-space-md rounded-xl border cursor-pointer transition-colors"
                :class="paymentMethod === 'cash' ? 'border-primary bg-primary-fixed/20' : 'border-outline-variant/40 bg-surface-container-low'">
                <input form="checkout-order-form" x-model="paymentMethod" class="accent-primary w-4 h-4" name="payment_method" value="cash" type="radio" />
                <div class="flex items-center gap-3">
                    <span class="material-symbols-outlined text-[24px] text-tertiary">payments</span>
                    <div class="flex flex-col">
                        <span class="font-label-lg font-bold text-on-surface">Tiền mặt khi nhận (COD)</span>
                        <span class="font-body-sm text-on-surface-variant">Thanh toán trực tiếp cho tài xế</span>
                    </div>
                </div>
            </label>

            <label class="flex items-center gap-space-md p-space-md rounded-xl border cursor-pointer transition-colors"
                :class="paymentMethod === 'payos' ? 'border-primary bg-primary-fixed/20' : 'border-outline-variant/40 bg-surface-container-low'">
                <input form="checkout-order-form" x-model="paymentMethod" class="accent-primary w-4 h-4" name="payment_method" value="payos" type="radio" />
                <div class="flex items-center gap-3">
                    <span class="material-symbols-outlined text-[24px] text-primary">qr_code_2</span>
                    <div class="flex flex-col">
                        <span class="font-label-lg font-bold text-on-surface">Thanh toán online (PayOS)</span>
                        <span class="font-body-sm text-on-surface-variant">Quét mã QR / chuyển khoản ngân hàng</span>
                    </div>
                </div>
            </label>
        </div>
    </div>
</div>
