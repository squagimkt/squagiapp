<?php

namespace Database\Factories;

use App\Models\InvoicePayment;
use App\Models\Invoice;
use Illuminate\Database\Eloquent\Factories\Factory;

class InvoicePaymentFactory extends Factory
{
    protected $model = InvoicePayment::class;

    public function definition(): array
    {
        return [
            'invoice_id' => Invoice::factory(),
            'value' => $this->faker->randomFloat(2, 100, 10000),
            'paymentmode' => $this->faker->randomElement(['cash', 'check', 'transfer']),
            'paymentmethod' => $this->faker->randomElement(['money', 'boleto', 'creditcard']),
            'date' => $this->faker->dateTime(),
            'daterecorded' => now(),
            'transactionid' => $this->faker->unique()->uuid(),
            'note' => $this->faker->sentence(),
        ];
    }
}
