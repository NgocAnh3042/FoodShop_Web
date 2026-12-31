@php
    // Ảnh bên dưới là link tạm. Sau này thay hai mảng này bằng dữ liệu từ Controller
    $ranking = [
        [
            'rank' => 1,
            'gold' => true,
            'image' =>
                asset('images/placeholders/store.svg'),
            'name' => 'Cơm Tấm Phúc Lộc Thọ',
            'branch' => 'Chuỗi 18 chi nhánh',
            'region' => 'Toàn TP.HCM',
            'orders' => '1.420 đơn',
            'gmv' => '114.850.000đ',
            'prep' => '8.4 phút',
            'slow' => false,
        ],
        [
            'rank' => 2,
            'gold' => false,
            'image' =>
                asset('images/placeholders/store.svg'),
            'name' => 'Phở Thìn Lò Đúc',
            'branch' => 'Hai Bà Trưng, HN',
            'region' => 'Hà Nội',
            'orders' => '890 đơn',
            'gmv' => '88.200.000đ',
            'prep' => '10.1 phút',
            'slow' => false,
        ],
        [
            'rank' => 3,
            'gold' => false,
            'image' =>
                asset('images/placeholders/store.svg'),
            'name' => 'Phúc Long Coffee & Tea',
            'branch' => 'Quận 1 & Quận 3',
            'region' => 'TP.HCM',
            'orders' => '1.250 đơn',
            'gmv' => '82.400.000đ',
            'prep' => '12.5 phút',
            'slow' => true,
        ],
        [
            'rank' => 4,
            'gold' => false,
            'image' =>
                asset('images/placeholders/store.svg'),
            'name' => 'Bánh Mì Huỳnh Hoa',
            'branch' => 'Lê Thị Riêng, Q.1',
            'region' => 'TP.HCM',
            'orders' => '960 đơn',
            'gmv' => '76.800.000đ',
            'prep' => '7.2 phút',
            'slow' => false,
        ],
        [
            'rank' => 5,
            'gold' => false,
            'image' =>
                asset('images/placeholders/store.svg'),
            'name' => 'Sushi Tei Vietnam',
            'branch' => 'Hoàn Kiếm & Ba Đình',
            'region' => 'Hà Nội',
            'orders' => '285 đơn',
            'gmv' => '69.500.000đ',
            'prep' => '14.0 phút',
            'slow' => false,
        ],
    ];

    $trends = [
        [
            'image' =>
                asset('images/placeholders/avatar.svg'),
            'rank' => 1,
            'name' => 'Cơm Tấm Sườn Bì Chả Đặc Biệt',
            'stats' => '4.180 phần đã đặt • 32 cửa hàng',
            'growth' => '+28%',
            'note' => 'Đỉnh lúc 12:15',
        ],
        [
            'image' =>
                asset('images/placeholders/avatar.svg'),
            'rank' => 2,
            'name' => 'Cà Phê Muối / Cà Phê Sữa Đá',
            'stats' => '3.890 ly đã đặt • 78 cửa hàng',
            'growth' => '+42%',
            'note' => 'Tăng mạnh khối VP',
        ],
        [
            'image' =>
                asset('images/placeholders/avatar.svg'),
            'rank' => 3,
            'name' => 'Bún Bò Huế Chả Cua',
            'stats' => '2.410 tô đã đặt • 45 cửa hàng',
            'growth' => '+18%',
            'note' => 'Khu vực Cầu Giấy & Q.1',
        ],
        [
            'image' =>
                asset('images/placeholders/avatar.svg'),
            'rank' => 4,
            'name' => 'Healthy Poke Salad Bowl',
            'stats' => '1.940 phần • Đơn giá TB cao',
            'growth' => '+15%',
            'note' => 'Tập trung Quận 2 & 7',
        ],
    ];
@endphp

<div class="grid grid-cols-1 lg:grid-cols-12 gap-gutter mb-gutter">
    <!-- Top 5 Merchants by GMV (7 Columns) -->
    <div class="lg:col-span-7 bg-surface-container-lowest p-space-lg rounded-xl shadow-sm flex flex-col justify-between">
        <div class="flex items-center justify-between mb-space-md">
            <div class="flex items-center gap-space-xs">
                <span class="material-symbols-outlined text-primary text-[22px]">workspace_premium</span>
                <div class="flex flex-col">
                    <h3 class="font-headline-sm text-headline-sm text-on-surface font-bold">Top 5 Quán Doanh Số Khủng
                        Nhất Hôm Nay</h3>
                    <span class="font-body-sm text-body-sm text-on-surface-variant">Thống kê theo giá trị giao dịch GMV
                        lũy kế đến hiện tại</span>
                </div>
            </div>
            <span
                class="font-label-sm text-label-sm px-2.5 py-1 rounded bg-surface-container font-semibold text-on-surface-variant">Cập
                nhật: 2 phút trước</span>
        </div>
        <!-- Merchants Table / List -->
        <div class="overflow-x-auto">
            <table class="w-full text-left">
                <thead>
                    <tr
                        class="text-on-surface-variant font-label-sm text-label-sm uppercase bg-surface-container-low rounded-lg">
                        <th class="py-2.5 px-3 rounded-l-lg">Hạng / Quán ăn</th>
                        <th class="py-2.5 px-3">Khu vực</th>
                        <th class="py-2.5 px-3">Tổng Đơn</th>
                        <th class="py-2.5 px-3">Doanh Số (GMV)</th>
                        <th class="py-2.5 px-3 rounded-r-lg text-right">Tốc độ chuẩn bị</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-surface-container">
                    @foreach ($ranking as $row)
                        <x-admin.cards.rank-row :rank="$row['rank']" :gold="$row['gold']" :image="$row['image']" :name="$row['name']"
                            :branch="$row['branch']" :region="$row['region']" :orders="$row['orders']" :gmv="$row['gmv']" :prep="$row['prep']"
                            :slow="$row['slow']" />
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
    <!-- Real-Time Hot Food Trends & Velocity (5 Columns) -->
    <div
        class="lg:col-span-5 bg-surface-container-lowest p-space-lg rounded-xl shadow-sm flex flex-col justify-between">
        <div class="flex items-center justify-between mb-space-md">
            <div class="flex items-center gap-space-xs">
                <span class="material-symbols-outlined text-primary text-[22px]">local_fire_department</span>
                <div class="flex flex-col">
                    <h3 class="font-headline-sm text-headline-sm text-on-surface font-bold">Hot Trend Toàn Sàn (Live)
                    </h3>
                    <span class="font-body-sm text-body-sm text-on-surface-variant">Món ăn có lượng đặt tăng đột biến
                        trong 2 giờ qua</span>
                </div>
            </div>
            <span class="material-symbols-outlined text-primary text-[20px] animate-bounce">whatshot</span>
        </div>
        <!-- Hot Items List -->
        <div class="flex flex-col gap-space-sm">
            @foreach ($trends as $item)
                <x-admin.cards.trend-item :image="$item['image']" :rank="$item['rank']" :name="$item['name']" :stats="$item['stats']"
                    :growth="$item['growth']" :note="$item['note']" />
            @endforeach
        </div>
        <div class="p-space-sm rounded-lg bg-surface-container flex items-center justify-between mt-space-sm">
            <span class="text-on-surface-variant font-body-sm text-body-sm">Thuật toán Feed Đề Xuất tự động đẩy ưu tiên
                món Hot vào trang chủ khách hàng.</span>
            <span class="font-label-sm text-label-sm text-primary font-bold cursor-pointer hover:underline">Cấu hình
                Boost</span>
        </div>
    </div>
</div>
