<form
    class="space-y-4"
    id="firebase-login-form"
    method="POST"
    action="{{ route('login') }}"
    data-session-url="{{ route('login') }}"
>
    @csrf

    <div class="space-y-1.5">
        <label class="block font-label-md text-label-md text-on-surface font-semibold" for="login-email">
            Email
        </label>
        <div class="relative flex items-center">
            <span
                class="material-symbols-outlined absolute left-3.5 text-on-surface-variant text-[20px] pointer-events-none">
                alternate_email
            </span>
            <input
                class="w-full pl-11 pr-4 py-3 bg-surface rounded-xl font-body-md text-body-md text-on-surface placeholder:text-on-surface-variant/60 focus:bg-surface-container-lowest focus:outline-none focus:ring-2 focus:ring-primary/40 transition-all shadow-[inset_0_1px_3px_rgba(0,0,0,0.03)]"
                id="login-email"
                name="email"
                placeholder="email@domain.com"
                autocomplete="username"
                required
                type="email"
            />
        </div>
    </div>

    <div class="space-y-1.5 transition-all" id="password-group">
        <div class="flex items-center justify-between">
            <label class="block font-label-md text-label-md text-on-surface font-semibold" for="login-password">
                Mật khẩu
            </label>
        </div>
        <div class="relative flex items-center">
            <span
                class="material-symbols-outlined absolute left-3.5 text-on-surface-variant text-[20px] pointer-events-none">
                lock
            </span>
            <input
                class="w-full pl-11 pr-11 py-3 bg-surface rounded-xl font-body-md text-body-md text-on-surface placeholder:text-on-surface-variant/60 focus:bg-surface-container-lowest focus:outline-none focus:ring-2 focus:ring-primary/40 transition-all shadow-[inset_0_1px_3px_rgba(0,0,0,0.03)]"
                id="login-password"
                name="password"
                placeholder="Nhập mật khẩu của bạn"
                autocomplete="current-password"
                required
                type="password"
            />
            <button aria-label="Ẩn hoặc hiện mật khẩu"
                class="absolute right-3.5 text-on-surface-variant hover:text-on-surface transition-colors p-1"
                id="toggle-pwd-btn" type="button">
                <span class="material-symbols-outlined text-[20px]" id="pwd-icon">visibility</span>
            </button>
        </div>
    </div>

    <p id="login-error" class="hidden rounded-xl bg-error-container px-4 py-3 text-body-sm text-on-error-container" role="alert" aria-live="polite"></p>

    <div class="flex items-center justify-end pt-1">
        <a class="font-label-md text-label-md text-primary font-semibold hover:underline" id="firebase-forgot-password" href="#">
            Quên mật khẩu?
        </a>
    </div>
    <p id="login-info" class="hidden rounded-xl bg-primary-fixed px-4 py-3 text-body-sm text-on-surface" role="status" aria-live="polite"></p>

    <div class="pt-2">
        <button id="login-submit"
            class="w-full py-3.5 px-6 rounded-full bg-primary hover:bg-primary-container text-on-primary font-label-lg text-label-lg font-bold shadow-[0_8px_20px_-3px_rgba(163,57,0,0.35)] hover:shadow-[0_12px_24px_-4px_rgba(163,57,0,0.45)] transition-all duration-200 flex items-center justify-center gap-2 group cursor-pointer active:scale-[0.99] disabled:cursor-wait disabled:opacity-60"
            type="submit">
            <span id="login-submit-label">Đăng nhập</span>
            <span class="material-symbols-outlined text-[20px] group-hover:translate-x-1 transition-transform">
                arrow_forward
            </span>
        </button>
    </div>
</form>

@push('scripts')
    @vite('resources/js/firebase-login.js')
@endpush
