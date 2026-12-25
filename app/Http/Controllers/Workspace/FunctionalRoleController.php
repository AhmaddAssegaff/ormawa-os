<?php

namespace App\Http\Controllers\Workspace;

use App\Http\Controllers\Controller;
use App\Http\Requests\Workspace\StoreFunctionalRoleRequest;
use App\Models\FunctionalRole;
use App\Models\Group;
use App\Models\Membership;
use App\Models\Period;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class FunctionalRoleController extends Controller
{
    public function store(StoreFunctionalRoleRequest $request, Group $organization): RedirectResponse
    {
        $data = $request->validated();
        $group = $this->groupInOrg($organization, $data['group_id']);

        Gate::forUser($request->user())->authorize('create', [FunctionalRole::class, $organization, $group]);

        FunctionalRole::create([
            'group_id' => $group->id,
            'period_id' => Period::activeFor($organization)?->id,
            'role_name' => $data['role_name'],
            'jobdesc' => $data['jobdesc'] ?? null,
            'is_group_admin' => $request->boolean('is_group_admin'),
            'permissions' => array_values(array_intersect($data['permissions'] ?? [], FunctionalRole::PERMISSIONS)),
        ]);

        return redirect()->route('workspace.struktur', ['organization' => $organization, 'group' => $group->id])
            ->with('status', 'Jabatan fungsional berhasil dibuat.');
    }

    public function update(StoreFunctionalRoleRequest $request, Group $organization, FunctionalRole $role): RedirectResponse
    {
        $this->assertRoleInOrg($organization, $role);
        Gate::forUser($request->user())->authorize('update', [$role, $organization]);

        $data = $request->validated();
        $group = $this->groupInOrg($organization, $data['group_id']);

        $role->forceFill([
            'group_id' => $group->id,
            'role_name' => $data['role_name'],
            'jobdesc' => $data['jobdesc'] ?? null,
            'is_group_admin' => $request->boolean('is_group_admin'),
            'permissions' => array_values(array_intersect($data['permissions'] ?? [], FunctionalRole::PERMISSIONS)),
        ])->save();

        return redirect()->route('workspace.struktur', ['organization' => $organization, 'group' => $group->id])
            ->with('status', 'Jabatan fungsional berhasil diperbarui.');
    }

    public function destroy(Group $organization, FunctionalRole $role): RedirectResponse
    {
        $this->assertRoleInOrg($organization, $role);
        Gate::forUser(request()->user())->authorize('delete', [$role, $organization]);

        $activePeriod = Period::activeFor($organization);
        $assigned = Membership::query()
            ->whereHas('functionalRoles', fn ($q) => $q->where('functional_role_id', $role->id))
            ->when($activePeriod, fn ($q) => $q->where('period_id', $activePeriod->id))
            ->exists();

        if ($assigned) {
            throw ValidationException::withMessages([
                'role' => 'Jabatan fungsional tidak dapat dihapus karena masih dimiliki anggota pada periode aktif.',
            ]);
        }

        $groupId = $role->group_id;
        $role->delete();

        return redirect()->route('workspace.struktur', ['organization' => $organization, 'group' => $groupId])
            ->with('status', 'Jabatan fungsional berhasil dihapus.');
    }

    private function groupInOrg(Group $organization, string $groupId): Group
    {
        $group = Group::find($groupId);
        abort_if(! $group || $group->root()->id !== $organization->id, 422, 'Divisi tidak termasuk organisasi ini.');

        return $group;
    }

    private function assertRoleInOrg(Group $organization, FunctionalRole $role): void
    {
        abort_if($role->group?->root()->id !== $organization->id, 404, 'Jabatan fungsional tidak ditemukan.');
    }
}
