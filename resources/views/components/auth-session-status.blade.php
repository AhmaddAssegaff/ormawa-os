@props(['status'])
@if ($status)
    <div {{ $attributes->merge(['class' => 'font-label text-label-md text-success bg-success-container px-gutter-md py-gutter-sm rounded-sm']) }}>{{ $status }}</div>
@endif
