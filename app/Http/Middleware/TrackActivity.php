<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

class TrackActivity
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $user = $request->user();
        if (!$user) return $response;

        // Only track candidates, throttle to once per 5 minutes
        if ($user->role === 'candidate' && $user->candidate) {
            $cacheKey = "activity:{$user->id}";
            if (!Cache::has($cacheKey)) {
                $user->candidate->update(['last_active_at' => now()]);
                Cache::put($cacheKey, true, 300); // 5 minutes
            }
        }

        return $response;
    }
}
