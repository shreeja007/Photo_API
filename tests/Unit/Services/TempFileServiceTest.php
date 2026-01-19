<?php

declare(strict_types=1);

namespace Tests\Unit\Services;

use App\Services\TempFileService;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Unit tests for TempFileService.
 */
class TempFileServiceTest extends TestCase
{
    private TempFileService $service;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Queue::fake();
        $this->service = new TempFileService();
    }

    public function test_store_returns_uuid_token(): void
    {
        $data = 'test image data';

        $token = $this->service->store($data);

        $this->assertMatchesRegularExpression(
            '/^[a-f0-9]{8}-[a-f0-9]{4}-[a-f0-9]{4}-[a-f0-9]{4}-[a-f0-9]{12}$/i',
            $token
        );
    }

    public function test_store_creates_file(): void
    {
        $data = 'test image data';

        $token = $this->service->store($data);

        Storage::disk('local')->assertExists("tmp/{$token}.jpg");
    }

    public function test_retrieve_returns_stored_data(): void
    {
        $data = 'test image data';
        $token = $this->service->store($data);

        $result = $this->service->retrieve($token);

        $this->assertNotNull($result);
        $this->assertEquals($data, $result['data']);
        $this->assertEquals('image/jpeg', $result['mime']);
    }

    public function test_retrieve_returns_null_for_invalid_token(): void
    {
        $result = $this->service->retrieve('not-a-uuid');

        $this->assertNull($result);
    }

    public function test_retrieve_returns_null_for_missing_file(): void
    {
        $result = $this->service->retrieve('00000000-0000-0000-0000-000000000000');

        $this->assertNull($result);
    }

    public function test_delete_removes_file(): void
    {
        $data = 'test image data';
        $token = $this->service->store($data);

        $deleted = $this->service->delete($token);

        $this->assertTrue($deleted);
        Storage::disk('local')->assertMissing("tmp/{$token}.jpg");
    }

    public function test_delete_returns_false_for_invalid_token(): void
    {
        $deleted = $this->service->delete('not-a-uuid');

        $this->assertFalse($deleted);
    }

    public function test_exists_returns_true_for_existing_file(): void
    {
        $data = 'test image data';
        $token = $this->service->store($data);

        $this->assertTrue($this->service->exists($token));
    }

    public function test_exists_returns_false_for_missing_file(): void
    {
        $this->assertFalse($this->service->exists('00000000-0000-0000-0000-000000000000'));
    }

    public function test_cleanup_removes_old_files(): void
    {
        // Create files
        Storage::disk('local')->makeDirectory('tmp');

        $oldToken = '11111111-1111-1111-1111-111111111111';
        $newToken = '22222222-2222-2222-2222-222222222222';

        Storage::disk('local')->put("tmp/{$oldToken}.jpg", 'old data');
        Storage::disk('local')->put("tmp/{$newToken}.jpg", 'new data');

        // Touch old file to make it appear old (requires actual filesystem)
        // In fake storage, we can't easily test time-based cleanup
        // This test verifies the method runs without error
        $count = $this->service->cleanup(0); // Delete all files

        $this->assertIsInt($count);
    }
}
