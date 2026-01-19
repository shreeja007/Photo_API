<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\PhotoUploadRequest;
use App\Services\ImageProcessingService;
use App\Services\ImageValidationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * ValidateController handles photo validation for Nepal passport requirements.
 *
 * POST /api/v1/validate
 *
 * Validates:
 * - File type (JPEG, PNG, WebP, GIF)
 * - Image dimensions (max 8000x8000, min 200x200)
 * - Megapixels (max 30MP)
 * - Aspect ratio (7:9 for 35mm x 45mm)
 * - File size (upload ≤ 20MB, output target ≤ 2MB)
 *
 * Does NOT validate (explicit):
 * - Face detection (no ML)
 * - Background color (no automatic verification)
 */
class ValidateController extends BaseApiController
{
    public function __construct(
        private readonly ImageValidationService $validationService,
        private readonly ImageProcessingService $processingService,
    ) {}

    /**
     * Validate an uploaded photo against Nepal passport requirements.
     */
    public function __invoke(PhotoUploadRequest $request): JsonResponse
    {
        try {
            $file = $request->file('photo');

            // Strict validation order per spec
            $uploadValidation = $this->validationService->validateUpload($file);
            if (!$uploadValidation['valid']) {
                return $this->errorResponse($uploadValidation['errors']);
            }

            $info = $uploadValidation['info'];
            $isGif = $info['is_gif'] ?? false;

            // For GIF: only pass-through is allowed, no validation needed
            if ($isGif) {
                return $this->successResponse(
                    [
                        'valid' => true,
                        'is_gif' => true,
                        'can_autofix' => false,
                        'autofix_reason' => 'GIF images are only supported for pass-through download.',
                    ],
                    [
                        'details' => [
                            'dimensions' => [
                                'width' => $info['width'],
                                'height' => $info['height'],
                            ],
                            'file_size' => [
                                'bytes' => $info['file_size'],
                                'formatted' => $info['file_size_formatted'],
                            ],
                        ],
                        'gif_note' => 'GIF cannot be transformed. To validate against passport requirements, please upload JPEG, PNG, or WebP.',
                    ]
                );
            }

            // Only decode with Intervention after pre-validation passes
            $image = $this->processingService->read($file->getContent());

            $width = $image->width();
            $height = $image->height();
            $fileSize = (int) $info['file_size'];

            // Validate passport photo requirements
            $passportValidation = $this->validationService->validatePassportPhoto($width, $height, $fileSize);

            // Check if auto-fix is possible
            $autoCropAnalysis = $this->validationService->canSafelyAutoCrop($width, $height);

            return $this->successResponse(
                [
                    'valid' => $passportValidation['valid'],
                    'is_gif' => false,
                    'can_autofix' => !$passportValidation['valid'] && $autoCropAnalysis['safe'],
                    'autofix_reason' => $autoCropAnalysis['reason'],
                ],
                [
                    'warnings' => $passportValidation['warnings'],
                    'details' => $passportValidation['details'],
                    'requirements' => [
                        'size_mm' => '35mm × 45mm',
                        'aspect_ratio' => '7:9',
                        'max_file_size' => '2MB',
                        'formats' => 'JPG, PNG, WebP',
                    ],
                    'not_validated' => [
                        'face_detection' => 'No ML-based face detection',
                        'background_check' => 'No automatic background verification',
                    ],
                ]
            );
        } catch (Throwable $e) {
            Log::error('Photo validation failed', [
                'error' => $e->getMessage(),
            ]);

            return $this->errorResponse(['An error occurred while validating the photo.'], 500);
        }
    }
}
