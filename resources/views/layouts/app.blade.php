<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @php
        $metaTitle = trim(strip_tags($__env->yieldContent('title', 'LOKAPANTAU | Portal Transparansi Anggaran & Layanan Publik')));
        $metaDescription = trim(strip_tags($__env->yieldContent('description', 'LOKAPANTAU menghubungkan realisasi anggaran proyek publik dengan progres fisik lapangan, aduan warga berbasis SLA, serta catatan audit SHA-256 yang dapat diverifikasi publik.')));
        $metaImage = asset('images/og-lokapantau.png');
        $canonicalUrl = url()->current();
    @endphp
    <title>{{ $metaTitle }}</title>
    <meta name="description" content="{{ $metaDescription }}">
    <link rel="canonical" href="{{ $canonicalUrl }}">
    <meta property="og:type" content="website">
    <meta property="og:locale" content="id_ID">
    <meta property="og:site_name" content="LOKAPANTAU">
    <meta property="og:title" content="{{ $metaTitle }}">
    <meta property="og:description" content="{{ $metaDescription }}">
    <meta property="og:url" content="{{ $canonicalUrl }}">
    <meta property="og:image" content="{{ $metaImage }}">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $metaTitle }}">
    <meta name="twitter:description" content="{{ $metaDescription }}">
    <meta name="twitter:image" content="{{ $metaImage }}">
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=newsreader:500,600,700|plus-jakarta-sans:400,500,600,700,800|jetbrains-mono:400,500,600" rel="stylesheet" />

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen flex flex-col font-sans antialiased bg-[#F6F5F0] text-[#14181F] selection:bg-[#0F2D52] selection:text-white">
    <a href="#main-content" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-[100] focus:px-4 focus:py-2 focus:rounded-lg focus:bg-[#0F2D52] focus:text-white focus:font-semibold focus:text-sm">
        Lewati ke konten utama
    </a>
    <!-- Institutional Top Strip -->
    <div class="bg-[#0F2D52] text-slate-100 text-xs">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-2 flex flex-wrap items-center justify-between gap-2">
            <div class="flex items-center gap-3">
                <span class="font-mono text-[11px] text-amber-200 font-semibold">TA 2026 · SDG 16</span>
                <span class="hidden sm:inline text-slate-200/70" aria-hidden="true">|</span>
                <span class="hidden md:inline text-slate-200">Portal Transparansi Anggaran, Proyek Daerah &amp; Aduan Ber-SLA</span>
            </div>

            @if (config('app.demo_login'))
            <div class="flex flex-wrap items-center gap-1.5">
                <span class="text-slate-200 mr-1 hidden sm:inline">Ganti Peran Demo:</span>
                @foreach (['warga' => 'Warga', 'petugas' => 'Petugas PU', 'auditor' => 'Auditor'] as $roleKey => $roleText)
                    @php
                        $isCurrent = auth()->check() && auth()->user()->role === $roleKey;
                    @endphp
                    <form method="POST" action="{{ route('demo-login', $roleKey) }}" class="inline">
                        @csrf
                        <button type="submit"
                            class="inline-flex min-h-11 items-center whitespace-nowrap px-3 py-1 rounded text-[11px] font-semibold transition cursor-pointer {{ $isCurrent ? 'bg-white text-[#0F2D52]' : 'bg-[#173B68] text-slate-200 hover:bg-[#1E4A80] hover:text-white border border-white/15' }}">
                            {{ $roleText }}
                        </button>
                    </form>
                @endforeach
            </div>
            @endif
        </div>
    </div>

    <!-- Main Editorial Header -->
    <header x-data="{ mobileOpen: false }" class="sticky top-0 z-40 bg-white border-b border-[#E2DFD7]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="h-16 flex items-center justify-between gap-6">
                <!-- Clean Architectural Crest -->
                <a href="{{ route('landing') }}" class="flex items-center gap-3 shrink-0 group">
                    <div class="w-9 h-9 rounded-lg bg-[#0F2D52] text-white flex items-center justify-center">
                        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 21h18M4 10h16M6 10v8m4-8v8m4-8v8m4-8v8M12 3 3 7.5V10h18V7.5L12 3Z"/>
                        </svg>
                    </div>
                    <div>
                        <div class="font-extrabold tracking-tight text-lg leading-none text-[#14181F]">
                            LOKAPANTAU
                        </div>
                        <div class="text-[11px] text-slate-500 mt-0.5">Pengawasan Publik &amp; Audit Terbuka</div>
                    </div>
                </a>

                <!-- Desktop Navigation -->
                <nav class="hidden xl:flex items-center gap-5 xl:gap-6 h-full">
                    @php
                        $navItems = [
                            ['route' => 'landing', 'label' => 'Ringkasan', 'active' => request()->routeIs('landing')],
                            ['route' => 'proyek.index', 'label' => 'Proyek & Anggaran', 'active' => request()->routeIs('proyek.*')],
                            ['route' => 'laporan.index', 'label' => 'Laporan SLA', 'active' => request()->routeIs('laporan.*')],
                            ['route' => 'dampak', 'label' => 'Dampak', 'active' => request()->routeIs('dampak')],
                        ];
                        if (auth()->check() && auth()->user()->canAccessAuditLedger()) {
                            $navItems[] = ['route' => 'audit.index', 'label' => 'Audit Trail', 'active' => request()->routeIs('audit.*')];
                        }
                    @endphp
                    @foreach ($navItems as $item)
                        <a href="{{ route($item['route']) }}"
                           class="h-full inline-flex items-center whitespace-nowrap text-[13px] xl:text-sm font-semibold border-b-2 transition {{ $item['active'] ? 'border-[#0F2D52] text-[#0F2D52]' : 'border-transparent text-slate-600 hover:text-[#14181F] hover:border-slate-300' }}">
                            {{ $item['label'] }}
                        </a>
                    @endforeach
                    @auth
                        <a href="{{ route('dashboard') }}"
                           class="h-full inline-flex items-center whitespace-nowrap text-[13px] xl:text-sm font-semibold border-b-2 transition {{ request()->routeIs('dashboard') ? 'border-[#0F2D52] text-[#0F2D52]' : 'border-transparent text-slate-600 hover:text-[#14181F] hover:border-slate-300' }}">
                            Dashboard
                        </a>
                    @endauth
                </nav>

                <!-- Right Actions -->
                <div class="hidden xl:flex items-center gap-3">
                    <a href="{{ route('laporan.create') }}"
                       class="inline-flex min-h-10 items-center gap-1.5 whitespace-nowrap px-4 py-2 rounded-lg text-sm font-semibold bg-[#0F2D52] text-white hover:bg-[#163D6E] transition">
                        + Kirim Aduan
                    </a>

                    @auth
                        @if (auth()->user()->isAdmin())
                            <a href="{{ route('admin.pendaftar.index') }}"
                               class="px-3 py-2 rounded-lg text-xs font-semibold bg-amber-50 text-amber-900 border border-amber-300 hover:bg-amber-100">
                                Panel Admin
                            </a>
                        @endif
                        <div class="flex items-center gap-2 pl-3 border-l border-[#E2DFD7]">
                            <a href="{{ route('dashboard') }}" class="flex items-center gap-2 px-3 py-1.5 rounded-lg bg-[#F6F5F0] border border-[#E2DFD7] hover:border-[#B8B3A6] transition">
                                <span class="w-2 h-2 rounded-full" style="background-color: {{ auth()->user()->avatar_color ?? '#0F2D52' }}"></span>
                                <div class="text-left leading-tight">
                                    <div class="text-xs font-bold text-[#14181F] max-w-[130px] truncate">{{ auth()->user()->name }}</div>
                                    <div class="text-[11px] text-slate-600">{{ auth()->user()->roleLabel() }}</div>
                                </div>
                            </a>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" title="Keluar" class="px-2.5 py-2 rounded-lg text-xs font-medium text-slate-600 hover:text-rose-700 hover:bg-rose-50 border border-transparent hover:border-rose-200 transition cursor-pointer">
                                    Keluar
                                </button>
                            </form>
                        </div>
                    @else
                        <a href="{{ route('register') }}" class="inline-flex min-h-10 items-center whitespace-nowrap px-4 py-2 rounded-lg text-sm font-semibold text-[#0F2D52] hover:bg-[#F6F5F0] transition">
                            Daftar
                        </a>
                        <a href="{{ route('login') }}" class="inline-flex min-h-10 items-center whitespace-nowrap px-4 py-2 rounded-lg text-sm font-semibold text-[#14181F] bg-white border border-[#D6D3C9] hover:border-[#0F2D52] transition">
                            Masuk
                        </a>
                    @endauth
                </div>

                <!-- Mobile Hamburger -->
                <button @click="mobileOpen = !mobileOpen" type="button"
                        class="xl:hidden inline-flex min-h-10 min-w-10 items-center justify-center p-2 rounded-lg text-slate-700 hover:bg-slate-100 border border-[#E2DFD7]"
                        :aria-expanded="mobileOpen.toString()" aria-controls="mobile-menu" aria-label="Buka menu navigasi">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path x-show="!mobileOpen" stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5"/>
                        <path x-show="mobileOpen" x-cloak stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>
        </div>

        <!-- Mobile Menu -->
        <div x-show="mobileOpen" x-cloak x-transition id="mobile-menu" class="xl:hidden border-t border-[#E2DFD7] bg-white px-4 py-4 space-y-1.5">
            <a href="{{ route('landing') }}" class="flex min-h-10 items-center px-3 py-2 rounded-lg text-sm font-semibold text-[#14181F] hover:bg-[#F6F5F0]">Ringkasan</a>
            <a href="{{ route('proyek.index') }}" class="flex min-h-10 items-center px-3 py-2 rounded-lg text-sm font-semibold text-[#14181F] hover:bg-[#F6F5F0]">Proyek &amp; Anggaran</a>
            <a href="{{ route('laporan.index') }}" class="flex min-h-10 items-center px-3 py-2 rounded-lg text-sm font-semibold text-[#14181F] hover:bg-[#F6F5F0]">Laporan SLA</a>
            <a href="{{ route('dampak') }}" class="flex min-h-10 items-center px-3 py-2 rounded-lg text-sm font-semibold text-[#14181F] hover:bg-[#F6F5F0]">Dampak &amp; Studi Kasus</a>
            @auth
                @if (auth()->user()->canAccessAuditLedger())
                    <a href="{{ route('audit.index') }}" class="flex min-h-10 items-center px-3 py-2 rounded-lg text-sm font-semibold text-[#14181F] hover:bg-[#F6F5F0]">Audit Trail</a>
                @endif
                @if (auth()->user()->isAdmin())
                    <a href="{{ route('admin.pendaftar.index') }}" class="flex min-h-10 items-center px-3 py-2 rounded-lg text-sm font-semibold text-amber-900 bg-amber-50">Panel Admin</a>
                @endif
                <a href="{{ route('dashboard') }}" class="flex min-h-10 items-center px-3 py-2 rounded-lg text-sm font-semibold text-[#0F2D52] hover:bg-[#F6F5F0]">Dashboard ({{ auth()->user()->roleLabel() }})</a>
            @endauth
            <div class="pt-3 mt-2 border-t border-[#E2DFD7] flex flex-wrap items-center gap-2">
                <a href="{{ route('laporan.create') }}" class="flex-1 min-h-10 inline-flex items-center justify-center px-3 py-2 rounded-lg text-sm font-semibold bg-[#0F2D52] text-white">Kirim Aduan</a>
                @guest
                    <a href="{{ route('login') }}" class="flex-1 min-h-10 inline-flex items-center justify-center px-3 py-2 rounded-lg text-sm font-semibold border border-[#D6D3C9] text-[#14181F]">Masuk</a>
                @else
                    <form method="POST" action="{{ route('logout') }}" class="flex-1">
                        @csrf
                        <button type="submit" class="w-full min-h-10 px-3 py-2 rounded-lg text-sm font-semibold bg-rose-50 text-rose-800 border border-rose-200">Keluar</button>
                    </form>
                @endguest
            </div>
        </div>
    </header>

    <!-- Flash Notifications -->
    @if (session('success') || session('error') || $errors->any())
        <div class="max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 pt-5">
            @if (session('success'))
                <div x-data="{ show: true }" x-show="show" role="status" class="flex items-start justify-between gap-3 p-4 rounded-xl bg-emerald-50 border border-emerald-300 text-emerald-900 text-sm">
                    <div class="flex items-start gap-2.5">
                        <span class="font-bold text-emerald-700">Berhasil:</span>
                        <span>{{ session('success') }}</span>
                    </div>
                    <button @click="show = false" aria-label="Tutup notifikasi" class="inline-flex min-h-8 min-w-8 items-center justify-center text-emerald-700 hover:text-emerald-950 font-bold cursor-pointer">&times;</button>
                </div>
            @endif

            @if (session('error'))
                <div x-data="{ show: true }" x-show="show" role="alert" class="flex items-start justify-between gap-3 p-4 rounded-xl bg-rose-50 border border-rose-300 text-rose-900 text-sm">
                    <div class="flex items-start gap-2.5">
                        <span class="font-bold text-rose-700">Perhatian:</span>
                        <span>{{ session('error') }}</span>
                    </div>
                    <button @click="show = false" aria-label="Tutup peringatan" class="inline-flex min-h-8 min-w-8 items-center justify-center text-rose-700 hover:text-rose-950 font-bold cursor-pointer">&times;</button>
                </div>
            @endif

            @if ($errors->any())
                <div class="p-4 rounded-xl bg-rose-50 border border-rose-300 text-rose-900 text-sm">
                    <div class="font-bold mb-1">Periksa kembali data yang Anda kirim:</div>
                    <ul class="list-disc list-inside space-y-0.5 text-rose-800">
                        @foreach ($errors->all() as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </div>
    @endif

    <!-- Page Content -->
    <main id="main-content" class="flex-1">
        @yield('content')
    </main>

    <!-- Editorial Footer -->
    <footer class="mt-16 border-t border-[#E2DFD7] bg-white">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-8 items-start">
                <div>
                    <div class="font-extrabold text-base text-[#14181F]">LOKAPANTAU</div>
                    <p class="mt-2 text-sm text-slate-600 leading-relaxed">
                        Sistem pengawasan anggaran daerah, pelacak penyelesaian aduan berbasis SLA, dan catatan audit SHA-256 yang dapat diverifikasi publik.
                    </p>
                </div>
                <div class="text-sm text-slate-600 space-y-1.5">
                    <div class="font-bold text-[#14181F] mb-2">Direktori Portal</div>
                    <div><a href="{{ route('proyek.index') }}" class="hover:text-[#0F2D52] hover:underline">Proyek &amp; Serapan Anggaran</a></div>
                    <div><a href="{{ route('laporan.index') }}" class="hover:text-[#0F2D52] hover:underline">Pelacak SLA Laporan Warga</a></div>
                    <div><a href="{{ route('dampak') }}" class="hover:text-[#0F2D52] hover:underline">Dampak &amp; Studi Kasus</a></div>
                    @auth
                        @if (auth()->user()->canAccessAuditLedger())
                            <div><a href="{{ route('audit.index') }}" class="hover:text-[#0F2D52] hover:underline">Catatan Audit SHA-256</a></div>
                        @endif
                    @endauth
                </div>
                <div class="text-sm text-slate-600 space-y-2">
                    <div class="font-bold text-[#14181F]">TECHCOMFEST 2027</div>
                    <p>Sub-Tema 1: Smart Governance &amp; Public Service untuk mendukung <span class="font-semibold text-[#0F2D52]">SDG 16: Peace, Justice, and Strong Institutions</span>.</p>
                    <p class="text-xs font-mono text-slate-500">Laravel 12, Tailwind CSS, OpenStreetMap, MySQL</p>
                </div>
            </div>
            <div class="mt-8 pt-6 border-t border-[#E2DFD7] flex flex-col sm:flex-row items-center justify-between gap-2 text-xs text-slate-500">
                <span>&copy; {{ date('Y') }} LOKAPANTAU, Portal Pengawasan Publik Kota Semarang.</span>
                <span>Web Application Competition, Politeknik Negeri Semarang</span>
            </div>
        </div>
    </footer>

    @stack('scripts')
</body>
</html>
