<?php

namespace Tests\Feature\SellerAdmin;

use App\Auth\ApiUser;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SellerVouchersReviewsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['services.shop_api.base_url' => 'http://api.foodhub.test/api']);
    }

    private function sellerSession(): array
    {
        $seller = ApiUser::fromApiProfile([
            'id' => '20',
            'uid' => 'uid-seller',
            'fullName' => 'Chủ Quán',
            'role' => 'restaurant',
            'status' => 'ACTIVE',
        ]);

        return [
            'user' => $seller,
            'session' => [
                'api_id_token' => 'seller-token',
                'api_user' => $seller->toSessionArray(),
            ],
        ];
    }

    public function test_seller_vouchers_crud_and_cache_clear(): void
    {
        $auth = $this->sellerSession();
        $capturedCreate = null;
        $capturedPatch = null;
        $deletedId = null;

        Http::fake(function (Request $request) use (&$capturedCreate, &$capturedPatch, &$deletedId) {
            if ($request->method() === 'GET' && str_ends_with($request->url(), '/stores/mine/vouchers')) {
                return Http::response([
                    'data' => [
                        ['id' => '7', 'code' => 'QUAN10', 'title' => 'Giảm 10%', 'type' => 'percentage', 'value' => 10, 'usageCount' => 1, 'usageLimit' => 50, 'status' => 'active'],
                    ],
                ], 200);
            }
            if ($request->method() === 'POST' && str_ends_with($request->url(), '/stores/mine/vouchers')) {
                $capturedCreate = $request->data();

                return Http::response(['id' => '8'], 201);
            }
            if ($request->method() === 'PATCH' && str_ends_with($request->url(), '/stores/mine/vouchers/7')) {
                $capturedPatch = $request->data();

                return Http::response(['ok' => true], 200);
            }
            if ($request->method() === 'DELETE' && str_ends_with($request->url(), '/stores/mine/vouchers/7')) {
                $deletedId = '7';

                return Http::response(['ok' => true], 200);
            }

            return Http::response([], 404);
        });

        $this->withSession($auth['session'])
            ->actingAs($auth['user'])
            ->get(route('seller.promotions.index'))
            ->assertOk()
            ->assertSee('QUAN10');

        $token = session('seller_promotions_submit_token');
        Cache::put('public_catalog:promotions', ['stale']);

        $this->withSession(array_merge($auth['session'], ['seller_promotions_submit_token' => $token]))
            ->actingAs($auth['user'])
            ->post(route('seller.promotions.store'), [
                '_submit_token' => $token,
                'code' => 'quan20',
                'title' => 'Giảm 20k',
                'type' => 'fixed',
                'value' => 20000,
                'min_order_value' => 100000,
                'usage_limit' => 30,
                'start_date' => '2026-12-31T10:00',
                'end_date' => '2027-01-10T23:59',
                'status' => 'active',
            ])
            ->assertRedirect(route('seller.promotions.index'));

        $this->assertFalse(Cache::has('public_catalog:promotions'));
        $this->assertSame('QUAN20', $capturedCreate['code']);
        $this->assertEquals(20000, $capturedCreate['value']);

        $token = session('seller_promotions_submit_token');
        $this->withSession(array_merge($auth['session'], ['seller_promotions_submit_token' => $token]))
            ->actingAs($auth['user'])
            ->patch(route('seller.promotions.update', ['id' => '7']), [
                '_submit_token' => $token,
                'status' => 'inactive',
            ])
            ->assertRedirect(route('seller.promotions.index'));

        $this->assertSame(['status' => 'inactive'], $capturedPatch);

        $token = session('seller_promotions_submit_token');
        $this->withSession(array_merge($auth['session'], ['seller_promotions_submit_token' => $token]))
            ->actingAs($auth['user'])
            ->delete(route('seller.promotions.destroy', ['id' => '7']), [
                '_submit_token' => $token,
            ])
            ->assertRedirect(route('seller.promotions.index'));

        $this->assertSame('7', $deletedId);
    }

    public function test_seller_reviews_displays_stats_filters_and_replies(): void
    {
        $auth = $this->sellerSession();
        $capturedReply = null;

        Http::fake(function (Request $request) use (&$capturedReply) {
            if ($request->method() === 'GET' && str_ends_with($request->url(), '/stores/mine')) {
                return Http::response(['data' => ['id' => '55', 'name' => 'Bếp Huế']], 200);
            }
            if ($request->method() === 'GET' && str_contains($request->url(), '/reviews')) {
                return Http::response([
                    'data' => [
                        ['id' => '1', 'reviewType' => 'ORDER', 'customerName' => 'Lan', 'storeRating' => 5, 'rating' => 5, 'comment' => 'Rất ngon', 'sellerReply' => null, 'createdAt' => '2026-12-31'],
                        ['id' => '2', 'reviewType' => 'ORDER', 'customerName' => 'Minh', 'storeRating' => 3, 'rating' => 3, 'comment' => 'Hơi nguội', 'sellerReply' => 'Cảm ơn góp ý', 'sellerRepliedAt' => '2026-12-31', 'createdAt' => '2026-12-31'],
                    ],
                ], 200);
            }
            if ($request->method() === 'POST' && str_ends_with($request->url(), '/reviews/1/reply')) {
                $capturedReply = $request->data();

                return Http::response(['ok' => true, 'sellerReply' => $capturedReply['sellerReply']], 200);
            }

            return Http::response([], 404);
        });

        $this->withSession($auth['session'])
            ->actingAs($auth['user'])
            ->get(route('seller.reviews.index'))
            ->assertOk()
            ->assertSee('4.0 / 5.0')
            ->assertSee('Trong 2 đánh giá gần nhất')
            ->assertSee('Rất ngon')
            ->assertSee('Cảm ơn góp ý');

        $this->withSession($auth['session'])
            ->actingAs($auth['user'])
            ->get(route('seller.reviews.index', ['star' => 5]))
            ->assertOk()
            ->assertSee('Lan')
            ->assertDontSee('Minh');

        $token = session('seller_reviews_submit_token');
        $this->withSession(array_merge($auth['session'], ['seller_reviews_submit_token' => $token]))
            ->actingAs($auth['user'])
            ->post(route('seller.reviews.reply', ['reviewId' => '1']), [
                '_submit_token' => $token,
                'review_type' => 'ORDER',
                'seller_reply' => 'Cảm ơn bạn đã ủng hộ quán!',
            ])
            ->assertRedirect(route('seller.reviews.index'))
            ->assertSessionHas('status');

        $this->assertSame(['sellerReply' => 'Cảm ơn bạn đã ủng hộ quán!', 'reviewType' => 'ORDER'], $capturedReply);
    }

    public function test_seller_vouchers_reviews_wrong_role_422_double_submit_and_401(): void
    {
        $customer = ApiUser::fromApiProfile(['id' => '1', 'uid' => 'c1', 'role' => 'user']);
        $this->withSession(['api_id_token' => 't', 'api_user' => $customer->toSessionArray()])
            ->actingAs($customer)
            ->get(route('seller.promotions.index'))
            ->assertForbidden();

        $this->withSession(['api_id_token' => 't', 'api_user' => $customer->toSessionArray()])
            ->actingAs($customer)
            ->get(route('seller.reviews.index'))
            ->assertForbidden();

        $auth = $this->sellerSession();
        Http::fake([
            'http://api.foodhub.test/api/stores/mine/vouchers' => Http::sequence()
                ->push(['data' => []], 200)
                ->push(['error' => 'Mã voucher đã tồn tại'], 422),
        ]);

        $this->withSession($auth['session'])->actingAs($auth['user'])->get(route('seller.promotions.index'))->assertOk();
        $token = session('seller_promotions_submit_token');

        $this->withSession(array_merge($auth['session'], ['seller_promotions_submit_token' => $token]))
            ->actingAs($auth['user'])
            ->post(route('seller.promotions.store'), [
                '_submit_token' => $token,
                'code' => 'DUP',
                'title' => 'Trùng mã',
                'type' => 'fixed',
                'value' => 10000,
                'start_date' => '2026-12-31T10:00',
                'end_date' => '2027-01-01T10:00',
                'status' => 'active',
            ])
            ->assertSessionHasErrors('vouchers');

        // Double submit bị chặn
        $this->withSession($auth['session'])
            ->actingAs($auth['user'])
            ->post(route('seller.promotions.store'), [
                '_submit_token' => $token,
                'code' => 'DUP',
                'title' => 'Trùng mã',
                'type' => 'fixed',
                'value' => 10000,
                'start_date' => '2026-12-31T10:00',
                'end_date' => '2027-01-01T10:00',
                'status' => 'active',
            ])
            ->assertSessionHasErrors('vouchers');
    }

    public function test_seller_reviews_logs_out_on_401(): void
    {
        $auth = $this->sellerSession();
        Http::fake([
            'http://api.foodhub.test/api/stores/mine' => Http::response(['error' => 'Unauthorized'], 401),
        ]);

        $this->withSession($auth['session'])
            ->actingAs($auth['user'])
            ->get(route('seller.reviews.index'))
            ->assertRedirect(route('login'))
            ->assertSessionMissing('api_id_token');
    }
}
