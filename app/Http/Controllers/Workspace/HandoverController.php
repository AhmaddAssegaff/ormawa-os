<?php

namespace App\Http\Controllers\Workspace;

use App\Http\Controllers\Controller;
use App\Http\Requests\Workspace\HandoverRequest;
use App\Models\Attachment;
use App\Models\Group;
use App\Models\Membership;
use App\Models\Period;
use App\Services\HandoverService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class HandoverController extends Controller
{
    public function index(Request $request, Group $organization): View
    {
        $activePeriod = Period::activeFor($organization);
        Gate::forUser($request->user())->authorize('handover', [Period::class, $organization, $activePeriod]);

        $locked = Period::forRoot($organization)
            ->where('is_active', false)
            ->orderByDesc('start_time')
            ->get()
            ->map(function (Period $period) {
                $ketum = Membership::query()
                    ->where('period_id', $period->id)
                    ->whereIn('group_id', [$period->group_id])
                    ->with(['user', 'functionalRoles'])
                    ->get()
                    ->first(fn ($m) => $m->functionalRoles->contains(
                        fn ($r) => in_array('handover', $r->permissions ?? [], true) || $r->is_group_admin
                    ));

                return [
                    'period' => $period,
                    'ketua_name' => $ketum?->user?->name,
                    'member_count' => Membership::where('period_id', $period->id)->distinct('user_id')->count('user_id'),
                    'doc_count' => Attachment::where('period_id', $period->id)->count(),
                ];
            });

        return view('workspace.serah-terima', [
            'organization' => $organization,
            'activePeriod' => $activePeriod,
            'historyPeriods' => $locked,
            'activeDocCount' => $activePeriod ? Attachment::where('period_id', $activePeriod->id)->count() : 0,
        ]);
    }

    public function store(HandoverRequest $request, Group $organization, HandoverService $service): RedirectResponse
    {
        $activePeriod = Period::activeFor($organization);
        abort_if(! $activePeriod, 422, 'Organisasi ini belum memiliki periode aktif.');

        Gate::forUser($request->user())->authorize('handover', [Period::class, $organization, $activePeriod]);

        $data = $request->validated();
        $successor = $service->successorFromEmail($data['successor_email']);

        $service->execute($activePeriod, $data['period_name'], $successor, $request->user());

        return redirect()->route('workspace.dashboard', $organization)
            ->with('status', 'Serah terima jabatan berhasil. Periode baru aktif dan arsip lama terkunci.');
    }
}
