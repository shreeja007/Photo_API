<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Intervention\Image\Interfaces\ImageInterface;
use Intervention\Image\Laravel\Facades\Image;

/**
 * ImageValidationService handles validation of uploaded images.
 * 
 * Nepal passport photo requirements:
 * - Size: 35mm × 45mm (aspect ratio 7:9)
 * - File size: ≤ 2MB
 * - Format: JPG/JPEG
 * 
 * Security considerations:
 * - Max dimensions: 8000x8000 to prevent decompression bombs
 * - Memory limits enforced to prevent OOM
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
     * Maximum file size in bytes (2MB)
     */
    public const MAX_FILE_SIZE_BYTES = 2 * 1024 * 1024;

    /**
     * Maximum image dimensions to prevent decompression bombs.
     * 8000x8000 = 64 megapixels, which at 4 bytes per pixel = 256MB uncompressed.
     * This is a reasonable limit that allows high-res photos while preventing abuse.
     */
    public const MAX_DIMENSION_PX = 8000;

    /**
     * Minimum image dimensions for a usable passport photo
     * (approximately 150 DPI minimum for print quality)
     */
    public const MIN_DIMENSION_PX = 200;

    /**
     * Allowed MIME types
     */
    public const ALLOWED_MIME_TYPES = ['image/jpeg', 'image/jpg'];

    /**
     * Allowed file extensions
     */
    public const ALLOWED_EXTENSIONS = ['jpg', 'jpeg'];

    /**
     * Aspect ratio tolerance for validation (5%)
     */
    public const ASPECT_RATIO_TOLERANCE = 0.05;

    /**
     * Validate an uploaded file for basic requirements.
     * 
     * @param UploadedFile $file
     * @return array{valid: bool, errors: array<string>}
     */
    public function validateUpload(UploadedFile $file): array
    {
        $errors = [];

        // Check MIME type
        $mimeType = $file->getMimeType();
        if (!in_array($mimeType, self::ALLOWED_MIME_TYPES, true)) {
            $errors[] = 'Invalid file type. Only JPG/JPEG images are allowed.';
        }

        // Check extension
        $extension = strtolower($file->getClientOriginalExtension());
        if (!in_array($extension, self::ALLOWED_EXTENSIONS, true)) {
            $errors[] = 'Invalid file extension. Only .jpg and .jpeg extensions are allowed.';
        }

        // Check file size (initial upload check)
        if ($file->getSize() > self::MAX_FILE_SIZE_BYTES * 5) {
            // Allow up to 10MB upload for processing, but final must be <2MB
            $errors[] = 'File is too large. Maximum upload size is 10MB.';
        }

        return [
            'valid' => empty($errors),
            'errors' => $errors,
        ];
    }

    /**
     * Validate image dimensions.
     * 
     * @param ImageInterface $image
     * @return array{valid: bool, errors: array<string>, dimensions: array{width: int, height: int}}
     */
    public function validateDimensions(ImageInterface $image): array
    {
        $errors = [];
        $width = $image->width();
        $height = $image->height();

        // Check maximum dimensions (decompression bomb protection)
        if ($width > self::MAX_DIMENSION_PX || $height > self::MAX_DIMENSION_PX) {
            $errors[] = sprintf(
                'Image dimensions too large. Maximum allowed is %dx%d pixels.',
                self::MAX_DIMENSION_PX,
                self::MAX_DIMENSION_PX
            );
        }

        // Check minimum dimensions
        if ($width < self::MIN_DIMENSION_PX || $height < self::MIN_DIMENSION_PX) {
            $errors[] = sprintf(
                'Image dimensions too small. Minimum required is %dx%d pixels.',
                self::MIN_DIMENSION_PX,
                self::MIN_DIMENSION_PX
            );
        }

        return [
            'valid' => empty($errors),
            'errors' => $errors,
            'dimensions' => [
                'width' => $width,
                'height' => $height,
            ],
        ];
    }

    /**
     * Validate Nepal passport photo compliance.
     * 
     * @param ImageInterface $image
     * @param int $fileSize Size in bytes
     * @return array{valid: bool, errors: array<string>, warnings: array<string>, details: array}
     */
    public function validatePassportPhoto(ImageInterface $image, int $fileSize): array
    {
        $errors = [];
        $warnings = [];

        $width = $image->width();
        $height = $image->height();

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

        // Check file size
        $fileSizeValid = $fileSize <= self::MAX_FILE_SIZE_BYTES;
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

        $isValid = empty($errors);

        return [
            'valid' => $isValid,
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
                    'max_bytes' => self::MAX_FILE_SIZE_BYTES,
                    'valid' => $fileSizeValid,
                ],
                'requirements' => [
                    'size_mm' => self::PASSPORT_WIDTH_MM . 'mm × ' . self::PASSPORT_HEIGHT_MM . 'mm',
                    'ratio' => self::ASPECT_RATIO_WIDTH . ':' . self::ASPECT_RATIO_HEIGHT,
                    'max_file_size' => '2MB',
                    'format' => 'JPG/JPEG',
                ],
            ],
        ];
    }

    /**
     * Check if image can be safely auto-cropped to passport ratio.
     * Uses center-weighted analysis without ML face detection.
     * 
     * @param ImageInterface $image
     * @return array{safe: bool, reason: string|null, crop_rect: array|null}
     */
    public function canSafelyAutoCrop(ImageInterface $image): array
    {
        $width = $image->width();
        $height = $image->height();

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

        // Safety threshold: don't auto-crop if removing more than 30% in any dimension
        // This prevents aggressive cropping that might cut off important parts of the photo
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
     * Format bytes to human-readable string.
     * 
     * @param int $bytes
     * @return string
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
