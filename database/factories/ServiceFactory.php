<?php

namespace Database\Factories;

use App\Models\Service;
use App\Models\Company;
use App\Models\Lead;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class ServiceFactory extends Factory
{
    protected $model = Service::class;

    public function definition(): array
    {
        return [
            'company_id' => Company::factory(),
            'collaborator_id' => User::factory(),
            'user_id' => User::factory(),
            'status' => $this->faker->randomElement(['pending', 'in_progress', 'approved', 'completed', 'cancelled']),
            'type' => $this->faker->randomElement(['logo', 'art']),
            'credits_spent' => $this->faker->numberBetween(0, 100),
        ];
    }
}
