<x-customer-layout title="Giỏ hàng &amp; Thanh toán">
    <div class="flex flex-col w-full">
        <div class="max-w-7xl mx-auto px-gutter w-full py-space-lg">

            <!-- Header & Breadcrumb -->
            <div class="flex flex-col md:flex-row md:items-end justify-between gap-space-md mb-space-lg">
                <div class="flex flex-col gap-space-xs">
                    <div class="flex items-center gap-space-xs text-on-surface-variant font-label-sm uppercase tracking-wider">
                        <a href="{{ route('home') }}" class="hover:text-primary transition-colors">Trang chủ</a>
                        <span class="material-symbols-outlined text-[14px]">chevron_right</span>
                        <span class="text-primary font-bold">Xác nhận đơn &amp; Thanh toán</span>
                    </div>
                    <h1 class="font-display-sm text-on-surface tracking-tight">Giỏ hàng &amp; Thanh toán</h1>
                </div>

                @if ($cart['items']->isNotEmpty())
                    <form method="POST" action="{{ route('cart.clear') }}">
                        @csrf
                        @method('DELETE')
                        <button type="submit"
                            class="inline-flex items-center gap-1.5 px-4 py-2 rounded-full bg-surface-container-low hover:bg-error-container/40 text-on-surface-variant hover:text-error font-label-md font-semibold transition-colors">
                            <span class="material-symbols-outlined text-[18px]">delete_sweep</span>
                            <span>Xóa toàn bộ giỏ</span>
                        </button>
                    </form>
                @endif
            </div>

            @if (session('status'))
                <div class="mb-space-md rounded-2xl bg-tertiary-fixed/60 border border-tertiary/30 px-4 py-3 text-on-surface font-body-md font-medium">
                    {{ session('status') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="mb-space-md rounded-2xl bg-error-container/50 border border-error/30 px-4 py-3 text-error font-body-md">
                    <ul class="list-disc list-inside space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @if (! $isCustomer)
                <div class="mb-space-md rounded-2xl bg-secondary-fixed/60 border border-secondary-container px-4 py-3 text-on-surface font-body-md">
                    Tài khoản hiện tại không phải vai trò <strong>Khách hàng</strong>, nên không thể gửi yêu cầu đặt đơn hàng.
                </div>
            @endif

            @if ($cart['items']->isEmpty())
                <div class="bg-surface-container-lowest rounded-3xl p-12 text-center shadow-sm flex flex-col items-center gap-4">
                    <span class="material-symbols-outlined text-6xl text-outline">shopping_bag</span>
                    <h2 class="font-headline-md text-on-surface font-bold">Giỏ hàng của bạn đang trống</h2>
                    <p class="font-body-md text-on-surface-variant max-w-md">
                        Hãy khám phá thực đơn và thêm những món ăn yêu thích từ một quán ăn đối tác để bắt đầu đặt đơn.
                    </p>
                    <a href="{{ route('menu') }}"
                        class="inline-flex items-center gap-2 px-6 py-3 rounded-full bg-primary hover:bg-primary-container text-on-primary font-label-lg font-bold shadow-md transition-colors">
                        <span class="material-symbols-outlined text-[20px]">restaurant_menu</span>
                        <span>Khám phá thực đơn</span>
                    </a>
                </div>
            @else
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-space-xl items-start">
                    <x-customer.sections.cart.cart-items-form
                        :cart="$cart"
                        :addresses="$addresses"
                        :default-address="$defaultAddress"
                        :addresses-error="$addressesError"
                        :user="$user" />

                    <x-customer.sections.cart.cart-summary-sidebar
                        :cart="$cart"
                        :default-address="$defaultAddress"
                        :vouchers="$vouchers"
                        :vouchers-error="$vouchersError"
                        :submit-token="$submitToken"
                        :is-customer="$isCustomer" />
                </div>
            @endif
        </div>
    </div>
</x-customer-layout>
