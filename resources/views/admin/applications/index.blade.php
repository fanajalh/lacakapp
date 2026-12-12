@extends('layouts.dashboard')

@section('title', 'Lamaran Kerja — Lacak.app Admin')
@section('page_title', 'Review & Tracking Lamaran Masuk')

@section('content')
<div class="flex flex-wrap items-center border border-slate-300 divide-x divide-slate-300 bg-white text-xs font-semibold w-fit">
    @foreach(['' => 'Semua', 'pending' => 'Menunggu', 'reviewed' => 'Ditinjau', 'accepted' => 'Diterima', 'rejected' => 'Ditolak'] as $k => $lbl)
        <a href="{{ route('admin.applications.index', $k ? ['status' => $k] : []) }}"
            class="px-4 py-2 transition {{ $status === $k ? 'bg-[#0f172a] text-white' : 'text-[#64748b] hover:bg-[#fafbfc] hover:text-[#0f172a]' }}">
            {{ $lbl }}
        </a>
    @endforeach
</div>

<div class="bg-white border border-slate-300">
    <div class="overflow-x-auto lg:overflow-visible">
        <table class="min-w-full divide-y divide-slate-300 text-sm">
            <thead class="bg-[#fafbfc] text-[11px] font-bold uppercase text-[#64748b]">
                <tr>
                    <th class="px-4 py-3 text-left">Pelamar</th>
                    <th class="px-4 py-3 text-left">Lowongan</th>
                    <th class="px-4 py-3 text-left">CV &amp; Surat</th>
                    <th class="px-4 py-3 text-left">Update Status &amp; Catatan</th>
                    <th class="px-4 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200">
                @forelse($applications as $app)
                    <tr class="hover:bg-[#fafbfc]">
                        <td class="px-4 py-3 align-top">
                            <p class="font-bold text-[#0f172a]">{{ $app->user?->name }}</p>
                            <p class="text-xs text-[#64748b]">{{ $app->user?->school?->name }}</p>
                            <p class="text-[11px] text-slate-400">{{ $app->user?->alumniProfile?->major?->name ?? 'Profil belum lengkap' }}</p>
                        </td>
                        <td class="px-4 py-3 align-top">
                            <p class="font-semibold text-[#0f172a]">{{ $app->jobVacancy?->title ?? '[Dihapus]' }}</p>
                            <p class="text-xs font-semibold text-[#0084f4]">{{ $app->jobVacancy?->company_name }}</p>
                            <p class="text-[11px] text-slate-400">{{ $app->created_at->format('d M Y, H:i') }}</p>
                        </td>
                        <td class="px-4 py-3 align-top text-xs max-w-xs">
                            <x-ui.arrow-link :href="route('documents.cv', $app)" target="_blank" variant="dark" class="border border-slate-300 bg-[#fafbfc] px-2.5 py-1.5 hover:border-[#0084f4]">Lihat CV</x-ui.arrow-link>
                            @if($app->cover_letter)
                                <p class="mt-2 text-[#64748b] line-clamp-2">{{ $app->cover_letter }}</p>
                            @endif
                        </td>
                        <td class="px-4 py-3 align-top">
                            <form method="POST" action="{{ route('admin.applications.status', $app) }}" class="space-y-2 max-w-xs">
                                @csrf @method('PATCH')
                                <div class="flex gap-2">
                                    <x-ui.dropdown-select
                                        name="status"
                                        :value="$app->status"
                                        :options="\App\Models\JobApplication::statusLabels()"
                                        size="sm"
                                        class="min-w-[130px]"
                                    />
                                    <button type="submit" class="bg-[#0f172a] hover:bg-[#0084f4] text-white px-3 py-1.5 text-xs font-semibold transition cursor-pointer">Simpan</button>
                                </div>
                                <input type="text" name="admin_notes" value="{{ $app->admin_notes }}" placeholder="Catatan untuk pelamar (opsional)..."
                                    class="w-full border border-slate-300 px-2.5 py-1.5 text-xs">
                            </form>
                        </td>
                        <td class="px-4 py-3 align-top text-right whitespace-nowrap">
                            <form method="POST" action="{{ route('admin.applications.destroy', $app) }}" onsubmit="return confirm('Hapus data lamaran ini secara permanen?')" class="inline">
                                @csrf @method('DELETE')
                                <button type="submit" class="inline-flex items-center gap-1 border border-rose-200 bg-rose-50 px-2.5 py-1.5 text-xs font-semibold text-[#be123c] hover:bg-[#be123c] hover:text-white hover:border-[#be123c] transition cursor-pointer">
                                    <i data-lucide="trash-2" class="h-3.5 w-3.5"></i>
                                    <span>Hapus</span>
                                </button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-4 py-8 text-center text-xs text-[#64748b]">Belum ada lamaran masuk.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="p-4 border-t border-slate-200">{{ $applications->links() }}</div>
</div>
@endsection
