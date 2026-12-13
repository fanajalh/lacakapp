@extends('layouts.app')

@section('title', 'Berita & Info BKK | Lacak.app')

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
                    :auto-submit="true"
                    class="w-full sm:w-44"
                />
                <div class="flex gap-2 flex-1">
                    <input type="text" name="search" value="{{ $search }}" placeholder="Cari berita atau tips..."
                        class="flex-1 min-w-0 sm:w-64 border border-slate-300 bg-white px-3.5 py-2.5 text-xs focus:border-[#0084f4] focus:outline-none">
                    <button type="submit" class="shrink-0 bg-[#0f172a] hover:bg-[#0084f4] text-white px-5 py-2.5 text-xs font-bold transition cursor-pointer">Cari</button>
                </div>
            </form>
        </div>

        @if($articles->isEmpty())
            <div class="bg-white p-12 text-center text-sm text-[#64748b]">Belum ada berita yang sesuai pencarian Anda.</div>
        @else
            <div id="public-news-feed" data-feed-list data-grid-cols="3" class="grid grid-cols-1 md:grid-cols-3 bg-slate-300 gap-px">
                @include('public.news._items', ['articles' => $articles])
                @php $remNews = $articles->count() % 3; @endphp
                @if($remNews > 0)
                    @for($i = 0; $i < (3 - $remNews); $i++)
                        <div class="hidden md:block bg-[#fafbfc]" data-grid-spacer></div>
                    @endfor
                @endif
            </div>
            @if($articles->hasMorePages())
                <div class="border-t border-slate-300 bg-[#fafbfc]">
                    <x-ui.feed-loader :next-url="$articles->nextPageUrl()" target="#public-news-feed" label="Tampilkan 9 Berita Berikutnya" empty-label="Semua berita sudah ditampilkan." />
                </div>
            @endif
        @endif
    </div>
</div>
@endsection
