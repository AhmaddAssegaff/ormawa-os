<?php

namespace Database\Factories;

use App\Models\Group;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Group>
 */
class GroupFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->unique()->words(2, true);

        return [
            'parent_id' => null,
            'name' => Str::title($name),
            'abbreviation' => Str::upper(Str::substr(preg_replace('/[^A-Za-z]/', '', $name), 0, 4) ?: 'ORG'),
            'description' => fake()->sentence(),
            'invite_code' => Str::upper(Str::random(8)),
            'logo_url' => null,
        ];
    }

    public function childOf(Group $parent): static
    {
        return $this->state(fn (array $attributes) => [
            'parent_id' => $parent->getKey(),
            'invite_code' => null,
        ]);
    }
}
