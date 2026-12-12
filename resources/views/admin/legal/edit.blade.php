@extends('layouts.dashboard')

@section('title', 'Kebijakan & Ketentuan | Lacak.app Admin')
@section('page_title', 'Pengaturan Kebijakan & Ketentuan')

@section('content')
<div class="space-y-5">
    <div class="bg-white border border-slate-300 p-5 flex flex-wrap items-center justify-between gap-3">
        <div>
            <p class="text-[11px] font-bold uppercase tracking-wider text-[#0084f4]">Khusus Super Admin</p>
            <h2 class="text-sm font-bold text-[#0f172a] mt-0.5">Kelola Kebijakan Privasi dan Syarat &amp; Ketentuan</h2>
            <p class="text-xs text-[#64748b] mt-0.5">Perubahan yang disimpan langsung tayang pada halaman publik dan otomatis memperbarui cache.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2 text-xs font-semibold">
            <a href="{{ route('public.legal.privacy') }}" target="_blank" data-no-spa
                class="inline-flex items-center gap-1.5 border border-slate-300 bg-white hover:border-[#0084f4] hover:text-[#0084f4] px-3 py-1.5 text-[#0f172a] transition">
                <span>Lihat Kebijakan Privasi</span>
                <i data-lucide="external-link" class="h-3.5 w-3.5"></i>
            </a>
            <a href="{{ route('public.legal.terms') }}" target="_blank" data-no-spa
                class="inline-flex items-center gap-1.5 border border-slate-300 bg-white hover:border-[#0084f4] hover:text-[#0084f4] px-3 py-1.5 text-[#0f172a] transition">
                <span>Lihat Syarat &amp; Ketentuan</span>
                <i data-lucide="external-link" class="h-3.5 w-3.5"></i>
            </a>
        </div>
    </div>

    <form method="POST" action="{{ route('admin.legal.update') }}" class="space-y-5">
        @csrf @method('PUT')

        <div class="grid grid-cols-1 xl:grid-cols-2 gap-5">
            {{-- Kebijakan Privasi --}}
            <section class="bg-white border border-slate-300 flex flex-col">
                <div class="px-5 py-4 border-b border-slate-300 bg-[#fafbfc] flex items-center justify-between gap-2">
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-wider text-[#0084f4]">Dokumen 01</p>
                        <h3 class="text-sm font-bold text-[#0f172a]">Kebijakan Privasi</h3>
                    </div>
                    <span class="font-mono text-[11px] text-[#64748b]">/kebijakan-privasi</span>
                </div>
                <div class="p-5 space-y-4 flex-1">
                    <div>
                        <label class="block text-xs font-bold text-[#0f172a] mb-1">Judul Halaman *</label>
                        <input type="text" name="privacy_title" required value="{{ old('privacy_title', $privacy['title']) }}"
                            class="w-full border border-slate-300 px-3 py-2 text-sm focus:border-[#0084f4] focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-[#0f172a] mb-1">Isi Kebijakan Privasi *</label>
                        <textarea name="privacy_content" rows="14" required
                            class="w-full border border-slate-300 px-3 py-2.5 text-sm leading-relaxed focus:border-[#0084f4] focus:outline-none">{{ old('privacy_content', $privacy['content']) }}</textarea>
                        <p class="mt-1 text-[11px] text-[#64748b]">Pisahkan antar paragraf atau poin dengan baris kosong agar tampil rapi di halaman publik.</p>
                    </div>
                </div>
            </section>

            {{-- Syarat & Ketentuan --}}
            <section class="bg-white border border-slate-300 flex flex-col">
                <div class="px-5 py-4 border-b border-slate-300 bg-[#fafbfc] flex items-center justify-between gap-2">
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-wider text-[#16a34a]">Dokumen 02</p>
                        <h3 class="text-sm font-bold text-[#0f172a]">Syarat dan Ketentuan</h3>
                    </div>
                    <span class="font-mono text-[11px] text-[#64748b]">/syarat-ketentuan</span>
                </div>
                <div class="p-5 space-y-4 flex-1">
                    <div>
                        <label class="block text-xs font-bold text-[#0f172a] mb-1">Judul Halaman *</label>
                        <input type="text" name="terms_title" required value="{{ old('terms_title', $terms['title']) }}"
                            class="w-full border border-slate-300 px-3 py-2 text-sm focus:border-[#0084f4] focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-[#0f172a] mb-1">Isi Syarat dan Ketentuan *</label>
                        <textarea name="terms_content" rows="14" required
                            class="w-full border border-slate-300 px-3 py-2.5 text-sm leading-relaxed focus:border-[#0084f4] focus:outline-none">{{ old('terms_content', $terms['content']) }}</textarea>
                        <p class="mt-1 text-[11px] text-[#64748b]">Gunakan penomoran sederhana (1., 2., dst.) supaya mudah dibaca alumni dan admin sekolah.</p>
                    </div>
                </div>
            </section>
        </div>

        <div class="bg-white border border-slate-300 p-4 flex items-center justify-end">
            <button type="submit" class="inline-flex items-center gap-2 bg-[#0f172a] hover:bg-[#0084f4] text-white px-6 py-2.5 text-xs font-bold transition cursor-pointer">
                <i data-lucide="save" class="h-3.5 w-3.5"></i>
                <span>Simpan Kebijakan &amp; Ketentuan</span>
            </button>
        </div>
    </form>
</div>
@endsection
