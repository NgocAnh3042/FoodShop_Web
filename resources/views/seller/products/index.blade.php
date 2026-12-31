<x-seller-layout title="Thực đơn & Món ăn">
    @php
        $store = is_array($store ?? null) ? $store : [];
        $categories = is_array($categories ?? null) ? $categories : [];
        $dishes = is_array($dishes ?? null) ? $dishes : [];
        $filters = is_array($filters ?? null) ? $filters : ['q' => '', 'category' => '', 'status' => 'all'];
    @endphp

    <div class="px-space-lg py-space-md max-w-7xl mx-auto w-full flex flex-col gap-space-lg">
        {{-- Header --}}
        <div class="rounded-xl bg-surface-container-low p-space-lg shadow-sm flex flex-col md:flex-row justify-between items-start md:items-center gap-space-md">
            <div>
                <h1 class="font-headline-md text-headline-md text-on-surface">Quản lý thực đơn</h1>
                <p class="font-body-md text-body-md text-on-surface-variant">
                    {{ $store['name'] ?? 'Cửa hàng của bạn' }} • Tổng {{ $totalDishes ?? 0 }} món ({{ $availableCount ?? 0 }} đang bán, {{ $unavailableCount ?? 0 }} tạm hết)
                </p>
            </div>
            <button type="button" onclick="document.getElementById('addDishPanel').classList.toggle('hidden')"
                class="px-space-md py-space-sm rounded-xl bg-primary text-on-primary font-label-md shadow-sm flex items-center gap-space-xs">
                <span class="material-symbols-outlined text-[18px]">add</span>
                Thêm món mới
            </button>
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

        {{-- Form Thêm món mới --}}
        <div id="addDishPanel" class="{{ $errors->any() ? '' : 'hidden' }} rounded-xl bg-surface-container-lowest p-space-lg shadow-sm">
            <h2 class="font-headline-sm text-headline-sm text-on-surface mb-space-md">Thêm món ăn mới</h2>
            <form method="POST" action="{{ route('seller.products.store') }}" data-disable-on-submit class="grid grid-cols-1 md:grid-cols-2 gap-space-md">
                @csrf
                <input type="hidden" name="_submit_token" value="{{ $submitToken }}" />

                <div class="flex flex-col gap-1">
                    <label class="font-label-sm text-on-surface-variant uppercase">Tên món *</label>
                    <input type="text" name="name" required maxlength="180" value="{{ old('name') }}"
                        class="px-space-md py-space-sm rounded-xl bg-surface-container-low text-on-surface" />
                </div>

                <div class="flex flex-col gap-1">
                    <label class="font-label-sm text-on-surface-variant uppercase">Danh mục (từ hệ thống)</label>
                    <select name="category" class="px-space-md py-space-sm rounded-xl bg-surface-container-low text-on-surface">
                        <option value="">-- Chọn danh mục --</option>
                        @foreach ($categories as $cat)
                            @php $catName = (string) ($cat['name'] ?? ''); @endphp
                            @if ($catName !== '')
                                <option value="{{ $catName }}" @selected(old('category') === $catName)>{{ $catName }}</option>
                            @endif
                        @endforeach
                    </select>
                </div>

                <div class="flex flex-col gap-1">
                    <label class="font-label-sm text-on-surface-variant uppercase">Giá bán (VNĐ, &gt; 0) *</label>
                    <input type="number" name="price" required min="1" step="1" value="{{ old('price') }}"
                        class="px-space-md py-space-sm rounded-xl bg-surface-container-low text-on-surface" />
                </div>

                <div class="flex flex-col gap-1">
                    <label class="font-label-sm text-on-surface-variant uppercase">Giá gốc (VNĐ, &ge; giá bán)</label>
                    <input type="number" name="original_price" min="1" step="1" value="{{ old('original_price') }}"
                        class="px-space-md py-space-sm rounded-xl bg-surface-container-low text-on-surface" />
                </div>

                <div class="md:col-span-2 flex flex-col gap-1">
                    <label class="font-label-sm text-on-surface-variant uppercase">URL ảnh món (chỉ nhập URL)</label>
                    <input type="url" name="image_url" maxlength="1024" placeholder="https://..." value="{{ old('image_url') }}"
                        class="px-space-md py-space-sm rounded-xl bg-surface-container-low text-on-surface" />
                </div>

                <div class="md:col-span-2 flex flex-col gap-1">
                    <label class="font-label-sm text-on-surface-variant uppercase">Mô tả món</label>
                    <textarea name="description" rows="2" maxlength="2000"
                        class="px-space-md py-space-sm rounded-xl bg-surface-container-low text-on-surface">{{ old('description') }}</textarea>
                </div>

                <div class="flex items-center gap-2">
                    <input type="checkbox" name="available" value="1" id="addDishAvailable" class="accent-primary" @checked(old('available', true)) />
                    <label for="addDishAvailable" class="font-body-md text-on-surface">Đang bán (còn hàng)</label>
                </div>

                <div class="flex justify-end gap-space-xs">
                    <button type="submit" data-submit-btn class="px-space-lg py-space-sm rounded-xl bg-primary text-on-primary font-label-md shadow-sm disabled:opacity-50">
                        Lưu món mới
                    </button>
                </div>
            </form>
        </div>

        {{-- Thanh lọc & tìm kiếm --}}
        <form method="GET" action="{{ route('seller.products.index') }}" class="rounded-xl bg-surface-container-lowest p-space-md shadow-sm grid grid-cols-1 md:grid-cols-4 gap-space-sm">
            <input type="text" name="q" value="{{ $filters['q'] }}" placeholder="Tìm tên hoặc mô tả món..."
                class="px-space-md py-space-sm rounded-xl bg-surface-container-low text-on-surface" />

            <select name="category" class="px-space-md py-space-sm rounded-xl bg-surface-container-low text-on-surface">
                <option value="">Tất cả danh mục</option>
                @foreach ($categories as $cat)
                    @php $catName = (string) ($cat['name'] ?? ''); @endphp
                    @if ($catName !== '')
                        <option value="{{ $catName }}" @selected($filters['category'] === $catName)>{{ $catName }}</option>
                    @endif
                @endforeach
            </select>

            <select name="status" class="px-space-md py-space-sm rounded-xl bg-surface-container-low text-on-surface">
                <option value="all" @selected($filters['status'] === 'all')>Tất cả trạng thái</option>
                <option value="available" @selected($filters['status'] === 'available')>Đang bán</option>
                <option value="unavailable" @selected($filters['status'] === 'unavailable')>Tạm hết</option>
            </select>

            <div class="flex gap-space-xs">
                <button type="submit" class="flex-1 px-space-md py-space-sm rounded-xl bg-secondary text-on-secondary font-label-md">Lọc</button>
                <a href="{{ route('seller.products.index') }}" class="px-space-md py-space-sm rounded-xl bg-surface-container-high text-on-surface font-label-md flex items-center">Đặt lại</a>
            </div>
        </form>

        {{-- Danh sách món ăn --}}
        @if ($dishes === [])
            <div class="rounded-xl bg-surface-container-lowest p-space-xl text-center text-on-surface-variant shadow-sm">
                Không có món ăn nào phù hợp bộ lọc hiện tại.
            </div>
        @else
            <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-space-md">
                @foreach ($dishes as $dish)
                    @php
                        $dishId = (string) ($dish['id'] ?? '');
                        $isAvailable = (bool) ($dish['available'] ?? true);
                        $imgUrl = trim((string) ($dish['imageUrl'] ?? $dish['image_url'] ?? ''));
                        $price = (int) ($dish['price'] ?? 0);
                        $origPrice = isset($dish['originalPrice']) ? (int) $dish['originalPrice'] : null;
                    @endphp
                    <div class="rounded-xl bg-surface-container-lowest p-space-md shadow-sm flex flex-col gap-space-sm">
                        <div class="flex gap-space-md">
                            <img src="{{ $imgUrl !== '' ? $imgUrl : asset('images/placeholders/dish.svg') }}"
                                alt="{{ $dish['name'] ?? 'Món ăn' }}"
                                class="w-20 h-20 rounded-xl object-cover bg-surface-container-low shrink-0" />
                            <div class="flex-1 min-w-0">
                                <div class="flex items-start justify-between gap-2">
                                    <h3 class="font-title-md text-on-surface truncate">{{ $dish['name'] ?? '' }}</h3>
                                    <span class="px-2 py-0.5 rounded-full text-label-sm shrink-0 {{ $isAvailable ? 'bg-tertiary-container text-on-tertiary-container' : 'bg-error-container text-on-error-container' }}">
                                        {{ $isAvailable ? 'Đang bán' : 'Tạm hết' }}
                                    </span>
                                </div>
                                <p class="font-body-sm text-on-surface-variant">{{ $dish['category'] ?? 'Chưa phân loại' }}</p>
                                <p class="font-title-sm text-primary mt-1">
                                    {{ number_format($price, 0, ',', '.') }}đ
                                    @if ($origPrice && $origPrice > $price)
                                        <span class="text-body-sm text-on-surface-variant line-through ml-1">{{ number_format($origPrice, 0, ',', '.') }}đ</span>
                                    @endif
                                </p>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-space-xs pt-space-xs border-t border-outline-variant/20">
                            {{-- Bật/tắt còn hàng --}}
                            <form method="POST" action="{{ route('seller.products.toggle', ['dishId' => $dishId]) }}" data-disable-on-submit>
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="_submit_token" value="{{ $submitToken }}" />
                                <input type="hidden" name="available" value="{{ $isAvailable ? '0' : '1' }}" />
                                <button type="submit" data-submit-btn class="px-3 py-1.5 rounded-lg bg-surface-container-high text-on-surface font-label-sm disabled:opacity-50">
                                    {{ $isAvailable ? 'Đánh dấu hết' : 'Mở bán lại' }}
                                </button>
                            </form>

                            {{-- Nhóm topping --}}
                            <a href="{{ route('seller.products.options', ['dishId' => $dishId]) }}"
                                class="px-3 py-1.5 rounded-lg bg-secondary-container text-on-secondary-container font-label-sm">
                                Nhóm topping
                            </a>

                            {{-- Mở form sửa inline --}}
                            <button type="button" onclick="document.getElementById('editDish-{{ $dishId }}').classList.toggle('hidden')"
                                class="px-3 py-1.5 rounded-lg bg-primary-container text-on-primary-container font-label-sm">
                                Sửa
                            </button>

                            {{-- Xóa món --}}
                            <form method="POST" action="{{ route('seller.products.destroy', ['dishId' => $dishId]) }}"
                                onsubmit="return confirm('Bạn chắc chắn muốn xóa món này?');" data-disable-on-submit class="ml-auto">
                                @csrf
                                @method('DELETE')
                                <input type="hidden" name="_submit_token" value="{{ $submitToken }}" />
                                <button type="submit" data-submit-btn class="px-3 py-1.5 rounded-lg bg-error-container text-on-error-container font-label-sm disabled:opacity-50">
                                    Xóa
                                </button>
                            </form>
                        </div>

                        {{-- Form sửa món --}}
                        <form id="editDish-{{ $dishId }}" method="POST" action="{{ route('seller.products.update', ['dishId' => $dishId]) }}"
                            data-disable-on-submit class="hidden pt-space-sm border-t border-outline-variant/20 flex flex-col gap-space-xs">
                            @csrf
                            @method('PUT')
                            <input type="hidden" name="_submit_token" value="{{ $submitToken }}" />
                            <input type="hidden" name="available" value="{{ $isAvailable ? '1' : '0' }}" />

                            <input type="text" name="name" required maxlength="180" value="{{ $dish['name'] ?? '' }}" placeholder="Tên món"
                                class="px-3 py-1.5 rounded-lg bg-surface-container-low text-body-sm" />
                            <select name="category" class="px-3 py-1.5 rounded-lg bg-surface-container-low text-body-sm">
                                <option value="">-- Danh mục --</option>
                                @foreach ($categories as $cat)
                                    @php $catName = (string) ($cat['name'] ?? ''); @endphp
                                    @if ($catName !== '')
                                        <option value="{{ $catName }}" @selected(($dish['category'] ?? '') === $catName)>{{ $catName }}</option>
                                    @endif
                                @endforeach
                            </select>
                            <div class="grid grid-cols-2 gap-space-xs">
                                <input type="number" name="price" required min="1" value="{{ $price }}" placeholder="Giá bán"
                                    class="px-3 py-1.5 rounded-lg bg-surface-container-low text-body-sm" />
                                <input type="number" name="original_price" min="1" value="{{ $origPrice ?? '' }}" placeholder="Giá gốc"
                                    class="px-3 py-1.5 rounded-lg bg-surface-container-low text-body-sm" />
                            </div>
                            <input type="url" name="image_url" value="{{ $imgUrl }}" placeholder="URL ảnh món"
                                class="px-3 py-1.5 rounded-lg bg-surface-container-low text-body-sm" />
                            <textarea name="description" rows="2" placeholder="Mô tả"
                                class="px-3 py-1.5 rounded-lg bg-surface-container-low text-body-sm">{{ $dish['description'] ?? '' }}</textarea>
                            <button type="submit" data-submit-btn class="px-3 py-1.5 rounded-lg bg-primary text-on-primary font-label-sm disabled:opacity-50">
                                Cập nhật món
                            </button>
                        </form>
                    </div>
                @endforeach
            </div>
        @endif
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
