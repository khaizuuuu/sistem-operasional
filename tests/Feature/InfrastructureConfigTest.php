<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class InfrastructureConfigTest extends TestCase
{
    use RefreshDatabase;

    public function test_private_filesystem_disk_points_to_non_public_private_storage(): void
    {
        $diskConfig = config('filesystems.disks.private');

        $this->assertNotNull($diskConfig);
        $this->assertSame('local', $diskConfig['driver']);
        $this->assertSame('private', $diskConfig['visibility']);
        $this->assertSame(storage_path('app/private'), $diskConfig['root']);
        $this->assertFalse(str_starts_with($diskConfig['root'], public_path()));

        Storage::fake('private');
        Storage::disk('private')->put('test/sample.txt', 'rahasia');
        Storage::disk('private')->assertExists('test/sample.txt');
    }

    public function test_database_queue_connection_is_configured(): void
    {
        $connection = config('queue.connections.database');

        $this->assertIsArray($connection);
        $this->assertSame('database', $connection['driver']);
        $this->assertSame('jobs', $connection['table']);
    }
}
