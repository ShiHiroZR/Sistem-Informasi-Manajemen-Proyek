<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>DISVA — SIM Manajemen Proyek TEFA &amp; Vokasi Unesa</title>
    <meta name="description" content="Platform Sistem Informasi Manajemen Proyek Teaching Factory (TEFA) & Mata Kuliah Manajemen Proyek Digital Solution Vokasi Unesa: Open Bidding, WBS Kanban, Kontrak Tim, hingga BAST.">

    <!-- Google Fonts: Barlow -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Barlow:ital,wght@0,400;0,500;0,600;0,700;0,800;0,900;1,400&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-page text-text-main font-sans antialiased selection:bg-accent selection:text-white">

    <!-- NAVBAR PUBLIK -->
    <header class="sticky top-0 z-50 bg-surface/90 backdrop-blur-md border-b border-slate-200/80">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="h-16 flex items-center justify-between gap-4">
                <!-- Brand -->
                <a href="{{ route('landing') }}" class="flex items-center gap-3 group shrink-0">
                    <x-disva-logo size="w-9 h-9" rounded="rounded-lg" bg="bg-primary group-hover:bg-accent transition" text-size="text-lg font-black" />
                    <div>
                        <span class="block text-base font-black tracking-wider text-logo-blue leading-none">SIM Proyek</span>
                    </div>
                </a>

                <!-- Desktop Nav -->
                <nav class="hidden md:flex items-center gap-1 bg-page px-1.5 py-1 rounded-lg border border-slate-200/70 text-xs font-bold text-slate-600">
                    <a href="#alur-kerja" class="px-3 py-1.5 rounded-md hover:bg-surface hover:text-accent transition">Alur Kerja</a>
                    <a href="#proyek-terbuka" class="px-3 py-1.5 rounded-md hover:bg-surface hover:text-accent transition">Open Bidding</a>
                    <a href="#peran-dinamis" class="px-3 py-1.5 rounded-md hover:bg-surface hover:text-accent transition">Peran Dinamis</a>
                </nav>

                <!-- Auth CTAs -->
                <div class="flex items-center gap-2.5 shrink-0">
                    @auth
                        <div class="hidden sm:inline-flex items-center gap-2 px-3 py-1.5 rounded-lg bg-page border border-slate-200/80 text-xs font-semibold text-text-main">
                            <span class="w-5 h-5 rounded-md bg-primary text-white text-[10px] font-extrabold flex items-center justify-center uppercase">
                                {{ substr(Auth::user()->name, 0, 2) }}
                            </span>
                            <span class="max-w-[130px] truncate">{{ Auth::user()->name }}</span>
                        </div>
                        <a href="{{ route('dashboard') }}" class="px-4 py-2 rounded-lg bg-accent hover:bg-accent-hover active:scale-[0.98] text-white font-bold text-xs shadow-xs transition inline-flex items-center gap-1.5">
                            <span>Buka Dashboard</span>
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7"/></svg>
                        </a>
                    @else
                        <a href="{{ route('login') }}" class="px-3.5 py-2 rounded-lg border border-slate-300 bg-surface hover:bg-slate-50 text-text-main font-bold text-xs transition">
                            Masuk
                        </a>
                        <a href="{{ route('register') }}" class="px-4 py-2 rounded-lg bg-accent hover:bg-accent-hover active:scale-[0.98] text-white font-bold text-xs shadow-xs transition hidden sm:inline-flex items-center gap-1.5">
                            <span>Daftar Akun</span>
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7"/></svg>
                        </a>
                    @endauth

                    <!-- Mobile Menu Toggle -->
                    <button type="button" id="mobile-menu-btn" aria-label="Buka menu navigasi"
                        class="md:hidden p-2 rounded-lg text-slate-600 hover:bg-slate-100 transition">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
                        </svg>
                    </button>
                </div>
            </div>

            <!-- Mobile Dropdown Menu -->
            <div id="mobile-menu" class="hidden md:hidden pb-4 pt-2 border-t border-slate-100 space-y-1 text-xs font-bold text-slate-700">
                <a href="#alur-kerja" class="mobile-nav-link block px-3 py-2 rounded-lg hover:bg-slate-50">Alur Kerja</a>
                <a href="#proyek-terbuka" class="mobile-nav-link block px-3 py-2 rounded-lg hover:bg-slate-50">Proyek Open Bidding</a>
                <a href="#peran-dinamis" class="mobile-nav-link block px-3 py-2 rounded-lg hover:bg-slate-50">Peran Dinamis</a>
                @guest
                    <a href="{{ route('register') }}" class="block px-3 py-2 rounded-lg bg-accent/10 text-accent">Daftar Akun User &rarr;</a>
                @endguest
            </div>
        </div>
    </header>

    <!-- HERO SECTION (SPLIT EDITORIAL LAYOUT) -->
    <section class="relative overflow-hidden bg-gradient-to-br from-primary-dark via-primary to-primary-light text-white">
        <!-- Subtle Blueprint Grid & Glow -->
        <div class="absolute inset-0 opacity-[0.07] pointer-events-none"
             style="background-image: linear-gradient(to right, #ffffff 1px, transparent 1px), linear-gradient(to bottom, #ffffff 1px, transparent 1px); background-size: 40px 40px;"></div>
        <div class="absolute -top-32 right-0 w-[28rem] h-[28rem] bg-accent/30 rounded-full blur-3xl pointer-events-none"></div>
        <div class="absolute -bottom-32 -left-24 w-96 h-96 bg-brand-orange/20 rounded-full blur-3xl pointer-events-none"></div>

        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-14 md:py-20 relative z-10">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-12 items-center">
                <!-- Left Copy -->
                <div class="lg:col-span-7 space-y-6">
                    <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-white/10 border border-white/20 text-xs font-bold text-blue-100 backdrop-blur-xs">
                        <span class="w-2 h-2 rounded-full bg-brand-orange animate-pulse"></span>
                        <span>Digital Solution Vokasi Unesa &bull; Teaching Factory</span>
                    </div>

                    <h1 class="text-3xl sm:text-4xl lg:text-[3.25rem] font-black leading-[1.08] tracking-tight text-white">
                        Kelola Proyek Industri Kampus dari <span class="text-brand-orange">Open Bidding</span> hingga Serah Terima.
                    </h1>

                    <p class="text-sm sm:text-base text-blue-100/90 leading-relaxed max-w-2xl">
                        <strong>DISVA SIM Manajemen Proyek</strong> menyatukan tender proyek dosen &amp; mitra, pengajuan proposal dan Project Charter, rekrutmen tim berbasis kontrak digital, papan Kanban milestone, hingga pengesahan BAST yang terukur 100%.
                    </p>

                    <!-- Action Buttons -->
                    <div class="flex flex-wrap items-center gap-3 pt-1">
                        @auth
                            <a href="{{ route('dashboard') }}" class="px-6 py-3 rounded-xl bg-brand-orange hover:bg-brand-orange-hover active:scale-[0.98] text-white font-extrabold text-sm shadow-lg shadow-black/20 transition inline-flex items-center gap-2">
                                <span>Masuk ke Dashboard</span>
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M13 7l5 5m0 0l-5 5m5-5H6"/></svg>
                            </a>
                            <a href="{{ route('projects.index') }}" class="px-5 py-3 rounded-xl bg-white/10 hover:bg-white/20 border border-white/25 text-white font-bold text-sm transition">
                                Jelajahi Proyek
                            </a>
                        @else
                            <a href="{{ route('login') }}" class="px-6 py-3 rounded-xl bg-brand-orange hover:bg-brand-orange-hover active:scale-[0.98] text-white font-extrabold text-sm shadow-lg shadow-black/20 transition inline-flex items-center gap-2">
                                <span>Masuk ke Sistem</span>
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M13 7l5 5m0 0l-5 5m5-5H6"/></svg>
                            </a>
                            <a href="{{ route('register') }}" class="px-5 py-3 rounded-xl bg-white/10 hover:bg-white/20 border border-white/25 text-white font-bold text-sm transition">
                                Daftar Sebagai User
                            </a>
                        @endauth
                        <a href="#proyek-terbuka" class="px-3.5 py-3 text-xs font-bold text-blue-200 hover:text-white transition inline-flex items-center gap-1.5">
                            <span>Lihat Tender Aktif</span>
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7"/></svg>
                        </a>
                    </div>

                    <!-- Live Stats Strip -->
                    <div class="pt-6 border-t border-white/15 grid grid-cols-2 sm:grid-cols-4 gap-3">
                        <div class="bg-white/10 backdrop-blur-xs rounded-xl px-4 py-3 border border-white/10">
                            <p class="text-2xl font-black text-white leading-none">{{ $stats['total_projects'] }}</p>
                            <p class="text-[11px] font-semibold text-blue-200 mt-1">Total Proyek</p>
                        </div>
                        <div class="bg-white/10 backdrop-blur-xs rounded-xl px-4 py-3 border border-white/10">
                            <p class="text-2xl font-black text-brand-orange leading-none">{{ $stats['open_bidding'] }}</p>
                            <p class="text-[11px] font-semibold text-blue-200 mt-1">Open Bidding</p>
                        </div>
                        <div class="bg-white/10 backdrop-blur-xs rounded-xl px-4 py-3 border border-white/10">
                            <p class="text-2xl font-black text-emerald-300 leading-none">{{ $stats['on_going'] }}</p>
                            <p class="text-[11px] font-semibold text-blue-200 mt-1">Sedang Berjalan</p>
                        </div>
                        <div class="bg-white/10 backdrop-blur-xs rounded-xl px-4 py-3 border border-white/10">
                            <p class="text-2xl font-black text-white leading-none">{{ $stats['total_users'] }}</p>
                            <p class="text-[11px] font-semibold text-blue-200 mt-1">Pengguna Aktif</p>
                        </div>
                    </div>
                </div>

                <!-- Right Visual: Sliding Image Container -->
                @php
                    $slideMeta = [
                        'slide-1' => [
                            'badge' => '01 &bull; Open Bidding',
                            'title' => 'Tender Terbuka &amp; Proposal Charter',
                        ],
                        'slide-2' => [
                            'badge' => '02 &bull; Eksekusi WBS',
                            'title' => 'Kanban Tugas &amp; Progres Real-time',
                        ],
                        'slide-3' => [
                            'badge' => '03 &bull; Serah Terima',
                            'title' => 'Pengajuan &amp; Pengesahan BAST Final',
                        ],
                    ];
                    $landingDir = public_path('images/landing');
                    $allowedExt = ['png', 'jpg', 'jpeg', 'webp', 'svg'];
                    $slideFiles = [];
                    if (is_dir($landingDir)) {
                        foreach (scandir($landingDir) as $entry) {
                            if ($entry === '.' || $entry === '..') {
                                continue;
                            }
                            $ext = strtolower(pathinfo($entry, PATHINFO_EXTENSION));
                            if (in_array($ext, $allowedExt, true) && is_file($landingDir . DIRECTORY_SEPARATOR . $entry)) {
                                $slideFiles[] = $entry;
                            }
                        }
                        sort($slideFiles, SORT_NATURAL | SORT_FLAG_CASE);
                    }
                    $heroSlides = collect($slideFiles)->map(function ($filename, $index) use ($slideMeta) {
                        $stem = pathinfo($filename, PATHINFO_FILENAME);
                        $meta = $slideMeta[$stem] ?? [
                            'badge' => 'Pratinjau #' . ($index + 1),
                            'title' => e(\Illuminate\Support\Str::headline(str_replace(['-', '_'], ' ', $stem))),
                        ];
                        return [
                            'src' => asset('images/landing/' . $filename),
                            'alt' => strip_tags(html_entity_decode($meta['title'])),
                            'badge' => $meta['badge'],
                            'title' => $meta['title'],
                        ];
                    })->values();
                @endphp
                <div class="lg:col-span-5">
                    <div id="hero-carousel" class="relative rounded-2xl border border-white/20 shadow-2xl shadow-black/35 overflow-hidden bg-primary-dark group select-none" tabindex="0" aria-roledescription="carousel" aria-label="Galeri Pratinjau Sistem DISVA">
                        <!-- Aspect Container & Sliding Track -->
                        <div class="relative aspect-[4/3] w-full overflow-hidden">
                            <div id="hero-carousel-track" class="flex h-full w-full transition-transform duration-500 ease-out will-change-transform">
                                @forelse ($heroSlides as $slide)
                                    <div class="relative w-full h-full shrink-0">
                                        <img
                                            src="{{ $slide['src'] }}"
                                            alt="{{ $slide['alt'] }}"
                                            class="w-full h-full object-cover object-center"
                                            loading="{{ $loop->first ? 'eager' : 'lazy' }}"
                                        >
                                        <!-- Bottom Gradient & Caption Overlay -->
                                        <div class="absolute inset-x-0 bottom-0 h-28 bg-gradient-to-t from-slate-950/85 via-slate-950/40 to-transparent pointer-events-none"></div>
                                        <div class="absolute inset-x-0 bottom-0 p-4 sm:p-5 flex items-end justify-between gap-3">
                                            <div>
                                                <span class="inline-block px-2.5 py-0.5 rounded-md bg-brand-orange text-white text-[10px] font-extrabold uppercase tracking-wider shadow-xs">
                                                    {!! $slide['badge'] !!}
                                                </span>
                                                <p class="text-sm sm:text-base font-extrabold text-white mt-1.5 drop-shadow-xs">
                                                    {!! $slide['title'] !!}
                                                </p>
                                            </div>
                                        </div>
                                    </div>
                                @empty
                                    <div class="w-full h-full shrink-0 flex flex-col items-center justify-center p-8 text-center bg-primary-dark text-blue-100">
                                        <svg class="w-12 h-12 text-blue-300/60 mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                                        <p class="text-sm font-bold text-white">Pratinjau Sistem DISVA</p>
                                        <p class="text-xs text-blue-200/80 mt-1">Tambahkan gambar ke <code class="px-1.5 py-0.5 rounded bg-white/10">public/images/landing</code></p>
                                    </div>
                                @endforelse
                            </div>

                            @if ($heroSlides->count() > 1)
                                <!-- Previous / Next Controls -->
                                <button type="button" id="hero-carousel-prev" aria-label="Gambar sebelumnya" class="absolute left-3 top-1/2 -translate-y-1/2 w-9 h-9 rounded-full bg-slate-950/45 hover:bg-brand-orange text-white border border-white/20 backdrop-blur-xs flex items-center justify-center opacity-85 sm:opacity-0 sm:group-hover:opacity-100 transition cursor-pointer">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15 19l-7-7 7-7"/></svg>
                                </button>
                                <button type="button" id="hero-carousel-next" aria-label="Gambar berikutnya" class="absolute right-3 top-1/2 -translate-y-1/2 w-9 h-9 rounded-full bg-slate-950/45 hover:bg-brand-orange text-white border border-white/20 backdrop-blur-xs flex items-center justify-center opacity-85 sm:opacity-0 sm:group-hover:opacity-100 transition cursor-pointer">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7"/></svg>
                                </button>

                                <!-- Slide Counter Pill (Top Right) -->
                                <div class="absolute top-3.5 right-3.5 px-2.5 py-1 rounded-full bg-slate-950/50 border border-white/15 backdrop-blur-xs text-[11px] font-bold text-white">
                                    <span id="hero-carousel-counter">1</span> / {{ $heroSlides->count() }}
                                </div>
                            @endif
                        </div>

                        @if ($heroSlides->count() > 1)
                            <!-- Bottom Dot Indicators Bar -->
                            <div class="px-4 py-2.5 bg-primary-dark/90 border-t border-white/10 flex items-center justify-between gap-3">
                                <div id="hero-carousel-dots" class="flex items-center gap-1.5">
                                    @foreach ($heroSlides as $idx => $slide)
                                        <button
                                            type="button"
                                            data-slide-to="{{ $idx }}"
                                            aria-label="Lihat slide {{ $idx + 1 }}"
                                            class="hero-carousel-dot h-2 rounded-full transition-all duration-300 cursor-pointer {{ $idx === 0 ? 'w-6 bg-brand-orange' : 'w-2 bg-white/35 hover:bg-white/60' }}"
                                        ></button>
                                    @endforeach
                                </div>
                                <span class="text-[11px] font-medium text-blue-200/80">Geser atau klik untuk pratinjau</span>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- ALUR KERJA END-TO-END -->
    <section id="alur-kerja" class="py-16 md:py-20">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 mb-12">
                <div class="max-w-2xl">
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-md bg-blue-50 text-accent text-xs font-extrabold uppercase tracking-wider mb-3 border border-blue-200/70">
                        Alur Sistem Terintegrasi
                    </span>
                    <h2 class="text-2xl sm:text-3xl font-black text-logo-blue tracking-tight">
                        4 Tahapan Terstruktur dari Bidding hingga BAST
                    </h2>
                    <p class="text-sm text-slate-600 mt-2 leading-relaxed">
                        Tata kelola proyek TEFA yang transparan dan terstandar sehingga dosen pembimbing/mitra (PO), Project Manager, dan anggota tim bekerja secara akuntabel.
                    </p>
                </div>
                <span class="text-xs font-bold text-slate-400 uppercase tracking-wider hidden md:block">End-to-End Governance</span>
            </div>

            <div class="relative grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-5">
                <!-- Step 1 -->
                <div class="bg-surface rounded-2xl border border-slate-200/80 p-6 shadow-xs hover:shadow-md hover:border-accent/40 transition flex flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between mb-5">
                            <span class="w-10 h-10 rounded-xl bg-brand-orange-light border border-brand-orange/30 text-brand-orange font-black text-sm flex items-center justify-center">01</span>
                            <span class="px-2.5 py-0.5 rounded-full bg-slate-100 text-[10px] font-bold uppercase tracking-wider text-slate-500">Open Bidding</span>
                        </div>
                        <h3 class="text-base font-extrabold text-logo-blue mb-2">Pengajuan Proposal &amp; Charter</h3>
                        <p class="text-xs text-slate-600 leading-relaxed">
                            PO mempublikasikan kebutuhan &amp; target selesai. User mengajukan proposal berisi anggaran, durasi, jumlah tim, draf Charter, serta rancangan milestone awal.
                        </p>
                    </div>
                    <div class="mt-5 pt-4 border-t border-slate-100 flex items-center justify-between text-[11px] font-bold text-accent">
                        <span>User &rarr; Calon PM</span>
                        <svg class="w-4 h-4 opacity-70" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                    </div>
                </div>

                <!-- Step 2 -->
                <div class="bg-surface rounded-2xl border border-slate-200/80 p-6 shadow-xs hover:shadow-md hover:border-accent/40 transition flex flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between mb-5">
                            <span class="w-10 h-10 rounded-xl bg-blue-50 border border-blue-200 text-accent font-black text-sm flex items-center justify-center">02</span>
                            <span class="px-2.5 py-0.5 rounded-full bg-slate-100 text-[10px] font-bold uppercase tracking-wider text-slate-500">Penetapan Tim</span>
                        </div>
                        <h3 class="text-base font-extrabold text-logo-blue mb-2">Penunjukan PM &amp; Rekrutmen</h3>
                        <p class="text-xs text-slate-600 leading-relaxed">
                            PO menetapkan PM terpilih—proyek otomatis berstatus <em>On Going</em>. PM merekrut user yang sedang <em>available</em> melalui undangan kontrak kerja resmi.
                        </p>
                    </div>
                    <div class="mt-5 pt-4 border-t border-slate-100 flex items-center justify-between text-[11px] font-bold text-accent">
                        <span>PM Rekrut Anggota Available</span>
                        <svg class="w-4 h-4 opacity-70" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                    </div>
                </div>

                <!-- Step 3 -->
                <div class="bg-surface rounded-2xl border border-slate-200/80 p-6 shadow-xs hover:shadow-md hover:border-accent/40 transition flex flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between mb-5">
                            <span class="w-10 h-10 rounded-xl bg-primary/10 border border-primary/20 text-primary font-black text-sm flex items-center justify-center">03</span>
                            <span class="px-2.5 py-0.5 rounded-full bg-slate-100 text-[10px] font-bold uppercase tracking-wider text-slate-500">Eksekusi Kanban</span>
                        </div>
                        <h3 class="text-base font-extrabold text-logo-blue mb-2">Milestone, Task &amp; Bukti Progres</h3>
                        <p class="text-xs text-slate-600 leading-relaxed">
                            PM membagi task dan target waktu pada papan Kanban. Anggota tim memperbarui progres pengerjaan secara berkala lengkap dengan bukti dokumen atau tangkapan layar.
                        </p>
                    </div>
                    <div class="mt-5 pt-4 border-t border-slate-100 flex items-center justify-between text-[11px] font-bold text-accent">
                        <span>To Do &rarr; In Progress &rarr; Done</span>
                        <svg class="w-4 h-4 opacity-70" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/></svg>
                    </div>
                </div>

                <!-- Step 4 -->
                <div class="bg-surface rounded-2xl border border-slate-200/80 p-6 shadow-xs hover:shadow-md hover:border-emerald-300 transition flex flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between mb-5">
                            <span class="w-10 h-10 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-700 font-black text-sm flex items-center justify-center">04</span>
                            <span class="px-2.5 py-0.5 rounded-full bg-slate-100 text-[10px] font-bold uppercase tracking-wider text-slate-500">Closing 100%</span>
                        </div>
                        <h3 class="text-base font-extrabold text-logo-blue mb-2">Pengajuan &amp; Pengesahan BAST</h3>
                        <p class="text-xs text-slate-600 leading-relaxed">
                            Pengajuan BAST terbuka saat task mencapai 100%. Setelah PO menyahkan BAST, proyek selesai menjadi arsip resmi dan peran seluruh tim kembali siap untuk tender berikutnya.
                        </p>
                    </div>
                    <div class="mt-5 pt-4 border-t border-slate-100 flex items-center justify-between text-[11px] font-bold text-emerald-700">
                        <span>Proyek Selesai &amp; Arsip Terjaga</span>
                        <svg class="w-4 h-4 opacity-80" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- PROYEK OPEN BIDDING AKTIF (LIVE DATABASE) -->
    <section id="proyek-terbuka" class="py-16 md:py-20 bg-surface border-y border-slate-200/80">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 mb-10">
                <div>
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-md bg-brand-orange-light text-brand-orange text-xs font-extrabold uppercase tracking-wider mb-3 border border-brand-orange/30">
                        <span class="w-1.5 h-1.5 rounded-full bg-brand-orange animate-pulse"></span>
                        Tender Proyek Tersedia
                    </span>
                    <h2 class="text-2xl sm:text-3xl font-black text-logo-blue tracking-tight">
                        Proyek Open Bidding Terbaru
                    </h2>
                    <p class="text-sm text-slate-600 mt-1.5 max-w-2xl">
                        Ringkasan proyek yang sedang dibuka oleh Project Owner. Masuk ke sistem untuk meninjau spesifikasi lengkap atau mengajukan proposal tim Anda.
                    </p>
                </div>

                <a href="{{ Auth::check() ? route('projects.index', ['status' => 'open_bidding']) : route('login') }}"
                   class="px-4 py-2.5 rounded-lg bg-page hover:bg-slate-200/80 border border-slate-200 text-logo-blue font-bold text-xs transition inline-flex items-center gap-2 shrink-0 self-start md:self-auto">
                    <span>Lihat Semua Proyek</span>
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7"/></svg>
                </a>
            </div>

            @if($openProjects->count() > 0)
                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                    @foreach($openProjects as $project)
                        <div class="bg-page rounded-2xl border border-slate-200/90 overflow-hidden flex flex-col justify-between hover:border-accent/50 hover:shadow-md transition group">
                            <div class="h-1 bg-gradient-to-r from-primary via-accent to-brand-orange"></div>
                            <div class="p-6 flex-1 flex flex-col justify-between">
                                <div>
                                    <div class="flex items-center justify-between gap-2 mb-3.5">
                                        <span class="px-2.5 py-1 rounded-md bg-blue-100 text-accent text-[11px] font-extrabold uppercase tracking-wider">
                                            Open Bidding
                                        </span>
                                        @if($project->bidding_deadline)
                                            @php $bidDays = now()->startOfDay()->diffInDays($project->bidding_deadline->startOfDay(), false); @endphp
                                            <span class="text-[11px] font-bold {{ $bidDays >= 0 && $bidDays <= 3 ? 'text-rose-600' : 'text-slate-500' }}">
                                                Tutup: {{ $project->bidding_deadline->format('d M Y') }}
                                            </span>
                                        @endif
                                    </div>

                                    <h3 class="text-base font-extrabold text-logo-blue leading-snug mb-2 group-hover:text-accent transition">
                                        {{ $project->title }}
                                    </h3>
                                    <p class="text-xs text-slate-600 leading-relaxed line-clamp-3 mb-5">
                                        {{ $project->description }}
                                    </p>
                                </div>

                                <div class="pt-4 border-t border-slate-200/80 space-y-3">
                                    <div class="flex items-center justify-between text-[11px] text-slate-500">
                                        <span>PO: <strong class="text-text-main">{{ $project->po?->name ?? 'Dosen / Mitra' }}</strong></span>
                                        @if($project->target_end_date)
                                            <span>Target: <strong class="text-text-main">{{ $project->target_end_date->format('d M Y') }}</strong></span>
                                        @endif
                                    </div>

                                    <a href="{{ Auth::check() ? route('projects.show', $project) : route('login') }}"
                                       class="w-full py-2.5 px-4 rounded-xl bg-accent hover:bg-accent-hover active:scale-[0.98] text-white font-bold text-xs transition flex items-center justify-center gap-2 shadow-xs">
                                        <span>
                                            @if(!Auth::check())
                                                Masuk untuk Mengajukan Bid
                                            @elseif(Auth::user()->canSubmitBidding($project))
                                                Lihat Detail &amp; Ajukan Bid
                                            @else
                                                Lihat Detail Proyek
                                            @endif
                                        </span>
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7"/></svg>
                                    </a>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="bg-page rounded-2xl border border-dashed border-slate-300 p-10 text-center">
                    <div class="w-12 h-12 rounded-xl bg-blue-50 text-accent mx-auto flex items-center justify-center mb-3 border border-blue-100">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
                    </div>
                    <h3 class="text-base font-extrabold text-logo-blue">Belum Ada Proyek Open Bidding Saat Ini</h3>
                    <p class="text-xs text-slate-500 mt-1 max-w-md mx-auto">
                        Project Owner belum membuka penawaran proyek baru. Anda tetap dapat masuk ke sistem untuk memantau proyek berjalan atau meninjau portofolio arsip.
                    </p>
                    <div class="mt-4">
                        <a href="{{ Auth::check() ? route('dashboard') : route('login') }}" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-lg bg-accent hover:bg-accent-hover text-white font-bold text-xs transition">
                            <span>{{ Auth::check() ? 'Buka Dashboard' : 'Masuk ke Sistem' }}</span>
                            <span>&rarr;</span>
                        </a>
                    </div>
                </div>
            @endif
        </div>
    </section>

    <!-- PERAN DINAMIS (INTERACTIVE ROLE SWITCHER) & FITUR UNGGULAN -->
    <section id="peran-dinamis" class="py-16 md:py-20">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-14">
            <!-- Header + Interactive Role Card -->
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
                <div class="lg:col-span-5 space-y-4">
                    <span class="inline-block px-3 py-1 rounded-md bg-emerald-50 text-emerald-700 text-xs font-extrabold uppercase tracking-wider border border-emerald-200/70">
                        Arsitektur Peran Dinamis
                    </span>
                    <h2 class="text-2xl sm:text-3xl font-black text-logo-blue tracking-tight">
                        Satu Akun User, Peran Menyesuaikan Proyek Aktif
                    </h2>
                    <p class="text-sm text-slate-600 leading-relaxed">
                        Tidak ada peran kaku bagi mahasiswa. Sistem otomatis menaikkan peran saat Anda memenangkan tender atau menerima kontrak tim, lalu mengembalikannya ke <strong>User</strong> setelah BAST disahkan.
                    </p>

                    <!-- Role Selector Pills -->
                    <div class="grid grid-cols-2 gap-2.5 pt-2" role="tablist" aria-label="Pilih Peran Sistem">
                        <button type="button" onclick="selectRoleTab('user')" id="role-btn-user"
                            class="role-tab-btn px-3.5 py-2.5 rounded-xl border text-left text-xs font-bold transition bg-primary text-white border-primary shadow-xs">
                            <span class="block text-[10px] opacity-80 uppercase">Tahap Awal</span>
                            <span>User / Mahasiswa</span>
                        </button>
                        <button type="button" onclick="selectRoleTab('pm')" id="role-btn-pm"
                            class="role-tab-btn px-3.5 py-2.5 rounded-xl border text-left text-xs font-bold transition bg-surface text-logo-blue border-slate-200 hover:border-accent/50">
                            <span class="block text-[10px] text-slate-400 uppercase">Pemenang Bid</span>
                            <span>Project Manager</span>
                        </button>
                        <button type="button" onclick="selectRoleTab('tim')" id="role-btn-tim"
                            class="role-tab-btn px-3.5 py-2.5 rounded-xl border text-left text-xs font-bold transition bg-surface text-logo-blue border-slate-200 hover:border-accent/50">
                            <span class="block text-[10px] text-slate-400 uppercase">Kontrak Aktif</span>
                            <span>Anggota Tim</span>
                        </button>
                        <button type="button" onclick="selectRoleTab('po')" id="role-btn-po"
                            class="role-tab-btn px-3.5 py-2.5 rounded-xl border text-left text-xs font-bold transition bg-surface text-logo-blue border-slate-200 hover:border-accent/50">
                            <span class="block text-[10px] text-slate-400 uppercase">Pemilik Proyek</span>
                            <span>Project Owner</span>
                        </button>
                    </div>
                </div>

                <!-- Dynamic Role Detail Panel -->
                <div class="lg:col-span-7 bg-surface rounded-2xl border border-slate-200/80 p-6 sm:p-8 shadow-xs">
                    <div id="role-panel-user" class="role-panel space-y-4">
                        <div class="flex items-center gap-3">
                            <span class="w-11 h-11 rounded-xl bg-brand-orange-light text-brand-orange font-black text-sm flex items-center justify-center border border-brand-orange/30">USR</span>
                            <div>
                                <h3 class="text-lg font-extrabold text-logo-blue">User (Calon PM / Kandidat Tim)</h3>
                                <p class="text-xs text-slate-500">Status akun awal atau setelah proyek sebelumnya selesai</p>
                            </div>
                        </div>
                        <p class="text-sm text-slate-600 leading-relaxed">
                            Dapat menelusuri seluruh proyek <strong>Open Bidding</strong>, mengajukan proposal lengkap (anggaran, durasi, berkas Charter, dan rancangan milestone), serta menerima undangan kontrak tim dari Project Manager.
                        </p>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-2 text-xs">
                            <div class="p-3 rounded-xl bg-page border border-slate-200/70 font-semibold text-text-main">Ajukan proposal bidding proyek</div>
                            <div class="p-3 rounded-xl bg-page border border-slate-200/70 font-semibold text-text-main">Tinjau &amp; setujui kontrak kerja tim</div>
                        </div>
                    </div>

                    <div id="role-panel-pm" class="role-panel hidden space-y-4">
                        <div class="flex items-center gap-3">
                            <span class="w-11 h-11 rounded-xl bg-emerald-50 text-emerald-700 font-black text-sm flex items-center justify-center border border-emerald-200">PM</span>
                            <div>
                                <h3 class="text-lg font-extrabold text-logo-blue">Project Manager</h3>
                                <p class="text-xs text-slate-500">Otomatis aktif ketika proposal Anda dipilih sebagai pemenang oleh PO</p>
                            </div>
                        </div>
                        <p class="text-sm text-slate-600 leading-relaxed">
                            Memimpin jalannya proyek aktif: merekrut user yang sedang <em>available</em> melalui kontrak digital, menyusun baseline jadwal dan task Kanban, mengajukan Change Request, hingga menyerahkan BAST saat progres mencapai 100%.
                        </p>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-2 text-xs">
                            <div class="p-3 rounded-xl bg-page border border-slate-200/70 font-semibold text-text-main">Rekrut anggota tim &amp; bagi task Kanban</div>
                            <div class="p-3 rounded-xl bg-page border border-slate-200/70 font-semibold text-text-main">Ajukan BAST saat progres 100%</div>
                        </div>
                    </div>

                    <div id="role-panel-tim" class="role-panel hidden space-y-4">
                        <div class="flex items-center gap-3">
                            <span class="w-11 h-11 rounded-xl bg-blue-50 text-accent font-black text-sm flex items-center justify-center border border-blue-200">TIM</span>
                            <div>
                                <h3 class="text-lg font-extrabold text-logo-blue">Anggota Tim Pengembang</h3>
                                <p class="text-xs text-slate-500">Otomatis aktif setelah menyetujui undangan &amp; kontrak kerja PM</p>
                            </div>
                        </div>
                        <p class="text-sm text-slate-600 leading-relaxed">
                            Fokus mengeksekusi task yang ditugaskan di papan Kanban, memperbarui persentase progres beserta bukti lampiran gambar/dokumen, berdiskusi lintas tim, serta memantau tender terbuka tanpa konflik jadwal proyek aktif.
                        </p>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-2 text-xs">
                            <div class="p-3 rounded-xl bg-page border border-slate-200/70 font-semibold text-text-main">Update status &amp; bukti progres task</div>
                            <div class="p-3 rounded-xl bg-page border border-slate-200/70 font-semibold text-text-main">Ajukan permohonan perubahan jadwal</div>
                        </div>
                    </div>

                    <div id="role-panel-po" class="role-panel hidden space-y-4">
                        <div class="flex items-center gap-3">
                            <span class="w-11 h-11 rounded-xl bg-primary/10 text-primary font-black text-sm flex items-center justify-center border border-primary/20">PO</span>
                            <div>
                                <h3 class="text-lg font-extrabold text-logo-blue">Project Owner (Dosen / Mitra)</h3>
                                <p class="text-xs text-slate-500">Pemilik proyek dan pengambil keputusan akhir tata kelola TEFA</p>
                            </div>
                        </div>
                        <p class="text-sm text-slate-600 leading-relaxed">
                            Membuat spesifikasi kebutuhan proyek dan tenggat bidding, membandingkan penawaran pada Tender Evaluation Board, memantau progres papan Kanban secara real-time, menyetujui Change Request, hingga mengesahkan BAST akhir.
                        </p>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-2 text-xs">
                            <div class="p-3 rounded-xl bg-page border border-slate-200/70 font-semibold text-text-main">Evaluasi proposal &amp; pilih PM pemenang</div>
                            <div class="p-3 rounded-xl bg-page border border-slate-200/70 font-semibold text-text-main">Tinjau hasil akhir &amp; sahkan BAST</div>
                        </div>
                    </div>
                </div>
            </div>
            </div>
        </div>
    </section>

    <!-- FINAL CTA BANNER -->
    <section class="pb-16 md:pb-20">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="bg-gradient-to-r from-primary-dark via-primary to-logo-blue rounded-3xl p-8 md:p-12 text-white relative overflow-hidden shadow-xl">
                <div class="absolute -right-16 -bottom-16 w-72 h-72 bg-accent/30 rounded-full blur-3xl pointer-events-none"></div>
                <div class="relative z-10 flex flex-col lg:flex-row lg:items-center justify-between gap-6">
                    <div class="max-w-2xl">
                        <span class="inline-block px-3 py-1 rounded-md bg-white/10 text-blue-200 text-[11px] font-bold uppercase tracking-wider mb-3">
                            Siap Mengelola Proyek TEFA?
                        </span>
                        <h2 class="text-2xl sm:text-3xl font-black text-white leading-tight">
                            Mulai Pengajuan Bidding atau Kelola Proyek Aktif Anda di DISVA
                        </h2>
                        <p class="text-xs sm:text-sm text-blue-100/90 mt-2 leading-relaxed">
                            Daftar akun user untuk mengikuti tender terbuka sebagai calon Project Manager atau bergabung bersama tim pengembang proyek vokasi.
                        </p>
                    </div>

                    <div class="flex flex-wrap items-center gap-3 shrink-0">
                        @auth
                            <a href="{{ route('dashboard') }}" class="px-6 py-3 rounded-xl bg-brand-orange hover:bg-brand-orange-hover active:scale-[0.98] text-white font-extrabold text-sm shadow-md transition inline-flex items-center gap-2">
                                <span>Buka Dashboard Saya</span>
                                <span>&rarr;</span>
                            </a>
                        @else
                            <a href="{{ route('login') }}" class="px-6 py-3 rounded-xl bg-brand-orange hover:bg-brand-orange-hover active:scale-[0.98] text-white font-extrabold text-sm shadow-md transition inline-flex items-center gap-2">
                                <span>Masuk ke Sistem</span>
                                <span>&rarr;</span>
                            </a>
                            <a href="{{ route('register') }}" class="px-5 py-3 rounded-xl bg-white text-primary hover:bg-blue-50 font-extrabold text-sm transition">
                                Daftar Akun
                            </a>
                        @endauth
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- FOOTER -->
    <footer class="bg-surface border-t border-slate-200/80 py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col sm:flex-row items-center justify-between gap-4 text-xs text-slate-500">
            <div class="flex items-center gap-2.5">
                <x-disva-logo size="w-7 h-7" rounded="rounded-md" bg="bg-primary" text-size="text-xs font-black" padding="p-0.5" />
                <span><strong class="text-logo-blue">DISVA</strong> &mdash; Sistem Informasi Manajemen Proyek Digital Solution Vokasi Unesa</span>
            </div>
            <div class="flex items-center gap-5 font-semibold">
                <span>&copy; {{ date('Y') }} DISVA</span>
            </div>
        </div>
    </footer>

    <script>
        const mobileBtn = document.getElementById('mobile-menu-btn');
        const mobileMenu = document.getElementById('mobile-menu');
        if (mobileBtn && mobileMenu) {
            mobileBtn.addEventListener('click', () => {
                mobileMenu.classList.toggle('hidden');
            });
            document.querySelectorAll('.mobile-nav-link').forEach((link) => {
                link.addEventListener('click', () => mobileMenu.classList.add('hidden'));
            });
        }

        function selectRoleTab(role) {
            document.querySelectorAll('.role-panel').forEach((panel) => panel.classList.add('hidden'));
            document.getElementById('role-panel-' + role)?.classList.remove('hidden');

            document.querySelectorAll('.role-tab-btn').forEach((btn) => {
                btn.classList.remove('bg-primary', 'text-white', 'border-primary', 'shadow-xs');
                btn.classList.add('bg-surface', 'text-logo-blue', 'border-slate-200');
                const sub = btn.querySelector('span:first-child');
                if (sub) {
                    sub.classList.remove('opacity-80');
                    sub.classList.add('text-slate-400');
                }
            });

            const activeBtn = document.getElementById('role-btn-' + role);
            if (activeBtn) {
                activeBtn.classList.remove('bg-surface', 'text-logo-blue', 'border-slate-200');
                activeBtn.classList.add('bg-primary', 'text-white', 'border-primary', 'shadow-xs');
                const sub = activeBtn.querySelector('span:first-child');
                if (sub) {
                    sub.classList.remove('text-slate-400');
                    sub.classList.add('opacity-80');
                }
            }
        }

        (() => {
            const carousel = document.getElementById('hero-carousel');
            const track = document.getElementById('hero-carousel-track');
            if (!carousel || !track) return;

            const slidesCount = track.children.length;
            if (slidesCount <= 1) return;

            const prevBtn = document.getElementById('hero-carousel-prev');
            const nextBtn = document.getElementById('hero-carousel-next');
            const counterEl = document.getElementById('hero-carousel-counter');
            const dots = Array.from(document.querySelectorAll('.hero-carousel-dot'));

            let currentIndex = 0;
            let autoTimer = null;
            let touchStartX = null;

            const renderSlide = (index) => {
                currentIndex = (index + slidesCount) % slidesCount;
                track.style.transform = `translateX(-${currentIndex * 100}%)`;

                if (counterEl) {
                    counterEl.textContent = String(currentIndex + 1);
                }

                dots.forEach((dot, idx) => {
                    const active = idx === currentIndex;
                    dot.classList.toggle('w-6', active);
                    dot.classList.toggle('bg-brand-orange', active);
                    dot.classList.toggle('w-2', !active);
                    dot.classList.toggle('bg-white/35', !active);
                });
            };

            const startAuto = () => {
                stopAuto();
                autoTimer = window.setInterval(() => renderSlide(currentIndex + 1), 4500);
            };

            const stopAuto = () => {
                if (autoTimer !== null) {
                    window.clearInterval(autoTimer);
                    autoTimer = null;
                }
            };

            prevBtn?.addEventListener('click', () => {
                renderSlide(currentIndex - 1);
                startAuto();
            });

            nextBtn?.addEventListener('click', () => {
                renderSlide(currentIndex + 1);
                startAuto();
            });

            dots.forEach((dot) => {
                dot.addEventListener('click', () => {
                    const target = Number(dot.dataset.slideTo || 0);
                    renderSlide(target);
                    startAuto();
                });
            });

            carousel.addEventListener('keydown', (e) => {
                if (e.key === 'ArrowLeft') {
                    renderSlide(currentIndex - 1);
                    startAuto();
                } else if (e.key === 'ArrowRight') {
                    renderSlide(currentIndex + 1);
                    startAuto();
                }
            });

            carousel.addEventListener('touchstart', (e) => {
                touchStartX = e.changedTouches[0]?.clientX ?? null;
                stopAuto();
            }, { passive: true });

            carousel.addEventListener('touchend', (e) => {
                if (touchStartX === null) return;
                const touchEndX = e.changedTouches[0]?.clientX ?? touchStartX;
                const diff = touchStartX - touchEndX;
                if (Math.abs(diff) > 40) {
                    renderSlide(diff > 0 ? currentIndex + 1 : currentIndex - 1);
                }
                touchStartX = null;
                startAuto();
            }, { passive: true });

            carousel.addEventListener('mouseenter', stopAuto);
            carousel.addEventListener('mouseleave', startAuto);

            startAuto();
        })();
    </script>
</body>
</html>
