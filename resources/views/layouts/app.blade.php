<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/logo-lacak.svg') }}">
    <title>@yield('title', 'Lacak.app | Portal BKK & Tracer Study SMK')</title>
    <meta name="description" content="@yield('meta_description', 'Lacak.app adalah portal BKK dan Tracer Study SMK untuk melamar lowongan kerja mitra industri, ikut Job Fair, dan mendata keterserapan lulusan.')">
    <meta name="robots" content="@yield('meta_robots', 'index, follow')">
    <link rel="canonical" href="@yield('canonical_url', url()->current())">
    <meta property="og:site_name" content="Lacak.app">
    <meta property="og:locale" content="id_ID">
    <meta property="og:type" content="@yield('og_type', 'website')">
    <meta property="og:title" content="@yield('title', 'Lacak.app | Portal BKK & Tracer Study SMK')">
    <meta property="og:description" content="@yield('meta_description', 'Lacak.app adalah portal BKK dan Tracer Study SMK untuk melamar lowongan kerja mitra industri, ikut Job Fair, dan mendata keterserapan lulusan.')">
    <meta property="og:url" content="@yield('canonical_url', url()->current())">
    <meta property="og:image" content="@yield('og_image', asset('images/bkk-career-banner.jpg'))">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="@yield('title', 'Lacak.app | Portal BKK & Tracer Study SMK')">
    <meta name="twitter:description" content="@yield('meta_description', 'Lacak.app adalah portal BKK dan Tracer Study SMK untuk melamar lowongan kerja mitra industri, ikut Job Fair, dan mendata keterserapan lulusan.')">
    <meta name="twitter:image" content="@yield('og_image', asset('images/bkk-career-banner.jpg'))">
    @stack('head')
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet" media="print" onload="this.media='all'">
    <noscript><link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet"></noscript>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ @filemtime(public_path('css/app.css')) ?: 1 }}">
    <style>
        html { scroll-behavior: smooth; }
        [x-cloak] { display: none !important; }
        select {
            appearance: none;
            -webkit-appearance: none;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='16' height='16' viewBox='0 0 24 24' fill='none' stroke='%2364748b' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='m6 9 6 6 6-6'/%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: right 0.9rem center;
            background-size: 15px 15px;
            padding-right: 2.5rem;
            cursor: pointer;
        }
    </style>
    @include('partials.scrollbar-styles')
    <script defer src="{{ asset('js/vendor/lucide.min.js') }}?v={{ @filemtime(public_path('js/vendor/lucide.min.js')) ?: 1 }}"></script>
    <script defer src="{{ asset('js/vendor/alpine.min.js') }}?v={{ @filemtime(public_path('js/vendor/alpine.min.js')) ?: 1 }}"></script>
    <script defer src="{{ asset('js/spa-nav.js') }}?v={{ @filemtime(public_path('js/spa-nav.js')) ?: 1 }}"></script>
    <script defer src="{{ asset('js/ux-helpers.js') }}?v={{ @filemtime(public_path('js/ux-helpers.js')) ?: 1 }}"></script>
</head>
<body data-spa-layout="app" class="min-h-screen bg-white text-[#0f172a] antialiased flex flex-col">
    @include('partials.page-loader')
    {{-- Sticky Top Navbar (ikut scroll di semua halaman publik) --}}
    <header x-data="{ mobileOpen: false }" @spa-navigated.window="mobileOpen = false" class="sticky top-0 z-50 w-full bg-white/95 backdrop-blur border-b border-slate-300 px-4 sm:px-6 lg:px-8">
        <div class="max-w-[1360px] mx-auto border-x border-slate-300 px-4 sm:px-8 h-16 flex items-center justify-between gap-4">
            <a href="{{ route('home') }}" class="flex items-center gap-2.5 font-bold text-[#0f172a] text-sm sm:text-base tracking-tight shrink-0">
                <img src="{{ asset('images/logo-lacak.svg') }}" alt="Lacak.app" class="h-8 w-8 border border-slate-300 shrink-0">
                <span>Lacak.app</span>
            </a>

            <nav data-spa-nav aria-label="Navigasi utama" class="hidden lg:flex items-center gap-1 text-xs font-semibold text-[#64748b]">
                <a href="{{ route('home') }}" class="px-3.5 py-2 transition {{ request()->routeIs('home') ? 'bg-[#f2f6fb] text-[#0084f4]' : 'hover:text-[#0f172a]' }}">Beranda</a>
                <a href="{{ route('public.news.index') }}" class="px-3.5 py-2 transition {{ request()->routeIs('public.news.*') ? 'bg-[#f2f6fb] text-[#0084f4]' : 'hover:text-[#0f172a]' }}">Berita</a>
                <a href="{{ route('public.jobs.index') }}" class="px-3.5 py-2 transition {{ request()->routeIs('public.jobs.*') ? 'bg-[#f2f6fb] text-[#0084f4]' : 'hover:text-[#0f172a]' }}">Lowongan Kerja</a>
                <a href="{{ route('public.jobfair.index') }}" class="px-3.5 py-2 transition {{ request()->routeIs('public.jobfair.*') ? 'bg-[#f2f6fb] text-[#0084f4]' : 'hover:text-[#0f172a]' }}">Job Fair</a>
            </nav>

            <div class="hidden lg:flex items-center gap-2 text-xs font-semibold shrink-0">
                @auth
                    <a href="{{ auth()->user()->isAdmin() ? route('admin.dashboard') : route('alumni.dashboard') }}"
                        class="inline-flex items-center gap-2 bg-[#0084f4] hover:bg-[#0267c1] text-white px-4 py-2 font-bold transition">
                        <i data-lucide="{{ auth()->user()->isAdmin() ? 'shield-check' : 'graduation-cap' }}" class="h-3.5 w-3.5"></i>
                        <span>{{ auth()->user()->isAdmin() ? 'Panel Admin' : 'Portal Alumni' }}</span>
                    </a>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="inline-flex items-center gap-1.5 border border-slate-300 bg-white hover:border-[#be123c] hover:text-[#be123c] px-3 py-2 text-[#64748b] transition cursor-pointer">
                            <i data-lucide="log-out" class="h-3.5 w-3.5"></i>
                            <span>Keluar</span>
                        </button>
                    </form>
                @else
                    <a href="{{ route('login') }}" class="border border-slate-300 bg-white hover:border-[#0084f4] hover:text-[#0084f4] px-4 py-2 text-[#0f172a] font-bold transition">
                        Masuk
                    </a>
                    <a href="{{ route('register') }}" class="inline-flex items-center gap-1.5 bg-[#0084f4] hover:bg-[#0267c1] text-white px-4 py-2 font-bold transition">
                        <span>Daftar Alumni</span>
                    </a>
                @endauth
            </div>

            <button type="button" @click="mobileOpen = !mobileOpen" class="lg:hidden inline-flex h-9 w-9 items-center justify-center border border-slate-300 text-[#0f172a] hover:bg-[#fafbfc] cursor-pointer">
                <span x-show="!mobileOpen"><i data-lucide="menu" class="h-4 w-4"></i></span>
                <span x-show="mobileOpen" x-cloak><i data-lucide="x" class="h-4 w-4"></i></span>
            </button>
        </div>

        <div data-spa-mobile-nav x-show="mobileOpen" x-cloak class="lg:hidden max-w-[1360px] mx-auto border-x border-t border-slate-300 bg-[#fafbfc] p-4 space-y-1 text-xs font-semibold">
            <a href="{{ route('home') }}" class="block px-3 py-2 {{ request()->routeIs('home') ? 'bg-white text-[#0084f4]' : 'text-[#0f172a] hover:bg-white' }}">Beranda</a>
            <a href="{{ route('public.news.index') }}" class="block px-3 py-2 {{ request()->routeIs('public.news.*') ? 'bg-white text-[#0084f4]' : 'text-[#0f172a] hover:bg-white' }}">Berita</a>
            <a href="{{ route('public.jobs.index') }}" class="block px-3 py-2 {{ request()->routeIs('public.jobs.*') ? 'bg-white text-[#0084f4]' : 'text-[#0f172a] hover:bg-white' }}">Lowongan Kerja</a>
            <a href="{{ route('public.jobfair.index') }}" class="block px-3 py-2 {{ request()->routeIs('public.jobfair.*') ? 'bg-white text-[#0084f4]' : 'text-[#0f172a] hover:bg-white' }}">Job Fair</a>
            <div class="pt-3 mt-2 border-t border-slate-300 flex gap-2">
                @auth
                    <a href="{{ auth()->user()->isAdmin() ? route('admin.dashboard') : route('alumni.dashboard') }}" class="flex-1 text-center bg-[#0084f4] text-white py-2.5 font-bold">Buka Dashboard</a>
                @else
                    <a href="{{ route('login') }}" class="flex-1 text-center border border-slate-300 bg-white text-[#0f172a] py-2.5 font-bold">Masuk</a>
                    <a href="{{ route('register') }}" class="flex-1 text-center bg-[#0084f4] text-white py-2.5 font-bold">Daftar Alumni</a>
                @endauth
            </div>
        </div>
    </header>

    <main data-spa-content class="flex-1 bg-[#fafbfc] pb-14">
        @yield('content')
    </main>

    <footer class="w-full bg-white border-t border-slate-300 mt-auto px-4 sm:px-6 lg:px-8">
        <div class="max-w-[1360px] mx-auto border-x border-slate-300">
            <div class="grid grid-cols-1 lg:grid-cols-12 divide-y lg:divide-y-0 lg:divide-x divide-slate-300">
                <div class="lg:col-span-4 p-8 sm:p-10 bg-[#fafbfc] flex flex-col justify-between gap-6">
                    <div class="space-y-3">
                        <a href="{{ route('home') }}" class="inline-flex items-center gap-2.5 text-[#0f172a] font-bold text-base tracking-tight">
                            <img src="{{ asset('images/logo-lacak.svg') }}" alt="Lacak.app" class="h-8 w-8 border border-slate-300 shrink-0">
                            <span>Lacak.app</span>
                        </a>
                        <p class="text-xs sm:text-sm text-[#64748b] leading-relaxed">
                            Portal BKK dan Tracer Study SMK untuk lowongan kerja mitra industri, jadwal Job Fair, dan rekap data lulusan.
                        </p>
                    </div>
                </div>

                <div class="lg:col-span-8 grid grid-cols-2 sm:grid-cols-4 bg-slate-300 gap-px text-sm">
                    <div class="bg-white p-6 xl:p-7 space-y-3">
                        <h2 class="text-xs font-bold uppercase tracking-wider text-[#0f172a]">Menu Publik</h2>
                        <ul class="space-y-2.5 text-xs text-[#475569]">
                            <li><a href="{{ route('home') }}" class="hover:text-[#0084f4] transition">Beranda</a></li>
                            <li><a href="{{ route('public.news.index') }}" class="hover:text-[#0084f4] transition">Berita BKK</a></li>
                            <li><a href="{{ route('public.jobs.index') }}" class="hover:text-[#0084f4] transition">Lowongan Kerja</a></li>
                            <li><a href="{{ route('public.jobfair.index') }}" class="hover:text-[#0084f4] transition">Job Fair &amp; Event</a></li>
                        </ul>
                    </div>
                    <div class="bg-white p-6 xl:p-7 space-y-3">
                        <h2 class="text-xs font-bold uppercase tracking-wider text-[#0f172a]">Alumni</h2>
                        <ul class="space-y-2.5 text-xs text-[#475569]">
                            <li><a href="{{ route('register') }}" class="hover:text-[#0084f4] transition">Daftar Akun</a></li>
                            <li><a href="{{ route('login') }}" class="hover:text-[#0084f4] transition">Masuk Portal</a></li>
                            <li><a href="{{ route('password.request') }}" class="hover:text-[#0084f4] transition">Reset Sandi</a></li>
                        </ul>
                    </div>
                    <div class="bg-white p-6 xl:p-7 space-y-3">
                        <h2 class="text-xs font-bold uppercase tracking-wider text-[#0f172a]">Tracer Study</h2>
                        <ul class="space-y-2.5 text-xs text-[#475569]">
                            <li>Status Bekerja</li>
                            <li>Status Kuliah</li>
                            <li>Status Wirausaha</li>
                            <li>Belum Bekerja</li>
                        </ul>
                    </div>
                    <div class="bg-white p-6 xl:p-7 space-y-3">
                        <h2 class="text-xs font-bold uppercase tracking-wider text-[#0f172a]">Informasi &amp; Legal</h2>
                        <ul class="space-y-2.5 text-xs text-[#475569]">
                            <li><a href="{{ route('public.legal.privacy') }}" class="hover:text-[#0084f4] transition">Kebijakan Privasi</a></li>
                            <li><a href="{{ route('public.legal.terms') }}" class="hover:text-[#0084f4] transition">Syarat &amp; Ketentuan</a></li>
                            <li><a href="{{ route('public.sitemap') }}" data-no-spa class="hover:text-[#0084f4] transition">Sitemap XML</a></li>
                        </ul>
                    </div>
                </div>
            </div>

            <div class="border-t border-slate-300 px-8 py-5 bg-[#fafbfc] flex flex-col sm:flex-row items-center justify-between gap-2 text-[11px] text-[#64748b]">
                <p>&copy; {{ date('Y') }} Lacak.app | Portal BKK &amp; Tracer Study SMK.</p>
                <div class="flex items-center gap-4">
                    <a href="{{ route('public.legal.privacy') }}" class="hover:text-[#0084f4] transition">Kebijakan Privasi</a>
                    <a href="{{ route('public.legal.terms') }}" class="hover:text-[#0084f4] transition">Syarat &amp; Ketentuan</a>
                </div>
            </div>
        </div>
    </footer>

    @include('partials.modals')

    <script>
        window.lacakCopyText = async function (text) {
            if (navigator.clipboard && window.isSecureContext) {
                try {
                    await navigator.clipboard.writeText(text);
                    return true;
                } catch (e) {}
            }
            const ta = document.createElement('textarea');
            ta.value = text;
            ta.setAttribute('readonly', '');
            ta.style.position = 'fixed';
            ta.style.top = '-9999px';
            ta.style.left = '-9999px';
            document.body.appendChild(ta);
            ta.select();
            ta.setSelectionRange(0, text.length);
            let ok = false;
            try {
                ok = document.execCommand('copy');
            } catch (e) {
                ok = false;
            }
            document.body.removeChild(ta);
            return ok;
        };

        document.addEventListener('DOMContentLoaded', () => {
            if (window.lucide) window.lucide.createIcons();
        });
    </script>
</body>
</html>
