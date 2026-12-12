@props([
    'id' => null,
    'title' => null,
    'subtitle' => null,
    'maxWidth' => 'lg',
    'showExpr' => null,
    'closeExpr' => null,
])

@php
    $widthClass = match ($maxWidth) {
        'sm' => 'max-w-sm',
        'md' => 'max-w-md',
        'xl' => 'max-w-xl',
        '2xl' => 'max-w-2xl',
        '4xl' => 'max-w-4xl',
        '5xl' => 'max-w-5xl',
        default => 'max-w-lg',
    };
@endphp

<div
    @if($id) id="{{ $id }}" @endif
    @if($showExpr)
        x-show="{{ $showExpr }}"
    @else
        x-data="{ open: false }"
        x-show="open"
        @if($id)
            @lacak-modal-open.window="if ($event.detail === '{{ $id }}' || $event.detail?.id === '{{ $id }}') open = true"
            @lacak-modal-close.window="if (!$event.detail || $event.detail === '{{ $id }}' || $event.detail?.id === '{{ $id }}') open = false"
        @endif
    @endif
    x-cloak
    style="display: none;"
    @keydown.escape.window="{{ $closeExpr ?: ($showExpr ? $showExpr . ' = false' : 'open = false') }}"
    role="dialog"
    aria-modal="true"
    class="fixed inset-0 z-[90] flex items-center justify-center p-4 sm:p-6 overflow-y-auto"
>
    <div
        x-transition:enter="transition ease-out duration-150"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition ease-in duration-100"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        @click="{{ $closeExpr ?: ($showExpr ? $showExpr . ' = false' : 'open = false') }}"
        class="fixed inset-0 bg-[#0f172a]/60 backdrop-blur-[1px]"
    ></div>

    <div
        x-transition:enter="transition ease-out duration-150"
        x-transition:enter-start="opacity-0 scale-95 translate-y-1"
        x-transition:enter-end="opacity-100 scale-100 translate-y-0"
        x-transition:leave="transition ease-in duration-100"
        x-transition:leave-start="opacity-100 scale-100 translate-y-0"
        x-transition:leave-end="opacity-0 scale-95 translate-y-1"
        @click.stop
        {{ $attributes->merge(['class' => "relative w-full {$widthClass} bg-white border border-slate-300 shadow-2xl overflow-hidden"]) }}
    >
        <div aria-hidden="true" class="grid grid-cols-6 h-1.5 w-full">
            <span class="bg-slate-300"></span>
            <span class="bg-[#0084f4]"></span>
            <span class="bg-pink-400"></span>
            <span class="bg-violet-400"></span>
            <span class="bg-[#16a34a]"></span>
            <span class="bg-amber-400"></span>
        </div>

        @if($title || isset($header))
            <div class="px-5 py-4 border-b border-slate-200 bg-[#fafbfc] flex items-start justify-between gap-4">
                @if(isset($header))
                    <div class="min-w-0 flex-1">{{ $header }}</div>
                @else
                    <div class="min-w-0">
                        @if($subtitle)
                            <p class="text-[11px] font-bold uppercase tracking-wider text-[#0084f4]">{{ $subtitle }}</p>
                        @endif
                        <h3 class="text-base font-bold text-[#0f172a] leading-snug">{{ $title }}</h3>
                    </div>
                @endif
                <button
                    type="button"
                    @click="{{ $closeExpr ?: ($showExpr ? $showExpr . ' = false' : 'open = false') }}"
                    aria-label="Tutup modal"
                    class="inline-flex h-8 w-8 items-center justify-center border border-slate-300 bg-white text-[#64748b] hover:border-[#0f172a] hover:text-[#0f172a] transition shrink-0 cursor-pointer"
                >
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
                </button>
            </div>
        @endif

        <div class="p-5 sm:p-6">
            {{ $slot }}
        </div>

        @if(isset($footer))
            <div class="px-5 py-3.5 border-t border-slate-200 bg-[#fafbfc] flex flex-wrap items-center justify-end gap-2">
                {{ $footer }}
            </div>
        @endif
    </div>
</div>
