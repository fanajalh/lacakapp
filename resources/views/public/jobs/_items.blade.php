@foreach($jobs as $job)
    @php $init = strtoupper(substr(preg_replace('/^(PT|CV)\s+/i', '', $job->company_name), 0, 2)); @endphp
    <a href="{{ route('public.jobs.show', $job->slug) }}" class="group bg-white hover:bg-[#fafbfc] transition flex flex-col justify-between">
        <div class="relative h-44 bg-slate-100 border-b border-slate-300 overflow-hidden shrink-0">
            <img src="{{ !empty($job->images) && isset($job->images[0]) ? asset('storage/' . $job->images[0]) : asset('images/bkk-career-banner.jpg') }}"
                alt="{{ $job->title }}" loading="lazy" decoding="async"
                class="w-full h-full object-cover group-hover:scale-105 transition duration-300">
            <span class="absolute top-3 left-3 border border-slate-300 bg-white/95 px-2.5 py-0.5 text-[11px] font-bold text-[#0084f4]">
                {{ $job->school?->code ?? 'BKK PUSAT' }}
            </span>
        </div>

        <div class="p-6 flex-1 flex flex-col justify-between gap-4">
            <div class="space-y-3">
                <div class="flex items-start gap-3">
                    <div class="h-10 w-10 border border-slate-300 bg-[#fafbfc] flex items-center justify-center text-xs font-extrabold text-[#0084f4] shrink-0">
                        {{ $init }}
                    </div>
                    <div class="min-w-0">
                        <h2 class="text-base font-bold text-[#0f172a] group-hover:text-[#0084f4] transition line-clamp-2">{{ $job->title }}</h2>
                        <p class="text-xs font-medium text-[#64748b] truncate mt-0.5">{{ $job->company_name }}</p>
                    </div>
                </div>

                <p class="text-xs text-[#64748b] line-clamp-2 leading-relaxed text-justify">{{ $job->description }}</p>
            </div>

            <div class="space-y-3">
                <div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-[#475569]">
                    <span class="inline-flex items-center gap-1"><i data-lucide="map-pin" class="h-3.5 w-3.5 text-[#0084f4]"></i>{{ $job->location ?? 'Indonesia' }}</span>
                    <span class="inline-flex items-center gap-1"><i data-lucide="users" class="h-3.5 w-3.5 text-[#0084f4]"></i>{{ $job->job_applications_count }} pelamar</span>
                </div>

                <div class="pt-3 border-t border-slate-200 flex items-center justify-between text-xs">
                    <span class="text-[11px] font-semibold text-[#64748b]">Batas: {{ $job->expires_at?->format('d M Y') ?? 'Terbuka' }}</span>
                    <x-ui.arrow-link>Detail</x-ui.arrow-link>
                </div>
            </div>
        </div>
    </a>
@endforeach
