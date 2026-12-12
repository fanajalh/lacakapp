@props([
    'direction' => 'right',
    'size' => 'sm',
    'animate' => true,
])

@php
    $sizeClass = match ($size) {
        'xs' => 'h-3 w-3',
        'md' => 'h-4 w-4',
        'lg' => 'h-5 w-5',
        default => 'h-3.5 w-3.5',
    };

    $motionClass = $animate
        ? ($direction === 'left'
            ? 'transition-transform duration-200 group-hover:-translate-x-0.5'
            : 'transition-transform duration-200 group-hover:translate-x-0.5')
        : '';
@endphp

<svg
    {{ $attributes->merge(['class' => "{$sizeClass} {$motionClass} shrink-0"]) }}
    viewBox="0 0 16 16"
    fill="none"
    stroke="currentColor"
    stroke-width="1.85"
    stroke-linecap="square"
    stroke-linejoin="miter"
    aria-hidden="true"
>
    @if($direction === 'left')
        <path d="M13 8H3" />
        <path d="M7 4L3 8l4 4" />
    @else
        <path d="M3 8h10" />
        <path d="M9 4l4 4-4 4" />
    @endif
</svg>
