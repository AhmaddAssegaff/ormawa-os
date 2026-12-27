<?php

namespace App\Http\Controllers\Workspace;

use App\Http\Controllers\Controller;
use App\Http\Requests\Workspace\StoreGroupRequest;
use App\Models\Group;
use App\Models\Membership;
use App\Models\Period;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class GroupController extends Controller
{
    public function store(StoreGroupRequest $request, Group $organization): RedirectResponse
    {
        $data = $request->validated();

        $parent = ! empty($data['parent_id'])
            ? $this->groupInOrg($organization, $data['parent_id'])
            : $organization;

        Gate::forUser($request->user())->authorize('create', [Group::class, $organization, $parent]);

        $group = Group::create([
            'parent_id' => $parent->id,
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'abbreviation' => $data['abbreviation'] ?? null,
        ]);

        return redirect()->route('workspace.struktur', ['organization' => $organization, 'group' => $group->id])
            ->with('status', 'Divisi berhasil ditambahkan.');
    }

    public function update(StoreGroupRequest $request, Group $organization, Group $group): RedirectResponse
    {
        $this->assertInOrg($organization, $group);
        Gate::forUser($request->user())->authorize('update', [$group, $organization]);

        $data = $request->validated();

        $parentId = $group->parent_id;
        if (array_key_exists('parent_id', $data)) {
            $parentId = ! empty($data['parent_id'])
                ? $this->groupInOrg($organization, $data['parent_id'])->id
                : $organization->id;

            if ($parentId === $group->id || ($group->isRoot() ? false : in_array($parentId, $group->subtreeIds(), true))) {
                throw ValidationException::withMessages([
                    'parent_id' => 'Divisi tidak dapat menjadi induk bagi dirinya sendiri.',
                ]);
            }
        }

        $group->forceFill([
            'name' => $data['name'],
            'description' => $data['description'] ?? $group->description,
            'abbreviation' => $data['abbreviation'] ?? $group->abbreviation,
            'parent_id' => $group->isRoot() ? null : $parentId,
        ])->save();

        return redirect()->route('workspace.struktur', ['organization' => $organization, 'group' => $group->id])
            ->with('status', 'Divisi berhasil diperbarui.');
    }

    public function destroy(Group $organization, Group $group): RedirectResponse
    {
        $this->assertInOrg($organization, $group);
        Gate::forUser(request()->user())->authorize('delete', [$group, $organization]);

        abort_if($group->isRoot(), 422, 'Organisasi utama tidak dapat dihapus.');

        if ($group->children()->exists()) {
            throw ValidationException::withMessages([
                'group' => 'Divisi tidak dapat dihapus karena masih memiliki sub-divisi.',
            ]);
        }

        $activePeriod = Period::activeFor($organization);
        if ($activePeriod && Membership::where('group_id', $group->id)->where('period_id', $activePeriod->id)->exists()) {
            throw ValidationException::withMessages([
                'group' => 'Divisi tidak dapat dihapus karena masih memiliki anggota pada periode aktif.',
            ]);
        }

        $parentId = $group->parent_id;
        $group->delete();

        return redirect()->route('workspace.struktur', ['organization' => $organization, 'group' => $parentId])
            ->with('status', 'Divisi berhasil dihapus.');
    }

    private function groupInOrg(Group $organization, string $groupId): Group
    {
        $group = Group::find($groupId);
        abort_if(! $group || $group->root()->id !== $organization->id, 422, 'Divisi tidak termasuk dalam organisasi ini.');

        return $group;
    }

    private function assertInOrg(Group $organization, Group $group): void
    {
        abort_if($group->root()->id !== $organization->id, 404, 'Divisi tidak ditemukan dalam organisasi ini.');
    }
}
