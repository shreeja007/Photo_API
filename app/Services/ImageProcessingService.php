<?php

declare(strict_types=1);

namespace App\Services;

use Intervention\Image\Interfaces\ImageInterface;
use Intervention\Image\Laravel\Facades\Image;
use InvalidArgumentException;

/**
 * ImageProcessingService handles image manipulation operations.
 *
 * Uses Intervention Image v3 with GD driver.
 *
 * Supported operations (v1):
 * - Crop to rectangle
 * - Rotate (90, 180, 270 degrees)
 * - Flip (horizontal, vertical)
 * - Black & white conversion
 * - Quality reduction for file size
 *
 * Output formats supported:
 * - JPEG (jpg)
 * - PNG
 * - WebP
 *
 * GIF rules:
 * - GIF + no transforms → allow pass-through
 * - GIF + ANY transform → reject with error
 */
class ImageProcessingService
{
    /**
     * Target aspect ratio for passport photos (7:9)
     */
    private const TARGET_RATIO = 7 / 9;

    /**
     * Maximum output file size in bytes (2MB)
     */
    private const MAX_OUTPUT_SIZE = 2 * 1024 * 1024;

    /**
     * Minimum quality threshold (don't go below this)
     */
    private const MIN_QUALITY = 20;

    /**
     * Starting quality for reduction
     */
    private const START_QUALITY = 95;

    /**
     * Quality reduction step
     */
    private const QUALITY_STEP = 5;

    /**
     * Allowed rotation angles
     */
    private const ALLOWED_ROTATIONS = [90, 180, 270, -90, -180, -270];

    /**
     * Allowed flip directions
     */
    private const ALLOWED_FLIPS = ['horizontal', 'vertical', 'h', 'v'];

    /**
     * Read an image from binary data.
     *
     * @param string $data Binary image data
     * @return ImageInterface
     */
    public function read(string $data): ImageInterface
    {
        return Image::read($data);
    }

    /**
     * Read an image from file path.
     *
     * @param string $path File path
     * @return ImageInterface
     */
    public function readFromPath(string $path): ImageInterface
    {
        return Image::read($path);
    }

    /**
     * Crop image to passport photo aspect ratio (7:9).
     * Uses center-weighted crop.
     *
     * @param ImageInterface $image
     * @param array|null $cropRect Optional specific crop rectangle [x, y, width, height]
     * @return ImageInterface
     */
    public function cropToPassportRatio(ImageInterface $image, ?array $cropRect = null): ImageInterface
    {
        if ($cropRect !== null) {
            // Use provided crop rectangle
            return $image->crop(
                (int) $cropRect['width'],
                (int) $cropRect['height'],
                (int) $cropRect['x'],
                (int) $cropRect['y']
            );
        }

        // Calculate center crop for 7:9 ratio
        $width = $image->width();
        $height = $image->height();
        $currentRatio = $width / $height;

        if ($currentRatio > self::TARGET_RATIO) {
            // Image is too wide
            $newWidth = (int) round($height * self::TARGET_RATIO);
            $x = (int) round(($width - $newWidth) / 2);
            return $image->crop($newWidth, $height, $x, 0);
        } else {
            // Image is too tall
            $newHeight = (int) round($width / self::TARGET_RATIO);
            $y = (int) round(($height - $newHeight) / 2);
            return $image->crop($width, $newHeight, 0, $y);
        }
    }

    /**
     * Crop image to a specific rectangle.
     *
     * @param ImageInterface $image
     * @param int $x X offset
     * @param int $y Y offset
     * @param int $width Crop width
     * @param int $height Crop height
     * @return ImageInterface
     */
    public function crop(ImageInterface $image, int $x, int $y, int $width, int $height): ImageInterface
    {
        // Validate crop bounds
        $imgWidth = $image->width();
        $imgHeight = $image->height();

        if ($x < 0 || $y < 0) {
            throw new InvalidArgumentException('Crop offset cannot be negative.');
        }

        if ($x + $width > $imgWidth || $y + $height > $imgHeight) {
            throw new InvalidArgumentException('Crop rectangle extends beyond image bounds.');
        }

        if ($width <= 0 || $height <= 0) {
            throw new InvalidArgumentException('Crop dimensions must be positive.');
        }

        return $image->crop($width, $height, $x, $y);
    }

    /**
     * Rotate image by specified degrees.
     *
     * @param ImageInterface $image
     * @param int $degrees Must be 90, 180, or 270 (or negative equivalents)
     * @return ImageInterface
     */
    public function rotate(ImageInterface $image, int $degrees): ImageInterface
    {
        if (!in_array($degrees, self::ALLOWED_ROTATIONS, true)) {
            throw new InvalidArgumentException(
                'Invalid rotation angle. Allowed values: 90, 180, 270 (or negative).'
            );
        }

        // Normalize negative rotations
        $normalized = (($degrees % 360) + 360) % 360;

        return $image->rotate($normalized);
    }

    /**
     * Flip image horizontally or vertically.
     *
     * @param ImageInterface $image
     * @param string $direction 'horizontal' or 'vertical' (or 'h'/'v')
     * @return ImageInterface
     */
    public function flip(ImageInterface $image, string $direction): ImageInterface
    {
        $direction = strtolower($direction);

        if (!in_array($direction, self::ALLOWED_FLIPS, true)) {
            throw new InvalidArgumentException(
                'Invalid flip direction. Allowed values: horizontal, vertical, h, v.'
            );
        }

        if ($direction === 'horizontal' || $direction === 'h') {
            return $image->flip();
        }

        return $image->flop();
    }

    /**
     * Convert image to black and white (grayscale).
     *
     * @param ImageInterface $image
     * @return ImageInterface
     */
    public function toBlackAndWhite(ImageInterface $image): ImageInterface
    {
        return $image->greyscale();
    }

    /**
     * Encode image to specified format.
     *
     * @param ImageInterface $image
     * @param string $format Output format (jpg, png, webp)
     * @param int $quality Quality (1-100 for jpg/webp, 0-9 for png)
     * @param bool $flattenAlpha Whether to flatten alpha on white background (for jpg output)
     * @return string Binary image data
     */
    public function encode(ImageInterface $image, string $format = 'jpg', int $quality = 85, bool $flattenAlpha = true): string
    {
        $format = strtolower($format);

        // For JPEG: flatten alpha channel on white background if needed
        if ($format === 'jpg' || $format === 'jpeg') {
            if ($flattenAlpha) {
                // Intervention Image v3: blendTransparency flattens alpha on specified color
                $image = $image->blendTransparency('ffffff');
            }
            return (string) $image->toJpeg($quality);
        }

        if ($format === 'png') {
            return (string) $image->toPng();
        }

        if ($format === 'webp') {
            return (string) $image->toWebp($quality);
        }

        // Default to JPEG
        return (string) $image->toJpeg($quality);
    }

    /**
     * Encode image to JPEG with specified quality.
     *
     * @param ImageInterface $image
     * @param int $quality Quality 1-100
     * @return string Binary JPEG data
     */
    public function encodeJpeg(ImageInterface $image, int $quality = 85): string
    {
        return $this->encode($image, 'jpg', $quality);
    }

    /**
     * Encode image to PNG.
     *
     * @param ImageInterface $image
     * @return string Binary PNG data
     */
    public function encodePng(ImageInterface $image): string
    {
        return $this->encode($image, 'png');
    }

    /**
     * Encode image to WebP with specified quality.
     *
     * @param ImageInterface $image
     * @param int $quality Quality 1-100
     * @return string Binary WebP data
     */
    public function encodeWebp(ImageInterface $image, int $quality = 80): string
    {
        return $this->encode($image, 'webp', $quality);
    }

    /**
     * Reduce image file size to be under 2MB.
     * Iteratively reduces quality until target is reached.
     *
     * @param ImageInterface $image
     * @param string $format Output format
     * @return array{success: bool, data: string|null, steps: array, original_size: int, final_size: int, final_quality: int, error: string|null}
     */
    public function reduceToUnder2MB(ImageInterface $image, string $format = 'jpg'): array
    {
        $steps = [];
        $quality = self::START_QUALITY;

        // First, encode at starting quality to get baseline
        $data = $this->encode($image, $format, $quality);
        $originalSize = strlen($data);

        $steps[] = [
            'quality' => $quality,
            'size' => strlen($data),
            'size_formatted' => $this->formatBytes(strlen($data)),
        ];

        // If already under limit, return
        if (strlen($data) <= self::MAX_OUTPUT_SIZE) {
            return [
                'success' => true,
                'data' => $data,
                'steps' => $steps,
                'original_size' => $originalSize,
                'final_size' => strlen($data),
                'final_quality' => $quality,
                'format' => $format,
                'error' => null,
            ];
        }

        // PNG doesn't have quality adjustment, so we skip iterative reduction for PNG
        if ($format === 'png') {
            // Try converting to JPEG instead
            $format = 'jpg';
            $data = $this->encode($image, $format, $quality);

            $steps[] = [
                'action' => 'format_change',
                'from' => 'png',
                'to' => 'jpg',
                'quality' => $quality,
                'size' => strlen($data),
                'size_formatted' => $this->formatBytes(strlen($data)),
            ];

            if (strlen($data) <= self::MAX_OUTPUT_SIZE) {
                return [
                    'success' => true,
                    'data' => $data,
                    'steps' => $steps,
                    'original_size' => $originalSize,
                    'final_size' => strlen($data),
                    'final_quality' => $quality,
                    'format' => $format,
                    'error' => null,
                ];
            }
        }

        // Iteratively reduce quality
        while ($quality > self::MIN_QUALITY) {
            $quality -= self::QUALITY_STEP;
            $data = $this->encode($image, $format, $quality);

            $steps[] = [
                'quality' => $quality,
                'size' => strlen($data),
                'size_formatted' => $this->formatBytes(strlen($data)),
            ];

            if (strlen($data) <= self::MAX_OUTPUT_SIZE) {
                return [
                    'success' => true,
                    'data' => $data,
                    'steps' => $steps,
                    'original_size' => $originalSize,
                    'final_size' => strlen($data),
                    'final_quality' => $quality,
                    'format' => $format,
                    'error' => null,
                ];
            }
        }

        // If still too large, try resizing
        $width = $image->width();
        $height = $image->height();
        $scaleFactor = 0.9;

        while ($scaleFactor >= 0.3) {
            $newWidth = (int) round($width * $scaleFactor);
            $newHeight = (int) round($height * $scaleFactor);

            // Clone and resize
            $resized = Image::read($this->encode($image, $format, 100));
            $resized->resize($newWidth, $newHeight);

            $data = $this->encode($resized, $format, self::MIN_QUALITY);

            $steps[] = [
                'action' => 'resize',
                'dimensions' => "{$newWidth}x{$newHeight}",
                'quality' => self::MIN_QUALITY,
                'size' => strlen($data),
                'size_formatted' => $this->formatBytes(strlen($data)),
            ];

            if (strlen($data) <= self::MAX_OUTPUT_SIZE) {
                return [
                    'success' => true,
                    'data' => $data,
                    'steps' => $steps,
                    'original_size' => $originalSize,
                    'final_size' => strlen($data),
                    'final_quality' => self::MIN_QUALITY,
                    'format' => $format,
                    'error' => null,
                ];
            }

            $scaleFactor -= 0.1;
        }

        // Failed to reduce to under 2MB
        return [
            'success' => false,
            'data' => null,
            'steps' => $steps,
            'original_size' => $originalSize,
            'final_size' => strlen($data),
            'final_quality' => self::MIN_QUALITY,
            'format' => $format,
            'error' => 'Unable to reduce file size to under 2MB without unacceptable quality loss.',
        ];
    }

    /**
     * Apply an edit operation to an image.
     *
     * @param ImageInterface $image
     * @param string $operation Operation name
     * @param array $params Operation parameters
     * @return ImageInterface
     * @throws InvalidArgumentException For unsupported operations
     */
    public function applyEdit(ImageInterface $image, string $operation, array $params = []): ImageInterface
    {
        return match ($operation) {
            'crop' => $this->crop(
                $image,
                (int) ($params['x'] ?? 0),
                (int) ($params['y'] ?? 0),
                (int) ($params['width'] ?? throw new InvalidArgumentException('Crop width required.')),
                (int) ($params['height'] ?? throw new InvalidArgumentException('Crop height required.'))
            ),
            'rotate' => $this->rotate(
                $image,
                (int) ($params['degrees'] ?? throw new InvalidArgumentException('Rotation degrees required.'))
            ),
            'flip' => $this->flip(
                $image,
                (string) ($params['direction'] ?? throw new InvalidArgumentException('Flip direction required.'))
            ),
            'blackandwhite', 'bw', 'grayscale', 'greyscale' => $this->toBlackAndWhite($image),
            default => throw new InvalidArgumentException(
                "Unsupported operation: {$operation}. Allowed operations: crop, rotate, flip, blackandwhite."
            ),
        };
    }

    /**
     * Get MIME type for format.
     */
    public function getMimeType(string $format): string
    {
        return match ($format) {
            'jpg', 'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'webp' => 'image/webp',
            'gif' => 'image/gif',
            default => 'image/jpeg',
        };
    }

    /**
     * Get file extension for format.
     */
    public function getExtension(string $format): string
    {
        return match ($format) {
            'jpeg' => 'jpg',
            default => $format,
        };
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
