<x-customer-layout>
    <x-customer.sections.home.hero :hero-dishes="$heroDishes" :quick-suggestions="$quickSuggestions" :stats="$stats" />
    <x-customer.sections.home.flash-deals :flash-deals="$flashDeals" />
    <x-customer.sections.home.category :categories="$categories" :total-categories-count="$totalCategoriesCount" />
    <x-customer.sections.home.shop :stores="$featuredStores" />
    <x-customer.sections.home.products-section :dishes="$bestSellerDishes" :categories="$bestSellerCategories" />
    <x-customer.sections.home.how-it-works />
    <x-customer.sections.home.app-promo />
</x-customer-layout>
