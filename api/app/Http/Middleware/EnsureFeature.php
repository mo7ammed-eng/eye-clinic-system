<?php

namespace App\Http\Middleware;

use App\Support\FeatureFlags;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureFeature
{
    public function handle(Request $request, Closure $next, string $flag): Response
    {
        if (! FeatureFlags::enabled($flag)) {
            return response()->json([
                'error_code' => 'feature_disabled',
                'message' => 'Feature is disabled.',
            ], 403);
        }

        return $next($request);
    }
}
