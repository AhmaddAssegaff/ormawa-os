<?php

namespace App\Services;

use App\Models\FunctionalRole;
use App\Models\Group;
use App\Models\Membership;
use App\Models\Period;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class HandoverService
{
    /**
     * Close the active period, copy functional-role templates to a new
     * active period, and install the successor as Ketua Umum there.
     * Caller must already be authorized as Ketum (policy).
     */
    public function execute(Period $active, string $newName, User $successor, ?User $actor = null): Period
    {
        $root = $active->group_id && ($rootGroup = Group::find($active->group_id)) && ! $rootGroup->isRoot()
            ? $rootGroup->root()
            : Group::find($active->group_id);

        abort_if(! $root, 404, 'Organisasi tidak ditemukan.');

        return DB::transaction(function () use ($active, $newName, $successor, $root, $actor) {
            $now = now();

            $active->forceFill([
                'end_time' => $now,
                'is_active' => false,
            ])->save();

            $newPeriod = Period::create([
                'group_id' => $root->id,
                'name' => $newName,
                'start_time' => $now,
                'end_time' => null,
                'is_active' => true,
            ]);

            // Copy templates: roles of the old period, plus legacy null-period
            // roles in this org (only those whose group belongs to the root).
            $orgGroupIds = $root->subtreeIds();
            $templates = FunctionalRole::query()
                ->whereIn('group_id', $orgGroupIds)
                ->where(fn ($q) => $q->where('period_id', $active->id)->orWhereNull('period_id'))
                ->get();

            $copied = collect();
            $roleMap = [];
            foreach ($templates as $template) {
                // Skip null-period templates already replaced by a period-specific copy.
                if ($template->period_id === null && $templates->contains(
                    fn ($t) => $t->period_id === $active->id
                        && $t->group_id === $template->group_id
                        && $t->role_name === $template->role_name
                )) {
                    continue;
                }

                $copy = FunctionalRole::create([
                    'group_id' => $template->group_id,
                    'period_id' => $newPeriod->id,
                    'role_name' => $template->role_name,
                    'jobdesc' => $template->jobdesc,
                    'is_group_admin' => $template->is_group_admin,
                    'permissions' => $template->permissions ?? [],
                ]);
                $copied->push($copy);
                $roleMap[$template->id] = $copy;
            }

            // Identify the Ketum template: the actor's root role carrying
            // 'handover', else any copied root role with 'handover'.
            $ketumCopy = null;
            if ($actor) {
                $actorRoleIds = Membership::query()
                    ->where('user_id', $actor->id)
                    ->where('period_id', $active->id)
                    ->where('group_id', $root->id)
                    ->with('functionalRoles')
                    ->get()
                    ->flatMap(fn ($m) => $m->functionalRoles)
                    ->filter(fn (FunctionalRole $r) => in_array('handover', $r->permissions ?? [], true))
                    ->pluck('id');

                foreach ($actorRoleIds as $oldId) {
                    if (isset($roleMap[$oldId])) {
                        $ketumCopy = $roleMap[$oldId];
                        break;
                    }
                }
            }

            $ketumCopy ??= $copied->first(
                fn (FunctionalRole $r) => $r->group_id === $root->id
                    && in_array('handover', $r->permissions ?? [], true)
            );

            if (! $ketumCopy) {
                $ketumCopy = FunctionalRole::create([
                    'group_id' => $root->id,
                    'period_id' => $newPeriod->id,
                    'role_name' => 'Ketua Umum',
                    'jobdesc' => null,
                    'is_group_admin' => true,
                    'permissions' => FunctionalRole::PERMISSIONS,
                ]);
            }

            $membership = Membership::firstOrCreate(
                [
                    'user_id' => $successor->id,
                    'group_id' => $root->id,
                    'period_id' => $newPeriod->id,
                ],
                ['joined_at' => $now],
            );

            $membership->functionalRoles()->syncWithoutDetaching([
                $ketumCopy->id => ['assigned_at' => $now],
            ]);

            return $newPeriod;
        });
    }

    public function successorFromEmail(string $email): User
    {
        $user = User::whereRaw('LOWER(email) = ?', [mb_strtolower(trim($email))])->first();

        if (! $user) {
            throw ValidationException::withMessages([
                'successor_email' => 'Email Ketua Umum penerus belum terdaftar. Pengguna harus mendaftar terlebih dahulu.',
            ]);
        }

        return $user;
    }
}
