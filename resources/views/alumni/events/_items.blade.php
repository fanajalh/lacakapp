@foreach($events as $event)
    <div class="bg-white border border-slate-300 flex flex-col justify-between hover:border-[#0084f4] transition">
        <div class="relative h-40 bg-slate-100 border-b border-slate-300 overflow-hidden">
            <img src="{{ $event->banner_url ? asset('storage/' . $event->banner_url) : asset('images/bkk-career-banner.jpg') }}"
                alt="{{ $event->title }}" loading="lazy" decoding="async" class="h-full w-full object-cover">
            <span class="absolute top-3 left-3 bg-white/95 border border-slate-300 px-2.5 py-0.5 text-[11px] font-bold text-[#0084f4]">{{ \App\Models\Event::eventTypeLabels()[$event->event_type] ?? $event->event_type }}</span>
            <span class="absolute top-3 right-3 bg-[#0f172a]/85 text-white px-2.5 py-0.5 text-[11px] font-semibold">{{ \App\Models\Event::locationTypeLabels()[$event->location_type] ?? $event->location_type }}</span>
        </div>
        <div class="p-5 flex-1 flex flex-col justify-between gap-4">
            <div>
                <div class="flex items-center justify-between gap-2 text-[11px]">
                    <span class="font-semibold text-[#64748b]">{{ $event->school?->code ?? 'BKK PUSAT' }}</span>
                    @if($event->is_registered)
                        <span class="bg-[#16a34a] text-white px-2 py-0.5 font-bold">Terdaftar</span>
                    @endif
                </div>
                <h2 class="mt-1 text-base font-bold text-[#0f172a]">{{ $event->title }}</h2>
                <p class="mt-2 text-xs text-[#64748b] line-clamp-3">{{ $event->description }}</p>
            </div>
            <div class="pt-3 border-t border-slate-200 flex items-center justify-between text-xs">
                <span class="text-[#64748b]">{{ $event->start_date->format('d M Y, H:i') }}</span>
                <x-ui.arrow-link :href="route('alumni.events.show', $event->slug)" variant="dark">Detail &amp; Daftar</x-ui.arrow-link>
            </div>
        </div>
    </div>
@endforeach
