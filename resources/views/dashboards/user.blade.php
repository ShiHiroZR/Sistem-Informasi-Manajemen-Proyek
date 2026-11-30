@extends('layouts.app')

@section('page_title', 'Dashboard User - DISVA SIM Manajemen Proyek')

@section('content')
<div class="space-y-8">
    <!-- HERO BANNER USER -->
    <div class="bg-primary p-6 md:p-8 rounded-2xl text-white shadow-xs relative overflow-hidden">
        <div class="absolute -right-12 -top-12 w-64 h-64 bg-accent/20 rounded-full blur-3xl pointer-events-none"></div>
        <div class="relative z-10 flex flex-col md:flex-row md:items-center justify-between gap-6">
            <div>
                <div class="inline-flex items-center gap-2 px-3 py-1 rounded-md bg-amber-400/20 text-amber-200 text-xs font-bold border border-amber-300/30 mb-3">
                    <span class="w-2 h-2 rounded-full bg-brand-orange animate-pulse"></span>
                    Peran Saat Ini: User
                </div>
                <h2 class="text-2xl font-black tracking-wide">Halo, {{ Auth::user()->name }}!</h2>
                <p class="text-xs text-blue-100/90 mt-1 max-w-2xl leading-relaxed">
                    Sistem Manajemen Proyek TEFA DISVA menerapkan peran dinamis berbasis siklus proyek. Anda dapat mengajukan proposal pada proyek terbuka untuk menjadi <strong>Project Manager</strong>, atau menerima undangan dari PM untuk bergabung sebagai <strong>Anggota Tim Pengembang</strong>.
                </p>
            </div>
            <div class="flex items-center gap-3 shrink-0">
                <a href="{{ route('projects.index', ['status' => 'open_bidding']) }}" class="px-5 py-2.5 rounded-lg bg-accent hover:bg-accent-hover text-white font-bold text-xs shadow-sm transition flex items-center gap-2">
                    <span>Lihat Proyek Bidding</span>
                    <span>&rarr;</span>
                </a>
            </div>
        </div>

        <!-- ALUR SIKLUS HIDUP PERAN DINAMIS -->
        <div class="mt-6 pt-6 border-t border-white/15 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 text-xs">
            <div class="bg-white/10 rounded-lg p-3 border border-white/10">
                <div class="flex items-center gap-2 font-bold text-white mb-1">
                    <span class="w-5 h-5 rounded-full bg-amber-500 text-white flex items-center justify-center text-[10px] font-black">1</span>
                    <span>User</span>
                </div>
                <p class="text-[11px] text-blue-100/80">Status awal saat mendaftar akun atau saat belum memegang proyek aktif.</p>
            </div>

            <div class="bg-white/10 rounded-lg p-3 border border-white/10">
                <div class="flex items-center gap-2 font-bold text-white mb-1">
                    <span class="w-5 h-5 rounded-full bg-emerald-500 text-white flex items-center justify-center text-[10px] font-black">2</span>
                    <span>Menjadi PM</span>
                </div>
                <p class="text-[11px] text-blue-100/80">Ajukan proposal pengerjaan. Jika dipilih oleh PO, peran Anda otomatis naik menjadi PM.</p>
            </div>

            <div class="bg-white/10 rounded-lg p-3 border border-white/10">
                <div class="flex items-center gap-2 font-bold text-white mb-1">
                    <span class="w-5 h-5 rounded-full bg-purple-500 text-white flex items-center justify-center text-[10px] font-black">3</span>
                    <span>Menjadi Tim</span>
                </div>
                <p class="text-[11px] text-blue-100/80">Diundang oleh PM dan menyetujui kontrak kerja -> peran otomatis naik jadi Anggota Tim.</p>
            </div>

            <div class="bg-white/10 rounded-lg p-3 border border-white/10">
                <div class="flex items-center gap-2 font-bold text-white mb-1">
                    <span class="w-5 h-5 rounded-full bg-blue-400 text-white flex items-center justify-center text-[10px] font-black">4</span>
                    <span>Proyek Selesai</span>
                </div>
                <p class="text-[11px] text-blue-100/80">Saat serah terima BAST disetujui, PM & seluruh tim kembali menjadi User.</p>
            </div>
        </div>
    </div>

    <!-- UNDANGAN PROYEK & KONTRAK KERJA MENUNGGU (JIKA ADA) -->
    @if($pendingInvites->count() > 0)
        <div class="bg-orange-50/80 border border-brand-orange/40 rounded-xl p-6 shadow-xs">
            <div class="flex items-center gap-2 mb-2">
                <span class="w-2.5 h-2.5 rounded-full bg-brand-orange animate-pulse"></span>
                <h3 class="font-black text-brand-orange text-base">Undangan Bergabung ke Tim Proyek ({{ $pendingInvites->count() }})</h3>
            </div>
            <p class="text-xs text-slate-700 mb-4">Project Manager telah mengundang Anda untuk bergabung ke dalam tim pengerjaan proyek TEFA. Silakan tinjau berkas kontrak kerja dan putuskan keikutsertaan Anda:</p>

            <div class="space-y-3">
                @foreach($pendingInvites as $inv)
                    <div class="bg-surface p-4 rounded-lg border border-brand-orange/30 shadow-xs flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                        <div>
                            <span class="px-2 py-0.5 text-[11px] font-bold bg-primary/10 text-primary rounded-md">Peran: {{ $inv->role_in_project }}</span>
                            <h4 class="text-sm font-extrabold text-logo-blue mt-1">{{ $inv->project?->title ?? 'Proyek' }}</h4>
                            <p class="text-xs text-slate-500">PM: <strong class="text-text-main">{{ $inv->project?->pm?->name ?? '-' }}</strong> • PO: <strong class="text-text-main">{{ $inv->project?->po?->name ?? '-' }}</strong></p>
                        </div>
                        <div class="flex items-center gap-2 shrink-0">
                            @if($inv->contract_url)
                                <a href="{{ $inv->contract_url }}" target="_blank" class="px-3 py-1.5 rounded-md bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs transition">
                                    Unduh Kontrak
                                </a>
                            @endif
                            <a href="{{ route('team.show_invite', $inv) }}" class="px-4 py-1.5 rounded-md bg-accent hover:bg-accent-hover text-white font-bold text-xs shadow-xs transition flex items-center gap-1">
                                <span>Tinjau & Putuskan</span>
                                <span>&rarr;</span>
                            </a>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    <!-- GRID PROPOSAL SAYA & PROYEK OPEN BIDDING -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">

        <!-- PROPOSAL BIDDING YANG PERNAH DIAJUKAN -->
        <div class="bg-surface rounded-xl border border-slate-200/80 shadow-xs overflow-hidden">
            <div class="p-5 border-b border-slate-100 flex items-center justify-between bg-page">
                <div>
                    <h3 class="font-extrabold text-logo-blue text-sm uppercase tracking-wider">Proposal Bidding Anda</h3>
                    <p class="text-xs text-slate-500">Pengajuan diri Anda sebagai calon Project Manager</p>
                </div>
                <span class="px-2.5 py-0.5 text-xs font-bold bg-surface text-slate-700 rounded-full border border-slate-200">
                    {{ $myProposals->count() }}
                </span>
            </div>

            <div class="divide-y divide-slate-100">
                @forelse($myProposals as $prop)
                    <div class="p-4 hover:bg-slate-50 transition">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <h4 class="text-sm font-bold text-text-main">{{ $prop->project?->title ?? 'Proyek' }}</h4>
                                <p class="text-xs text-slate-500 mt-0.5">PO Dosen: {{ $prop->project?->po?->name ?? '-' }}</p>
                                @if($prop->score !== null)
                                    <div class="mt-2 inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-md bg-primary/10 text-primary text-xs font-black">
                                        Skor PO: {{ $prop->score }} / 100
                                    </div>
                                @endif
                                @if($prop->notes)
                                    <p class="text-xs text-slate-600 mt-1 italic bg-page p-2 rounded-md border border-slate-200/60">
                                        Catatan PO: "{{ $prop->notes }}"
                                    </p>
                                @endif
                            </div>
                            <div class="text-right shrink-0">
                                <span class="px-2.5 py-0.5 text-xs font-bold rounded-md border
                                    @if($prop->status === 'accepted') bg-emerald-50 text-emerald-700 border-emerald-300
                                    @elseif($prop->status === 'revision') bg-amber-50 text-amber-800 border-amber-300
                                    @elseif($prop->status === 'rejected') bg-rose-50 text-rose-700 border-rose-200
                                    @else bg-blue-50 text-accent border-blue-200 @endif">
                                    {{ ucfirst($prop->status) }}
                                </span>
                                @if($prop->project)
                                    <a href="{{ route('projects.show', $prop->project) }}#documents" class="block mt-3 text-xs font-bold text-accent hover:underline">
                                        Lihat Status &rarr;
                                    </a>
                                @endif
                            </div>
                        </div>
                    </div>
                @empty
                    <x-empty-state icon="document" title="Belum ada proposal bidding" description="Pilih salah satu proyek terbuka di sebelah kanan untuk mulai mengajukan diri sebagai PM." />
                @endforelse
            </div>
        </div>

        <!-- DAFTAR PROYEK OPEN BIDDING TERSEDIA -->
        <div class="bg-surface rounded-xl border border-slate-200/80 shadow-xs overflow-hidden">
            <div class="p-5 border-b border-slate-100 flex items-center justify-between bg-page">
                <div>
                    <h3 class="font-extrabold text-logo-blue text-sm uppercase tracking-wider">Proyek Bidding Terbuka</h3>
                    <p class="text-xs text-slate-500">Ajukan proposal untuk menjadi Project Manager</p>
                </div>
                <span class="px-2.5 py-0.5 text-xs font-bold bg-accent text-white rounded-full">
                    {{ $openBiddings->count() }}
                </span>
            </div>

            <div class="divide-y divide-slate-100">
                @forelse($openBiddings as $bidding)
                    <div class="p-4 hover:bg-slate-50 transition flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                        <div>
                            <h4 class="text-sm font-bold text-text-main">{{ $bidding->title }}</h4>
                            <p class="text-xs text-slate-500 mt-0.5">
                                PO: <strong class="text-text-main">{{ $bidding->po->name }}</strong> • 
                                Budget: <strong class="text-emerald-700">Rp {{ number_format($bidding->budget, 0, ',', '.') }}</strong>
                            </p>
                            @if($bidding->bidding_deadline)
                                <p class="text-[11px] text-brand-orange font-bold mt-1">
                                    Batas Pengajuan: {{ $bidding->bidding_deadline->translatedFormat('d M Y') }}
                                </p>
                            @endif
                        </div>
                        <a href="{{ route('projects.show', $bidding) }}#bidding-form-wrapper" class="px-3.5 py-2 rounded-md bg-accent hover:bg-accent-hover text-white font-bold text-xs shadow-xs transition shrink-0 flex items-center justify-center gap-1">
                            <span>Ajukan Jadi PM</span>
                            <span>&rarr;</span>
                        </a>
                    </div>
                @empty
                    <x-empty-state icon="folder" title="Belum ada proyek open bidding" description="Saat ini belum ada proyek baru yang membuka tender penawaran." />
                @endforelse
            </div>
        </div>

    </div>

    <!-- PROYEK SELESAI / PORTOFOLIO HISTORIS (JIKA ADA) -->
    @if($completedProjects->count() > 0)
        <div class="bg-surface rounded-xl border border-slate-200/80 p-6 shadow-xs">
            <h3 class="font-extrabold text-logo-blue text-sm uppercase tracking-wider mb-1">Riwayat Portofolio Proyek Selesai</h3>
            <p class="text-xs text-slate-500 mb-4">Proyek yang telah berhasil Anda selesaikan sebelumnya bersama tim:</p>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                @foreach($completedProjects as $cp)
                    <div class="p-4 rounded-lg border border-emerald-200 bg-emerald-50/30 flex items-center justify-between gap-4">
                        <div>
                            <span class="px-2 py-0.5 text-[10px] font-bold rounded bg-emerald-100 text-emerald-800 uppercase">Selesai (BAST Approved)</span>
                            <h4 class="text-sm font-bold text-text-main mt-1">{{ $cp->title }}</h4>
                            <p class="text-xs text-slate-500">Peran: {{ $cp->pm_id === Auth::id() ? 'Project Manager' : 'Anggota Tim' }}</p>
                        </div>
                        <a href="{{ route('projects.show', $cp) }}" class="px-3 py-1.5 rounded-md bg-white border border-slate-300 hover:bg-slate-50 text-xs font-bold text-slate-700 transition shrink-0">
                            Lihat Arsip &rarr;
                        </a>
                    </div>
                @endforeach
            </div>
        </div>
    @endif
</div>
@endsection
