<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\ShopApiException;
use App\Http\Controllers\Concerns\HandlesApiMutations;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Customer\HandlesApiAuthExpiry;
use App\Services\AdminManagementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PromotionController extends Controller
{
    use HandlesApiAuthExpiry;
    use HandlesApiMutations;

    private const SUBMIT_TOKEN_KEY = 'admin_promotions_submit_token';

    public function index(Request $request, AdminManagementService $adminService): View|RedirectResponse
    {
        $data = $adminService->getPromotionsData();
        if ($data['unauthorized']) {
            return $this->handleApiUnauthorized($request, route('admin.promotions.index'));
        }

        $submitToken = $this->issueSubmitToken($request, self::SUBMIT_TOKEN_KEY);

        return view('admin.promotions.index', [
            'promotions' => $data['promotions'],
            'stores' => $data['stores'],
            'apiError' => $data['error'],
            'submitToken' => $submitToken,
        ]);
    }

    public function store(Request $request, AdminManagementService $adminService): RedirectResponse
    {
        if (! $this->consumeSubmitToken($request, self::SUBMIT_TOKEN_KEY)) {
            return redirect()
                ->route('admin.promotions.index')
                ->withErrors(['promotions' => 'Yêu cầu đang được xử lý hoặc phiên bấm nút đã hết hạn. Vui lòng thử lại.']);
        }

        $validated = $request->validate([
            'store_id' => ['nullable', 'integer', 'min:1'],
            'code' => ['required', 'string', 'max:64'],
            'title' => ['required', 'string', 'max:180'],
            'description' => ['nullable', 'string', 'max:2000'],
            'type' => ['required', 'in:percentage,fixed,free_shipping'],
            'value' => ['required', 'numeric', 'gt:0'],
            'max_discount' => ['nullable', 'numeric', 'min:0'],
            'min_order_value' => ['nullable', 'numeric', 'min:0'],
            'usage_limit' => ['nullable', 'integer', 'min:0'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after:start_date'],
            'status' => ['required', 'in:active,inactive'],
            'image_url' => ['nullable', 'url', 'max:1500'],
        ], [
            'code.required' => 'Mã khuyến mãi không được để trống.',
            'title.required' => 'Tiêu đề khuyến mãi không được để trống.',
            'type.in' => 'Loại khuyến mãi chỉ nhận percentage, fixed hoặc free_shipping.',
            'value.gt' => 'Giá trị khuyến mãi phải lớn hơn 0.',
            'start_date.required' => 'Vui lòng chọn ngày bắt đầu.',
            'end_date.required' => 'Vui lòng chọn ngày kết thúc.',
            'end_date.after' => 'Ngày kết thúc phải sau ngày bắt đầu.',
        ]);

        if ($validated['type'] === 'percentage' && (float) $validated['value'] > 100) {
            return redirect()
                ->route('admin.promotions.index')
                ->withInput()
                ->withErrors(['value' => 'Phần trăm giảm giá tối đa là 100%.']);
        }

        try {
            $adminService->createPromotion($validated);
        } catch (ShopApiException $exception) {
            if ($exception->isUnauthorized()) {
                return $this->handleApiUnauthorized($request, route('admin.promotions.index'));
            }

            return redirect()
                ->route('admin.promotions.index')
                ->withInput()
                ->withErrors(['promotions' => $this->friendlyApiError($exception, 'Không thể tạo khuyến mãi.')]);
        }

        return redirect()
            ->route('admin.promotions.index')
            ->with('status', 'Đã tạo khuyến mãi thành công.');
    }

    public function updateStatus(Request $request, string $id, AdminManagementService $adminService): RedirectResponse
    {
        if (! $this->consumeSubmitToken($request, self::SUBMIT_TOKEN_KEY)) {
            return redirect()
                ->route('admin.promotions.index')
                ->withErrors(['promotions' => 'Yêu cầu đang được xử lý hoặc phiên bấm nút đã hết hạn. Vui lòng thử lại.']);
        }

        $validated = $request->validate([
            'status' => ['required', 'in:active,inactive'],
        ]);

        try {
            $adminService->updatePromotionStatus($id, $validated['status']);
        } catch (ShopApiException $exception) {
            if ($exception->isUnauthorized()) {
                return $this->handleApiUnauthorized($request, route('admin.promotions.index'));
            }

            return redirect()
                ->route('admin.promotions.index')
                ->withErrors(['promotions' => $this->friendlyApiError($exception, 'Không thể cập nhật trạng thái khuyến mãi.')]);
        }

        return redirect()
            ->route('admin.promotions.index')
            ->with('status', 'Đã cập nhật trạng thái khuyến mãi.');
    }

    public function destroy(Request $request, string $id, AdminManagementService $adminService): RedirectResponse
    {
        if (! $this->consumeSubmitToken($request, self::SUBMIT_TOKEN_KEY)) {
            return redirect()
                ->route('admin.promotions.index')
                ->withErrors(['promotions' => 'Yêu cầu đang được xử lý hoặc phiên bấm nút đã hết hạn. Vui lòng thử lại.']);
        }

        try {
            $adminService->deletePromotion($id);
        } catch (ShopApiException $exception) {
            if ($exception->isUnauthorized()) {
                return $this->handleApiUnauthorized($request, route('admin.promotions.index'));
            }

            return redirect()
                ->route('admin.promotions.index')
                ->withErrors(['promotions' => $this->friendlyApiError($exception, 'Không thể xóa khuyến mãi.')]);
        }

        return redirect()
            ->route('admin.promotions.index')
            ->with('status', 'Đã xóa khuyến mãi thành công.');
    }
}
