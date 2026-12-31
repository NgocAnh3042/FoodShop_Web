<?php

namespace App\Http\Controllers\Seller;

use App\Exceptions\ShopApiException;
use App\Http\Controllers\Concerns\HandlesApiMutations;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Customer\HandlesApiAuthExpiry;
use App\Services\SellerVoucherReviewService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PromotionController extends Controller
{
    use HandlesApiAuthExpiry;
    use HandlesApiMutations;

    private const SUBMIT_TOKEN_KEY = 'seller_promotions_submit_token';

    public function index(Request $request, SellerVoucherReviewService $service): View|RedirectResponse
    {
        $data = $service->listVouchers();
        if ($data['unauthorized']) {
            return $this->handleApiUnauthorized($request, route('seller.promotions.index'));
        }

        $submitToken = $this->issueSubmitToken($request, self::SUBMIT_TOKEN_KEY);

        return view('seller.promotions.index', [
            'vouchers' => $data['vouchers'],
            'apiError' => $data['error'],
            'submitToken' => $submitToken,
        ]);
    }

    public function store(Request $request, SellerVoucherReviewService $service): RedirectResponse
    {
        if (! $this->consumeSubmitToken($request, self::SUBMIT_TOKEN_KEY)) {
            return redirect()
                ->route('seller.promotions.index')
                ->withErrors(['vouchers' => 'Yêu cầu đang được xử lý hoặc phiên bấm nút đã hết hạn. Vui lòng thử lại.']);
        }

        $validated = $request->validate([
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
        ], [
            'code.required' => 'Mã voucher không được để trống.',
            'title.required' => 'Tiêu đề voucher không được để trống.',
            'type.in' => 'Loại giảm giá chỉ nhận percentage, fixed hoặc free_shipping.',
            'value.gt' => 'Giá trị giảm phải lớn hơn 0.',
            'start_date.required' => 'Vui lòng chọn ngày bắt đầu.',
            'end_date.required' => 'Vui lòng chọn ngày kết thúc.',
            'end_date.after' => 'Ngày kết thúc phải sau ngày bắt đầu.',
        ]);

        if ($validated['type'] === 'percentage' && (float) $validated['value'] > 100) {
            return redirect()
                ->route('seller.promotions.index')
                ->withInput()
                ->withErrors(['value' => 'Phần trăm giảm giá tối đa là 100%.']);
        }

        try {
            $service->createVoucher($validated);
        } catch (ShopApiException $exception) {
            if ($exception->isUnauthorized()) {
                return $this->handleApiUnauthorized($request, route('seller.promotions.index'));
            }

            return redirect()
                ->route('seller.promotions.index')
                ->withInput()
                ->withErrors(['vouchers' => $this->friendlyApiError($exception, 'Không thể tạo voucher của quán.')]);
        }

        return redirect()
            ->route('seller.promotions.index')
            ->with('status', 'Đã tạo voucher riêng của quán thành công.');
    }

    public function updateStatus(Request $request, string $id, SellerVoucherReviewService $service): RedirectResponse
    {
        if (! $this->consumeSubmitToken($request, self::SUBMIT_TOKEN_KEY)) {
            return redirect()
                ->route('seller.promotions.index')
                ->withErrors(['vouchers' => 'Yêu cầu đang được xử lý hoặc phiên bấm nút đã hết hạn. Vui lòng thử lại.']);
        }

        $validated = $request->validate([
            'status' => ['required', 'in:active,inactive'],
        ]);

        try {
            $service->updateVoucherStatus($id, $validated['status']);
        } catch (ShopApiException $exception) {
            if ($exception->isUnauthorized()) {
                return $this->handleApiUnauthorized($request, route('seller.promotions.index'));
            }

            return redirect()
                ->route('seller.promotions.index')
                ->withErrors(['vouchers' => $this->friendlyApiError($exception, 'Không thể cập nhật trạng thái voucher.')]);
        }

        return redirect()
            ->route('seller.promotions.index')
            ->with('status', 'Đã cập nhật trạng thái voucher.');
    }

    public function destroy(Request $request, string $id, SellerVoucherReviewService $service): RedirectResponse
    {
        if (! $this->consumeSubmitToken($request, self::SUBMIT_TOKEN_KEY)) {
            return redirect()
                ->route('seller.promotions.index')
                ->withErrors(['vouchers' => 'Yêu cầu đang được xử lý hoặc phiên bấm nút đã hết hạn. Vui lòng thử lại.']);
        }

        try {
            $service->deleteVoucher($id);
        } catch (ShopApiException $exception) {
            if ($exception->isUnauthorized()) {
                return $this->handleApiUnauthorized($request, route('seller.promotions.index'));
            }

            return redirect()
                ->route('seller.promotions.index')
                ->withErrors(['vouchers' => $this->friendlyApiError($exception, 'Không thể xóa voucher.')]);
        }

        return redirect()
            ->route('seller.promotions.index')
            ->with('status', 'Đã xóa voucher thành công.');
    }
}
