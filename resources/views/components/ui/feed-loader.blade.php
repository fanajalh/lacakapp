@props([
    'nextUrl' => null,
    'target' => '',
    'label' => 'Tampilkan 10 Berikutnya',
    'emptyLabel' => 'Semua data sudah ditampilkan.',
    'autoScroll' => true,
])

@if($nextUrl)
    <div data-feed-more-wrap class="p-5 flex flex-col items-center justify-center gap-2 text-center">
        <button type="button"
            data-feed-more
            data-feed-target="{{ $target }}"
            data-next-url="{{ $nextUrl }}"
            data-auto-scroll="{{ $autoScroll ? '1' : '0' }}"
            class="inline-flex items-center gap-2 border border-slate-300 bg-white hover:border-[#0084f4] hover:text-[#0084f4] px-5 py-2.5 text-xs font-bold text-[#0f172a] transition cursor-pointer">
            <span data-feed-more-label>{{ $label }}</span>
        </button>
        <p data-feed-done class="hidden text-xs text-[#64748b]">{{ $emptyLabel }}</p>
    </div>
@endif
