<!DOCTYPE html>
<html lang="id" class="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'LOKAPANTAU — Smart Governance & Transparansi Anggaran Publik')</title>

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700,800|jetbrains-mono:400,500,600" rel="stylesheet" />

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen flex flex-col font-sans antialiased text-slate-100 civic-grid-bg selection:bg-cyan-500/30 selection:text-cyan-100">
    <!-- Top Utility Bar: Demo Role Switcher & SDG 16 Context -->
    <div class="bg-slate-950/95 border-b border-cyan-500/15 text-xs">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-2 flex flex-wrap items-center justify-between gap-2">
            <div class="flex items-center gap-3 text-slate-300">
                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-emerald-500/10 border border-emerald-500/25 text-emerald-300 font-medium">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></span>
                    SHA-256 Audit Chain Aktif
                </span>
                <span class="hidden md:inline text-slate-400">
                    TECHCOMFEST 2027 • Sub-Tema 1: Smart Governance & Public Service (SDG 16)
                </span>
            </div>

            <div class="flex flex-wrap items-center gap-1.5">
                <span class="text-slate-400 mr-1 hidden sm:inline">Uji Peran Instan:</span>
                @foreach (['warga' => 'Warga', 'petugas' => 'Petugas PU', 'auditor' => 'Auditor'] as $roleKey => $roleText)
                    @php
                        $isCurrent = auth()->check() && auth()->user()->role === $roleKey;
                    @endphp
                    <form method="POST" action="{{ route('demo-login', $roleKey) }}" class="inline">
                        @csrf
                        <button type="submit"
                            class="px-2.5 py-1 rounded-md font-medium transition cursor-pointer {{ $isCurrent ? 'bg-cyan-500/25 text-cyan-200 border border-cyan-400/50' : 'bg-slate-900/90 text-slate-300 border border-slate-700/80 hover:border-cyan-500/40 hover:text-cyan-200' }}">
                            {{ $roleText }}
                        </button>
                    </form>
                @endforeach
            </div>
        </div>
    </div>

    <!-- Main Navbar -->
    <header x-data="{ mobileOpen: false }" class="sticky top-0 z-40 bg-slate-950/80 backdrop-blur-xl border-b border-slate-800/80">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="h-16 flex items-center justify-between gap-4">
                <!-- Brand Emblem (Custom SVG) -->
                <a href="{{ route('landing') }}" class="flex items-center gap-3 group shrink-0">
                    <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-cyan-500/20 to-emerald-500/15 border border-cyan-400/35 flex items-center justify-center shadow-lg shadow-cyan-950/40 group-hover:border-cyan-300/60 transition">
                        <svg class="w-6 h-6 text-cyan-300" viewBox="0 0 32 32" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <path d="M16 3L27 7.5V15.5C27 22.4 22.3 27.9 16 29.5C9.7 27.9 5 22.4 5 15.5V7.5L16 3Z" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/>
                            <circle cx="16" cy="15.5" r="5.5" stroke="#34d399" stroke-width="1.6" stroke-dasharray="2.5 2"/>
                            <circle cx="16" cy="15.5" r="2.2" fill="#22d3ee"/>
                            <path d="M16 7.5V10M16 21V23.5M8.5 15.5H10.5M21.5 15.5H23.5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>
                        </svg>
                    </div>
                    <div>
                        <div class="font-extrabold tracking-tight text-lg leading-none text-white">
                            LOKA<span class="text-cyan-400">PANTAU</span>
                        </div>
                        <div class="text-[11px] text-slate-400 tracking-wide mt-0.5">Civic Core Transparency</div>
                    </div>
                </a>

                <!-- Desktop Navigation -->
                <nav class="hidden lg:flex items-center gap-1">
                    @php
                        $navItems = [
                            ['route' => 'landing', 'label' => 'Beranda', 'active' => request()->routeIs('landing')],
                            ['route' => 'proyek.index', 'label' => 'Proyek & Anggaran', 'active' => request()->routeIs('proyek.*')],
                            ['route' => 'laporan.index', 'label' => 'Laporan SLA', 'active' => request()->routeIs('laporan.*')],
                            ['route' => 'audit.index', 'label' => 'Audit Trail', 'active' => request()->routeIs('audit.*')],
                        ];
                    @endphp
                    @foreach ($navItems as $item)
                        <a href="{{ route($item['route']) }}"
                           class="px-3.5 py-2 rounded-lg text-sm font-medium transition {{ $item['active'] ? 'bg-cyan-500/15 text-cyan-300 border border-cyan-500/30' : 'text-slate-300 hover:text-white hover:bg-slate-800/60' }}">
                            {{ $item['label'] }}
                        </a>
                    @endforeach
                    @auth
                        <a href="{{ route('dashboard') }}"
                           class="px-3.5 py-2 rounded-lg text-sm font-medium transition {{ request()->routeIs('dashboard') ? 'bg-emerald-500/15 text-emerald-300 border border-emerald-500/30' : 'text-slate-300 hover:text-white hover:bg-slate-800/60' }}">
                            Dashboard
                        </a>
                    @endauth
                </nav>

                <!-- Right Actions -->
                <div class="hidden lg:flex items-center gap-2.5">
                    <a href="{{ route('laporan.create') }}"
                       class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg text-sm font-semibold bg-gradient-to-r from-cyan-500 to-teal-500 text-slate-950 hover:from-cyan-400 hover:to-teal-400 shadow-lg shadow-cyan-500/20 transition">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/>
                        </svg>
                        Buat Laporan
                    </a>

                    @auth
                        <div class="flex items-center gap-2 pl-2 border-l border-slate-800">
                            <a href="{{ route('dashboard') }}" class="flex items-center gap-2 px-2.5 py-1.5 rounded-lg bg-slate-900/90 border border-slate-700/80 hover:border-cyan-500/40 transition">
                                <span class="w-2.5 h-2.5 rounded-full" style="background-color: {{ auth()->user()->avatar_color ?? '#06b6d4' }}"></span>
                                <div class="text-left leading-tight">
                                    <div class="text-xs font-semibold text-white max-w-[130px] truncate">{{ auth()->user()->name }}</div>
                                    <div class="text-[10px] text-cyan-300">{{ auth()->user()->roleLabel() }}</div>
                                </div>
                            </a>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" title="Keluar" class="p-2 rounded-lg text-slate-400 hover:text-rose-300 hover:bg-rose-500/10 border border-transparent hover:border-rose-500/25 transition cursor-pointer">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0 0 13.5 3h-6a2.25 2.25 0 0 0-2.25 2.25v13.5A2.25 2.25 0 0 0 7.5 21h6a2.25 2.25 0 0 0 2.25-2.25V15m3 0 3-3m0 0-3-3m3 3H9"/>
                                    </svg>
                                </button>
                            </form>
                        </div>
                    @else
                        <a href="{{ route('login') }}" class="px-3.5 py-2 rounded-lg text-sm font-medium text-slate-200 bg-slate-900 border border-slate-700 hover:border-cyan-500/40 transition">
                            Masuk
                        </a>
                    @endauth
                </div>

                <!-- Mobile Hamburger -->
                <button @click="mobileOpen = !mobileOpen" type="button" class="lg:hidden p-2 rounded-lg text-slate-300 hover:bg-slate-800 border border-slate-800">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path x-show="!mobileOpen" stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5"/>
                        <path x-show="mobileOpen" x-cloak stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>
        </div>

        <!-- Mobile Menu -->
        <div x-show="mobileOpen" x-cloak x-transition class="lg:hidden border-t border-slate-800 bg-slate-950/95 px-4 py-4 space-y-2">
            <a href="{{ route('landing') }}" class="block px-3 py-2 rounded-lg text-sm font-medium text-slate-200 hover:bg-slate-800">Beranda</a>
            <a href="{{ route('proyek.index') }}" class="block px-3 py-2 rounded-lg text-sm font-medium text-slate-200 hover:bg-slate-800">Proyek & Anggaran</a>
            <a href="{{ route('laporan.index') }}" class="block px-3 py-2 rounded-lg text-sm font-medium text-slate-200 hover:bg-slate-800">Laporan SLA</a>
            <a href="{{ route('audit.index') }}" class="block px-3 py-2 rounded-lg text-sm font-medium text-slate-200 hover:bg-slate-800">Audit Trail</a>
            @auth
                <a href="{{ route('dashboard') }}" class="block px-3 py-2 rounded-lg text-sm font-medium text-emerald-300 hover:bg-slate-800">Dashboard ({{ auth()->user()->roleLabel() }})</a>
            @endauth
            <div class="pt-2 border-t border-slate-800 flex items-center gap-2">
                <a href="{{ route('laporan.create') }}" class="flex-1 text-center px-3 py-2 rounded-lg text-sm font-semibold bg-cyan-500 text-slate-950">Buat Laporan</a>
                @guest
                    <a href="{{ route('login') }}" class="flex-1 text-center px-3 py-2 rounded-lg text-sm font-medium bg-slate-800 text-slate-200">Masuk</a>
                @else
                    <form method="POST" action="{{ route('logout') }}" class="flex-1">
                        @csrf
                        <button type="submit" class="w-full px-3 py-2 rounded-lg text-sm font-medium bg-rose-500/15 text-rose-300 border border-rose-500/30">Keluar</button>
                    </form>
                @endguest
            </div>
        </div>
    </header>

    <!-- Flash Notifications -->
    @if (session('success') || session('error') || $errors->any())
        <div class="max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 pt-4">
            @if (session('success'))
                <div x-data="{ show: true }" x-show="show" class="flex items-start justify-between gap-3 p-4 rounded-xl bg-emerald-500/10 border border-emerald-500/30 text-emerald-200 text-sm">
                    <div class="flex items-start gap-2.5">
                        <svg class="w-5 h-5 text-emerald-400 shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/>
                        </svg>
                        <span>{{ session('success') }}</span>
                    </div>
                    <button @click="show = false" class="text-emerald-300 hover:text-white">&times;</button>
                </div>
            @endif

            @if (session('error'))
                <div x-data="{ show: true }" x-show="show" class="flex items-start justify-between gap-3 p-4 rounded-xl bg-rose-500/10 border border-rose-500/30 text-rose-200 text-sm">
                    <div class="flex items-start gap-2.5">
                        <svg class="w-5 h-5 text-rose-400 shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z"/>
                        </svg>
                        <span>{{ session('error') }}</span>
                    </div>
                    <button @click="show = false" class="text-rose-300 hover:text-white">&times;</button>
                </div>
            @endif

            @if ($errors->any())
                <div class="p-4 rounded-xl bg-rose-500/10 border border-rose-500/30 text-rose-200 text-sm">
                    <div class="font-semibold mb-1">Periksa kembali data yang Anda kirim:</div>
                    <ul class="list-disc list-inside space-y-0.5 text-rose-300">
                        @foreach ($errors->all() as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </div>
    @endif

    <!-- Page Content -->
    <main class="flex-1">
        @yield('content')
    </main>

    <!-- Footer -->
    <footer class="mt-16 border-t border-slate-800/80 bg-slate-950/90">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-8 items-start">
                <div>
                    <div class="font-extrabold text-lg text-white">LOKA<span class="text-cyan-400">PANTAU</span></div>
                    <p class="mt-2 text-sm text-slate-400 leading-relaxed">
                        Platform Transparansi Anggaran, Pengawasan Proyek Publik, dan Layanan Pengaduan Berbasis SLA & Verifikasi Partisipatif Dua Arah.
                    </p>
                </div>
                <div class="text-sm text-slate-400 space-y-1.5">
                    <div class="font-semibold text-slate-200 mb-2">Navigasi Transparansi</div>
                    <div><a href="{{ route('proyek.index') }}" class="hover:text-cyan-300 transition">Portal Proyek & Serapan APBD</a></div>
                    <div><a href="{{ route('laporan.index') }}" class="hover:text-cyan-300 transition">Pelacak SLA Laporan Warga</a></div>
                    <div><a href="{{ route('audit.index') }}" class="hover:text-cyan-300 transition">Ledger Audit Trail SHA-256</a></div>
                </div>
                <div class="text-sm text-slate-400 space-y-2">
                    <div class="font-semibold text-slate-200">Karya Lomba TECHCOMFEST 2027</div>
                    <p>Sub-Tema 1: Smart Governance & Public Service — Mendukung <span class="text-cyan-300 font-medium">SDG 16: Peace, Justice, and Strong Institutions</span>.</p>
                    <p class="text-xs font-mono text-slate-500">Dibangun dengan Laravel 12, Tailwind CSS, Alpine.js & MySQL.</p>
                </div>
            </div>
            <div class="mt-8 pt-6 border-t border-slate-800/80 flex flex-col sm:flex-row items-center justify-between gap-2 text-xs text-slate-500">
                <span>&copy; {{ date('Y') }} LOKAPANTAU Civic Tech Core. Dikembangkan orisinal tanpa template.</span>
                <span>Politeknik Negeri Semarang • Web Application Competition</span>
            </div>
        </div>
    </footer>

    @stack('scripts')
</body>
</html>
