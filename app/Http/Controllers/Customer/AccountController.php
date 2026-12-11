<?php

namespace App\Http\Controllers\Customer;

use App\Exceptions\ShopApiException;
use App\Http\Controllers\Controller;
use App\Services\CustomerOrderService;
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