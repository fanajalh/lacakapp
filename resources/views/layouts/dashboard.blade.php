<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/logo-lacak.svg') }}">
    <title>@yield('title', 'Dashboard | Lacak.app')</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet" media="print" onload="this.media='all'">
    <noscript><link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet"></noscript>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ @filemtime(public_path('css/app.css')) ?: 1 }}">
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
        @media (min-width: 1024px) {
            .sidebar-collapsed .sidebar-hide { display: none !important; }
            .sidebar-collapsed .sidebar-brand-wrap { justify-content: center; padding: 0.75rem 0; }
            .sidebar-collapsed .sidebar-header { padding: 0.75rem; }
            .sidebar-collapsed .sidebar-nav { padding: 0.75rem 0.625rem; }
            .sidebar-collapsed .sidebar-link { justify-content: center; padding-left: 0; padding-right: 0; }
            .sidebar-collapsed .sidebar-footer { padding: 0.75rem 0.625rem; }
            .sidebar-collapsed .sidebar-user { justify-content: center; }
            .sidebar-collapsed .sidebar-logout { padding-left: 0; padding-right: 0; }
        }
    </style>
    @include('partials.scrollbar-styles')
    <script defer src="{{ asset('js/vendor/lucide.min.js') }}?v={{ @filemtime(public_path('js/vendor/lucide.min.js')) ?: 1 }}"></script>
    <script defer src="{{ asset('js/vendor/chart.umd.min.js') }}?v={{ @filemtime(public_path('js/vendor/chart.umd.min.js')) ?: 1 }}"></script>
    <script defer src="{{ asset('js/vendor/alpine.min.js') }}?v={{ @filemtime(public_path('js/vendor/alpine.min.js')) ?: 1 }}"></script>
    <script defer src="{{ asset('js/spa-nav.js') }}?v={{ @filemtime(public_path('js/spa-nav.js')) ?: 1 }}"></script>
    <script defer src="{{ asset('js/ux-helpers.js') }}?v={{ @filemtime(public_path('js/ux-helpers.js')) ?: 1 }}"></script>
</head>
@php
    $authUser = auth()->user();
    $initials = strtoupper(substr((string) ($authUser?->name ?? 'LA'), 0, 2));
    $contextLabel = $authUser?->isSuperAdmin()
        ? 'Pusat (Super Admin)'
        : ($authUser?->school?->name ?? $authUser?->roleLabel());
@endphp
<body data-spa-layout="dashboard" class="min-h-screen bg-[#fafbfc] text-[#0f172a] antialiased px-2 sm:px-4 lg:px-6"
    x-data="{
        sidebarOpen: false,
        sidebarCollapsed: localStorage.getItem('lacak_sidebar_collapsed') === '1',
        toggleSidebarCollapse() {
            this.sidebarCollapsed = !this.sidebarCollapsed;
            localStorage.setItem('lacak_sidebar_collapsed', this.sidebarCollapsed ? '1' : '0');
        }
    }"
    @spa-navigated.window="sidebarOpen = false">
    @include('partials.page-loader')
    <div class="max-w-[1440px] mx-auto bg-white border-x border-slate-300 flex min-h-screen">
        {{-- Mobile overlay --}}
        <div x-show="sidebarOpen" x-cloak @click="sidebarOpen = false" class="fixed inset-0 z-30 bg-[#0f172a]/40 lg:hidden"></div>

        {{-- Single Clear Sidebar (Icon + Label + Group) --}}
        <aside :class="[sidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0', sidebarCollapsed ? 'lg:w-[72px] sidebar-collapsed' : 'lg:w-64']"
            class="fixed lg:static inset-y-0 left-0 z-40 w-64 shrink-0 border-r border-slate-300 bg-white flex flex-col transition-all duration-200">
            {{-- Brand + Active Context --}}
            <div class="sidebar-header p-5 border-b border-slate-300 bg-[#fafbfc] space-y-3">
                <div class="sidebar-brand-wrap flex items-center justify-between">
                    <a href="{{ route('home') }}" title="Lacak.app" class="flex items-center gap-2.5 text-[#0f172a] font-bold tracking-tight text-base">
                        <img src="{{ asset('images/logo-lacak.svg') }}" alt="Lacak.app" class="h-8 w-8 border border-slate-300 shrink-0">
                        <span class="sidebar-hide">Lacak.app</span>
                    </a>
                    <button type="button" @click="sidebarOpen = false" class="lg:hidden p-1 text-[#64748b] hover:text-[#0f172a]">
                        <i data-lucide="x" class="h-4 w-4"></i>
                    </button>
                </div>

                <div class="sidebar-hide border border-slate-300 bg-white px-3 py-2">
                    <p class="text-[10px] font-bold uppercase tracking-wider text-[#0084f4]">{{ $authUser?->roleLabel() }}</p>
                    <p class="text-xs font-bold text-[#0f172a] truncate mt-0.5">{{ $contextLabel }}</p>
                </div>
            </div>

            {{-- Navigation --}}
            <nav data-spa-nav class="sidebar-nav flex-1 overflow-y-auto p-4 space-y-5 text-xs font-semibold">
                @if($authUser?->isAdmin())
                    <div class="space-y-1">
                        <p class="sidebar-hide px-3 text-[10px] font-bold uppercase tracking-wider text-[#64748b] mb-1.5">Utama</p>
                        <a href="{{ route('admin.dashboard') }}" title="Dashboard Analitik" class="sidebar-link flex items-center gap-2.5 px-3 py-2.5 border transition {{ request()->routeIs('admin.dashboard') ? 'bg-[#0f172a] border-[#0f172a] text-white' : 'border-transparent text-[#475569] hover:bg-[#fafbfc] hover:border-slate-300 hover:text-[#0f172a]' }}">
                            <i data-lucide="layout-dashboard" class="h-4 w-4 shrink-0"></i>
                            <span class="sidebar-hide">Dashboard Analitik</span>
                        </a>
                    </div>

                    <div class="space-y-1">
                        <p class="sidebar-hide px-3 text-[10px] font-bold uppercase tracking-wider text-[#64748b] mb-1.5">Data Master &amp; Akun</p>
                        @if($authUser->isSuperAdmin())
                            <a href="{{ route('admin.schools.index') }}" title="Sekolah Mitra (SMK)" class="sidebar-link flex items-center gap-2.5 px-3 py-2.5 border transition {{ request()->routeIs('admin.schools.*') ? 'bg-[#0f172a] border-[#0f172a] text-white' : 'border-transparent text-[#475569] hover:bg-[#fafbfc] hover:border-slate-300 hover:text-[#0f172a]' }}">
                                <i data-lucide="building-2" class="h-4 w-4 shrink-0"></i>
                                <span class="sidebar-hide">Sekolah Mitra (SMK)</span>
                            </a>
                            <a href="{{ route('admin.legal.edit') }}" title="Kebijakan & Ketentuan" class="sidebar-link flex items-center gap-2.5 px-3 py-2.5 border transition {{ request()->routeIs('admin.legal.*') ? 'bg-[#0f172a] border-[#0f172a] text-white' : 'border-transparent text-[#475569] hover:bg-[#fafbfc] hover:border-slate-300 hover:text-[#0f172a]' }}">
                                <i data-lucide="shield-check" class="h-4 w-4 shrink-0"></i>
                                <span class="sidebar-hide">Kebijakan &amp; Ketentuan</span>
                            </a>
                            <a href="{{ route('admin.smtp.edit') }}" title="Pengaturan SMTP Email" class="sidebar-link flex items-center gap-2.5 px-3 py-2.5 border transition {{ request()->routeIs('admin.smtp.*') ? 'bg-[#0f172a] border-[#0f172a] text-white' : 'border-transparent text-[#475569] hover:bg-[#fafbfc] hover:border-slate-300 hover:text-[#0f172a]' }}">
                                <i data-lucide="mail-check" class="h-4 w-4 shrink-0"></i>
                                <span class="sidebar-hide">Pengaturan SMTP Email</span>
                            </a>
                        @endif
                        <a href="{{ route('admin.majors.index') }}" title="Master Jurusan" class="sidebar-link flex items-center gap-2.5 px-3 py-2.5 border transition {{ request()->routeIs('admin.majors.*') ? 'bg-[#0f172a] border-[#0f172a] text-white' : 'border-transparent text-[#475569] hover:bg-[#fafbfc] hover:border-slate-300 hover:text-[#0f172a]' }}">
                            <i data-lucide="graduation-cap" class="h-4 w-4 shrink-0"></i>
                            <span class="sidebar-hide">Master Jurusan</span>
                        </a>
                        <a href="{{ route('admin.users.index') }}" title="Pengguna" class="sidebar-link flex items-center gap-2.5 px-3 py-2.5 border transition {{ request()->routeIs('admin.users.*') ? 'bg-[#0f172a] border-[#0f172a] text-white' : 'border-transparent text-[#475569] hover:bg-[#fafbfc] hover:border-slate-300 hover:text-[#0f172a]' }}">
                            <i data-lucide="users" class="h-4 w-4 shrink-0"></i>
                            <span class="sidebar-hide">Pengguna</span>
                        </a>
                    </div>

                    <div class="space-y-1">
                        <p class="sidebar-hide px-3 text-[10px] font-bold uppercase tracking-wider text-[#64748b] mb-1.5">Layanan BKK</p>
                        <a href="{{ route('admin.jobs.index') }}" title="Lowongan Kerja" class="sidebar-link flex items-center gap-2.5 px-3 py-2.5 border transition {{ request()->routeIs('admin.jobs.*') ? 'bg-[#0f172a] border-[#0f172a] text-white' : 'border-transparent text-[#475569] hover:bg-[#fafbfc] hover:border-slate-300 hover:text-[#0f172a]' }}">
                            <i data-lucide="briefcase" class="h-4 w-4 shrink-0"></i>
                            <span class="sidebar-hide">Lowongan Kerja</span>
                        </a>
                        <a href="{{ route('admin.applications.index') }}" title="Lamaran Masuk" class="sidebar-link flex items-center gap-2.5 px-3 py-2.5 border transition {{ request()->routeIs('admin.applications.*') ? 'bg-[#0f172a] border-[#0f172a] text-white' : 'border-transparent text-[#475569] hover:bg-[#fafbfc] hover:border-slate-300 hover:text-[#0f172a]' }}">
                            <i data-lucide="file-check-2" class="h-4 w-4 shrink-0"></i>
                            <span class="sidebar-hide">Lamaran Masuk</span>
                        </a>
                        <a href="{{ route('admin.events.index') }}" title="Kegiatan & Event" class="sidebar-link flex items-center gap-2.5 px-3 py-2.5 border transition {{ request()->routeIs('admin.events.*') ? 'bg-[#0f172a] border-[#0f172a] text-white' : 'border-transparent text-[#475569] hover:bg-[#fafbfc] hover:border-slate-300 hover:text-[#0f172a]' }}">
                            <i data-lucide="calendar" class="h-4 w-4 shrink-0"></i>
                            <span class="sidebar-hide">Kegiatan &amp; Event</span>
                        </a>
                        <a href="{{ route('admin.participants.index') }}" title="Peserta Kegiatan" class="sidebar-link flex items-center gap-2.5 px-3 py-2.5 border transition {{ request()->routeIs('admin.participants.index') ? 'bg-[#0f172a] border-[#0f172a] text-white' : 'border-transparent text-[#475569] hover:bg-[#fafbfc] hover:border-slate-300 hover:text-[#0f172a]' }}">
                            <i data-lucide="user-check" class="h-4 w-4 shrink-0"></i>
                            <span class="sidebar-hide">Peserta Kegiatan</span>
                        </a>
                        <a href="{{ route('admin.participants.scan') }}" title="Scan QR Absensi" class="sidebar-link flex items-center gap-2.5 px-3 py-2.5 border transition {{ request()->routeIs('admin.participants.scan') ? 'bg-[#0f172a] border-[#0f172a] text-white' : 'border-transparent text-[#475569] hover:bg-[#fafbfc] hover:border-slate-300 hover:text-[#0f172a]' }}">
                            <i data-lucide="qr-code" class="h-4 w-4 shrink-0"></i>
                            <span class="sidebar-hide">Scan QR Absensi</span>
                        </a>
                        <a href="{{ route('admin.news.index') }}" title="Berita BKK" class="sidebar-link flex items-center gap-2.5 px-3 py-2.5 border transition {{ request()->routeIs('admin.news.index') ? 'bg-[#0f172a] border-[#0f172a] text-white' : 'border-transparent text-[#475569] hover:bg-[#fafbfc] hover:border-slate-300 hover:text-[#0f172a]' }}">
                            <i data-lucide="newspaper" class="h-4 w-4 shrink-0"></i>
                            <span class="sidebar-hide">Berita BKK</span>
                        </a>
                        <a href="{{ route('admin.news.interactions') }}" title="Like & Komentar Berita" class="sidebar-link flex items-center gap-2.5 px-3 py-2.5 border transition {{ request()->routeIs('admin.news.interactions') ? 'bg-[#0f172a] border-[#0f172a] text-white' : 'border-transparent text-[#475569] hover:bg-[#fafbfc] hover:border-slate-300 hover:text-[#0f172a]' }}">
                            <i data-lucide="message-square" class="h-4 w-4 shrink-0"></i>
                            <span class="sidebar-hide">Like &amp; Komentar</span>
                        </a>
                    </div>

                    <div class="space-y-1">
                        <p class="sidebar-hide px-3 text-[10px] font-bold uppercase tracking-wider text-[#64748b] mb-1.5">Laporan</p>
                        <a href="{{ route('admin.alumni.index') }}" title="Profil Alumni" class="sidebar-link flex items-center gap-2.5 px-3 py-2.5 border transition {{ request()->routeIs('admin.alumni.*') ? 'bg-[#0f172a] border-[#0f172a] text-white' : 'border-transparent text-[#475569] hover:bg-[#fafbfc] hover:border-slate-300 hover:text-[#0f172a]' }}">
                            <i data-lucide="book-open" class="h-4 w-4 shrink-0"></i>
                            <span class="sidebar-hide">Profil Alumni</span>
                        </a>
                        <a href="{{ route('admin.tracers.index') }}" title="Tracer Study & Excel" class="sidebar-link flex items-center gap-2.5 px-3 py-2.5 border transition {{ request()->routeIs('admin.tracers.*') ? 'bg-[#0f172a] border-[#0f172a] text-white' : 'border-transparent text-[#475569] hover:bg-[#fafbfc] hover:border-slate-300 hover:text-[#0f172a]' }}">
                            <i data-lucide="bar-chart-3" class="h-4 w-4 shrink-0"></i>
                            <span class="sidebar-hide">Tracer Study &amp; Excel</span>
                        </a>
                        <a href="{{ route('admin.analytics.index') }}" title="Analitik & Ekspor Laporan" class="sidebar-link flex items-center gap-2.5 px-3 py-2.5 border transition {{ request()->routeIs('admin.analytics.*') ? 'bg-[#0f172a] border-[#0f172a] text-white' : 'border-transparent text-[#475569] hover:bg-[#fafbfc] hover:border-slate-300 hover:text-[#0f172a]' }}">
                            <i data-lucide="file-spreadsheet" class="h-4 w-4 shrink-0"></i>
                            <span class="sidebar-hide">Analitik &amp; Ekspor</span>
                        </a>
                    </div>
                @else
                    <div class="space-y-1">
                        <p class="sidebar-hide px-3 text-[10px] font-bold uppercase tracking-wider text-[#64748b] mb-1.5">Menu Alumni</p>
                        <a href="{{ route('alumni.dashboard') }}" title="Beranda Alumni" class="sidebar-link flex items-center gap-2.5 px-3 py-2.5 border transition {{ request()->routeIs('alumni.dashboard') ? 'bg-[#0f172a] border-[#0f172a] text-white' : 'border-transparent text-[#475569] hover:bg-[#fafbfc] hover:border-slate-300 hover:text-[#0f172a]' }}">
                            <i data-lucide="home" class="h-4 w-4 shrink-0"></i>
                            <span class="sidebar-hide">Beranda Alumni</span>
                        </a>
                        <a href="{{ route('alumni.profile.edit') }}" title="1. Profil & Pengalaman" class="sidebar-link flex items-center gap-2.5 px-3 py-2.5 border transition {{ request()->routeIs('alumni.profile.*') ? 'bg-[#0f172a] border-[#0f172a] text-white' : 'border-transparent text-[#475569] hover:bg-[#fafbfc] hover:border-slate-300 hover:text-[#0f172a]' }}">
                            <i data-lucide="user" class="h-4 w-4 shrink-0"></i>
                            <span class="sidebar-hide">1. Profil &amp; Pengalaman</span>
                        </a>
                        <a href="{{ route('alumni.tracer.index') }}" title="2. Isi Tracer Study" class="sidebar-link flex items-center gap-2.5 px-3 py-2.5 border transition {{ request()->routeIs('alumni.tracer.*') ? 'bg-[#0f172a] border-[#0f172a] text-white' : 'border-transparent text-[#475569] hover:bg-[#fafbfc] hover:border-slate-300 hover:text-[#0f172a]' }}">
                            <i data-lucide="clipboard-check" class="h-4 w-4 shrink-0"></i>
                            <span class="sidebar-hide">2. Isi Tracer Study</span>
                        </a>
                    </div>

                    <div class="space-y-1">
                        <p class="sidebar-hide px-3 text-[10px] font-bold uppercase tracking-wider text-[#64748b] mb-1.5">Karier &amp; Kegiatan</p>
                        <a href="{{ route('alumni.jobs.index') }}" title="Lowongan Kerja" class="sidebar-link flex items-center gap-2.5 px-3 py-2.5 border transition {{ request()->routeIs('alumni.jobs.*') ? 'bg-[#0f172a] border-[#0f172a] text-white' : 'border-transparent text-[#475569] hover:bg-[#fafbfc] hover:border-slate-300 hover:text-[#0f172a]' }}">
                            <i data-lucide="briefcase" class="h-4 w-4 shrink-0"></i>
                            <span class="sidebar-hide">Lowongan Kerja</span>
                        </a>
                        <a href="{{ route('alumni.applications') }}" title="Tracking Lamaran" class="sidebar-link flex items-center gap-2.5 px-3 py-2.5 border transition {{ request()->routeIs('alumni.applications') ? 'bg-[#0f172a] border-[#0f172a] text-white' : 'border-transparent text-[#475569] hover:bg-[#fafbfc] hover:border-slate-300 hover:text-[#0f172a]' }}">
                            <i data-lucide="file-check-2" class="h-4 w-4 shrink-0"></i>
                            <span class="sidebar-hide">Tracking Lamaran</span>
                        </a>
                        <a href="{{ route('alumni.events.index') }}" title="Kegiatan & Pelatihan" class="sidebar-link flex items-center gap-2.5 px-3 py-2.5 border transition {{ request()->routeIs('alumni.events.*') ? 'bg-[#0f172a] border-[#0f172a] text-white' : 'border-transparent text-[#475569] hover:bg-[#fafbfc] hover:border-slate-300 hover:text-[#0f172a]' }}">
                            <i data-lucide="calendar" class="h-4 w-4 shrink-0"></i>
                            <span class="sidebar-hide">Kegiatan &amp; Pelatihan</span>
                        </a>
                    </div>
                @endif
            </nav>

            {{-- User & Logout --}}
            <div class="sidebar-footer p-4 border-t border-slate-300 bg-[#fafbfc] space-y-3">
                <div class="sidebar-user flex items-center gap-2.5" title="{{ $authUser?->name }} ({{ $authUser?->email }})">
                    <span class="bg-[#0084f4] text-white font-bold h-9 w-9 flex items-center justify-center text-xs shrink-0">{{ $initials }}</span>
                    <div class="sidebar-hide min-w-0">
                        <p class="text-xs font-bold text-[#0f172a] truncate">{{ $authUser?->name }}</p>
                        <p class="text-[11px] text-[#64748b] truncate">{{ $authUser?->email }}</p>
                    </div>
                </div>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" title="Keluar" class="sidebar-logout w-full inline-flex items-center justify-center gap-2 border border-slate-300 bg-white hover:border-[#be123c] hover:text-[#be123c] py-2 text-xs font-semibold text-[#475569] transition cursor-pointer">
                        <i data-lucide="log-out" class="h-3.5 w-3.5 shrink-0"></i>
                        <span class="sidebar-hide">Keluar</span>
                    </button>
                </form>
            </div>
        </aside>

        {{-- Right Workspace --}}
        <div class="flex-1 flex flex-col min-w-0">
            <header class="sticky top-0 z-20 px-5 sm:px-7 h-16 border-b border-slate-300 bg-white flex items-center justify-between gap-4">
                <div class="flex items-center gap-3 min-w-0">
                    <button type="button" @click="sidebarOpen = true" class="lg:hidden inline-flex h-9 w-9 items-center justify-center border border-slate-300 text-[#0f172a] shrink-0 cursor-pointer" title="Buka Menu">
                        <i data-lucide="menu" class="h-4 w-4"></i>
                    </button>
                    <button type="button" @click="toggleSidebarCollapse()"
                        :title="sidebarCollapsed ? 'Perluas Sidebar' : 'Kecilkan Sidebar'"
                        class="hidden lg:inline-flex h-9 w-9 items-center justify-center border border-slate-300 bg-white hover:border-[#0084f4] hover:text-[#0084f4] text-[#475569] transition shrink-0 cursor-pointer">
                        <span x-show="!sidebarCollapsed"><i data-lucide="panel-left-close" class="h-4 w-4"></i></span>
                        <span x-show="sidebarCollapsed" x-cloak><i data-lucide="panel-left-open" class="h-4 w-4"></i></span>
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
