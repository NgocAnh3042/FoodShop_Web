<?php

namespace App\Http\Controllers\Customer;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

trait HandlesApiAuthExpiry
{
    /**
     * Xử lý khi Spring Boot trả 401: đăng xuất guard và xóa phiên API nhưng KHÔNG
     * invalidate toàn bộ session để giữ nguyên giỏ hàng (foodhub_cart) và lưu URL quay lại.
     */
    protected function handleApiUnauthorized(Request $request, ?string $fallbackIntended = null): RedirectResponse
    {
        Auth::guard('web')->logout();
        $request->session()->forget(['api_user', 'api_id_token', 'api_token_refreshed_at']);
        $request->session()->regenerateToken();

        $intended = $this->resolveIntendedUrl($request, $fallbackIntended);
        if ($intended !== null) {
            $request->session()->put('url.intended', $intended);
        }

        return redirect()->route('login')->withErrors([
            'auth' => 'Phiên đăng nhập đã hết hạn. Vui lòng đăng nhập lại.',
        ]);
    }

    private function resolveIntendedUrl(Request $request, ?string $fallbackIntended): ?string
    {
        $candidate = $request->isMethod('GET')
            ? $request->fullUrl()
            : ($fallbackIntended ?? url()->previous() ?: route('cart'));

        if (! is_string($candidate) || trim($candidate) === '') {
            return null;
        }

        $candidate = trim($candidate);
        if (str_starts_with($candidate, '//')) {
            return null;
        }

        if (str_starts_with($candidate, '/')) {
            $path = parse_url($candidate, PHP_URL_PATH) ?: '/';

            return in_array($path, ['/login', '/register'], true) ? null : $candidate;
        }

        $parts = parse_url($candidate);
        if (! is_array($parts) || empty($parts['host'])) {
            return null;
        }

        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        if (! in_array($scheme, ['http', 'https'], true)) {
            return null;
        }

        if (strcasecmp((string) $parts['host'], $request->getHost()) !== 0) {
            return null;
        }

        $path = $parts['path'] ?? '/';
        if (in_array($path, ['/login', '/register'], true)) {
            return null;
        }

        return $candidate;
    }
}
