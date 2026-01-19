<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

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
 * - AI modifications
 *
 * Supports:
 * - Fresh upload with "photo" field
 * - Existing file with "token" field (session mode)
 *
 * GIF Rule:
 * - GIF + ANY transform → reject with error
 */
class EditController extends BaseApiController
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
            $operation = $request->input('operation');
            $continueEditing = $request->boolean('continue_editing', false);
            $outputFormat = $this->validationService->normalizeOutputFormat(
                $request->input('output_format', 'jpg')
            );
            $quality = $request->integer('quality', $this->validationService->getDefaultQuality($outputFormat));
            $quality = $this->validationService->clampQuality($quality, $outputFormat);

            // Determine image source: new upload or existing token
            if ($request->hasFile('photo')) {
                $result = $this->processUploadedFile($request, $operation, $outputFormat, $quality, $continueEditing);
            } else {
                $result = $this->processExistingToken($request, $operation, $outputFormat, $quality, $continueEditing);
            }

            return $result;
        } catch (InvalidArgumentException $e) {
            return $this->errorResponse([$e->getMessage()], 422);
        } catch (Throwable $e) {
            Log::error('Photo edit failed', [
                'error' => $e->getMessage(),
            ]);

            return $this->errorResponse(['An error occurred while editing the photo.'], 500);
        }
    }

    /**
     * Process a freshly uploaded file.
     */
    private function processUploadedFile(
        EditPhotoRequest $request,
        string $operation,
        string $outputFormat,
        int $quality,
        bool $continueEditing
    ): JsonResponse {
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

        // Load image with Intervention
        $image = $this->processingService->read($file->getContent());

        return $this->applyEditAndStore(
            $image,
            $request,
            $operation,
            $outputFormat,
            $quality,
            $continueEditing,
            $this->validationService->hasAlphaChannel($info['mime_type'])
        );
    }

    /**
     * Process an existing file by token (session mode).
     */
    private function processExistingToken(
        EditPhotoRequest $request,
        string $operation,
        string $outputFormat,
        int $quality,
        bool $continueEditing
    ): JsonResponse {
        $token = $request->input('token');

        // Retrieve existing file
        $fileData = $this->tempFileService->retrieve($token);
        if ($fileData === null) {
            return $this->errorResponse(['File not found or has expired. Please upload again.'], 404);
        }

        // Check if it's a GIF
        if ($fileData['extension'] === 'gif') {
            return $this->gifTransformError();
        }

        // Load image from stored data
        $image = $this->processingService->read($fileData['data']);

        // Check if source has alpha
        $hasAlpha = in_array($fileData['extension'], ['png', 'webp'], true);

        $response = $this->applyEditAndStore(
            $image,
            $request,
            $operation,
            $outputFormat,
            $quality,
            true, // Session mode: always continue editing when using token
            $hasAlpha
        );

        // Delete old file after successful edit
        if ($response->getData(true)['success']) {
            $this->tempFileService->delete($token);
        }

        return $response;
    }

    /**
     * Apply edit operation and store result.
     */
    private function applyEditAndStore(
        $image,
        EditPhotoRequest $request,
        string $operation,
        string $outputFormat,
        int $quality,
        bool $continueEditing,
        bool $hasAlpha
    ): JsonResponse {
        $originalWidth = $image->width();
        $originalHeight = $image->height();

        // Build params based on operation
        $params = $this->extractOperationParams($request, $operation);

        // Apply the edit operation
        $image = $this->processingService->applyEdit($image, $operation, $params);

        // Encode with alpha handling for JPEG output
        $needsFlatten = $outputFormat === 'jpg' && $hasAlpha;
        $imageData = $this->processingService->encode($image, $outputFormat, $quality, $needsFlatten);

        // Check file size and reduce if needed
        if (strlen($imageData) > ImageValidationService::MAX_OUTPUT_SIZE_BYTES) {
            $reduction = $this->processingService->reduceToUnder2MB($image, $outputFormat);
            if (!$reduction['success']) {
                return $this->errorResponse([$reduction['error']], 422);
            }
            $imageData = $reduction['data'];
            $outputFormat = $reduction['format'];
            $quality = $reduction['final_quality'];
        }

        $token = $this->tempFileService->store($imageData, $outputFormat, $continueEditing);

        return $this->successResponse(
            [
                'token' => $token,
                'message' => "Edit operation '{$operation}' applied successfully.",
                'operation' => $operation,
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
                'operation_params' => $params,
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
}
