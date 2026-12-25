<?php

namespace App\Http\Controllers\Workspace;

use App\Http\Controllers\Controller;
use App\Http\Requests\Workspace\JoinByCodeRequest;
use App\Http\Requests\Workspace\StoreOrganizationRequest;
use App\Models\FunctionalRole;
use App\Models\Group;
use App\Models\Membership;
use App\Models\Period;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class OnboardingController extends Controller
{
    public function index(Request $request): View
    {
        return view('onboarding.index', [
            'organizations' => $request->user()->organizations(),
        ]);
    }

    public function storeOrganization(StoreOrganizationRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $organization = DB::transaction(function () use ($request, $data) {
            $organization = Group::create([
                'parent_id' => null,
                'name' => $data['name'],
                'abbreviation' => $data['abbreviation'] ?? null,
                'invite_code' => $this->generateInviteCode(),
            ]);

            $period = Period::create([
                'group_id' => $organization->id,
                'name' => $data['period_name'] ?? '2026/2027',
                'start_time' => now(),
                'is_active' => true,
            ]);

            $membership = Membership::create([
                'user_id' => $request->user()->id,
                'group_id' => $organization->id,
                'period_id' => $period->id,
                'joined_at' => now(),
            ]);

            $role = FunctionalRole::create([
                'group_id' => $organization->id,
                'period_id' => $period->id,
                'role_name' => $data['job_title'] ?? 'Ketua Umum',
                'is_group_admin' => true,
                'permissions' => FunctionalRole::PERMISSIONS,
            ]);

            $membership->functionalRoles()->attach($role->id, ['assigned_at' => now()]);

            return $organization;
        });

        return redirect()->route('workspace.dashboard', $organization)
            ->with('status', 'Workspace berhasil dibuat.');
    }

    public function joinByCode(JoinByCodeRequest $request): RedirectResponse
    {
        $code = Str::upper(trim($request->validated()['invite_code']));

        $organization = Group::query()
            ->whereNotNull('invite_code')
            ->whereRaw('UPPER(invite_code) = ?', [$code])
            ->whereNull('parent_id')
            ->first();

        if (! $organization) {
            throw ValidationException::withMessages([
                'invite_code' => 'Kode undangan tidak ditemukan.',
            ]);
        }

        $period = Period::activeFor($organization);
        if (! $period) {
            throw ValidationException::withMessages([
                'invite_code' => 'Organisasi ini belum memiliki periode aktif.',
            ]);
        }

        Membership::firstOrCreate(
            [
                'user_id' => $request->user()->id,
                'group_id' => $organization->id,
                'period_id' => $period->id,
            ],
            ['joined_at' => now()],
        );

        return redirect()->route('workspace.dashboard', $organization)
            ->with('status', 'Berhasil bergabung ke organisasi.');
    }

    public function rotateInviteCode(Request $request, Group $organization): RedirectResponse
    {
        abort_unless($request->boolean('isWorkspaceAdmin') || $request->attributes->get('isWorkspaceAdmin'), 403);

        $user = $request->user();
        $isAdmin = $user->membershipsIn($organization)
            ->contains(fn ($m) => $m->isRootAdmin());
        abort_unless($isAdmin, 403, 'Hanya admin workspace yang dapat mengganti kode undangan.');

        $organization->forceFill(['invite_code' => $this->generateInviteCode()])->save();

        return redirect()->back()->with('status', 'Kode undangan berhasil diperbarui: '.$organization->invite_code);
    }

    private function generateInviteCode(): string
    {
        do {
            $code = Str::upper(Str::random(8));
        } while (Group::where('invite_code', $code)->exists());

        return $code;
    }
}
