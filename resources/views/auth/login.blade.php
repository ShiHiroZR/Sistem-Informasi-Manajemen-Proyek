<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - DISVA SIM Manajemen Proyek</title>

    <!-- Google Fonts: Barlow -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Barlow:ital,wght@0,300;0,400;0,500;0,600;0,700;1,400&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-page min-h-screen flex items-center justify-center p-4 md:p-8 text-text-main font-sans">

    <div class="w-full max-w-5xl bg-surface rounded-2xl shadow-xl overflow-hidden border border-slate-200/80 flex flex-col md:flex-row">
        
        <!-- PANEL KIRI: BACKGROUND PRIMARY DENGAN NAMA "DISVA" -->
        <div class="md:w-5/12 bg-primary text-white p-8 md:p-10 flex flex-col justify-between relative overflow-hidden">
            <!-- Decorative circle highlight -->
            <div class="absolute -top-16 -left-16 w-48 h-48 bg-white/5 rounded-full blur-2xl pointer-events-none"></div>
            <div class="absolute -bottom-20 -right-20 w-56 h-56 bg-accent/20 rounded-full blur-3xl pointer-events-none"></div>

            <div class="relative z-10">
                <!-- DISVA Logo Container -->
                <div class="flex items-center gap-3 mb-6">
                    <x-disva-logo size="w-11 h-11" rounded="rounded-lg" bg="bg-accent" text-size="text-2xl shadow-md" />
                    <div>
                        <h1 class="text-2xl font-black tracking-wider text-white">DISVA</h1>
                        <p class="text-xs text-blue-200 font-medium">Digital Soulution Vokasi Unesa</p>
                    </div>
                </div>

                <div class="space-y-3 mb-6">
                    <div class="inline-flex items-center gap-2 px-3 py-1 rounded-md bg-white/10 text-white text-xs font-semibold border border-white/15">
                        <span class="w-2 h-2 rounded-full bg-brand-orange animate-pulse"></span>
                        SIM Manajemen Proyek TEFA
                    </div>
                    <h2 class="text-xl md:text-2xl font-extrabold text-white leading-tight">
                        Platform Kolaborasi Proyek & Portofolio Industri
                    </h2>
                    <p class="text-xs text-blue-100/90 leading-relaxed">
                        Sistem informasi end-to-end terintegrasi untuk mata kuliah Manajemen Proyek & Teaching Factory: mulai dari tender terbuka, penyusunan jadwal WBS, kontrak kerja, hingga serah terima BAST resmi.
                    </p>
                </div>
            </div>

            <div class="relative z-10 mt-6 pt-4 border-t border-white/10 text-[11px] text-blue-200/70 text-center">
                &copy; {{ date('Y') }} DISVA &bull; SIM Manajemen Proyek TEFA
            </div>
        </div>

        <!-- PANEL KANAN: FORM LOGIN MANUAL -->
        <div class="md:w-7/12 p-8 md:p-12 bg-surface flex flex-col justify-center">
            <div class="max-w-md mx-auto w-full">
                <div class="mb-6">
                    <a href="{{ route('landing') }}" class="inline-flex items-center gap-1.5 text-xs font-bold text-slate-500 hover:text-accent transition mb-3">
                        <span>&larr;</span>
                        <span>Kembali ke Beranda</span>
                    </a>
                    <h3 class="text-2xl font-extrabold text-logo-blue">Masuk ke Sistem</h3>
                    <p class="text-xs text-slate-500 mt-1">Masukkan kredensial akun terdaftar Anda untuk melanjutkan ke dashboard.</p>
                </div>

                @if(session('info'))
                    <div class="mb-4 p-3 rounded-lg bg-blue-50 border border-blue-200 text-blue-800 text-xs">
                        {{ session('info') }}
                    </div>
                @endif

                @if(session('error'))
                    <div class="mb-4 p-3 rounded-lg bg-rose-50 border border-rose-200 text-rose-800 text-xs">
                        {{ session('error') }}
                    </div>
                @endif

                <form method="POST" action="{{ route('login') }}" class="space-y-4">
                    @csrf
                    <div>
                        <label class="block text-xs font-semibold text-text-main mb-1.5">Alamat Email</label>
                        <input type="email" name="email" value="{{ old('email') }}" required autofocus
                            class="w-full px-3.5 py-2.5 rounded-md border border-slate-300 text-sm focus:border-accent focus:ring-2 focus:ring-accent/20 transition outline-none"
                            placeholder="nama@unesa.ac.id">
                        @error('email')
                            <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-text-main mb-1.5">Kata Sandi</label>
                        <input type="password" name="password" required
                            class="w-full px-3.5 py-2.5 rounded-md border border-slate-300 text-sm focus:border-accent focus:ring-2 focus:ring-accent/20 transition outline-none"
                            placeholder="••••••••">
                    </div>

                    <div class="flex items-center justify-between text-xs">
                        <label class="flex items-center gap-2 cursor-pointer text-slate-600">
                            <input type="checkbox" name="remember" class="rounded border-slate-300 text-accent focus:ring-accent">
                            <span>Ingat saya di perangkat ini</span>
                        </label>
                    </div>

                    <button type="submit"
                        class="w-full py-2.5 px-4 rounded-md bg-accent hover:bg-accent-hover text-white font-bold text-sm shadow-sm transition flex items-center justify-center gap-2">
                        <span>Masuk Sekarang</span>
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                    </button>

                    <div class="pt-2 text-center">
                        <p class="text-xs text-slate-500">
                            Belum memiliki akun?
                            <a href="{{ route('register') }}" class="font-bold text-accent hover:underline">
                                Daftar Akun Baru &rarr;
                            </a>
                        </p>
                    </div>
                </form>

                <div class="mt-8 pt-6 border-t border-slate-100 flex items-center justify-between text-[11px] text-slate-400">
                    <span>Sistem Informasi Manajemen Proyek</span>
                    <span>Versi Prototype 1.0</span>
                </div>
            </div>
        </div>

    </div>

</body>
</html>
