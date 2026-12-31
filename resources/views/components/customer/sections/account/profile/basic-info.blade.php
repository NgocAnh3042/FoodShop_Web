@php
    $input =
        'w-full bg-surface-container-low text-on-surface font-body-md text-body-md pl-11 pr-4 py-3 rounded-xl focus:outline-none focus:bg-surface-container-lowest focus:ring-2 focus:ring-primary/40 transition-all';
@endphp

<section class="bg-surface-container-lowest rounded-3xl p-6 sm:p-8 shadow-sm flex flex-col gap-6">
    <div class="flex items-center gap-3">
        <div class="w-10 h-10 rounded-xl bg-primary-fixed flex items-center justify-center text-on-primary-fixed">
            <span class="material-symbols-outlined text-[22px]">badge</span>
        </div>
        <div>
            <h3 class="font-headline-sm text-headline-sm font-bold text-on-surface">Hồ sơ cơ bản</h3>
            <p class="font-body-sm text-body-sm text-on-surface-variant">Thông tin hiển thị khi đặt món và giao hàng</p>
        </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 pt-2">
        {{-- Họ và tên --}}
        <div class="flex flex-col gap-2 md:col-span-2">
            <label class="font-label-md text-label-md text-on-surface font-bold" for="fullName">Họ và tên</label>
            <div class="relative flex items-center">
                <span
                    class="material-symbols-outlined absolute left-3.5 text-on-surface-variant text-[20px]">person_outline</span>
                <input id="fullName" name="name" type="text" required maxlength="160" class="{{ $input }}"
                    value="{{ old('name', $user->name) }}">
            </div>
            @error('name')
                <span class="font-body-sm text-body-sm text-error font-semibold">{{ $message }}</span>
            @enderror
        </div>

        {{-- Ngày sinh (chỉ hiển thị khi API trả dữ liệu) --}}
        @if ($user->birth_date)
            <div class="flex flex-col gap-2 md:col-span-2">
                <label class="font-label-md text-label-md text-on-surface font-bold" for="dob">Ngày sinh</label>
                <div class="relative flex items-center">
                    <span
                        class="material-symbols-outlined absolute left-3.5 text-on-surface-variant text-[20px]">calendar_today</span>
                    <input id="dob" type="text" readonly class="{{ $input }} opacity-80 cursor-not-allowed"
                        value="{{ $user->birth_date->format('d/m/Y') }}">
                </div>
            </div>
        @endif

        {{-- Email (chỉ đọc - quản lý qua Firebase) --}}
        <div class="flex flex-col gap-2">
            <div class="flex items-center justify-between">
                <label class="font-label-md text-label-md text-on-surface font-bold" for="email">Địa chỉ
                    Email</label>
                <span
                    class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-tertiary/10 text-tertiary font-label-sm text-label-sm font-bold">
                    <span class="material-symbols-outlined text-[14px]">verified</span>
                    Đã xác thực
                </span>
            </div>
            <div class="relative flex items-center">
                <span
                    class="material-symbols-outlined absolute left-3.5 text-on-surface-variant text-[20px]">mail</span>
                <input id="email" type="email" readonly class="{{ $input }} opacity-80 cursor-not-allowed"
                    value="{{ $user->email ?: 'Chưa cập nhật' }}">
            </div>
        </div>

        {{-- Số điện thoại --}}
        <div class="flex flex-col gap-2">
            <div class="flex items-center justify-between">
                <label class="font-label-md text-label-md text-on-surface font-bold" for="phone">Số điện
                    thoại</label>
                @if ($user->phone)
                    <span
                        class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-tertiary/10 text-tertiary font-label-sm text-label-sm font-bold">
                        <span class="material-symbols-outlined text-[14px]">link</span>
                        Đã liên kết
                    </span>
                @endif
            </div>
            <div class="relative flex items-center">
                <span
                    class="material-symbols-outlined absolute left-3.5 text-on-surface-variant text-[20px]">call</span>
                <input id="phone" name="phone" type="tel" placeholder="0901234567" class="{{ $input }}"
                    value="{{ old('phone', $user->phone) }}">
            </div>
            @error('phone')
                <span class="font-body-sm text-body-sm text-error font-semibold">{{ $message }}</span>
            @enderror
        </div>

        {{-- URL ảnh đại diện --}}
        <div class="flex flex-col gap-2 md:col-span-2">
            <label class="font-label-md text-label-md text-on-surface font-bold" for="avatarUrl">Ảnh đại diện (URL)</label>
            <div class="relative flex items-center">
                <span
                    class="material-symbols-outlined absolute left-3.5 text-on-surface-variant text-[20px]">image</span>
                <input id="avatarUrl" name="avatar_url" type="url" placeholder="https://res.cloudinary.com/..." class="{{ $input }}"
                    value="{{ old('avatar_url', $user->avatar_url) }}">
            </div>
            <span class="font-body-sm text-body-sm text-on-surface-variant">
                Nhập đường dẫn ảnh hợp lệ (tải ảnh trực tiếp từ máy chưa hỗ trợ do chưa cấu hình Cloudinary).
            </span>
            @error('avatar_url')
                <span class="font-body-sm text-body-sm text-error font-semibold">{{ $message }}</span>
            @enderror
        </div>
    </div>
</section>
