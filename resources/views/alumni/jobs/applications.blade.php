@extends('layouts.dashboard')

@section('title', 'Tracking Lamaran — Lacak.app')
@section('page_title', 'Tracking Status Lamaran Kerja Saya')

@section('content')
<div class="bg-white border border-slate-300 p-5 flex flex-wrap items-center justify-between gap-3">
    <div>
        <span class="text-[11px] font-bold uppercase tracking-wider text-[#0084f4]">Riwayat Pelamaran</span>
        <h1 class="text-lg font-bold text-[#0f172a]">Tracking Lamaran Saya</h1>
    </div>
    <a href="{{ route('alumni.jobs.index') }}" class="bg-[#0f172a] hover:bg-[#0084f4] text-white px-4 py-2 text-xs font-semibold transition">
        + Cari Lowongan Lain
    </a>
</div>

<div class="space-y-4" x-data="{ editingAppId: null }">
    @forelse($applications as $app)
        @php
            $badge = match($app->status) {
                'accepted' => 'bg-emerald-50 text-[#16a34a] border-emerald-300',
                'reviewed' => 'bg-[#f2f6fb] text-[#0084f4] border-sky-300',
                'rejected' => 'bg-rose-50 text-[#be123c] border-rose-300',
                default => 'bg-amber-50 text-amber-800 border-amber-300',
            };
            $steps = ['pending' => 1, 'reviewed' => 2, 'accepted' => 3, 'rejected' => 3];
            $currentStep = $steps[$app->status] ?? 1;
        @endphp
        <div class="bg-white border border-slate-300 p-5 sm:p-6">
            <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-3">
                <div>
                    <p class="text-xs font-bold text-[#0084f4]">{{ $app->jobVacancy?->company_name ?? '-' }}</p>
                    <h2 class="text-lg font-bold text-[#0f172a]">
                        @if($app->jobVacancy)
                            <a href="{{ route('alumni.jobs.show', $app->jobVacancy->id) }}" class="hover:text-[#0084f4]">{{ $app->jobVacancy->title }}</a>
                        @else
                            [Lowongan telah dihapus]
                        @endif
                    </h2>
                    <p class="text-xs text-[#64748b] mt-0.5">Dikirim {{ $app->created_at->format('d M Y, H:i') }} &middot; {{ $app->jobVacancy?->school?->name ?? 'BKK Pusat' }}</p>
                </div>
                <span class="self-start border px-3 py-1 text-xs font-bold {{ $badge }}">{{ $app->statusLabel() }}</span>
            </div>

            <div class="mt-4 grid grid-cols-3 border border-slate-300 divide-x divide-slate-300 text-center text-[11px] font-semibold">
                <div class="py-2 {{ $currentStep >= 1 ? 'bg-[#0f172a] text-white' : 'bg-[#fafbfc] text-[#64748b]' }}">01 / Lamaran Masuk</div>
                <div class="py-2 {{ $currentStep >= 2 ? 'bg-[#0084f4] text-white' : 'bg-[#fafbfc] text-[#64748b]' }}">02 / Ditinjau BKK</div>
                <div class="py-2 {{ $app->status === 'accepted' ? 'bg-[#16a34a] text-white' : ($app->status === 'rejected' ? 'bg-[#be123c] text-white' : 'bg-[#fafbfc] text-[#64748b]') }}">
                    03 / {{ $app->status === 'accepted' ? 'Diterima' : ($app->status === 'rejected' ? 'Ditolak' : 'Keputusan') }}
                </div>
            </div>

            @if($app->admin_notes)
                <div class="mt-4 border border-slate-300 bg-[#fafbfc] px-4 py-2.5 text-xs text-[#0f172a]">
                    <strong>Catatan BKK:</strong> {{ $app->admin_notes }}
                </div>
            @endif

            <div class="mt-4 pt-3 border-t border-slate-200 flex flex-wrap items-center justify-between gap-3 text-xs">
                <span class="text-[#64748b] line-clamp-1 max-w-xl">{{ $app->cover_letter ? 'Surat: ' . $app->cover_letter : 'Tanpa surat lamaran tambahan' }}</span>
                <div class="flex flex-wrap items-center gap-2">
                    <x-ui.arrow-link :href="route('documents.cv', $app)" target="_blank" variant="dark" class="border border-slate-300 bg-[#fafbfc] px-2.5 py-1.5 hover:border-[#0084f4]">Lihat Berkas CV</x-ui.arrow-link>
                    @if($app->status === 'pending')
                        <button type="button" @click="editingAppId = editingAppId === {{ $app->id }} ? null : {{ $app->id }}" class="inline-flex items-center gap-1 border border-slate-300 bg-white px-2.5 py-1.5 text-xs font-semibold text-[#0f172a] hover:border-[#0084f4] hover:text-[#0084f4] transition cursor-pointer">
                            <i data-lucide="pencil" class="h-3 w-3"></i>
                            <span x-text="editingAppId === {{ $app->id }} ? 'Tutup Edit' : 'Edit Lamaran'">Edit Lamaran</span>
                        </button>
                        <form method="POST" action="{{ route('alumni.applications.destroy', $app->id) }}" onsubmit="return confirm('Batalkan lamaran kerja ini?')" class="inline">
                            @csrf @method('DELETE')
                            <button type="submit" class="inline-flex items-center gap-1 border border-rose-200 bg-rose-50 px-2.5 py-1.5 text-xs font-semibold text-[#be123c] hover:bg-[#be123c] hover:text-white hover:border-[#be123c] transition cursor-pointer">
                                <i data-lucide="trash-2" class="h-3 w-3"></i>
                                <span>Batalkan</span>
                            </button>
                        </form>
                    @endif
                </div>
            </div>

            @if($app->status === 'pending')
                <form x-show="editingAppId === {{ $app->id }}" x-cloak method="POST" action="{{ route('alumni.applications.update', $app->id) }}" enctype="multipart/form-data" class="mt-4 border border-slate-300 bg-[#fafbfc] p-4 space-y-3">
                    @csrf @method('PUT')
                    <div>
                        <label class="block text-xs font-bold text-[#0f172a] mb-1">Ganti Berkas CV (PDF/DOC/DOCX, maks 5 MB, opsional)</label>
                        <input type="file" name="cv" accept=".pdf,.doc,.docx" class="w-full border border-slate-300 bg-white p-2 text-xs text-[#64748b] file:mr-2 file:border file:border-slate-300 file:bg-[#fafbfc] file:px-3 file:py-1 file:font-semibold file:text-[#0f172a]">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-[#0f172a] mb-1">Surat Lamaran</label>
                        <textarea name="cover_letter" rows="3" class="w-full border border-slate-300 bg-white px-3 py-2 text-xs">{{ $app->cover_letter }}</textarea>
                    </div>
                    <div class="flex justify-end gap-2">
                        <button type="button" @click="editingAppId = null" class="border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-[#64748b] cursor-pointer">Batal</button>
                        <button type="submit" class="bg-[#0f172a] hover:bg-[#0084f4] text-white px-4 py-1.5 text-xs font-semibold transition cursor-pointer">Simpan Perubahan</button>
                    </div>
                </form>
            @endif
        </div>
    @empty
        <div class="bg-white border border-slate-300 p-10 text-center text-xs text-[#64748b]">
            Anda belum pernah melamar pekerjaan. <a href="{{ route('alumni.jobs.index') }}" class="font-bold text-[#0084f4] hover:underline">Lihat lowongan tersedia</a>.
        </div>
    @endforelse
</div>

<div>{{ $applications->links() }}</div>
@endsection
