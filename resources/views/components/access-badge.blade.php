@props(['attachment' => null, 'visibility' => null, 'label' => null])
@php
    $vis = $visibility ?? ($attachment->visibility ?? 'org_wide');
    $text = $label ?? match($vis) { 'group_only' => 'Khusus Grup', 'restricted' => 'Terbatas', default => 'Umum', };
@endphp
@if($vis === 'restricted')
    <span {{ $attributes->merge(['class' => 'inline-flex items-center gap-gutter-xs px-gutter-sm py-gutter-xs rounded-sm bg-warning-container text-on-warning-container font-label text-label-sm whitespace-nowrap']) }}><span class="material-symbols-outlined text-[14px]" aria-hidden="true">lock</span><span>{{ $text }}</span></span>
@elseif($vis === 'group_only')
    <span {{ $attributes->merge(['class' => 'inline-flex items-center gap-gutter-xs px-gutter-sm py-gutter-xs rounded-sm bg-light-surface-container-high text-light-on-surface font-label text-label-sm whitespace-nowrap']) }}>{{ $text }}</span>
@else
    <span {{ $attributes->merge(['class' => 'inline-flex items-center gap-gutter-xs px-gutter-sm py-gutter-xs rounded-sm bg-success-container text-on-success-container font-label text-label-sm whitespace-nowrap']) }}>{{ $text }}</span>
@endif
