<?php

namespace App\Http\Controllers\Customer;

use App\Enums\UserRole;
use App\Exceptions\ShopApiException;
use App\Http\Controllers\Controller;
use App\Services\CartService;
use App\Services\CustomerOrderService;
use App\Services\PublicCatalogService;
use App\Services\ShopApiClient;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;
use Illuminate\View\View;

class CheckoutController extends Controller
{
    use HandlesApiAuthExpiry;

    public function index(
        Request $request,
        CartService $cartService,
        PublicCatalogService $catalog,
        CustomerOrderService $orderService,
        ShopApiClient $api
    ): View|RedirectResponse|Response {
        // Gọi song song addresses (cần token, không cache) cùng các dữ liệu catalog công khai chưa có cache
        $rawCart = $cartService->raw();
        $restaurantId = $rawCart['restaurantId'];
        $poolRequests = [
            'addresses' => [
                'path' => '/api/addresses',
                'query' => [],
                'withToken' => true,
            ],
        ];

        if (! $catalog->hasPromotionsCache()) {
            $poolRequests['promotions'] = [
                'path' => '/api/promotions',
                'query' => [],
                'withToken' => false,
            ];
        }

        if ($restaurantId !== null && ! empty($rawCart['items'])) {
            if (! $catalog->hasStoreCache($restaurantId)) {
                $poolRequests['store'] = [
                    'path' => '/api/stores/'.$restaurantId,
                    'query' => [],
                    'withToken' => false,
                ];
            }
            if (! $catalog->hasDishesCache($restaurantId)) {
                $poolRequests['store_dishes'] = [
                    'path' => '/api/dishes',
                    'query' => ['restaurantId' => $restaurantId, 'limit' => 200, 'offset' => 0],
                    'withToken' => false,
                ];
            }

            foreach ($rawCart['items'] as $line) {
                $dishId = trim((string) ($line['dishId'] ?? ''));
                $needsOptionDetail = ! empty($line['optionIds']) || (bool) ($line['hasOptions'] ?? false);
                if ($dishId !== '' && $needsOptionDetail && ! $catalog->hasDishCache($dishId)) {
                    $poolRequests['dish:'.$dishId] = [
                        'path' => '/api/dishes/'.$dishId,
                        'query' => [],
                        'withToken' => false,
                    ];
                }
            }
        }

        $poolResults = $api->getPool($poolRequests);

        // Nạp kết quả public hợp lệ từ pool vào cache để resolve() và view dùng ngay
        if (isset($poolResults['store']['ok']) && $poolResults['store']['ok'] && is_array($poolResults['store']['data'] ?? null)) {
            $catalog->cacheStoreFromRaw((string) $restaurantId, $poolResults['store']['data']);
        }
        if (isset($poolResults['store_dishes']['ok']) && $poolResults['store_dishes']['ok'] && is_array($poolResults['store_dishes']['data'] ?? null)) {
            $catalog->cacheDishesFromFirstPage((string) $restaurantId, $poolResults['store_dishes']['data'], [
                'restaurantId' => (string) $restaurantId,
            ]);
        }
        foreach ($poolResults as $key => $result) {
            if (str_starts_with((string) $key, 'dish:') && ($result['ok'] ?? false) && is_array($result['data'] ?? null)) {
                $dishId = substr((string) $key, 5);
                $catalog->cacheDishFromRaw($dishId, $result['data']);
            }
        }

        try {
            $cart = $cartService->resolve();
        } catch (ShopApiException $exception) {
            return response()->view('customer.api-unavailable', [
                'title' => 'Giỏ hàng & Thanh toán',
                'message' => $exception->apiMessage,
                'retryUrl' => url()->full(),
            ], 503);
        }

        $addresses = [];
        $addressesError = null;
        $addressRes = $poolResults['addresses'] ?? null;
        if (is_array($addressRes) && ($addressRes['ok'] ?? false)) {
            $addresses = $orderService->normalizeAddressList($addressRes['data'] ?? null);
        } else {
            $addrException = $addressRes['exception'] ?? null;
            if ($addrException instanceof ShopApiException) {
                if ($addrException->isUnauthorized()) {
                    return $this->handleApiUnauthorized($request);
                }
                $addressesError = $addrException->apiMessage;
            } else {
                try {
                    $addresses = $orderService->addresses();
                } catch (ShopApiException $exception) {
                    if ($exception->isUnauthorized()) {
                        return $this->handleApiUnauthorized($request);
                    }
                    $addressesError = $exception->apiMessage;
                }
            }
        }

        $vouchers = collect();
        $vouchersError = null;
        if ($catalog->hasPromotionsCache()) {
            $vouchers = $catalog->promotions();
        } elseif (isset($poolResults['promotions']['ok']) && $poolResults['promotions']['ok']) {
            $vouchers = $catalog->cachePromotionsFromRaw($poolResults['promotions']['data'] ?? null);
        } else {
            try {
                $vouchers = $catalog->promotions();
            } catch (ShopApiException $exception) {
                $vouchersError = $exception->apiMessage;
            }
        }

        $submitToken = Str::uuid()->toString();
        $request->session()->put('checkout_submit_token', $submitToken);

        $user = $request->user();
        $isCustomer = $user?->isRole(UserRole::Customer) ?? false;
        $defaultAddress = collect($addresses)->firstWhere('isDefault', true) ?? ($addresses[0] ?? null);

        return view('customer.cart.index', [
            'user' => $user,
            'isCustomer' => $isCustomer,
            'cart' => $cart,
            'addresses' => $addresses,
            'defaultAddress' => $defaultAddress,
            'addressesError' => $addressesError,
            'vouchers' => $vouchers,
            'vouchersError' => $vouchersError,
            'submitToken' => $submitToken,
        ]);
    }

    public function quote(
        Request $request,
        CartService $cartService,
        CustomerOrderService $orderService
    ): JsonResponse {
        $user = $request->user();
        if (! $user || ! $user->isRole(UserRole::Customer)) {
            return response()->json(['ok' => false, 'message' => 'Chỉ tài khoản khách hàng mới có thể báo giá đơn hàng.'], 403);
        }

        $validator = validator($request->all(), [
            'customer_lat' => ['nullable', 'numeric', 'between:-90,90'],
            'customer_lng' => ['nullable', 'numeric', 'between:-180,180'],
            'applied_promotion_id' => ['nullable', 'integer', 'min:1'],
            'payment_method' => ['nullable', 'string', 'in:cash,payos'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'ok' => false,
                'message' => 'Dữ liệu tọa độ hoặc voucher không hợp lệ.',
            ], 422);
        }

        $validated = $validator->validated();

        try {
            $cart = $cartService->resolve();
        } catch (ShopApiException $exception) {
            return response()->json(['ok' => false, 'message' => $exception->apiMessage], $exception->status);
        }

        if ($cart['items']->isEmpty()) {
            return response()->json(['ok' => false, 'message' => 'Giỏ hàng đang trống.'], 422);
        }

        if ($cart['invalidCount'] > 0 || $cart['storeClosed']) {
            return response()->json([
                'ok' => false,
                'message' => $cart['storeClosed']
                    ? 'Cửa hàng hiện đang đóng cửa.'
                    : 'Giỏ hàng có món hoặc tùy chọn không khả dụng.',
            ], 422);
        }

        $itemsPayload = $cart['validItems']->map(function (object $item): array {
            $row = [
                'dishId' => (int) $item->dish_id,
                'quantity' => (int) $item->quantity,
            ];
            if (! empty($item->option_ids)) {
                $row['optionIds'] = array_map('intval', $item->option_ids);
            }

            return $row;
        })->values()->all();

        $hasLat = isset($validated['customer_lat']) && $validated['customer_lat'] !== '';
        $hasLng = isset($validated['customer_lng']) && $validated['customer_lng'] !== '';

        $payload = [
            'restaurantId' => (int) $cart['restaurantId'],
            'items' => $itemsPayload,
            'customerLat' => $hasLat ? (float) $validated['customer_lat'] : null,
            'customerLng' => $hasLng ? (float) $validated['customer_lng'] : null,
            'paymentMethod' => $validated['payment_method'] ?? 'cash',
            'appliedPromotionId' => isset($validated['applied_promotion_id']) && $validated['applied_promotion_id'] !== ''
                ? (int) $validated['applied_promotion_id']
                : null,
        ];

        try {
            $quote = $orderService->quoteOrder($payload);
        } catch (ShopApiException $exception) {
            return response()->json([
                'ok' => false,
                'message' => $exception->apiMessage,
            ], $exception->status >= 400 ? $exception->status : 503);
        }

        return response()->json([
            'ok' => true,
            'subtotal' => $quote['subtotal'],
            'shippingFee' => $quote['shippingFee'],
            'serviceFee' => $quote['serviceFee'],
            'discountAmount' => $quote['discountAmount'],
            'totalPrice' => $quote['totalPrice'],
            'hasCoordinates' => $hasLat && $hasLng,
        ]);
    }

    public function store(
        Request $request,
        CartService $cartService,
        CustomerOrderService $orderService
    ): RedirectResponse|JsonResponse {
        $user = $request->user();
        if (! $user || ! $user->isRole(UserRole::Customer)) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Chỉ tài khoản khách hàng mới có thể đặt đơn hàng.'], 403);
            }
            abort(403, 'Chỉ tài khoản khách hàng mới có thể đặt đơn hàng.');
        }

        // Token một lần chống đặt trùng khi người dùng bấm đúp hoặc gửi lại form
        $expectedToken = $request->session()->pull('checkout_submit_token');
        $providedToken = (string) $request->input('_submit_token', '');
        if (! is_string($expectedToken) || $expectedToken === '' || ! hash_equals($expectedToken, $providedToken)) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Yêu cầu đặt đơn đã được gửi trước đó. Vui lòng kiểm tra lịch sử đơn hàng.',
                ], 409);
            }

            return redirect()->route('account.orders')->withErrors([
                'order' => 'Yêu cầu đặt đơn đã được xử lý hoặc phiên xác nhận đã hết hạn. Vui lòng kiểm tra đơn của bạn.',
            ]);
        }

        $validator = validator($request->all(), [
            'customer_name' => ['required', 'string', 'max:160'],
            'customer_phone' => ['required', 'string', 'max:32'],
            'customer_address' => ['required', 'string', 'max:600'],
            'customer_lat' => ['nullable', 'numeric', 'between:-90,90'],
            'customer_lng' => ['nullable', 'numeric', 'between:-180,180'],
            'note' => ['nullable', 'string', 'max:1000'],
            'payment_method' => ['required', 'in:cash,payos'],
            'applied_promotion_id' => ['nullable', 'integer', 'min:1'],
        ], [
            'customer_name.required' => 'Vui lòng nhập tên người nhận.',
            'customer_phone.required' => 'Vui lòng nhập số điện thoại nhận hàng.',
            'customer_address.required' => 'Vui lòng nhập địa chỉ giao hàng.',
            'payment_method.in' => 'Phương thức thanh toán không hợp lệ (chỉ hỗ trợ COD hoặc PayOS).',
        ]);

        if ($validator->fails()) {
            $request->session()->put('checkout_submit_token', Str::uuid()->toString());

            if ($request->expectsJson()) {
                return response()->json(['errors' => $validator->errors()], 422);
            }

            return back()->withInput()->withErrors($validator);
        }

        $validated = $validator->validated();

        try {
            $cart = $cartService->resolve();
        } catch (ShopApiException $exception) {
            $request->session()->put('checkout_submit_token', Str::uuid()->toString());

            return back()->withInput()->withErrors(['checkout' => $exception->apiMessage]);
        }

        if ($cart['items']->isEmpty()) {
            return redirect()->route('cart')->withErrors(['checkout' => 'Giỏ hàng của bạn đang trống.']);
        }

        if ($cart['invalidCount'] > 0 || $cart['storeClosed']) {
            $request->session()->put('checkout_submit_token', Str::uuid()->toString());
            $msg = $cart['storeClosed']
                ? 'Cửa hàng hiện đang tạm đóng cửa, chưa thể đặt đơn lúc này.'
                : 'Giỏ hàng có món hoặc tùy chọn không còn khả dụng. Vui lòng xóa món lỗi trước khi đặt.';

            return redirect()->route('cart')->withErrors(['checkout' => $msg]);
        }

        $itemsPayload = $cart['validItems']->map(function (object $item): array {
            $row = [
                'dishId' => (int) $item->dish_id,
                'quantity' => (int) $item->quantity,
            ];
            if (! empty($item->option_ids)) {
                $row['optionIds'] = array_map('intval', $item->option_ids);
            }

            return $row;
        })->values()->all();

        $combinedNote = trim((string) ($validated['note'] ?? ''));
        $itemNotes = $cart['validItems']
            ->filter(fn (object $item) => trim((string) $item->note) !== '')
            ->map(fn (object $item) => $item->name.': '.trim((string) $item->note))
            ->values()
            ->all();
        if ($itemNotes !== []) {
            $notesText = implode('; ', $itemNotes);
            $combinedNote = $combinedNote !== '' ? $combinedNote.' | '.$notesText : $notesText;
        }

        $payload = [
            'restaurantId' => (int) $cart['restaurantId'],
            'items' => $itemsPayload,
            'customerName' => trim((string) $validated['customer_name']),
            'customerPhone' => trim((string) $validated['customer_phone']),
            'customerAddress' => trim((string) $validated['customer_address']),
            'customerLat' => isset($validated['customer_lat']) && $validated['customer_lat'] !== ''
                ? (float) $validated['customer_lat']
                : null,
            'customerLng' => isset($validated['customer_lng']) && $validated['customer_lng'] !== ''
                ? (float) $validated['customer_lng']
                : null,
            'note' => $combinedNote !== '' ? mb_substr($combinedNote, 0, 1000) : null,
            'paymentMethod' => $validated['payment_method'],
            'appliedPromotionId' => isset($validated['applied_promotion_id']) && $validated['applied_promotion_id'] !== ''
                ? (int) $validated['applied_promotion_id']
                : null,
        ];

        try {
            $created = $orderService->createOrder($payload);
        } catch (ShopApiException $exception) {
            if ($exception->isUnauthorized()) {
                if ($request->expectsJson()) {
                    return response()->json(['message' => $exception->apiMessage], 401);
                }

                return $this->handleApiUnauthorized($request, route('cart'));
            }

            $request->session()->put('checkout_submit_token', Str::uuid()->toString());

            if ($request->expectsJson()) {
                return response()->json(['message' => $exception->apiMessage], $exception->status);
            }

            return back()->withInput()->withErrors(['checkout' => $exception->apiMessage]);
        }

        $orderId = (string) ($created['id'] ?? '');
        // Chỉ xóa giỏ sau khi POST /api/orders đã tạo đơn thành công
        $cartService->clear();

        if ($validated['payment_method'] === 'payos' && $orderId !== '') {
            $request->session()->put('last_payos_order_id', $orderId);

            try {
                $link = $orderService->createPayosLink($orderId);
                $checkoutUrl = $link['checkoutUrl'] ?? '';

                if ($this->isValidCheckoutUrl($checkoutUrl)) {
                    if ($request->expectsJson()) {
                        return response()->json([
                            'ok' => true,
                            'id' => $orderId,
                            'checkoutUrl' => $checkoutUrl,
                            'redirect' => $checkoutUrl,
                        ], 201);
                    }

                    return redirect()->away($checkoutUrl);
                }

                $linkError = 'Không nhận được liên kết thanh toán hợp lệ từ PayOS.';
            } catch (ShopApiException $exception) {
                if ($exception->isUnauthorized()) {
                    if ($request->expectsJson()) {
                        return response()->json(['message' => $exception->apiMessage], 401);
                    }

                    return $this->handleApiUnauthorized($request, route('account.orders.show', $orderId));
                }

                $linkError = $exception->apiMessage;
            }

            if ($request->expectsJson()) {
                return response()->json([
                    'ok' => true,
                    'id' => $orderId,
                    'warning' => 'Đơn hàng đã được tạo nhưng chưa tạo được liên kết PayOS: '.$linkError,
                    'redirect' => route('account.orders.show', $orderId),
                ], 201);
            }

            return redirect()->route('account.orders.show', $orderId)
                ->with('warning', 'Đơn hàng #'.$orderId.' đã được tạo nhưng chưa mở được trang PayOS ('.$linkError.'). Bạn có thể bấm "Thanh toán lại" bên dưới.');
        }

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'id' => $orderId,
                'redirect' => $orderId !== '' ? route('account.orders.show', $orderId) : route('account.orders'),
            ], 201);
        }

        if ($orderId !== '') {
            return redirect()->route('account.orders.show', $orderId)
                ->with('status', 'Đặt đơn hàng thành công!');
        }

        return redirect()->route('account.orders')
            ->with('status', 'Đặt đơn hàng thành công!');
    }

    private function isValidCheckoutUrl(string $url): bool
    {
        if ($url === '') {
            return false;
        }

        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));

        return in_array($scheme, ['http', 'https'], true);
    }
}
