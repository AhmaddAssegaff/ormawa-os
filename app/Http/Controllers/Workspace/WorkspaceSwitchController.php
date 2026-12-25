<?php

namespace App\Http\Controllers\Workspace;

use App\Http\Controllers\Controller;
use App\Models\Group;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class WorkspaceSwitchController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'organization_id' => ['required', 'exists:groups,id'],
        ]);

        $organization = Group::findOrFail($data['organization_id']);
        abort_if(! $organization->isRoot(), 404, 'Organisasi tidak ditemukan.');

        $isMember = $request->user()
            ->membershipsInOrganization($organization)
            ->isNotEmpty();
        abort_if(! $isMember, 403, 'Anda bukan anggota organisasi ini.');

        return redirect()->route('workspace.dashboard', $organization);
    }
}
