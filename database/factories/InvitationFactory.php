<?php

namespace Database\Factories;

use App\Models\Group;
use App\Models\Invitation;
use App\Models\Period;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Invitation>
 */
class InvitationFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'email' => fake()->unique()->safeEmail(),
            'group_id' => Group::factory()->state(['parent_id' => null]),
            'period_id' => Period::factory(),
            'functional_role_id' => null,
            'invited_by' => User::factory(),
            'token' => Str::random(40),
            'expires_at' => now()->addWeek(),
            'accepted_at' => null,
        ];
    }

    public function accepted(): static
    {
        return $this->state(fn (array $attributes) => [
            'accepted_at' => now(),
        ]);
    }

    public function expired(): static
    {
        return $this->state(fn (array $attributes) => [
            'expires_at' => now()->subDay(),
        ]);
    }
}
