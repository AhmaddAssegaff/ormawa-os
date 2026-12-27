<?php

namespace Database\Factories;

use App\Models\FunctionalRole;
use App\Models\Membership;
use App\Models\MembershipRole;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MembershipRole>
 */
class MembershipRoleFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'membership_id' => Membership::factory(),
            'functional_role_id' => FunctionalRole::factory(),
            'assigned_at' => now(),
        ];
    }

    /**
     * MembershipRole (Pivot) has no explicit $table in the model, so prevent
     * it from guessing "membership_role" instead of "membership_roles".
     */
    public function configure(): static
    {
        return $this->afterMaking(function (MembershipRole $membershipRole): void {
            $membershipRole->setTable('membership_roles');
        });
    }
}
