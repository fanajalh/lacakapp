@extends('layouts.dashboard')

@section('title', 'Tracer Study Alumni — Lacak.app')
@section('page_title', 'Kuesioner Tracer Study')

@section('content')
@if(!$profile)
    <div class="bg-white border border-slate-300 border-l-4 border-l-amber-500 p-6 space-y-3">
        <p class="text-sm font-bold text-[#0f172a]">Profil alumni Anda belum lengkap.</p>
        <p class="text-xs text-[#64748b]">Silakan lengkapi profil (jurusan, tahun lulus, nomor HP) terlebih dahulu sebelum mengisi kuesioner Tracer Study.</p>
        <x-ui.arrow-link :href="route('alumni.profile.edit')" variant="button-dark">Lengkapi Profil Sekarang</x-ui.arrow-link>
    </div>
@else
    @php
        $currentStatus = old('status', $submission?->status ?? 'bekerja');
        $work = $submission?->work;
        $study = $submission?->study;
        $ent = $submission?->entrepreneur;
    @endphp

    <div class="w-full bg-white border border-slate-300" x-data="{ status: '{{ $currentStatus }}' }">
        <div aria-hidden="true" class="grid grid-cols-6 h-1.5 w-full">
            <span class="bg-slate-300"></span><span class="bg-[#0084f4]"></span><span class="bg-pink-400"></span><span class="bg-violet-400"></span><span class="bg-[#16a34a]"></span><span class="bg-amber-400"></span>
        </div>

        <div class="px-6 py-5 border-b border-slate-300 bg-[#fafbfc] flex flex-wrap items-center justify-between gap-2">
            <div>
                <span class="text-[11px] font-bold uppercase tracking-wider text-[#0084f4]">Formulir Keterserapan Lulusan</span>
                <h1 class="text-xl font-bold text-[#0f172a] mt-0.5">Kuesioner Tracer Study</h1>
            </div>
            @if($submission)
                <span class="border border-emerald-300 bg-emerald-50 px-3 py-1 text-xs font-bold text-[#16a34a]">
                    Tercatat: {{ $submission->statusLabel() }} ({{ $submission->submitted_at?->format('d M Y') }})
                </span>
            @endif
        </div>

        <form method="POST" action="{{ route('alumni.tracer.store') }}" class="p-6 space-y-6">
            @csrf
            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-[#0f172a] mb-3">Status Aktivitas Saat Ini *</label>
                <div class="grid sm:grid-cols-2 lg:grid-cols-4 border border-slate-300 bg-slate-300 gap-px">
                    @foreach([
                        ['bekerja', 'Bekerja', 'Di perusahaan / instansi'],
                        ['kuliah', 'Kuliah', 'Melanjutkan pendidikan'],
                        ['wirausaha', 'Wirausaha', 'Usaha sendiri / keluarga'],
                        ['belum_bekerja', 'Belum Bekerja', 'Sedang mencari kerja'],
                    ] as [$val, $label, $desc])
                        <label class="cursor-pointer p-4 transition flex flex-col gap-1"
                            :class="status === '{{ $val }}' ? 'bg-[#0f172a] text-white' : 'bg-white text-[#0f172a] hover:bg-[#fafbfc]'">
                            <div class="flex items-center justify-between">
                                <span class="text-sm font-bold">{{ $label }}</span>
                                <input type="radio" name="status" value="{{ $val }}" x-model="status" class="text-[#0084f4]">
                            </div>
                            <span class="text-[11px]" :class="status === '{{ $val }}' ? 'text-slate-300' : 'text-[#64748b]'">{{ $desc }}</span>
                        </label>
                    @endforeach
                </div>
            </div>

            {{-- Form Bekerja --}}
            <div x-show="status === 'bekerja'" x-transition class="space-y-4 border-t border-slate-300 pt-5">
                <p class="text-xs font-bold uppercase tracking-wider text-[#0084f4]">01 / Detail Pekerjaan</p>
                <div class="grid sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-[#0f172a] mb-1">Nama Perusahaan *</label>
                        <input type="text" name="company_name" value="{{ old('company_name', $work?->company_name) }}" :disabled="status !== 'bekerja'" class="w-full border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-[#0f172a] mb-1">Posisi / Jabatan *</label>
                        <input type="text" name="position" value="{{ old('position', $work?->position) }}" :disabled="status !== 'bekerja'" class="w-full border border-slate-300 px-3 py-2 text-sm">
                    </div>
                </div>
                <div class="grid sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-[#0f172a] mb-1">Bidang Pekerjaan *</label>
                        <input type="text" name="field_of_work" value="{{ old('field_of_work', $work?->field_of_work) }}" :disabled="status !== 'bekerja'" class="w-full border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-[#0f172a] mb-1">Tanggal Mulai Bekerja *</label>
                        <input type="date" name="start_date" value="{{ old('start_date', $work?->start_date?->format('Y-m-d')) }}" :disabled="status !== 'bekerja'" class="w-full border border-slate-300 px-3 py-2 text-sm">
                    </div>
                </div>
                <div class="grid sm:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-[#0f172a] mb-1">Skala Lokasi *</label>
                        <x-ui.dropdown-select
                            name="location_scale"
                            :value="old('location_scale', $work?->location_scale ?? 'dalam_kota')"
                            :options="['dalam_kota' => 'Dalam Kota', 'luar_kota' => 'Luar Kota']"
                            size="lg"
                            disabled-expr="status !== 'bekerja'"
                        />
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-[#0f172a] mb-1">Negara *</label>
                        <x-ui.dropdown-select
                            name="location_country"
                            :value="old('location_country', $work?->location_country ?? 'dalam_negeri')"
                            :options="['dalam_negeri' => 'Dalam Negeri', 'luar_negeri' => 'Luar Negeri']"
                            size="lg"
                            disabled-expr="status !== 'bekerja'"
                        />
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-[#0f172a] mb-1">Rentang Gaji *</label>
                        <x-ui.dropdown-select
                            name="salary_range"
                            :value="old('salary_range', $work?->salary_range ?? array_key_first(\App\Models\TracerWork::salaryLabels()))"
                            :options="\App\Models\TracerWork::salaryLabels()"
                            size="lg"
                            disabled-expr="status !== 'bekerja'"
                        />
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-bold text-[#0f172a] mb-1">Sesuai Jurusan SMK (Linear)? *</label>
                    <x-ui.dropdown-select
                        name="is_linear"
                        :value="(string) old('is_linear', $work?->is_linear ?? '1')"
                        :options="['1' => 'Ya, Sesuai Jurusan (Linear)', '0' => 'Tidak Sesuai Jurusan']"
                        size="lg"
                        disabled-expr="status !== 'bekerja'"
                    />
                </div>
            </div>

            {{-- Form Kuliah --}}
            <div x-show="status === 'kuliah'" x-cloak x-transition class="space-y-4 border-t border-slate-300 pt-5">
                <p class="text-xs font-bold uppercase tracking-wider text-[#0084f4]">01 / Detail Pendidikan Tinggi</p>
                <div class="grid sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-[#0f172a] mb-1">Nama Perguruan Tinggi *</label>
                        <input type="text" name="university_name" value="{{ old('university_name', $study?->university_name) }}" :disabled="status !== 'kuliah'" class="w-full border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-[#0f172a] mb-1">Program Studi</label>
                        <input type="text" name="study_program" value="{{ old('study_program', $study?->study_program) }}" :disabled="status !== 'kuliah'" class="w-full border border-slate-300 px-3 py-2 text-sm">
                    </div>
                </div>
                <div class="grid sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-[#0f172a] mb-1">Tanggal Masuk Kuliah *</label>
                        <input type="date" name="enrollment_date" value="{{ old('enrollment_date', $study?->enrollment_date?->format('Y-m-d')) }}" :disabled="status !== 'kuliah'" class="w-full border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-[#0f172a] mb-1">Sesuai Jurusan SMK? *</label>
                        <x-ui.dropdown-select
                            name="is_linear"
                            :value="(string) old('is_linear', $study?->is_linear ?? '1')"
                            :options="['1' => 'Ya, Sesuai Jurusan (Linear)', '0' => 'Tidak Sesuai Jurusan']"
                            size="lg"
                            disabled-expr="status !== 'kuliah'"
                        />
                    </div>
                </div>
            </div>

            {{-- Form Wirausaha --}}
            <div x-show="status === 'wirausaha'" x-cloak x-transition class="space-y-4 border-t border-slate-300 pt-5">
                <p class="text-xs font-bold uppercase tracking-wider text-[#16a34a]">01 / Detail Wirausaha</p>
                <div class="grid sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-[#0f172a] mb-1">Bidang / Jenis Usaha *</label>
                        <input type="text" name="business_type" value="{{ old('business_type', $ent?->business_type) }}" :disabled="status !== 'wirausaha'" class="w-full border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-[#0f172a] mb-1">Kepemilikan Usaha *</label>
                        <x-ui.dropdown-select
                            name="ownership_type"
                            :value="old('ownership_type', $ent?->ownership_type ?? 'sendiri')"
                            :options="['sendiri' => 'Milik Sendiri', 'orang_tua' => 'Milik Orang Tua / Keluarga']"
                            size="lg"
                            disabled-expr="status !== 'wirausaha'"
                        />
                    </div>
                </div>
                <div class="grid sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-[#0f172a] mb-1">Jumlah Karyawan *</label>
                        <input type="number" name="employee_count" min="0" value="{{ old('employee_count', $ent?->employee_count ?? 0) }}" :disabled="status !== 'wirausaha'" class="w-full border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-[#0f172a] mb-1">Omset Bulanan *</label>
                        <x-ui.dropdown-select
                            name="monthly_omset_range"
                            :value="old('monthly_omset_range', $ent?->monthly_omset_range ?? array_key_first(\App\Models\TracerEntrepreneur::omsetLabels()))"
                            :options="\App\Models\TracerEntrepreneur::omsetLabels()"
                            size="lg"
                            disabled-expr="status !== 'wirausaha'"
                        />
                    </div>
                </div>
            </div>

            {{-- Form Belum Bekerja --}}
            <div x-show="status === 'belum_bekerja'" x-cloak x-transition class="space-y-4 border-t border-slate-300 pt-5">
                <p class="text-xs font-bold uppercase tracking-wider text-amber-600">01 / Catatan Pencarian Kerja</p>
                <div>
                    <label class="block text-xs font-bold text-[#0f172a] mb-1">Minat Bidang Pekerjaan / Catatan untuk BKK (Opsional)</label>
                    <textarea name="notes" rows="3" :disabled="status !== 'belum_bekerja'" placeholder="Misal: Mencari posisi teknisi jaringan atau developer area Purwokerto..." class="w-full border border-slate-300 px-3 py-2 text-sm">{{ old('notes', $submission?->notes) }}</textarea>
                </div>
                <div class="border border-slate-300 bg-[#f2f6fb] p-4 flex flex-wrap items-center justify-between gap-3 text-xs">
                    <span class="text-[#0f172a]">Lihat lowongan BKK aktif yang sedang dibuka untuk sekolah Anda!</span>
                    <x-ui.arrow-link :href="route('alumni.jobs.index')" variant="button-primary">Buka Lowongan</x-ui.arrow-link>
                </div>
            </div>

            <div class="pt-3 border-t border-slate-200 flex flex-wrap items-center justify-between gap-3">
                <button type="submit" class="bg-[#0f172a] hover:bg-[#0084f4] text-white px-6 py-3 text-xs font-semibold transition cursor-pointer">
                    Simpan Data Tracer Study
                </button>
                @if($submission)
                    <button type="submit" form="delete-tracer-form" onclick="return confirm('Hapus data Tracer Study Anda saat ini?')"
                        class="border border-rose-300 bg-rose-50 hover:bg-[#be123c] text-[#be123c] hover:text-white px-4 py-2.5 text-xs font-semibold transition cursor-pointer">
                        Hapus Laporan Tracer
                    </button>
                @endif
            </div>
        </form>
        @if($submission)
            <form id="delete-tracer-form" method="POST" action="{{ route('alumni.tracer.destroy') }}" class="hidden">
                @csrf @method('DELETE')
            </form>
        @endif
    </div>
@endif
@endsection
