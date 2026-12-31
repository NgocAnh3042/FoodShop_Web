<?php

namespace App\Http\Controllers\Seller;

use App\Exceptions\ShopApiException;
use App\Http\Controllers\Concerns\HandlesApiMutations;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Customer\HandlesApiAuthExpiry;
use App\Services\SellerStoreService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ShopController extends Controller
{
    use HandlesApiAuthExpiry;
    use HandlesApiMutations;

    private const SUBMIT_TOKEN_KEY = 'seller_shop_submit_token';

    public function edit(Request $request, SellerStoreService $storeService): View|RedirectResponse
    {
        $data = $storeService->getStoreAndHours();
        if ($data['unauthorized']) {
            return $this->handleApiUnauthorized($request, route('seller.shop.edit'));
        }

        $submitToken = $this->issueSubmitToken($request, self::SUBMIT_TOKEN_KEY);

        return view('seller.shop.edit', [
            'store' => $data['store'],
            'weeklyHours' => $data['hours'],
            'apiError' => $data['error'],
            'submitToken' => $submitToken,
        ]);
    }

    public function update(Request $request, SellerStoreService $storeService): RedirectResponse
    {
        if (! $this->consumeSubmitToken($request, self::SUBMIT_TOKEN_KEY)) {
            return redirect()
                ->route('seller.shop.edit')
                ->withErrors(['shop' => 'Yêu cầu đang được xử lý hoặc phiên bấm nút đã hết hạn. Vui lòng thử lại.']);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:180'],
            'address' => ['nullable', 'string', 'max:500'],
            'phone' => ['nullable', 'string', 'max:32'],
            'description' => ['nullable', 'string', 'max:2000'],
            'open_time' => ['nullable', 'date_format:H:i'],
            'close_time' => ['nullable', 'date_format:H:i'],
            'avg_prep_minutes' => ['nullable', 'integer', 'min:5', 'max:180'],
            'cover_image' => ['nullable', 'url', 'max:1024'],
            'avatar_url' => ['nullable', 'url', 'max:1024'],
            'is_open' => ['nullable', 'boolean'],
        ], [
            'name.required' => 'Tên cửa hàng không được để trống.',
            'name.max' => 'Tên cửa hàng tối đa 180 ký tự.',
            'open_time.date_format' => 'Giờ mở cửa mặc định phải theo định dạng HH:mm.',
            'close_time.date_format' => 'Giờ đóng cửa mặc định phải theo định dạng HH:mm.',
            'avg_prep_minutes.integer' => 'Thời gian chuẩn bị phải là số nguyên.',
            'avg_prep_minutes.min' => 'Thời gian chuẩn bị tối thiểu 5 phút.',
            'avg_prep_minutes.max' => 'Thời gian chuẩn bị tối đa 180 phút.',
            'cover_image.url' => 'URL ảnh bìa không hợp lệ.',
            'avatar_url.url' => 'URL ảnh đại diện không hợp lệ.',
        ]);

        $validated['is_open'] = $request->boolean('is_open');

        try {
            $storeService->updateStore($validated);
        } catch (ShopApiException $exception) {
            if ($exception->isUnauthorized()) {
                return $this->handleApiUnauthorized($request, route('seller.shop.edit'));
            }

            return redirect()
                ->route('seller.shop.edit')
                ->withInput()
                ->withErrors(['shop' => $this->friendlyApiError($exception, 'Không thể cập nhật thông tin cửa hàng.')]);
        }

        return redirect()
            ->route('seller.shop.edit')
            ->with('status', 'Đã lưu thông tin cửa hàng thành công.');
    }

    public function updateHours(Request $request, SellerStoreService $storeService): RedirectResponse
    {
        if (! $this->consumeSubmitToken($request, self::SUBMIT_TOKEN_KEY)) {
            return redirect()
                ->route('seller.shop.edit')
                ->withErrors(['hours' => 'Yêu cầu đang được xử lý hoặc phiên bấm nút đã hết hạn. Vui lòng thử lại.']);
        }

        $validated = $request->validate([
            'avg_prep_minutes' => ['nullable', 'integer', 'min:5', 'max:180'],
            'weekly_hours' => ['required', 'array', 'min:1', 'max:7'],
            'weekly_hours.*.weekday' => ['required', 'integer', 'min:0', 'max:6'],
            'weekly_hours.*.open_time' => ['required', 'date_format:H:i'],
            'weekly_hours.*.close_time' => ['required', 'date_format:H:i'],
            'weekly_hours.*.is_closed' => ['nullable', 'boolean'],
            'weekly_hours.*.break_start' => ['nullable', 'date_format:H:i'],
            'weekly_hours.*.break_end' => ['nullable', 'date_format:H:i'],
        ], [
            'weekly_hours.required' => 'Vui lòng cung cấp lịch mở cửa hàng tuần.',
            'weekly_hours.*.open_time.date_format' => 'Giờ mở cửa phải theo định dạng HH:mm.',
            'weekly_hours.*.close_time.date_format' => 'Giờ đóng cửa phải theo định dạng HH:mm.',
            'weekly_hours.*.break_start.date_format' => 'Giờ bắt đầu nghỉ phải theo định dạng HH:mm.',
            'weekly_hours.*.break_end.date_format' => 'Giờ kết thúc nghỉ phải theo định dạng HH:mm.',
        ]);

        $weeklyPayload = [];
        foreach ($validated['weekly_hours'] as $day) {
            $item = [
                'weekday' => (int) $day['weekday'],
                'openTime' => $day['open_time'],
                'closeTime' => $day['close_time'],
                'isClosed' => ! empty($day['is_closed']),
            ];
            if (! empty($day['break_start'])) {
                $item['breakStart'] = $day['break_start'];
            }
            if (! empty($day['break_end'])) {
                $item['breakEnd'] = $day['break_end'];
            }
            $weeklyPayload[] = $item;
        }

        $avgPrep = isset($validated['avg_prep_minutes']) ? (int) $validated['avg_prep_minutes'] : null;

        try {
            $storeService->updateHours($weeklyPayload, $avgPrep);
        } catch (ShopApiException $exception) {
            if ($exception->isUnauthorized()) {
                return $this->handleApiUnauthorized($request, route('seller.shop.edit'));
            }

            return redirect()
                ->route('seller.shop.edit')
                ->withInput()
                ->withErrors(['hours' => $this->friendlyApiError($exception, 'Không thể cập nhật giờ mở cửa.')]);
        }

        return redirect()
            ->route('seller.shop.edit')
            ->with('status', 'Đã cập nhật lịch mở cửa hàng tuần.');
    }

    public function pause(Request $request, SellerStoreService $storeService): RedirectResponse
    {
        if (! $this->consumeSubmitToken($request, self::SUBMIT_TOKEN_KEY)) {
            return redirect()
                ->route('seller.shop.edit')
                ->withErrors(['pause' => 'Yêu cầu đang được xử lý hoặc phiên bấm nút đã hết hạn. Vui lòng thử lại.']);
        }

        $validated = $request->validate([
            'preset' => ['required', 'in:15m,30m,60m,end_of_day,resume'],
            'reason' => ['nullable', 'string', 'max:255'],
        ], [
            'preset.required' => 'Vui lòng chọn thời gian tạm nghỉ.',
            'preset.in' => 'Lựa chọn tạm nghỉ không hợp lệ.',
        ]);

        try {
            $result = $storeService->pauseStore($validated['preset'], $validated['reason'] ?? null);
        } catch (ShopApiException $exception) {
            if ($exception->isUnauthorized()) {
                return $this->handleApiUnauthorized($request, route('seller.shop.edit'));
            }

            return redirect()
                ->route('seller.shop.edit')
                ->withErrors(['pause' => $this->friendlyApiError($exception, 'Không thể cập nhật trạng thái nhận đơn.')]);
        }

        $statusMessage = ($validated['preset'] === 'resume')
            ? 'Đã mở lại trạng thái nhận đơn.'
            : ($result['operationalStatusLabel'] ?? 'Đã tạm ngừng nhận đơn.');

        return redirect()
            ->route('seller.shop.edit')
            ->with('status', $statusMessage);
    }
}
