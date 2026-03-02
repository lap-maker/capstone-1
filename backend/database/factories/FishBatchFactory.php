<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<\App\Models\FishBatch>
 */
class FishBatchFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var class-string<\App\Models\FishBatch>
     */
    protected $model = \App\Models\FishBatch::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $species = $this->faker->randomElement([
            'Tilapia',
            'Salmon',
            'Mackerel',
            'Sardine',
        ]);

        return [
            'batch_code' => strtoupper($this->faker->bothify('FD-###-??')),
            'species' => $species,
            'weight_kg' => $this->faker->randomFloat(2, 10, 250),
            'start_time' => $this->faker->dateTimeBetween('-7 days', 'now'),
            'target_moisture' => $this->faker->randomFloat(2, 5, 15),
            'current_moisture' => $this->faker->randomFloat(2, 5, 30),
            'status' => $this->faker->randomElement(['pending', 'drying', 'completed', 'halted']),
            'notes' => $this->faker->optional()->sentence(),
        ];
    }
}
