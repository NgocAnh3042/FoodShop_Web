<form class="space-y-4" id="firebase-register-form" method="POST" action="{{ route('register') }}" data-session-url="{{ route('register') }}">
    @csrf

    <div>
        <label class="mb-1.5 block font-label-md text-on-surface font-semibold" for="register-name">Họ và tên</label>
        <input class="w-full rounded-xl bg-surface-container-low px-4 py-3 text-on-surface focus:bg-surface-container-lowest focus:outline-none focus:ring-2 focus:ring-primary/40"
            id="register-name" name="name" autocomplete="name" maxlength="160" placeholder="Nguyễn Văn An" required />
    </div>

    <div>
        <label class="mb-1.5 block font-label-md text-on-surface font-semibold" for="register-email">Email</label>
        <input class="w-full rounded-xl bg-surface-container-low px-4 py-3 text-on-surface focus:bg-surface-container-lowest focus:outline-none focus:ring-2 focus:ring-primary/40"
            id="register-email" name="email" type="email" autocomplete="email" maxlength="255" placeholder="email@domain.com" required />
    </div>

    <div>
        <label class="mb-1.5 block font-label-md text-on-surface font-semibold" for="register-phone">Số điện thoại <span class="font-normal text-outline">(không bắt buộc)</span></label>
        <input class="w-full rounded-xl bg-surface-container-low px-4 py-3 text-on-surface focus:bg-surface-container-lowest focus:outline-none focus:ring-2 focus:ring-primary/40"
            id="register-phone" name="phone" type="tel" autocomplete="tel" maxlength="32" placeholder="0912 345 678" />
    </div>

    <div>
        <label class="mb-1.5 block font-label-md text-on-surface font-semibold" for="register-password">Mật khẩu <span class="font-normal text-outline">(ít nhất 8 ký tự)</span></label>
        <input class="w-full rounded-xl bg-surface-container-low px-4 py-3 text-on-surface focus:bg-surface-container-lowest focus:outline-none focus:ring-2 focus:ring-primary/40"
            id="register-password" name="password" type="password" autocomplete="new-password" minlength="8" required />
    </div>

    <div>
        <label class="mb-1.5 block font-label-md text-on-surface font-semibold" for="register-password-confirmation">Nhập lại mật khẩu</label>
        <input class="w-full rounded-xl bg-surface-container-low px-4 py-3 text-on-surface focus:bg-surface-container-lowest focus:outline-none focus:ring-2 focus:ring-primary/40"
            id="register-password-confirmation" name="password_confirmation" type="password" autocomplete="new-password" minlength="8" required />
    </div>

    <div class="flex items-start gap-2 pt-1">
        <input class="mt-1 h-4 w-4 accent-primary" id="register-terms" type="checkbox" required />
        <label class="text-sm text-on-surface-variant" for="register-terms">Tôi đồng ý với điều khoản dịch vụ và chính sách bảo mật của FoodHub.</label>
    </div>

    <p id="register-error" class="hidden rounded-xl bg-error-container px-4 py-3 text-sm text-on-error-container" role="alert" aria-live="polite"></p>
    <p id="register-info" class="hidden rounded-xl bg-primary-fixed px-4 py-3 text-sm text-on-surface" role="status" aria-live="polite"></p>

    <button id="register-submit" class="flex w-full items-center justify-center gap-2 rounded-full bg-primary px-6 py-3.5 font-bold text-on-primary shadow-md transition hover:bg-primary-container disabled:cursor-wait disabled:opacity-60" type="submit">
        <span id="register-submit-label">Tạo tài khoản</span>
    </button>
</form>

@push('scripts')
    @vite('resources/js/firebase-register.js')
@endpush
