@props([
    'dishes',
])

<!-- Pagination Controls -->
<div class="flex flex-col sm:flex-row items-center justify-between gap-space-md pt-space-md pb-space-lg">
    <p class="font-body-sm text-body-sm text-on-surface-variant">
        @if ($dishes->total() > 0)
            Đang hiển thị <span class="font-semibold text-on-surface">{{ $dishes->firstItem() }} - {{ $dishes->lastItem() }}</span>
            trong tổng số <span class="font-semibold text-on-surface">{{ number_format($dishes->total()) }}</span> món ăn
        @else
            Không có món ăn nào phù hợp
        @endif
    </p>

    @if ($dishes->hasPages())
        @php
            $current = $dishes->currentPage();
            $last = $dishes->lastPage();
            $start = max(1, $current - 2);
            $end = min($last, $current + 2);
        @endphp
        <div class="flex items-center gap-1.5 flex-wrap">
            @if ($dishes->onFirstPage())
                <span aria-disabled="true"
                    class="w-10 h-10 rounded-full bg-surface-container-lowest text-outline opacity-40 flex items-center justify-center shadow-sm">
                    <span class="material-symbols-outlined text-[20px]">chevron_left</span>
                </span>
            @else
                <a href="{{ $dishes->previousPageUrl() }}" aria-label="Trang trước"
                    class="w-10 h-10 rounded-full bg-surface-container-lowest hover:bg-surface-container text-on-surface flex items-center justify-center shadow-sm transition-colors">
                    <span class="material-symbols-outlined text-[20px]">chevron_left</span>
                </a>
            @endif

            @if ($start > 1)
                <a href="{{ $dishes->url(1) }}"
                    class="w-10 h-10 rounded-full bg-surface-container-lowest hover:bg-surface-container text-on-surface font-label-md text-label-md flex items-center justify-center transition-colors">
                    1
                </a>
                @if ($start > 2)
                    <span class="px-1 text-outline font-label-md">...</span>
                @endif
            @endif

            @for ($page = $start; $page <= $end; $page++)
                @if ($page === $current)
                    <span class="w-10 h-10 rounded-full bg-primary text-on-primary font-label-md text-label-md font-bold shadow-sm flex items-center justify-center">
                        {{ $page }}
                    </span>
                @else
                    <a href="{{ $dishes->url($page) }}"
                        class="w-10 h-10 rounded-full bg-surface-container-lowest hover:bg-surface-container text-on-surface font-label-md text-label-md flex items-center justify-center transition-colors">
                        {{ $page }}
                    </a>
                @endif
            @endfor

            @if ($end < $last)
                @if ($end < $last - 1)
                    <span class="px-1 text-outline font-label-md">...</span>
                @endif
                <a href="{{ $dishes->url($last) }}"
                    class="w-10 h-10 rounded-full bg-surface-container-lowest hover:bg-surface-container text-on-surface font-label-md text-label-md flex items-center justify-center transition-colors">
                    {{ $last }}
                </a>
            @endif

            @if ($dishes->hasMorePages())
                <a href="{{ $dishes->nextPageUrl() }}" aria-label="Trang tiếp theo"
                    class="w-10 h-10 rounded-full bg-surface-container-lowest hover:bg-surface-container text-on-surface flex items-center justify-center shadow-sm transition-colors">
                    <span class="material-symbols-outlined text-[20px]">chevron_right</span>
                </a>
            @else
                <span aria-disabled="true"
                    class="w-10 h-10 rounded-full bg-surface-container-lowest text-outline opacity-40 flex items-center justify-center shadow-sm">
                    <span class="material-symbols-outlined text-[20px]">chevron_right</span>
                </span>
            @endif
        </div>
    @endif
</div>
