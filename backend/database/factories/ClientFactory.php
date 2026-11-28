<?php

namespace Database\Factories;

use App\Models\Client;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Client>
 */
class ClientFactory extends Factory
{
    protected $model = Client::class;

    public function definition(): array
    {
        return [
            'company_name' => fake()->company(),
            'legal_name' => fake()->company().' Legal',
            'industry' => fake()->randomElement(['Manufacturing', 'Finance', 'Healthcare', 'Technology']),
            'country' => fake()->country(),
            'city' => fake()->city(),
            'address' => fake()->address(),
            'website' => 'https://example.com',
            'company_size' => fake()->randomElement(['1-50', '50-200', '200-500', '500-1000']),
            'employee_count' => fake()->numberBetween(10, 2000),
            'main_contact_name' => fake()->name(),
            'email' => fake()->companyEmail(),
            'telephone' => fake()->phoneNumber(),
            'description' => fake()->sentence(),
            'business_activities' => fake()->sentence(),
            'status' => 'active',
            'created_by' => User::factory(),
        ];
    }
}
