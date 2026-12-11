<?php

namespace App\Http\Controllers\Driver;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $driver = $user->driver;
        $deliveries = $driver
            ? $driver->deliveries()->with('order.store')->latest()->limit(10)->get()
            : collect();

        return view('driver.dashboard', [
            'user' => $user,
            'driver' => $driver,
            'deliveries' => $deliveries,
        ]);
    }
}
