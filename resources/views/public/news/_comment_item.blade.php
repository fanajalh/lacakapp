@php
    $canDeleteComment = auth()->check() && (
        auth()->user()->isSuperAdmin()
        || (auth()->user()->isAdminBkk() && $article->school_id === auth()->user()->school_id)
        || ($comment->user_id !== null && $comment->user_id === auth()->id())
    );
@endphp

<div class="border border-slate-200 bg-[#fafbfc] p-4 space-y-2">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <div class="flex flex-wrap items-center gap-2">
            <span class="text-xs font-bold text-[#0f172a]">{{ $comment->author_name }}</span>
            @if($comment->author_badge)
                <span class="border border-sky-200 bg-[#f2f6fb] px-2 py-0.5 text-[10px] font-bold text-[#0084f4]">
                    {{ $comment->author_badge }}
                </span>
            @endif
        </div>
        <div class="flex items-center gap-2 text-[11px] text-[#64748b]">
            <span>{{ $comment->created_at?->format('d M Y, H:i') }}</span>
            @if($canDeleteComment)
                <form method="POST" action="{{ route('public.news.comment.destroy', $comment) }}"
                    data-confirm="Hapus komentar ini?"
                    data-confirm-title="Hapus Komentar"
                    data-confirm-label="Ya, Hapus"
                    class="inline">
                    @csrf @method('DELETE')
                    <button type="submit" class="text-[#be123c] hover:underline font-semibold cursor-pointer">Hapus</button>
                </form>
            @endif
        </div>
    </div>
    <p class="text-xs sm:text-sm text-[#334155] leading-relaxed whitespace-pre-line">{{ $comment->content }}</p>

    @if($comment->relationLoaded('replies') && $comment->replies->isNotEmpty())
        <div class="mt-3 pt-3 border-t border-slate-200 space-y-2.5 pl-4">
            @foreach($comment->replies as $reply)
                @php
                    $canDeleteReply = auth()->check() && (
                        auth()->user()->isSuperAdmin()
                        || (auth()->user()->isAdminBkk() && $article->school_id === auth()->user()->school_id)
                        || ($reply->user_id !== null && $reply->user_id === auth()->id())
                    );
                @endphp
                <div class="border-l-2 border-[#0084f4] bg-white px-3 py-2.5 space-y-1">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="text-xs font-bold text-[#0f172a]">{{ $reply->author_name }}</span>
                            @if($reply->author_badge)
                                <span class="border border-sky-200 bg-[#f2f6fb] px-2 py-0.5 text-[10px] font-bold text-[#0084f4]">
                                    {{ $reply->author_badge }}
                                </span>
                            @endif
                        </div>
                        <div class="flex items-center gap-2 text-[11px] text-[#64748b]">
                            <span>{{ $reply->created_at?->format('d M Y, H:i') }}</span>
                            @if($canDeleteReply)
                                <form method="POST" action="{{ route('public.news.comment.destroy', $reply) }}"
                                    data-confirm="Hapus balasan ini?"
                                    data-confirm-title="Hapus Balasan"
                                    data-confirm-label="Ya, Hapus"
                                    class="inline">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="text-[#be123c] hover:underline font-semibold cursor-pointer">Hapus</button>
                                </form>
                            @endif
                        </div>
                    </div>
                    <p class="text-xs text-[#334155] leading-relaxed whitespace-pre-line">{{ $reply->content }}</p>
                </div>
            @endforeach
        </div>
    @endif
</div>
