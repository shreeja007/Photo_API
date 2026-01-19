<?php

declare(strict_types=1);

namespace Tests\Feature\Api\V1;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Feature tests for the Validate API endpoint.
 */
class ValidateControllerTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    public function test_validate_requires_photo(): void
    {
        $response = $this->postJson('/api/v1/validate');

        $response->assertStatus(422)
            ->assertJson([
                'success' => false,
                'errors' => ['Please upload a photo.'],
            ]);
    }

    public function test_validate_rejects_non_jpeg(): void
    {
        $file = UploadedFile::fake()->image('photo.png', 400, 514);

        $response = $this->postJson('/api/v1/validate', [
            'photo' => $file,
        ]);

        $response->assertStatus(422)
            ->assertJsonPath('success', false);
    }

    public function test_validate_accepts_valid_passport_photo(): void
    {
        // Create a JPEG with correct 7:9 aspect ratio
        $file = UploadedFile::fake()->image('photo.jpg', 350, 450);

        $response = $this->postJson('/api/v1/validate', [
            'photo' => $file,
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
            ])
            ->assertJsonStructure([
                'success',
                'data' => ['valid', 'can_autofix'],
                'errors',
                'meta' => ['details', 'requirements'],
            ]);
    }

    public function test_validate_detects_incorrect_aspect_ratio(): void
    {
        // Create a JPEG with wrong aspect ratio (1:1 square)
        $file = UploadedFile::fake()->image('photo.jpg', 500, 500);

        $response = $this->postJson('/api/v1/validate', [
            'photo' => $file,
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
            ])
            ->assertJsonPath('data.valid', false);
    }

    public function test_validate_returns_consistent_schema(): void
    {
        $file = UploadedFile::fake()->image('photo.jpg', 400, 514);

        $response = $this->postJson('/api/v1/validate', [
            'photo' => $file,
        ]);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'data',
                'errors',
                'meta',
            ]);
    }
}
