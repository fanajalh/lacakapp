@extends('layouts.app')

@section('title', 'Daftar Alumni — Lacak.app')

@section('content')
<div class="w-full bg-[#fafbfc] border-b border-slate-300 py-10 sm:py-14 px-4">
    <div class="max-w-lg mx-auto bg-white border border-slate-300">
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
                <h1 class="text-2xl font-bold tracking-tight text-[#0f172a] pt-1">Daftar Akun Alumni</h1>
                <p class="text-xs sm:text-sm text-[#64748b]">Pilih asal sekolah SMK Anda dan buat akun baru.</p>
            </div>

            @include('partials.flash')

            <form method="POST" action="{{ route('register.post') }}" class="space-y-4">
                @csrf
                <div class="space-y-1.5">
                    <label class="block text-xs font-bold text-[#0f172a]">Asal Sekolah (SMK) *</label>
                    <x-ui.dropdown-select
                        name="school_id"
                        :value="old('school_id', '')"
                        placeholder="-- Pilih Sekolah Anda --"
                        :options="$schools->pluck('name', 'id')->all()"
                        :required="true"
                        size="lg"
                    />
                </div>

                <div class="grid sm:grid-cols-2 gap-4">
                    <div class="space-y-1.5">
                        <label class="block text-xs font-bold text-[#0f172a]">Nama Lengkap *</label>
                        <input type="text" name="name" value="{{ old('name') }}" required placeholder="Nama sesuai ijazah"
                            class="w-full border border-slate-300 px-3.5 py-2.5 text-sm focus:border-[#0084f4] focus:outline-none">
                    </div>
                    <div class="space-y-1.5">
                        <label class="block text-xs font-bold text-[#0f172a]">NISN (10 Digit)</label>
                        <input type="text" name="nisn" value="{{ old('nisn') }}" maxlength="10" placeholder="0051234567"
                            class="w-full border border-slate-300 px-3.5 py-2.5 text-sm focus:border-[#0084f4] focus:outline-none">
                    </div>
                </div>

                <div class="space-y-1.5">
                    <label class="block text-xs font-bold text-[#0f172a]">Alamat Email *</label>
                    <input type="email" name="email" value="{{ old('email') }}" required placeholder="nama@email.com"
                        class="w-full border border-slate-300 px-3.5 py-2.5 text-sm focus:border-[#0084f4] focus:outline-none">
                </div>

                <div class="grid sm:grid-cols-2 gap-4">
                    <div class="space-y-1.5">
                        <label class="block text-xs font-bold text-[#0f172a]">Kata Sandi *</label>
                        <input type="password" name="password" required minlength="8" placeholder="Minimal 8 karakter"
                            class="w-full border border-slate-300 px-3.5 py-2.5 text-sm focus:border-[#0084f4] focus:outline-none">
                    </div>
                    <div class="space-y-1.5">
                        <label class="block text-xs font-bold text-[#0f172a]">Konfirmasi Sandi *</label>
                        <input type="password" name="password_confirmation" required minlength="8" placeholder="Ulangi kata sandi"
                            class="w-full border border-slate-300 px-3.5 py-2.5 text-sm focus:border-[#0084f4] focus:outline-none">
                    </div>
                </div>

                <button type="submit" class="w-full bg-[#0084f4] hover:bg-[#0267c1] text-white py-3.5 text-sm font-bold transition cursor-pointer">
                    Daftar &amp; Kirim Kode OTP
                </button>
            </form>

            <p class="text-xs text-[#64748b] text-center pt-4 border-t border-slate-200">
                Sudah punya akun? <a href="{{ route('login') }}" class="font-bold text-[#0084f4] hover:underline">Masuk di sini</a>
            </p>
        </div>
    </div>
</div>
@endsection
