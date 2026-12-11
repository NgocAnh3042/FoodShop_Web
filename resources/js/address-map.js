import L from 'leaflet';
import 'leaflet/dist/leaflet.css';

const DEFAULT_LAT = 10.776889;
const DEFAULT_LNG = 106.700806;

function createPinIcon() {
    return L.divIcon({
        className: 'foodhub-map-pin',
        html: '<div style="width:28px;height:28px;border-radius:9999px;background:#a33900;border:3px solid #fff;box-shadow:0 3px 10px rgba(0,0,0,0.35);display:flex;align-items:center;justify-content:center;"><span style="width:8px;height:8px;border-radius:9999px;background:#fff;"></span></div>',
        iconSize: [28, 28],
        iconAnchor: [14, 14],
    });
}

function setInputValue(input, value, silent = false) {
    if (!input) {
        return;
    }
    input.value = value;
    if (!silent) {
        input.dispatchEvent(new Event('input', { bubbles: true }));
        input.dispatchEvent(new Event('change', { bubbles: true }));
    }
}

function initPicker(container) {
    if (container.dataset.mapInitialized === '1') {
        return;
    }
    container.dataset.mapInitialized = '1';

    const mapCanvas = container.querySelector('[data-map-canvas]');
    const searchInput = container.querySelector('[data-map-search-input]');
    const searchBtn = container.querySelector('[data-map-search-btn]');
    const resultsBox = container.querySelector('[data-map-results]');
    const statusLabel = container.querySelector('[data-map-status]');
    const coordBadge = container.querySelector('[data-map-coords]');
    const latInput = container.querySelector('[data-map-lat-input]');
    const lngInput = container.querySelector('[data-map-lng-input]');

    if (!mapCanvas) {
        return;
    }

    const scopeSelector = container.dataset.targetFormSelector || '';
    const scopeEl = scopeSelector ? document.querySelector(scopeSelector) : container.closest('form');
    const fillAddressFromMap = (data, overwrite) => {
        if (!scopeEl || !data) {
            return;
        }
        const pairs = [
            ['[name="address_detail"]', data.addressDetail || data.displayName || ''],
            ['[name="ward"]', data.ward || ''],
            ['[name="district"]', data.district || ''],
            ['[name="city"]', data.city || ''],
            ['[name="customer_address"]', data.displayName || data.addressDetail || ''],
        ];
        pairs.forEach(([selector, val]) => {
            if (!val) {
                return;
            }
            const field = scopeEl.querySelector(selector);
            if (field && (overwrite || !String(field.value || '').trim())) {
                setInputValue(field, val, false);
            }
        });
    };

    const parsedLat = Number.parseFloat(latInput?.value || container.dataset.initialLat || '');
    const parsedLng = Number.parseFloat(lngInput?.value || container.dataset.initialLng || '');
    const hasInitialCoords = Number.isFinite(parsedLat) && Number.isFinite(parsedLng) && (Math.abs(parsedLat) > 0.0001 || Math.abs(parsedLng) > 0.0001);

    const startLat = hasInitialCoords ? parsedLat : DEFAULT_LAT;
    const startLng = hasInitialCoords ? parsedLng : DEFAULT_LNG;

    const map = L.map(mapCanvas, {
        center: [startLat, startLng],
        zoom: hasInitialCoords ? 16 : 13,
    });

    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; OpenStreetMap contributors',
    }).addTo(map);

    const marker = L.marker([startLat, startLng], {
        draggable: true,
        icon: createPinIcon(),
    }).addTo(map);

    const emitCheckoutEvent = container.dataset.emitCheckoutEvent === '1';

    function updateCoords(lat, lng, shouldEmit = true) {
        const fixedLat = Number(lat).toFixed(6);
        const fixedLng = Number(lng).toFixed(6);
        setInputValue(latInput, fixedLat, !shouldEmit);
        setInputValue(lngInput, fixedLng, !shouldEmit);
        if (coordBadge) {
            coordBadge.textContent = `${fixedLat}, ${fixedLng}`;
        }
        if (shouldEmit && emitCheckoutEvent) {
            window.dispatchEvent(new CustomEvent('foodhub:checkout-location-changed', {
                detail: { lat: fixedLat, lng: fixedLng },
            }));
        }
    }

    if (hasInitialCoords) {
        updateCoords(startLat, startLng, false);
    }

    let reverseTimer = null;
    function reverseGeocode(lat, lng) {
        clearTimeout(reverseTimer);
        reverseTimer = setTimeout(async () => {
            if (statusLabel) {
                statusLabel.textContent = 'Đang xác định địa chỉ tại vị trí vừa chọn...';
            }
            try {
                const url = `${container.dataset.reverseUrl}?lat=${encodeURIComponent(lat)}&lng=${encodeURIComponent(lng)}`;
                const res = await fetch(url, { headers: { Accept: 'application/json' } });
                if (!res.ok) {
                    if (statusLabel) {
                        statusLabel.textContent = 'Đã cập nhật tọa độ ghim trên bản đồ.';
                    }
                    return;
                }
                const data = await res.json();
                if (data.ok) {
                    if (statusLabel) {
                        statusLabel.textContent = data.displayName || 'Đã cập nhật vị trí.';
                    }
                    fillAddressFromMap(data, false);
                }
            } catch {
                if (statusLabel) {
                    statusLabel.textContent = 'Đã lưu tọa độ ghim (không tải được tên đường).';
                }
            }
        }, 450);
    }

    marker.on('dragend', () => {
        const pos = marker.getLatLng();
        updateCoords(pos.lat, pos.lng, true);
        reverseGeocode(pos.lat, pos.lng);
    });

    map.on('click', (event) => {
        marker.setLatLng(event.latlng);
        updateCoords(event.latlng.lat, event.latlng.lng, true);
        reverseGeocode(event.latlng.lat, event.latlng.lng);
    });

    // Đồng bộ khi người dùng chọn địa chỉ đã lưu ở Checkout làm thay đổi tọa độ bên ngoài
    if (emitCheckoutEvent) {
        window.addEventListener('foodhub:sync-checkout-map', (event) => {
            const lat = Number.parseFloat(event.detail?.lat ?? '');
            const lng = Number.parseFloat(event.detail?.lng ?? '');
            if (Number.isFinite(lat) && Number.isFinite(lng)) {
                marker.setLatLng([lat, lng]);
                map.setView([lat, lng], 16);
                updateCoords(lat, lng, false);
            }
        });
    }

    let searchTimer = null;
    let searchController = null;

    async function performSearch() {
        const query = String(searchInput?.value || '').trim();
        if (query.length < 2) {
            if (resultsBox) {
                resultsBox.innerHTML = '';
                resultsBox.classList.add('hidden');
            }
            return;
        }

        if (searchController) {
            searchController.abort();
        }
        searchController = new AbortController();

        if (statusLabel) {
            statusLabel.textContent = 'Đang tìm địa chỉ...';
        }

        try {
            const url = `${container.dataset.searchUrl}?q=${encodeURIComponent(query)}`;
            const res = await fetch(url, {
                headers: { Accept: 'application/json' },
                signal: searchController.signal,
            });
            const data = await res.json();
            if (!res.ok || !data.ok) {
                if (statusLabel) {
                    statusLabel.textContent = data.message || 'Không tìm được địa chỉ phù hợp.';
                }
                return;
            }

            renderResults(Array.isArray(data.results) ? data.results : []);
        } catch (error) {
            if (error?.name !== 'AbortError' && statusLabel) {
                statusLabel.textContent = 'Lỗi kết nối khi tìm địa chỉ.';
            }
        }
    }

    function renderResults(items) {
        if (!resultsBox) {
            return;
        }
        resultsBox.innerHTML = '';
        if (items.length === 0) {
            resultsBox.classList.add('hidden');
            if (statusLabel) {
                statusLabel.textContent = 'Không thấy kết quả phù hợp. Hãy thử kéo ghim trực tiếp trên bản đồ.';
            }
            return;
        }

        items.forEach((item) => {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'w-full text-left px-3 py-2 text-xs text-on-surface hover:bg-primary-fixed/30 border-b border-outline-variant/20 last:border-b-0';
            btn.textContent = item.displayName;
            btn.addEventListener('click', () => {
                marker.setLatLng([item.lat, item.lng]);
                map.setView([item.lat, item.lng], 16);
                updateCoords(item.lat, item.lng, true);
                fillAddressFromMap(item, true);
                resultsBox.classList.add('hidden');
                if (statusLabel) {
                    statusLabel.textContent = item.displayName;
                }
            });
            resultsBox.appendChild(btn);
        });
        resultsBox.classList.remove('hidden');
    }

    searchBtn?.addEventListener('click', () => performSearch());
    searchInput?.addEventListener('input', () => {
        clearTimeout(searchTimer);
        searchTimer = setTimeout(() => performSearch(), 600);
    });
    searchInput?.addEventListener('keydown', (event) => {
        if (event.key === 'Enter') {
            event.preventDefault();
            clearTimeout(searchTimer);
            performSearch();
        }
    });

    // Tự cân chỉnh khung Leaflet khi form ẩn (x-show) được mở ra
    if (typeof ResizeObserver !== 'undefined') {
        const observer = new ResizeObserver(() => {
            if (mapCanvas.offsetWidth > 0 && mapCanvas.offsetHeight > 0) {
                map.invalidateSize();
            }
        });
        observer.observe(mapCanvas);
    }
}

document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-address-map-picker]').forEach(initPicker);
});
