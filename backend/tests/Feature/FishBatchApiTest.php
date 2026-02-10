<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\FishBatch;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FishBatchApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_lists_batches(): void
    {
        FishBatch::factory()->count(2)->create();

        $response = $this->getJson('/api/batches');

        $response
            ->assertOk()
            ->assertJsonCount(2, 'data');
    }

    public function test_it_creates_a_batch(): void
    {
        $payload = [
            'batch_code' => 'FD-500-A',
            'species' => 'Tilapia',
            'weight_kg' => 120.5,
            'start_time' => now()->toISOString(),
            'target_moisture' => 10.5,
            'current_moisture' => 25,
            'status' => 'drying',
            'notes' => 'Initial drying run',
        ];

        $response = $this->postJson('/api/batches', $payload);

        $response
            ->assertCreated()
            ->assertJsonPath('data.batch_code', 'FD-500-A');

        $this->assertDatabaseHas('fish_batches', [
            'batch_code' => 'FD-500-A',
            'species' => 'Tilapia',
        ]);
    }

    public function test_it_updates_a_batch(): void
    {
        $batch = FishBatch::factory()->create([
            'status' => 'pending',
        ]);

        $response = $this->putJson("/api/batches/{$batch->id}", [
            'status' => 'completed',
        ]);

        $response
            ->assertOk()
            ->assertJsonPath('data.status', 'completed');

        $this->assertDatabaseHas('fish_batches', [
            'id' => $batch->id,
            'status' => 'completed',
        ]);
    }

    public function test_it_deletes_a_batch(): void
    {
        $batch = FishBatch::factory()->create();

        $response = $this->deleteJson("/api/batches/{$batch->id}");

        $response->assertNoContent();

        $this->assertDatabaseMissing('fish_batches', [
            'id' => $batch->id,
        ]);
    }
}
