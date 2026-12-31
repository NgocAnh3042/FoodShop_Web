<?php

namespace App\Http\Controllers\Customer;

use App\Auth\ApiUser;
use App\Exceptions\ShopApiException;
use App\Http\Controllers\Controller;
use App\Services\CustomerOrderService;
use App\Services\ShopApiClient;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AccountController extends Controller
{
    use HandlesApiAuthExpiry;

    public function profile(Request $request)
    {
        return view('customer.profile.show', [
            'user' => $request->user(),
        ]);
    }

    public function updateProfile(Request $request, ShopApiClient $api): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'phone' => ['nullable', 'string', 'regex:/^(0|\+84)(3|5|7|8|9)[0-9]{8}$/'],
            'avatar_url' => ['nullable', 'url', 'max:1024'],
        ], [
            'name.required' => 'Vui lòng nhập họ và tên.',
            'name.max' => 'Họ và tên tối đa 160 ký tự.',
            'phone.regex' => 'Số điện thoại không đúng định dạng Việt Nam (ví dụ: 0901234567 hoặc +84901234567).',
            'avatar_url.url' => 'URL ảnh đại diện không hợp lệ.',
            'avatar_url.max' => 'URL ảnh đại diện tối đa 1024 ký tự.',
        ]);

        $name = trim((string) $validated['name']);
        $phone = $this->nullableTrim($validated['phone'] ?? null);
        $avatarUrl = $this->nullableTrim($validated['avatar_url'] ?? null);

        $payload = [
            'name' => $name,
            'phone' => $phone,
            'avatarUrl' => $avatarUrl,
        ];

        try {
            $response = $api->patch('/users/me', $payload);
        } catch (ShopApiException $exception) {
            if ($exception->isUnauthorized()) {
                return $this->handleApiUnauthorized($request, route('account.profile'));
            }

            return back()
                ->withInput()
                ->withErrors($this->extractProfileErrors($exception));
        }

        $currentUser = $request->user();
        if ($currentUser instanceof ApiUser) {
            $mergedProfile = is_array($response) ? $response : [];
            $mergedProfile = array_merge([
                'id' => $currentUser->id,
                'uid' => $currentUser->firebase_uid,
                'email' => $currentUser->email,
                'role' => $currentUser->role->value,
                'status' => $currentUser->status,
                'isAvailable' => $currentUser->is_available,
                'birth_date' => $currentUser->birth_date?->toDateString(),
                'address' => $currentUser->address,
                'name' => $name,
                'phone' => $phone,
                'avatarUrl' => $avatarUrl,
            ], $mergedProfile);

            $updatedUser = ApiUser::fromApiProfile($mergedProfile);
            $request->session()->put('api_user', $updatedUser->toSessionArray());
            Auth::guard('web')->setUser($updatedUser);
        }

        return redirect()
            ->route('account.profile')
            ->with('status', 'Đã cập nhật hồ sơ cá nhân thành công.');
    }

    private function extractProfileErrors(ShopApiException $exception): array
    {
        $errors = ['profile' => $exception->apiMessage];
        $apiErrors = $exception->body['errors'] ?? null;

        if (! is_array($apiErrors)) {
            return $errors;
        }

        $fieldMap = [
            'name' => 'name',
            'fullName' => 'name',
            'phone' => 'phone',
            'phoneNumber' => 'phone',
            'avatarUrl' => 'avatar_url',
            'avatar_url' => 'avatar_url',
        ];

        foreach ($apiErrors as $key => $messages) {
            $target = $fieldMap[(string) $key] ?? null;
            if ($target === null) {
                continue;
            }

            $message = is_array($messages) ? (string) ($messages[0] ?? '') : (string) $messages;
            if (trim($message) !== '') {
                $errors[$target] = $message;
            }
        }

        return $errors;
    }

    private function nullableTrim(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $trimmed = trim($value);

        return $trimmed === '' ? null : $trimmed;
    }

    public function orders(Request $request)
    {
        return view('customer.orders.index', [
            'user' => $request->user(),
        ]);
    }

    public function vouchers(Request $request)
    {
        return view('customer.profile.vouchers', [
            'user' => $request->user(),
        ]);
    }

    public function addresses(Request $request, CustomerOrderService $orderService)
    {
        $addresses = [];
        $apiError = null;

        try {
            $addresses = $orderService->addresses();
        } catch (ShopApiException $exception) {
            if ($exception->isUnauthorized()) {
                return $this->handleApiUnauthorized($request);
            }

            $apiError = $exception->apiMessage;
        }

        return view('customer.profile.addresses', [
            'user' => $request->user(),
            'addresses' => $addresses,
            'apiError' => $apiError,
        ]);
    }

    public function favorites(Request $request)
    {
        return view('customer.profile.favorites', [
            'user' => $request->user(),
        ]);
    }
}