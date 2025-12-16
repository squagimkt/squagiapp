<?php

namespace Database\Factories;

use App\Models\LeadStage;
use Illuminate\Database\Eloquent\Factories\Factory;

class LeadStageFactory extends Factory
{
    protected $model = LeadStage::class;

    public function definition(): array
    {
        return [
            'name' => $this->faker->words(2, true),
            'position' => $this->faker->randomNumber(1),
        ];
    }
}
