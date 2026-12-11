<?php

namespace App\Http\Middleware;

use App\Services\ShopApiProfiler;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AttachShopApiServerTiming
{
    public function __construct(private readonly ShopApiProfiler $profiler)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        $this->profiler->reset();

        /** @var Response $response */
        $response = $next($request);

        $metric = $this->profiler->toServerTimingHeader();
        $existing = $response->headers->get('Server-Timing');

        $response->headers->set(
            'Server-Timing',
            is_string($existing) && trim($existing) !== '' ? trim($existing).', '.$metric : $metric
        );

        return $response;
    }
}
