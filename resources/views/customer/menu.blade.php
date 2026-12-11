<x-customer-layout title="Thực đơn món ngon">
    <div class="flex flex-col w-full">

        {{-- Banner đầu trang --}}
        <x-customer.sections.menu.menu-banner :total-dishes-count="$totalDishesCount" />

        {{-- Khung 2 cột: bộ lọc bên trái, danh sách món bên phải --}}
        <section class="max-w-7xl mx-auto px-gutter w-full py-space-md">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-space-lg items-start">

                {{-- Cột trái (3/12) --}}
                <x-customer.sections.menu.menu-filter
                    :categories="$categories"
                    :filters="$filters"
                    :featured-voucher="$featuredVoucher" />

                {{-- Cột phải (9/12) --}}
                <div class="lg:col-span-9 flex flex-col gap-space-lg min-w-0">
                    <x-customer.sections.menu.menu-toolbar
                        :dishes="$dishes"
                        :filters="$filters"
                        :selected-store="$selectedStore" />
                    <x-customer.sections.menu.menu-grid :dishes="$dishes" />
                    <x-customer.sections.menu.menu-customer-set />
                    <x-customer.sections.menu.menu-pagination :dishes="$dishes" />
                </div>

            </div>
        </section>
    </div>
</x-customer-layout>
