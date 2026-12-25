<?php

namespace App\Http\Controllers\Workspace;

use App\Http\Controllers\Controller;
use App\Http\Requests\Workspace\StoreAttachmentRequest;
use App\Http\Requests\Workspace\UpdateAttachmentRequest;
use App\Models\Attachment;
use App\Models\FunctionalRole;
use App\Models\Group;
use App\Models\Membership;
use App\Models\Period;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AttachmentController extends Controller
{
    public function index(Request $request, Group $organization): View
    {
        $periods = Period::forRoot($organization)->orderByDesc('start_time')->get();
        $activePeriod = $request->attributes->get('activePeriod') ?? Period::activeFor($organization);

        $selectedPeriod = $activePeriod;
        if ($request->query('period')) {
            $candidate = $periods->firstWhere('id', $request->query('period'));
            abort_if(! $candidate, 404, 'Periode tidak ditemukan.');
            $selectedPeriod = $candidate;
        }

        $selectedCategory = $request->query('category');

        $attachments = $selectedPeriod
            ? Attachment::query()
                ->where('period_id', $selectedPeriod->id)
                ->when($selectedCategory, fn ($q) => $q->where('category', $selectedCategory))
                ->with(['group', 'uploadedBy', 'permissions'])
                ->latest('created_at')
                ->get()
                ->filter(fn (Attachment $a) => Gate::forUser($request->user())->allows('view', $a))
                ->values()
            : collect();

        return view('workspace.arsip', [
            'organization' => $organization,
            'activePeriod' => $activePeriod,
            'periods' => $periods,
            'selectedPeriod' => $selectedPeriod,
            'selectedCategory' => $selectedCategory,
            'categories' => $request->attributes->get('isWorkspaceAdmin')
                ? ['Semua', 'AD/ART', 'LPJ', 'RAB', 'Notulensi', 'Proposal']
                : ['Semua', 'AD/ART', 'Notulensi', 'Pedoman', 'Proposal'],
            'attachments' => $attachments,
        ]);
    }

    public function create(Request $request, Group $organization): View
    {
        Gate::forUser($request->user())->authorize('create', [Attachment::class, $organization]);

        return view('workspace.arsip-create', $this->formData($organization));
    }

    public function store(StoreAttachmentRequest $request, Group $organization): RedirectResponse
    {
        Gate::forUser($request->user())->authorize('create', [Attachment::class, $organization]);

        $data = $request->validated();
        $group = $this->groupInOrg($organization, $data['group_id']);
        $period = Period::activeFor($organization);
        abort_if(! $period, 422, 'Organisasi ini belum memiliki periode aktif.');

        $file = $request->file('file');
        $extension = $file->getClientOriginalExtension() ?: $file->extension() ?: 'bin';
        $path = trim('attachments/'.$group->id.'/'.$period->id.'/'.Str::uuid().'.'.$extension, '/');
        Storage::disk('local')->putFileAs(dirname($path), $file, basename($path));

        $attachment = Attachment::create([
            'group_id' => $group->id,
            'period_id' => $period->id,
            'name' => $data['name'],
            'file_url' => $path,
            'category' => $data['category'] ?? null,
            'visibility' => $data['visibility'],
            'uploaded_by_id' => $request->user()->id,
            'mime_type' => $file->getMimeType(),
            'file_size' => $file->getSize(),
        ]);

        $this->syncGrants($attachment, $data, $group);

        return redirect()->route('workspace.arsip', ['organization' => $organization])
            ->with('status', 'Dokumen berhasil diunggah.');
    }

    public function edit(Request $request, Group $organization, Attachment $attachment): View
    {
        $this->assertInOrg($organization, $attachment);
        Gate::forUser($request->user())->authorize('update', $attachment);

        return view('workspace.arsip-edit', $this->formData($organization, $attachment));
    }

    public function update(UpdateAttachmentRequest $request, Group $organization, Attachment $attachment): RedirectResponse
    {
        $this->assertInOrg($organization, $attachment);
        Gate::forUser($request->user())->authorize('update', $attachment);

        $data = $request->validated();
        $group = $this->groupInOrg($organization, $data['group_id']);

        $attachment->forceFill([
            'name' => $data['name'],
            'category' => $data['category'] ?? null,
            'visibility' => $data['visibility'],
            'group_id' => $group->id,
        ]);

        if ($request->hasFile('file')) {
            $file = $request->file('file');
            $extension = $file->getClientOriginalExtension() ?: $file->extension() ?: 'bin';
            $path = 'attachments/'.$group->id.'/'.$attachment->period_id.'/'.Str::uuid().'.'.$extension;
            Storage::disk('local')->putFileAs(dirname($path), $file, basename($path));
            if ($attachment->file_url) {
                Storage::disk('local')->delete($attachment->file_url);
            }
            $attachment->forceFill([
                'file_url' => $path,
                'mime_type' => $file->getMimeType(),
                'file_size' => $file->getSize(),
            ]);
        }

        $attachment->save();
        $this->syncGrants($attachment, $data, $group, replace: true);

        return redirect()->route('workspace.arsip', ['organization' => $organization, 'period' => $attachment->period_id])
            ->with('status', 'Dokumen berhasil diperbarui.');
    }

    public function destroy(Request $request, Group $organization, Attachment $attachment): RedirectResponse
    {
        $this->assertInOrg($organization, $attachment);
        Gate::forUser($request->user())->authorize('delete', $attachment);

        if ($attachment->file_url) {
            Storage::disk('local')->delete($attachment->file_url);
        }
        $attachment->delete();

        return redirect()->back()->with('status', 'Dokumen berhasil dihapus.');
    }

    public function download(Request $request, Group $organization, Attachment $attachment)
    {
        $this->assertInOrg($organization, $attachment);
        Gate::forUser($request->user())->authorize('view', $attachment);

        abort_if(! $attachment->file_url || ! Storage::disk('local')->exists($attachment->file_url), 404, 'Berkas tidak ditemukan.');

        $extension = pathinfo($attachment->file_url, PATHINFO_EXTENSION);
        $downloadName = $attachment->name;
        if ($extension && ! str_ends_with(mb_strtolower($downloadName), '.'.mb_strtolower($extension))) {
            $downloadName .= '.'.$extension;
        }

        return Storage::disk('local')->download($attachment->file_url, $downloadName);
    }

    /** @param array<string, mixed> $data */
    private function syncGrants(Attachment $attachment, array $data, Group $group, bool $replace = false): void
    {
        if ($replace) {
            $attachment->permissions()->delete();
        }

        $level = $data['access_level'] ?? 'view';
        $created = false;

        foreach ((array) ($data['grant_group_ids'] ?? []) as $groupId) {
            if (Group::whereKey($groupId)->whereIn('id', $group->root()->subtreeIds())->exists()) {
                $attachment->permissions()->create(['target_group_id' => $groupId, 'access_level' => $level]);
                $created = true;
            }
        }
        foreach ((array) ($data['grant_role_ids'] ?? []) as $roleId) {
            if (FunctionalRole::whereKey($roleId)->whereIn('group_id', $group->root()->subtreeIds())->exists()) {
                $attachment->permissions()->create(['target_role_id' => $roleId, 'access_level' => $level]);
                $created = true;
            }
        }
        foreach ((array) ($data['grant_user_ids'] ?? []) as $userId) {
            $attachment->permissions()->create(['target_user_id' => $userId, 'access_level' => $level]);
            $created = true;
        }

        // group_only defaults to an explicit grant on the owning group so the
        // "Atur Izin" surface always has a concrete target to edit.
        if (! $created && ($data['visibility'] ?? null) === 'group_only') {
            $attachment->permissions()->create(['target_group_id' => $group->id, 'access_level' => $level]);
        }
    }

    /** @return array<string, mixed> */
    private function formData(Group $organization, ?Attachment $attachment = null): array
    {
        $activePeriod = Period::activeFor($organization);
        $subtreeIds = $organization->subtreeIds();

        $membersInOrg = Membership::query()
            ->where('period_id', $activePeriod?->id)
            ->whereIn('group_id', $subtreeIds)
            ->with('user')
            ->get()
            ->pluck('user')
            ->filter()
            ->unique('id')
            ->values();

        $grants = $attachment?->permissions()->get() ?? collect();

        return [
            'organization' => $organization,
            'activePeriod' => $activePeriod,
            'attachment' => $attachment,
            'groupsInOrg' => $organization->subtree(),
            'rolesInOrg' => FunctionalRole::query()
                ->whereIn('group_id', $subtreeIds)
                ->where(fn ($q) => $q->whereNull('period_id')->orWhere('period_id', $activePeriod?->id))
                ->orderBy('role_name')
                ->get(),
            'membersInOrg' => $membersInOrg,
            'grantGroupIds' => $grants->pluck('target_group_id')->filter()->all(),
            'grantRoleIds' => $grants->pluck('target_role_id')->filter()->all(),
            'grantUserIds' => $grants->pluck('target_user_id')->filter()->all(),
            'grantAccessLevel' => $grants->first()?->access_level ?? 'view',
        ];
    }

    private function groupInOrg(Group $organization, string $groupId): Group
    {
        $group = Group::find($groupId);
        abort_if(! $group || $group->root()->id !== $organization->id, 422, 'Unit/divisi tidak termasuk organisasi ini.');

        return $group;
    }

    private function assertInOrg(Group $organization, Attachment $attachment): void
    {
        abort_if($attachment->group?->root()->id !== $organization->id, 404, 'Dokumen tidak ditemukan.');
    }
}
