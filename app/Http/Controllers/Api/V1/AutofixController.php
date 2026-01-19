<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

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
 * - Face detection (no ML)
 *
 * GIF Rule:
 * - GIF + ANY transform → reject with error
 */
class AutofixController extends BaseApiController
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

            // Strict validation order
            $uploadValidation = $this->validationService->validateUpload($file);
            if (!$uploadValidation['valid']) {
                return $this->errorResponse($uploadValidation['errors']);
            }

            $info = $uploadValidation['info'];

            // GIF cannot be transformed
            if ($info['is_gif'] ?? false) {
                return $this->gifTransformError();
            }

            $continueEditing = $request->boolean('continue_editing', false);
            $outputFormat = $this->validationService->normalizeOutputFormat(
                $request->input('output_format', 'jpg')
            );
            $quality = $request->integer('quality', $this->validationService->getDefaultQuality($outputFormat));
            $quality = $this->validationService->clampQuality($quality, $outputFormat);

            // Load image with Intervention (safe after pre-validation)
            $image = $this->processingService->read($file->getContent());

            $originalWidth = $image->width();
            $originalHeight = $image->height();

            // Check if auto-fix is safe
            $autoCropAnalysis = $this->validationService->canSafelyAutoCrop($originalWidth, $originalHeight);

            if (!$autoCropAnalysis['safe']) {
                return $this->errorResponse(
                    [$autoCropAnalysis['reason']],
                    422,
                    [
                        'action_required' => 'manual_crop',
                        'suggested_crop' => $autoCropAnalysis['crop_rect'],
                    ]
                );
            }

            // If no crop needed (already correct ratio)
            if ($autoCropAnalysis['crop_rect'] === null) {
                // Flatten alpha if outputting to JPEG
                $needsFlatten = $outputFormat === 'jpg' && $this->validationService->hasAlphaChannel($info['mime_type']);
                $imageData = $this->processingService->encode($image, $outputFormat, $quality, $needsFlatten);
                $token = $this->tempFileService->store($imageData, $outputFormat, $continueEditing);

                return $this->successResponse(
                    [
                        'token' => $token,
                        'message' => 'Image already has correct aspect ratio.',
                        'changes_made' => false,
                    ],
                    [
                        'original_dimensions' => [
                            'width' => $originalWidth,
                            'height' => $originalHeight,
                        ],
                        'final_dimensions' => [
                            'width' => $originalWidth,
                            'height' => $originalHeight,
                        ],
                        'output_format' => $outputFormat,
                        'quality' => $quality,
                        'file_size' => strlen($imageData),
                        'file_size_formatted' => $this->validationService->formatBytes(strlen($imageData)),
                        'download_url' => url("/api/v1/file/{$token}"),
                        'expires_in_seconds' => $continueEditing ? 600 : 30,
                        'session_mode' => $continueEditing,
                    ]
                );
            }

            // Apply the crop
            $image = $this->processingService->cropToPassportRatio($image, $autoCropAnalysis['crop_rect']);

            // Encode
            $needsFlatten = $outputFormat === 'jpg' && $this->validationService->hasAlphaChannel($info['mime_type']);
            $imageData = $this->processingService->encode($image, $outputFormat, $quality, $needsFlatten);

            // Check file size and reduce if needed
            if (strlen($imageData) > ImageValidationService::MAX_OUTPUT_SIZE_BYTES) {
                $reduction = $this->processingService->reduceToUnder2MB($image, $outputFormat);
                if (!$reduction['success']) {
                    return $this->errorResponse([$reduction['error']], 422);
                }
                $imageData = $reduction['data'];
                $outputFormat = $reduction['format'];
            }

            $token = $this->tempFileService->store($imageData, $outputFormat, $continueEditing);

            return $this->successResponse(
                [
                    'token' => $token,
                    'message' => 'Photo cropped to correct aspect ratio.',
                    'changes_made' => true,
                ],
                [
                    'original_dimensions' => [
                        'width' => $originalWidth,
                        'height' => $originalHeight,
                    ],
                    'final_dimensions' => [
                        'width' => $image->width(),
                        'height' => $image->height(),
                    ],
                    'crop_applied' => $autoCropAnalysis['crop_rect'],
                    'output_format' => $outputFormat,
                    'quality' => $quality,
                    'file_size' => strlen($imageData),
                    'file_size_formatted' => $this->validationService->formatBytes(strlen($imageData)),
                    'download_url' => url("/api/v1/file/{$token}"),
                    'expires_in_seconds' => $continueEditing ? 600 : 30,
                    'session_mode' => $continueEditing,
                ]
            );
        } catch (Throwable $e) {
            Log::error('Photo autofix failed', [
                'error' => $e->getMessage(),
            ]);

            return $this->errorResponse(['An error occurred while processing the photo.'], 500);
        }
    }
}
