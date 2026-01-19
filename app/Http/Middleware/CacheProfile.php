<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Spatie\ResponseCache\CacheProfiles\CacheAllSuccessfulGetRequests;
use Symfony\Component\HttpFoundation\Response;

/**
 * Custom cache profile for Nepal Form Photo Tool.
 * 
 * Caches successful GET requests EXCEPT:
 * - All /api/* routes (API must NEVER be cached)
 * - Debug routes
 */
class CacheProfile extends CacheAllSuccessfulGetRequests
{
    /**
     * Determine if the request should be cached.
     */
    public function shouldCacheRequest(Request $request): bool
    {
        // Never cache API routes
        if ($request->is('api/*')) {
            return false;
        }

        // Never cache debug routes
        if ($request->is('_*')) {
            return false;
        }

        // Use parent logic for everything else
        return parent::shouldCacheRequest($request);
    }

    /**
     * Determine if the response should be cached.
     */
    public function shouldCacheResponse(Response $response): bool
    {
        // Only cache successful responses
        if (!$response->isSuccessful()) {
            return false;
        }

        // Don't cache JSON responses (extra safety for API)
        $contentType = $response->headers->get('Content-Type', '');
        if (str_contains($contentType, 'application/json')) {
            return false;
        }

        return parent::shouldCacheResponse($response);
    }
}
