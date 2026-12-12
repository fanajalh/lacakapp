@forelse($comments as $comment)
    @php
        $hasReplies = $comment->replies->isNotEmpty();
    @endphp
    <div class="border border-slate-300 bg-white p-4 sm:p-5 space-y-3"
        x-data="{
            openReply: {{ $hasReplies ? 'false' : 'true' }},
            submitting: false,
            errorMsg: '',
            async sendReply(form) {
                if (this.submitting) return;
                this.errorMsg = '';
                this.submitting = true;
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
                        this.errorMsg = data?.errors ? Object.values(data.errors).flat()[0] : (data?.message || 'Gagal mengirim balasan.');
                        return;
                    }
                    const container = document.getElementById('comment-replies-{{ $comment->id }}');
                    if (container && data.html) {
                        const tpl = document.createElement('template');
                        tpl.innerHTML = data.html;
                        container.appendChild(tpl.content);
                        container.classList.remove('hidden');
                    }
                    form.reset();
                    if (window.lacakModal) {
                        window.lacakModal.success(data.message || 'Balasan komentar berhasil dikirim.');
                    }
                } catch (e) {
                    this.errorMsg = 'Terjadi gangguan jaringan. Coba lagi.';
                } finally {
                    this.submitting = false;
                }
            }
        }">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div class="space-y-1">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="text-sm font-bold text-[#0f172a]">{{ $comment->author_name }}</span>
                    @if($comment->author_badge)
                        <span class="border border-slate-300 bg-[#fafbfc] px-2 py-0.5 text-[10px] font-bold text-[#475569]">
                            {{ $comment->author_badge }}
                        </span>
                    @endif
                    <span class="border px-2 py-0.5 text-[10px] font-bold {{ $hasReplies ? 'border-emerald-300 bg-emerald-50 text-[#16a34a]' : 'border-amber-300 bg-amber-50 text-amber-700' }}">
                        {{ $hasReplies ? 'Sudah Dibalas (' . $comment->replies->count() . ')' : 'Menunggu Balasan' }}
                    </span>
                </div>
                <div class="flex flex-wrap items-center gap-2 text-[11px] text-[#64748b]">
                    <span class="font-mono font-bold text-[#0084f4]">{{ $comment->news?->school?->code ?? 'PUSAT' }}</span>
                    <span>&middot;</span>
                    <a href="{{ route('public.news.show', $comment->news->slug) }}" target="_blank" class="font-semibold text-[#0f172a] hover:text-[#0084f4] hover:underline">
                        {{ $comment->news->title }}
                    </a>
                    <span>&middot;</span>
                    <span>{{ $comment->created_at?->format('d M Y, H:i') }} WIB</span>
                </div>
            </div>

            <div class="flex items-center gap-2 shrink-0">
                <button type="button" @click="openReply = !openReply"
                    class="inline-flex items-center gap-1 border border-sky-200 bg-[#f2f6fb] hover:bg-[#0084f4] hover:text-white hover:border-[#0084f4] px-2.5 py-1.5 text-xs font-semibold text-[#0084f4] transition cursor-pointer">
                    <i data-lucide="reply" class="h-3.5 w-3.5"></i>
                    <span x-text="openReply ? 'Tutup Balas' : 'Balas'">Balas</span>
                </button>
                <form method="POST" action="{{ route('admin.news.comments.destroy', $comment) }}"
                    data-confirm="Hapus komentar ini beserta semua balasannya?"
                    data-confirm-title="Hapus Komentar"
                    data-confirm-label="Ya, Hapus"
                    class="inline">
                    @csrf @method('DELETE')
                    <button type="submit"
                        class="inline-flex items-center gap-1 border border-rose-200 bg-rose-50 hover:bg-[#be123c] hover:text-white hover:border-[#be123c] px-2.5 py-1.5 text-xs font-semibold text-[#be123c] transition cursor-pointer">
                        <i data-lucide="trash-2" class="h-3.5 w-3.5"></i>
                        <span>Hapus</span>
                    </button>
                </form>
            </div>
        </div>

        <div class="border border-slate-200 bg-[#fafbfc] p-3.5">
            <p class="text-xs sm:text-sm text-[#0f172a] leading-relaxed whitespace-pre-line">{{ $comment->content }}</p>
        </div>

        <div id="comment-replies-{{ $comment->id }}" class="space-y-2 pl-4 sm:pl-6 {{ $hasReplies ? '' : 'hidden' }}">
            @foreach($comment->replies as $reply)
                @include('admin.news._reply_item', ['reply' => $reply])
            @endforeach
        </div>

        <form x-show="openReply" x-cloak
            method="POST"
            action="{{ route('admin.news.comments.reply', $comment) }}"
            data-ajax-form="1"
            @submit.prevent="sendReply($el)"
            class="border-t border-slate-200 pt-3 pl-4 sm:pl-6 space-y-2">
            @csrf
            <label class="block text-[11px] font-bold uppercase tracking-wide text-[#64748b]">
                Balas sebagai {{ auth()->user()->isSuperAdmin() ? 'Super Admin' : ('Admin BKK ' . (auth()->user()->school?->code ?? '')) }}
            </label>
            <div class="flex flex-col sm:flex-row gap-2">
                <textarea name="content" rows="2" required maxlength="1000"
                    placeholder="Tulis balasan resmi untuk {{ $comment->author_name }}..."
                    class="flex-1 border border-slate-300 bg-white px-3 py-2 text-xs sm:text-sm focus:border-[#0084f4] focus:outline-none"></textarea>
                <button type="submit" :disabled="submitting"
                    class="inline-flex items-center justify-center gap-1.5 bg-[#0f172a] hover:bg-[#0084f4] disabled:opacity-70 text-white px-4 py-2 text-xs font-semibold transition cursor-pointer sm:self-end">
                    <i data-lucide="send" class="h-3.5 w-3.5"></i>
                    <span x-text="submitting ? 'Mengirim...' : 'Kirim Balasan'">Kirim Balasan</span>
                </button>
            </div>
            <p x-show="errorMsg !== ''" x-cloak x-text="errorMsg" class="text-xs font-semibold text-[#be123c]"></p>
        </form>
    </div>
@empty
    <div class="border border-slate-300 bg-white p-10 text-center space-y-2">
        <p class="text-sm font-bold text-[#0f172a]">Belum ada komentar masuk pada lingkup Anda.</p>
        <p class="text-xs text-[#64748b]">Komentar dari alumni atau pengunjung pada berita {{ auth()->user()->isSuperAdmin() ? 'seluruh BKK' : 'sekolah Anda' }} akan muncul di sini untuk dibalas.</p>
    </div>
@endforelse
