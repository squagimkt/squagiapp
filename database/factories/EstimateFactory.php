<?php

namespace Database\Factories;

use App\Models\Estimate;
use App\Models\Lead;
use App\Models\Company;
use App\Enums\StatusEnum;
use Illuminate\Database\Eloquent\Factories\Factory;

class EstimateFactory extends Factory
{
    protected $model = Estimate::class;

    public function definition(): array
    {
        return [
            'lead_id' => Lead::factory(),
            'company_id' => Company::factory(),
            'status' => StatusEnum::ESTIMATE_PENDING,
            'total' => $this->faker->randomFloat(2, 100, 10000),
            'date' => now(),
            'duedate' => now()->addDays(30),
            'admin_note' => $this->faker->optional()->sentence(),
        ];
    }

    public function accepted()
    {
        return $this->state(function (array $attributes) {
            return [
                'status' => StatusEnum::ESTIMATE_ACCEPTED,
            ];
        });
    }
}
