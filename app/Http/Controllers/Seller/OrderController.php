<?php

namespace App\Http\Controllers\Seller;

use App\Exceptions\ShopApiException;
use App\Http\Controllers\Concerns\HandlesApiMutations;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Customer\HandlesApiAuthExpiry;
use App\Services\SellerOrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OrderController extends Controller
{
    use HandlesApiAuthExpiry;
    use HandlesApiMutations;

    private const SUBMIT_TOKEN_KEY = 'seller_orders_submit_token';

    public function index(Request $request, SellerOrderService $orderService): View|RedirectResponse
    {
        $tab = (string) $request->query('tab', 'all');
        $allowedTabs = ['all', 'pending', 'processing', 'accepted', 'shipping', 'completed', 'cancelled'];
        if (! in_array($tab, $allowedTabs, true)) {
            $tab = 'all';
        }

        $listRes = $orderService->listOrders();
        if ($listRes['unauthorized']) {
            return $this->handleApiUnauthorized($request, route('seller.orders.index'));
        }

        $allOrders = $listRes['orders'];
        $counts = [
            'all' => count($allOrders),
            'pending' => 0,
            'processing' => 0,
            'accepted' => 0,
            'shipping' => 0,
            'completed' => 0,
            'cancelled' => 0,
        ];

        foreach ($allOrders as $order) {
            $st = mb_strtolower((string) ($order['status'] ?? ''));
            if (array_key_exists($st, $counts)) {
                $counts[$st]++;
            }
        }

        $filteredOrders = $tab === 'all'
            ? $allOrders
            : array_values(array_filter($allOrders, static fn (array $o): bool => mb_strtolower((string) ($o['status'] ?? '')) === $tab));

        $selectedOrder = null;
        $detailError = null;
        $selectedId = trim((string) $request->query('order_id', ''));
        if ($selectedId !== '') {
            $detailRes = $orderService->getOrder($selectedId);
            if ($detailRes['unauthorized']) {
                return $this->handleApiUnauthorized($request, route('seller.orders.index', ['tab' => $tab, 'order_id' => $selectedId]));
            }
            $selectedOrder = $detailRes['order'];
            $detailError = $detailRes['error'];
        } elseif ($filteredOrders !== []) {
            $firstId = (string) ($filteredOrders[0]['id'] ?? '');
            if ($firstId !== '') {
                $detailRes = $orderService->getOrder($firstId);
                if ($detailRes['unauthorized']) {
                    return $this->handleApiUnauthorized($request, route('seller.orders.index', ['tab' => $tab]));
                }
                $selectedOrder = $detailRes['order'] ?? $filteredOrders[0];
            }
        }

        $submitToken = $this->issueSubmitToken($request, self::SUBMIT_TOKEN_KEY);

        return view('seller.orders.index', [
            'orders' => $filteredOrders,
            'counts' => $counts,
            'activeTab' => $tab,
            'selectedOrder' => $selectedOrder,
            'apiError' => $listRes['error'] ?? $detailError,
            'submitToken' => $submitToken,
        ]);
    }

    public function poll(SellerOrderService $orderService): JsonResponse
    {
        $res = $orderService->listOrders(50);
        if ($res['unauthorized']) {
            return response()->json(['message' => 'Phiên đăng nhập đã hết hạn.'], 401);
        }

        $pendingCount = 0;
        $latestId = null;
        foreach ($res['orders'] as $order) {
            if ($latestId === null && isset($order['id'])) {
                $latestId = (string) $order['id'];
            }
            if (mb_strtolower((string) ($order['status'] ?? '')) === 'pending') {
                $pendingCount++;
            }
        }

        return response()->json([
            'ok' => true,
            'pendingCount' => $pendingCount,
            'totalCount' => count($res['orders']),
            'latestOrderId' => $latestId,
        ]);
    }

    public function updateStatus(Request $request, string $orderId, SellerOrderService $orderService): RedirectResponse
    {
        if (! $this->consumeSubmitToken($request, self::SUBMIT_TOKEN_KEY)) {
            return redirect()
                ->route('seller.orders.index', ['tab' => $request->input('tab', 'all'), 'order_id' => $orderId])
                ->withErrors(['order' => 'Yêu cầu đang được xử lý hoặc phiên bấm nút đã hết hạn. Vui lòng thử lại.']);
        }

        $validated = $request->validate([
            'status' => ['required', 'in:processing,accepted,cancelled'],
            'cancel_reason' => ['required_if:status,cancelled', 'nullable', 'string', 'max:255'],
        ], [
            'status.required' => 'Thiếu trạng thái cần chuyển.',
            'status.in' => 'Trạng thái không hợp lệ đối với cửa hàng.',
            'cancel_reason.required_if' => 'Vui lòng nhập lý do hủy đơn.',
        ]);

        $nextStatus = $validated['status'];

        try {
            $orderService->updateStatus($orderId, $nextStatus, $validated['cancel_reason'] ?? null);
        } catch (ShopApiException $exception) {
            if ($exception->isUnauthorized()) {
                return $this->handleApiUnauthorized($request, route('seller.orders.index'));
            }

            $msg = $exception->status === 409 && trim($exception->apiMessage) === ''
                ? 'Đơn hàng đã bị đổi trạng thái trước đó. Vui lòng tải lại danh sách.'
                : $this->friendlyApiError($exception, 'Không thể cập nhật trạng thái đơn hàng.');

            return redirect()
                ->route('seller.orders.index', ['tab' => $request->input('tab', 'all'), 'order_id' => $orderId])
                ->withErrors(['order' => $msg]);
        }

        $label = match ($nextStatus) {
            'processing' => "Đã nhận đơn #{$orderId} và chuyển sang đang chuẩn bị.",
            'accepted' => "Đơn #{$orderId} đã hoàn tất món và sẵn sàng giao.",
            'cancelled' => "Đã hủy đơn #{$orderId}.",
        };

        return redirect()
            ->route('seller.orders.index', ['tab' => $request->input('tab', 'all'), 'order_id' => $orderId])
            ->with('status', $label);
    }
}
