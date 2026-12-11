@props([
    'latInputName' => 'latitude',
    'lngInputName' => 'longitude',
    'initialLat' => null,
    'initialLng' => null,
    'targetFormSelector' => '',
    'emitCheckoutEvent' => false,
    'compact' => false,
])

<div data-address-map-picker
    data-search-url="{{ route('geocode.search') }}"
    data-reverse-url="{{ route('geocode.reverse') }}"
    data-initial-lat="{{ $initialLat !== null ? $initialLat : '' }}"
    data-initial-lng="{{ $initialLng !== null ? $initialLng : '' }}"
    data-target-form-selector="{{ $targetFormSelector }}"
    data-emit-checkout-event="{{ $emitCheckoutEvent ? '1' : '0' }}"
    class="rounded-xl border border-outline-variant/40 bg-surface-container-lowest p-3 flex flex-col gap-2">

    <div class="flex flex-wrap items-center justify-between gap-2">
        <span class="font-label-sm font-bold text-on-surface flex items-center gap-1">
            <span class="material-symbols-outlined text-[16px] text-primary">map</span>
            Ghim vị trí trên bản đồ OpenStreetMap
        </span>
        <span data-map-coords class="font-mono text-[11px] px-2 py-0.5 rounded-full bg-surface-container text-on-surface-variant">
            {{ ($initialLat !== null && $initialLng !== null && $initialLat !== '' && $initialLng !== '') ? number_format((float) $initialLat, 6, '.', '').', '.number_format((float) $initialLng, 6, '.', '') : 'Chưa ghim tọa độ' }}
        </span>
    </div>

    <div class="relative">
        <div class="flex gap-2">
            <input type="text" data-map-search-input
                placeholder="Tìm địa chỉ (vd: 120 Hai Bà Trưng, Quận 1, TP.HCM)..."
                class="flex-1 px-3 py-1.5 rounded-lg bg-surface-container-low border border-outline-variant/40 text-xs text-on-surface" />
            <button type="button" data-map-search-btn
                class="px-3 py-1.5 rounded-lg bg-primary-fixed hover:bg-primary hover:text-on-primary text-on-primary-fixed font-label-sm font-bold transition-colors shrink-0">
                Tìm
            </button>
        </div>
        <div data-map-results class="hidden absolute z-[500] left-0 right-0 mt-1 rounded-xl bg-surface-container-lowest border border-outline-variant/40 shadow-lg max-h-44 overflow-y-auto"></div>
    </div>

    <div data-map-canvas class="w-full {{ $compact ? 'h-48' : 'h-56' }} rounded-lg overflow-hidden border border-outline-variant/30 z-0"></div>

    <p data-map-status class="font-body-sm text-xs text-on-surface-variant">
        Nhấp vào bản đồ hoặc kéo ghim đỏ để chọn tọa độ chính xác cho đơn giao hàng.
    </p>

    @if ($latInputName && $lngInputName)
        <input type="hidden" name="{{ $latInputName }}" value="{{ $initialLat !== null ? $initialLat : '' }}" data-map-lat-input />
        <input type="hidden" name="{{ $lngInputName }}" value="{{ $initialLng !== null ? $initialLng : '' }}" data-map-lng-input />
    @else
        <input type="hidden" value="{{ $initialLat !== null ? $initialLat : '' }}" data-map-lat-input />
        <input type="hidden" value="{{ $initialLng !== null ? $initialLng : '' }}" data-map-lng-input />
    @endif
</div>
