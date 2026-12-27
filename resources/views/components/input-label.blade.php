@props(['value'])
<label {{ $attributes->merge(['class' => 'block font-label text-label-md text-light-on-surface']) }}>{{ $value ?? $slot }}</label>
