<?php

namespace Database\Factories;

use App\Models\Page;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Pages made from the admin CMS. Fixed pages (home, about) are created by key in PageSeeder.
 *
 * @extends Factory<Page>
 */
class PageFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'key' => null,
            'title' => rtrim(fake()->unique()->sentence(3), '.'),
            'intro' => fake()->sentence(12),
            'body' => fake()->paragraphs(2, true),
            'custom_html' => null,
            'is_published' => true,
            'show_in_menu' => false,
        ];
    }

    public function hidden(): static
    {
        return $this->state(fn (array $attributes) => ['is_published' => false]);
    }

    public function inMenu(): static
    {
        return $this->state(fn (array $attributes) => ['show_in_menu' => true]);
    }
}
