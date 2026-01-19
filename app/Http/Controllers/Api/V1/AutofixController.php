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
 * AutofixController handles automatic photo correction.
 * 
 * POST /api/v1/autofix
 * 
 * Auto-fixes:
 * - Crops to correct aspect ratio (7:9) using center-weighted crop
 * - Returns "manual crop required" if unsafe
 * 
 * Does NOT:
 * - Aggressive zoom
 * - Distortion
 * - Face detection
 */
class AutofixController extends Controller
{
    public function __construct(
        private readonly ImageValidationService $validationService,
        private readonly ImageProcessingService $processingService,
        private readonly TempFileService $tempFileService,
    ) {}

    /**
     * Auto-fix an uploaded photo to meet Nepal passport requirements.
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

            // Check if auto-fix is safe
            $autoCropAnalysis = $this->validationService->canSafelyAutoCrop($image);

            if (!$autoCropAnalysis['safe']) {
                return response()->json([
                    'success' => false,
                    'data' => null,
                    'errors' => [$autoCropAnalysis['reason']],
                    'meta' => [
                        'action_required' => 'manual_crop',
                        'suggested_crop' => $autoCropAnalysis['crop_rect'],
                    ],
                ], 422);
            }

            // If no crop needed (already correct ratio)
            if ($autoCropAnalysis['crop_rect'] === null) {
                // Still store the image for retrieval
                $imageData = $this->processingService->encodeJpeg($image, 90);
                $token = $this->tempFileService->store($imageData);

                return response()->json([
                    'success' => true,
                    'data' => [
                        'token' => $token,
                        'message' => 'Image already has correct aspect ratio.',
                        'changes_made' => false,
                    ],
                    'errors' => [],
                    'meta' => [
                        'original_dimensions' => [
                            'width' => $image->width(),
                            'height' => $image->height(),
                        ],
                        'final_dimensions' => [
                            'width' => $image->width(),
                            'height' => $image->height(),
                        ],
                        'download_url' => url("/api/v1/file/{$token}"),
                        'expires_in_seconds' => 30,
                    ],
                ]);
            }

            // Apply the crop
            $originalWidth = $image->width();
            $originalHeight = $image->height();

            $image = $this->processingService->cropToPassportRatio($image, $autoCropAnalysis['crop_rect']);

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
                    'message' => 'Photo cropped to correct aspect ratio.',
                    'changes_made' => true,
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
                    'crop_applied' => $autoCropAnalysis['crop_rect'],
                    'file_size' => strlen($imageData),
                    'file_size_formatted' => $this->validationService->formatBytes(strlen($imageData)),
                    'download_url' => url("/api/v1/file/{$token}"),
                    'expires_in_seconds' => 30,
                ],
            ]);
        } catch (Throwable $e) {
            Log::error('Photo autofix failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return $this->errorResponse(['An error occurred while processing the photo.'], 500);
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
