<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\TempFileService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * FileController handles file retrieval and deletion.
 * 
 * GET    /api/v1/file/{token} - Download processed image
 * DELETE /api/v1/file/{token} - Manually delete image (privacy feature)
 */
class FileController extends Controller
{
    public function __construct(
        private readonly TempFileService $tempFileService,
    ) {}

    /**
     * Download a processed file by token.
     * 
     * GET /api/v1/file/{token}
     */
    public function show(string $token): Response|JsonResponse
    {
        try {
            // Validate token format
            if (!$this->isValidUuid($token)) {
                return $this->errorResponse('Invalid file token.', 400);
            }

            // Retrieve file
            $file = $this->tempFileService->retrieve($token);

            if ($file === null) {
                return $this->errorResponse('File not found or has expired.', 404);
            }

            // Return image with proper headers
            return response($file['data'], 200, [
                'Content-Type' => $file['mime'],
                'Content-Disposition' => 'attachment; filename="nepal-form-photo.jpg"',
                'Content-Length' => strlen($file['data']),
                'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
                'Pragma' => 'no-cache',
            ]);
        } catch (Throwable $e) {
            Log::error('File retrieval failed', [
                'token' => $token,
                'error' => $e->getMessage(),
            ]);

            return $this->errorResponse('An error occurred while retrieving the file.', 500);
        }
    }

    /**
     * Manually delete a file by token.
     * 
     * DELETE /api/v1/file/{token}
     */
    public function destroy(string $token): JsonResponse
    {
        try {
            // Validate token format
            if (!$this->isValidUuid($token)) {
                return $this->errorResponse('Invalid file token.', 400);
            }

            // Attempt deletion
            $deleted = $this->tempFileService->delete($token);

            if (!$deleted) {
                return response()->json([
                    'success' => true, // Still success - file doesn't exist
                    'data' => [
                        'deleted' => false,
                        'message' => 'File not found or already deleted.',
                    ],
                    'errors' => [],
                    'meta' => [],
                ]);
            }

            return response()->json([
                'success' => true,
                'data' => [
                    'deleted' => true,
                    'message' => 'File successfully deleted.',
                ],
                'errors' => [],
                'meta' => [
                    'privacy_note' => 'Your photo has been permanently removed from our servers.',
                ],
            ]);
        } catch (Throwable $e) {
            Log::error('File deletion failed', [
                'token' => $token,
                'error' => $e->getMessage(),
            ]);

            return $this->errorResponse('An error occurred while deleting the file.', 500);
        }
    }

    /**
     * Check if file exists (for frontend polling).
     * 
     * HEAD /api/v1/file/{token}
     */
    public function exists(string $token): Response
    {
        if (!$this->isValidUuid($token)) {
            return response('', 400);
        }

        $exists = $this->tempFileService->exists($token);

        return response('', $exists ? 200 : 404);
    }

    /**
     * Validate UUID format.
     */
    private function isValidUuid(string $token): bool
    {
        return (bool) preg_match('/^[a-f0-9]{8}-[a-f0-9]{4}-[a-f0-9]{4}-[a-f0-9]{4}-[a-f0-9]{12}$/i', $token);
    }

    /**
     * Return a standardized error response.
     */
    private function errorResponse(string $message, int $status): JsonResponse
    {
        return response()->json([
            'success' => false,
            'data' => null,
            'errors' => [$message],
            'meta' => [],
        ], $status);
    }
}
