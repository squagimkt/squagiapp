<?php

namespace Database\Factories;

use App\Models\CompanyKey;
use App\Models\Company;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\CompanyKey>
 */
class CompanyKeyFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $type = $this->faker->randomElement(['simple', 'ftps', 'ssh', 'smtp', 'api', 'database']);

        return [
            'company_id' => Company::factory(),
            'name' => $this->faker->words(3, true),
            'type' => $type,
            'description' => $this->faker->sentence(),
            'host' => $this->getHostByType($type),
            'port' => $this->getPortByType($type),
            'login' => $this->faker->userName(),
            'password' => 'password123',
            'credentials' => $this->getCredentialsByType($type),
            'is_active' => $this->faker->boolean(90),
            'created_by' => User::factory(),
            'updated_by' => null,
        ];
    }

    /**
     * Get host based on type
     */
    private function getHostByType(string $type): ?string
    {
        return match ($type) {
            'simple' => $this->faker->url(),
            'ftps' => $this->faker->domainName(),
            'ssh' => $this->faker->domainName(),
            'smtp' => $this->faker->domainName(),
            'database' => $this->faker->domainName(),
            'api' => null,
            default => null,
        };
    }

    /**
     * Get port based on type
     */
    private function getPortByType(string $type): ?int
    {
        return match ($type) {
            'ftps' => 21,
            'ssh' => 22,
            'smtp' => 587,
            'database' => 3306,
            default => null,
        };
    }

    /**
     * Get credentials JSON based on type
     */
    private function getCredentialsByType(string $type): ?array
    {
        return match ($type) {
            'api' => [
                'api_key' => 'sk_' . $this->faker->sha256(),
                'api_secret' => $this->faker->sha256(),
                'base_url' => $this->faker->url(),
            ],
            default => null,
        };
    }

    /**
     * Mark as active
     */
    public function active(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => true,
        ]);
    }

    /**
     * Mark as inactive
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => false,
        ]);
    }

    /**
     * Create a simple type key
     */
    public function simple(): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => 'simple',
            'host' => $this->faker->url(),
            'port' => null,
            'credentials' => null,
        ]);
    }

    /**
     * Create an API type key
     */
    public function api(): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => 'api',
            'host' => null,
            'port' => null,
            'login' => null,
            'credentials' => [
                'api_key' => 'sk_' . $this->faker->sha256(),
                'api_secret' => $this->faker->sha256(),
                'base_url' => $this->faker->url(),
            ],
        ]);
    }
}
