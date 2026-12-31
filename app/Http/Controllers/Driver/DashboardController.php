<?php

namespace App\Http\Controllers\Driver;

use App\Auth\ApiUser;
use App\Exceptions\ShopApiException;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Customer\HandlesApiAuthExpiry;
use App\Services\DriverOrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\View\View;

class DashboardController extends Controller
{
    use HandlesApiAuthExpiry;

    public function index(Request $request, DriverOrderService $driverService): View|RedirectResponse
    {
        $tab = (string) $request->query('tab', 'available');
        if (! in_array($tab, ['available', 'active', 'history'], true)) {
            $tab = 'available';
        }

        $data = $driverService->dashboardData();
        if ($data['unauthorized']) {
            return $this->handleApiUnauthorized($request, route('driver.dashboard'));
        }

        $submitToken = Str::uuid()->toString();
        $request->session()->put('driver_submit_token', $submitToken);

        return view('driver.dashboard', [
            'user' => $request->user(),
            'driver' => $data['driver'],
            'availableOrders' => $data['availableOrders'],
            'activeOrders' => $data['activeOrders'],
            'historyOrders' => $data['historyOrders'],
            'activeTab' => $tab,
            'apiError' => $data['error'],
            'submitToken' => $submitToken,
        ]);
    }

    public function availableOrders(Request $request, DriverOrderService $driverService): JsonResponse
    {
        try {
            $orders = $driverService->availableOrders();
        } catch (ShopApiException $exception) {
            if ($exception->isUnauthorized()) {
                return response()->json(['message' => 'Phiên đăng nhập đã hết hạn.'], 401);
            }

            return response()->json(['message' => $exception->apiMessage], $exception->status >= 400 ? $exception->status : 500);
        }

        return response()->json([
            'ok' => true,
            'count' => count($orders),
            'orders' => $orders,
        ]);
    }

    public function toggleAvailability(Request $request, DriverOrderService $driverService): RedirectResponse
    {
        $validated = $request->validate([
            'is_available' => ['required', 'boolean'],
        ]);

        $nextState = (bool) $validated['is_available'];

        try {
            $driverService->toggleAvailability($nextState);
        } catch (ShopApiException $exception) {
            if ($exception->isUnauthorized()) {
                return $this->handleApiUnauthorized($request, route('driver.dashboard'));
            }

            return back()->withErrors([
                'driver' => $this->friendlyActionError($exception, 'Không thể cập nhật trạng thái nhận đơn.'),
            ]);
        }

        $user = $request->user();
        if ($user instanceof ApiUser) {
            $user->is_available = $nextState;
            $request->session()->put('api_user', $user->toSessionArray());
            Auth::guard('web')->setUser($user);
        }

        return redirect()
            ->route('driver.dashboard', ['tab' => $request->input('tab', 'available')])
            ->with('status', $nextState ? 'Đã bật trạng thái sẵn sàng nhận đơn.' : 'Đã tạm tắt nhận đơn.');
    }

    public function accept(Request $request, string $orderId, DriverOrderService $driverService): RedirectResponse
    {
        if (! $this->consumeSubmitToken($request)) {
            return redirect()
                ->route('driver.dashboard', ['tab' => 'available'])
                ->withErrors(['driver' => 'Yêu cầu đang được xử lý hoặc phiên bấm nút đã hết hạn. Vui lòng thử lại.']);
        }

        try {
            $driverService->acceptOrder($orderId);
        } catch (ShopApiException $exception) {
            if ($exception->isUnauthorized()) {
                return $this->handleApiUnauthorized($request, route('driver.dashboard'));
            }

            return redirect()
                ->route('driver.dashboard', ['tab' => 'available'])
                ->withErrors(['driver' => $this->friendlyAcceptError($exception)]);
        }

        return redirect()
            ->route('driver.dashboard', ['tab' => 'active'])
            ->with('status', "Đã nhận đơn #{$orderId} thành công.");
    }

    public function updateStatus(Request $request, string $orderId, DriverOrderService $driverService): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:shipping,completed'],
        ]);

        if (! $this->consumeSubmitToken($request)) {
            return redirect()
                ->route('driver.dashboard', ['tab' => 'active'])
                ->withErrors(['driver' => 'Yêu cầu đang được xử lý hoặc phiên bấm nút đã hết hạn. Vui lòng thử lại.']);
        }

        $nextStatus = $validated['status'];

        try {
            $driverService->updateOrderStatus($orderId, $nextStatus);
        } catch (ShopApiException $exception) {
            if ($exception->isUnauthorized()) {
                return $this->handleApiUnauthorized($request, route('driver.dashboard', ['tab' => 'active']));
            }

            return redirect()
                ->route('driver.dashboard', ['tab' => 'active'])
                ->withErrors(['driver' => $this->friendlyActionError($exception, 'Không thể cập nhật trạng thái đơn hàng.')]);
        }

        if ($nextStatus === 'completed') {
            return redirect()
                ->route('driver.dashboard', ['tab' => 'history'])
                ->with('status', "Đã hoàn tất giao đơn #{$orderId}.");
        }

        return redirect()
            ->route('driver.dashboard', ['tab' => 'active'])
            ->with('status', "Đã bắt đầu giao đơn #{$orderId}.");
    }

    private function consumeSubmitToken(Request $request): bool
    {
        $expected = $request->session()->pull('driver_submit_token');
        $provided = (string) $request->input('_submit_token', '');

        if (! is_string($expected) || $expected === '' || $provided === '' || ! hash_equals($expected, $provided)) {
            $request->session()->put('driver_submit_token', Str::uuid()->toString());

            return false;
        }

        $request->session()->put('driver_submit_token', Str::uuid()->toString());

        return true;
    }

    private function friendlyAcceptError(ShopApiException $exception): string
    {
        if ($exception->status === 409) {
            return 'Đơn đã có tài xế khác nhận.';
        }

        if ($exception->isForbidden()) {
            return 'Bạn đang tắt nhận đơn hoặc không có quyền nhận đơn này.';
        }

        if ($exception->isUnprocessable()) {
            return $exception->apiMessage !== '' ? $exception->apiMessage : 'Đơn hàng hiện không thể nhận.';
        }

        return $exception->apiMessage !== '' ? $exception->apiMessage : 'Không thể nhận đơn hàng.';
    }

    private function friendlyActionError(ShopApiException $exception, string $fallback): string
    {
        if ($exception->status === 409) {
            return $exception->apiMessage !== '' ? $exception->apiMessage : 'Trạng thái đơn hàng đã thay đổi, vui lòng làm mới trang.';
        }

        if ($exception->isForbidden()) {
            return $exception->apiMessage !== '' ? $exception->apiMessage : 'Bạn không có quyền thực hiện thao tác này.';
        }

        if ($exception->isUnprocessable()) {
            return $exception->apiMessage !== '' ? $exception->apiMessage : 'Dữ liệu cập nhật không hợp lệ.';
        }

        return $exception->apiMessage !== '' ? $exception->apiMessage : $fallback;
    }
}
