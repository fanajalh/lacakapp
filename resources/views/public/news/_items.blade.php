@foreach($articles as $article)
    <article class="group bg-white flex flex-col justify-between hover:bg-[#fafbfc] transition">
        <div class="relative h-48 bg-slate-100 border-b border-slate-300 overflow-hidden">
            <img src="{{ $article->thumbnail_url ? asset('storage/' . $article->thumbnail_url) : asset('images/hero-smk-alumni.jpg') }}"
                alt="{{ $article->title }}" loading="lazy" decoding="async"
                class="w-full h-full object-cover group-hover:scale-105 transition duration-300">
            <span class="absolute top-3 left-3 bg-white/95 border border-slate-300 px-2.5 py-0.5 text-[11px] font-bold text-[#0084f4]">
                {{ $article->categoryLabel() }}
            </span>
        </div>
        <div class="p-6 sm:p-7 flex-1 flex flex-col justify-between gap-5">
            <div class="space-y-2">
                <p class="text-xs text-[#64748b]">{{ $article->published_at?->format('d M Y') }} &middot; {{ $article->school?->code ?? 'BKK PUSAT' }}</p>
                <h2 class="text-lg font-bold text-[#0f172a] leading-snug group-hover:text-[#0084f4] transition">
                    <a href="{{ route('public.news.show', $article->slug) }}">{{ $article->title }}</a>
                </h2>
                <p class="text-xs sm:text-sm text-[#64748b] line-clamp-3 leading-relaxed text-justify">{{ $article->summary }}</p>
            </div>
            <div class="pt-3 border-t border-slate-200 flex items-center justify-between gap-2 text-xs">
                <div class="flex items-center gap-3 text-[11px] text-[#64748b]">
                    <span>{{ $article->author?->name ?? 'Admin BKK' }}</span>
                    <span class="inline-flex items-center gap-1 tabular-nums">
                        <i data-lucide="heart" class="h-3 w-3 text-[#be123c]"></i>
                        <span>{{ $article->likes_count ?? 0 }}</span>
                    </span>
                    <span class="inline-flex items-center gap-1 tabular-nums">
                        <i data-lucide="message-square" class="h-3 w-3 text-[#0084f4]"></i>
                        <span>{{ $article->comments_count ?? 0 }}</span>
                    </span>
                </div>
                <x-ui.arrow-link :href="route('public.news.show', $article->slug)">Baca selengkapnya</x-ui.arrow-link>
            </div>
        </div>
    </article>
@endforeach
