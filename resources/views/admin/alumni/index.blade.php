@extends('layouts.dashboard')

@section('title', 'Profil Alumni — Lacak.app Admin')
@section('page_title', 'Rekap Profil Alumni')

@section('content')
<div class="bg-white border border-slate-300 p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
    <div>
        <h2 class="text-sm font-bold text-[#0f172a]">Daftar Profil Alumni</h2>
        <p class="text-xs text-[#64748b]">Kelola data jurusan, tahun lulus, kontak, dan resume alumni terdaftar.</p>
    </div>
    <form method="GET" class="flex gap-2 w-full sm:w-auto sm:min-w-[320px]">
        <input type="text" name="search" value="{{ $search }}" placeholder="Cari nama atau NISN alumni..." class="flex-1 border border-slate-300 bg-[#fafbfc] px-3 py-2 text-xs focus:bg-white focus:border-[#0084f4] focus:outline-none">
        <button type="submit" class="bg-[#0f172a] hover:bg-[#0084f4] text-white px-4 py-2 text-xs font-semibold transition cursor-pointer">Cari</button>
    </form>
</div>

<div class="bg-white border border-slate-300" x-data="{ editingId: null }">
    <div class="overflow-x-auto lg:overflow-visible">
        <table class="min-w-full divide-y divide-slate-300 text-sm">
            <thead class="bg-[#fafbfc] text-[11px] font-bold uppercase text-[#64748b]">
                <tr>
                    <th class="px-4 py-3 text-left">Alumni</th>
                    <th class="px-4 py-3 text-left">Sekolah &amp; Jurusan</th>
                    <th class="px-4 py-3 text-center">Lulus</th>
                    <th class="px-4 py-3 text-left">Status Tracer</th>
                    <th class="px-4 py-3 text-left">Kontak &amp; Resume</th>
                    <th class="px-4 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200">
                @forelse($profiles as $profile)
                    @php
                        $schoolMajors = $majors->where('school_id', $profile->user?->school_id);
                        $tracerBadge = match($profile->tracerSubmission?->status) {
                            'bekerja' => 'border-emerald-300 bg-emerald-50 text-[#16a34a]',
                            'kuliah' => 'border-sky-300 bg-[#f2f6fb] text-[#0084f4]',
                            'wirausaha' => 'border-violet-300 bg-violet-50 text-violet-700',
                            'belum_bekerja' => 'border-amber-300 bg-amber-50 text-amber-800',
                            default => 'border-slate-300 bg-slate-100 text-[#64748b]',
                        };
                    @endphp
                    <tr class="hover:bg-[#fafbfc]">
                        <td class="px-4 py-3">
                            <p class="font-bold text-[#0f172a]">{{ $profile->user?->name }}</p>
                            <p class="text-xs text-[#64748b]">NISN: {{ $profile->user?->nisn ?? '-' }}</p>
                        </td>
                        <td class="px-4 py-3">
                            <p class="text-xs font-semibold text-[#0f172a]">{{ $profile->user?->school?->name }}</p>
                            <p class="text-xs text-[#64748b]">{{ $profile->major?->name ?? '-' }}</p>
                        </td>
                        <td class="px-4 py-3 text-center font-semibold tabular-nums">{{ $profile->graduation_year }}</td>
                        <td class="px-4 py-3 whitespace-nowrap">
                            @if($profile->tracerSubmission)
                                <span class="inline-flex border px-2.5 py-0.5 text-xs font-bold whitespace-nowrap {{ $tracerBadge }}">
                                    {{ $profile->tracerSubmission->statusLabel() }}
                                </span>
                            @else
                                <span class="text-xs text-slate-400">Belum mengisi</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-xs whitespace-nowrap">
                            <p class="text-[#0f172a]">{{ $profile->phone_number ?? '-' }}</p>
                            @if($profile->resume_url)
                                <a href="{{ route('documents.resume', $profile) }}" target="_blank" class="font-bold text-[#0084f4] hover:underline">Lihat Resume PDF</a>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-right whitespace-nowrap">
                            <div class="inline-flex items-center gap-1.5">
                                <button type="button" @click="editingId = editingId === {{ $profile->id }} ? null : {{ $profile->id }}" class="inline-flex items-center gap-1 border border-slate-300 bg-white px-2.5 py-1.5 text-xs font-semibold text-[#0f172a] hover:border-[#0084f4] hover:text-[#0084f4] transition cursor-pointer">
                                    <i data-lucide="pencil" class="h-3 w-3"></i>
                                    <span x-text="editingId === {{ $profile->id }} ? 'Tutup' : 'Edit'">Edit</span>
                                </button>
                                <form method="POST" action="{{ route('admin.alumni.destroy', $profile) }}" onsubmit="return confirm('Hapus profil alumni ini?')" class="inline">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="inline-flex items-center gap-1 border border-rose-200 bg-rose-50 px-2.5 py-1.5 text-xs font-semibold text-[#be123c] hover:bg-[#be123c] hover:text-white hover:border-[#be123c] transition cursor-pointer">
                                        <i data-lucide="trash-2" class="h-3 w-3"></i>
                                        <span>Hapus</span>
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
                                        :options="$schoolMajors->mapWithKeys(fn($m) => [$m->id => $m->code . ' — ' . $m->name])->all()"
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
                @empty
                    <tr><td colspan="6" class="px-4 py-8 text-center text-xs text-[#64748b]">Belum ada profil alumni.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="p-4 border-t border-slate-200">{{ $profiles->links() }}</div>
</div>
@endsection
