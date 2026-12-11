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

class PaymentController extends Controller
{
    use HandlesApiAuthExpiry;

    /**
     * Tạo lại liên kết thanh toán PayOS cho đơn hàng đã tạo nhưng chưa thanh toán.
     */
    public function retry(Request $request, string $id, CustomerOrderService $orderService): RedirectResponse
    {
        if (! ctype_digit($id)) {
            abort(404);
        }

        $user = $request->user();
        if (! $user || ! $user->isRole(UserRole::Customer)) {
            abort(403, 'Chỉ tài khoản khách hàng mới có thể thanh toán đơn hàng.');
        }

        try {
            $link = $orderService->createPayosLink($id);
        } catch (ShopApiException $exception) {
            if ($exception->isUnauthorized()) {
                return $this->handleApiUnauthorized($request, route('account.orders.show', $id));
            }

            return redirect()->route('account.orders.show', $id)
                ->withErrors(['payment' => $exception->apiMessage]);
        }

        $checkoutUrl = (string) ($link['checkoutUrl'] ?? '');
        $scheme = strtolower((string) parse_url($checkoutUrl, PHP_URL_SCHEME));
        if ($checkoutUrl === '' || ! in_array($scheme, ['http', 'https'], true)) {
            return redirect()->route('account.orders.show', $id)
                ->withErrors(['payment' => 'Không nhận được liên kết thanh toán hợp lệ từ PayOS.']);
        }

        $request->session()->put('last_payos_order_id', $id);

        return redirect()->away($checkoutUrl);
    }

    /**
     * Trang PayOS chuyển về khi hoàn tất thao tác trên cổng thanh toán.
     */
    public function handleReturn(Request $request, CustomerOrderService $orderService): View|RedirectResponse|Response
    {
        return $this->renderResult($request, $orderService, 'return');
    }

    /**
     * Trang PayOS chuyển về khi người dùng bấm hủy trên cổng thanh toán.
     */
    public function handleCancel(Request $request, CustomerOrderService $orderService): View|RedirectResponse|Response
    {
        return $this->renderResult($request, $orderService, 'cancel');
    }

    /**
     * Luôn gọi GET /api/orders/{id} lấy trạng thái thật từ backend, tuyệt đối không tin tham số URL.
     */
    private function renderResult(Request $request, CustomerOrderService $orderService, string $source): View|RedirectResponse|Response
    {
        $payments = [];
        $paymentsLoaded = false;

        $orderId = $this->resolveOrderId($request, $orderService, $payments, $paymentsLoaded);
        if ($orderId === 'UNAUTHORIZED') {
            return $this->handleApiUnauthorized($request);
        }

        if ($orderId === null) {
            return view('customer.payment.result', [
                'source' => $source,
                'state' => 'missing',
                'order' => null,
                'payment' => null,
                'canRetryPayos' => false,
                'shouldAutoReload' => false,
            ]);
        }

        try {
            $order = $orderService->order($orderId);
        } catch (ShopApiException $exception) {
            if ($exception->isUnauthorized()) {
                return $this->handleApiUnauthorized($request);
            }

            return response()->view('customer.api-unavailable', [
                'title' => 'Trạng thái thanh toán',
                'message' => $exception->apiMessage,
                'retryUrl' => url()->full(),
            ], 503);
        }

        if ($order === null) {
            abort(404);
        }

        if (! $paymentsLoaded) {
            try {
                $payments = $orderService->payments();
                $paymentsLoaded = true;
            } catch (ShopApiException $exception) {
                if ($exception->isUnauthorized()) {
                    return $this->handleApiUnauthorized($request);
                }
            }
        }

        $payment = null;
        foreach ($payments as $row) {
            if (($row['orderId'] ?? '') === $order['id']) {
                $payment = $row;
                break;
            }
        }

        $state = 'pending';
        if ($order['isPaid']) {
            $state = 'paid';
            $request->session()->forget('last_payos_order_id');
        } elseif ($order['status'] === 'CANCELLED') {
            $state = 'cancelled';
            $request->session()->forget('last_payos_order_id');
        }

        $user = $request->user();
        $canRetryPayos = ($user?->isRole(UserRole::Customer) ?? false) && $order['canRetryPayos'];
        $shouldAutoReload = $source === 'return' && $state === 'pending' && $order['paymentMethod'] === 'PAYOS';

        return view('customer.payment.result', [
            'source' => $source,
            'state' => $state,
            'order' => $order,
            'payment' => $payment,
            'canRetryPayos' => $canRetryPayos,
            'shouldAutoReload' => $shouldAutoReload,
        ]);
    }

    private function resolveOrderId(
        Request $request,
        CustomerOrderService $orderService,
        array &$payments,
        bool &$paymentsLoaded
    ): ?string {
        $rawOrderId = trim((string) $request->query('orderId', ''));
        if ($rawOrderId !== '' && ctype_digit($rawOrderId)) {
            return $rawOrderId;
        }

        // Nếu PayOS không giữ tham số orderId thì đối chiếu qua paymentLinkId (query id)
        $linkId = trim((string) $request->query('id', ''));
        if ($linkId !== '') {
            try {
                $payments = $orderService->payments();
                $paymentsLoaded = true;
                foreach ($payments as $row) {
                    if (($row['paymentLinkId'] ?? '') === $linkId && ! empty($row['orderId'])) {
                        return (string) $row['orderId'];
                    }
                }
            } catch (ShopApiException $exception) {
                if ($exception->isUnauthorized()) {
                    return 'UNAUTHORIZED';
                }
            }
        }

        $sessionOrderId = trim((string) $request->session()->get('last_payos_order_id', ''));

        return ($sessionOrderId !== '' && ctype_digit($sessionOrderId)) ? $sessionOrderId : null;
    }
}
