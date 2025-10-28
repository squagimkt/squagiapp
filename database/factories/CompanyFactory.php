<?php

namespace Database\Factories;

use App\Models\Company;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Company>
 */
class CompanyFactory extends Factory
{
    protected $model = Company::class;

    public function definition(): array
    {
        return [
            'name' => $this->faker->company(),
            'document' => $this->faker->unique()->numerify('##.###.###/####-##'),
            'email' => $this->faker->unique()->companyEmail(),
            'phone' => $this->faker->phoneNumber(),
            'website' => $this->faker->url(),
            'nicho' => $this->faker->word(),
            'country' => 'BR',
            'state' => 'SP',
            'city' => $this->faker->city(),
            'status' => 1,
        ];
    }
}
