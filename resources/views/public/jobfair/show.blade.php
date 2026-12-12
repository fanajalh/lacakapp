@extends('layouts.app')

@section('title', $event->title . ' | Job Fair & Kegiatan Lacak.app')
@section('meta_description', \Illuminate\Support\Str::limit(strip_tags($event->description), 155))
@section('og_type', 'article')
@section('og_image', $event->banner_url ? asset('storage/' . $event->banner_url) : asset('images/bkk-career-banner.jpg'))

@push('head')
    @php
        $eventSchema = array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'Event',
            'name' => $event->title,
            'description' => $event->description,
            'startDate' => $event->start_date?->toIso8601String(),
            'endDate' => $event->end_date?->toIso8601String(),
            'eventAttendanceMode' => match($event->location_type) {
                'online' => 'https://schema.org/OnlineEventAttendanceMode',
                'hybrid' => 'https://schema.org/MixedEventAttendanceMode',
                default => 'https://schema.org/OfflineEventAttendanceMode',
            },
            'location' => [
                '@type' => $event->location_type === 'online' ? 'VirtualLocation' : 'Place',
                'name' => $event->location_details ?: 'BKK SMK',
            ],
            'organizer' => [
                '@type' => 'Organization',
                'name' => $event->school?->name ?? 'BKK Pusat Lacak.app',
            ],
        ]);
    @endphp
    <script type="application/ld+json">{!! json_encode($eventSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
@endpush

@section('content')
<div class="w-full bg-white border-b border-slate-300 px-4 sm:px-6 lg:px-8">
    <div class="max-w-[1360px] mx-auto border-x border-slate-300">
        <div class="px-6 sm:px-10 py-4 border-b border-slate-300 bg-[#fafbfc] flex items-center justify-between text-xs">
            <x-ui.arrow-link :href="route('public.jobfair.index')" direction="left" variant="muted">Kembali ke Job Fair &amp; Kegiatan</x-ui.arrow-link>
            <span class="font-bold text-[#0084f4]">{{ \App\Models\Event::eventTypeLabels()[$event->event_type] ?? $event->event_type }}</span>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 divide-y lg:divide-y-0 lg:divide-x divide-slate-300">
            <div class="lg:col-span-8 p-8 sm:p-12 space-y-6">
                <div class="border border-slate-300 bg-slate-100 overflow-hidden max-h-80">
                    <img src="{{ $event->banner_url ? asset('storage/' . $event->banner_url) : asset('images/bkk-career-banner.jpg') }}"
                        alt="{{ $event->title }}" class="w-full h-full object-cover">
                </div>

                <div class="space-y-2">
                    <p class="text-xs font-bold text-[#0084f4]">{{ $event->school?->name ?? 'BKK Pusat (Semua SMK)' }}</p>
                    <h1 class="text-2xl sm:text-3xl font-bold text-[#0f172a]">{{ $event->title }}</h1>
                </div>

                <div class="grid sm:grid-cols-3 border border-slate-300 divide-y sm:divide-y-0 sm:divide-x divide-slate-300 bg-[#fafbfc] text-xs">
                    <div class="p-4">
                        <p class="text-[#64748b]">Mulai</p>
                        <p class="font-bold text-[#0f172a] mt-0.5">{{ $event->start_date->format('d M Y, H:i') }} WIB</p>
                    </div>
                    <div class="p-4">
                        <p class="text-[#64748b]">Selesai</p>
                        <p class="font-bold text-[#0f172a] mt-0.5">{{ $event->end_date?->format('d M Y, H:i') ?? '-' }}</p>
                    </div>
                    <div class="p-4">
                        <p class="text-[#64748b]">Lokasi ({{ \App\Models\Event::locationTypeLabels()[$event->location_type] ?? $event->location_type }})</p>
                        <p class="font-bold text-[#0f172a] mt-0.5">{{ $event->location_details ?? '-' }}</p>
                    </div>
                </div>

                <div class="space-y-4 text-sm sm:text-base text-slate-700 leading-relaxed text-justify">
                    @foreach(preg_split('/\r\n\r\n|\n\n/', trim($event->description)) as $paragraph)
                        <p class="whitespace-pre-line">{{ trim($paragraph) }}</p>
                    @endforeach
                </div>
            </div>

            <aside class="lg:col-span-4 bg-[#fafbfc] p-8 space-y-6">
                <div class="bg-white border border-slate-300 p-6 space-y-4">
                    <h2 class="text-base font-bold text-[#0f172a]">Ikuti Kegiatan Ini</h2>
                    <p class="text-xs text-[#64748b]">Total pendaftar saat ini: <strong class="text-[#0f172a]">{{ $event->participants_count }} alumni</strong>.</p>
                    @auth
                        @if(auth()->user()->isAlumni())
                            <x-ui.arrow-link :href="route('alumni.events.show', $event->slug)" variant="button-primary" class="w-full justify-center py-3">Daftar Kegiatan Sekarang</x-ui.arrow-link>
                        @else
                            <a href="{{ route('admin.events.index') }}" class="block text-center bg-[#0f172a] text-white py-3 text-xs font-bold">
                                Kelola di Panel Admin
                            </a>
                        @endif
                    @else
                        <a href="{{ route('login') }}" class="block text-center bg-[#0084f4] hover:bg-[#0267c1] text-white py-3 text-xs font-bold transition">
                            Masuk untuk Mendaftar
                        </a>
                        <a href="{{ route('register') }}" class="block text-center border border-slate-300 bg-white hover:border-[#0084f4] text-[#0f172a] py-2.5 text-xs font-bold transition">
                            Daftar Akun Alumni Baru
                        </a>
                    @endauth
                </div>

                <div class="space-y-3">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-[#64748b]">Kegiatan Lainnya</h3>
                    @foreach($otherEvents as $oe)
                        <a href="{{ route('public.jobfair.show', $oe->slug) }}" class="block bg-white border border-slate-300 hover:border-[#0084f4] p-4 transition">
                            <p class="text-[11px] font-bold text-[#0084f4]">{{ $oe->start_date->format('d M Y') }}</p>
                            <p class="text-sm font-bold text-[#0f172a] mt-0.5">{{ $oe->title }}</p>
                        </a>
                    @endforeach
                </div>
            </aside>
        </div>
    </div>
</div>
@endsection
