@extends('layouts.dashboard')

@section('title', 'Kelola Like & Komentar Berita | Lacak.app Admin')
@section('page_title', 'Kelola Like & Komentar Berita')

@section('content')
<div class="space-y-5">
    {{-- Header & Scope Info --}}
    <div class="bg-white border border-slate-300 p-4 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-sm font-bold text-[#0f172a]">Interaksi Berita (Like &amp; Balas Komentar)</h2>
            <p class="text-xs text-[#64748b]">
                @if(auth()->user()->isSuperAdmin())
                    Mode <strong>Super Admin</strong>: dapat melihat, menyukai, membalas, dan menghapus komentar pada <strong>semua berita</strong> (BKK Pusat maupun seluruh SMK).
                @else
                    Mode <strong>Admin BKK</strong>: dibatasi khusus untuk berita milik <strong>{{ auth()->user()->school?->name ?? 'sekolah Anda' }}</strong>.
                @endif
            </p>
        </div>
        <a href="{{ route('admin.news.index') }}" class="inline-flex items-center gap-1.5 border border-slate-300 bg-white hover:border-[#0084f4] hover:text-[#0084f4] px-3.5 py-2 text-xs font-semibold text-[#0f172a] transition">
            <i data-lucide="arrow-left" class="h-3.5 w-3.5"></i>
            <span>Kembali ke Daftar Berita</span>
        </a>
    </div>

    {{-- Ringkasan Statistik --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
        <div class="bg-white border border-slate-300 p-4">
            <p class="text-[11px] font-bold uppercase tracking-wider text-[#64748b]">Berita Dikelola</p>
            <p class="mt-1 text-2xl font-bold text-[#0f172a] tabular-nums">{{ number_format($stats['news_count']) }}</p>
        </div>
        <div class="bg-white border border-slate-300 p-4">
            <p class="text-[11px] font-bold uppercase tracking-wider text-[#64748b]">Total Like</p>
            <p class="mt-1 text-2xl font-bold text-[#be123c] tabular-nums">{{ number_format($stats['likes_count']) }}</p>
        </div>
        <div class="bg-white border border-slate-300 p-4">
            <p class="text-[11px] font-bold uppercase tracking-wider text-[#64748b]">Total Komentar</p>
            <p class="mt-1 text-2xl font-bold text-[#0084f4] tabular-nums">{{ number_format($stats['comments_count']) }}</p>
        </div>
        <div class="bg-white border border-slate-300 p-4">
            <p class="text-[11px] font-bold uppercase tracking-wider text-[#64748b]">Belum Dibalas</p>
            <p class="mt-1 text-2xl font-bold text-amber-600 tabular-nums">{{ number_format($stats['unanswered_count']) }}</p>
        </div>
    </div>

    {{-- Filter Bar --}}
    <form method="GET" action="{{ route('admin.news.interactions') }}" class="bg-white border border-slate-300 p-4 grid sm:grid-cols-2 lg:grid-cols-5 gap-3 items-end">
        <div class="lg:col-span-2">
            <label class="block text-[11px] font-bold uppercase text-[#64748b] mb-1">Cari Komentar / Penulis / Berita</label>
            <input type="text" name="search" value="{{ $search }}" placeholder="Kata kunci komentar atau nama..."
                class="w-full border border-slate-300 bg-white px-3 py-2 text-xs sm:text-sm focus:border-[#0084f4] focus:outline-none">
        </div>

        @if(auth()->user()->isSuperAdmin())
            <div>
                <label class="block text-[11px] font-bold uppercase text-[#64748b] mb-1">Lingkup Sekolah</label>
                <x-ui.dropdown-select
                    name="school_id"
                    :value="$schoolFilter"
                    placeholder="Semua Lingkup"
                    :options="['pusat' => 'BKK Pusat'] + $schools->pluck('name', 'id')->all()"
                    size="sm"
                    onChange="$nextTick(() => $el.closest('form').requestSubmit())"
                />
            </div>
        @endif

        <div>
            <label class="block text-[11px] font-bold uppercase text-[#64748b] mb-1">Pilih Berita</label>
            <x-ui.dropdown-select
                name="news_id"
                :value="$newsId > 0 ? (string) $newsId : ''"
                placeholder="Semua Berita"
                :options="$articleOptions"
                size="sm"
                onChange="$nextTick(() => $el.closest('form').requestSubmit())"
            />
        </div>

        <div class="flex gap-2">
            <div class="flex-1">
                <label class="block text-[11px] font-bold uppercase text-[#64748b] mb-1">Status Balasan</label>
                <x-ui.dropdown-select
                    name="reply_status"
                    :value="$replyStatus"
                    placeholder="Semua Status"
                    :options="['unanswered' => 'Menunggu Balasan', 'answered' => 'Sudah Dibalas']"
                    size="sm"
                    :searchable="false"
                    onChange="$nextTick(() => $el.closest('form').requestSubmit())"
                />
            </div>
            <div class="w-32">
                <label class="block text-[11px] font-bold uppercase text-[#64748b] mb-1">Tampilkan</label>
                <x-ui.dropdown-select
                    name="per_page"
                    :value="(string) $perPage"
                    :options="['10' => 'Ambil 10', '25' => 'Ambil 25', '50' => 'Ambil 50', '100' => 'Ambil 100', 'all' => 'Semua Data']"
                    size="sm"
                    :searchable="false"
                    onChange="$nextTick(() => $el.closest('form').requestSubmit())"
                />
            </div>
        </div>

        <div class="sm:col-span-2 lg:col-span-5 flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-slate-200">
            <div class="flex items-center gap-2">
                <button type="submit" class="bg-[#0f172a] hover:bg-[#0084f4] text-white px-4 py-1.5 text-xs font-semibold transition cursor-pointer">Terapkan Filter</button>
                @if($search !== '' || $schoolFilter !== '' || $newsId > 0 || $replyStatus !== '')
                    <a href="{{ route('admin.news.interactions') }}" class="border border-slate-300 bg-[#fafbfc] hover:border-[#0f172a] px-3 py-1.5 text-xs font-semibold text-[#64748b] hover:text-[#0f172a] transition">Reset</a>
                @endif
            </div>
            <span class="text-xs text-[#64748b]">Menampilkan komentar pada berita yang Anda kelola.</span>
        </div>
    </form>

    {{-- Ringkasan Like & Komentar Per Berita --}}
    <div class="bg-white border border-slate-300 p-4 space-y-3">
        <div class="flex items-center justify-between gap-2 border-b border-slate-200 pb-2.5">
            <h3 class="text-xs font-bold uppercase tracking-wider text-[#0f172a]">Statistik Like &amp; Interaksi Per Berita</h3>
            <span class="text-[11px] text-[#64748b]">Klik Suka untuk memberi/membatalkan like admin</span>
        </div>
        @if($managedArticles->isEmpty())
            <p class="text-xs text-[#64748b] py-2">Belum ada berita dalam lingkup kelola Anda.</p>
        @else
            <div class="grid sm:grid-cols-2 xl:grid-cols-3 gap-3">
                @foreach($managedArticles as $item)
                    @php
                        $likerNames = $item->likes->map(fn ($l) => $l->user?->name ?? 'Pengunjung Tamu')->filter()->unique()->take(4)->values();
                    @endphp
                    <div class="border border-slate-200 bg-[#fafbfc] p-3.5 flex flex-col justify-between gap-3"
                        x-data="{
                            liked: {{ $item->liked_by_me ? 'true' : 'false' }},
                            likesCount: {{ (int) $item->likes_count }},
                            busy: false,
                            async toggle() {
                                if (this.busy) return;
                                this.busy = true;
                                try {
                                    const csrf = document.querySelector('meta[name=csrf-token]')?.getAttribute('content') || '';
                                    const res = await fetch('{{ route('admin.news.like', $item) }}', {
                                        method: 'POST',
                                        headers: {
                                            'X-CSRF-TOKEN': csrf,
                                            'Accept': 'application/json',
                                            'X-Requested-With': 'XMLHttpRequest',
                                        },
                                        credentials: 'same-origin',
                                    });
                                    if (!res.ok) return;
                                    const data = await res.json();
                                    this.liked = Boolean(data.liked);
                                    this.likesCount = Number(data.likes_count ?? this.likesCount);
                                } finally {
                                    this.busy = false;
                                }
                            }
                        }">
                        <div class="space-y-1.5">
                            <div class="flex items-center justify-between gap-2 text-[11px]">
                                <span class="font-mono font-bold text-[#0084f4]">{{ $item->school?->code ?? 'PUSAT' }}</span>
                                <span class="text-[#64748b]">{{ $item->published_at?->format('d M Y') ?? 'Draft' }}</span>
                            </div>
                            <a href="{{ route('public.news.show', $item->slug) }}" target="_blank" class="block text-xs font-bold text-[#0f172a] hover:text-[#0084f4] line-clamp-2">
                                {{ $item->title }}
                            </a>
                            @if($likerNames->isNotEmpty())
                                <p class="text-[11px] text-[#64748b] truncate" title="{{ $likerNames->implode(', ') }}">
                                    Disukai: {{ $likerNames->implode(', ') }}@if($item->likes_count > $likerNames->count()) &amp; {{ $item->likes_count - $likerNames->count() }} lainnya @endif
                                </p>
                            @else
                                <p class="text-[11px] text-[#64748b]">Belum ada yang menyukai.</p>
                            @endif
                        </div>

                        <div class="flex items-center justify-between gap-2 pt-2 border-t border-slate-200">
                            <div class="flex items-center gap-1.5">
                                <button type="button" @click="toggle()" :disabled="busy"
                                    :class="liked ? 'border-rose-300 bg-rose-50 text-[#be123c]' : 'border-slate-300 bg-white text-[#0f172a] hover:border-rose-300 hover:text-[#be123c]'"
                                    class="inline-flex items-center gap-1.5 border px-2.5 py-1 text-[11px] font-bold transition cursor-pointer">
                                    <svg class="h-3.5 w-3.5" :fill="liked ? 'currentColor' : 'none'" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"/></svg>
                                    <span x-text="likesCount">{{ $item->likes_count }}</span>
                                </button>
                                <span class="inline-flex items-center gap-1 border border-slate-300 bg-white px-2.5 py-1 text-[11px] font-semibold text-[#475569]">
                                    <i data-lucide="message-square" class="h-3 w-3 text-[#0084f4]"></i>
                                    <span>{{ $item->root_comments_count }}</span>
                                </span>
                            </div>
                            <a href="{{ route('admin.news.interactions', ['news_id' => $item->id] + ($schoolFilter !== '' ? ['school_id' => $schoolFilter] : [])) }}"
                                class="inline-flex items-center gap-1 border border-sky-200 bg-[#f2f6fb] hover:bg-[#0084f4] hover:text-white hover:border-[#0084f4] px-2.5 py-1 text-[11px] font-bold text-[#0084f4] transition">
                                <span>Lihat Komentar</span>
                                <i data-lucide="arrow-up-right" class="h-3 w-3 shrink-0"></i>
                            </a>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    {{-- Daftar Komentar & Balas Langsung --}}
    <div class="space-y-3">
        <div id="admin-news-comments-list" class="space-y-3">
            @include('admin.news._comment_rows', ['comments' => $comments])
        </div>

        @if($comments instanceof \Illuminate\Contracts\Pagination\Paginator && $comments->hasMorePages())
            <div class="border border-slate-300 bg-white">
                <x-ui.feed-loader :next-url="$comments->nextPageUrl()" target="#admin-news-comments-list" :auto-scroll="false" :label="'Ambil ' . $perPage . ' Komentar Berikutnya'" empty-label="Semua komentar sudah ditampilkan." />
            </div>
        @elseif($perPage === 'all' && $comments->isNotEmpty())
            <div class="border border-slate-300 bg-white px-4 py-2.5 text-center text-[12px] text-[#555555]">
                Menampilkan semua <span class="font-semibold text-[#111111]">{{ number_format($comments->count()) }}</span> komentar.
            </div>
        @endif
    </div>
</div>
@endsection
