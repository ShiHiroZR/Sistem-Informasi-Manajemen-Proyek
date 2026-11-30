<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'SIM Proyek TEFA' }} - DISVA Manajemen Proyek</title>

    <!-- Google Fonts: Barlow -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Barlow:ital,wght@0,300;0,400;0,500;0,600;0,700;1,400&display=swap" rel="stylesheet">

    <!-- Tailwind & Vite Assets -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        [x-cloak] { display: none !important; }
        /* Toast slide-down animation */
        @keyframes slideDown {
            from { opacity: 0; transform: translateY(-12px); }
            to   { opacity: 1; transform: translateY(0); }
        }
        .toast-anim { animation: slideDown 0.25s ease both; }
    </style>
</head>
<body class="bg-page text-text-main font-sans antialiased min-h-screen flex">

    <!-- Mobile overlay -->
    <div id="sidebar-overlay"
         class="fixed inset-0 z-30 bg-black/40 backdrop-blur-[1px] hidden lg:hidden"
         aria-hidden="true"></div>

    <!-- SIDEBAR NAVIGASI DISVA (Navy Primary #151098) -->
    <aside id="mobile-sidebar"
           class="fixed lg:sticky lg:top-0 inset-y-0 left-0 z-40 w-64 h-screen -translate-x-full lg:translate-x-0 bg-primary text-white flex flex-col shrink-0 border-r border-primary-dark select-none shadow-md transition-transform duration-200 ease-in-out">
        <!-- Brand / Header DISVA -->
        <div class="h-16 shrink-0 flex items-center justify-between px-6 bg-primary-dark border-b border-white/10">
            <a href="{{ route('landing') }}" class="flex items-center gap-3 hover:opacity-90 transition" title="Ke Landing Page">
                <x-disva-logo size="w-9 h-9" rounded="rounded-md" bg="bg-accent" text-size="text-base tracking-wider" />
                <div>
                    <h1 class="text-base font-extrabold tracking-wider text-white">DISVA</h1>
                    <p class="text-[11px] text-blue-200 font-medium">SIM Proyek</p>
                </div>
            </a>
            <button id="sidebar-close" type="button" class="lg:hidden p-1.5 rounded-md text-white/70 hover:text-white hover:bg-white/10 transition" aria-label="Tutup Menu">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>

        <!-- Role Badge Info -->
        <div class="p-3.5 mx-3 my-3 shrink-0 bg-white/10 rounded-lg border border-white/15">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-md bg-accent text-white flex items-center justify-center font-bold uppercase text-xs shadow-xs">
                    {{ substr(Auth::user()->name, 0, 2) }}
                </div>
                <div class="overflow-hidden flex-1">
                    <p class="text-xs font-semibold text-white truncate">{{ Auth::user()->name }}</p>
                    <div class="flex items-center gap-1.5 mt-0.5">
                        <span class="inline-block px-2 py-0.5 text-[10px] font-bold rounded-md uppercase tracking-wider
                            @if(Auth::user()->isSuperAdmin()) bg-rose-500/30 text-rose-200 border border-rose-400/40
                            @elseif(Auth::user()->isPO()) bg-blue-400/30 text-blue-100 border border-blue-300/40
                            @elseif(Auth::user()->isPM()) bg-emerald-400/30 text-emerald-100 border border-emerald-300/40
                            @elseif(Auth::user()->isTim()) bg-purple-400/30 text-purple-100 border border-purple-300/40
                            @else bg-amber-400/30 text-amber-100 border border-amber-300/40 @endif">
                            {{ Auth::user()->roleLabel() }}
                        </span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Nav Links Sesuai Role -->
        <nav class="flex-1 min-h-0 overflow-y-auto px-3 pb-3 space-y-1.5 text-xs font-medium">
            <a href="{{ route('dashboard') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-md transition {{ request()->routeIs('dashboard') ? 'bg-accent text-white font-semibold shadow-xs' : 'text-white/80 hover:bg-white/10 hover:text-white' }}">
                <svg class="w-4 h-4 opacity-90" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
                <span>Dashboard</span>
            </a>

            <a href="{{ route('projects.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-md transition {{ request()->routeIs('projects.*') ? 'bg-accent text-white font-semibold shadow-xs' : 'text-white/80 hover:bg-white/10 hover:text-white' }}">
                <svg class="w-4 h-4 opacity-90" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"/></svg>
                <span>Daftar Proyek</span>
            </a>

            @if(Auth::user()->isSuperAdmin() || Auth::user()->isPO() || Auth::user()->isPM())
                <a href="{{ route('templates.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-md transition {{ request()->routeIs('templates.*') ? 'bg-accent text-white font-semibold shadow-xs' : 'text-white/80 hover:bg-white/10 hover:text-white' }}">
                    <svg class="w-4 h-4 opacity-90" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7v8a2 2 0 002 2h6M8 7V5a2 2 0 012-2h4.586a1 1 0 01.707.293l4.414 4.414a1 1 0 01.293.707V15a2 2 0 01-2 2h-2M8 7H6a2 2 0 00-2 2v10a2 2 0 002 2h8a2 2 0 002-2v-2"/></svg>
                    <span>Template Dokumen</span>
                </a>
            @endif

            <a href="{{ route('notifications.index') }}" class="flex items-center justify-between px-3 py-2.5 rounded-md transition {{ request()->routeIs('notifications.*') ? 'bg-accent text-white font-semibold shadow-xs' : 'text-white/80 hover:bg-white/10 hover:text-white' }}">
                <div class="flex items-center gap-3">
                    <svg class="w-4 h-4 opacity-90" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg>
                    <span>Notifikasi</span>
                </div>
                @if(Auth::user()->unreadNotificationsCount() > 0)
                    <span class="px-2 py-0.5 text-[10px] font-bold bg-brand-orange text-white rounded-full">
                        {{ Auth::user()->unreadNotificationsCount() }}
                    </span>
                @endif
            </a>

            @if(Auth::user()->isSuperAdmin())
                <div class="pt-4 pb-1 px-3 text-[10px] font-bold tracking-wider text-blue-200/70 uppercase">
                    Administrasi Sistem
                </div>

                <a href="{{ route('users.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-md transition {{ request()->routeIs('users.*') ? 'bg-accent text-white font-semibold shadow-xs' : 'text-white/80 hover:bg-white/10 hover:text-white' }}">
                    <svg class="w-4 h-4 opacity-90" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
                    <span>Kelola Pengguna</span>
                </a>

                <a href="{{ route('audit_logs.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-md transition {{ request()->routeIs('audit_logs.*') ? 'bg-accent text-white font-semibold shadow-xs' : 'text-white/80 hover:bg-white/10 hover:text-white' }}">
                    <svg class="w-4 h-4 opacity-90" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                    <span>Audit Log</span>
                </a>
            @endif
        </nav>

        <!-- Footer / Logout -->
        <div class="p-3 shrink-0 border-t border-white/10">
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="w-full flex items-center justify-center gap-2 px-3 py-2 rounded-md text-xs text-white/70 hover:bg-rose-500/20 hover:text-white transition font-medium">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
                    <span>Keluar (Logout)</span>
                </button>
            </form>
        </div>
    </aside>

    <!-- CONTENT WRAPPER -->
    <div class="flex-1 flex flex-col min-w-0 min-h-screen">
        <!-- TOPBAR DISVA (Surface White #FFFFFF) -->
        <header class="h-16 bg-surface border-b border-slate-200/80 px-4 lg:px-8 flex items-center justify-between sticky top-0 z-20 shadow-xs">
            <div class="flex items-center gap-3">
                <!-- Mobile hamburger -->
                <button id="sidebar-toggle" type="button" class="lg:hidden p-2 rounded-md text-slate-500 hover:bg-slate-100 hover:text-accent active:scale-95 transition"
                        title="Buka Menu" aria-label="Buka Menu">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
                    </svg>
                </button>
                <h2 class="text-sm lg:text-base font-bold text-logo-blue">@yield('page_title', 'Sistem Informasi Manajemen Proyek')</h2>
            </div>
            <div class="flex items-center gap-3">
                <!-- Notifikasi Icon dengan badge angka -->
                @php $notifCount = Auth::user()->unreadNotificationsCount(); @endphp
                <a href="{{ route('notifications.index') }}" class="relative p-2 text-slate-500 hover:text-accent hover:bg-slate-100 rounded-md transition" title="Notifikasi">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg>
                    @if($notifCount > 0)
                        <span class="absolute -top-0.5 -right-0.5 min-w-[18px] h-[18px] px-1 text-[10px] font-black bg-brand-orange text-white rounded-full ring-2 ring-white flex items-center justify-center leading-none">
                            {{ $notifCount > 99 ? '99+' : $notifCount }}
                        </span>
                    @endif
                </a>

                <!-- User pill -->
                <div class="flex items-center gap-2.5 pl-3 border-l border-slate-200">
                    <div class="text-right hidden sm:block">
                        <p class="text-xs font-semibold text-text-main">{{ Auth::user()->name }}</p>
                        <p class="text-[10px] text-slate-400 font-medium">{{ Auth::user()->roleLabel() }}</p>
                    </div>
                    @php
                        $avatarColors = ['bg-primary/10 text-primary','bg-emerald-100 text-emerald-700','bg-purple-100 text-purple-700','bg-amber-100 text-amber-700'];
                        $colorIdx = crc32(Auth::user()->name) % count($avatarColors);
                    @endphp
                    <div class="w-8 h-8 rounded-md {{ $avatarColors[$colorIdx] }} font-bold flex items-center justify-center text-xs uppercase shrink-0">
                        {{ substr(Auth::user()->name, 0, 2) }}
                    </div>
                </div>
            </div>
        </header>

        <!-- MAIN BODY -->
        <main class="flex-1 p-4 sm:p-6 lg:p-8">
            <!-- Flash Message Alerts (Dismissible + Auto-dismiss untuk success/info) -->
            @php
                $flashAlerts = [
                    'success' => ['bg' => 'bg-emerald-50 border-emerald-200 text-emerald-800', 'iconColor' => 'text-emerald-600', 'autoHide' => true, 'path' => 'M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z'],
                    'error'   => ['bg' => 'bg-rose-50 border-rose-200 text-rose-800', 'iconColor' => 'text-rose-600', 'autoHide' => false, 'path' => 'M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z'],
                    'warning' => ['bg' => 'bg-orange-50 border-orange-200 text-orange-800', 'iconColor' => 'text-brand-orange', 'autoHide' => false, 'path' => 'M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z'],
                    'info'    => ['bg' => 'bg-blue-50 border-blue-200 text-blue-800', 'iconColor' => 'text-accent', 'autoHide' => true, 'path' => 'M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z'],
                ];
            @endphp

            @foreach($flashAlerts as $type => $cfg)
                @if(session($type))
                    <div data-flash-alert data-auto-hide="{{ $cfg['autoHide'] ? '1' : '0' }}"
                         class="toast-anim mb-5 p-4 rounded-xl border {{ $cfg['bg'] }} flex items-start justify-between gap-3 shadow-xs transition-opacity duration-300">
                        <div class="flex items-start gap-3">
                            <svg class="w-5 h-5 {{ $cfg['iconColor'] }} mt-0.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $cfg['path'] }}"/>
                            </svg>
                            <div class="text-sm font-medium">{{ session($type) }}</div>
                        </div>
                        <button type="button" onclick="this.closest('[data-flash-alert]').remove()"
                                class="p-1 rounded-md opacity-60 hover:opacity-100 hover:bg-black/5 transition shrink-0"
                                aria-label="Tutup notifikasi">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                        </button>
                    </div>
                @endif
            @endforeach

            @if($errors->any())
                <div data-flash-alert class="toast-anim mb-5 p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 shadow-xs flex items-start justify-between gap-3">
                    <div>
                        <div class="font-semibold text-sm mb-1">Terdapat kesalahan pengisian data:</div>
                        <ul class="list-disc list-inside text-xs space-y-1">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                    <button type="button" onclick="this.closest('[data-flash-alert]').remove()"
                            class="p-1 rounded-md opacity-60 hover:opacity-100 hover:bg-black/5 transition shrink-0"
                            aria-label="Tutup peringatan">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>
            @endif

            @yield('content')
        </main>
    </div>

    <script>
        (function () {
            const sidebar = document.getElementById('mobile-sidebar');
            const overlay = document.getElementById('sidebar-overlay');
            const toggleBtn = document.getElementById('sidebar-toggle');
            const closeBtn = document.getElementById('sidebar-close');

            function setSidebar(open) {
                if (!sidebar || !overlay) return;
                sidebar.classList.toggle('-translate-x-full', !open);
                sidebar.classList.toggle('translate-x-0', open);
                overlay.classList.toggle('hidden', !open);
            }

            if (toggleBtn) toggleBtn.addEventListener('click', () => setSidebar(sidebar.classList.contains('-translate-x-full')));
            if (closeBtn) closeBtn.addEventListener('click', () => setSidebar(false));
            if (overlay) overlay.addEventListener('click', () => setSidebar(false));

            document.querySelectorAll('[data-flash-alert][data-auto-hide="1"]').forEach((el) => {
                setTimeout(() => {
                    el.classList.add('opacity-0');
                    setTimeout(() => el.remove(), 300);
                }, 5000);
            });
        })();
    </script>
</body>
</html>

