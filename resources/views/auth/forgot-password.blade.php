@extends('layouts.app')

@section('title', 'Lupa Kata Sandi | Lacak.app')
@section('meta_robots', 'noindex, nofollow')

@section('content')
<div class="w-full bg-white border-b border-slate-300">
    <div class="max-w-lg mx-auto border-x border-slate-300 bg-white">
        <div aria-hidden="true" class="grid grid-cols-6 h-1.5 w-full">
            <span class="bg-slate-300"></span><span class="bg-[#0084f4]"></span><span class="bg-pink-400"></span><span class="bg-violet-400"></span><span class="bg-[#16a34a]"></span><span class="bg-amber-400"></span>
        </div>
        <div class="p-8 sm:p-10 space-y-6">
            <div class="space-y-2 pb-4 border-b border-slate-200">
                <span class="inline-block bg-[#f2f6fb] border border-slate-300 px-2.5 py-1 text-[11px] font-bold text-[#0084f4]">Pemulihan Akun</span>
                <h1 class="text-2xl font-bold text-[#0f172a]">Lupa Kata Sandi</h1>
                <p class="text-xs text-[#64748b]">Masukkan email terdaftar untuk menerima kode OTP reset kata sandi.</p>
            </div>

            @include('partials.flash')

            <form method="POST" action="{{ route('password.email') }}" class="space-y-4">
                @csrf
                <div class="space-y-1.5">
                    <label class="block text-xs font-bold uppercase tracking-wider text-[#0f172a]">Email Akun</label>
                    <input type="email" name="email" value="{{ old('email') }}" required autofocus placeholder="nama@email.com"
                        class="w-full border border-slate-300 px-3.5 py-2.5 text-sm focus:border-[#0084f4] focus:outline-none">
                </div>
                <button type="submit" data-loading-text="Mengirim Kode OTP..."
                    class="w-full bg-[#0f172a] hover:bg-[#0084f4] text-white py-3 text-xs sm:text-sm font-semibold transition cursor-pointer">
                    Kirim Kode OTP Reset
                </button>
            </form>

            <p class="text-center text-xs pt-2 border-t border-slate-200">
                <x-ui.arrow-link :href="route('login')" direction="left">Kembali ke Login</x-ui.arrow-link>
            </p>
        </div>
    </div>
</div>
@endsection
