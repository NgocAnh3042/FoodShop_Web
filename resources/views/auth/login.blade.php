<x-auth-layout title="Đăng nhập">
    <div class="flex flex-col w-full py-8 md:py-12 px-4 sm:px-6 lg:px-10 max-w-7xl mx-auto">
        <div class="relative w-full">
            <div
                class="absolute -top-12 -left-12 w-96 h-96 bg-primary-fixed/30 rounded-full blur-3xl pointer-events-none -z-10">
            </div>
            <div
                class="absolute top-1/2 -right-20 w-80 h-80 bg-secondary-container/20 rounded-full blur-3xl pointer-events-none -z-10">
            </div>

            <div
                class="w-full bg-surface-container-lowest rounded-3xl shadow-[0_12px_40px_-6px_rgba(163,57,0,0.08),0_4px_16px_-2px_rgba(31,27,23,0.04)] overflow-hidden grid grid-cols-1 lg:grid-cols-12 min-h-[680px]">
                <div class="lg:col-span-7 p-6 sm:p-10 lg:p-12 xl:p-14 flex flex-col justify-between">
                    <div>
                        <x-auth.sections.login.intro />
                        <x-auth.sections.login.login-form />
                        <x-auth.sections.login.social-login />
                    </div>

                    <x-auth.sections.login.register-note />
                </div>

                <x-auth.sections.login.promo-panel />
            </div>

            <x-auth.sections.login.trust-strip />
        </div>
    </div>
</x-auth-layout>
