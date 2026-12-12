<?php

namespace Database\Factories;

use App\Enums\PartnerType;
use App\Models\Partner;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Partner>
 */
class PartnerFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => 'SMK '.fake()->unique()->lastName(),
            'type' => PartnerType::School,
            'description' => fake()->sentence(12),
            'logo' => null,
            'website_url' => null,
            'sort_order' => fake()->numberBetween(0, 20),
            'is_published' => true,
        ];
    }

    public function collaborator(): static
    {
        return $this->state(fn (array $attributes) => [
            'name' => fake()->unique()->company(),
            'type' => PartnerType::Collaborator,
        ]);
    }

    public function hidden(): static
    {
        return $this->state(fn (array $attributes) => ['is_published' => false]);
    }
}
