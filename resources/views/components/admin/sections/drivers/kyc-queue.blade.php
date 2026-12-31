<div class="mx-space-lg mb-space-lg bg-surface-container-low rounded-2xl p-space-md shadow-sm">
    <div class="flex flex-col md:flex-row items-start md:items-center justify-between gap-space-md pb-space-sm">
        <div class="flex items-center gap-space-sm">
            <div class="w-10 h-10 rounded-xl bg-primary text-on-primary flex items-center justify-center shadow-sm">
                <span class="material-symbols-outlined text-[24px]">verified</span>
            </div>
            <div class="flex flex-col">
                <div class="flex items-center gap-space-sm">
                    <span class="font-headline-sm text-headline-sm text-on-surface font-extrabold">Thẩm Định & Duyệt Hồ
                        Sơ Tài Xế Mới (KYC Queue)</span>
                    <span
                        class="px-2 py-0.5 rounded-full bg-primary text-on-primary font-label-sm text-label-sm font-bold">64
                        Hồ Sơ Cần Duyệt</span>
                </div>
                <span class="font-body-sm text-body-sm text-on-surface-variant">Tiêu chuẩn kiểm duyệt: CCCD/GPLX, Cà vẹt
                    xe máy, Lý lịch tư pháp số 2, Bài test An toàn vệ sinh thực phẩm</span>
            </div>
        </div>
        <button
            class="px-space-md py-space-xs rounded-xl bg-surface-container text-on-surface hover:bg-surface-container-high transition-colors font-label-md text-label-md"
            type="button">
            Xem tất cả hàng chờ
        </button>
    </div>
    @php
        // Ảnh bên dưới là link tạm. Sau này thay mảng này bằng dữ liệu từ Controller (bảng hồ sơ tài xế)
        $applicants = [
            [
                'image' =>
                    asset('images/placeholders/avatar.svg'),
                'name' => 'Võ Minh Trí',
                'submitted' => '25 phút trước',
                'score' => 100,
                'license' => 'Hợp lệ (A1)',
                'plate' => '59-T1 884.22',
                'record' => 'Đã nộp',
                'record_ok' => true,
                'food' => 'Đạt bài test',
                'status' => 'ready',
            ],
            [
                'image' =>
                    asset('images/placeholders/avatar.svg'),
                'name' => 'Đỗ Quốc Thắng',
                'submitted' => '42 phút trước',
                'score' => 92,
                'license' => 'Hợp lệ (A2)',
                'plate' => '29-B1 791.03',
                'record' => 'Chờ cấp bổ sung',
                'record_ok' => false,
                'food' => 'Đạt bài test',
                'status' => 'pending',
            ],
            [
                'image' =>
                    asset('images/placeholders/avatar.svg'),
                'name' => 'Phạm Thị Mai Trâm',
                'submitted' => '1 giờ trước',
                'score' => 98,
                'license' => 'Hợp lệ (A1)',
                'plate' => '59-H2 314.99',
                'record' => 'Đã nộp',
                'record_ok' => true,
                'food' => 'Đạt bài test',
                'status' => 'ready',
            ],
        ];
    @endphp

    <div class="grid grid-cols-1 md:grid-cols-3 gap-space-md mt-space-sm">
        @foreach ($applicants as $a)
            <x-admin.cards.kyc-card :image="$a['image']" :name="$a['name']" :submitted="$a['submitted']" :score="$a['score']"
                :license="$a['license']" :plate="$a['plate']" :record="$a['record']" :record-ok="$a['record_ok']" :food="$a['food']"
                :status="$a['status']" />
        @endforeach
    </div>
</div>
