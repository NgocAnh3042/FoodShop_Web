<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\ShopApiException;
use App\Http\Controllers\Concerns\HandlesApiMutations;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Customer\HandlesApiAuthExpiry;
use App\Services\AdminManagementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PartnerController extends Controller
{
    use HandlesApiAuthExpiry;
    use HandlesApiMutations;

    private const SUBMIT_TOKEN_KEY = 'admin_partners_submit_token';

    public function index(Request $request, AdminManagementService $adminService): View|RedirectResponse
    {
        $data = $adminService->getUsersAndStores();
        if ($data['unauthorized']) {
            return $this->handleApiUnauthorized($request, route('admin.partners.index'));
        }

        $search = mb_strtolower(trim((string) $request->query('q', '')));
        $roleFilter = mb_strtolower(trim((string) $request->query('role', 'all')));

        $filteredUsers = array_values(array_filter($data['users'], function (array $user) use ($search, $roleFilter): bool {
            $name = mb_strtolower((string) ($user['fullName'] ?? $user['name'] ?? ''));
            $email = mb_strtolower((string) ($user['email'] ?? ''));
            $phone = mb_strtolower((string) ($user['phoneNumber'] ?? $user['phone'] ?? ''));
            $role = mb_strtolower((string) ($user['role'] ?? 'user'));

            if ($search !== '' && ! str_contains($name, $search) && ! str_contains($email, $search) && ! str_contains($phone, $search)) {
                return false;
            }

            if ($roleFilter !== 'all' && $role !== $roleFilter) {
                return false;
            }

            return true;
        }));

        $submitToken = $this->issueSubmitToken($request, self::SUBMIT_TOKEN_KEY);

        return view('admin.partners.index', [
            'users' => $filteredUsers,
            'totalUsers' => count($data['users']),
            'stores' => $data['stores'],
            'currentUid' => (string) ($request->user()?->firebase_uid ?? ''),
            'filters' => [
                'q' => (string) $request->query('q', ''),
                'role' => $roleFilter,
            ],
            'apiError' => $data['error'],
            'submitToken' => $submitToken,
        ]);
    }

    public function updateUser(Request $request, string $firebaseUid, AdminManagementService $adminService): RedirectResponse
    {
        if (! $this->consumeSubmitToken($request, self::SUBMIT_TOKEN_KEY)) {
            return redirect()
                ->route('admin.partners.index')
                ->withErrors(['users' => 'Yêu cầu đang được xử lý hoặc phiên bấm nút đã hết hạn. Vui lòng thử lại.']);
        }

        $validated = $request->validate([
            'role' => ['required', 'in:user,restaurant,shipper,admin'],
            'is_available' => ['required', 'boolean'],
        ], [
            'role.in' => 'Vai trò không hợp lệ.',
        ]);

        try {
            $adminService->updateUser($firebaseUid, $validated['role'], (bool) $validated['is_available']);
        } catch (ShopApiException $exception) {
            if ($exception->isUnauthorized()) {
                return $this->handleApiUnauthorized($request, route('admin.partners.index'));
            }

            return redirect()
                ->route('admin.partners.index')
                ->withErrors(['users' => $this->friendlyApiError($exception, 'Không thể cập nhật tài khoản.')]);
        }

        return redirect()
            ->route('admin.partners.index')
            ->with('status', 'Đã cập nhật vai trò/trạng thái người dùng.');
    }

    public function destroyUser(Request $request, string $firebaseUid, AdminManagementService $adminService): RedirectResponse
    {
        if (! $this->consumeSubmitToken($request, self::SUBMIT_TOKEN_KEY)) {
            return redirect()
                ->route('admin.partners.index')
                ->withErrors(['users' => 'Yêu cầu đang được xử lý hoặc phiên bấm nút đã hết hạn. Vui lòng thử lại.']);
        }

        try {
            $adminService->deleteUser($firebaseUid);
        } catch (ShopApiException $exception) {
            if ($exception->isUnauthorized()) {
                return $this->handleApiUnauthorized($request, route('admin.partners.index'));
            }

            return redirect()
                ->route('admin.partners.index')
                ->withErrors(['users' => $this->friendlyApiError($exception, 'Không thể xóa tài khoản.')]);
        }

        return redirect()
            ->route('admin.partners.index')
            ->with('status', 'Đã xóa mềm tài khoản thành công.');
    }
}
