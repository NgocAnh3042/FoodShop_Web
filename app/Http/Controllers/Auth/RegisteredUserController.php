<?php

namespace App\Http\Controllers\Auth;

use App\Auth\ApiUser;
use App\Exceptions\ShopApiException;
use App\Http\Controllers\Controller;
use App\Services\ShopApiClient;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use InvalidArgumentException;

class RegisteredUserController extends Controller
{
    /**
     * Hiển thị giao diện đăng ký.
     */
    public function create(): View
    {
        return view('auth.register');
    }

    /**
     * Đồng bộ hồ sơ đăng ký mới qua Spring Boot POST /api/users/me và tạo session.
     */
    public function store(Request $request, ShopApiClient $api): JsonResponse
    {
        $validated = $request->validate([
            'id_token' => ['required', 'string', 'max:8192'],
            'name' => ['required', 'string', 'max:160'],
            'phone' => ['nullable', 'string', 'max:32'],
        ]);

        $idToken = $validated['id_token'];
        $phone = isset($validated['phone']) ? trim($validated['phone']) : '';

        $payload = [
            'fullName' => trim($validated['name']),
            'role' => 'user',
        ];
        if ($phone !== '') {
            $payload['phoneNumber'] = $phone;
        }

        $authTimeout = (int) config('services.shop_api.auth_timeout', 60);

        try {
            $profile = $api->withToken($idToken)
                ->withTimeout($authTimeout)
                ->post('/api/users/me', $payload);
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

        return response()->json(['redirect' => route($apiUser->role->homeRoute())]);
    }
}
