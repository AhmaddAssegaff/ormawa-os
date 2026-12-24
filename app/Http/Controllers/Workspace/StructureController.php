<?php

namespace App\Http\Controllers\Workspace;

use App\Http\Controllers\Controller;
use App\Models\FunctionalRole;
use App\Models\Group;
use App\Models\Invitation;
use App\Models\Membership;
use App\Models\Period;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StructureController extends Controller
{
    public function index(Request $request, Group $organization): View
    {
        $activePeriod = $request->attributes->get('activePeriod') ?? Period::activeFor($organization);
        $groups = $organization->subtree();

        $selectedGroup = null;
        if ($request->query('group')) {
            $candidate = $groups->firstWhere('id', $request->query('group'));
            if ($candidate) {
                $selectedGroup = $candidate;
            }
        }

        if (! $selectedGroup) {
            $firstMembership = ($request->attributes->get('currentMemberships') ?? collect())->first()
                ?? $request->user()->membershipsIn($organization, $activePeriod)->first();
            $selectedGroup = ($firstMembership?->group && $firstMembership->group->id !== $organization->id)
                ? $firstMembership->group
                : ($organization->children()->first() ?? $organization);
        }

        $subtreeIds = $selectedGroup->subtreeIds();

        $members = $activePeriod
            ? Membership::query()
                ->where('period_id', $activePeriod->id)
                ->whereIn('group_id', $subtreeIds)
                ->with(['user', 'group', 'functionalRoles'])
                ->get()
            : collect();

        $rolesForSelectedGroup = FunctionalRole::query()
            ->where('group_id', $selectedGroup->id)
            ->where(fn ($q) => $q->whereNull('period_id')
                ->orWhere('period_id', $activePeriod?->id))
            ->withCount(['memberships' => fn ($q) => $q->when($activePeriod, fn ($qq) => $qq->where('period_id', $activePeriod->id))])
            ->get();

        $allRolesInOrg = FunctionalRole::query()
            ->whereIn('group_id', $organization->subtreeIds())
            ->where(fn ($q) => $q->whereNull('period_id')
                ->orWhere('period_id', $activePeriod?->id))
            ->orderBy('role_name')
            ->get();

        $pendingInvitations = Invitation::query()
            ->whereNull('accepted_at')
            ->whereIn('group_id', $subtreeIds)
            ->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->with(['group', 'functionalRole'])
            ->latest()
            ->get();

        $groupCounts = [];
        foreach ($groups as $group) {
            $groupCounts[$group->id] = $group->subtreeMemberCount($activePeriod);
        }

        return view('workspace.struktur', [
            'organization' => $organization,
            'activePeriod' => $activePeriod,
            'groups' => $groups,
            'allGroups' => $groups,
            'selectedGroup' => $selectedGroup,
            'members' => $members,
            'rolesForSelectedGroup' => $rolesForSelectedGroup,
            'allRolesInOrg' => $allRolesInOrg,
            'pendingInvitations' => $pendingInvitations,
            'groupCounts' => $groupCounts,
            'totalGroups' => $groups->count() - 1,
        ]);
    }
}
