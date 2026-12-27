<?php

namespace Database\Factories;

use App\Models\Attachment;
use App\Models\Group;
use App\Models\Period;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Attachment>
 */
class AttachmentFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'group_id' => Group::factory()->state(['parent_id' => null]),
            'period_id' => Period::factory(),
            'name' => fake()->words(3, true),
            'file_url' => 'attachments/sample.pdf',
            'category' => 'AD/ART',
            'visibility' => 'org_wide',
            'uploaded_by_id' => User::factory(),
            'mime_type' => 'application/pdf',
            'file_size' => 1024,
        ];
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

    public function visibility(string $visibility): static
    {
        return $this->state(fn (array $attributes) => [
            'visibility' => $visibility,
        ]);
    }
}
