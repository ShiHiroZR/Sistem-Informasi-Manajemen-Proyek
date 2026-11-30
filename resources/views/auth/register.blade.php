<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Akun User - DISVA SIM Manajemen Proyek</title>

    <!-- Google Fonts: Barlow -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Barlow:ital,wght@0,300;0,400;0,500;0,600;0,700;1,400&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-page min-h-screen flex items-center justify-center p-4 md:p-8 text-text-main font-sans">

    <div class="w-full max-w-5xl bg-surface rounded-2xl shadow-xl overflow-hidden border border-slate-200/80 flex flex-col md:flex-row">
        
        <!-- PANEL KIRI: INFO PLATFORM & PERAN DINAMIS -->
        <div class="md:w-5/12 bg-primary text-white p-8 md:p-10 flex flex-col justify-between relative overflow-hidden">
            <div class="absolute -top-16 -left-16 w-48 h-48 bg-white/5 rounded-full blur-2xl pointer-events-none"></div>
            <div class="absolute -bottom-20 -right-20 w-56 h-56 bg-accent/20 rounded-full blur-3xl pointer-events-none"></div>

            <div class="relative z-10">
                <div class="flex items-center gap-3 mb-6">
                    <x-disva-logo size="w-11 h-11" rounded="rounded-lg" bg="bg-accent" text-size="text-2xl shadow-md" />
                    <div>
                        <h1 class="text-2xl font-black tracking-wider text-white">DISVA</h1>
                        <p class="text-xs text-blue-200 font-medium">Digital Solution Vokasi Unesa</p>
                    </div>
                </div>

                <div class="space-y-3 mb-6">
                    <div class="inline-flex items-center gap-2 px-3 py-1 rounded-md bg-amber-400/20 text-amber-200 text-xs font-semibold border border-amber-300/30">
                        <span class="w-2 h-2 rounded-full bg-brand-orange animate-pulse"></span>
                        Peran User Dinamis
                    </div>
                    <h2 class="text-xl md:text-2xl font-extrabold text-white leading-tight">
                        Mulai dari User, Berkembang Menjadi PM atau Tim
                    </h2>
                    <p class="text-xs text-blue-100/90 leading-relaxed">
                        Akun yang baru didaftarkan otomatis berstatus <strong>User</strong>. Dari status ini, Anda dapat:
                    </p>
                </div>

                <div class="space-y-2.5 text-xs">
                    <div class="flex items-start gap-2.5 bg-white/10 p-2.5 rounded-lg border border-white/10">
                        <span class="text-base">📋</span>
                        <div>
                            <strong class="text-white">Mengajukan Diri Jadi PM</strong>
                            <p class="text-[11px] text-blue-100/80">Kirimkan berkas proposal pada proyek Open Bidding. Jika diterima oleh PO, peran Anda otomatis naik jadi Project Manager.</p>
                        </div>
                    </div>

                    <div class="flex items-start gap-2.5 bg-white/10 p-2.5 rounded-lg border border-white/10">
                        <span class="text-base">🤝</span>
                        <div>
                            <strong class="text-white">Bergabung ke Tim Pengembang</strong>
                            <p class="text-[11px] text-blue-100/80">Terima undangan dan kontrak kerja dari PM untuk menjadi Anggota Tim (Frontend, Backend, UI/UX, QA, dll).</p>
                        </div>
                    </div>

                    <div class="flex items-start gap-2.5 bg-white/10 p-2.5 rounded-lg border border-white/10">
                        <span class="text-base">🔄</span>
                        <div>
                            <strong class="text-white">Kembali Menjadi User</strong>
                            <p class="text-[11px] text-blue-100/80">Setelah proyek selesai (BAST resmi disetujui), peran Anda kembali menjadi User untuk siap mengikuti proyek berikutnya.</p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="relative z-10 mt-6 pt-4 border-t border-white/10 text-[11px] text-blue-200/80 text-center">
                Sudah memiliki akun? 
                <a href="{{ route('login') }}" class="font-bold text-white hover:underline">Masuk Sekarang &rarr;</a>
            </div>
        </div>

        <!-- PANEL KANAN: FORM PENDAFTARAN -->
        <div class="md:w-7/12 p-8 md:p-12 bg-surface flex flex-col justify-center">
            <div class="max-w-md mx-auto w-full">
                <div class="mb-6">
                    <a href="{{ route('landing') }}" class="inline-flex items-center gap-1.5 text-xs font-bold text-slate-500 hover:text-accent transition mb-3">
                        <span>&larr;</span>
                        <span>Kembali ke Beranda</span>
                    </a>
                    <h3 class="text-2xl font-extrabold text-logo-blue">Daftar Akun User</h3>
                    <p class="text-xs text-slate-500 mt-1">Lengkapi formulir di bawah ini untuk memulai simulasi alur proyek TEFA DISVA.</p>
                </div>

                @if ($errors->any())
                    <div class="mb-4 p-3 rounded-lg bg-rose-50 border border-rose-200 text-rose-800 text-xs space-y-1">
                        @foreach ($errors->all() as $error)
                            <p>• {{ $error }}</p>
                        @endforeach
                    </div>
                @endif

                <form method="POST" action="{{ route('register') }}" class="space-y-4">
                    @csrf
                    <div>
                        <label class="block text-xs font-semibold text-text-main mb-1.5">Nama Lengkap <span class="text-rose-500">*</span></label>
                        <input type="text" name="name" value="{{ old('name') }}" required autofocus
                            class="w-full px-3.5 py-2.5 rounded-md border border-slate-300 text-sm focus:border-accent focus:ring-2 focus:ring-accent/20 transition outline-none"
                            placeholder="Contoh: Dimas Aditya Pratama">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-text-main mb-1.5">Alamat Email Kampus / Pribadi <span class="text-rose-500">*</span></label>
                        <input type="email" name="email" value="{{ old('email') }}" required
                            class="w-full px-3.5 py-2.5 rounded-md border border-slate-300 text-sm focus:border-accent focus:ring-2 focus:ring-accent/20 transition outline-none"
                            placeholder="dimas@unesa.ac.id">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-text-main mb-1.5">Nomor WhatsApp / Telepon (Opsional)</label>
                        <input type="text" name="phone" value="{{ old('phone') }}"
                            class="w-full px-3.5 py-2.5 rounded-md border border-slate-300 text-sm focus:border-accent focus:ring-2 focus:ring-accent/20 transition outline-none"
                            placeholder="081234567890">
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-text-main mb-1.5">Kata Sandi <span class="text-rose-500">*</span></label>
                            <input type="password" name="password" required
                                class="w-full px-3.5 py-2.5 rounded-md border border-slate-300 text-sm focus:border-accent focus:ring-2 focus:ring-accent/20 transition outline-none"
                                placeholder="Min. 6 karakter">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-text-main mb-1.5">Ulangi Kata Sandi <span class="text-rose-500">*</span></label>
                            <input type="password" name="password_confirmation" required
                                class="w-full px-3.5 py-2.5 rounded-md border border-slate-300 text-sm focus:border-accent focus:ring-2 focus:ring-accent/20 transition outline-none"
                                placeholder="Konfirmasi sandi">
                        </div>
                    </div>

                    <div class="p-3 bg-amber-50 rounded-lg border border-amber-200 text-amber-800 text-[11px] leading-relaxed">
                        Peran akun otomatis diset sebagai: <strong>User</strong>. Peran Anda akan naik secara dinamis saat menjadi pemenang bidding PM atau menerima kontrak tim.
                    </div>

                    <button type="submit"
                        class="w-full py-2.5 px-4 rounded-md bg-accent hover:bg-accent-hover text-white font-bold text-sm shadow-sm transition flex items-center justify-center gap-2">
                        <span>Daftarkan Akun & Masuk</span>
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                    </button>
                </form>

                <div class="mt-6 pt-4 border-t border-slate-100 flex items-center justify-between text-[11px] text-slate-400">
                    <span>Sudah punya akun? <a href="{{ route('login') }}" class="font-bold text-accent hover:underline">Masuk ke Sistem</a></span>
                    <span>DISVA TEFA Prototype</span>
                </div>
            </div>
        </div>

    </div>

</body>
</html>
