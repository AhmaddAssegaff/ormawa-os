@props(['groups','parentId','organization','selectedGroupId'=>null,'groupCounts'=>[],'depth'=>0])
@php $children = $groups->where('parent_id', $parentId); @endphp
@foreach($children as $child)
    @php $isSel = $selectedGroupId && $selectedGroupId == $child->id; @endphp
    <a href="{{ route('workspace.struktur', ['organization' => $organization, 'group' => $child->id]) }}" @class(['w-full flex items-center justify-between px-gutter-sm py-gutter-sm rounded font-label text-label-md transition-colors duration-state-change ease-state-change', 'bg-light-surface-container text-light-primary font-semibold' => $isSel, 'text-light-on-surface hover:bg-light-surface-container-low' => !$isSel])>
        <span class="flex items-center gap-gutter-sm min-w-0">
            <span class="material-symbols-outlined text-[16px] text-light-on-surface-variant shrink-0" aria-hidden="true">{{ $depth === 0 ? 'folder_open' : 'groups' }}</span>
            <span class="truncate">{{ $child->name }}</span>
        </span>
        <span class="font-mono text-mono-sm text-light-on-surface-variant tabular-nums shrink-0">{{ $groupCounts[$child->id] ?? ($child->subtree_member_count ?? 0) }}</span>
    </a>
    @if($groups->where('parent_id', $child->id)->isNotEmpty())
        <div class="pl-gutter-lg flex flex-col gap-gutter-xs border-l border-light-outline-variant ml-gutter-md">
            @include('workspace.partials.group-tree', ['groups' => $groups, 'parentId' => $child->id, 'organization' => $organization, 'selectedGroupId' => $selectedGroupId, 'groupCounts' => $groupCounts, 'depth' => $depth + 1])
        </div>
    @endif
@endforeach
