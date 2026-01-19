<?php

declare(strict_types=1);

namespace Tests\Feature\Api\V1;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Feature tests for the Autofix API endpoint.
 */
class AutofixControllerTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    public function test_autofix_requires_photo(): void
    {
        $response = $this->postJson('/api/v1/autofix');

        $response->assertStatus(422)
            ->assertJson([
                'success' => false,
                'errors' => ['Please upload a photo.'],
            ]);
    }

    public function test_autofix_crops_to_correct_ratio(): void
    {
        // Create a wide image that needs cropping but within safety threshold
        // Safety threshold is 30%, so use dimensions that require less than 30% removal
        $file = UploadedFile::fake()->image('photo.jpg', 440, 500);

        $response = $this->postJson('/api/v1/autofix', [
            'photo' => $file,
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
            ])
            ->assertJsonStructure([
                'success',
                'data' => ['token', 'message', 'changes_made'],
                'errors',
                'meta' => ['download_url', 'expires_in_seconds'],
            ]);

        $this->assertNotEmpty($response->json('data.token'));
    }

    public function test_autofix_returns_token_for_already_correct_photo(): void
    {
        // Create image with correct 7:9 ratio
        $file = UploadedFile::fake()->image('photo.jpg', 350, 450);

        $response = $this->postJson('/api/v1/autofix', [
            'photo' => $file,
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'changes_made' => false,
                ],
            ]);
    }

    public function test_autofix_rejects_aggressive_crop(): void
    {
        // Create very wide image that would need >30% crop
        $file = UploadedFile::fake()->image('photo.jpg', 1000, 300);

        $response = $this->postJson('/api/v1/autofix', [
            'photo' => $file,
        ]);

        $response->assertStatus(422)
            ->assertJson([
                'success' => false,
            ])
            ->assertJsonPath('meta.action_required', 'manual_crop');
    }
}
