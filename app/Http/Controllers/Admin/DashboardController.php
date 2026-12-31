<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Customer\HandlesApiAuthExpiry;
use App\Services\AdminManagementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    use HandlesApiAuthExpiry;

    public function index(Request $request, AdminManagementService $adminService): View|RedirectResponse
    {
        $data = $adminService->getDashboardData();
        if (! empty($data['unauthorized'])) {
            return $this->handleApiUnauthorized($request, route('admin.dashboard'));
        }

        return view('admin.dashboard', [
            'totalUsers' => $data['totalUsers'] ?? 0,
            'roleCounts' => $data['roleCounts'] ?? [],
            'totalStores' => $data['totalStores'] ?? 0,
            'orderSampleSize' => $data['orderSampleSize'] ?? 0,
            'orderCounts' => $data['orderCounts'] ?? [],
            'apiError' => $data['error'] ?? null,
        ]);
    }
}
