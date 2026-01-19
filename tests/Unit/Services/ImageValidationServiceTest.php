<?php

declare(strict_types=1);

namespace Tests\Unit\Services;

use App\Services\ImageValidationService;
use Intervention\Image\Laravel\Facades\Image;
use Tests\TestCase;

/**
 * Unit tests for ImageValidationService.
 */
class ImageValidationServiceTest extends TestCase
{
    private ImageValidationService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new ImageValidationService();
    }

    public function test_format_bytes_returns_correct_values(): void
    {
        $this->assertEquals('500 B', $this->service->formatBytes(500));
        $this->assertEquals('1 KB', $this->service->formatBytes(1024));
        $this->assertEquals('1.5 KB', $this->service->formatBytes(1536));
        $this->assertEquals('1 MB', $this->service->formatBytes(1024 * 1024));
        $this->assertEquals('2.5 MB', $this->service->formatBytes((int) (2.5 * 1024 * 1024)));
    }

    public function test_aspect_ratio_constants(): void
    {
        $this->assertEquals(7, ImageValidationService::ASPECT_RATIO_WIDTH);
        $this->assertEquals(9, ImageValidationService::ASPECT_RATIO_HEIGHT);

        $expectedRatio = 7 / 9;
        $this->assertEqualsWithDelta($expectedRatio, 0.778, 0.001);
    }

    public function test_passport_dimensions(): void
    {
        $this->assertEquals(35, ImageValidationService::PASSPORT_WIDTH_MM);
        $this->assertEquals(45, ImageValidationService::PASSPORT_HEIGHT_MM);
    }

    public function test_max_file_size_is_2mb(): void
    {
        $this->assertEquals(2 * 1024 * 1024, ImageValidationService::MAX_FILE_SIZE_BYTES);
    }

    public function test_max_dimension_prevents_decompression_bombs(): void
    {
        // 8000x8000 at 4 bytes per pixel = 256MB - reasonable limit
        $this->assertEquals(8000, ImageValidationService::MAX_DIMENSION_PX);
    }

    public function test_allowed_mime_types(): void
    {
        $this->assertContains('image/jpeg', ImageValidationService::ALLOWED_MIME_TYPES);
        $this->assertContains('image/jpg', ImageValidationService::ALLOWED_MIME_TYPES);
        $this->assertCount(2, ImageValidationService::ALLOWED_MIME_TYPES);
    }

    public function test_validate_dimensions_accepts_valid_size(): void
    {
        // Create an image within valid dimensions
        $image = Image::create(400, 514);

        $result = $this->service->validateDimensions($image);

        $this->assertTrue($result['valid']);
        $this->assertEmpty($result['errors']);
    }

    public function test_can_safely_auto_crop_detects_correct_ratio(): void
    {
        // 7:9 ratio image
        $image = Image::create(350, 450);

        $result = $this->service->canSafelyAutoCrop($image);

        $this->assertTrue($result['safe']);
        $this->assertNull($result['crop_rect']);
    }

    public function test_can_safely_auto_crop_allows_moderate_crop(): void
    {
        // Slightly off ratio - should allow crop
        $image = Image::create(400, 450);

        $result = $this->service->canSafelyAutoCrop($image);

        $this->assertTrue($result['safe']);
        $this->assertNotNull($result['crop_rect']);
    }
}
