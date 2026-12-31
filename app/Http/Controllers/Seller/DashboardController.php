<?php

namespace App\Http\Controllers\Seller;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Customer\HandlesApiAuthExpiry;
use App\Services\SellerOrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    use HandlesApiAuthExpiry;

    public function index(Request $request, SellerOrderService $orderService): View|RedirectResponse
    {
        $data = $orderService->getDashboardData();
        if (! empty($data['unauthorized'])) {
            return $this->handleApiUnauthorized($request, route('seller.dashboard'));
        }

        $orders = $data['orders'] ?? [];
        $liveOrders = array_values(array_filter($orders, static fn (array $o): bool => in_array(mb_strtolower((string) ($o['status'] ?? '')), ['pending', 'processing', 'accepted'], true)));

        return view('seller.dashboard', [
            'store' => $data['store'] ?? [],
            'kpis' => $data['kpis'] ?? [],
            'liveOrders' => array_slice($liveOrders, 0, 8),
            'dishes' => array_slice($data['dishes'] ?? [], 0, 6),
            'apiError' => $data['error'] ?? null,
        ]);
    }
}
