<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePromotionEnabled
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! config('promotion.enabled', true)) {
            abort(503, 'Promotion features are currently disabled.');
        }

        return $next($request);
    }
}
