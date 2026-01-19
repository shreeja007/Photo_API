<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Http\UploadedFile;

/**
 * ImageValidationService handles validation of uploaded images.
 *
 * Nepal passport photo requirements:
 * - Size: 35mm × 45mm (aspect ratio 7:9)
 * - Output file size: ≤ 2MB
 * - Upload file size: ≤ 20MB
 *
 * Security considerations:
 * - Max dimensions: 8000x8000 to prevent decompression bombs
 * - Max megapixels: 30MP
 * - Pre-validation with getimagesize() before Intervention decoding
 *
 * What is NOT auto-validated (explicit):
 * - No ML-based face detection
 * - No background detection
 * - No automatic quality assessment
 */
class ImageValidationService
{
    /**
     * Nepal passport photo dimensions in mm
     */
    public const PASSPORT_WIDTH_MM = 35;
    public const PASSPORT_HEIGHT_MM = 45;

    /**
     * Aspect ratio for passport photo (width:height = 7:9)
     */
    public const ASPECT_RATIO_WIDTH = 7;
    public const ASPECT_RATIO_HEIGHT = 9;

    /**
     * Maximum upload file size in bytes (20MB)
     */
    public const MAX_UPLOAD_SIZE_BYTES = 20 * 1024 * 1024;

    /**
     * Maximum output file size in bytes (2MB)
     */
    public const MAX_OUTPUT_SIZE_BYTES = 2 * 1024 * 1024;

    /**
     * Maximum megapixels (30MP)
     */
    public const MAX_MEGAPIXELS = 30;

    /**
     * Maximum image dimension in pixels (8000px)
     */
    public const MAX_DIMENSION_PX = 8000;

    /**
     * Minimum image dimensions for a usable passport photo
     */
    public const MIN_DIMENSION_PX = 200;

    /**
     * Allowed input MIME types
     */
    public const ALLOWED_MIME_TYPES = [
        'image/jpeg',
        'image/png',
        'image/webp',
        'image/gif',
    ];

    /**
     * Allowed file extensions
     */
    public const ALLOWED_EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp', 'gif'];

    /**
     * Allowed output formats (normalize jpeg -> jpg)
     */
    public const ALLOWED_OUTPUT_FORMATS = ['jpg', 'png', 'webp'];

    /**
     * Aspect ratio tolerance for validation (5%)
     */
    public const ASPECT_RATIO_TOLERANCE = 0.05;

    /**
     * JPEG quality settings
     */
    public const JPEG_QUALITY_DEFAULT = 85;
    public const JPEG_QUALITY_MIN = 82;
    public const JPEG_QUALITY_MAX = 88;

    /**
     * WebP quality settings
     */
    public const WEBP_QUALITY_DEFAULT = 80;
    public const WEBP_QUALITY_MIN = 75;
    public const WEBP_QUALITY_MAX = 85;

    /**
     * Validate an uploaded file using strict order.
     *
     * Order:
     * 1. File size check (≤ 20 MB)
     * 2. MIME allowlist check
     * 3. getimagesize() for dimensions & megapixels
     * 4. Reject if megapixels > 30 or dimension > 8000
     *
     * @param UploadedFile $file
     * @return array{valid: bool, errors: array<string>, info: array}
     */
    public function validateUpload(UploadedFile $file): array
    {
        $errors = [];
        $info = [];

        // Step 1: File size check FIRST
        $fileSize = $file->getSize();
        $info['file_size'] = $fileSize;
        $info['file_size_formatted'] = $this->formatBytes((int) $fileSize);

        if ($fileSize > self::MAX_UPLOAD_SIZE_BYTES) {
            $errors[] = sprintf(
                'File too large. Maximum upload size is %s. Your file: %s.',
                $this->formatBytes(self::MAX_UPLOAD_SIZE_BYTES),
                $this->formatBytes((int) $fileSize)
            );
            // Return immediately - don't process further
            return [
                'valid' => false,
                'errors' => $errors,
                'info' => $info,
            ];
        }

        // Step 2: MIME allowlist check
        $mimeType = $file->getMimeType();
        $info['mime_type'] = $mimeType;

        if (!in_array($mimeType, self::ALLOWED_MIME_TYPES, true)) {
            $errors[] = sprintf(
                'Unsupported file type: %s. Allowed types: JPEG, PNG, WebP, GIF.',
                $mimeType ?? 'unknown'
            );
            return [
                'valid' => false,
                'errors' => $errors,
                'info' => $info,
            ];
        }

        // Check extension
        $extension = strtolower($file->getClientOriginalExtension());
        $info['extension'] = $extension;

        if (!in_array($extension, self::ALLOWED_EXTENSIONS, true)) {
            $errors[] = sprintf(
                'Invalid file extension: .%s. Allowed: .jpg, .jpeg, .png, .webp, .gif.',
                $extension
            );
            return [
                'valid' => false,
                'errors' => $errors,
                'info' => $info,
            ];
        }

        // Step 3: getimagesize() MUST succeed
        $tempPath = $file->getRealPath();
        $imageInfo = @getimagesize($tempPath);

        if ($imageInfo === false) {
            $errors[] = 'Unable to read image. File may be corrupted or not a valid image.';
            return [
                'valid' => false,
                'errors' => $errors,
                'info' => $info,
            ];
        }

        $width = $imageInfo[0];
        $height = $imageInfo[1];
        $megapixels = ($width * $height) / 1_000_000;

        $info['width'] = $width;
        $info['height'] = $height;
        $info['megapixels'] = round($megapixels, 2);
        $info['is_gif'] = $mimeType === 'image/gif';

        // Step 4a: Megapixel check (BEFORE Intervention decodes)
        if ($megapixels > self::MAX_MEGAPIXELS) {
            $errors[] = sprintf(
                'Image too large: %.1f megapixels. Maximum allowed: %d megapixels.',
                $megapixels,
                self::MAX_MEGAPIXELS
            );
            return [
                'valid' => false,
                'errors' => $errors,
                'info' => $info,
            ];
        }

        // Step 4b: Dimension safety cap
        if ($width > self::MAX_DIMENSION_PX || $height > self::MAX_DIMENSION_PX) {
            $errors[] = sprintf(
                'Image dimensions too large: %dx%d. Maximum allowed: %dx%d pixels.',
                $width,
                $height,
                self::MAX_DIMENSION_PX,
                self::MAX_DIMENSION_PX
            );
            return [
                'valid' => false,
                'errors' => $errors,
                'info' => $info,
            ];
        }

        // Check minimum dimensions
        if ($width < self::MIN_DIMENSION_PX || $height < self::MIN_DIMENSION_PX) {
            $errors[] = sprintf(
                'Image too small: %dx%d. Minimum required: %dx%d pixels.',
                $width,
                $height,
                self::MIN_DIMENSION_PX,
                self::MIN_DIMENSION_PX
            );
            return [
                'valid' => false,
                'errors' => $errors,
                'info' => $info,
            ];
        }

        return [
            'valid' => empty($errors),
            'errors' => $errors,
            'info' => $info,
        ];
    }

    /**
     * Check if the file is a GIF.
     */
    public function isGif(UploadedFile $file): bool
    {
        return $file->getMimeType() === 'image/gif';
    }

    /**
     * Check if the source has alpha channel (PNG/WebP with transparency).
     */
    public function hasAlphaChannel(string $mimeType): bool
    {
        return in_array($mimeType, ['image/png', 'image/webp'], true);
    }

    /**
     * Validate Nepal passport photo compliance.
     *
     * @param int $width Image width in pixels
     * @param int $height Image height in pixels
     * @param int $fileSize Size in bytes
     * @return array{valid: bool, errors: array<string>, warnings: array<string>, details: array}
     */
    public function validatePassportPhoto(int $width, int $height, int $fileSize): array
    {
        $errors = [];
        $warnings = [];

        // Calculate aspect ratio
        $actualRatio = $width / $height;
        $targetRatio = self::ASPECT_RATIO_WIDTH / self::ASPECT_RATIO_HEIGHT;
        $ratioDifference = abs($actualRatio - $targetRatio) / $targetRatio;

        // Check aspect ratio
        $aspectRatioValid = $ratioDifference <= self::ASPECT_RATIO_TOLERANCE;
        if (!$aspectRatioValid) {
            $errors[] = sprintf(
                'Incorrect aspect ratio. Expected %d:%d (%.3f), got %.3f.',
                self::ASPECT_RATIO_WIDTH,
                self::ASPECT_RATIO_HEIGHT,
                $targetRatio,
                $actualRatio
            );
        }

        // Check file size (output target)
        $fileSizeValid = $fileSize <= self::MAX_OUTPUT_SIZE_BYTES;
        if (!$fileSizeValid) {
            $errors[] = sprintf(
                'File size exceeds 2MB limit. Current size: %s.',
                $this->formatBytes($fileSize)
            );
        }

        // Check minimum quality (resolution)
        // For 35mm x 45mm at 300 DPI: ~413 x 531 pixels minimum recommended
        $recommendedMinWidth = 400;
        $recommendedMinHeight = 514;

        if ($width < $recommendedMinWidth || $height < $recommendedMinHeight) {
            $warnings[] = sprintf(
                'Image resolution may be too low for high-quality print. Recommended minimum: %dx%d pixels.',
                $recommendedMinWidth,
                $recommendedMinHeight
            );
        }

        return [
            'valid' => empty($errors),
            'errors' => $errors,
            'warnings' => $warnings,
            'details' => [
                'dimensions' => [
                    'width' => $width,
                    'height' => $height,
                ],
                'aspect_ratio' => [
                    'actual' => round($actualRatio, 4),
                    'target' => round($targetRatio, 4),
                    'valid' => $aspectRatioValid,
                ],
                'file_size' => [
                    'bytes' => $fileSize,
                    'formatted' => $this->formatBytes($fileSize),
                    'max_bytes' => self::MAX_OUTPUT_SIZE_BYTES,
                    'valid' => $fileSizeValid,
                ],
                'requirements' => [
                    'size_mm' => self::PASSPORT_WIDTH_MM . 'mm × ' . self::PASSPORT_HEIGHT_MM . 'mm',
                    'ratio' => self::ASPECT_RATIO_WIDTH . ':' . self::ASPECT_RATIO_HEIGHT,
                    'max_file_size' => '2MB',
                    'formats' => 'JPG, PNG, WebP',
                ],
                'not_validated' => [
                    'face_detection' => 'No ML-based face detection',
                    'background_check' => 'No automatic background verification',
                ],
            ],
        ];
    }

    /**
     * Check if image can be safely auto-cropped to passport ratio.
     * Uses center-weighted analysis without ML face detection.
     *
     * @param int $width Current width
     * @param int $height Current height
     * @return array{safe: bool, reason: string|null, crop_rect: array|null}
     */
    public function canSafelyAutoCrop(int $width, int $height): array
    {
        $targetRatio = self::ASPECT_RATIO_WIDTH / self::ASPECT_RATIO_HEIGHT;
        $currentRatio = $width / $height;

        // If already correct ratio, no crop needed
        if (abs($currentRatio - $targetRatio) / $targetRatio <= self::ASPECT_RATIO_TOLERANCE) {
            return [
                'safe' => true,
                'reason' => 'Image already has correct aspect ratio.',
                'crop_rect' => null,
            ];
        }

        // Calculate required crop dimensions
        if ($currentRatio > $targetRatio) {
            // Image is too wide, need to crop width
            $newWidth = (int) round($height * $targetRatio);
            $newHeight = $height;
            $x = (int) round(($width - $newWidth) / 2);
            $y = 0;
        } else {
            // Image is too tall, need to crop height
            $newWidth = $width;
            $newHeight = (int) round($width / $targetRatio);
            $x = 0;
            $y = (int) round(($height - $newHeight) / 2);
        }

        // Calculate how much we're removing
        $widthRemovalPercent = (1 - ($newWidth / $width)) * 100;
        $heightRemovalPercent = (1 - ($newHeight / $height)) * 100;
        $maxRemovalPercent = max($widthRemovalPercent, $heightRemovalPercent);

        // Safety threshold: don't auto-crop if removing more than 30%
        $safetyThreshold = 30;

        if ($maxRemovalPercent > $safetyThreshold) {
            return [
                'safe' => false,
                'reason' => sprintf(
                    'Manual crop required. Auto-crop would remove %.1f%% of the image, which may cut off important content.',
                    $maxRemovalPercent
                ),
                'crop_rect' => [
                    'x' => $x,
                    'y' => $y,
                    'width' => $newWidth,
                    'height' => $newHeight,
                ],
            ];
        }

        return [
            'safe' => true,
            'reason' => null,
            'crop_rect' => [
                'x' => $x,
                'y' => $y,
                'width' => $newWidth,
                'height' => $newHeight,
            ],
        ];
    }

    /**
     * Normalize output format (jpeg -> jpg).
     */
    public function normalizeOutputFormat(string $format): string
    {
        $format = strtolower(trim($format));

        if ($format === 'jpeg') {
            return 'jpg';
        }

        if (!in_array($format, self::ALLOWED_OUTPUT_FORMATS, true)) {
            return 'jpg'; // Default to jpg
        }

        return $format;
    }

    /**
     * Clamp quality value within allowed range.
     */
    public function clampQuality(int $quality, string $format): int
    {
        return match ($format) {
            'jpg' => max(self::JPEG_QUALITY_MIN, min(self::JPEG_QUALITY_MAX, $quality)),
            'webp' => max(self::WEBP_QUALITY_MIN, min(self::WEBP_QUALITY_MAX, $quality)),
            'png' => 9, // PNG compression level (0-9)
            default => $quality,
        };
    }

    /**
     * Get default quality for format.
     */
    public function getDefaultQuality(string $format): int
    {
        return match ($format) {
            'jpg' => self::JPEG_QUALITY_DEFAULT,
            'webp' => self::WEBP_QUALITY_DEFAULT,
            'png' => 9,
            default => self::JPEG_QUALITY_DEFAULT,
        };
    }

    /**
     * Format bytes to human-readable string.
     */
    public function formatBytes(int $bytes): string
    {
        if ($bytes < 1024) {
            return $bytes . ' B';
        }

        if ($bytes < 1024 * 1024) {
            return round($bytes / 1024, 2) . ' KB';
        }

        return round($bytes / (1024 * 1024), 2) . ' MB';
    }
}
