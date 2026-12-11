<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class GeocodeController extends Controller
{
    /**
     * Tìm kiếm gợi ý địa chỉ qua OpenStreetMap Nominatim (có User-Agent hợp lệ và cache ngắn).
     */
    public function search(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'q' => ['required', 'string', 'min:2', 'max:200'],
        ]);

        $query = trim((string) $validated['q']);
        $cacheKey = 'nominatim_search_'.md5(mb_strtolower($query));

        $cached = Cache::get($cacheKey);
        if (is_array($cached)) {
            return response()->json(['ok' => true, 'results' => $cached]);
        }

        $baseUrl = rtrim((string) config('services.nominatim.base_url', 'https://nominatim.openstreetmap.org'), '/');
        $userAgent = (string) config('services.nominatim.user_agent', 'FoodHubWeb/1.0 (+https://foodhub.local)');

        try {
            $response = Http::timeout(6)
                ->withHeaders([
                    'User-Agent' => $userAgent,
                    'Accept' => 'application/json',
                    'Accept-Language' => 'vi,en',
                ])
                ->get($baseUrl.'/search', [
                    'q' => $query,
                    'format' => 'jsonv2',
                    'addressdetails' => 1,
                    'limit' => 5,
                    'countrycodes' => 'vn',
                ]);
        } catch (ConnectionException) {
            return response()->json([
                'ok' => false,
                'message' => 'Không thể kết nối dịch vụ bản đồ Nominatim lúc này.',
            ], 503);
        }

        if (! $response->successful()) {
            return response()->json([
                'ok' => false,
                'message' => 'Dịch vụ tìm địa chỉ tạm thời bận (mã '.$response->status().').',
            ], 503);
        }

        $raw = $response->json();
        if (! is_array($raw)) {
            return response()->json(['ok' => true, 'results' => []]);
        }

        $results = [];
        foreach ($raw as $item) {
            if (! is_array($item) || ! isset($item['lat'], $item['lon'])) {
                continue;
            }
            $address = is_array($item['address'] ?? null) ? $item['address'] : [];
            $results[] = [
                'displayName' => (string) ($item['display_name'] ?? ''),
                'lat' => round((float) $item['lat'], 6),
                'lng' => round((float) $item['lon'], 6),
                'addressDetail' => $this->extractStreetDetail($address, (string) ($item['display_name'] ?? '')),
                'ward' => $this->firstNonEmpty($address, ['suburb', 'quarter', 'neighbourhood', 'village', 'town']),
                'district' => $this->firstNonEmpty($address, ['city_district', 'district', 'county']),
                'city' => $this->firstNonEmpty($address, ['city', 'state', 'province']),
            ];
        }

        Cache::put($cacheKey, $results, now()->addMinutes(5));

        return response()->json(['ok' => true, 'results' => $results]);
    }

    /**
     * Suy ngược địa chỉ từ tọa độ ghim trên bản đồ.
     */
    public function reverse(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'lat' => ['required', 'numeric', 'between:-90,90'],
            'lng' => ['required', 'numeric', 'between:-180,180'],
        ]);

        $lat = round((float) $validated['lat'], 6);
        $lng = round((float) $validated['lng'], 6);
        $cacheKey = 'nominatim_rev_'.round($lat, 5).'_'.round($lng, 5);

        $cached = Cache::get($cacheKey);
        if (is_array($cached)) {
            return response()->json(array_merge(['ok' => true], $cached));
        }

        $baseUrl = rtrim((string) config('services.nominatim.base_url', 'https://nominatim.openstreetmap.org'), '/');
        $userAgent = (string) config('services.nominatim.user_agent', 'FoodHubWeb/1.0 (+https://foodhub.local)');

        try {
            $response = Http::timeout(6)
                ->withHeaders([
                    'User-Agent' => $userAgent,
                    'Accept' => 'application/json',
                    'Accept-Language' => 'vi,en',
                ])
                ->get($baseUrl.'/reverse', [
                    'lat' => $lat,
                    'lon' => $lng,
                    'format' => 'jsonv2',
                    'addressdetails' => 1,
                ]);
        } catch (ConnectionException) {
            return response()->json([
                'ok' => false,
                'message' => 'Không thể lấy tên đường tại tọa độ đã chọn.',
            ], 503);
        }

        if (! $response->successful()) {
            return response()->json([
                'ok' => false,
                'message' => 'Dịch vụ bản đồ tạm thời bận (mã '.$response->status().').',
            ], 503);
        }

        $item = $response->json();
        if (! is_array($item)) {
            return response()->json(['ok' => false, 'message' => 'Không rõ địa chỉ tại điểm này.'], 404);
        }

        $address = is_array($item['address'] ?? null) ? $item['address'] : [];
        $payload = [
            'displayName' => (string) ($item['display_name'] ?? ''),
            'addressDetail' => $this->extractStreetDetail($address, (string) ($item['display_name'] ?? '')),
            'ward' => $this->firstNonEmpty($address, ['suburb', 'quarter', 'neighbourhood', 'village', 'town']),
            'district' => $this->firstNonEmpty($address, ['city_district', 'district', 'county']),
            'city' => $this->firstNonEmpty($address, ['city', 'state', 'province']),
        ];

        Cache::put($cacheKey, $payload, now()->addMinutes(5));

        return response()->json(array_merge(['ok' => true], $payload));
    }

    private function extractStreetDetail(array $address, string $fallback): string
    {
        $house = trim((string) ($address['house_number'] ?? ''));
        $road = $this->firstNonEmpty($address, ['road', 'pedestrian', 'residential', 'amenity']);
        $line = trim($house.' '.$road);
        if ($line !== '') {
            return $line;
        }

        $parts = array_values(array_filter(array_map('trim', explode(',', $fallback))));

        return $parts[0] ?? '';
    }

    private function firstNonEmpty(array $source, array $keys): string
    {
        foreach ($keys as $key) {
            if (! empty($source[$key]) && is_string($source[$key])) {
                return trim($source[$key]);
            }
        }

        return '';
    }
}
