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
 * ReduceController handles file size reduction to meet 2MB limit.
 *
 * POST /api/v1/reduce
 *
 * Behavior:
 * - Iteratively reduces quality until file is under 2MB
 * - Returns before/after size and steps used
 * - Fails explicitly if quality would drop too low
 *
 * GIF Rule:
 * - GIF + ANY transform → reject with error
 */
class ReduceController extends BaseApiController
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

            $originalSize = (int) $info['file_size'];

            // Load image with Intervention
            $image = $this->processingService->read($file->getContent());

            // If already under 2MB at default quality, just store
            $defaultQuality = $this->validationService->getDefaultQuality($outputFormat);
            $needsFlatten = $outputFormat === 'jpg' && $this->validationService->hasAlphaChannel($info['mime_type']);
            $imageData = $this->processingService->encode($image, $outputFormat, $defaultQuality, $needsFlatten);

            if (strlen($imageData) <= ImageValidationService::MAX_OUTPUT_SIZE_BYTES) {
                $token = $this->tempFileService->store($imageData, $outputFormat, $continueEditing);

                return $this->successResponse(
                    [
                        'token' => $token,
                        'message' => 'Photo is already under 2MB.',
                        'reduction_applied' => false,
                    ],
                    [
                        'original_size' => $originalSize,
                        'original_size_formatted' => $this->validationService->formatBytes($originalSize),
                        'final_size' => strlen($imageData),
                        'final_size_formatted' => $this->validationService->formatBytes(strlen($imageData)),
                        'final_quality' => $defaultQuality,
                        'output_format' => $outputFormat,
                        'steps' => [],
                        'download_url' => url("/api/v1/file/{$token}"),
                        'expires_in_seconds' => $continueEditing ? 600 : 30,
                        'session_mode' => $continueEditing,
                    ]
                );
            }

            // Perform reduction
            $result = $this->processingService->reduceToUnder2MB($image, $outputFormat);

            if (!$result['success']) {
                return $this->errorResponse([$result['error']], 422);
            }

            // Store the reduced image
            $token = $this->tempFileService->store($result['data'], $result['format'], $continueEditing);

            return $this->successResponse(
                [
                    'token' => $token,
                    'message' => 'Photo successfully reduced to under 2MB.',
                    'reduction_applied' => true,
                ],
                [
                    'original_size' => $originalSize,
                    'original_size_formatted' => $this->validationService->formatBytes($originalSize),
                    'final_size' => $result['final_size'],
                    'final_size_formatted' => $this->validationService->formatBytes($result['final_size']),
                    'final_quality' => $result['final_quality'],
                    'output_format' => $result['format'],
                    'reduction_percentage' => round((1 - $result['final_size'] / $originalSize) * 100, 1),
                    'steps' => $result['steps'],
                    'download_url' => url("/api/v1/file/{$token}"),
                    'expires_in_seconds' => $continueEditing ? 600 : 30,
                    'session_mode' => $continueEditing,
                ]
            );
        } catch (Throwable $e) {
            Log::error('Photo reduction failed', [
                'error' => $e->getMessage(),
            ]);

            return $this->errorResponse(['An error occurred while reducing the photo size.'], 500);
        }
    }
}
