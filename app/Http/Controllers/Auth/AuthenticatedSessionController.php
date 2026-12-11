<?php

namespace App\Http\Controllers\Auth;

use App\Auth\ApiUser;
use App\Exceptions\ShopApiException;
use App\Http\Controllers\Controller;
use App\Services\ShopApiClient;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use InvalidArgumentException;

class AuthenticatedSessionController extends Controller
{
    /**
     * Hiển thị giao diện đăng nhập.
     */
    public function create(): View
    {
        return view('auth.login');
    }

    /**
     * Xác thực id_token Firebase qua Spring Boot GET/POST /api/users/me và lưu session.
     */
    public function store(Request $request, ShopApiClient $api): JsonResponse
    {
        $validated = $request->validate([
            'id_token' => ['required', 'string', 'max:8192'],
            'provider' => ['nullable', 'string', 'in:password,google'],
            'name' => ['nullable', 'string', 'max:160'],
        ]);

        $idToken = $validated['id_token'];
        $authTimeout = (int) config('services.shop_api.auth_timeout', 60);

        try {
            // Cho phép timeout dài hơn và retry 1 lần với GET để vượt cold start máy chủ API
            $profile = $api->withToken($idToken)
                ->withTimeout($authTimeout)
                ->withConnectionRetry(1)
                ->get('/api/users/me');
        } catch (ShopApiException $exception) {
            if ($exception->isNotFound()) {
                // Đăng nhập Google lần đầu: tự tạo hồ sơ customer qua POST /api/users/me
                if (($validated['provider'] ?? null) === 'google') {
                    try {
                        $payload = ['role' => 'user'];
                        $displayName = trim((string) ($validated['name'] ?? ''));
                        if ($displayName !== '') {
                            $payload['fullName'] = $displayName;
                        }
                        $profile = $api->withToken($idToken)
                            ->withTimeout($authTimeout)
                            ->post('/api/users/me', $payload);
                    } catch (ShopApiException $createException) {
                        return response()->json(['message' => $createException->apiMessage], $createException->status);
                    }
                } else {
                    return response()->json([
                        'message' => 'Tài khoản đã xác thực nhưng chưa có hồ sơ FoodHub. Hãy đăng ký trước khi đăng nhập.',
                    ], 403);
                }
            } else {
                return response()->json(['message' => $exception->apiMessage], $exception->status);
            }
        }

        if (! is_array($profile)) {
            return response()->json(['message' => 'Phản hồi hồ sơ từ máy chủ API không hợp lệ.'], 502);
        }

        try {
            $apiUser = ApiUser::fromApiProfile($profile);
        } catch (InvalidArgumentException $exception) {
            return response()->json(['message' => $exception->getMessage()], 403);
        }

        if ($apiUser->status !== 'active' || ! $apiUser->is_available) {
            return response()->json(['message' => 'Tài khoản hiện không thể đăng nhập.'], 403);
        }

        $request->session()->regenerate();
        $request->session()->put([
            'api_user' => $apiUser->toSessionArray(),
            'api_id_token' => $idToken,
            'api_token_refreshed_at' => now()->timestamp,
        ]);

        Auth::guard('web')->login($apiUser);

        $fallbackRedirect = route($apiUser->role->homeRoute());
        $intended = $request->session()->pull('url.intended');
        $redirectUrl = $this->resolveSafeRedirect($intended, $request, $fallbackRedirect);

        return response()->json(['redirect' => $redirectUrl]);
    }

    /**
     * Chỉ cho phép quay lại URL nội bộ cùng host và không phải trang đăng nhập/đăng ký.
     */
    private function resolveSafeRedirect(mixed $intended, Request $request, string $fallback): string
    {
        if (! is_string($intended) || trim($intended) === '') {
            return $fallback;
        }

        $candidate = trim($intended);
        if (str_starts_with($candidate, '//')) {
            return $fallback;
        }

        if (str_starts_with($candidate, '/')) {
            $path = parse_url($candidate, PHP_URL_PATH) ?: '/';

            return in_array($path, ['/login', '/register'], true) ? $fallback : $candidate;
        }

        $parts = parse_url($candidate);
        if (! is_array($parts) || empty($parts['host'])) {
            return $fallback;
        }

        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        if (! in_array($scheme, ['http', 'https'], true)) {
            return $fallback;
        }

        if (strcasecmp((string) $parts['host'], $request->getHost()) !== 0) {
            return $fallback;
        }

        $path = $parts['path'] ?? '/';

        return in_array($path, ['/login', '/register'], true) ? $fallback : $candidate;
    }

    /**
     * Đăng xuất và xóa sạch dữ liệu phiên API.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->forget(['api_user', 'api_id_token', 'api_token_refreshed_at']);
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }
}
