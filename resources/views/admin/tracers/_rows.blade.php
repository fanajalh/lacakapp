@foreach($submissions as $row)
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
            <div class="mt-1 flex flex-wrap items-center gap-1.5 text-[11px]">
                @if($row->alumniProfile?->user?->school)
                    <span class="inline-flex items-center gap-1 border border-sky-200 bg-[#f2f6fb] px-1.5 py-0.5 font-bold text-[#0084f4]">
                        {{ $row->alumniProfile->user->school->code }} &middot; {{ $row->alumniProfile->user->school->name }}
                    </span>
                @endif
                <span class="text-[#64748b]">{{ $row->alumniProfile?->major?->code ?? '-' }} ({{ $row->alumniProfile?->graduation_year }})</span>
            </div>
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
            <form method="POST" action="{{ route('admin.tracers.destroy', $row) }}" data-confirm="Hapus laporan Tracer Study ini?" data-confirm-title="Hapus Laporan Tracer" data-confirm-label="Ya, Hapus" class="inline">
                @csrf @method('DELETE')
                <button type="submit" class="inline-flex items-center gap-1 border border-rose-200 bg-rose-50 px-2.5 py-1.5 text-xs font-semibold text-[#be123c] hover:bg-[#be123c] hover:text-white hover:border-[#be123c] transition cursor-pointer">
                    <i data-lucide="trash-2" class="h-3 w-3"></i>
                    <span>Hapus</span>
                </button>
            </form>
        </td>
    </tr>
@endforeach
