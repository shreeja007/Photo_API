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
 * ValidateController handles photo validation for Nepal passport requirements.
 * 
 * POST /api/v1/validate
 * 
 * Validates:
 * - File type (JPG/JPEG)
 * - Image dimensions
 * - Aspect ratio (7:9 for 35mm x 45mm)
 * - File size (≤ 2MB)
 */
class ValidateController extends Controller
{
    public function __construct(
        private readonly ImageValidationService $validationService,
        private readonly ImageProcessingService $processingService,
        private readonly TempFileService $tempFileService,
    ) {}

    /**
     * Validate an uploaded photo against Nepal passport requirements.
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

            // Validate passport photo requirements
            $fileSize = $file->getSize();
            $passportValidation = $this->validationService->validatePassportPhoto($image, (int) $fileSize);

            // Check if auto-fix is possible
            $autoCropAnalysis = $this->validationService->canSafelyAutoCrop($image);

            return response()->json([
                'success' => true,
                'data' => [
                    'valid' => $passportValidation['valid'],
                    'can_autofix' => !$passportValidation['valid'] && $autoCropAnalysis['safe'],
                    'autofix_reason' => $autoCropAnalysis['reason'],
                ],
                'errors' => $passportValidation['errors'],
                'meta' => [
                    'warnings' => $passportValidation['warnings'],
                    'details' => $passportValidation['details'],
                    'requirements' => [
                        'size_mm' => '35mm × 45mm',
                        'aspect_ratio' => '7:9',
                        'max_file_size' => '2MB',
                        'format' => 'JPG/JPEG',
                    ],
                ],
            ]);
        } catch (Throwable $e) {
            Log::error('Photo validation failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return $this->errorResponse(['An error occurred while validating the photo.'], 500);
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
