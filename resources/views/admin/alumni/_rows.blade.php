@foreach($profiles as $profile)
    @php
        $schoolMajors = $allMajors->where('school_id', $profile->school_id);
        $tracerBadge = match($profile->tracerSubmission?->status) {
            'bekerja' => 'border-emerald-300 bg-emerald-50 text-[#16a34a]',
            'kuliah' => 'border-sky-300 bg-[#f2f6fb] text-[#0084f4]',
            'wirausaha' => 'border-violet-300 bg-violet-50 text-violet-700',
            'belum_bekerja' => 'border-amber-300 bg-amber-50 text-amber-800',
            default => 'border-slate-300 bg-slate-100 text-[#64748b]',
        };
    @endphp
    <tr class="hover:bg-[#fafbfc]">
        <td class="px-4 py-3 align-top">
            <p class="font-bold text-[#0f172a]">{{ $profile->user?->name }}</p>
            <p class="text-[11px] text-[#64748b]">
                {{ $profile->user?->email }}
                @if($profile->user?->nisn)
                    &middot; NISN: {{ $profile->user->nisn }}
                @endif
            </p>
        </td>
        <td class="px-4 py-3 align-top space-y-1">
            @if($profile->user?->school)
                <span class="inline-flex items-center gap-1 border border-sky-200 bg-[#f2f6fb] px-2 py-0.5 text-[11px] font-bold text-[#0084f4]">
                    {{ $profile->user->school->code }} &middot; {{ $profile->user->school->name }}
                </span>
            @endif
            <p class="text-xs font-medium text-[#0f172a]">
                @if($profile->major)
                    <span class="font-mono text-[11px] text-[#64748b]">[{{ $profile->major->code }}]</span>
                    {{ $profile->major->name }}
                @else
                    <span class="text-[#64748b]">Jurusan belum dipilih</span>
                @endif
            </p>
        </td>
        <td class="px-4 py-3 align-top text-center font-semibold tabular-nums">{{ $profile->graduation_year }}</td>
        <td class="px-4 py-3 align-top whitespace-nowrap">
            @if($profile->tracerSubmission)
                <span class="inline-flex border px-2.5 py-0.5 text-xs font-bold whitespace-nowrap {{ $tracerBadge }}">
                    {{ $profile->tracerSubmission->statusLabel() }}
                </span>
            @else
                <span class="text-xs text-slate-400">Belum mengisi</span>
            @endif
        </td>
        <td class="px-4 py-3 align-top text-xs whitespace-nowrap space-y-1">
            <p class="text-[#0f172a]">{{ $profile->phone_number ?? '-' }}</p>
            @if($profile->resume_url)
                <div class="flex items-center gap-2">
                    <button type="button"
                        onclick="window.lacakPreviewCv && window.lacakPreviewCv(@js(route('documents.resume', $profile)), @js('Resume: ' . ($profile->user?->name ?? 'Alumni')))"
                        class="font-bold text-[#0084f4] hover:underline cursor-pointer">
                        Pratinjau PDF
                    </button>
                    <a href="{{ route('documents.resume', $profile) }}" target="_blank" data-no-spa class="text-[11px] text-[#64748b] hover:text-[#0f172a]">Tab Baru</a>
                </div>
            @endif
        </td>
        <td class="px-4 py-3 align-top text-right whitespace-nowrap">
            <div class="inline-flex items-center gap-1">
                <button type="button" @click="editingId = editingId === {{ $profile->id }} ? null : {{ $profile->id }}" class="inline-flex items-center gap-1 border border-slate-300 bg-white px-2.5 py-1 text-xs font-semibold text-[#0f172a] hover:border-[#0084f4] hover:text-[#0084f4] transition cursor-pointer">
                    <i data-lucide="pencil" class="h-3 w-3"></i>
                    <span x-text="editingId === {{ $profile->id }} ? 'Tutup' : 'Edit'">Edit</span>
                </button>
                <form method="POST" action="{{ route('admin.alumni.destroy', $profile) }}"
                    data-confirm="Hapus profil alumni {{ $profile->user?->name }}?"
                    data-confirm-title="Hapus Profil Alumni"
                    data-confirm-label="Ya, Hapus"
                    class="inline">
                    @csrf @method('DELETE')
                    <button type="submit" title="Hapus profil alumni" class="inline-flex items-center gap-1 border border-transparent px-2 py-1 text-xs font-semibold text-[#64748b] hover:text-[#be123c] hover:bg-rose-50 hover:border-rose-200 transition cursor-pointer">
                        <i data-lucide="trash-2" class="h-3.5 w-3.5"></i>
                        <span class="sr-only sm:not-sr-only">Hapus</span>
                    </button>
                </form>
            </div>
        </td>
    </tr>
    <tr x-show="editingId === {{ $profile->id }}" x-cloak class="bg-[#fafbfc]">
        <td colspan="6" class="p-5 border-t border-slate-300">
            <form method="POST" action="{{ route('admin.alumni.update', $profile) }}" class="grid sm:grid-cols-3 gap-4">
                @csrf @method('PUT')
                <div>
                    <label class="block text-xs font-bold text-[#0f172a] mb-1">Jurusan *</label>
                    <x-ui.dropdown-select
                        name="major_id"
                        :value="$profile->major_id"
                        :options="$schoolMajors->mapWithKeys(fn($m) => [$m->id => $m->code . ' | ' . $m->name])->all()"
                        :required="true"
                        size="lg"
                    />
                </div>
                <div>
                    <label class="block text-xs font-bold text-[#0f172a] mb-1">Tahun Lulus *</label>
                    <input type="number" name="graduation_year" required min="2000" max="{{ date('Y') + 1 }}" value="{{ $profile->graduation_year }}" class="w-full border border-slate-300 bg-white px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-bold text-[#0f172a] mb-1">No. HP / WhatsApp *</label>
                    <input type="text" name="phone_number" required value="{{ $profile->phone_number }}" class="w-full border border-slate-300 bg-white px-3 py-2 text-sm">
                </div>
                <div class="sm:col-span-3">
                    <label class="block text-xs font-bold text-[#0f172a] mb-1">Tentang Alumni</label>
                    <textarea name="about_me" rows="2" class="w-full border border-slate-300 bg-white px-3 py-2 text-sm">{{ $profile->about_me }}</textarea>
                </div>
                <div class="sm:col-span-3 flex justify-end gap-2 pt-2 border-t border-slate-200">
                    <button type="button" @click="editingId = null" class="border border-slate-300 bg-white px-4 py-2 text-xs font-semibold text-[#64748b] hover:text-[#0f172a] cursor-pointer">Batal</button>
                    <button type="submit" class="bg-[#0f172a] hover:bg-[#0084f4] text-white px-4 py-2 text-xs font-semibold transition cursor-pointer">Simpan Perubahan</button>
                </div>
            </form>
        </td>
    </tr>
@endforeach
