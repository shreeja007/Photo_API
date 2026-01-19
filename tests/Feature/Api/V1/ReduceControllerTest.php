<?php

declare(strict_types=1);

namespace Tests\Feature\Api\V1;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Feature tests for the Reduce API endpoint.
 */
class ReduceControllerTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    public function test_reduce_requires_photo(): void
    {
        $response = $this->postJson('/api/v1/reduce');

        $response->assertStatus(422)
            ->assertJson([
                'success' => false,
                'errors' => ['Please upload a photo.'],
            ]);
    }

    public function test_reduce_processes_photo(): void
    {
        $file = UploadedFile::fake()->image('photo.jpg', 400, 514);

        $response = $this->postJson('/api/v1/reduce', [
            'photo' => $file,
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
            ])
            ->assertJsonStructure([
                'success',
                'data' => ['token', 'message', 'reduction_applied'],
                'errors',
                'meta' => [
                    'original_size',
                    'original_size_formatted',
                    'final_size',
                    'final_size_formatted',
                    'download_url',
                    'expires_in_seconds',
                ],
            ]);
    }

    public function test_reduce_returns_steps_for_large_file(): void
    {
        // Create a larger image
        $file = UploadedFile::fake()->image('photo.jpg', 2000, 2571);

        $response = $this->postJson('/api/v1/reduce', [
            'photo' => $file,
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
            ]);

        // Should have steps array in meta
        $this->assertIsArray($response->json('meta.steps'));
    }
}
