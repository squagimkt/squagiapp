<?php

namespace Database\Factories;

use App\Models\ExpenseCategory;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ExpenseCategory>
 */
class ExpenseCategoryFactory extends Factory
{
    protected $model = ExpenseCategory::class;

    public function definition(): array
    {
        return [
            'name' => ucfirst($this->faker->unique()->sentence(2)),
            'description' => $this->faker->optional()->sentence(),
            'category_id' => null,
        ];
    }
}
