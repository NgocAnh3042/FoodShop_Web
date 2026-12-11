<?php

namespace App\Http\Controllers\Customer;

use App\Exceptions\ShopApiException;
use App\Http\Controllers\Controller;
use App\Services\CustomerOrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AddressController extends Controller
{
    use HandlesApiAuthExpiry;

    public function store(Request $request, CustomerOrderService $orders): RedirectResponse|JsonResponse
    {
        $validated = $this->validateAddress($request);

        try {
            $id = $orders->createAddress($this->toApiPayload($validated));
        } catch (ShopApiException $exception) {
            return $this->handleApiError($request, $exception);
        }

        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'id' => $id]);
        }

        return back()->with('status', 'Đã thêm địa chỉ giao hàng mới.');
    }

    public function update(Request $request, string $id, CustomerOrderService $orders): RedirectResponse|JsonResponse
    {
        if (! ctype_digit($id)) {
            abort(404);
        }

        $validated = $this->validateAddress($request);

        try {
            $orders->updateAddress($id, $this->toApiPayload($validated));
        } catch (ShopApiException $exception) {
            return $this->handleApiError($request, $exception);
        }

        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'id' => $id]);
        }

        return back()->with('status', 'Đã cập nhật địa chỉ giao hàng.');
    }

    public function destroy(Request $request, string $id, CustomerOrderService $orders): RedirectResponse|JsonResponse
    {
        if (! ctype_digit($id)) {
            abort(404);
        }

        try {
            $orders->deleteAddress($id);
        } catch (ShopApiException $exception) {
            return $this->handleApiError($request, $exception);
        }

        if ($request->expectsJson()) {
            return response()->json(['ok' => true]);
        }

        return back()->with('status', 'Đã xóa địa chỉ giao hàng.');
    }

    private function validateAddress(Request $request): array
    {
        return $request->validate([
            'label' => ['nullable', 'string', 'max:60'],
            'receiver_name' => ['required', 'string', 'max:160'],
            'receiver_phone' => ['required', 'string', 'max:32'],
            'address_detail' => ['required', 'string', 'max:500'],
            'ward' => ['nullable', 'string', 'max:120'],
            'district' => ['nullable', 'string', 'max:120'],
            'city' => ['nullable', 'string', 'max:120'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'is_default' => ['nullable', 'boolean'],
        ]);
    }

    private function toApiPayload(array $validated): array
    {
        $payload = [
            'label' => trim((string) ($validated['label'] ?? '')) ?: 'Địa chỉ',
            'receiverName' => trim((string) $validated['receiver_name']),
            'receiverPhone' => trim((string) $validated['receiver_phone']),
            'addressDetail' => trim((string) $validated['address_detail']),
            'ward' => $this->nullableTrim($validated['ward'] ?? null),
            'district' => $this->nullableTrim($validated['district'] ?? null),
            'city' => $this->nullableTrim($validated['city'] ?? null),
            'isDefault' => (bool) ($validated['is_default'] ?? false),
        ];

        if (isset($validated['latitude']) && $validated['latitude'] !== null && $validated['latitude'] !== '') {
            $payload['latitude'] = (float) $validated['latitude'];
        }
        if (isset($validated['longitude']) && $validated['longitude'] !== null && $validated['longitude'] !== '') {
            $payload['longitude'] = (float) $validated['longitude'];
        }

        return $payload;
    }

    private function nullableTrim(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }
        $trimmed = trim($value);

        return $trimmed === '' ? null : $trimmed;
    }

    private function handleApiError(Request $request, ShopApiException $exception): RedirectResponse|JsonResponse
    {
        if ($exception->isUnauthorized()) {
            if ($request->expectsJson()) {
                return response()->json(['message' => $exception->apiMessage], 401);
            }

            return $this->handleApiUnauthorized($request, route('cart'));
        }

        if ($request->expectsJson()) {
            return response()->json(['message' => $exception->apiMessage], $exception->status);
        }

        return back()->withInput()->withErrors(['address' => $exception->apiMessage]);
    }
}
