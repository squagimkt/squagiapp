<?php

namespace Database\Factories;

use App\Models\Lead;
use App\Models\LeadStage;
use Illuminate\Database\Eloquent\Factories\Factory;

class LeadFactory extends Factory
{
    protected $model = Lead::class;

    public function definition(): array
    {
        return [
            'first_name' => $this->faker->firstName(),
            'last_name' => $this->faker->lastName(),
            'email' => $this->faker->unique()->safeEmail(),
            'whatsapp' => $this->faker->phoneNumber(),
            'phone' => $this->faker->phoneNumber(),
            'stage_id' => LeadStage::first() ?? LeadStage::factory(),
            'company_name' => $this->faker->company(),
            'company_document' => $this->faker->numerify('##############'),
            'company_email' => $this->faker->unique()->safeEmail(),
            'company_phone' => $this->faker->phoneNumber(),
            'company_niche' => $this->faker->word(),
            'company_state' => 'MG',
            'company_city' => $this->faker->city(),
            'notes' => $this->faker->sentence(),
        ];
    }
}
