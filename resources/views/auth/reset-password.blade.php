@extends('layouts.app')

@section('title', 'Reset Kata Sandi | Lacak.app')
@section('meta_robots', 'noindex, nofollow')

@section('content')
<div class="w-full bg-white border-b border-slate-300">
    <div class="max-w-lg mx-auto border-x border-slate-300 bg-white">
        <div aria-hidden="true" class="grid grid-cols-6 h-1.5 w-full">
            <span class="bg-slate-300"></span><span class="bg-[#0084f4]"></span><span class="bg-pink-400"></span><span class="bg-violet-400"></span><span class="bg-[#16a34a]"></span><span class="bg-amber-400"></span>
        </div>
        <div class="p-8 sm:p-10 space-y-6">
            <div class="space-y-2 pb-4 border-b border-slate-200">
                <span class="inline-block bg-[#f2f6fb] border border-slate-300 px-2.5 py-1 text-[11px] font-bold text-[#0084f4]">Reset Sandi</span>
                <h1 class="text-2xl font-bold text-[#0f172a]">Atur Kata Sandi Baru</h1>
                <p class="text-xs text-[#64748b]">Masukkan kode OTP dari email beserta kata sandi baru Anda.</p>
            </div>

            @include('partials.flash')

            <form method="POST" action="{{ route('password.update') }}" class="space-y-4">
                @csrf
                <div class="space-y-1.5">
                    <label class="block text-xs font-bold uppercase tracking-wider text-[#0f172a]">Email</label>
                    <input type="email" name="email" value="{{ old('email', $email) }}" required class="w-full border border-slate-300 bg-[#fafbfc] px-3.5 py-2.5 text-sm">
                </div>
                <div class="space-y-1.5">
                    <label class="block text-xs font-bold uppercase tracking-wider text-[#0f172a]">Kode OTP (6 Digit)</label>
                    <input type="text" name="otp" maxlength="6" required placeholder="123456" class="w-full border border-slate-300 px-3.5 py-2.5 text-center font-mono text-xl font-bold tracking-[0.4em]">
                </div>
                <div class="space-y-1.5">
                    <label class="block text-xs font-bold uppercase tracking-wider text-[#0f172a]">Kata Sandi Baru</label>
                    <x-ui.password-input
                        name="password"
                        :required="true"
                        minlength="8"
                        placeholder="Minimal 8 karakter"
                        autocomplete="new-password"
                        input-class="w-full border border-slate-300 bg-white px-3.5 py-2.5 pr-11 text-sm focus:border-[#0084f4] focus:outline-none"
                    />
                </div>
                <div class="space-y-1.5">
                    <label class="block text-xs font-bold uppercase tracking-wider text-[#0f172a]">Konfirmasi Kata Sandi</label>
                    <x-ui.password-input
                        name="password_confirmation"
                        :required="true"
                        minlength="8"
                        placeholder="Ulangi kata sandi baru"
                        autocomplete="new-password"
                        input-class="w-full border border-slate-300 bg-white px-3.5 py-2.5 pr-11 text-sm focus:border-[#0084f4] focus:outline-none"
                    />
                </div>
                <button type="submit" data-loading-text="Menyimpan Sandi..."
                    class="w-full bg-[#0f172a] hover:bg-[#0084f4] text-white py-3 text-xs sm:text-sm font-semibold transition cursor-pointer">
                    Simpan Kata Sandi Baru
                </button>
            </form>
        </div>
    </div>
</div>
@endsection
