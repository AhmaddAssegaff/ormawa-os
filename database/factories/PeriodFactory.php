<?php

namespace Database\Factories;

use App\Models\Group;
use App\Models\Period;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Period>
 */
class PeriodFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $year = fake()->numberBetween(2023, 2030);

        return [
            'group_id' => Group::factory()->state(['parent_id' => null]),
            'name' => "{$year}/".($year + 1),
            'start_time' => now()->year($year)->startOfYear(),
            'end_time' => null,
            'is_active' => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => false,
            'end_time' => now(),
        ]);
    }

    public function forGroup(Group $group): static
    {
        return $this->state(fn (array $attributes) => [
            'group_id' => $group->getKey(),
        ]);
    }
}
