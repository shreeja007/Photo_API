<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Services\ImageProcessingService;
use App\Services\TempFileService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * FileController handles file retrieval, deletion, and status.
 *
 * GET    /api/v1/file/{token}   - Download processed image
 * DELETE /api/v1/file/{token}   - Manually delete image (privacy feature)
 * GET    /api/v1/status/{token} - Get file status including expiry
 */
class FileController extends BaseApiController
{
    public function __construct(
        private readonly TempFileService $tempFileService,
        private readonly ImageProcessingService $processingService,
    ) {}

    /**
     * Download a processed file by token.
     *
     * GET /api/v1/file/{token}
     *
     * Query params:
     * - download=1 : Force download with Content-Disposition: attachment
     */
    public function show(Request $request, string $token): Response|JsonResponse
    {
        try {
            // Validate token format
            if (!$this->isValidUuid($token)) {
                return $this->errorResponse(['Invalid file token.'], 400);
            }

            // Retrieve file
            $file = $this->tempFileService->retrieve($token);

            if ($file === null) {
                return $this->errorResponse(['File not found or has expired.'], 404);
            }

            // Determine disposition (inline or attachment)
            $forceDownload = $request->boolean('download', false);
            $disposition = $forceDownload ? 'attachment' : 'inline';

            // Generate filename
            $extension = $file['extension'] ?? 'jpg';
            $filename = "nepal-form-photo.{$extension}";

            // Return image with proper headers
            return response($file['data'], 200, [
                'Content-Type' => $file['mime'],
                'Content-Disposition' => "{$disposition}; filename=\"{$filename}\"",
                'Content-Length' => strlen($file['data']),
                'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
                'Pragma' => 'no-cache',
                'X-Content-Type-Options' => 'nosniff',
            ]);
        } catch (Throwable $e) {
            Log::error('File retrieval failed', [
                'token' => $token,
                'error' => $e->getMessage(),
            ]);

            return $this->errorResponse(['An error occurred while retrieving the file.'], 500);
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
                return $this->errorResponse(['Invalid file token.'], 400);
            }

            // Attempt deletion
            $deleted = $this->tempFileService->delete($token);

            if (!$deleted) {
                return $this->successResponse(
                    [
                        'deleted' => false,
                        'message' => 'File not found or already deleted.',
                    ]
                );
            }

            return $this->successResponse(
                [
                    'deleted' => true,
                    'message' => 'File successfully deleted.',
                ],
                [
                    'privacy_note' => 'Your photo has been permanently removed from our servers.',
                ]
            );
        } catch (Throwable $e) {
            Log::error('File deletion failed', [
                'token' => $token,
                'error' => $e->getMessage(),
            ]);

            return $this->errorResponse(['An error occurred while deleting the file.'], 500);
        }
    }

    /**
     * Get file status including expiry information.
     *
     * GET /api/v1/status/{token}
     */
    public function status(string $token): JsonResponse
    {
        try {
            // Validate token format
            if (!$this->isValidUuid($token)) {
                return $this->errorResponse(['Invalid file token.'], 400);
            }

            // Get status
            $status = $this->tempFileService->getStatus($token);

            if ($status === null) {
                return $this->errorResponse(['File not found or has expired.'], 404);
            }

            return $this->successResponse(
                [
                    'exists' => $status['exists'],
                    'mode' => $status['mode'],
                    'session_active' => $status['session_active'],
                    'remaining_seconds' => $status['remaining_seconds'],
                ],
                [
                    'expires_at' => $status['expires_at'],
                    'last_activity_at' => $status['last_activity_at'] ?? null,
                    'extension' => $status['extension'],
                    'file_size' => $status['file_size'],
                    'file_size_formatted' => $status['file_size_formatted'],
                    'download_url' => url("/api/v1/file/{$token}"),
                ]
            );
        } catch (Throwable $e) {
            Log::error('Status check failed', [
                'token' => $token,
                'error' => $e->getMessage(),
            ]);

            return $this->errorResponse(['An error occurred while checking file status.'], 500);
        }
    }

    /**
     * Check if file exists (for frontend polling).
     *
     * HEAD /api/v1/file/{token}/exists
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
     * Enable session mode for an existing file.
     *
     * POST /api/v1/file/{token}/session
     */
    public function enableSession(string $token): JsonResponse
    {
        try {
            if (!$this->isValidUuid($token)) {
                return $this->errorResponse(['Invalid file token.'], 400);
            }

            $enabled = $this->tempFileService->enableSession($token);

            if (!$enabled) {
                return $this->errorResponse(['File not found or has expired.'], 404);
            }

            $status = $this->tempFileService->getStatus($token);

            return $this->successResponse(
                [
                    'session_enabled' => true,
                    'message' => 'Session mode enabled. File will be available for 10 minutes.',
                ],
                [
                    'expires_at' => $status['expires_at'],
                    'remaining_seconds' => $status['remaining_seconds'],
                ]
            );
        } catch (Throwable $e) {
            Log::error('Enable session failed', [
                'token' => $token,
                'error' => $e->getMessage(),
            ]);

            return $this->errorResponse(['An error occurred while enabling session.'], 500);
        }
    }

    /**
     * Validate UUID format.
     */
    private function isValidUuid(string $token): bool
    {
        return (bool) preg_match('/^[a-f0-9]{8}-[a-f0-9]{4}-[a-f0-9]{4}-[a-f0-9]{4}-[a-f0-9]{12}$/i', $token);
    }
}
