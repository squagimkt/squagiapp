<?php

namespace Database\Factories;

use App\Models\ColabPayment;
use App\Models\User;
use App\Models\Service;
use App\Models\ServiceArt;
use Illuminate\Database\Eloquent\Factories\Factory;

class ColabPaymentFactory extends Factory
{
    protected $model = ColabPayment::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'service_id' => Service::factory(),
            'service_art_id' => ServiceArt::factory(),
            'value' => $this->faker->numberBetween(100, 2000),
            'status' => $this->faker->randomElement(['pending', 'requested', 'received', 'cancelled']),
        ];
    }
}
