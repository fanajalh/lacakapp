@extends('layouts.app')

@section('title', 'Masuk — Lacak.app')

@section('content')
<div class="w-full bg-[#fafbfc] border-b border-slate-300 py-10 sm:py-16 px-4">
    <div class="max-w-md mx-auto bg-white border border-slate-300">
        <div aria-hidden="true" class="grid grid-cols-6 h-1.5 w-full">
            <span class="bg-slate-300"></span>
            <span class="bg-[#0084f4]"></span>
            <span class="bg-pink-400"></span>
            <span class="bg-violet-400"></span>
            <span class="bg-[#16a34a]"></span>
            <span class="bg-amber-400"></span>
        </div>

        <div class="p-7 sm:p-9 space-y-6">
            <div class="text-center space-y-1.5">
                <div class="inline-flex h-11 w-11 items-center justify-center bg-[#0f172a] text-white font-extrabold text-base mx-auto">L</div>
                <h1 class="text-2xl font-bold tracking-tight text-[#0f172a] pt-1">Masuk ke Lacak.app</h1>
                <p class="text-xs sm:text-sm text-[#64748b]">Masukkan Email atau NISN Anda untuk melanjutkan.</p>
            </div>

            @include('partials.flash')

            <form method="POST" action="{{ route('login.post') }}" class="space-y-4">
                @csrf
                <div class="space-y-1.5">
                    <label for="identifier" class="block text-xs font-bold text-[#0f172a]">Email atau NISN</label>
                    <input id="identifier" type="text" name="identifier" value="{{ old('identifier') }}" required autofocus
                        placeholder="contoh@smk.sch.id atau 0051234501"
                        class="w-full border border-slate-300 bg-white px-3.5 py-3 text-sm text-[#0f172a] focus:border-[#0084f4] focus:ring-2 focus:ring-[#0084f4]/20 focus:outline-none">
                </div>

                <div class="space-y-1.5">
                    <div class="flex items-center justify-between">
                        <label for="password" class="block text-xs font-bold text-[#0f172a]">Kata Sandi</label>
                        <a href="{{ route('password.request') }}" class="text-xs font-semibold text-[#0084f4] hover:underline">Lupa sandi?</a>
                    </div>
                    <input id="password" type="password" name="password" required placeholder="Masukkan kata sandi"
                        class="w-full border border-slate-300 bg-white px-3.5 py-3 text-sm text-[#0f172a] focus:border-[#0084f4] focus:ring-2 focus:ring-[#0084f4]/20 focus:outline-none">
                </div>

                <label class="inline-flex items-center gap-2 text-xs text-[#64748b] cursor-pointer">
                    <input type="checkbox" name="remember" value="1" class="border-slate-300 text-[#0084f4]">
                    <span>Ingat saya di perangkat ini</span>
                </label>

                <button type="submit" class="w-full inline-flex items-center justify-center gap-2 bg-[#0084f4] hover:bg-[#0267c1] text-white py-3.5 text-sm font-bold transition cursor-pointer">
                    <i data-lucide="log-in" class="h-4 w-4"></i>
                    <span>Masuk Sekarang</span>
                </button>
            </form>

            <div class="pt-4 border-t border-slate-200 text-center space-y-3">
                <p class="text-xs text-[#64748b]">
                    Belum punya akun alumni? <a href="{{ route('register') }}" class="font-bold text-[#0084f4] hover:underline">Daftar di sini</a>
                </p>

                @if(app()->isLocal())
                    <details class="text-left border border-slate-200 bg-[#fafbfc] p-3 text-xs text-[#64748b]">
                        <summary class="cursor-pointer font-semibold text-[#0f172a]">Lihat akun demo (mode lokal)</summary>
                        <div class="mt-2.5 space-y-1 pt-2 border-t border-slate-200 font-mono text-[11px]">
                            <p><strong class="text-[#0f172a]">Super Admin:</strong> admin@lacak.app / Admin#123</p>
                            <p><strong class="text-[#0f172a]">Admin BKK 1:</strong> bkk1@smk.sch.id / Admin#123</p>
                            <p><strong class="text-[#0f172a]">Alumni:</strong> alumni1@smk.sch.id / Alumni#123</p>
                        </div>
                    </details>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
