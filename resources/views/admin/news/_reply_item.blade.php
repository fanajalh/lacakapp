<div class="border-l-2 border-[#0084f4] bg-[#f8fafc] pl-3 pr-3 py-2.5 space-y-1">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <div class="flex flex-wrap items-center gap-2">
            <span class="text-xs font-bold text-[#0f172a]">{{ $reply->author_name }}</span>
            @if($reply->author_badge)
                <span class="border border-sky-200 bg-[#f2f6fb] px-1.5 py-0.5 text-[10px] font-bold text-[#0084f4]">
                    {{ $reply->author_badge }}
                </span>
            @endif
        </div>
        <div class="flex items-center gap-2 text-[11px] text-[#64748b]">
            <span>{{ $reply->created_at?->format('d M Y, H:i') }} WIB</span>
            <form method="POST" action="{{ route('admin.news.comments.destroy', $reply) }}"
                data-confirm="Hapus balasan komentar ini?"
                data-confirm-title="Hapus Balasan"
                data-confirm-label="Ya, Hapus"
                class="inline">
                @csrf @method('DELETE')
                <button type="submit" class="text-[#be123c] hover:underline font-semibold cursor-pointer">Hapus</button>
            </form>
        </div>
    </div>
    <p class="text-xs text-[#334155] leading-relaxed whitespace-pre-line">{{ $reply->content }}</p>
</div>
