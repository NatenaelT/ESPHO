<?php

namespace App\Http\Middleware;

use App\Services\Analytics;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class TrackVisit
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        try {
            if (Analytics::shouldTrack($request, $response->getStatusCode(), $response->headers->get('Content-Type'))) {
                Analytics::record($request);
            }
        } catch (\Throwable $e) {
            report($e); // analytics must never break a page
        }

        return $response;
    }
}
