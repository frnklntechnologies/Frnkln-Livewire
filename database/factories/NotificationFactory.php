<?php

namespace Database\Factories;

use App\Models\Notification;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Notification>
 */
class NotificationFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'type' => 'system.general',
            'title' => fake()->sentence(3),
            'message' => fake()->paragraph(),
            'icon' => 'IconBell',
            'level' => 'info',
            'data' => ['sample_key' => 'sample_value'],
            'action_url' => '/dashboard',
            'plugin' => null,
            'entity_type' => null,
            'entity_id' => null,
            'read_at' => null,
        ];
    }

    /**
     * Mark as read.
     */
    public function read(): static
    {
        return $this->state(fn (array $attributes) => [
            'read_at' => now(),
        ]);
    }

    /**
     * Mark as unread.
     */
    public function unread(): static
    {
        return $this->state(fn (array $attributes) => [
            'read_at' => null,
        ]);
    }
}
