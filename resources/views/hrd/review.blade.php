<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/logo-lacak.svg') }}">
    <title>Portal Review HRD | {{ $job->title }} | Lacak.app</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet" media="print" onload="this.media='all'">
    <noscript><link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet"></noscript>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ @filemtime(public_path('css/app.css')) ?: 1 }}">
    <script defer src="{{ asset('js/vendor/lucide.min.js') }}?v={{ @filemtime(public_path('js/vendor/lucide.min.js')) ?: 1 }}"></script>
    <script defer src="{{ asset('js/vendor/alpine.min.js') }}?v={{ @filemtime(public_path('js/vendor/alpine.min.js')) ?: 1 }}"></script>
    <script defer src="{{ asset('js/ux-helpers.js') }}?v={{ @filemtime(public_path('js/ux-helpers.js')) ?: 1 }}"></script>
    <style>
        [x-cloak] { display: none !important; }
        body { font-family: 'Plus Jakarta Sans', ui-sans-serif, system-ui, sans-serif; }
    </style>
    @include('partials.scrollbar-styles')
</head>
@php
    $pageIds = $applications->pluck('id')->values()->all();
    $hrdStatusOptions = [
        'forwarded' => 'Diserahkan ke HRD',
        'accepted' => 'Diterima',
        'rejected' => 'Tidak Lolos',
    ];
@endphp
<body class="min-h-screen bg-[#fafbfc] text-[#0f172a] antialiased">
    @include('partials.page-loader')
    <div aria-hidden="true" class="grid grid-cols-6 h-1.5 w-full">
        <span class="bg-slate-300"></span><span class="bg-[#0084f4]"></span><span class="bg-pink-400"></span><span class="bg-violet-400"></span><span class="bg-[#16a34a]"></span><span class="bg-amber-400"></span>
    </div>
    <header class="bg-white border-b border-slate-300 px-4 sm:px-8 py-4">
        <div class="max-w-6xl mx-auto flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                <img src="{{ asset('images/logo-lacak.svg') }}" alt="Lacak.app" class="h-9 w-9 border border-slate-300 shrink-0">
                <div>
                    <p class="text-[11px] font-bold uppercase tracking-wider text-[#0084f4]">Portal Review Khusus HRD</p>
                    <h1 class="text-base sm:text-lg font-bold text-[#0f172a]">{{ $job->title }} &middot; {{ $job->company_name }}</h1>
                </div>
            </div>
            <div class="text-xs text-[#64748b] text-right">
                <p class="font-semibold text-[#0f172a]">{{ $job->school?->name ?? 'BKK Pusat Lacak.app' }}</p>
                <p>{{ $job->location ?? 'Indonesia' }}</p>
            </div>
        </div>
    </header>

    <main class="max-w-6xl mx-auto px-4 sm:px-8 py-6 space-y-5" x-data="{
        selectedIds: [],
        pageIds: @js($pageIds),
        get allSelected() {
            return this.pageIds.length > 0 && this.pageIds.every(id => this.selectedIds.includes(id));
        },
        toggleAll() {
            this.selectedIds = this.allSelected ? [] : [...this.pageIds];
        }
    }">
        @include('partials.flash')

        <div class="bg-white border border-slate-300 p-4 flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-1.5 text-xs font-semibold">
                @foreach(['' => 'Semua (' . $counts['all'] . ')', 'forwarded' => 'Perlu Keputusan (' . $counts['forwarded'] . ')', 'accepted' => 'Diterima (' . $counts['accepted'] . ')', 'rejected' => 'Tidak Lolos (' . $counts['rejected'] . ')'] as $k => $lbl)
                    <a href="{{ route('hrd.review.show', array_filter(['token' => $token, 'status' => $k !== '' ? $k : null])) }}"
                        class="border px-3 py-1.5 whitespace-nowrap transition {{ $status === $k ? 'border-[#0f172a] bg-[#0f172a] text-white' : 'border-slate-300 bg-white text-[#64748b] hover:border-[#0084f4] hover:text-[#0f172a]' }}">
                        {{ $lbl }}
                    </a>
                @endforeach
            </div>

            @if($counts['forwarded'] > 0)
                <form method="POST" action="{{ route('hrd.review.reject-remaining', $token) }}"
                    data-confirm="Tandai semua {{ $counts['forwarded'] }} kandidat yang belum diputuskan sebagai Tidak Lolos?"
                    data-confirm-title="Konfirmasi Tidak Lolos Massal"
                    data-confirm-label="Ya, Tandai Tidak Lolos">
                    @csrf
                    <button type="submit" class="inline-flex items-center gap-1.5 border border-rose-300 bg-rose-50 hover:bg-[#be123c] text-[#be123c] hover:text-white px-3.5 py-2 text-xs font-semibold transition cursor-pointer">
                        <i data-lucide="user-x" class="h-3.5 w-3.5"></i>
                        <span>Tandai Sisa ({{ $counts['forwarded'] }}) Tidak Lolos</span>
                    </button>
                </form>
            @endif
        </div>

        {{-- Bulk Action HRD --}}
        <form method="POST" action="{{ route('hrd.review.bulk-status', $token) }}"
            class="bg-white border border-slate-300 p-3.5 flex flex-col lg:flex-row lg:items-center justify-between gap-3">
            @csrf @method('PATCH')
            <template x-for="id in selectedIds" :key="'hrd-bulk-' + id">
                <input type="hidden" name="application_ids[]" :value="id">
            </template>

            <div class="flex items-center gap-2 text-xs shrink-0">
                <span class="inline-flex items-center justify-center h-6 min-w-[24px] px-1.5 font-bold bg-[#0f172a] text-white tabular-nums" x-text="selectedIds.length">0</span>
                <span class="font-semibold text-[#475569]">kandidat dipilih</span>
            </div>

            <div class="flex flex-wrap items-center gap-2 flex-1 lg:justify-end">
                <div class="min-w-[165px]">
                    <x-ui.dropdown-select
                        name="status"
                        value="accepted"
                        :options="$hrdStatusOptions"
                        size="sm"
                    />
                </div>
                <input type="text" name="admin_notes" placeholder="Catatan HRD (jadwal interview / alasan)..."
                    class="border border-slate-300 px-3 py-1.5 text-xs flex-1 min-w-[240px] max-w-md focus:border-[#0084f4] focus:outline-none">
                <button type="submit" :disabled="selectedIds.length === 0"
                    class="bg-[#0084f4] hover:bg-[#0267c1] disabled:bg-slate-300 disabled:cursor-not-allowed text-white px-4 py-1.5 text-xs font-semibold transition cursor-pointer shrink-0">
                    Simpan Keputusan Massal
                </button>
            </div>
        </form>

        <div class="bg-white border border-slate-300">
            <div class="overflow-x-auto lg:overflow-visible">
                <table class="min-w-full divide-y divide-slate-300 text-sm">
                    <thead class="bg-[#fafbfc] text-[11px] font-bold uppercase text-[#64748b]">
                        <tr>
                            <th class="px-4 py-3 text-left w-10">
                                <input type="checkbox" :checked="allSelected" @change="toggleAll()" class="h-4 w-4 border-slate-300 text-[#0084f4] cursor-pointer">
                            </th>
                            <th class="px-4 py-3 text-left">Kandidat Alumni</th>
                            <th class="px-4 py-3 text-left">Berkas CV &amp; Surat</th>
                            <th class="px-4 py-3 text-left">Keputusan HRD</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @forelse($applications as $app)
                            <tr class="hover:bg-[#fafbfc]">
                                <td class="px-4 py-3.5 align-top">
                                    <input type="checkbox" :value="{{ $app->id }}" x-model.number="selectedIds"
                                        class="h-4 w-4 border-slate-300 text-[#0084f4] cursor-pointer mt-0.5">
                                </td>
                                <td class="px-4 py-3.5 align-top space-y-1.5">
                                    <p class="font-bold text-[#0f172a]">{{ $app->user?->name }}</p>
                                    @if($app->user?->school)
                                        <span class="inline-flex items-center gap-1 border border-sky-200 bg-[#f2f6fb] px-2 py-0.5 text-[11px] font-bold text-[#0084f4]">
                                            <span>{{ $app->user->school->name }}</span>
                                        </span>
                                    @endif
                                    <p class="text-xs text-[#475569]">
                                        {{ $app->user?->alumniProfile?->major?->name ?? '-' }}
                                        @if($app->user?->alumniProfile?->graduation_year)
                                            &middot; Lulus {{ $app->user->alumniProfile->graduation_year }}
                                        @endif
                                    </p>
                                    @if($app->user?->alumniProfile?->phone_number)
                                        <p class="text-xs font-mono text-[#0084f4]">WA: {{ $app->user->alumniProfile->phone_number }}</p>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5 align-top text-xs max-w-sm space-y-2">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <button type="button"
                                            onclick="window.lacakPreviewCv && window.lacakPreviewCv(@js(route('hrd.review.cv', [$token, $app])), @js('CV: ' . ($app->user?->name ?? 'Kandidat')))"
                                            class="inline-flex items-center gap-1.5 border border-slate-300 bg-[#fafbfc] hover:border-[#0084f4] px-3 py-1.5 font-semibold text-[#0f172a] cursor-pointer">
                                            <i data-lucide="file-text" class="h-3.5 w-3.5 text-[#0084f4]"></i>
                                            <span>Pratinjau CV</span>
                                        </button>
                                        <a href="{{ route('hrd.review.cv', [$token, $app]) }}" target="_blank"
                                            class="inline-flex items-center gap-1 border border-slate-300 bg-white hover:border-[#0084f4] px-2.5 py-1.5 font-semibold text-[#0084f4]">
                                            <span>Tab Baru</span>
                                        </a>
                                    </div>
                                    @if($app->cover_letter)
                                        <p class="text-[#64748b] leading-relaxed">{{ $app->cover_letter }}</p>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5 align-top">
                                    <form method="POST" action="{{ route('hrd.review.status', [$token, $app]) }}" class="space-y-1.5 w-full max-w-[270px]">
                                        @csrf @method('PATCH')
                                        <div class="flex items-stretch gap-1.5 w-full">
                                            <x-ui.dropdown-select
                                                name="status"
                                                :value="$app->status"
                                                :options="$hrdStatusOptions"
                                                size="sm"
                                                class="flex-1 min-w-0"
                                            />
                                            <button type="submit" class="bg-[#0f172a] hover:bg-[#0084f4] text-white px-3 py-1.5 text-xs font-semibold transition cursor-pointer shrink-0">Simpan</button>
                                        </div>
                                        <input type="text" name="admin_notes" value="{{ $app->admin_notes }}" placeholder="Catatan / jadwal wawancara..."
                                            class="w-full border border-slate-300 bg-white px-2.5 py-1.5 text-xs focus:border-[#0084f4] focus:outline-none">
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="px-4 py-10 text-center text-xs text-[#64748b]">Belum ada kandidat yang diserahkan ke HRD untuk filter ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($applications->hasPages())
                <div class="p-4 border-t border-slate-200">{{ $applications->links() }}</div>
            @endif
        </div>
    </main>

    @include('partials.modals')

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            if (window.lucide) window.lucide.createIcons();
        });
    </script>
</body>
</html>
