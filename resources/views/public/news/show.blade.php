@extends('layouts.app')

@section('title', $article->title . ' | Berita Lacak.app')
@section('meta_description', \Illuminate\Support\Str::limit(strip_tags($article->summary ?: $article->content), 155))
@section('og_type', 'article')
@section('og_image', $article->thumbnail_url ? asset('storage/' . $article->thumbnail_url) : asset('images/bkk-career-banner.jpg'))

@push('head')
    @php
        $newsSchema = array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'NewsArticle',
            'headline' => $article->title,
            'description' => $article->summary,
            'datePublished' => $article->published_at?->toIso8601String(),
            'dateModified' => $article->updated_at?->toIso8601String(),
            'author' => [
                '@type' => 'Person',
                'name' => $article->author?->name ?? 'Admin BKK',
            ],
            'publisher' => [
                '@type' => 'Organization',
                'name' => $article->school?->name ?? 'Lacak.app',
            ],
        ]);
    @endphp
    <script type="application/ld+json">{!! json_encode($newsSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
@endpush

@section('content')
@php
    $shareUrl = route('public.news.show', $article->slug);
    $shareText = $article->title . ' - ' . $shareUrl;
@endphp

<div class="w-full bg-white border-b border-slate-300 px-4 sm:px-6 lg:px-8">
    <div class="max-w-[1360px] mx-auto border-x border-slate-300">
        <div class="px-6 sm:px-10 py-4 border-b border-slate-300 bg-[#fafbfc] flex items-center justify-between text-xs">
            <x-ui.arrow-link :href="route('public.news.index')" direction="left" variant="muted">Kembali ke Daftar Berita</x-ui.arrow-link>
            <span class="font-bold text-[#0084f4]">{{ $article->categoryLabel() }}</span>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 divide-y lg:divide-y-0 lg:divide-x divide-slate-300">
            <article class="lg:col-span-8 p-8 sm:p-12 space-y-6"
                x-data="{
                    liked: {{ $hasLiked ? 'true' : 'false' }},
                    likesCount: {{ (int) ($article->likes_count ?? 0) }},
                    commentsCount: {{ (int) ($article->comments_count ?? 0) }},
                    liking: false,
                    copied: false,
                    commentSubmitting: false,
                    commentError: '',
                    async toggleLike() {
                        if (this.liking) return;
                        this.liking = true;
                        try {
                            const csrf = document.querySelector('meta[name=csrf-token]')?.getAttribute('content') || '';
                            const res = await fetch(@js(route('public.news.like', $article->slug)), {
                                method: 'POST',
                                headers: {
                                    'X-CSRF-TOKEN': csrf,
                                    'Accept': 'application/json',
                                    'X-Requested-With': 'XMLHttpRequest',
                                },
                                credentials: 'same-origin',
                            });
                            if (res.ok) {
                                const data = await res.json();
                                this.liked = !!data.liked;
                                this.likesCount = Number(data.likes_count || 0);
                            }
                        } catch (e) {} finally {
                            this.liking = false;
                        }
                    },
                    shareNative() {
                        if (navigator.share) {
                            navigator.share({ title: @js($article->title), url: @js($shareUrl) }).catch(() => {});
                        } else {
                            this.copyLink();
                        }
                    },
                    copyLink() {
                        if (window.lacakCopyText) {
                            window.lacakCopyText(@js($shareUrl)).then(ok => {
                                if (ok) {
                                    this.copied = true;
                                    setTimeout(() => this.copied = false, 2000);
                                }
                            });
                        }
                    },
                    async submitComment(form) {
                        if (this.commentSubmitting) return;
                        this.commentError = '';
                        this.commentSubmitting = true;
                        try {
                            const csrf = document.querySelector('meta[name=csrf-token]')?.getAttribute('content') || '';
                            const res = await fetch(form.action, {
                                method: 'POST',
                                headers: {
                                    'X-CSRF-TOKEN': csrf,
                                    'Accept': 'application/json',
                                    'X-Requested-With': 'XMLHttpRequest',
                                },
                                body: new FormData(form),
                                credentials: 'same-origin',
                            });
                            const data = await res.json();
                            if (!res.ok) {
                                const firstErr = data?.errors ? Object.values(data.errors).flat()[0] : (data?.message || 'Gagal mengirim komentar.');
                                this.commentError = firstErr;
                                return;
                            }
                            const list = document.getElementById('news-comments-list');
                            const emptyEl = document.getElementById('news-comments-empty');
                            if (emptyEl) emptyEl.remove();
                            if (list && data.html) {
                                const tpl = document.createElement('template');
                                tpl.innerHTML = data.html;
                                list.prepend(tpl.content);
                            }
                            this.commentsCount = Number(data.comments_count ?? (this.commentsCount + 1));
                            form.reset();
                            if (window.lacakModal) {
                                window.lacakModal.success(data.message || 'Komentar berhasil dikirim.');
                            }
                        } catch (e) {
                            this.commentError = 'Terjadi gangguan jaringan. Coba lagi.';
                        } finally {
                            this.commentSubmitting = false;
                        }
                    }
                }">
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

                {{-- Like, Komentar Counter & Bagikan --}}
                <div class="pt-5 border-t border-slate-300 flex flex-wrap items-center justify-between gap-3">
                    <div class="flex flex-wrap items-center gap-2">
                        <button type="button" @click="toggleLike()" :disabled="liking"
                            :class="liked ? 'border-rose-300 bg-rose-50 text-[#be123c]' : 'border-slate-300 bg-white text-[#0f172a] hover:border-rose-300 hover:text-[#be123c]'"
                            class="inline-flex items-center gap-2 border px-3.5 py-2 text-xs font-bold transition cursor-pointer">
                            <svg class="h-4 w-4" :fill="liked ? 'currentColor' : 'none'" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"/></svg>
                            <span x-text="liked ? 'Disukai' : 'Suka'"></span>
                            <span class="tabular-nums border-l border-current/20 pl-2" x-text="likesCount">{{ $article->likes_count ?? 0 }}</span>
                        </button>

                        <a href="#komentar-berita"
                            class="inline-flex items-center gap-2 border border-slate-300 bg-white hover:border-[#0084f4] hover:text-[#0084f4] px-3.5 py-2 text-xs font-bold text-[#0f172a] transition">
                            <i data-lucide="message-square" class="h-4 w-4 text-[#0084f4]"></i>
                            <span>Komentar</span>
                            <span class="tabular-nums border-l border-slate-300 pl-2" x-text="commentsCount">{{ $article->comments_count ?? 0 }}</span>
                        </a>
                    </div>

                    <div class="flex flex-wrap items-center gap-1.5 text-xs font-semibold">
                        <span class="text-[#64748b] mr-1">Bagikan:</span>
                        <a href="https://wa.me/?text={{ urlencode($shareText) }}" target="_blank" rel="noopener"
                            class="inline-flex items-center gap-1.5 border border-emerald-300 bg-emerald-50 hover:bg-[#16a34a] text-[#16a34a] hover:text-white px-3 py-2 transition">
                            <span>WhatsApp</span>
                        </a>
                        <a href="https://twitter.com/intent/tweet?text={{ urlencode($article->title) }}&url={{ urlencode($shareUrl) }}" target="_blank" rel="noopener"
                            class="inline-flex items-center gap-1.5 border border-slate-300 bg-white hover:border-[#0f172a] px-3 py-2 text-[#0f172a] transition">
                            <span>X</span>
                        </a>
                        <button type="button" @click="copyLink()"
                            class="inline-flex items-center gap-1.5 border border-slate-300 bg-[#fafbfc] hover:border-[#0084f4] px-3 py-2 text-[#0f172a] transition cursor-pointer">
                            <i data-lucide="link-2" class="h-3.5 w-3.5 text-[#0084f4]"></i>
                            <span x-text="copied ? 'Link Disalin!' : 'Salin Link'">Salin Link</span>
                        </button>
                        <button type="button" @click="shareNative()"
                            class="inline-flex items-center gap-1.5 border border-slate-300 bg-white hover:border-[#0084f4] px-3 py-2 text-[#0084f4] transition cursor-pointer">
                            <i data-lucide="share-2" class="h-3.5 w-3.5"></i>
                        </button>
                    </div>
                </div>

                {{-- Bagian Komentar --}}
                <section id="komentar-berita" class="pt-6 border-t border-slate-300 space-y-5">
                    <div class="flex items-center justify-between gap-2">
                        <h2 class="text-base font-bold text-[#0f172a]">
                            Komentar (<span x-text="commentsCount">{{ $article->comments_count ?? 0 }}</span>)
                        </h2>
                    </div>

                    @include('partials.flash')

                    <form method="POST" action="{{ route('public.news.comment', $article->slug) }}"
                        data-ajax-form="1"
                        @submit.prevent="submitComment($el)"
                        class="border border-slate-300 bg-[#fafbfc] p-4 sm:p-5 space-y-3">
                        @csrf
                        @auth
                            <p class="text-xs text-[#64748b]">
                                Berkomentar sebagai <strong class="text-[#0f172a]">{{ auth()->user()->name }}</strong>
                                ({{ auth()->user()->roleLabel() }})
                            </p>
                        @else
                            <div>
                                <label class="block text-xs font-bold text-[#0f172a] mb-1">Nama Anda *</label>
                                <input type="text" name="author_name" required maxlength="80" placeholder="Masukkan nama lengkap..."
                                    class="w-full border border-slate-300 bg-white px-3 py-2 text-xs sm:text-sm focus:border-[#0084f4] focus:outline-none">
                            </div>
                        @endauth

                        <div>
                            <label class="block text-xs font-bold text-[#0f172a] mb-1">Tulis Komentar *</label>
                            <textarea name="content" rows="3" required maxlength="1000" placeholder="Tulis tanggapan atau pertanyaan Anda tentang info BKK ini..."
                                class="w-full border border-slate-300 bg-white px-3 py-2 text-xs sm:text-sm focus:border-[#0084f4] focus:outline-none"></textarea>
                        </div>

                        <p x-show="commentError !== ''" x-cloak x-text="commentError" class="text-xs font-semibold text-[#be123c]"></p>

                        <div class="flex justify-end">
                            <button type="submit" :disabled="commentSubmitting"
                                class="inline-flex items-center gap-2 bg-[#0f172a] hover:bg-[#0084f4] disabled:opacity-70 text-white px-5 py-2 text-xs font-bold transition cursor-pointer">
                                <span x-text="commentSubmitting ? 'Mengirim...' : 'Kirim Komentar'">Kirim Komentar</span>
                            </button>
                        </div>
                    </form>

                    <div id="news-comments-list" class="space-y-3">
                        @forelse($comments as $comment)
                            @include('public.news._comment_item', ['comment' => $comment, 'article' => $article])
                        @empty
                            <p id="news-comments-empty" class="text-xs text-[#64748b] py-3">Belum ada komentar. Jadilah yang pertama memberikan tanggapan.</p>
                        @endforelse
                    </div>
                </section>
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
