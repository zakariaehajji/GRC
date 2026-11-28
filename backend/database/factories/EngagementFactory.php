<?php

namespace Database\Factories;

use App\Models\Client;
use App\Models\Engagement;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Engagement>
 */
class EngagementFactory extends Factory
{
    protected $model = Engagement::class;

    public function definition(): array
    {
        return [
            'client_id' => Client::factory(),
            'reference' => 'ENG-'.fake()->unique()->numerify('2026-####'),
            'title' => fake()->sentence(3),
            'engagement_type' => fake()->randomElement([
                'Complete GRC assessment',
                'ISO 27001 readiness assessment',
                'Cybersecurity audit',
                'Risk assessment',
                'Compliance assessment',
            ]),
            'description' => fake()->paragraph(),
            'objectives' => fake()->sentence(),
            'scope' => fake()->sentence(),
            'exclusions' => fake()->sentence(),
            'start_date' => now()->toDateString(),
            'expected_end_date' => now()->addMonth()->toDateString(),
            'consultant_id' => User::factory(),
            'methodology' => 'Interview and evidence-based assessment',
            'selected_frameworks' => ['ISO/IEC 27001:2022'],
            'status' => 'draft',
            'created_by' => User::factory(),
        ];
    }
}
