@if ($paginator->hasPages())
    <nav role="navigation" aria-label="Navigasi Halaman" class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <p class="text-xs text-[#64748b]">
            Menampilkan
            <span class="font-bold text-[#0f172a] tabular-nums">{{ $paginator->firstItem() ?? 0 }}</span>
            sampai
            <span class="font-bold text-[#0f172a] tabular-nums">{{ $paginator->lastItem() ?? 0 }}</span>
            dari
            <span class="font-bold text-[#0f172a] tabular-nums">{{ number_format($paginator->total()) }}</span>
            data
        </p>

        <div class="inline-flex flex-wrap items-center -space-x-px bg-white">
            @if ($paginator->onFirstPage())
                <span aria-disabled="true" aria-label="Sebelumnya"
                    class="inline-flex items-center justify-center border border-slate-300 bg-[#fafbfc] px-2.5 py-1.5 text-xs font-semibold text-slate-400 cursor-not-allowed">
                    <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m15 18-6-6 6-6"/></svg>
                </span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="Sebelumnya"
                    class="inline-flex items-center justify-center border border-slate-300 bg-white px-2.5 py-1.5 text-xs font-semibold text-[#0f172a] hover:border-[#0084f4] hover:bg-[#f2f6fb] hover:text-[#0084f4] hover:z-10 transition">
                    <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m15 18-6-6 6-6"/></svg>
                </a>
            @endif

            @foreach ($elements as $element)
                @if (is_string($element))
                    <span aria-disabled="true"
                        class="inline-flex items-center justify-center border border-slate-300 bg-[#fafbfc] px-3 py-1.5 text-xs font-semibold text-[#64748b]">
                        {{ $element }}
                    </span>
                @endif

                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <span aria-current="page"
                                class="inline-flex items-center justify-center border border-[#0f172a] bg-[#0f172a] px-3 py-1.5 text-xs font-bold text-white tabular-nums z-10">
                                {{ $page }}
                            </span>
                        @else
                            <a href="{{ $url }}"
                                class="inline-flex items-center justify-center border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-[#0f172a] hover:border-[#0084f4] hover:bg-[#f2f6fb] hover:text-[#0084f4] hover:z-10 tabular-nums transition">
                                {{ $page }}
                            </a>
                        @endif
                    @endforeach
                @endif
            @endforeach

            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="Berikutnya"
                    class="inline-flex items-center justify-center border border-slate-300 bg-white px-2.5 py-1.5 text-xs font-semibold text-[#0f172a] hover:border-[#0084f4] hover:bg-[#f2f6fb] hover:text-[#0084f4] hover:z-10 transition">
                    <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m9 18 6-6-6-6"/></svg>
                </a>
            @else
                <span aria-disabled="true" aria-label="Berikutnya"
                    class="inline-flex items-center justify-center border border-slate-300 bg-[#fafbfc] px-2.5 py-1.5 text-xs font-semibold text-slate-400 cursor-not-allowed">
                    <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m9 18 6-6-6-6"/></svg>
                </span>
            @endif
        </div>
    </nav>
@endif
