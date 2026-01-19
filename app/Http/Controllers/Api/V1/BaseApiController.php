<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

/**
 * Base controller for API v1.
 * Provides common response methods.
 */
abstract class BaseApiController extends Controller
{
    /**
     * Return a standardized success response.
     */
    protected function successResponse(
        array $data,
        array $meta = [],
        int $status = 200
    ): JsonResponse {
        return response()->json([
            'success' => true,
            'data' => $data,
            'errors' => [],
            'meta' => $meta,
        ], $status);
    }

    /**
     * Return a standardized error response.
     */
    protected function errorResponse(
        array $errors,
        int $status = 422,
        array $meta = []
    ): JsonResponse {
        return response()->json([
            'success' => false,
            'data' => null,
            'errors' => $errors,
            'meta' => $meta,
        ], $status);
    }

    /**
     * Return a GIF transform error.
     */
    protected function gifTransformError(): JsonResponse
    {
        return $this->errorResponse(
            ['GIF images cannot be transformed. GIF is only supported for pass-through download without modifications.'],
            422,
            ['hint' => 'Upload a JPEG, PNG, or WebP image for editing.']
        );
    }
}
