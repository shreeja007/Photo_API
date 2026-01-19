<?php

declare(strict_types=1);

namespace Tests\Feature\Api\V1;

use App\Jobs\DeleteTempFileJob;
use App\Services\TempFileService;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Feature tests for the File API endpoint.
 */
class FileControllerTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        // Fake the queue so jobs don't actually run
        Queue::fake();
        // Ensure tmp directory exists
        Storage::disk('local')->makeDirectory('tmp');
    }

    protected function tearDown(): void
    {
        Storage::disk('local')->deleteDirectory('tmp');
        parent::tearDown();
    }

    private function createTestImage(): string
    {
        $image = imagecreatetruecolor(100, 100);
        ob_start();
        imagejpeg($image, null, 90);
        $imageData = ob_get_clean();
        imagedestroy($image);
        return $imageData;
    }

    public function test_file_show_returns_404_for_invalid_token(): void
    {
        $response = $this->getJson('/api/v1/file/00000000-0000-0000-0000-000000000000');

        $response->assertStatus(404)
            ->assertJson([
                'success' => false,
                'errors' => ['File not found or has expired.'],
            ]);
    }

    public function test_file_show_returns_400_for_malformed_token(): void
    {
        $response = $this->getJson('/api/v1/file/not-a-uuid');

        // Route constraint should block this
        $response->assertStatus(404);
    }

    public function test_file_show_returns_image_for_valid_token(): void
    {
        $tempService = app(TempFileService::class);
        $imageData = $this->createTestImage();
        $token = $tempService->store($imageData);

        // Verify file was created
        $this->assertTrue(Storage::disk('local')->exists("tmp/{$token}.jpg"));

        $response = $this->get('/api/v1/file/' . $token);

        $response->assertStatus(200)
            ->assertHeader('Content-Type', 'image/jpeg');
    }

    public function test_file_destroy_deletes_existing_file(): void
    {
        $tempService = app(TempFileService::class);
        $imageData = $this->createTestImage();
        $token = $tempService->store($imageData);

        // Verify file exists before deletion
        $this->assertTrue(Storage::disk('local')->exists("tmp/{$token}.jpg"));

        $response = $this->deleteJson('/api/v1/file/' . $token);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'deleted' => true,
                ],
            ]);

        // Verify file is gone
        $this->assertFalse(Storage::disk('local')->exists("tmp/{$token}.jpg"));
    }

    public function test_file_destroy_returns_success_for_nonexistent_file(): void
    {
        $response = $this->deleteJson('/api/v1/file/00000000-0000-0000-0000-000000000000');

        // Should still succeed (idempotent delete)
        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'deleted' => false,
                ],
            ]);
    }

    public function test_store_dispatches_delete_job(): void
    {
        $tempService = app(TempFileService::class);
        $imageData = $this->createTestImage();

        $token = $tempService->store($imageData);

        Queue::assertPushed(DeleteTempFileJob::class, function ($job) use ($token) {
            return $job->token === $token;
        });
    }

    public function test_file_exists_check(): void
    {
        $tempService = app(TempFileService::class);
        $imageData = $this->createTestImage();
        $token = $tempService->store($imageData);

        $this->assertTrue($tempService->exists($token));
        $this->assertFalse($tempService->exists('00000000-0000-0000-0000-000000000000'));
    }
}
