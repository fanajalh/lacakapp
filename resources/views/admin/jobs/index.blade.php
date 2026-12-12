@extends('layouts.dashboard')

@section('title', 'Lowongan Kerja | Lacak.app Admin')
@section('page_title', 'Lowongan Kerja BKK')

@section('content')
<div class="space-y-5" x-data="{ showForm: {{ $errors->any() ? 'true' : 'false' }}, editingId: null, copiedJobId: null }">
    <div class="bg-white border border-slate-300 p-4 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-sm font-bold text-[#0f172a]">Daftar Lowongan Kerja</h2>
            <p class="text-xs text-[#64748b]">Lowongan aktif otomatis tampil di Portal Alumni untuk seluruh alumni lintas sekolah.</p>
        </div>
        <button type="button" @click="showForm = !showForm" class="inline-flex items-center gap-1.5 bg-[#0084f4] hover:bg-[#0267c1] text-white px-4 py-2 text-xs font-semibold transition cursor-pointer">
            <i data-lucide="plus" class="h-3.5 w-3.5"></i>
            <span x-text="showForm ? 'Tutup Form' : 'Tambah Lowongan'">Tambah Lowongan</span>
        </button>
    </div>

    <div x-show="showForm" x-cloak class="bg-white border border-slate-300 p-6">
        <h3 class="text-sm font-bold text-[#0f172a] mb-4 pb-3 border-b border-slate-200">Publikasikan Lowongan Baru</h3>
        <form method="POST" action="{{ route('admin.jobs.store') }}" enctype="multipart/form-data" class="grid sm:grid-cols-2 gap-4">
            @csrf
            @if(auth()->user()->isSuperAdmin())
                <div class="sm:col-span-2">
                    <label class="block text-xs font-bold text-[#0f172a] mb-1">Sumber / Penyelenggara BKK</label>
                    <x-ui.dropdown-select
                        name="school_id"
                        :value="old('school_id', '')"
                        placeholder="Pusat / Semua SMK (Nasional)"
                        :options="$schools->pluck('name', 'id')->all()"
                        size="lg"
                    />
                </div>
            @endif
            <div>
                <label class="block text-xs font-bold text-[#0f172a] mb-1">Judul Posisi *</label>
                <input type="text" name="title" required placeholder="Junior Web Developer" class="w-full border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-bold text-[#0f172a] mb-1">Nama Perusahaan *</label>
                <input type="text" name="company_name" required placeholder="PT Griyasoft Nusantara" class="w-full border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-bold text-[#0f172a] mb-1">Lokasi</label>
                <input type="text" name="location" placeholder="Purwokerto" class="w-full border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-bold text-[#0f172a] mb-1">Batas Lamaran</label>
                <input type="date" name="expires_at" class="w-full border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div class="sm:col-span-2">
                <label class="block text-xs font-bold text-[#0f172a] mb-1">Banner / Poster Loker (Opsional)</label>
                <input type="file" name="banner" accept="image/*" class="text-xs text-[#64748b] file:mr-2 file:border file:border-slate-300 file:bg-[#fafbfc] file:px-3 file:py-1.5 file:font-semibold file:text-[#0f172a]">
            </div>
            <div>
                <label class="block text-xs font-bold text-[#0f172a] mb-1">Deskripsi Pekerjaan *</label>
                <textarea name="description" rows="3" required class="w-full border border-slate-300 px-3 py-2 text-sm"></textarea>
            </div>
            <div>
                <label class="block text-xs font-bold text-[#0f172a] mb-1">Persyaratan *</label>
                <textarea name="requirements" rows="3" required class="w-full border border-slate-300 px-3 py-2 text-sm"></textarea>
            </div>
            <div class="sm:col-span-2 flex flex-wrap items-center justify-between gap-3 pt-2 border-t border-slate-200">
                <label class="flex items-center gap-2 text-xs text-[#64748b] cursor-pointer">
                    <input type="checkbox" name="is_active" value="1" checked class="border-slate-300 text-[#0084f4]">
                    <span>Langsung tayangkan</span>
                </label>
                <button type="submit" class="bg-[#0f172a] hover:bg-[#0084f4] text-white px-5 py-2 text-xs font-semibold transition cursor-pointer">Simpan Lowongan</button>
            </div>
        </form>
    </div>

    <div class="bg-white border border-slate-300">
        <div class="overflow-x-auto lg:overflow-visible">
            <table class="min-w-full divide-y divide-slate-300 text-sm">
                <thead class="bg-[#fafbfc] text-[11px] font-bold uppercase text-[#64748b]">
                    <tr>
                        <th class="px-4 py-3 text-left">Lowongan</th>
                        <th class="px-4 py-3 text-left">Lingkup</th>
                        <th class="px-4 py-3 text-center">Pelamar</th>
                        <th class="px-4 py-3 text-center">Status</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @foreach($jobs as $job)
                        @php $canEdit = auth()->user()->isSuperAdmin() || $job->school_id === auth()->user()->school_id; @endphp
                        <tr class="hover:bg-[#fafbfc]">
                            <td class="px-4 py-3.5 min-w-[270px]">
                                <div class="flex items-center gap-3">
                                    <img src="{{ !empty($job->images) && isset($job->images[0]) ? asset('storage/' . $job->images[0]) : asset('images/bkk-career-banner.jpg') }}"
                                        alt="{{ $job->title }}" class="h-11 w-16 object-cover border border-slate-300 shrink-0">
                                    <div class="min-w-0">
                                        <p class="font-bold text-[#0f172a] leading-snug">{{ $job->title }}</p>
                                        <p class="text-xs text-[#64748b] mt-0.5">
                                            <span>{{ $job->company_name }}</span>
                                            <span class="whitespace-nowrap">&middot; Batas: {{ $job->expires_at?->format('d M Y') ?? 'Terbuka' }}</span>
                                        </p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-3.5 font-mono text-xs text-[#0084f4] font-bold whitespace-nowrap">{{ $job->school?->code ?? 'PUSAT' }}</td>
                            <td class="px-4 py-3.5 text-center font-bold tabular-nums">
                                <a href="{{ route('admin.applications.index', ['job_id' => $job->id]) }}" class="text-[#0084f4] hover:underline">{{ $job->job_applications_count }}</a>
                            </td>
                            <td class="px-4 py-3.5 text-center whitespace-nowrap">
                                <span class="border px-2 py-0.5 text-[11px] font-bold {{ $job->is_active ? 'border-emerald-300 bg-emerald-50 text-[#16a34a]' : 'border-slate-300 bg-slate-100 text-[#64748b]' }}">
                                    {{ $job->is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </td>
                            <td class="px-4 py-3.5 text-right whitespace-nowrap">
                                @if($canEdit)
                                    <div class="inline-grid grid-cols-3 gap-1.5 text-xs font-semibold">
                                        <button type="button" @click="editingId = editingId === {{ $job->id }} ? null : {{ $job->id }}"
                                            class="w-full inline-flex items-center justify-center gap-1 border border-slate-300 bg-white px-2.5 py-1.5 text-[#0f172a] hover:border-[#0084f4] hover:text-[#0084f4] transition cursor-pointer">
                                            <i data-lucide="pencil" class="h-3 w-3 shrink-0"></i>
                                            <span x-text="editingId === {{ $job->id }} ? 'Tutup' : 'Edit'">Edit</span>
                                        </button>
                                        <form method="POST" action="{{ route('admin.jobs.toggle', $job) }}" class="contents">
                                            @csrf @method('PATCH')
                                            <button type="submit"
                                                class="w-full inline-flex items-center justify-center gap-1 border border-sky-200 bg-[#f2f6fb] px-2.5 py-1.5 text-[#0084f4] hover:bg-[#0084f4] hover:text-white hover:border-[#0084f4] transition cursor-pointer">
                                                {{ $job->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                            </button>
                                        </form>
                                        <form method="POST" action="{{ route('admin.jobs.destroy', $job) }}" data-confirm="Hapus lowongan ini?" data-confirm-title="Hapus Lowongan Kerja" data-confirm-label="Ya, Hapus" class="contents">
                                            @csrf @method('DELETE')
                                            <button type="submit"
                                                class="w-full inline-flex items-center justify-center gap-1 border border-rose-200 bg-rose-50 px-2.5 py-1.5 text-[#be123c] hover:bg-[#be123c] hover:text-white hover:border-[#be123c] transition cursor-pointer">
                                                <i data-lucide="trash-2" class="h-3 w-3 shrink-0"></i>
                                                <span>Hapus</span>
                                            </button>
                                        </form>

                                        @if($job->hrd_token_enabled && $job->hrd_token)
                                            @php $jobHrdUrl = route('hrd.review.show', $job->hrd_token); @endphp
                                            <button type="button"
                                                @click="window.lacakCopyText(@js($jobHrdUrl)).then(ok => { if (ok) { copiedJobId = {{ $job->id }}; setTimeout(() => { if (copiedJobId === {{ $job->id }}) copiedJobId = null; }, 2000); } })"
                                                class="w-full inline-flex items-center justify-center gap-1 border border-emerald-300 bg-emerald-50 px-2.5 py-1.5 text-[#16a34a] hover:bg-emerald-100 transition cursor-pointer">
                                                <i data-lucide="copy" class="h-3 w-3 shrink-0"></i>
                                                <span x-text="copiedJobId === {{ $job->id }} ? 'Tersalin!' : 'Salin HRD'">Salin HRD</span>
                                            </button>
                                            <a href="{{ $jobHrdUrl }}" target="_blank" data-no-spa title="Buka Portal HRD"
                                                class="w-full inline-flex items-center justify-center gap-1 border border-slate-300 bg-white px-2.5 py-1.5 text-[#0084f4] hover:border-[#0084f4] transition">
                                                <i data-lucide="external-link" class="h-3 w-3 shrink-0"></i>
                                                <span>Buka HRD</span>
                                            </a>
                                            <form method="POST" action="{{ route('admin.jobs.hrd-link', $job) }}" class="contents">
                                                @csrf
                                                <button type="submit" title="Nonaktifkan Link Review HRD"
                                                    class="w-full inline-flex items-center justify-center gap-1 border border-slate-300 bg-white px-2.5 py-1.5 text-[#64748b] hover:border-rose-300 hover:text-[#be123c] transition cursor-pointer">
                                                    <i data-lucide="link-2-off" class="h-3 w-3 shrink-0"></i>
                                                    <span>Matikan</span>
                                                </button>
                                            </form>
                                        @else
                                            <form method="POST" action="{{ route('admin.jobs.hrd-link', $job) }}" class="col-span-3">
                                                @csrf
                                                <button type="submit" title="Aktifkan Link Review HRD"
                                                    class="w-full inline-flex items-center justify-center gap-1.5 border border-slate-300 bg-[#fafbfc] px-2.5 py-1.5 text-[#475569] hover:border-[#0084f4] hover:text-[#0084f4] transition cursor-pointer">
                                                    <i data-lucide="link-2" class="h-3 w-3 shrink-0"></i>
                                                    <span>Aktifkan Link HRD</span>
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                @else
                                    <span class="border border-slate-200 bg-[#fafbfc] px-2.5 py-1 text-[11px] font-semibold text-slate-400">Read-only (Pusat)</span>
                                @endif
                            </td>
                        </tr>
                        @if($canEdit)
                            <tr x-show="editingId === {{ $job->id }}" x-cloak class="bg-[#fafbfc]">
                                <td colspan="5" class="p-5 border-t border-slate-300">
                                    <form method="POST" action="{{ route('admin.jobs.update', $job) }}" enctype="multipart/form-data" class="grid sm:grid-cols-2 gap-4">
                                        @csrf @method('PUT')
                                        @if(auth()->user()->isSuperAdmin())
                                            <div class="sm:col-span-2">
                                                <label class="block text-xs font-bold text-[#0f172a] mb-1">Sumber / Penyelenggara BKK</label>
                                                <x-ui.dropdown-select
                                                    name="school_id"
                                                    :value="(string) ($job->school_id ?? '')"
                                                    placeholder="Pusat / Semua SMK (Nasional)"
                                                    :options="$schools->pluck('name', 'id')->all()"
                                                    size="lg"
                                                />
                                            </div>
                                        @endif
                                        <div>
                                            <label class="block text-xs font-bold text-[#0f172a] mb-1">Judul Posisi *</label>
                                            <input type="text" name="title" required value="{{ $job->title }}" class="w-full border border-slate-300 bg-white px-3 py-2 text-sm">
                                        </div>
                                        <div>
                                            <label class="block text-xs font-bold text-[#0f172a] mb-1">Nama Perusahaan *</label>
                                            <input type="text" name="company_name" required value="{{ $job->company_name }}" class="w-full border border-slate-300 bg-white px-3 py-2 text-sm">
                                        </div>
                                        <div>
                                            <label class="block text-xs font-bold text-[#0f172a] mb-1">Lokasi</label>
                                            <input type="text" name="location" value="{{ $job->location }}" class="w-full border border-slate-300 bg-white px-3 py-2 text-sm">
                                        </div>
                                        <div>
                                            <label class="block text-xs font-bold text-[#0f172a] mb-1">Batas Lamaran</label>
                                            <input type="date" name="expires_at" value="{{ $job->expires_at?->format('Y-m-d') }}" class="w-full border border-slate-300 bg-white px-3 py-2 text-sm">
                                        </div>
                                        <div class="sm:col-span-2">
                                            <label class="block text-xs font-bold text-[#0f172a] mb-1">Ganti Banner / Poster (Opsional)</label>
                                            <input type="file" name="banner" accept="image/*" class="text-xs text-[#64748b] file:mr-2 file:border file:border-slate-300 file:bg-white file:px-3 file:py-1.5 file:font-semibold file:text-[#0f172a]">
                                        </div>
                                        <div>
                                            <label class="block text-xs font-bold text-[#0f172a] mb-1">Deskripsi Pekerjaan *</label>
                                            <textarea name="description" rows="3" required class="w-full border border-slate-300 bg-white px-3 py-2 text-sm">{{ $job->description }}</textarea>
                                        </div>
                                        <div>
                                            <label class="block text-xs font-bold text-[#0f172a] mb-1">Persyaratan *</label>
                                            <textarea name="requirements" rows="3" required class="w-full border border-slate-300 bg-white px-3 py-2 text-sm">{{ $job->requirements }}</textarea>
                                        </div>
                                        <div class="sm:col-span-2 flex flex-wrap items-center justify-between gap-3 pt-2 border-t border-slate-200">
                                            <label class="flex items-center gap-2 text-xs text-[#64748b] cursor-pointer">
                                                <input type="checkbox" name="is_active" value="1" @checked($job->is_active) class="border-slate-300 text-[#0084f4]">
                                                <span>Lowongan Aktif</span>
                                            </label>
                                            <div class="flex items-center gap-2">
                                                <button type="button" @click="editingId = null" class="border border-slate-300 bg-white px-4 py-2 text-xs font-semibold text-[#64748b] hover:text-[#0f172a] cursor-pointer">Batal</button>
                                                <button type="submit" class="bg-[#0f172a] hover:bg-[#0084f4] text-white px-4 py-2 text-xs font-semibold transition cursor-pointer">Simpan Perubahan</button>
                                            </div>
                                        </div>
                                    </form>
                                </td>
                            </tr>
                        @endif
                    @endforeach
                </tbody>
            </table>
        </div>
        @if($jobs->hasPages())
            <div class="p-4 border-t border-slate-200">{{ $jobs->links() }}</div>
        @endif
    </div>
</div>
@endsection
