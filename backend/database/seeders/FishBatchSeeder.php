<?php

namespace Database\Seeders;

use App\Models\FishBatch;
use Illuminate\Database\Seeder;

class FishBatchSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        if (FishBatch::query()->exists()) {
            return;
        }

        $batches = [
            ['batch_code' => 'FD-101-A', 'species' => 'Tilapia', 'weight_kg' => 120.5, 'status' => 'drying'],
            ['batch_code' => 'FD-102-B', 'species' => 'Salmon', 'weight_kg' => 85.0, 'status' => 'completed'],
            ['batch_code' => 'FD-103-C', 'species' => 'Mackerel', 'weight_kg' => 200.0, 'status' => 'pending'],
            ['batch_code' => 'FD-104-D', 'species' => 'Sardine', 'weight_kg' => 50.25, 'status' => 'drying'],
            ['batch_code' => 'FD-105-E', 'species' => 'Tilapia', 'weight_kg' => 95.0, 'status' => 'completed'],
            ['batch_code' => 'FD-106-F', 'species' => 'Salmon', 'weight_kg' => 110.0, 'status' => 'pending'],
            ['batch_code' => 'FD-107-G', 'species' => 'Mackerel', 'weight_kg' => 75.5, 'status' => 'halted'],
            ['batch_code' => 'FD-108-H', 'species' => 'Sardine', 'weight_kg' => 42.0, 'status' => 'drying'],
            ['batch_code' => 'FD-109-I', 'species' => 'Tilapia', 'weight_kg' => 180.0, 'status' => 'pending'],
            ['batch_code' => 'FD-110-J', 'species' => 'Salmon', 'weight_kg' => 65.75, 'status' => 'completed'],
        ];

        foreach ($batches as $data) {
            FishBatch::create(array_merge($data, [
                'target_moisture' => 10.0,
                'current_moisture' => 20.0,
                'notes' => null,
            ]));
        }
    }
}
