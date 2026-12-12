@foreach($applications as $app)
    <tr class="hover:bg-[#fafbfc]" :class="selectedIds.includes({{ $app->id }}) ? 'bg-[#f2f6fb]/60' : ''">
        <td class="px-4 py-3 align-top">
            <input type="checkbox" :value="{{ $app->id }}" x-model.number="selectedIds"
                class="h-4 w-4 border-slate-300 text-[#0084f4] cursor-pointer mt-0.5">
        </td>
        <td class="px-4 py-3 align-top space-y-1">
            <p class="font-bold text-[#0f172a]">{{ $app->user?->name }}</p>
            <p class="text-[11px] text-[#64748b]">
                {{ $app->user?->email }}
                @if($app->user?->nisn)
                    &middot; NISN: {{ $app->user->nisn }}
                @endif
            </p>
            <div class="flex flex-wrap items-center gap-1.5 text-[11px]">
                @if($app->user?->school)
                    <span class="inline-flex items-center gap-1 border border-sky-200 bg-[#f2f6fb] px-1.5 py-0.5 font-bold text-[#0084f4]">
                        {{ $app->user->school->code }} &middot; {{ $app->user->school->name }}
                    </span>
                @endif
                <span class="text-[#64748b]">
                    {{ $app->user?->alumniProfile?->major?->name ?? 'Profil belum lengkap' }}
                    @if($app->user?->alumniProfile?->graduation_year)
                        ({{ $app->user->alumniProfile->graduation_year }})
                    @endif
                </span>
            </div>
        </td>
        <td class="px-4 py-3 align-top">
            <p class="font-semibold text-[#0f172a]">{{ $app->jobVacancy?->title ?? '[Dihapus]' }}</p>
            <p class="text-xs font-semibold text-[#0084f4]">{{ $app->jobVacancy?->company_name }}</p>
            <p class="text-[11px] text-slate-400">{{ $app->created_at->format('d M Y, H:i') }}</p>
        </td>
        <td class="px-4 py-3 align-top text-xs max-w-xs space-y-2">
            <div class="flex flex-wrap items-center gap-1.5">
                <button type="button"
                    onclick="window.lacakPreviewCv && window.lacakPreviewCv(@js(route('documents.cv', $app)), @js('CV Pelamar: ' . ($app->user?->name ?? 'Alumni')))"
                    class="inline-flex items-center gap-1.5 border border-slate-300 bg-[#fafbfc] hover:border-[#0084f4] px-2.5 py-1.5 font-semibold text-[#0f172a] transition cursor-pointer">
                    <i data-lucide="file-text" class="h-3.5 w-3.5 text-[#0084f4]"></i>
                    <span>Pratinjau CV</span>
                </button>
                <a href="{{ route('documents.cv', $app) }}" target="_blank" data-no-spa
                    class="inline-flex items-center gap-1 border border-slate-300 bg-white hover:border-[#0084f4] px-2.5 py-1.5 font-semibold text-[#0084f4] transition">
                    <span>Tab Baru</span>
                </a>
            </div>
            @if($app->cover_letter)
                <p class="text-[#64748b] line-clamp-2">{{ $app->cover_letter }}</p>
            @endif
        </td>
        <td class="px-4 py-3 align-top">
            <form method="POST" action="{{ route('admin.applications.status', $app) }}" class="space-y-1.5 w-full max-w-[260px]">
                @csrf @method('PATCH')
                <div class="flex items-stretch gap-1.5 w-full">
                    <x-ui.dropdown-select
                        name="status"
                        :value="$app->status"
                        :options="\App\Models\JobApplication::statusLabels()"
                        size="sm"
                        class="flex-1 min-w-0"
                    />
                    <button type="submit" class="bg-[#0f172a] hover:bg-[#0084f4] text-white px-3 py-1.5 text-xs font-semibold transition cursor-pointer shrink-0">Simpan</button>
                </div>
                <input type="text" name="admin_notes" value="{{ $app->admin_notes }}" placeholder="Catatan untuk pelamar (opsional)..."
                    class="w-full border border-slate-300 bg-white px-2.5 py-1.5 text-xs focus:border-[#0084f4] focus:outline-none">
            </form>
        </td>
        <td class="px-4 py-3 align-top text-right whitespace-nowrap">
            <form method="POST" action="{{ route('admin.applications.destroy', $app) }}"
                data-confirm="Hapus data lamaran ini secara permanen?"
                data-confirm-title="Hapus Data Lamaran"
                data-confirm-label="Ya, Hapus"
                class="inline">
                @csrf @method('DELETE')
                <button type="submit" class="inline-flex items-center gap-1 border border-rose-200 bg-rose-50 px-2.5 py-1.5 text-xs font-semibold text-[#be123c] hover:bg-[#be123c] hover:text-white hover:border-[#be123c] transition cursor-pointer">
                    <i data-lucide="trash-2" class="h-3.5 w-3.5"></i>
                    <span>Hapus</span>
                </button>
            </form>
        </td>
    </tr>
@endforeach
