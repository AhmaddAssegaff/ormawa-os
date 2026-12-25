<?php

namespace App\Http\Middleware;

use App\Models\Group;
use App\Models\Period;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

class ResolveWorkspace
{
    /**
     * Resolve {organization} (a root Group) and share workspace context.
     * 403 when the user has no membership in this organization.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $organization = $request->route('organization');

        if (! $organization instanceof Group) {
            $organization = $organization ? Group::find($organization) : null;
        }

        abort_if(! $organization || ! $organization->isRoot(), 404, 'Organisasi tidak ditemukan.');

        $user = $request->user();
        abort_if(! $user, 401);

        $allMemberships = $user->membershipsInOrganization($organization);
        abort_if($allMemberships->isEmpty(), 403, 'Anda bukan anggota organisasi ini.');

        $activePeriod = Period::activeFor($organization);
        $currentMemberships = $activePeriod
            ? $user->membershipsIn($organization, $activePeriod)
            : collect();

        // Memberships in the active period should exist for members, but a
        // member whose memberships are only in old periods still gets in
        // (e.g. to view Umum archives); fall back to all their memberships
        // for flag derivation only when there is no active membership.
        $flagMemberships = $currentMemberships->isNotEmpty() ? $currentMemberships : $allMemberships;

        $isWorkspaceAdmin = $flagMemberships->contains(fn ($m) => $m->isRootAdmin());
        $isKetuaUmum = $flagMemberships->contains(fn ($m) => $m->isKetuaUmum());
        $hasPermission = fn (string $key) => $flagMemberships->contains(fn ($m) => $m->hasWorkspacePermission($key));

        $currentRoleLabel = $flagMemberships
            ->flatMap(fn ($m) => $m->functionalRoles->pluck('role_name'))
            ->first();

        $context = [
            'organization' => $organization,
            'activePeriod' => $activePeriod,
            'currentMemberships' => $currentMemberships,
            'allMemberships' => $allMemberships,
            'organizations' => $user->organizations(),
            'isWorkspaceAdmin' => $isWorkspaceAdmin,
            'isKetuaUmum' => $isKetuaUmum,
            'canManageStructure' => $hasPermission('manage_structure'),
            'canManageMembers' => $hasPermission('manage_members'),
            'canUploadDocuments' => $hasPermission('upload_documents'),
            'canManageDocuments' => $hasPermission('manage_documents'),
            'canManagePermissions' => $hasPermission('manage_permissions'),
            'currentRoleLabel' => $currentRoleLabel,
        ];

        foreach ($context as $key => $value) {
            $request->attributes->set($key, $value);
        }

        View::share($context);

        return $next($request);
    }
}
