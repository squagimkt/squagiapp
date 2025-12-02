<?php

namespace Database\Factories;

use App\Models\Asaas;
use App\Models\Invoice;
use App\Models\Company;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Asaas>
 */
class AsaasFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'invoice_id' => Invoice::factory(),
            'company_id' => Company::factory(),
            'asaas_payment_id' => 'pay_' . $this->faker->bothify('???########'),
            'asaas_customer_id' => 'cus_' . $this->faker->bothify('???########'),
            'asaas_invoice_url' => $this->faker->url(),
            'status' => $this->faker->randomElement(['PENDING', 'CONFIRMED', 'RECEIVED', 'RECEIVED_IN_CASH', 'OVERDUE', 'CANCELLED']),
            'payload' => [
                'id' => 'pay_' . $this->faker->bothify('???########'),
                'customer' => 'cus_' . $this->faker->bothify('???########'),
                'value' => $this->faker->randomFloat(2, 10, 1000),
                'status' => 'PENDING',
                'description' => 'Fatura de teste',
                'invoiceUrl' => $this->faker->url(),
                'bankSlipUrl' => $this->faker->url(),
            ],
            'link_expires_at' => $this->faker->dateTimeBetween('now', '+15 days'),
        ];
    }

    /**
     * Indicate that the Asaas payment is confirmed.
     */
    public function confirmed(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'CONFIRMED',
        ]);
    }

    /**
     * Indicate that the Asaas payment is received.
     */
    public function received(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'RECEIVED',
        ]);
    }

    /**
     * Indicate that the Asaas payment is expired.
     */
    public function expired(): static
    {
        return $this->state(fn (array $attributes) => [
            'link_expires_at' => $this->faker->dateTimeBetween('-30 days', '-1 day'),
        ]);
    }

    /**
     * Indicate that the Asaas payment is pending.
     */
    public function pending(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'PENDING',
        ]);
    }
}
