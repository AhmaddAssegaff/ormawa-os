<?php

namespace Database\Factories;

use App\Models\FunctionalRole;
use App\Models\Group;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FunctionalRole>
 */
class FunctionalRoleFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'group_id' => Group::factory()->state(['parent_id' => null]),
            'period_id' => null,
            'role_name' => fake()->unique()->word(),
            'jobdesc' => fake()->sentence(),
            'is_group_admin' => false,
            'permissions' => ['upload_documents'],
            'updated_at' => now(),
        ];
    }

    /**
     * functional_roles has no created_at column in the schema, so the
     * model's default timestamp handling would fail on insert.
     */
    public function configure(): static
    {
        return $this->afterMaking(function (FunctionalRole $role): void {
            $role->timestamps = false;
        });
    }

    public function groupAdmin(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_group_admin' => true,
        ]);
    }

    public function withPermissions(array $permissions): static
    {
        return $this->state(fn (array $attributes) => [
            'permissions' => $permissions,
        ]);
    }

    public function forGroup(Group $group): static
    {
        return $this->state(fn (array $attributes) => [
            'group_id' => $group->getKey(),
        ]);
    }
}
