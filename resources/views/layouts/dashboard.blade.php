<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Dashboard — Lacak.app')</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: { sans: ['"Plus Jakarta Sans"', 'ui-sans-serif', 'system-ui'] }
                }
            }
        }
    </script>
    <style>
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
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
    <script defer src="{{ asset('js/spa-nav.js') }}"></script>
</head>
@php
    $authUser = auth()->user();
    $initials = strtoupper(substr((string) ($authUser?->name ?? 'LA'), 0, 2));
    $contextLabel = $authUser?->isSuperAdmin()
        ? 'Pusat (Super Admin)'
        : ($authUser?->school?->name ?? $authUser?->roleLabel());
@endphp
<body data-spa-layout="dashboard" class="min-h-screen bg-[#fafbfc] text-[#0f172a] antialiased px-2 sm:px-4 lg:px-6" x-data="{ sidebarOpen: false }" @spa-navigated.window="sidebarOpen = false">
    <div class="max-w-[1440px] mx-auto bg-white border-x border-slate-300 flex min-h-screen">
        {{-- Mobile overlay --}}
        <div x-show="sidebarOpen" x-cloak @click="sidebarOpen = false" class="fixed inset-0 z-30 bg-[#0f172a]/40 lg:hidden"></div>

        {{-- Single Clear Sidebar (Icon + Label + Group) --}}
        <aside :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
            class="fixed lg:static inset-y-0 left-0 z-40 w-64 shrink-0 border-r border-slate-300 bg-white flex flex-col transition-transform duration-200">
            {{-- Brand + Active Context --}}
            <div class="p-5 border-b border-slate-300 bg-[#fafbfc] space-y-3">
                <div class="flex items-center justify-between">
                    <a href="{{ route('home') }}" class="flex items-center gap-2.5 text-[#0f172a] font-bold tracking-tight text-base">
                        <span class="inline-flex h-8 w-8 items-center justify-center bg-[#0f172a] text-white font-extrabold text-xs">L</span>
                        <span>Lacak.app</span>
                    </a>
                    <button type="button" @click="sidebarOpen = false" class="lg:hidden p-1 text-[#64748b] hover:text-[#0f172a]">
                        <i data-lucide="x" class="h-4 w-4"></i>
                    </button>
                </div>

                <div class="border border-slate-300 bg-white px-3 py-2">
                    <p class="text-[10px] font-bold uppercase tracking-wider text-[#0084f4]">{{ $authUser?->roleLabel() }}</p>
                    <p class="text-xs font-bold text-[#0f172a] truncate mt-0.5">{{ $contextLabel }}</p>
                </div>
            </div>

            {{-- Navigation --}}
            <nav data-spa-nav class="flex-1 overflow-y-auto p-4 space-y-5 text-xs font-semibold">
                @if($authUser?->isAdmin())
                    <div class="space-y-1">
                        <p class="px-3 text-[10px] font-bold uppercase tracking-wider text-[#64748b] mb-1.5">Utama</p>
                        <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-2.5 px-3 py-2.5 border transition {{ request()->routeIs('admin.dashboard') ? 'bg-[#0f172a] border-[#0f172a] text-white' : 'border-transparent text-[#475569] hover:bg-[#fafbfc] hover:border-slate-300 hover:text-[#0f172a]' }}">
                            <i data-lucide="layout-dashboard" class="h-4 w-4 shrink-0"></i>
                            <span>Dashboard Analitik</span>
                        </a>
                    </div>

                    <div class="space-y-1">
                        <p class="px-3 text-[10px] font-bold uppercase tracking-wider text-[#64748b] mb-1.5">Data Master &amp; Akun</p>
                        @if($authUser->isSuperAdmin())
                            <a href="{{ route('admin.schools.index') }}" class="flex items-center gap-2.5 px-3 py-2.5 border transition {{ request()->routeIs('admin.schools.*') ? 'bg-[#0f172a] border-[#0f172a] text-white' : 'border-transparent text-[#475569] hover:bg-[#fafbfc] hover:border-slate-300 hover:text-[#0f172a]' }}">
                                <i data-lucide="building-2" class="h-4 w-4 shrink-0"></i>
                                <span>Sekolah Mitra (SMK)</span>
                            </a>
                        @endif
                        <a href="{{ route('admin.majors.index') }}" class="flex items-center gap-2.5 px-3 py-2.5 border transition {{ request()->routeIs('admin.majors.*') ? 'bg-[#0f172a] border-[#0f172a] text-white' : 'border-transparent text-[#475569] hover:bg-[#fafbfc] hover:border-slate-300 hover:text-[#0f172a]' }}">
                            <i data-lucide="graduation-cap" class="h-4 w-4 shrink-0"></i>
                            <span>Master Jurusan</span>
                        </a>
                        <a href="{{ route('admin.users.index') }}" class="flex items-center gap-2.5 px-3 py-2.5 border transition {{ request()->routeIs('admin.users.*') ? 'bg-[#0f172a] border-[#0f172a] text-white' : 'border-transparent text-[#475569] hover:bg-[#fafbfc] hover:border-slate-300 hover:text-[#0f172a]' }}">
                            <i data-lucide="users" class="h-4 w-4 shrink-0"></i>
                            <span>Pengguna</span>
                        </a>
                    </div>

                    <div class="space-y-1">
                        <p class="px-3 text-[10px] font-bold uppercase tracking-wider text-[#64748b] mb-1.5">Layanan BKK</p>
                        <a href="{{ route('admin.jobs.index') }}" class="flex items-center gap-2.5 px-3 py-2.5 border transition {{ request()->routeIs('admin.jobs.*') ? 'bg-[#0f172a] border-[#0f172a] text-white' : 'border-transparent text-[#475569] hover:bg-[#fafbfc] hover:border-slate-300 hover:text-[#0f172a]' }}">
                            <i data-lucide="briefcase" class="h-4 w-4 shrink-0"></i>
                            <span>Lowongan Kerja</span>
                        </a>
                        <a href="{{ route('admin.applications.index') }}" class="flex items-center gap-2.5 px-3 py-2.5 border transition {{ request()->routeIs('admin.applications.*') ? 'bg-[#0f172a] border-[#0f172a] text-white' : 'border-transparent text-[#475569] hover:bg-[#fafbfc] hover:border-slate-300 hover:text-[#0f172a]' }}">
                            <i data-lucide="file-check-2" class="h-4 w-4 shrink-0"></i>
                            <span>Lamaran Masuk</span>
                        </a>
                        <a href="{{ route('admin.events.index') }}" class="flex items-center gap-2.5 px-3 py-2.5 border transition {{ request()->routeIs('admin.events.*') ? 'bg-[#0f172a] border-[#0f172a] text-white' : 'border-transparent text-[#475569] hover:bg-[#fafbfc] hover:border-slate-300 hover:text-[#0f172a]' }}">
                            <i data-lucide="calendar" class="h-4 w-4 shrink-0"></i>
                            <span>Kegiatan &amp; Event</span>
                        </a>
                        <a href="{{ route('admin.participants.index') }}" class="flex items-center gap-2.5 px-3 py-2.5 border transition {{ request()->routeIs('admin.participants.*') ? 'bg-[#0f172a] border-[#0f172a] text-white' : 'border-transparent text-[#475569] hover:bg-[#fafbfc] hover:border-slate-300 hover:text-[#0f172a]' }}">
                            <i data-lucide="user-check" class="h-4 w-4 shrink-0"></i>
                            <span>Peserta Kegiatan</span>
                        </a>
                        <a href="{{ route('admin.news.index') }}" class="flex items-center gap-2.5 px-3 py-2.5 border transition {{ request()->routeIs('admin.news.*') ? 'bg-[#0f172a] border-[#0f172a] text-white' : 'border-transparent text-[#475569] hover:bg-[#fafbfc] hover:border-slate-300 hover:text-[#0f172a]' }}">
                            <i data-lucide="newspaper" class="h-4 w-4 shrink-0"></i>
                            <span>Berita BKK</span>
                        </a>
                    </div>

                    <div class="space-y-1">
                        <p class="px-3 text-[10px] font-bold uppercase tracking-wider text-[#64748b] mb-1.5">Laporan</p>
                        <a href="{{ route('admin.alumni.index') }}" class="flex items-center gap-2.5 px-3 py-2.5 border transition {{ request()->routeIs('admin.alumni.*') ? 'bg-[#0f172a] border-[#0f172a] text-white' : 'border-transparent text-[#475569] hover:bg-[#fafbfc] hover:border-slate-300 hover:text-[#0f172a]' }}">
                            <i data-lucide="book-open" class="h-4 w-4 shrink-0"></i>
                            <span>Profil Alumni</span>
                        </a>
                        <a href="{{ route('admin.tracers.index') }}" class="flex items-center gap-2.5 px-3 py-2.5 border transition {{ request()->routeIs('admin.tracers.*') ? 'bg-[#0f172a] border-[#0f172a] text-white' : 'border-transparent text-[#475569] hover:bg-[#fafbfc] hover:border-slate-300 hover:text-[#0f172a]' }}">
                            <i data-lucide="bar-chart-3" class="h-4 w-4 shrink-0"></i>
                            <span>Tracer Study &amp; Excel</span>
                        </a>
                    </div>
                @else
                    <div class="space-y-1">
                        <p class="px-3 text-[10px] font-bold uppercase tracking-wider text-[#64748b] mb-1.5">Menu Alumni</p>
                        <a href="{{ route('alumni.dashboard') }}" class="flex items-center gap-2.5 px-3 py-2.5 border transition {{ request()->routeIs('alumni.dashboard') ? 'bg-[#0f172a] border-[#0f172a] text-white' : 'border-transparent text-[#475569] hover:bg-[#fafbfc] hover:border-slate-300 hover:text-[#0f172a]' }}">
                            <i data-lucide="home" class="h-4 w-4 shrink-0"></i>
                            <span>Beranda Alumni</span>
                        </a>
                        <a href="{{ route('alumni.profile.edit') }}" class="flex items-center gap-2.5 px-3 py-2.5 border transition {{ request()->routeIs('alumni.profile.*') ? 'bg-[#0f172a] border-[#0f172a] text-white' : 'border-transparent text-[#475569] hover:bg-[#fafbfc] hover:border-slate-300 hover:text-[#0f172a]' }}">
                            <i data-lucide="user" class="h-4 w-4 shrink-0"></i>
                            <span>1. Profil &amp; Pengalaman</span>
                        </a>
                        <a href="{{ route('alumni.tracer.index') }}" class="flex items-center gap-2.5 px-3 py-2.5 border transition {{ request()->routeIs('alumni.tracer.*') ? 'bg-[#0f172a] border-[#0f172a] text-white' : 'border-transparent text-[#475569] hover:bg-[#fafbfc] hover:border-slate-300 hover:text-[#0f172a]' }}">
                            <i data-lucide="clipboard-check" class="h-4 w-4 shrink-0"></i>
                            <span>2. Isi Tracer Study</span>
                        </a>
                    </div>

                    <div class="space-y-1">
                        <p class="px-3 text-[10px] font-bold uppercase tracking-wider text-[#64748b] mb-1.5">Karier &amp; Kegiatan</p>
                        <a href="{{ route('alumni.jobs.index') }}" class="flex items-center gap-2.5 px-3 py-2.5 border transition {{ request()->routeIs('alumni.jobs.*') ? 'bg-[#0f172a] border-[#0f172a] text-white' : 'border-transparent text-[#475569] hover:bg-[#fafbfc] hover:border-slate-300 hover:text-[#0f172a]' }}">
                            <i data-lucide="briefcase" class="h-4 w-4 shrink-0"></i>
                            <span>Lowongan Kerja</span>
                        </a>
                        <a href="{{ route('alumni.applications') }}" class="flex items-center gap-2.5 px-3 py-2.5 border transition {{ request()->routeIs('alumni.applications') ? 'bg-[#0f172a] border-[#0f172a] text-white' : 'border-transparent text-[#475569] hover:bg-[#fafbfc] hover:border-slate-300 hover:text-[#0f172a]' }}">
                            <i data-lucide="file-check-2" class="h-4 w-4 shrink-0"></i>
                            <span>Tracking Lamaran</span>
                        </a>
                        <a href="{{ route('alumni.events.index') }}" class="flex items-center gap-2.5 px-3 py-2.5 border transition {{ request()->routeIs('alumni.events.*') ? 'bg-[#0f172a] border-[#0f172a] text-white' : 'border-transparent text-[#475569] hover:bg-[#fafbfc] hover:border-slate-300 hover:text-[#0f172a]' }}">
                            <i data-lucide="calendar" class="h-4 w-4 shrink-0"></i>
                            <span>Kegiatan &amp; Pelatihan</span>
                        </a>
                    </div>
                @endif
            </nav>

            {{-- User & Logout --}}
            <div class="p-4 border-t border-slate-300 bg-[#fafbfc] space-y-3">
                <div class="flex items-center gap-2.5">
                    <span class="bg-[#0084f4] text-white font-bold h-9 w-9 flex items-center justify-center text-xs shrink-0">{{ $initials }}</span>
                    <div class="min-w-0">
                        <p class="text-xs font-bold text-[#0f172a] truncate">{{ $authUser?->name }}</p>
                        <p class="text-[11px] text-[#64748b] truncate">{{ $authUser?->email }}</p>
                    </div>
                </div>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="w-full inline-flex items-center justify-center gap-2 border border-slate-300 bg-white hover:border-[#be123c] hover:text-[#be123c] py-2 text-xs font-semibold text-[#475569] transition cursor-pointer">
                        <i data-lucide="log-out" class="h-3.5 w-3.5"></i>
                        <span>Keluar</span>
                    </button>
                </form>
            </div>
        </aside>

        {{-- Right Workspace --}}
        <div class="flex-1 flex flex-col min-w-0">
            <header class="sticky top-0 z-20 px-5 sm:px-7 h-16 border-b border-slate-300 bg-white flex items-center justify-between gap-4">
                <div class="flex items-center gap-3 min-w-0">
                    <button type="button" @click="sidebarOpen = true" class="lg:hidden inline-flex h-9 w-9 items-center justify-center border border-slate-300 text-[#0f172a] shrink-0 cursor-pointer">
                        <i data-lucide="menu" class="h-4 w-4"></i>
                    </button>
                    <h1 data-spa-title class="text-sm sm:text-base font-bold text-[#0f172a] truncate">@yield('page_title', 'Dashboard')</h1>
                </div>

                <div data-spa-header-action class="flex items-center gap-2.5 shrink-0">
                    <a href="{{ route('home') }}" class="hidden sm:inline-flex items-center gap-1.5 border border-slate-300 bg-white hover:border-[#0084f4] hover:text-[#0084f4] px-3 py-1.5 text-xs font-semibold text-[#475569] transition">
                        <span>Halaman Depan</span>
                        <i data-lucide="arrow-up-right" class="h-3.5 w-3.5"></i>
                    </a>
                    @yield('header_action')
                </div>
            </header>

            <main data-spa-content class="flex-1 p-5 sm:p-7 space-y-6 bg-[#fafbfc]">
                @include('partials.flash')
                @yield('content')
            </main>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            if (window.lucide) window.lucide.createIcons();
        });
    </script>
</body>
</html>
