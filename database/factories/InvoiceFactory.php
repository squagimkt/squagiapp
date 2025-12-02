<?php

namespace Database\Factories;

use App\Models\Invoice;
use App\Models\Company;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class InvoiceFactory extends Factory
{
    protected $model = Invoice::class;

    public function definition(): array
    {
        $company = Company::factory()->create();
        $total = $this->faker->randomFloat(2, 50, 5000);
        $today = now();
        
        return [
            'company_id' => $company->id,
            'type' => 'Avulso',
            'hash' => Str::random(64),
            'date' => $today->toDateString(),
            'duedate' => $today->addDays($this->faker->numberBetween(1, 30))->toDateString(),
            'subtotal' => $total,
            'total_tax' => 0,
            'coupon_discount' => 0,
            'total' => $total,
            'value' => $total,
            'status' => 'Pendente',
            'clientnote' => $this->faker->sentence(),
        ];
    }

    public function pending(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'Pendente',
        ]);
    }

    public function paid(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'Pago',
        ]);
    }

    public function cancelled(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'Cancelado',
        ]);
    }
}
