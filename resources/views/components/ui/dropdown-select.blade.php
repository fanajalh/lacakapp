@props([
    'name',
    'value' => '',
    'options' => [],
    'placeholder' => null,
    'required' => false,
    'size' => 'md',
    'disabledExpr' => null,
    'onChange' => null,
    'autoSubmit' => false,
    'searchable' => null,
    'searchPlaceholder' => 'Cari pilihan...',
])

@php
    $normalizedOptions = [];
    foreach ($options as $k => $v) {
        $normalizedOptions[(string) $k] = (string) $v;
    }

    $selectedValue = (string) ($value ?? '');
    if ($selectedValue === '' && $placeholder === null && count($normalizedOptions) > 0) {
        $selectedValue = (string) array_key_first($normalizedOptions);
    }

    $selectedLabel = $normalizedOptions[$selectedValue] ?? ($placeholder ?? 'Pilih opsi');
    $enableSearch = $searchable !== null ? (bool) $searchable : count($normalizedOptions) >= 5;

    $btnPad = match ($size) {
        'sm' => 'px-3 py-1.5 text-xs',
        'lg' => 'px-3.5 py-2.5 text-sm',
        default => 'px-3.5 py-2.5 text-xs font-semibold',
    };
@endphp

<div
    x-data="{
        open: false,
        query: '',
        selected: @js($selectedValue),
        label: @js($selectedLabel),
        optionsList: @js(collect($normalizedOptions)->map(fn ($lbl, $val) => ['v' => (string) $val, 'l' => mb_strtolower((string) $lbl)])->values()->all()),
        toggle() {
            this.open = !this.open;
            if (this.open) {
                this.query = '';
                this.$nextTick(() => this.$refs.searchInput?.focus());
            }
        },
        closeMenu() {
            this.open = false;
            this.query = '';
        },
        matches(lblLower) {
            const q = this.query.trim().toLowerCase();
            return q === '' || lblLower.includes(q);
        },
        hasMatches() {
            const q = this.query.trim().toLowerCase();
            if (q === '') return true;
            return this.optionsList.some(item => item.l.includes(q));
        },
        choose(val, lbl) {
            const changed = this.selected !== val;
            this.selected = val;
            this.label = lbl;
            this.open = false;
            this.query = '';
            @if($onChange)
                {!! $onChange !!};
            @endif
            @if($autoSubmit)
                if (changed) {
                    this.$nextTick(() => {
                        const f = this.$el.closest('form');
                        if (f) {
                            if (typeof f.requestSubmit === 'function') {
                                f.requestSubmit();
                            } else {
                                f.submit();
                            }
                        }
                    });
                }
            @endif
        }
    }"
    @click.outside="closeMenu()"
    @keydown.escape.window="closeMenu()"
    {{ $attributes->merge(['class' => 'relative']) }}
>
    <input
        type="hidden"
        name="{{ $name }}"
        :value="selected"
        @if($disabledExpr) :disabled="{{ $disabledExpr }}" @endif
    >

    <button
        type="button"
        @click="toggle()"
        :aria-expanded="open.toString()"
        @if($disabledExpr) :disabled="{{ $disabledExpr }}" @endif
        class="w-full bg-white border border-slate-300 hover:border-[#0084f4] {{ $btnPad }} text-left text-[#0f172a] flex items-center justify-between gap-2 focus:outline-none focus:border-[#0084f4] transition cursor-pointer disabled:opacity-50"
    >
        <span
            x-text="label"
            class="truncate"
            :class="selected === '' ? 'text-[#64748b] font-medium' : 'text-[#0f172a] font-semibold'"
        ></span>
        <svg
            class="h-3.5 w-3.5 text-[#64748b] shrink-0 transition-transform duration-150"
            :class="open ? 'rotate-180 text-[#0084f4]' : ''"
            viewBox="0 0 16 16"
            fill="none"
            stroke="currentColor"
            stroke-width="1.8"
            stroke-linecap="square"
            aria-hidden="true"
        >
            <path d="M4 6l4 4 4-4" />
        </svg>
    </button>

    <div
        x-show="open"
        x-cloak
        style="display: none;"
        x-transition:enter="transition ease-out duration-120"
        x-transition:enter-start="opacity-0 -translate-y-1"
        x-transition:enter-end="opacity-100 translate-y-0"
        x-transition:leave="transition ease-in duration-90"
        x-transition:leave-start="opacity-100 translate-y-0"
        x-transition:leave-end="opacity-0 -translate-y-1"
        class="absolute left-0 right-0 min-w-full mt-1 z-50 bg-white border border-slate-300 shadow-lg flex flex-col"
    >
        @if($enableSearch)
            <div class="p-1.5 border-b border-slate-200 bg-[#fafbfc] shrink-0">
                <div class="relative">
                    <svg class="h-3.5 w-3.5 text-[#64748b] absolute left-2.5 top-1/2 -translate-y-1/2 pointer-events-none" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
                    <input
                        type="text"
                        x-ref="searchInput"
                        x-model="query"
                        @click.stop
                        @keydown.enter.prevent
                        placeholder="{{ $searchPlaceholder }}"
                        class="w-full border border-slate-300 bg-white pl-8 pr-7 py-1.5 text-xs text-[#0f172a] focus:border-[#0084f4] focus:outline-none"
                    >
                    <button
                        type="button"
                        x-show="query !== ''"
                        @click.stop="query = ''; $refs.searchInput?.focus()"
                        aria-label="Hapus pencarian"
                        class="absolute right-2 top-1/2 -translate-y-1/2 text-[#64748b] hover:text-[#0f172a] cursor-pointer"
                    >
                        <svg class="h-3 w-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
                    </button>
                </div>
            </div>
        @endif

        <div class="p-1 max-h-60 overflow-y-auto space-y-0.5">
            @if($placeholder !== null && !$required)
                <button
                    type="button"
                    x-show="query.trim() === ''"
                    @click="choose('', @js($placeholder))"
                    :class="selected === '' ? 'bg-[#f2f6fb] text-[#0084f4] font-bold' : 'text-[#475569] hover:bg-[#fafbfc] hover:text-[#0f172a]'"
                    class="w-full flex items-center justify-between gap-2 px-3 py-2 text-xs text-left transition cursor-pointer"
                >
                    <span class="truncate">{{ $placeholder }}</span>
                    <svg x-show="selected === ''" class="h-3.5 w-3.5 text-[#0084f4] shrink-0" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2"><path d="M3.5 8.5l3 3 6-6.5"/></svg>
                </button>
            @endif

            @foreach($normalizedOptions as $optValue => $optLabel)
                <button
                    type="button"
                    @if($enableSearch)
                        x-show="matches(@js(mb_strtolower($optLabel)))"
                    @endif
                    @click="choose(@js($optValue), @js($optLabel))"
                    :class="selected === @js($optValue) ? 'bg-[#f2f6fb] text-[#0084f4] font-bold' : 'text-[#0f172a] hover:bg-[#fafbfc]'"
                    class="w-full flex items-center justify-between gap-2 px-3 py-2 text-xs text-left transition cursor-pointer"
                >
                    <span class="truncate">{{ $optLabel }}</span>
                    <svg x-show="selected === @js($optValue)" class="h-3.5 w-3.5 text-[#0084f4] shrink-0" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2"><path d="M3.5 8.5l3 3 6-6.5"/></svg>
                </button>
            @endforeach

            @if($enableSearch)
                <p x-show="query.trim() !== '' && !hasMatches()" class="px-3 py-3 text-center text-[11px] text-[#64748b]">
                    Tidak ada pilihan yang cocok.
                </p>
            @endif
        </div>
    </div>
</div>
