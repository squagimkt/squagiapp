<?php

namespace Database\Factories;

use App\Models\ServiceArt;
use App\Models\Service;
use Illuminate\Database\Eloquent\Factories\Factory;

class ServiceArtFactory extends Factory
{
    protected $model = ServiceArt::class;

    public function definition(): array
    {
        return [
            'service_id' => Service::factory(),
            'type' => $this->faker->randomElement(['custom', 'feed', 'story', 'feed_story']),
            'status' => $this->faker->randomElement(['pending', 'in_progress', 'approved', 'completed']),
            'priority' => $this->faker->randomElement(['low', 'medium', 'high', 'urgent']),
            'width' => $this->faker->numberBetween(50, 500),
            'height' => $this->faker->numberBetween(50, 500),
            'unit' => $this->faker->randomElement(['pixels', 'inches', 'millimeters', 'centimeters', 'meters']),
            'art_quantity' => $this->faker->numberBetween(1, 10),
            'files_path' => null,
        ];
    }
}
