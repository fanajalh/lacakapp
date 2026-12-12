@foreach($events as $event)
    <article class="group bg-white flex flex-col justify-between hover:bg-[#fafbfc] transition">
        <div class="relative h-44 bg-slate-100 border-b border-slate-300 overflow-hidden">
            <img src="{{ $event->banner_url ? asset('storage/' . $event->banner_url) : asset('images/bkk-career-banner.jpg') }}"
                alt="{{ $event->title }}" loading="lazy" decoding="async"
                class="w-full h-full object-cover group-hover:scale-105 transition duration-300">
            <span class="absolute top-3 left-3 bg-white/95 border border-slate-300 px-2.5 py-0.5 text-[11px] font-bold text-[#0084f4]">
                {{ \App\Models\Event::eventTypeLabels()[$event->event_type] ?? $event->event_type }}
            </span>
            <span class="absolute top-3 right-3 bg-[#0f172a]/85 text-white px-2.5 py-0.5 text-[11px] font-semibold">
                {{ \App\Models\Event::locationTypeLabels()[$event->location_type] ?? $event->location_type }}
            </span>
        </div>
        <div class="p-6 flex-1 flex flex-col justify-between gap-5">
            <div class="space-y-2">
                <p class="text-xs font-semibold text-[#64748b]">{{ $event->start_date->format('d M Y, H:i') }} WIB &middot; {{ $event->school?->code ?? 'PUSAT' }}</p>
                <h3 class="text-lg font-bold text-[#0f172a] leading-snug group-hover:text-[#0084f4] transition">
                    <a href="{{ route('public.jobfair.show', $event->slug) }}">{{ $event->title }}</a>
                </h3>
                <p class="text-xs text-[#64748b] line-clamp-3 text-justify">{{ $event->description }}</p>
            </div>
            <div class="pt-3 border-t border-slate-200 flex items-center justify-between text-xs">
                <span class="text-[#64748b]">{{ $event->participants_count }} peserta</span>
                <x-ui.arrow-link :href="route('public.jobfair.show', $event->slug)">Detail &amp; Daftar</x-ui.arrow-link>
            </div>
        </div>
    </article>
@endforeach
