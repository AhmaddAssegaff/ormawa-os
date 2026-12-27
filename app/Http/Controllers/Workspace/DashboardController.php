<?php

namespace App\Http\Controllers\Workspace;

use App\Http\Controllers\Controller;
use App\Models\Attachment;
use App\Models\Group;
use App\Models\Membership;
use App\Models\Period;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function show(Request $request, Group $organization): View
    {
        $user = $request->user();
        $activePeriod = $request->attributes->get('activePeriod') ?? Period::activeFor($organization);
        $isAdmin = (bool) $request->attributes->get('isWorkspaceAdmin');
        $currentMemberships = $request->attributes->get('currentMemberships') ?? $user->membershipsIn($organization, $activePeriod);

        $accessible = $activePeriod
            ? Attachment::query()
                ->where('period_id', $activePeriod->id)
                ->with(['group', 'uploadedBy'])
                ->latest('created_at')
                ->get()
                ->filter(fn (Attachment $a) => Gate::forUser($user)->allows('view', $a))
                ->values()
            : collect();

        $allGroups = $organization->subtree();
        $groupCounts = [];
        foreach ($allGroups as $group) {
            $groupCounts[$group->id] = $group->subtreeMemberCount($activePeriod);
        }

        $topLevelGroups = $organization->children()->get();
        $divisionCount = $topLevelGroups->count();
        $subdivisionCount = $allGroups->count() - 1 - $divisionCount;

        $periods = Period::forRoot($organization)->get();
        $lockedPeriods = $periods->where('is_active', false);
        $previousPeriod = $lockedPeriods->sortByDesc('start_time')->first();

        $activeMemberCount = $activePeriod
            ? Membership::query()
                ->where('period_id', $activePeriod->id)
                ->whereIn('group_id', $organization->subtreeIds())
                ->distinct('user_id')
                ->count('user_id')
            : 0;

        // --- Member assignment card data ---
        $firstMembership = $currentMemberships->first();
        $assignment = null;
        $coordinator = null;
        $ownGroup = null;
        $divisionPeersCount = 0;
        $siblingGroups = collect();

        if ($firstMembership) {
            $ownGroup = $firstMembership->group;
            $assignment = [
                'group_path' => $ownGroup?->pathString() ?? '',
                'role_name' => $firstMembership->functionalRoles->pluck('role_name')->first(),
                'group' => $ownGroup,
            ];

            $parent = $ownGroup?->parent;
            $peerScopeIds = $parent ? $parent->subtreeIds() : $ownGroup?->subtreeIds() ?? [];
            $divisionPeersCount = $activePeriod
                ? Membership::query()
                    ->where('period_id', $activePeriod->id)
                    ->whereIn('group_id', $peerScopeIds)
                    ->distinct('user_id')
                    ->count('user_id')
                : 0;

            $siblingGroups = ($parent
                ? $parent->children()->get()
                : $topLevelGroups)
                ->reject(fn ($g) => $ownGroup && $g->id === $ownGroup->id)
                ->values();

            // Koordinator Langsung: holder of a head role (Kepala/Ketua/Koordinator) in the parent group.
            if ($parent && $activePeriod) {
                $holder = Membership::query()
                    ->where('period_id', $activePeriod->id)
                    ->where('group_id', $parent->id)
                    ->with(['user', 'functionalRoles'])
                    ->get()
                    ->first(function ($m) {
                        return $m->functionalRoles->contains(
                            fn ($r) => (bool) preg_match('/kepala|ketua|koordinator/i', (string) $r->role_name)
                        );
                    });

                if ($holder) {
                    $headRole = $holder->functionalRoles->first(
                        fn ($r) => (bool) preg_match('/kepala|ketua|koordinator/i', (string) $r->role_name)
                    );
                    $coordinator = [
                        'name' => $holder->user?->name,
                        'role' => $headRole?->role_name,
                    ];
                }
            }
        }

        return view('workspace.dashboard', [
            'organization' => $organization,
            'activePeriod' => $activePeriod,
            'isWorkspaceAdmin' => $isAdmin,
            'latestDocuments' => $accessible->take(5),
            'accessibleCount' => $accessible->count(),
            'accessibleDocuments' => $accessible,
            'activeMemberCount' => $activeMemberCount,
            'docsThisPeriodCount' => $accessible->count(),
            'restrictedCount' => $accessible->where('visibility', 'restricted')->count(),
            'lockedPeriodsCount' => $lockedPeriods->count(),
            'previousPeriod' => $previousPeriod,
            'previousPeriodName' => $previousPeriod?->name,
            'topLevelGroups' => $topLevelGroups,
            'divisionGroups' => $topLevelGroups,
            'divisionCount' => $divisionCount,
            'subdivisionCount' => max(0, $subdivisionCount),
            'groupCounts' => $groupCounts,
            'assignment' => $assignment,
            'coordinator' => $coordinator,
            'ownGroup' => $ownGroup,
            'siblingGroups' => $siblingGroups,
            'divisionPeersCount' => $divisionPeersCount,
            'currentMemberships' => $currentMemberships,
        ]);
    }
}
