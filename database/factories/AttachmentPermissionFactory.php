<?php

namespace Database\Factories;

use App\Models\Attachment;
use App\Models\AttachmentPermission;
use App\Models\FunctionalRole;
use App\Models\Group;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AttachmentPermission>
 */
class AttachmentPermissionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'attachment_id' => Attachment::factory(),
            'target_group_id' => Group::factory()->state(['parent_id' => null]),
            'target_role_id' => null,
            'target_user_id' => null,
            'access_level' => 'view',
        ];
    }

    public function forGroup(Group $group): static
    {
        return $this->state(fn (array $attributes) => [
            'target_group_id' => $group->getKey(),
            'target_role_id' => null,
            'target_user_id' => null,
        ]);
    }

    public function forRole(FunctionalRole $role): static
    {
        return $this->state(fn (array $attributes) => [
            'target_group_id' => null,
            'target_role_id' => $role->getKey(),
            'target_user_id' => null,
        ]);
    }

    public function forUser(User $user): static
    {
        return $this->state(fn (array $attributes) => [
            'target_group_id' => null,
            'target_role_id' => null,
            'target_user_id' => $user->getKey(),
        ]);
    }

    public function editAccess(): static
    {
        return $this->state(fn (array $attributes) => [
            'access_level' => 'edit',
        ]);
    }
}
