@extends('layouts.dashboard')

@section('title', 'Profil & Pengalaman | Lacak.app')
@section('page_title', 'Profil Profesional & Pengalaman Alumni')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
    <div class="lg:col-span-7 bg-white border border-slate-300">
        <div class="px-6 py-4 border-b border-slate-300 bg-[#fafbfc]">
            <h1 class="text-sm font-bold text-[#0f172a]">Biodata &amp; Berkas Profesional</h1>
            <p class="text-xs text-[#64748b] mt-0.5">{{ $user->school?->name }}</p>
        </div>
        <form method="POST" action="{{ route('alumni.profile.update') }}" enctype="multipart/form-data" class="p-6 space-y-4">
            @csrf
            <div class="flex items-center gap-4 pb-4 border-b border-slate-200"
                x-data="{
                    savedUrl: @js($profile?->avatar_url ? asset('storage/' . $profile->avatar_url) : null),
                    previewUrl: @js($profile?->avatar_url ? asset('storage/' . $profile->avatar_url) : null),
                    hasNewPhoto: false,
                    onPickAvatar(e) {
                        const file = e.target.files?.[0];
                        if (!file) {
                            this.hasNewPhoto = false;
                            this.previewUrl = this.savedUrl;
                            return;
                        }
                        if (this.previewUrl && this.previewUrl.startsWith('blob:')) {
                            URL.revokeObjectURL(this.previewUrl);
                        }
                        this.previewUrl = URL.createObjectURL(file);
                        this.hasNewPhoto = true;
                    }
                }">
                <img x-show="previewUrl" x-cloak :src="previewUrl" alt="Avatar" class="h-16 w-16 object-cover border border-slate-300 shrink-0">
                <div x-show="!previewUrl" class="flex h-16 w-16 items-center justify-center bg-[#0084f4] text-xl font-bold text-white shrink-0">
                    {{ strtoupper(substr($user->name, 0, 1)) }}
                </div>
                <div class="flex-1 min-w-0">
                    <label class="block text-xs font-bold text-[#0f172a] mb-1">Foto Profil (JPG/PNG/WEBP, maks 2 MB)</label>
                    <input type="file" name="avatar" accept="image/jpeg,image/png,image/webp" @change="onPickAvatar($event)"
                        class="text-xs text-[#64748b] file:mr-3 file:border file:border-slate-300 file:bg-[#fafbfc] file:px-3 file:py-1.5 file:font-semibold file:text-[#0f172a] cursor-pointer">
                    <p x-show="hasNewPhoto" x-cloak class="mt-1.5 text-[11px] font-semibold text-[#0084f4]">
                        Preview foto baru aktif. Klik "Simpan Profil Alumni" untuk menyimpan.
                    </p>
                </div>
            </div>

            <div class="grid sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold text-[#0f172a] mb-1">Nama Lengkap *</label>
                    <input type="text" name="name" value="{{ old('name', $user->name) }}" required class="w-full border border-slate-300 px-3 py-2 text-sm focus:border-[#0084f4] focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-bold text-[#0f172a] mb-1">NISN (10 Digit)</label>
                    <input type="text" name="nisn" value="{{ old('nisn', $user->nisn) }}" maxlength="10" class="w-full border border-slate-300 px-3 py-2 text-sm focus:border-[#0084f4] focus:outline-none">
                </div>
            </div>

            <div class="grid sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold text-[#0f172a] mb-1">Jurusan *</label>
                    <x-ui.dropdown-select
                        name="major_id"
                        :value="old('major_id', $profile?->major_id)"
                        placeholder="Pilih Jurusan"
                        :options="$majors->mapWithKeys(fn($m) => [$m->id => $m->code . ' / ' . $m->name])->all()"
                        :required="true"
                        size="lg"
                    />
                </div>
                <div>
                    <label class="block text-xs font-bold text-[#0f172a] mb-1">Tahun Lulus *</label>
                    <input type="number" name="graduation_year" value="{{ old('graduation_year', $profile?->graduation_year ?? date('Y')) }}" min="2000" max="{{ date('Y') + 1 }}" required class="w-full border border-slate-300 px-3 py-2 text-sm focus:border-[#0084f4] focus:outline-none">
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold text-[#0f172a] mb-1">Nomor HP / WhatsApp *</label>
                <input type="text" name="phone_number" value="{{ old('phone_number', $profile?->phone_number) }}" required placeholder="081234567890" class="w-full border border-slate-300 px-3 py-2 text-sm focus:border-[#0084f4] focus:outline-none">
            </div>

            <div>
                <label class="block text-xs font-bold text-[#0f172a] mb-1">Tentang Saya</label>
                <textarea name="about_me" rows="3" class="w-full border border-slate-300 px-3 py-2 text-sm focus:border-[#0084f4] focus:outline-none">{{ old('about_me', $profile?->about_me) }}</textarea>
            </div>

            <div>
                <label class="block text-xs font-bold text-[#0f172a] mb-1">Keahlian / Skills (pisahkan koma)</label>
                <input type="text" name="skills_text" value="{{ old('skills_text', is_array($profile?->skills) ? implode(', ', $profile->skills) : '') }}" placeholder="Laravel, Desain Grafis, Excel" class="w-full border border-slate-300 px-3 py-2 text-sm focus:border-[#0084f4] focus:outline-none">
            </div>

            <div class="grid sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold text-[#0f172a] mb-1">URL LinkedIn</label>
                    <input type="url" name="linkedin_url" value="{{ old('linkedin_url', $profile?->linkedin_url) }}" class="w-full border border-slate-300 px-3 py-2 text-sm focus:border-[#0084f4] focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-bold text-[#0f172a] mb-1">URL Portofolio</label>
                    <input type="url" name="portfolio_url" value="{{ old('portfolio_url', $profile?->portfolio_url) }}" class="w-full border border-slate-300 px-3 py-2 text-sm focus:border-[#0084f4] focus:outline-none">
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold text-[#0f172a] mb-1">Resume / CV PDF (maks 5 MB)</label>
                <input type="file" name="resume" accept=".pdf" class="text-xs text-[#64748b] file:mr-3 file:border file:border-slate-300 file:bg-[#fafbfc] file:px-3 file:py-1.5 file:font-semibold file:text-[#0f172a]">
                @if($profile?->resume_url)
                    <p class="mt-1.5 text-xs">Resume saat ini: <a href="{{ route('documents.resume', $profile) }}" target="_blank" class="font-bold text-[#0084f4] hover:underline">Lihat PDF</a></p>
                @endif
            </div>

            <button type="submit" class="bg-[#0f172a] hover:bg-[#0084f4] text-white px-5 py-2.5 text-xs font-semibold transition cursor-pointer">
                Simpan Profil Alumni
            </button>
        </form>
    </div>

    <div class="lg:col-span-5 space-y-5">
        <div class="bg-white border border-slate-300" x-data="{ isCurrent: false }">
            <div class="px-6 py-4 border-b border-slate-300 bg-[#fafbfc]">
                <h2 class="text-sm font-bold text-[#0f172a]">Tambah Pengalaman Kerja / PKL / Organisasi</h2>
            </div>
            <div class="p-6">
                @if(!$profile)
                    <p class="text-xs text-amber-800 bg-amber-50 border border-amber-300 p-3">Simpan biodata profil terlebih dahulu untuk menambah riwayat pengalaman.</p>
                @else
                    <form method="POST" action="{{ route('alumni.experiences.store') }}" class="space-y-3">
                        @csrf
                        <div>
                            <label class="block text-xs font-bold text-[#0f172a] mb-1">Perusahaan / Instansi *</label>
                            <input type="text" name="company_name" required class="w-full border border-slate-300 px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-[#0f172a] mb-1">Posisi / Jabatan *</label>
                            <input type="text" name="position" required class="w-full border border-slate-300 px-3 py-2 text-sm">
                        </div>
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-bold text-[#0f172a] mb-1">Tanggal Mulai *</label>
                                <input type="date" name="start_date" required class="w-full border border-slate-300 px-3 py-2 text-sm">
                            </div>
                            <div x-show="!isCurrent">
                                <label class="block text-xs font-bold text-[#0f172a] mb-1">Tanggal Selesai</label>
                                <input type="date" name="end_date" :disabled="isCurrent" class="w-full border border-slate-300 px-3 py-2 text-sm">
                            </div>
                        </div>
                        <label class="flex items-center gap-2 text-xs text-[#64748b] cursor-pointer">
                            <input type="checkbox" name="is_current" value="1" x-model="isCurrent" class="border-slate-300 text-[#0084f4]">
                            <span>Masih berlangsung hingga sekarang</span>
                        </label>
                        <div>
                            <label class="block text-xs font-bold text-[#0f172a] mb-1">Deskripsi</label>
                            <textarea name="description" rows="2" class="w-full border border-slate-300 px-3 py-2 text-sm"></textarea>
                        </div>
                        <button type="submit" class="w-full inline-flex items-center justify-center gap-1.5 bg-[#0f172a] hover:bg-[#0084f4] text-white py-2.5 text-xs font-semibold transition cursor-pointer">
                            <i data-lucide="plus" class="h-3.5 w-3.5"></i>
                            <span>Tambah Pengalaman</span>
                        </button>
                    </form>
                @endif
            </div>
        </div>

        <div class="bg-white border border-slate-300" x-data="{ editingExpId: null }">
            <div class="px-6 py-4 border-b border-slate-300 bg-[#fafbfc]">
                <h2 class="text-sm font-bold text-[#0f172a]">Riwayat Pengalaman</h2>
            </div>
            <div class="divide-y divide-slate-200">
                @forelse($profile?->experiences ?? [] as $exp)
                    <div class="p-4 space-y-3" x-data="{ editCurrent: {{ $exp->is_current ? 'true' : 'false' }} }">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <p class="text-sm font-bold text-[#0f172a]">{{ $exp->position }}</p>
                                <p class="text-xs font-semibold text-[#0084f4]">{{ $exp->company_name }}</p>
                                <p class="text-[11px] text-[#64748b] mt-0.5">{{ $exp->start_date->format('M Y') }} s.d. {{ $exp->is_current ? 'Sekarang' : ($exp->end_date?->format('M Y') ?? '-') }}</p>
                                @if($exp->description)<p class="text-xs text-[#64748b] mt-1.5">{{ $exp->description }}</p>@endif
                            </div>
                            <div class="flex items-center gap-1.5 shrink-0">
                                <button type="button" @click="editingExpId = editingExpId === {{ $exp->id }} ? null : {{ $exp->id }}" class="inline-flex items-center gap-1 border border-slate-300 bg-white px-2.5 py-1 text-xs font-semibold text-[#0f172a] hover:border-[#0084f4] hover:text-[#0084f4] transition cursor-pointer">
                                    <i data-lucide="pencil" class="h-3 w-3"></i>
                                    <span x-text="editingExpId === {{ $exp->id }} ? 'Tutup' : 'Edit'">Edit</span>
                                </button>
                                <form method="POST" action="{{ route('alumni.experiences.destroy', $exp->id) }}" data-confirm="Hapus pengalaman ini?" data-confirm-title="Hapus Pengalaman" data-confirm-label="Ya, Hapus">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="inline-flex items-center gap-1 border border-rose-200 bg-rose-50 px-2.5 py-1 text-xs font-semibold text-[#be123c] hover:bg-[#be123c] hover:text-white hover:border-[#be123c] transition cursor-pointer">
                                        <i data-lucide="trash-2" class="h-3 w-3"></i>
                                        <span>Hapus</span>
                                    </button>
                                </form>
                            </div>
                        </div>

                        <form x-show="editingExpId === {{ $exp->id }}" x-cloak method="POST" action="{{ route('alumni.experiences.update', $exp->id) }}" class="border border-slate-300 bg-[#fafbfc] p-4 space-y-3">
                            @csrf @method('PUT')
                            <div>
                                <label class="block text-xs font-bold text-[#0f172a] mb-1">Perusahaan / Instansi *</label>
                                <input type="text" name="company_name" required value="{{ $exp->company_name }}" class="w-full border border-slate-300 bg-white px-3 py-2 text-xs">
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-[#0f172a] mb-1">Posisi / Jabatan *</label>
                                <input type="text" name="position" required value="{{ $exp->position }}" class="w-full border border-slate-300 bg-white px-3 py-2 text-xs">
                            </div>
                            <div class="grid grid-cols-2 gap-3">
                                <div>
                                    <label class="block text-xs font-bold text-[#0f172a] mb-1">Tanggal Mulai *</label>
                                    <input type="date" name="start_date" required value="{{ $exp->start_date?->format('Y-m-d') }}" class="w-full border border-slate-300 bg-white px-2.5 py-1.5 text-xs">
                                </div>
                                <div x-show="!editCurrent">
                                    <label class="block text-xs font-bold text-[#0f172a] mb-1">Tanggal Selesai</label>
                                    <input type="date" name="end_date" :disabled="editCurrent" value="{{ $exp->end_date?->format('Y-m-d') }}" class="w-full border border-slate-300 bg-white px-2.5 py-1.5 text-xs">
                                </div>
                            </div>
                            <label class="flex items-center gap-2 text-xs text-[#64748b] cursor-pointer">
                                <input type="checkbox" name="is_current" value="1" x-model="editCurrent" class="border-slate-300 text-[#0084f4]">
                                <span>Masih berlangsung hingga sekarang</span>
                            </label>
                            <div>
                                <label class="block text-xs font-bold text-[#0f172a] mb-1">Deskripsi</label>
                                <textarea name="description" rows="2" class="w-full border border-slate-300 bg-white px-3 py-2 text-xs">{{ $exp->description }}</textarea>
                            </div>
                            <div class="flex justify-end gap-2">
                                <button type="button" @click="editingExpId = null" class="border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-[#64748b] cursor-pointer">Batal</button>
                                <button type="submit" class="bg-[#0f172a] hover:bg-[#0084f4] text-white px-3 py-1.5 text-xs font-semibold transition cursor-pointer">Simpan</button>
                            </div>
                        </form>
                    </div>
                @empty
                    <p class="p-5 text-xs text-[#64748b]">Belum ada riwayat pengalaman.</p>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
