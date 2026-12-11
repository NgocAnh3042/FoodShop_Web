<?php

namespace App\Http\Controllers\Auth;

use App\Auth\ApiUser;
use App\Exceptions\ShopApiException;
use App\Http\Controllers\Controller;
use App\Services\ShopApiClient;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use InvalidArgumentException;

class SessionTokenController extends Controller
{
    /**
     * Nhận Firebase ID token mới từ JS, xác minh qua API rồi cập nhật session.
     */
    public function __invoke(Request $request, ShopApiClient $api): JsonResponse
    {
        $validated = $request->validate([
            'id_token' => ['required', 'string', 'max:8192'],
        ]);

        $idToken = $validated['id_token'];
        $authTimeout = (int) config('services.shop_api.auth_timeout', 60);

        try {
            $profile = $api->withToken($idToken)
                ->withTimeout($authTimeout)
                ->withConnectionRetry(1)
                ->get('/api/users/me');
        } catch (ShopApiException $exception) {
            return response()->json(['message' => $exception->apiMessage], $exception->status);
        }

        if (! is_array($profile)) {
            return response()->json(['message' => 'Phản hồi hồ sơ từ máy chủ API không hợp lệ.'], 502);
        }

        try {
            $apiUser = ApiUser::fromApiProfile($profile);
        } catch (InvalidArgumentException $exception) {
            return response()->json(['message' => $exception->getMessage()], 403);
        }

        // Chặn trường hợp token mới thuộc về tài khoản Firebase khác với phiên hiện tại
        $currentUser = $request->user();
        $currentUid = is_object($currentUser) && isset($currentUser->firebase_uid) ? (string) $currentUser->firebase_uid : '';
        if ($currentUid !== '' && $apiUser->firebase_uid !== $currentUid) {
            return response()->json(['message' => 'Token không khớp với phiên đăng nhập hiện tại.'], 403);
        }

        if ($apiUser->status !== 'active' || ! $apiUser->is_available) {
            Auth::guard('web')->logout();
            $request->session()->forget(['api_user', 'api_id_token', 'api_token_refreshed_at']);
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return response()->json(['message' => 'Tài khoản hiện không thể sử dụng.'], 403);
        }

        $refreshedAt = now()->timestamp;
        $request->session()->put([
            'api_id_token' => $idToken,
            'api_user' => $apiUser->toSessionArray(),
            'api_token_refreshed_at' => $refreshedAt,
        ]);

        Auth::guard('web')->setUser($apiUser);

        return response()->json([
            'ok' => true,
            'refreshed_at' => $refreshedAt,
        ]);
    }
}
