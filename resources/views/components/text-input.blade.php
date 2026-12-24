@props(['disabled' => false])
<input @disabled($disabled) {{ $attributes->merge(['class' => 'w-full px-gutter-md py-gutter-sm rounded-sm bg-light-surface-container-lowest border border-light-outline-variant text-body-md text-light-on-surface placeholder:text-light-on-surface-variant focus:border-light-primary focus:ring-1 focus:ring-light-primary focus:outline-none shadow-none']) }}>
