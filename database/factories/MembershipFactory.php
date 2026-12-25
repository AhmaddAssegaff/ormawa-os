<?php

namespace Database\Factories;

use App\Models\Group;
use App\Models\Membership;
use App\Models\Period;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Membership>
 */
class MembershipFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'group_id' => Group::factory()->state(['parent_id' => null]),
            'period_id' => Period::factory(),
            'joined_at' => now(),
        ];
    }

    public function forUser(User $user): static
    {
        return $this->state(fn (array $attributes) => [
            'user_id' => $user->getKey(),
        ]);
    }

    public function inGroup(Group $group): static
    {
        return $this->state(fn (array $attributes) => [
            'group_id' => $group->getKey(),
        ]);
    }

    public function inPeriod(Period $period): static
    {
        return $this->state(fn (array $attributes) => [
            'period_id' => $period->getKey(),
        ]);
    }
}
