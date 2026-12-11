<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\Delivery;
use App\Models\Dish;
use App\Models\Driver;
use App\Models\MenuCategory;
use App\Models\Merchant;
use App\Models\Option;
use App\Models\OptionGroup;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Store;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Dữ liệu mẫu khớp với schema 60 bảng của FoodHub (TiDB / SQLite test).
 * Chạy lại nhiều lần không bị trùng (dùng updateOrCreate / firstOrCreate / updateOrInsert).
 *
 *   php artisan db:seed
 * Tất cả tài khoản mẫu có mật khẩu: password
 */
class FoodHubSeeder extends Seeder
{
    /** Chèn hoặc cập nhật 1 dòng ở bảng chưa có Model, trả về id. */
    private function id(string $table, array $keys, array $values = [], bool $withCreatedAt = true): int
    {
        $now = now();
        $timestamps = $withCreatedAt
            ? ['created_at' => $now, 'updated_at' => $now]
            : ['updated_at' => $now];

        DB::table($table)->updateOrInsert($keys, $values + $timestamps);

        return (int) DB::table($table)->where($keys)->value('id');
    }

    public function run(): void
    {
        $now = now();

        // ---------- Danh mục sàn ----------
        $cuisineCatId = $this->id('platform_categories', ['slug' => 'dac-san-mien-trung'], [
            'name' => 'Đặc sản Miền Trung',
            'sort_order' => 1,
            'is_active' => 1,
        ]);
        $drinkCatId = $this->id('platform_categories', ['slug' => 'do-uong'], [
            'name' => 'Đồ uống',
            'sort_order' => 2,
            'is_active' => 1,
        ]);

        // ---------- Tài khoản mẫu (mật khẩu: password) ----------
        $admin = User::updateOrCreate(['email' => 'admin@foodhub.test'], [
            'firebase_uid' => 'seed-admin-001',
            'name' => 'Super Admin',
            'phone' => '0900000001',
            'password' => 'password',
            'role' => UserRole::Admin,
            'status' => 'active',
            'phone_verified_at' => $now,
            'email_verified_at' => $now,
        ]);

        $seller = User::updateOrCreate(['email' => 'seller@foodhub.test'], [
            'firebase_uid' => 'seed-seller-001',
            'name' => 'Nguyễn Thị Hồng Nhung',
            'phone' => '0900000002',
            'password' => 'password',
            'role' => UserRole::Seller,
            'status' => 'active',
            'phone_verified_at' => $now,
            'email_verified_at' => $now,
        ]);

        $customer = User::updateOrCreate(['email' => 'customer@foodhub.test'], [
            'firebase_uid' => 'seed-customer-001',
            'name' => 'Trần Minh Hoàng',
            'phone' => '0900000003',
            'password' => 'password',
            'role' => UserRole::Customer,
            'status' => 'active',
            'phone_verified_at' => $now,
            'email_verified_at' => $now,
        ]);

        $driverUser = User::updateOrCreate(['email' => 'driver@foodhub.test'], [
            'firebase_uid' => 'seed-driver-001',
            'name' => 'Trần Quốc Bảo',
            'phone' => '0900000004',
            'password' => 'password',
            'role' => UserRole::Driver,
            'status' => 'active',
            'phone_verified_at' => $now,
            'email_verified_at' => $now,
        ]);

        // ---------- Địa chỉ giao hàng mặc định ----------
        DB::table('user_addresses')->updateOrInsert([
            'user_id' => $customer->id,
            'label' => 'Công ty',
        ], [
            'receiver_name' => 'Trần Minh Hoàng',
            'receiver_phone' => '0900000003',
            'address_line' => 'Tòa nhà Centec Tower, Tầng 8 - P.802, 120 Hai Bà Trưng',
            'ward' => 'Phường Bến Nghé',
            'district' => 'Quận 1',
            'city' => 'TP. Hồ Chí Minh',
            'latitude' => 10.7834,
            'longitude' => 106.7012,
            'is_default' => 1,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        // ---------- Đối tác + chi nhánh ----------
        $merchant = Merchant::updateOrCreate([
            'owner_user_id' => $seller->id,
            'brand_name' => 'Bếp Huế Cố Đô',
        ], [
            'hotline' => '0903882199',
            'description' => 'Thương hiệu ẩm thực Huế gia truyền tại TP. Hồ Chí Minh.',
            'status' => 'active',
        ]);

        $store = Store::updateOrCreate([
            'merchant_id' => $merchant->id,
            'name' => 'Bếp Huế Cố Đô - Chi nhánh Hai Bà Trưng',
        ], [
            'description' => 'Gìn giữ hương vị cố đô truyền thống hơn 25 năm. Nước dùng ninh hầm xương bò 12 tiếng hòa quyện mắm ruốc chuẩn gốc Huế.',
            'address_line' => '120 Hai Bà Trưng, Phường Bến Nghé',
            'district' => 'Quận 1',
            'city' => 'TP. Hồ Chí Minh',
            'latitude' => 10.7870,
            'longitude' => 106.7050,
            'phone' => '0903882199',
            'email' => 'seller@foodhub.test',
            'is_open' => true,
            'status' => 'active',
            'rating_avg' => 4.90,
            'rating_count' => 1420,
            'avg_prep_minutes' => 12,
            'open_time' => '07:00:00',
            'close_time' => '22:00:00',
        ]);

        DB::table('store_staff')->updateOrInsert([
            'store_id' => $store->id,
            'user_id' => $seller->id,
        ], [
            'staff_role' => 'owner',
            'is_active' => 1,
            'can_manage_orders' => 1,
            'can_manage_menu' => 1,
            'can_view_finance' => 1,
            'can_manage_staff' => 1,
            'created_at' => $now,
        ]);

        foreach (range(0, 6) as $weekday) {
            DB::table('store_opening_hours')->updateOrInsert([
                'store_id' => $store->id,
                'weekday' => $weekday,
            ], [
                'is_closed' => 0,
                'open_time' => '07:00:00',
                'close_time' => '22:00:00',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        // ---------- Thực đơn ----------
        $cats = [];
        $categoryNames = [
            'Món nước & Bún bò',
            'Cơm & Món mặn Cố Đô',
            'Bánh Huế truyền thống',
            'Tráng miệng Cung Đình',
            'Đồ uống tươi mát',
        ];
        foreach ($categoryNames as $i => $name) {
            $cats[$name] = MenuCategory::firstOrCreate(
                ['store_id' => $store->id, 'name' => $name],
                ['sort_order' => $i, 'is_active' => true]
            );
        }

        $dishData = [
            ['M-01', 'Món nước & Bún bò', $cuisineCatId, 'Bún Bò Huế Đặc Biệt Cố Đô', 65000, 75000, 12, 'Bắp bò hoa mềm ngọt, nạm bò giòn rụm, chả cua Huế thượng hạng, tiết luộc và móng giò giòn sần sật.', true, 1],
            ['M-02', 'Món nước & Bún bò', $cuisineCatId, 'Bún Bò Bắp Cua Cố Đô', 55000, null, 10, 'Vị ngọt thanh của bắp bò hoa hảo hạng và chả cua biển nguyên chất.', true, 2],
            ['M-03', 'Món nước & Bún bò', $cuisineCatId, 'Bún Giò Nạc Cẩm Lệ', 50000, null, 10, 'Giò nạc giòn sần sật ninh cùng sả cây, đậm vị ruốc Huế.', false, 3],
            ['M-04', 'Món nước & Bún bò', $cuisineCatId, 'Bún Bò Gân Giòn Xứ Huế', 52000, null, 12, 'Gân trong giòn sần sật, ninh hầm liên tục 6 tiếng.', true, 4],
            ['B-01', 'Bánh Huế truyền thống', $cuisineCatId, 'Bánh Bèo Chén Tôm Cháy', 45000, null, 8, 'Bánh bèo chén tôm cháy giòn rụm, nước mắm ngọt.', true, 5],
            ['C-01', 'Cơm & Món mặn Cố Đô', $cuisineCatId, 'Canh Khổ Qua Thát Lát', 45000, null, 10, 'Nhồi thịt cá thát lát dai giòn, nước dùng xương hầm.', true, 6],
            ['D-01', 'Đồ uống tươi mát', $drinkCatId, 'Trà Cung Đình Huế (Đá)', 13000, null, 3, 'Thảo mộc thanh mát 16 vị.', true, 7],
            ['D-02', 'Đồ uống tươi mát', $drinkCatId, 'Trà Đào Cam Sả Tươi', 32000, null, 4, 'Trà đào cam sả tươi mát.', true, 8],
        ];

        $dishes = [];
        foreach ($dishData as [$code, $cat, $platformCatId, $name, $price, $orig, $prep, $desc, $avail, $sort]) {
            $dishes[$code] = Dish::updateOrCreate([
                'store_id' => $store->id,
                'name' => $name,
            ], [
                'menu_category_id' => $cats[$cat]->id,
                'platform_category_id' => $platformCatId,
                'description' => $desc,
                'price' => $price,
                'original_price' => $orig,
                'prep_minutes' => $prep,
                'is_available' => $avail,
                'is_hidden' => false,
                'rating_avg' => 4.80,
                'rating_count' => 100,
                'sort_order' => $sort,
            ]);
        }

        // Nhóm topping dùng chung cho các món bún bò
        $group = OptionGroup::firstOrCreate(
            ['store_id' => $store->id, 'name' => 'Topping gọi thêm'],
            ['min_select' => 0, 'max_select' => 3]
        );
        $options = [];
        foreach ([['Thêm tiết', 5000], ['Thêm chả cua', 15000], ['Thêm bắp bò', 20000]] as $i => [$optName, $extra]) {
            $options[$optName] = Option::firstOrCreate(
                ['option_group_id' => $group->id, 'name' => $optName],
                ['extra_price' => $extra, 'sort_order' => $i, 'is_available' => true]
            );
        }
        foreach (['M-01', 'M-02', 'M-03', 'M-04'] as $code) {
            $dishes[$code]->optionGroups()->syncWithoutDetaching([$group->id => ['sort_order' => 0]]);
        }

        // ---------- Voucher mẫu ----------
        DB::table('vouchers')->updateOrInsert(['code' => 'BEPHUE'], [
            'store_id' => $store->id,
            'funding_source' => 'merchant',
            'title' => 'Ưu đãi Bếp Huế Cố Đô',
            'description' => 'Giảm 10% tối đa 30.000đ cho đơn từ 100.000đ tại Bếp Huế Cố Đô.',
            'discount_type' => 'percentage',
            'discount_value' => 10,
            'max_discount' => 30000,
            'min_order_amount' => 100000,
            'is_active' => 1,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        // ---------- Chính sách phí mặc định ----------
        $feePolicyId = $this->id('fee_policy_versions', ['policy_code' => 'STD-2026'], [
            'title' => 'Chính sách phí chuẩn FoodHub 2026',
            'commission_rate_bps' => 1800,
            'customer_service_fee_vnd' => 3000,
            'driver_payout_rate_bps' => 8000,
            'tax_mode' => 'none',
            'tax_rate_bps' => 0,
            'rounding_mode' => 'half_up',
            'status' => 'active',
            'effective_from' => $now,
            'change_reason' => 'Default FoodHub fee policy',
            'created_by_user_id' => $admin->id,
            'approved_by_user_id' => $admin->id,
            'approved_at' => $now,
            'is_locked' => 1,
        ]);

        // ---------- Tài xế ----------
        $driver = Driver::updateOrCreate(['user_id' => $driverUser->id], [
            'vehicle_type' => 'gas_motorbike',
            'vehicle_model' => 'Honda AirBlade 150cc',
            'license_plate' => '59P1-882.34',
            'work_status' => 'busy',
            'approval_status' => 'approved',
            'approved_by_user_id' => $admin->id,
            'approved_at' => $now,
            'rating_avg' => 4.95,
            'completed_trips' => 1482,
        ]);

        // ---------- Đơn hàng mẫu ----------
        // #FH-90145: đơn đang xử lý tại bếp
        $this->makeOrder($store, $customer, $driver, $feePolicyId, [
            'code' => 'FH-90145',
            'status' => 'processing',
            'payment_method' => 'payos',
            'payment_status' => 'paid',
            'delivery_address' => 'Tòa nhà Centec Tower, Tầng 8 - P.802, 120 Hai Bà Trưng, Q.1',
            'delivery_ward' => 'Phường Bến Nghé',
            'delivery_district' => 'Quận 1',
            'delivery_city' => 'TP. Hồ Chí Minh',
            'receiver_name' => 'Trần Minh Hoàng',
            'receiver_phone' => '0900000003',
            'customer_note' => 'Ít cay, nhiều bắp hoa',
            'discount_amount' => 19800,
            'delivery_fee' => 15000,
            'service_fee' => 3000,
            'prep_minutes' => 15,
            'placed_at' => $now->copy()->subMinutes(12),
            'accepted_at' => $now->copy()->subMinutes(10),
        ], [
            ['dish' => $dishes['M-01'], 'qty' => 2, 'unit_price' => 70000, 'option' => $options['Thêm tiết']],
            ['dish' => $dishes['C-01'], 'qty' => 1, 'unit_price' => 45000],
            ['dish' => $dishes['D-01'], 'qty' => 1, 'unit_price' => 13000],
        ]);

        // #FH-90128: đơn đã hoàn tất
        $this->makeOrder($store, $customer, $driver, $feePolicyId, [
            'code' => 'FH-90128',
            'status' => 'completed',
            'payment_method' => 'cash',
            'payment_status' => 'paid',
            'delivery_address' => 'Tòa nhà Centec Tower, Tầng 8 - P.802, 120 Hai Bà Trưng, Q.1',
            'delivery_ward' => 'Phường Bến Nghé',
            'delivery_district' => 'Quận 1',
            'delivery_city' => 'TP. Hồ Chí Minh',
            'receiver_name' => 'Trần Minh Hoàng',
            'receiver_phone' => '0900000003',
            'discount_amount' => 0,
            'delivery_fee' => 15000,
            'service_fee' => 3000,
            'prep_minutes' => 12,
            'placed_at' => $now->copy()->subDay(),
            'accepted_at' => $now->copy()->subDay()->addMinutes(2),
            'ready_at' => $now->copy()->subDay()->addMinutes(14),
            'picked_up_at' => $now->copy()->subDay()->addMinutes(18),
            'delivered_at' => $now->copy()->subDay()->addMinutes(35),
        ], [
            ['dish' => $dishes['M-01'], 'qty' => 2, 'unit_price' => 65000],
        ]);
    }

    /** Tạo đơn + dòng món + thanh toán + giao hàng + snapshot tài chính (idempotent theo code). */
    private function makeOrder(Store $store, User $customer, Driver $driver, int $feePolicyId, array $o, array $items): void
    {
        $subtotal = 0;
        foreach ($items as $it) {
            $subtotal += $it['unit_price'] * $it['qty'];
        }

        $discount = (int) ($o['discount_amount'] ?? 0);
        $deliveryFee = (int) ($o['delivery_fee'] ?? 0);
        $serviceFee = (int) ($o['service_fee'] ?? 0);
        $totalAmount = $subtotal + $deliveryFee + $serviceFee - $discount;

        $order = Order::updateOrCreate(['code' => $o['code']], $o + [
            'customer_id' => $customer->id,
            'store_id' => $store->id,
            'subtotal' => $subtotal,
            'delivery_fee' => $deliveryFee,
            'service_fee' => $serviceFee,
            'discount_amount' => $discount,
            'total_amount' => $totalAmount,
        ]);

        if (! $order->wasRecentlyCreated) {
            return;
        }

        foreach ($items as $it) {
            $line = $order->items()->create([
                'dish_id' => $it['dish']->id,
                'dish_name' => $it['dish']->name,
                'unit_price' => $it['unit_price'],
                'quantity' => $it['qty'],
                'line_total' => $it['unit_price'] * $it['qty'],
            ]);

            if (isset($it['option'])) {
                $opt = $it['option'];
                DB::table('order_item_options')->insert([
                    'order_item_id' => $line->id,
                    'option_id' => $opt->id,
                    'option_name' => $opt->name,
                    'extra_price' => $opt->extra_price,
                ]);
            }
        }

        Payment::create([
            'order_id' => $order->id,
            'provider' => $o['payment_method'],
            'method' => $o['payment_method'] === 'payos' ? 'payos_qr' : 'cash_cod',
            'amount' => $totalAmount,
            'status' => 'paid',
            'paid_at' => $order->placed_at,
        ]);

        Delivery::create([
            'order_id' => $order->id,
            'driver_id' => $driver->id,
            'status' => $order->status === 'completed' ? 'delivered' : 'assigned',
            'delivery_fee' => $deliveryFee,
            'driver_earning' => 12000,
            'estimated_distance_km' => 2.40,
            'assigned_at' => $order->placed_at,
            'accepted_at' => $order->accepted_at,
            'picked_up_at' => $order->picked_up_at,
            'delivered_at' => $order->delivered_at,
        ]);

        $commissionRateBps = 1800;
        $commissionBase = max(0, $subtotal - $discount);
        $commissionAmount = (int) round($commissionBase * $commissionRateBps / 10000);
        $merchantPayable = $commissionBase - $commissionAmount;
        $now = now();

        DB::table('order_financial_snapshots')->updateOrInsert(['order_id' => $order->id], [
            'store_id' => $store->id,
            'customer_id' => $customer->id,
            'snapshot_source' => 'checkout_regular',
            'fee_policy_id' => $feePolicyId,
            'fee_policy_code' => 'STD-2026',
            'rounding_mode' => 'half_up',
            'items_gross_vnd' => $subtotal,
            'merchant_funded_item_discount_vnd' => $discount,
            'merchant_funded_shipping_discount_vnd' => 0,
            'platform_item_discount_vnd' => 0,
            'platform_shipping_discount_vnd' => 0,
            'platform_service_fee_discount_vnd' => 0,
            'platform_funded_discount_vnd' => 0,
            'voucher_funding_source' => $discount > 0 ? 'merchant' : 'none',
            'commission_base_vnd' => $commissionBase,
            'commission_rate_bps' => $commissionRateBps,
            'merchant_commission_vnd' => $commissionAmount,
            'merchant_other_deduction_vnd' => 0,
            'merchant_payable_vnd' => $merchantPayable,
            'shipping_fee_gross_vnd' => $deliveryFee,
            'driver_payout_rate_bps' => 8000,
            'driver_payable_vnd' => 12000,
            'delivery_spread_vnd' => $deliveryFee - 12000,
            'customer_service_fee_gross_vnd' => $serviceFee,
            'tax_mode' => 'none',
            'tax_rate_bps' => 0,
            'tax_amount_vnd' => 0,
            'customer_payable_vnd' => $totalAmount,
            'payment_method' => $o['payment_method'],
            'payment_cost_status' => 'unknown',
            'other_variable_cost_vnd' => 0,
            'provisional_contribution_margin_vnd' => $commissionAmount + $serviceFee + ($deliveryFee - 12000),
            'balance_check_delta_vnd' => 0,
            'recognition_state' => $order->status === 'completed' ? 'recognized_completed' : 'quoted_obligation',
            'locked_at' => $order->placed_at ?? $now,
            'recognized_at' => $order->status === 'completed' ? ($order->delivered_at ?? $now) : null,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }
}
