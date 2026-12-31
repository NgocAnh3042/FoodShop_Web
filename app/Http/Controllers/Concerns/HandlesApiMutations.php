<?php

namespace App\Http\Controllers\Concerns;

use App\Exceptions\ShopApiException;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

trait HandlesApiMutations
{
    /**
     * Tạo và lưu token chống bấm đúp vào session cho biểu mẫu ghi dữ liệu.
     */
    protected function issueSubmitToken(Request $request, string $sessionKey): string
    {
        $token = Str::uuid()->toString();
        $request->session()->put($sessionKey, $token);

        return $token;
    }

    /**
     * Tiêu thụ token chống bấm đúp một lần duy nhất và xoay vòng token mới.
     */
    protected function consumeSubmitToken(Request $request, string $sessionKey): bool
    {
        $expected = $request->session()->pull($sessionKey);
        $provided = (string) $request->input('_submit_token', '');

        $request->session()->put($sessionKey, Str::uuid()->toString());

        return is_string($expected)
            && $expected !== ''
            && $provided !== ''
            && hash_equals($expected, $provided);
    }

    /**
     * Chuyển đổi ShopApiException (403/404/409/422...) sang thông báo tiếng Việt rõ ràng.
     */
    protected function friendlyApiError(ShopApiException $exception, string $fallback = 'Thao tác không thành công.'): string
    {
        $message = trim($exception->apiMessage);

        if ($exception->status === 403) {
            return $message !== '' ? $message : 'Bạn không có quyền thực hiện thao tác này.';
        }

        if ($exception->status === 404) {
            return $message !== '' ? $message : 'Không tìm thấy dữ liệu yêu cầu.';
        }

        if ($exception->status === 409) {
            return $message !== '' ? $message : 'Dữ liệu đã thay đổi hoặc xung đột trạng thái, vui lòng tải lại trang.';
        }

        if ($exception->status === 422) {
            return $message !== '' ? $message : 'Dữ liệu gửi lên không hợp lệ, vui lòng kiểm tra lại.';
        }

        return $message !== '' ? $message : $fallback;
    }
}
