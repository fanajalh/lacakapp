@extends('layouts.app')

@section('title', $article->title . ' — Berita Lacak.app')

@section('content')
<div class="w-full bg-white border-b border-slate-300 px-4 sm:px-6 lg:px-8">
    <div class="max-w-[1360px] mx-auto border-x border-slate-300">
        <div class="px-6 sm:px-10 py-4 border-b border-slate-300 bg-[#fafbfc] flex items-center justify-between text-xs">
            <x-ui.arrow-link :href="route('public.news.index')" direction="left" variant="muted">Kembali ke Daftar Berita</x-ui.arrow-link>
            <span class="font-bold text-[#0084f4]">{{ $article->categoryLabel() }}</span>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 divide-y lg:divide-y-0 lg:divide-x divide-slate-300">
            <article class="lg:col-span-8 p-8 sm:p-12 space-y-6">
                <div class="space-y-3">
                    <div class="flex flex-wrap items-center gap-2 text-xs text-[#64748b]">
                        <span class="bg-[#f2f6fb] border border-slate-300 px-2.5 py-0.5 font-bold text-[#0084f4]">{{ $article->school?->name ?? 'BKK Pusat' }}</span>
                        <span>{{ $article->published_at?->format('d M Y, H:i') }} WIB</span>
                        <span>&middot; Oleh {{ $article->author?->name ?? 'Admin BKK' }}</span>
                    </div>
                    <h1 class="text-2xl sm:text-4xl font-bold tracking-tight text-[#0f172a] leading-tight">{{ $article->title }}</h1>
                    <p class="text-sm sm:text-base text-[#64748b] leading-relaxed text-justify">{{ $article->summary }}</p>
                </div>

                <div class="border border-slate-300 bg-slate-100 overflow-hidden max-h-96">
                    <img src="{{ $article->thumbnail_url ? asset('storage/' . $article->thumbnail_url) : asset('images/hero-smk-alumni.jpg') }}"
                        alt="{{ $article->title }}" class="w-full h-full object-cover">
                </div>

                <div class="space-y-4 text-sm sm:text-base text-[#0f172a] leading-relaxed text-justify">
                    @foreach(preg_split('/\r\n\r\n|\n\n/', trim($article->content)) as $paragraph)
                        <p class="whitespace-pre-line">{{ trim($paragraph) }}</p>
                    @endforeach
                </div>
            </article>

            <aside class="lg:col-span-4 bg-[#fafbfc] p-8 space-y-5">
                <h2 class="text-xs font-bold uppercase tracking-wider text-[#0084f4] pb-3 border-b border-slate-300">Berita Lainnya</h2>
                <div class="space-y-4">
                    @foreach($related as $rel)
                        <a href="{{ route('public.news.show', $rel->slug) }}" class="block bg-white border border-slate-300 hover:border-[#0084f4] p-4 transition space-y-1.5">
                            <p class="text-[11px] font-bold text-[#0084f4]">{{ $rel->categoryLabel() }} &middot; {{ $rel->published_at?->format('d M Y') }}</p>
                            <p class="text-sm font-bold text-[#0f172a] leading-snug">{{ $rel->title }}</p>
                        </a>
                    @endforeach
                </div>

                <div class="border border-slate-300 bg-white p-5 space-y-3">
                    <p class="text-xs font-bold text-[#0f172a]">Sedang mencari lowongan kerja BKK?</p>
                    <p class="text-xs text-[#64748b]">Cek daftar lowongan aktif dan lamar langsung dengan CV Anda.</p>
                    <x-ui.arrow-link :href="route('public.jobs.index')" variant="button-primary" class="w-full justify-center py-2.5">Buka Lowongan Kerja</x-ui.arrow-link>
                </div>
            </aside>
        </div>
    </div>
</div>
@endsection
