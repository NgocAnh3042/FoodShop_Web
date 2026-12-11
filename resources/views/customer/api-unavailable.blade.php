<x-customer-layout :title="$title ?? 'Tạm thời không tải được dữ liệu'">
    <section class="max-w-3xl mx-auto px-gutter py-16">
        <div class="bg-surface-container-lowest rounded-3xl p-8 md:p-12 shadow-sm border border-outline-variant/30 text-center flex flex-col items-center gap-4">
            <div class="w-16 h-16 rounded-2xl bg-error-container/60 text-error flex items-center justify-center">
                <span class="material-symbols-outlined text-[36px]">cloud_off</span>
            </div>

            <h1 class="font-headline-lg text-headline-lg text-on-surface font-extrabold">
                Không thể tải dữ liệu lúc này
            </h1>

            <p class="font-body-md text-body-md text-on-surface-variant max-w-lg">
                {{ $message ?? 'Kết nối đến máy chủ dữ liệu đang tạm thời gián đoạn. Vui lòng thử lại sau ít phút.' }}
            </p>

            <div class="flex flex-wrap items-center justify-center gap-3 pt-2">
                <a href="{{ $retryUrl ?? url()->full() }}"
                    class="inline-flex items-center gap-2 px-6 py-2.5 rounded-full bg-primary hover:bg-primary-container text-on-primary font-label-lg font-bold shadow-md transition-colors">
                    <span class="material-symbols-outlined text-[18px]">refresh</span>
                    <span>Thử lại</span>
                </a>

                <a href="{{ route('home') }}"
                    class="inline-flex items-center gap-2 px-6 py-2.5 rounded-full bg-surface-container hover:bg-surface-container-high text-on-surface font-label-lg font-semibold transition-colors">
                    <span class="material-symbols-outlined text-[18px]">home</span>
                    <span>Về trang chủ</span>
                </a>
            </div>
        </div>
    </section>
</x-customer-layout>
