@extends('layouts.dashboard')

@section('title', 'Laporan Tracer Study — Lacak.app Admin')
@section('page_title', 'Laporan Tracer Study & Export Excel')

@section('content')
<div class="bg-white border border-slate-300 p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
    <form method="GET" class="flex flex-wrap items-center gap-2">
        <x-ui.dropdown-select
            name="status"
            :value="$status"
            placeholder="Semua Status"
            :options="\App\Models\TracerSubmission::statusLabels()"
            class="w-44"
        />

        @if(auth()->user()->isSuperAdmin())
            <x-ui.dropdown-select
                name="school_id"
                :value="(string) $schoolId"
                placeholder="Semua Sekolah"
                :options="$schools->pluck('name', 'id')->all()"
                class="w-48"
            />
        @endif

        <button type="submit" class="bg-[#0f172a] hover:bg-[#0084f4] text-white px-4 py-2 text-xs font-semibold transition cursor-pointer">Filter</button>
    </form>

    <a href="{{ route('admin.tracers.export') }}" data-no-spa class="inline-flex items-center justify-center gap-2 bg-[#16a34a] hover:bg-emerald-700 text-white px-4 py-2 text-xs font-semibold transition">
        <i data-lucide="download" class="h-3.5 w-3.5"></i>
        <span>Export Excel (.xlsx)</span>
    </a>
</div>

<div class="bg-white border border-slate-300">
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-300 text-sm">
            <thead class="bg-[#fafbfc] text-[11px] font-bold uppercase text-[#64748b]">
                <tr>
                    <th class="px-4 py-3 text-left">Alumni &amp; Sekolah</th>
                    <th class="px-4 py-3 text-left">Status</th>
                    <th class="px-4 py-3 text-left">Rincian Aktivitas</th>
                    <th class="px-4 py-3 text-center">Linearitas</th>
                    <th class="px-4 py-3 text-left">Tanggal Lapor</th>
                    <th class="px-4 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200">
                @forelse($submissions as $row)
                    @php
                        $badge = match($row->status) {
                            'bekerja' => 'border-emerald-300 bg-emerald-50 text-[#16a34a]',
                            'kuliah' => 'border-sky-300 bg-[#f2f6fb] text-[#0084f4]',
                            'wirausaha' => 'border-violet-300 bg-violet-50 text-violet-700',
                            default => 'border-amber-300 bg-amber-50 text-amber-800',
                        };
                    @endphp
                    <tr class="hover:bg-[#fafbfc]">
                        <td class="px-4 py-3">
                            <p class="font-bold text-[#0f172a]">{{ $row->alumniProfile?->user?->name }}</p>
                            <p class="text-xs text-[#64748b]">{{ $row->alumniProfile?->user?->school?->name }} &middot; {{ $row->alumniProfile?->major?->code ?? '-' }} ({{ $row->alumniProfile?->graduation_year }})</p>
                        </td>
                        <td class="px-4 py-3 whitespace-nowrap">
                            <span class="inline-flex border px-2.5 py-0.5 text-xs font-bold whitespace-nowrap {{ $badge }}">{{ $row->statusLabel() }}</span>
                        </td>
                        <td class="px-4 py-3 text-xs text-[#0f172a]">
                            @if($row->status === 'bekerja' && $row->work)
                                <p class="font-bold">{{ $row->work->position }} di {{ $row->work->company_name }}</p>
                                <p class="text-[#64748b]">{{ $row->work->field_of_work }} &middot; Gaji: {{ \App\Models\TracerWork::salaryLabels()[$row->work->salary_range] ?? $row->work->salary_range }}</p>
                            @elseif($row->status === 'kuliah' && $row->study)
                                <p class="font-bold">{{ $row->study->university_name }}</p>
                                <p class="text-[#64748b]">{{ $row->study->study_program ?? '-' }}</p>
                            @elseif($row->status === 'wirausaha' && $row->entrepreneur)
                                <p class="font-bold">{{ $row->entrepreneur->business_type }}</p>
                                <p class="text-[#64748b]">Karyawan: {{ $row->entrepreneur->employee_count }} &middot; Omset: {{ \App\Models\TracerEntrepreneur::omsetLabels()[$row->entrepreneur->monthly_omset_range] ?? $row->entrepreneur->monthly_omset_range }}</p>
                            @else
                                <p class="text-[#64748b]">{{ $row->notes ?? 'Sedang mencari kerja' }}</p>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-center text-xs font-semibold">
                            @if($row->status === 'bekerja' && $row->work)
                                {{ $row->work->is_linear ? 'Linear' : 'Tidak Linear' }}
                            @elseif($row->status === 'kuliah' && $row->study)
                                {{ $row->study->is_linear ? 'Linear' : 'Tidak Linear' }}
                            @else
                                -
                            @endif
                        </td>
                        <td class="px-4 py-3 text-xs text-[#64748b] whitespace-nowrap">{{ $row->submitted_at?->format('d M Y, H:i') }}</td>
                        <td class="px-4 py-3 text-right whitespace-nowrap">
                            <form method="POST" action="{{ route('admin.tracers.destroy', $row) }}" onsubmit="return confirm('Hapus laporan Tracer Study ini?')" class="inline">
                                @csrf @method('DELETE')
                                <button type="submit" class="inline-flex items-center gap-1 border border-rose-200 bg-rose-50 px-2.5 py-1.5 text-xs font-semibold text-[#be123c] hover:bg-[#be123c] hover:text-white hover:border-[#be123c] transition cursor-pointer">
                                    <i data-lucide="trash-2" class="h-3 w-3"></i>
                                    <span>Hapus</span>
                                </button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-8 text-center text-xs text-[#64748b]">Belum ada data Tracer Study.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="p-4 border-t border-slate-200">{{ $submissions->links() }}</div>
</div>
@endsection
