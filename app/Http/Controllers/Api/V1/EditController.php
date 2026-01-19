<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\EditPhotoRequest;
use App\Services\ImageProcessingService;
use App\Services\ImageValidationService;
use App\Services\TempFileService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;
use Throwable;

/**
 * EditController handles simple photo edit operations.
 * 
 * POST /api/v1/edit
 * 
 * Allowed operations:
 * - crop: Crop to rectangle (x, y, width, height)
 * - rotate: Rotate 90, 180, or 270 degrees
 * - flip: Flip horizontal or vertical
 * - blackandwhite: Convert to grayscale
 * 
 * NOT allowed:
 * - Filters
 * - Text
 * - Stickers
 * - Enhancements
 */
class EditController extends Controller
{
    public function __construct(
        private readonly ImageValidationService $validationService,
        private readonly ImageProcessingService $processingService,
        private readonly TempFileService $tempFileService,
    ) {}

    /**
     * Apply an edit operation to an uploaded photo.
     */
    public function __invoke(EditPhotoRequest $request): JsonResponse
    {
        try {
            $file = $request->file('photo');
            $operation = $request->input('operation');

            // Basic upload validation
            $uploadValidation = $this->validationService->validateUpload($file);
            if (!$uploadValidation['valid']) {
                return $this->errorResponse($uploadValidation['errors']);
            }

            // Read and validate image dimensions
            $image = $this->processingService->read($file->getContent());

            $dimensionValidation = $this->validationService->validateDimensions($image);
            if (!$dimensionValidation['valid']) {
                return $this->errorResponse($dimensionValidation['errors']);
            }

            $originalWidth = $image->width();
            $originalHeight = $image->height();

            // Build params based on operation
            $params = $this->extractOperationParams($request, $operation);

            // Apply the edit operation
            $image = $this->processingService->applyEdit($image, $operation, $params);

            // Encode and store
            $imageData = $this->processingService->encodeJpeg($image, 90);

            // Check file size and reduce if needed
            if (strlen($imageData) > ImageValidationService::MAX_FILE_SIZE_BYTES) {
                $reduction = $this->processingService->reduceToUnder2MB($image);
                if (!$reduction['success']) {
                    return $this->errorResponse([$reduction['error']], 422);
                }
                $imageData = $reduction['data'];
            }

            $token = $this->tempFileService->store($imageData);

            return response()->json([
                'success' => true,
                'data' => [
                    'token' => $token,
                    'message' => "Edit operation '{$operation}' applied successfully.",
                    'operation' => $operation,
                ],
                'errors' => [],
                'meta' => [
                    'original_dimensions' => [
                        'width' => $originalWidth,
                        'height' => $originalHeight,
                    ],
                    'final_dimensions' => [
                        'width' => $image->width(),
                        'height' => $image->height(),
                    ],
                    'operation_params' => $params,
                    'file_size' => strlen($imageData),
                    'file_size_formatted' => $this->validationService->formatBytes(strlen($imageData)),
                    'download_url' => url("/api/v1/file/{$token}"),
                    'expires_in_seconds' => 30,
                ],
            ]);
        } catch (InvalidArgumentException $e) {
            return $this->errorResponse([$e->getMessage()], 422);
        } catch (Throwable $e) {
            Log::error('Photo edit failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return $this->errorResponse(['An error occurred while editing the photo.'], 500);
        }
    }

    /**
     * Extract operation-specific parameters from the request.
     */
    private function extractOperationParams(EditPhotoRequest $request, string $operation): array
    {
        return match ($operation) {
            'crop' => [
                'x' => (int) $request->input('x'),
                'y' => (int) $request->input('y'),
                'width' => (int) $request->input('width'),
                'height' => (int) $request->input('height'),
            ],
            'rotate' => [
                'degrees' => (int) $request->input('degrees'),
            ],
            'flip' => [
                'direction' => (string) $request->input('direction'),
            ],
            default => [],
        };
    }

    /**
     * Return a standardized error response.
     */
    private function errorResponse(array $errors, int $status = 422): JsonResponse
    {
        return response()->json([
            'success' => false,
            'data' => null,
            'errors' => $errors,
            'meta' => [],
        ], $status);
    }
}
