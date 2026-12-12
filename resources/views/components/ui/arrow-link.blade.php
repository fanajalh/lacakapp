@props([
    'href' => null,
    'direction' => 'right',
    'variant' => 'primary',
    'size' => 'sm',
])

@php
    $variantClass = match ($variant) {
        'muted' => 'text-xs font-semibold text-[#64748b] hover:text-[#0084f4]',
        'dark' => 'text-xs font-bold text-[#0f172a] hover:text-[#0084f4]',
        'button-primary' => 'bg-[#0084f4] hover:bg-[#0267c1] text-white px-4 py-2 text-xs font-bold',
        'button-dark' => 'bg-[#0f172a] hover:bg-[#0084f4] text-white px-4 py-2 text-xs font-semibold',
        'button-glass' => 'border border-white/40 bg-white/15 hover:bg-white hover:text-[#0f172a] text-white px-4 py-2.5 text-xs font-bold backdrop-blur',
        default => 'text-xs font-bold text-[#0084f4] hover:text-[#0267c1]',
    };
    $tag = $href ? 'a' : 'span';
@endphp

<{{ $tag }}
    @if($href) href="{{ $href }}" @endif
    {{ $attributes->merge(['class' => "group inline-flex items-center gap-1.5 transition {$variantClass}"]) }}
>
    @if($direction === 'left')
        <x-ui.arrow direction="left" :size="$size" />
        <span>{{ $slot }}</span>
    @else
        <span>{{ $slot }}</span>
        <x-ui.arrow direction="right" :size="$size" />
    @endif
</{{ $tag }}>
