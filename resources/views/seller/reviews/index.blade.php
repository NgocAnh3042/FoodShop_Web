<x-seller-layout title="Đánh giá của khách hàng">
    @php
        $store = is_array($store ?? null) ? $store : [];
        $reviews = is_array($reviews ?? null) ? $reviews : [];
        $distribution = is_array($distribution ?? null) ? $distribution : [5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0];
        $totalReviews = (int) ($totalReviews ?? 0);
        $avgRating = (float) ($avgRating ?? 0);
        $starFilter = (int) ($starFilter ?? 0);
    @endphp

    <div class="px-space-lg py-space-md max-w-6xl mx-auto w-full flex flex-col gap-space-lg">
        <div>
            <h1 class="font-headline-md text-on-surface">Đánh giá khách hàng — {{ $store['name'] ?? 'Quán của bạn' }}</h1>
            <p class="font-body-sm text-on-surface-variant">
                Thống kê tính trong <strong>{{ $totalReviews }} đánh giá gần nhất</strong> trả về từ API.
            </p>
        </div>

        @if (session('status'))
            <div class="rounded-xl bg-tertiary-container/40 border border-tertiary/30 text-on-surface px-space-md py-space-sm font-body-md">
                {{ session('status') }}
            </div>
        @endif

        @if (! empty($apiError))
            <div class="rounded-xl bg-error-container text-on-error-container px-space-md py-space-sm font-body-md">
                {{ $apiError }}
            </div>
        @endif

        @if ($errors->any())
            <div class="rounded-xl bg-error-container text-on-error-container px-space-md py-space-sm font-body-md">
                <ul class="list-disc pl-5 space-y-1">
                    @foreach ($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- Điểm trung bình & Phân bố sao --}}
        <div class="grid grid-cols-1 md:grid-cols-12 gap-space-md">
            <div class="md:col-span-4 rounded-xl bg-surface-container-lowest p-space-lg shadow-sm flex flex-col justify-center items-center">
                <p class="font-headline-lg text-primary text-4xl font-bold">{{ number_format($avgRating, 1) }} / 5.0</p>
                <p class="font-body-sm text-on-surface-variant mt-1">Trong {{ $totalReviews }} đánh giá gần nhất</p>
            </div>
            <div class="md:col-span-8 rounded-xl bg-surface-container-lowest p-space-lg shadow-sm flex flex-col gap-2">
                @foreach ([5, 4, 3, 2, 1] as $star)
                    @php
                        $cnt = (int) ($distribution[$star] ?? 0);
                        $pct = $totalReviews > 0 ? round(($cnt / $totalReviews) * 100) : 0;
                    @endphp
                    <div class="flex items-center gap-3 text-sm">
                        <span class="w-12 font-medium">{{ $star }} sao</span>
                        <div class="flex-1 h-2.5 rounded-full bg-surface-container-low overflow-hidden">
                            <div class="h-full bg-primary" style="width: {{ $pct }}%"></div>
                        </div>
                        <span class="w-12 text-right text-on-surface-variant">{{ $cnt }}</span>
                    </div>
                @endforeach
            </div>
        </div>

        {{-- Bộ lọc theo sao --}}
        <div class="flex flex-wrap gap-space-xs">
            <a href="{{ route('seller.reviews.index') }}"
                class="px-3 py-1.5 rounded-xl text-sm font-label-md {{ $starFilter === 0 ? 'bg-primary text-on-primary' : 'bg-surface-container-lowest text-on-surface' }}">
                Tất cả ({{ $totalReviews }})
            </a>
            @foreach ([5, 4, 3, 2, 1] as $star)
                <a href="{{ route('seller.reviews.index', ['star' => $star]) }}"
                    class="px-3 py-1.5 rounded-xl text-sm font-label-md {{ $starFilter === $star ? 'bg-primary text-on-primary' : 'bg-surface-container-lowest text-on-surface' }}">
                    {{ $star }} sao ({{ (int) ($distribution[$star] ?? 0) }})
                </a>
            @endforeach
        </div>

        {{-- Danh sách đánh giá --}}
        <div class="flex flex-col gap-space-md">
            @forelse ($reviews as $rev)
                @php
                    $rid = (string) ($rev['id'] ?? '');
                    $stars = (int) ($rev['storeRating'] ?? $rev['rating'] ?? 0);
                    $replyText = trim((string) ($rev['sellerReply'] ?? ''));
                @endphp
                <div class="rounded-xl bg-surface-container-lowest p-space-lg shadow-sm flex flex-col gap-space-sm">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="font-title-sm text-on-surface">{{ $rev['customerName'] ?? 'Khách hàng' }}</p>
                            <p class="text-xs text-on-surface-variant">
                                @if (! empty($rev['dishName'])) Món: {{ $rev['dishName'] }} • @endif
                                @if (! empty($rev['orderCode'])) Đơn #{{ $rev['orderCode'] }} • @endif
                                {{ $rev['createdAt'] ?? '' }}
                            </p>
                        </div>
                        <span class="px-2.5 py-1 rounded-full bg-primary-container text-on-primary-container text-xs font-medium">
                            {{ $stars }} sao
                        </span>
                    </div>

                    @if (! empty($rev['comment']))
                        <p class="font-body-md text-on-surface">{{ $rev['comment'] }}</p>
                    @endif

                    @if ($replyText !== '')
                        <div class="p-space-sm rounded-xl bg-surface-container-low border-l-4 border-primary">
                            <p class="text-xs font-label-sm text-primary">Phản hồi của quán ({{ $rev['sellerRepliedAt'] ?? '' }}):</p>
                            <p class="text-body-sm text-on-surface mt-1">{{ $replyText }}</p>
                        </div>
                    @else
                        <form method="POST" action="{{ route('seller.reviews.reply', ['reviewId' => $rid]) }}" data-disable-on-submit class="flex flex-col sm:flex-row gap-space-xs">
                            @csrf
                            <input type="hidden" name="_submit_token" value="{{ $submitToken }}" />
                            @if (! empty($rev['reviewType']))
                                <input type="hidden" name="review_type" value="{{ $rev['reviewType'] }}" />
                            @endif
                            <input type="text" name="seller_reply" required minlength="2" maxlength="1000"
                                placeholder="Nhập phản hồi của quán (tối đa 1000 ký tự)..."
                                class="flex-1 px-3 py-2 rounded-xl bg-surface-container-low text-body-sm" />
                            <button type="submit" data-submit-btn class="px-space-md py-2 rounded-xl bg-primary text-on-primary font-label-md disabled:opacity-50">
                                Gửi phản hồi
                            </button>
                        </form>
                    @endif
                </div>
            @empty
                <div class="rounded-xl bg-surface-container-lowest p-space-xl text-center text-on-surface-variant shadow-sm">
                    Chưa có đánh giá nào phù hợp.
                </div>
            @endforelse
        </div>
    </div>

    <script>
        document.querySelectorAll('form[data-disable-on-submit]').forEach(function (form) {
            form.addEventListener('submit', function () {
                setTimeout(function () {
                    form.querySelectorAll('button[type="submit"], [data-submit-btn]').forEach(function (btn) {
                        btn.disabled = true;
                    });
                }, 0);
            });
        });
    </script>
</x-seller-layout>
