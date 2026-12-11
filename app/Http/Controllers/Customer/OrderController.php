<?php

namespace App\Http\Controllers\Customer;

use App\Enums\UserRole;
use App\Exceptions\ShopApiException;
use App\Http\Controllers\Controller;
use App\Services\CustomerOrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class OrderController extends Controller
{
    use HandlesApiAuthExpiry;

    public function index(Request $request, CustomerOrderService $orderService): View|RedirectResponse
    {
        $tab = (string) $request->query('status', 'all');
        if (! in_array($tab, ['all', 'active', 'completed', 'cancelled'], true)) {
            $tab = 'all';
        }

        $orders = [];
        $apiError = null;

        try {
            $orders = $orderService->orders(50, 0);
        } catch (ShopApiException $exception) {
            if ($exception->isUnauthorized()) {
                return $this->handleApiUnauthorized($request);
            }

            $apiError = $exception->apiMessage;
        }

        $counts = [
            'all' => count($orders),
            'active' => count(array_filter($orders, fn (array $o) => $o['statusGroup'] === 'active')),
            'completed' => count(array_filter($orders, fn (array $o) => $o['statusGroup'] === 'completed')),
            'cancelled' => count(array_filter($orders, fn (array $o) => $o['statusGroup'] === 'cancelled')),
        ];

        $filteredOrders = $tab === 'all'
            ? $orders
            : array_values(array_filter($orders, fn (array $o) => $o['statusGroup'] === $tab));

        return view('customer.orders.index', [
            'user' => $request->user(),
            'orders' => $filteredOrders,
            'counts' => $counts,
            'activeTab' => $tab,
            'apiError' => $apiError,
        ]);
    }

    public function show(Request $request, string $id, CustomerOrderService $orderService): View|RedirectResponse|Response
    {
        if (! ctype_digit($id)) {
            abort(404);
        }

        try {
            $bundle = $orderService->orderWithPayment($id);
        } catch (ShopApiException $exception) {
            if ($exception->isUnauthorized()) {
                return $this->handleApiUnauthorized($request);
            }

            return response()->view('customer.api-unavailable', [
                'title' => 'Chi tiết đơn hàng',
                'message' => $exception->apiMessage,
                'retryUrl' => url()->full(),
            ], 503);
        }

        $order = $bundle['order'];
        if ($order === null) {
            abort(404);
        }

        if ($bundle['paymentUnauthorized']) {
            return $this->handleApiUnauthorized($request);
        }

        $payment = $bundle['payment'];
        $paymentError = $bundle['paymentError'];

        $user = $request->user();
        $isCustomer = $user?->isRole(UserRole::Customer) ?? false;
        $canCancel = $isCustomer && $order['canCancel'];
        $canRetryPayos = $isCustomer && $order['canRetryPayos'];

        return view('customer.orders.show', [
            'user' => $user,
            'order' => $order,
            'payment' => $payment,
            'paymentError' => $paymentError,
            'canCancel' => $canCancel,
            'canRetryPayos' => $canRetryPayos,
        ]);
    }

    public function cancel(Request $request, string $id, CustomerOrderService $orderService): RedirectResponse
    {
        if (! ctype_digit($id)) {
            abort(404);
        }

        $user = $request->user();
        if (! $user || ! $user->isRole(UserRole::Customer)) {
            abort(403, 'Chỉ tài khoản khách hàng mới có thể hủy đơn hàng.');
        }

        $validated = $request->validate([
            'cancel_reason' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $orderService->cancelOrder($id, (string) ($validated['cancel_reason'] ?? ''));
        } catch (ShopApiException $exception) {
            if ($exception->isUnauthorized()) {
                return $this->handleApiUnauthorized($request, route('account.orders.show', $id));
            }

            return back()->withInput()->withErrors(['order' => $exception->apiMessage]);
        }

        return redirect()->route('account.orders.show', $id)
            ->with('status', 'Đã hủy đơn hàng thành công.');
    }
}
