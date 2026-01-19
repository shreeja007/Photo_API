<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\PhotoUploadRequest;
use App\Services\ImageProcessingService;
use App\Services\ImageValidationService;
use App\Services\TempFileService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * ReduceController handles file size reduction to meet 2MB limit.
 * 
 * POST /api/v1/reduce
 * 
 * Behavior:
 * - Iteratively reduces quality until file is under 2MB
 * - Returns before/after size and steps used
 * - Fails explicitly if quality would drop too low
 */
class ReduceController extends Controller
{
    public function __construct(
        private readonly ImageValidationService $validationService,
        private readonly ImageProcessingService $processingService,
        private readonly TempFileService $tempFileService,
    ) {}

    /**
     * Reduce photo file size to under 2MB.
     */
    public function __invoke(PhotoUploadRequest $request): JsonResponse
    {
        try {
            $file = $request->file('photo');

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

            $originalSize = $file->getSize();

            // If already under 2MB, just store and return
            if ($originalSize <= ImageValidationService::MAX_FILE_SIZE_BYTES) {
                $imageData = $this->processingService->encodeJpeg($image, 90);
                $token = $this->tempFileService->store($imageData);

                return response()->json([
                    'success' => true,
                    'data' => [
                        'token' => $token,
                        'message' => 'Photo is already under 2MB.',
                        'reduction_applied' => false,
                    ],
                    'errors' => [],
                    'meta' => [
                        'original_size' => $originalSize,
                        'original_size_formatted' => $this->validationService->formatBytes((int) $originalSize),
                        'final_size' => strlen($imageData),
                        'final_size_formatted' => $this->validationService->formatBytes(strlen($imageData)),
                        'steps' => [],
                        'download_url' => url("/api/v1/file/{$token}"),
                        'expires_in_seconds' => 30,
                    ],
                ]);
            }

            // Perform reduction
            $result = $this->processingService->reduceToUnder2MB($image);

            if (!$result['success']) {
                return $this->errorResponse([$result['error']], 422);
            }

            // Store the reduced image
            $token = $this->tempFileService->store($result['data']);

            return response()->json([
                'success' => true,
                'data' => [
                    'token' => $token,
                    'message' => 'Photo successfully reduced to under 2MB.',
                    'reduction_applied' => true,
                ],
                'errors' => [],
                'meta' => [
                    'original_size' => $result['original_size'],
                    'original_size_formatted' => $this->validationService->formatBytes($result['original_size']),
                    'final_size' => $result['final_size'],
                    'final_size_formatted' => $this->validationService->formatBytes($result['final_size']),
                    'final_quality' => $result['final_quality'],
                    'reduction_percentage' => round((1 - $result['final_size'] / $result['original_size']) * 100, 1),
                    'steps' => $result['steps'],
                    'download_url' => url("/api/v1/file/{$token}"),
                    'expires_in_seconds' => 30,
                ],
            ]);
        } catch (Throwable $e) {
            Log::error('Photo reduction failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return $this->errorResponse(['An error occurred while reducing the photo size.'], 500);
        }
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
