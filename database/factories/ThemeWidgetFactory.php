<?php

namespace Database\Factories;

use App\Models\ThemeWidget;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ThemeWidget>
 */
class ThemeWidgetFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'theme' => 'landor',
            'sidebar' => 'blog_sidebar',
            'widget' => 'text',
            'position' => 0,
            'settings' => ['title' => fake()->words(2, true), 'text' => fake()->sentence()],
        ];
    }

    /**
     * A widget of the given type with the given settings.
     *
     * @param  array<string, mixed>  $settings
     */
    public function widget(string $type, array $settings = []): static
    {
        return $this->state(fn (): array => ['widget' => $type, 'settings' => $settings]);
    }

    public function in(string $theme, string $sidebar): static
    {
        return $this->state(fn (): array => ['theme' => $theme, 'sidebar' => $sidebar]);
    }
}
