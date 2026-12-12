@extends('layouts.app')

@section('title', 'Berita & Info BKK — Lacak.app')

@section('content')
<div class="w-full bg-white border-b border-slate-300 px-4 sm:px-6 lg:px-8">
    <div class="max-w-[1360px] mx-auto border-x border-slate-300">
        <div aria-hidden="true" class="grid grid-cols-6 h-1.5 w-full">
            <span class="bg-slate-300"></span><span class="bg-[#0084f4]"></span><span class="bg-pink-400"></span><span class="bg-violet-400"></span><span class="bg-[#16a34a]"></span><span class="bg-amber-400"></span>
        </div>

        <div class="p-6 sm:p-12 border-b border-slate-300 bg-[#fafbfc] flex flex-col lg:flex-row lg:items-end justify-between gap-6">
            <div class="space-y-2 max-w-2xl">
                <span class="text-xs font-bold text-[#0084f4]">BERITA &amp; INFORMASI RESMI BKK</span>
                <h1 class="text-3xl sm:text-4xl font-bold tracking-tight text-[#0f172a]">Berita, Tips Karier &amp; Pengumuman</h1>
                <p class="text-sm text-[#64748b] text-justify leading-relaxed">Informasi terbaru seputar rekrutmen bersama, tips melamar kerja, dan kisah sukses alumni SMK mitra.</p>
            </div>

            <form method="GET" action="{{ route('public.news.index') }}" class="flex flex-col sm:flex-row gap-2 w-full lg:w-auto">
                <x-ui.dropdown-select
                    name="category"
                    :value="$category"
                    placeholder="Semua Kategori"
                    :options="\App\Models\News::categoryLabels()"
                    class="w-full sm:w-44"
                />
                <div class="flex gap-2 flex-1">
                    <input type="text" name="search" value="{{ $search }}" placeholder="Cari berita atau tips..."
                        class="flex-1 min-w-0 sm:w-64 border border-slate-300 bg-white px-3.5 py-2.5 text-xs focus:border-[#0084f4] focus:outline-none">
                    <button type="submit" class="shrink-0 bg-[#0f172a] hover:bg-[#0084f4] text-white px-5 py-2.5 text-xs font-bold transition cursor-pointer">Cari</button>
                </div>
            </form>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 bg-slate-300 gap-px">
            @forelse($articles as $article)
                <article class="group bg-white flex flex-col justify-between hover:bg-[#fafbfc] transition">
                    <div class="relative h-48 bg-slate-100 border-b border-slate-300 overflow-hidden">
                        <img src="{{ $article->thumbnail_url ? asset('storage/' . $article->thumbnail_url) : asset('images/hero-smk-alumni.jpg') }}"
                            alt="{{ $article->title }}" class="w-full h-full object-cover group-hover:scale-105 transition duration-300">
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
                        <div class="pt-3 border-t border-slate-200 flex items-center justify-between text-xs">
                            <span class="text-[#64748b]">{{ $article->author?->name ?? 'Admin BKK' }}</span>
                            <x-ui.arrow-link :href="route('public.news.show', $article->slug)">Baca selengkapnya</x-ui.arrow-link>
                        </div>
                    </div>
                </article>
            @empty
                <div class="col-span-full bg-white p-12 text-center text-sm text-[#64748b]">Belum ada berita yang sesuai pencarian Anda.</div>
            @endforelse

            @php $remNews = $articles->count() % 3; @endphp
            @if($articles->isNotEmpty() && $remNews > 0)
                @for($i = 0; $i < (3 - $remNews); $i++)
                    <div class="hidden md:block bg-[#fafbfc]"></div>
                @endfor
            @endif
        </div>

        @if($articles->hasPages())
            <div class="border-t border-slate-300 p-6 bg-[#fafbfc]">{{ $articles->links() }}</div>
        @endif
    </div>
</div>
@endsection
