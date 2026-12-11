<!-- HEADER NAVIGATION -->
<header
    class="fixed top-0 left-0 right-0 z-50 bg-surface/90 backdrop-blur-xl shadow-[0_4px_20px_-2px_rgba(234,88,12,0.05),0_2px_6px_-1px_rgba(28,25,23,0.04)]">
    <div class="h-20 max-w-7xl mx-auto px-gutter flex items-center justify-between gap-space-md">

        <!-- Logo & Địa chỉ giao hàng -->
        <div class="flex items-center gap-space-lg shrink-0">
            <a class="flex items-center gap-space-sm group focus:outline-none" href="{{ route('home') }}">
                <img alt="FoodHub Logo" class="h-8 w-auto object-contain"
                    src="https://lh3.googleusercontent.com/aida-public/AB6AXuD9GbLCdxuwwuvrHfFz8bypTzQUSDFnCKYrpP2U_ERQjYNwHNZ8QGrwJGVlqp7ZScy-0rbCjzuZVXMPGDp6-dE8cNtm4gs-tvHBSmDnwgNg-YyGrj2k-6_YOXyvSn-xNVfLiEA3FHcY5lKeouFWvvzovsQqtK2dBnY2HvF3Pyt7mWgxq_Xkw266Leb5sMUwOL-XsxPl1cCCnxDxl1KSV6jk1nIRtaP2KOVuj1a5_4L8jW4EbxiqtzS9sA" />
                <span class="font-headline-lg text-headline-lg text-primary tracking-tight font-extrabold">Food<span
                        class="text-secondary-container">Hub</span></span>
            </a>

            <!-- Vị trí giao hàng nhanh -->
            <div
                class="hidden xl:flex items-center gap-space-xs px-space-md py-space-xs rounded-full bg-surface-container-low hover:bg-surface-container transition-colors cursor-pointer">
                <span class="material-symbols-outlined text-primary text-[20px]">location_on</span>
                <div class="flex flex-col text-left leading-none">
                    <span class="font-label-sm text-on-surface-variant uppercase tracking-wider">Giao đến</span>
                    <span class="font-label-md text-on-surface font-medium truncate max-w-[170px]">120 Hai Bà Trưng,
                        Q.1</span>
                </div>
                <span class="material-symbols-outlined text-outline text-[18px]">keyboard_arrow_down</span>
            </div>
        </div>

        <!-- Ô tìm kiếm nhanh ở Header -->
        <div class="flex-1 max-w-lg hidden lg:block">
            <form action="{{ route('menu') }}" method="GET" class="relative flex items-center w-full">
                <span
                    class="material-symbols-outlined absolute left-space-md text-outline pointer-events-none text-[20px]">search</span>
                <input
                    class="w-full pl-11 pr-28 py-2.5 bg-surface-container-low hover:bg-surface-container focus:bg-surface-container-lowest text-on-surface placeholder:text-outline font-body-md rounded-full transition-all outline-none border-none ring-0 focus:ring-2 focus:ring-primary/30"
                    name="q" value="{{ request('q') }}"
                    placeholder="Tìm món ngon, trà sữa, cơm trưa..." type="text" />
                <button
                    class="absolute right-1.5 px-space-md py-1.5 bg-primary text-on-primary rounded-full font-label-md hover:bg-primary-container transition-colors"
                    type="submit">Tìm kiếm</button>
            </form>
        </div>

        <!-- Menu điều hướng chính (Đã tích hợp kiểm tra trang hiện tại) -->
        <nav class="hidden md:flex items-center gap-space-xs shrink-0">
            <a class="px-space-md py-2 transition-all rounded-full font-label-lg {{ request()->routeIs('home') ? 'bg-primary-container text-on-primary-container font-semibold' : 'text-on-surface-variant hover:text-on-surface hover:bg-surface-container' }}"
                href="{{ route('home') }}">Trang chủ</a>

            <a class="px-space-md py-2 transition-all rounded-full font-label-lg {{ request()->routeIs('menu') ? 'bg-primary-container text-on-primary-container font-semibold' : 'text-on-surface-variant hover:text-on-surface hover:bg-surface-container' }}"
                href="{{ route('menu') }}">Thực đơn</a>

            <a class="px-space-md py-2 transition-all rounded-full font-label-lg {{ request()->routeIs('deals') ? 'bg-primary-container text-on-primary-container font-semibold' : 'text-on-surface-variant hover:text-on-surface hover:bg-surface-container' }}"
                href="{{ route('deals') }}">Khuyến mãi</a>
        </nav>

        <!-- Giỏ hàng, Thông báo & Tài khoản -->
        @php($cartCount = app(\App\Services\CartService::class)->count())
        <div class="flex items-center gap-space-sm shrink-0">
            <!-- Nút Giỏ hàng trỏ thẳng đến trang cart -->
            <a class="flex items-center gap-space-sm pl-space-md pr-space-lg py-2 rounded-full bg-primary text-on-primary hover:bg-primary-container shadow-[0_4px_14px_rgba(163,57,0,0.25)] transition-all cursor-pointer"
                href="{{ route('cart') }}">
                <div class="relative flex items-center">
                    <span class="material-symbols-outlined text-[22px]">shopping_bag</span>
                    <span id="header-cart-count"
                        class="absolute -top-1.5 -right-2 bg-secondary-container text-on-secondary-container font-label-sm w-4 h-4 rounded-full flex items-center justify-center font-bold">{{ $cartCount }}</span>
                </div>
                <div class="hidden sm:flex flex-col text-left">
                    <span class="font-label-sm leading-none opacity-90">Giỏ hàng</span>
                    <span class="font-label-md leading-none font-bold">{{ $cartCount > 0 ? $cartCount.' món' : 'Xem giỏ' }}</span>
                </div>
            </a>

            @auth
                @php($authUser = auth()->user())

                <!-- Nút thông báo -->
                <button aria-label="Thông báo"
                    class="w-10 h-10 rounded-full bg-surface-container-low hover:bg-surface-container flex items-center justify-center text-on-surface transition-colors relative"
                    type="button">
                    <span class="material-symbols-outlined text-[20px]">notifications</span>
                    <span class="w-2 h-2 rounded-full bg-primary absolute top-2 right-2"></span>
                </button>

                <!-- Menu tài khoản -->
                <div class="relative" x-data="{ open: false }" @click.outside="open = false" @keydown.escape.window="open = false">
                    <button type="button"
                        @click="open = !open"
                        :aria-expanded="open.toString()"
                        aria-haspopup="menu"
                        class="flex items-center gap-space-xs pl-1.5 pr-2.5 py-1 rounded-full bg-surface-container-low hover:bg-surface-container transition-colors cursor-pointer">
                        @if ($authUser->avatar_url)
                            <img alt="{{ $authUser->name }}" class="w-8 h-8 rounded-full object-cover ring-2 ring-primary/20"
                                src="{{ $authUser->avatar_url }}" />
                        @else
                            <span class="w-8 h-8 rounded-full bg-primary-fixed text-primary flex items-center justify-center ring-2 ring-primary/20">
                                <span class="material-symbols-outlined text-[18px]">person</span>
                            </span>
                        @endif
                        <span class="hidden xl:inline font-label-md text-on-surface font-semibold max-w-[120px] truncate">
                            {{ $authUser->name }}
                        </span>
                        <span class="material-symbols-outlined text-outline text-[18px] transition-transform"
                            :class="{ 'rotate-180': open }">
                            arrow_drop_down
                        </span>
                    </button>

                    <div x-show="open"
                        style="display: none;"
                        role="menu"
                        class="absolute right-0 mt-2 w-64 rounded-2xl bg-surface-container-lowest shadow-xl border border-outline-variant/40 py-2 z-50">
                        <div class="px-4 py-2.5 border-b border-outline-variant/30">
                            <p class="font-label-md text-on-surface font-bold truncate">{{ $authUser->name }}</p>
                            @if ($authUser->email)
                                <p class="font-body-sm text-on-surface-variant truncate">{{ $authUser->email }}</p>
                            @endif
                        </div>

                        <div class="py-1">
                            @if ($authUser->isRole(\App\Enums\UserRole::Seller))
                                <a href="{{ route('seller.dashboard') }}" role="menuitem"
                                    class="flex items-center gap-2.5 px-4 py-2 font-label-md text-primary font-semibold hover:bg-surface-container transition-colors">
                                    <span class="material-symbols-outlined text-[18px]">storefront</span>
                                    <span>Kênh Chủ quán</span>
                                </a>
                            @elseif ($authUser->isRole(\App\Enums\UserRole::Admin))
                                <a href="{{ route('admin.dashboard') }}" role="menuitem"
                                    class="flex items-center gap-2.5 px-4 py-2 font-label-md text-primary font-semibold hover:bg-surface-container transition-colors">
                                    <span class="material-symbols-outlined text-[18px]">admin_panel_settings</span>
                                    <span>Trang Quản trị</span>
                                </a>
                            @elseif ($authUser->isRole(\App\Enums\UserRole::Driver))
                                <a href="{{ route('driver.dashboard') }}" role="menuitem"
                                    class="flex items-center gap-2.5 px-4 py-2 font-label-md text-primary font-semibold hover:bg-surface-container transition-colors">
                                    <span class="material-symbols-outlined text-[18px]">two_wheeler</span>
                                    <span>Kênh Tài xế</span>
                                </a>
                            @endif

                            <a href="{{ route('account.profile') }}" role="menuitem"
                                class="flex items-center gap-2.5 px-4 py-2 font-body-md text-on-surface hover:bg-surface-container transition-colors">
                                <span class="material-symbols-outlined text-[18px] text-on-surface-variant">person_outline</span>
                                <span>Thông tin cá nhân</span>
                            </a>
                            <a href="{{ route('account.orders') }}" role="menuitem"
                                class="flex items-center gap-2.5 px-4 py-2 font-body-md text-on-surface hover:bg-surface-container transition-colors">
                                <span class="material-symbols-outlined text-[18px] text-on-surface-variant">receipt_long</span>
                                <span>Đơn của tôi</span>
                            </a>
                            <a href="{{ route('account.vouchers') }}" role="menuitem"
                                class="flex items-center gap-2.5 px-4 py-2 font-body-md text-on-surface hover:bg-surface-container transition-colors">
                                <span class="material-symbols-outlined text-[18px] text-on-surface-variant">confirmation_number</span>
                                <span>Kho voucher</span>
                            </a>
                        </div>

                        <div class="mt-1 pt-1 border-t border-outline-variant/30">
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" role="menuitem"
                                    class="w-full flex items-center gap-2.5 px-4 py-2 font-label-md text-error hover:bg-error-container/20 transition-colors text-left">
                                    <span class="material-symbols-outlined text-[18px]">logout</span>
                                    <span>Đăng xuất</span>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            @else
                <div class="flex items-center gap-space-xs">
                    <a href="{{ route('login') }}"
                        class="px-space-md py-2 rounded-full bg-surface-container-low hover:bg-surface-container text-on-surface font-label-md font-semibold border border-outline-variant/50 transition-colors">
                        Đăng nhập
                    </a>
                    <a href="{{ route('register') }}"
                        class="hidden sm:inline-flex px-space-md py-2 rounded-full bg-secondary-container hover:bg-secondary-container/80 text-on-secondary-container font-label-md font-bold transition-colors">
                        Đăng ký
                    </a>
                </div>
            @endauth
        </div>

    </div>
</header>
