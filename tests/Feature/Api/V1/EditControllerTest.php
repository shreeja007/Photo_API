<?php

declare(strict_types=1);

namespace Tests\Feature\Api\V1;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Feature tests for the Edit API endpoint.
 */
class EditControllerTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    public function test_edit_requires_photo(): void
    {
        $response = $this->postJson('/api/v1/edit', [
            'operation' => 'rotate',
            'degrees' => 90,
        ]);

        $response->assertStatus(422)
            ->assertJson([
                'success' => false,
            ]);
    }

    public function test_edit_requires_operation(): void
    {
        $file = UploadedFile::fake()->image('photo.jpg', 400, 514);

        $response = $this->postJson('/api/v1/edit', [
            'photo' => $file,
        ]);

        $response->assertStatus(422)
            ->assertJson([
                'success' => false,
            ]);
    }

    public function test_edit_rotate_90(): void
    {
        $file = UploadedFile::fake()->image('photo.jpg', 400, 514);

        $response = $this->postJson('/api/v1/edit', [
            'photo' => $file,
            'operation' => 'rotate',
            'degrees' => 90,
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'operation' => 'rotate',
                ],
            ]);
    }

    public function test_edit_rotate_invalid_degrees(): void
    {
        $file = UploadedFile::fake()->image('photo.jpg', 400, 514);

        $response = $this->postJson('/api/v1/edit', [
            'photo' => $file,
            'operation' => 'rotate',
            'degrees' => 45, // Not allowed
        ]);

        $response->assertStatus(422);
    }

    public function test_edit_flip_horizontal(): void
    {
        $file = UploadedFile::fake()->image('photo.jpg', 400, 514);

        $response = $this->postJson('/api/v1/edit', [
            'photo' => $file,
            'operation' => 'flip',
            'direction' => 'horizontal',
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'operation' => 'flip',
                ],
            ]);
    }

    public function test_edit_flip_vertical(): void
    {
        $file = UploadedFile::fake()->image('photo.jpg', 400, 514);

        $response = $this->postJson('/api/v1/edit', [
            'photo' => $file,
            'operation' => 'flip',
            'direction' => 'vertical',
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
            ]);
    }

    public function test_edit_blackandwhite(): void
    {
        $file = UploadedFile::fake()->image('photo.jpg', 400, 514);

        $response = $this->postJson('/api/v1/edit', [
            'photo' => $file,
            'operation' => 'blackandwhite',
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'operation' => 'blackandwhite',
                ],
            ]);
    }

    public function test_edit_crop(): void
    {
        $file = UploadedFile::fake()->image('photo.jpg', 400, 514);

        $response = $this->postJson('/api/v1/edit', [
            'photo' => $file,
            'operation' => 'crop',
            'x' => 10,
            'y' => 10,
            'width' => 200,
            'height' => 300,
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'operation' => 'crop',
                ],
            ]);
    }

    public function test_edit_rejects_invalid_operation(): void
    {
        $file = UploadedFile::fake()->image('photo.jpg', 400, 514);

        $response = $this->postJson('/api/v1/edit', [
            'photo' => $file,
            'operation' => 'filter', // Not allowed
        ]);

        $response->assertStatus(422);
    }
}
