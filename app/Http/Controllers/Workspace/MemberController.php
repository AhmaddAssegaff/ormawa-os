<?php

namespace App\Http\Controllers\Workspace;

use App\Http\Controllers\Controller;
use App\Http\Requests\Workspace\InviteMemberRequest;
use App\Models\FunctionalRole;
use App\Models\Group;
use App\Models\Invitation;
use App\Models\Membership;
use App\Models\Period;
use App\Models\User;
use App\Notifications\OrganizationInvitation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class MemberController extends Controller
{
    public function store(InviteMemberRequest $request, Group $organization): RedirectResponse
    {
        $data = $request->validated();
        $email = mb_strtolower(trim($data['email']));

        $targetGroup = Group::findOrFail($data['group_id']);
        abort_if($targetGroup->root()->id !== $organization->id, 422, 'Divisi tujuan tidak termasuk organisasi ini.');

        Gate::forUser($request->user())
            ->authorize('create', [Membership::class, $organization, $targetGroup]);

        $activePeriod = Period::activeFor($organization);
        abort_if(! $activePeriod, 422, 'Organisasi ini belum memiliki periode aktif.');

        $roleId = $data['functional_role_id'] ?? null;
        if ($roleId) {
            $role = FunctionalRole::findOrFail($roleId);
            abort_if($role->group?->root()->id !== $organization->id, 422, 'Jabatan fungsional tidak termasuk organisasi ini.');
        }

        $existingUser = User::whereRaw('LOWER(email) = ?', [$email])->first();

        if ($existingUser) {
            $membership = Membership::firstOrCreate(
                [
                    'user_id' => $existingUser->id,
                    'group_id' => $targetGroup->id,
                    'period_id' => $activePeriod->id,
                ],
                ['joined_at' => now()],
            );

            if ($roleId) {
                $membership->functionalRoles()->syncWithoutDetaching([
                    $roleId => ['assigned_at' => now()],
                ]);
            }

            return redirect()->back()->with('status', 'Anggota berhasil ditambahkan.');
        }

        $invitation = Invitation::create([
            'email' => $email,
            'group_id' => $targetGroup->id,
            'period_id' => $activePeriod->id,
            'functional_role_id' => $roleId,
            'invited_by' => $request->user()->id,
            'token' => Str::random(48),
            'expires_at' => now()->addDays(7),
        ]);

        try {
            $existingUser?->notify(new OrganizationInvitation($invitation));
            // Unknown email: notify via mail channel to the address itself
            // (log mailer in dev never fails the request).
            \Illuminate\Support\Facades\Notification::route('mail', $email)
                ->notify(new OrganizationInvitation($invitation));
        } catch (\Throwable) {
            // Invitation persisted; mail failure (e.g. mailer down) must not
            // fail the invite flow.
        }

        return redirect()->back()->with('status', 'Undangan berhasil dikirim ke '.$email.'.');
    }

    public function update(Request $request, Group $organization, Membership $membership): RedirectResponse
    {
        $this->assertMembershipInOrg($organization, $membership);
        Gate::forUser($request->user())->authorize('update', [$membership, $organization]);

        $data = $request->validate([
            'functional_role_ids' => ['nullable', 'array'],
            'functional_role_ids.*' => ['exists:functional_roles,id'],
        ], [
            'functional_role_ids.*.exists' => 'Jabatan fungsional tidak ditemukan.',
        ]);

        $roleIds = collect($data['functional_role_ids'] ?? [])
            ->filter()
            ->unique()
            ->values();

        // Only roles belonging to this organization may be assigned.
        $validIds = FunctionalRole::query()
            ->whereIn('id', $roleIds)
            ->whereIn('group_id', $organization->subtreeIds())
            ->pluck('id');

        if ($validIds->count() !== $roleIds->count()) {
            throw ValidationException::withMessages([
                'functional_role_ids' => 'Ada jabatan fungsional yang bukan milik organisasi ini.',
            ]);
        }

        $sync = [];
        foreach ($validIds as $id) {
            $sync[$id] = ['assigned_at' => now()];
        }
        $membership->functionalRoles()->sync($sync);

        return redirect()->back()->with('status', 'Jabatan fungsional anggota berhasil diperbarui.');
    }

    public function destroy(Group $organization, Membership $membership): RedirectResponse
    {
        $this->assertMembershipInOrg($organization, $membership);
        Gate::forUser(request()->user())->authorize('delete', [$membership, $organization]);

        $membership->delete();

        return redirect()->back()->with('status', 'Anggota berhasil dihapus dari periode aktif.');
    }

    public function destroyInvitation(Group $organization, Invitation $invitation): RedirectResponse
    {
        abort_if($invitation->group?->root()->id !== $organization->id, 404, 'Undangan tidak ditemukan.');
        Gate::forUser(request()->user())->authorize('create', [Membership::class, $organization, $invitation->group]);

        $invitation->delete();

        return redirect()->back()->with('status', 'Undangan berhasil dicabut.');
    }

    private function assertMembershipInOrg(Group $organization, Membership $membership): void
    {
        abort_if($membership->group?->root()->id !== $organization->id, 404, 'Keanggotaan tidak ditemukan dalam organisasi ini.');
    }
}
