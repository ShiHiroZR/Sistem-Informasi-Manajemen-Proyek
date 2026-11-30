@extends('layouts.app')

@section('page_title', 'Detail Proyek: ' . $project->title)

@section('content')
<div class="space-y-6">

    @php
        $user = Auth::user();
        $isPrivileged = $user->isSuperAdmin() || $user->id === $project->po_id;
        $isProjectMemberOrPm = $project->isMemberOrPm($user->id);
        $isBiddingOpen = $project->status === 'open_bidding';
        $showFullTabs = !$isBiddingOpen || $isPrivileged;
        $myProposal = $proposals->firstWhere('pm_id', $user->id);
        $headerAction = ($project->status !== 'open_bidding' && ($isPrivileged || $isProjectMemberOrPm))
            ? $project->smartAction($user)
            : null;
    @endphp

    <!-- BREADCRUMB -->
    <nav class="flex items-center gap-2 text-xs text-slate-500" aria-label="Breadcrumb">
        <a href="{{ route('projects.index') }}" class="hover:text-accent font-semibold transition flex items-center gap-1">
            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
            <span>Daftar Proyek</span>
        </a>
        <span class="text-slate-300">/</span>
        <span class="text-text-main font-semibold truncate max-w-md">{{ $project->title }}</span>
    </nav>

    <!-- ARSIP READ-ONLY NOTICE JIKA STATUS SELESAI -->
    @if($project->isReadOnly())
        <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-900 flex flex-col sm:flex-row sm:items-center justify-between gap-3 shadow-xs">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-lg bg-emerald-600 text-white flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                </div>
                <div>
                    <h3 class="text-xs font-extrabold text-emerald-950 uppercase tracking-wider">Proyek Selesai &bull; Arsip Resmi TEFA (Read-Only)</h3>
                    <p class="text-xs text-emerald-800 mt-0.5">BAST telah disahkan oleh Product Owner. Seluruh berkas dan riwayat proyek terkunci permanen sebagai portofolio.</p>
                </div>
            </div>
            <span class="px-3 py-1 rounded-md bg-emerald-700 text-white text-[11px] font-bold shrink-0 self-start sm:self-center">
                Arsip Terkunci
            </span>
        </div>
    @endif

    <!-- CALLOUT KHUSUS PM: LANGKAH 1 PEMBENTUKAN TIM -->
    @if(Auth::id() === $project->pm_id && $project->status === 'on_going' && $project->teamMembers->count() === 0)
        <div class="p-4 rounded-xl border border-brand-orange/40 bg-orange-50/70 shadow-xs flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div class="flex items-start gap-3">
                <div class="w-9 h-9 rounded-lg bg-brand-orange text-white flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                </div>
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="px-2 py-0.5 rounded text-[10px] font-black bg-brand-orange text-white uppercase tracking-wider">Tahap 1: Pembentukan Tim</span>
                        <h3 class="text-xs font-extrabold text-brand-orange">Langkah Awal: Rekrut Anggota Tim Pengembang</h3>
                    </div>
                    <p class="text-xs text-slate-700 mt-1 leading-relaxed">
                        Anda hanya dapat merekrut user berstatus <strong>tersedia (tidak sedang aktif di proyek lain)</strong>. Setelah tim terbentuk, pengerjaan berlanjut ke Papan Kanban.
                    </p>
                </div>
            </div>
            <button type="button" onclick="switchTab('documents'); document.getElementById('section-kontrak')?.scrollIntoView({behavior: 'smooth'})"
                class="px-4 py-2 rounded-md bg-brand-orange hover:bg-brand-orange-hover active:scale-[0.98] text-white font-bold text-xs shadow-xs transition shrink-0 flex items-center gap-1.5">
                <span>Pilih Anggota Tim</span>
                <span>&rarr;</span>
            </button>
        </div>
    @endif

    <!-- UNIFIED PROJECT HEADER CARD (CLEAN SAAS STYLE) -->
    <div class="bg-surface rounded-xl border border-slate-200/80 shadow-xs overflow-hidden">
        <div class="p-6 space-y-5">
            <!-- Baris Atas: Badges + Judul + Aksi Kontekstual -->
            <div class="flex flex-col lg:flex-row lg:items-start justify-between gap-5">
                <div class="space-y-2.5 flex-1 min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="px-2.5 py-0.5 text-xs font-bold rounded-md border {{ $project->statusBadge()['class'] }}">
                            {{ $project->statusBadge()['text'] }}
                        </span>
                        @if($isPrivileged)
                            <span class="px-2.5 py-0.5 rounded-md text-[11px] font-extrabold bg-logo-blue text-white uppercase tracking-wider">
                                Mode Product Owner
                            </span>
                        @endif
                    </div>

                    <h1 class="text-xl sm:text-2xl font-black text-primary leading-snug">
                        {{ $project->title }}
                    </h1>

                    <!-- Panduan singkat fase untuk PO -->
                    @if($isPrivileged)
                        <p class="text-xs text-slate-600 leading-relaxed max-w-3xl">
                            @if($project->status === 'draft')
                                Draf proyek masih tertutup. Tinjau spesifikasi lalu klik <strong>Buka Bidding</strong> agar calon PM dapat mengajukan proposal.
                            @elseif($project->status === 'open_bidding')
                                Tender terbuka sedang berlangsung (<strong>{{ $proposals->count() }} proposal</strong> masuk). Bandingkan penawaran anggaran, durasi, tim, dan draf milestone pada papan evaluasi di bawah.
                            @elseif($project->status === 'closed')
                                Bidding telah ditutup. Silakan tinjau seluruh penawaran yang masuk dan tetapkan Project Manager terpilih.
                            @elseif($project->status === 'on_going')
                                Proyek sedang berjalan (On Going). Pantau kemajuan task & milestone di Papan Kanban dan tinjau Change Request bila ada.
                            @elseif($project->status === 'handover')
                                Pengerjaan selesai 100%! Tinjau dan sahkan berkas BAST dari PM untuk menutup proyek.
                            @elseif($project->status === 'selesai')
                                Proyek selesai dan disahkan melalui BAST. Seluruh berkas tersimpan sebagai portofolio TEFA.
                            @endif
                        </p>
                    @endif
                </div>

                <!-- AREA TOMBOL AKSI KONTEKSTUAL (TANPA DUPLIKASI) -->
                <div class="flex flex-wrap items-center gap-2 shrink-0">
                    @if($isPrivileged)
                        @if($project->status === 'draft')
                            <a href="{{ route('projects.edit', $project) }}" class="px-3.5 py-2 rounded-md border border-blue-200 bg-blue-50/70 hover:bg-blue-100 text-blue-700 font-bold text-xs transition flex items-center gap-1.5" title="Edit Draf Proyek">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                <span>Edit Draf</span>
                            </a>
                            <form method="POST" action="{{ route('projects.open_bidding', $project) }}" class="inline">
                                @csrf
                                <button type="submit" onclick="return confirm('Buka tender bidding untuk proyek ini? Calon PM akan dapat melihat dan mengirimkan proposal.')" class="px-4 py-2 rounded-md bg-accent hover:bg-accent-hover active:scale-[0.98] text-white font-bold text-xs shadow-xs transition flex items-center gap-1.5">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                                    <span>Buka Bidding Sekarang</span>
                                </button>
                            </form>
                            @if(!Auth::user()->isSuperAdmin())
                                <form method="POST" action="{{ route('projects.destroy', $project) }}" class="inline"
                                    onsubmit="return confirm('Apakah Anda yakin ingin menghapus draf proyek ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="px-3 py-2 rounded-md bg-rose-50 hover:bg-rose-600 text-rose-600 hover:text-white border border-rose-200 font-bold text-xs transition flex items-center gap-1" title="Hapus Draf Proyek">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                        <span>Hapus</span>
                                    </button>
                                </form>
                            @endif
                        @elseif($project->status === 'open_bidding')
                            <a href="#po-tender-board" onclick="switchTab('detail'); document.getElementById('po-tender-board')?.scrollIntoView({behavior: 'smooth'})" class="px-3.5 py-2 rounded-md bg-accent hover:bg-accent-hover active:scale-[0.98] text-white font-bold text-xs shadow-xs transition flex items-center gap-1.5">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4"/></svg>
                                <span>Tinjau Proposal ({{ $proposals->count() }})</span>
                            </a>
                            <form method="POST" action="{{ route('projects.close_bidding', $project) }}" class="inline">
                                @csrf
                                <button type="submit" onclick="return confirm('Tutup bidding sekarang? Calon PM tidak akan dapat mengirimkan proposal lagi.')" class="px-3.5 py-2 rounded-md bg-brand-orange hover:bg-brand-orange-hover active:scale-[0.98] text-white font-bold text-xs shadow-xs transition flex items-center gap-1.5">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 10a1 1 0 011-1h4a1 1 0 011 1v4a1 1 0 01-1 1h-4a1 1 0 01-1-1v-4z"/></svg>
                                    <span>Tutup Bidding</span>
                                </button>
                            </form>
                        @endif
                    @endif

                    @if($headerAction)
                        @if($headerAction['stage'] === 'rekrut_tim')
                            <button onclick="switchTab('documents'); document.getElementById('section-kontrak')?.scrollIntoView({behavior: 'smooth'})" class="px-4 py-2 rounded-md bg-brand-orange hover:bg-brand-orange-hover active:scale-[0.98] text-white font-bold text-xs shadow-xs transition flex items-center gap-1.5">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"/></svg>
                                <span>Rekrut Anggota Tim</span>
                                <span>&rarr;</span>
                            </button>
                        @elseif($headerAction['stage'] === 'bast' || $project->status === 'handover')
                            <button onclick="switchTab('documents'); document.getElementById('section-bast')?.scrollIntoView({behavior: 'smooth'})" class="px-4 py-2 rounded-md bg-emerald-700 hover:bg-emerald-800 active:scale-[0.98] text-white font-bold text-xs shadow-xs transition flex items-center gap-1.5">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                <span>{{ $isPrivileged ? 'Periksa & Sahkan BAST' : 'Serah Terima' }}</span>
                                <span>&rarr;</span>
                            </button>
                        @endif
                        <a href="{{ route('schedules.index', $project) }}" class="px-4 py-2 rounded-md bg-accent hover:bg-accent-hover active:scale-[0.98] text-white font-bold text-xs shadow-xs transition flex items-center gap-2">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17V7m0 10a2 2 0 01-2 2H5a2 2 0 01-2-2V7a2 2 0 012-2h2a2 2 0 012 2m0 10a2 2 0 002 2h2a2 2 0 002-2M9 7a2 2 0 012-2h2a2 2 0 012 2m0 10V7m0 10a2 2 0 002 2h2a2 2 0 002-2V7a2 2 0 00-2-2h-2a2 2 0 00-2 2"/></svg>
                            <span>Papan Jadwal & Kanban</span>
                        </a>
                    @endif

                    @if(Auth::user()->isSuperAdmin())
                        <form method="POST" action="{{ route('projects.destroy', $project) }}" class="inline"
                            onsubmit="return confirm('PERINGATAN SUPER ADMIN:\nApakah Anda yakin ingin menghapus proyek ini?\nSeluruh data proyek akan diarsipkan (soft delete).')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="px-3.5 py-2 rounded-md bg-rose-50 hover:bg-rose-600 text-rose-600 hover:text-white border border-rose-200 font-bold text-xs shadow-2xs transition flex items-center gap-1.5" title="Hapus Proyek">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                <span>Hapus Proyek</span>
                            </button>
                        </form>
                    @endif
                </div>
            </div>

            <!-- META STATS STRIP (4 KOLOM SIMETRIS) -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 pt-4 border-t border-slate-100">
                <div class="bg-page/80 px-4 py-3 rounded-lg border border-slate-200/60">
                    <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Product Owner:</span>
                    <span class="text-xs font-bold text-text-main mt-0.5 block truncate">{{ $project->po->name }}</span>
                </div>

                @if($project->pm)
                    <div class="bg-page/80 px-4 py-3 rounded-lg border border-slate-200/60">
                        <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Project Manager:</span>
                        <span class="text-xs font-bold text-text-main mt-0.5 block truncate">{{ $project->pm->name }}</span>
                    </div>
                @else
                    <div class="bg-page/80 px-4 py-3 rounded-lg border border-slate-200/60">
                        <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Partisipasi Tender:</span>
                        <span class="text-xs font-bold text-accent mt-0.5 block truncate">
                            {{ $project->status === 'draft' ? 'Tahap Persiapan Draf' : $proposals->count() . ' Proposal Masuk' }}
                        </span>
                    </div>
                @endif

                <div class="bg-page/80 px-4 py-3 rounded-lg border border-slate-200/60">
                    <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Anggaran & Durasi</span>
                    <div class="flex items-center gap-2 mt-0.5">
                        <span class="text-xs font-extrabold text-emerald-700">
                            {{ $project->budget > 0 ? 'Rp ' . number_format($project->budget, 0, ',', '.') : 'Budget Bidding' }}
                        </span>
                        @if($project->estimated_duration > 0)
                            <span class="text-[11px] text-slate-500">&bull; {{ $project->estimated_duration }} Hari</span>
                        @endif
                    </div>
                </div>

                <div class="bg-page/80 px-4 py-3 rounded-lg border border-slate-200/60 flex flex-col justify-center">
                    <x-progress-bar :value="$project->calculateOverallProgress()" label="Progres Pengerjaan" />
                </div>
            </div>
        </div>

        @if($showFullTabs)
            <!-- CLEAN UNDERLINE TAB NAVIGATION -->
            <div class="px-6 bg-slate-50/70 border-t border-slate-200/80 flex items-center gap-1 overflow-x-auto text-xs font-bold" id="tabNav">
                <button onclick="switchTab('detail')" id="btn-tab-detail" class="tab-btn whitespace-nowrap px-4 py-3.5 border-b-2 border-accent text-accent transition flex items-center gap-2">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <span>Detail & Kebutuhan Proyek</span>
                </button>
                <button onclick="switchTab('documents')" id="btn-tab-documents" class="tab-btn whitespace-nowrap px-4 py-3.5 border-b-2 border-transparent text-slate-500 hover:text-text-main hover:border-slate-300 transition flex items-center gap-2">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                    <span>Bidding & Dokumen Proyek</span>
                    <span class="px-1.5 py-0.5 text-[10px] bg-accent/10 text-accent rounded-md font-extrabold">Hub</span>
                </button>
                <button onclick="switchTab('changes')" id="btn-tab-changes" class="tab-btn whitespace-nowrap px-4 py-3.5 border-b-2 border-transparent text-slate-500 hover:text-text-main hover:border-slate-300 transition flex items-center gap-2">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/></svg>
                    <span>Perubahan Proyek</span>
                    <span class="px-1.5 py-0.5 text-[10px] bg-slate-200/80 text-slate-700 rounded-md font-bold">{{ $project->changeRequests->count() }}</span>
                </button>
                <button onclick="switchTab('comments')" id="btn-tab-comments" class="tab-btn whitespace-nowrap px-4 py-3.5 border-b-2 border-transparent text-slate-500 hover:text-text-main hover:border-slate-300 transition flex items-center gap-2">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"/></svg>
                    <span>Diskusi & Catatan</span>
                    <span class="px-1.5 py-0.5 text-[10px] bg-slate-200/80 text-slate-700 rounded-md font-bold">{{ $project->comments->count() }}</span>
                </button>
            </div>
        @endif
    </div>

    <!-- ============================================================== -->
    <!-- SECTION 1: DETAIL & KEBUTUHAN PROYEK                          -->
    <!-- ============================================================== -->
    <div id="tab-detail" class="tab-content space-y-6">
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            
            <!-- Deskripsi & Kebutuhan Spesifikasi -->
            <div class="lg:col-span-2 space-y-6">
                <!-- Deskripsi & Spesifikasi Terpadu -->
                <div class="bg-surface rounded-xl border border-slate-200/80 shadow-xs overflow-hidden divide-y divide-slate-100">
                    <div class="p-6 space-y-3">
                        <h3 class="font-extrabold text-xs text-logo-blue uppercase tracking-wider">Deskripsi Proyek</h3>
                        <p class="text-sm text-text-main leading-relaxed whitespace-pre-line">{{ $project->description }}</p>
                    </div>

                    @if($project->requirements)
                        <div class="p-6 space-y-3 bg-slate-50/40">
                            <h3 class="font-extrabold text-xs text-logo-blue uppercase tracking-wider">Kebutuhan & Ruang Lingkup Sistem (Requirements)</h3>
                            <div class="p-4 rounded-lg bg-white border border-slate-200/80 font-mono text-xs text-text-main leading-relaxed whitespace-pre-line">{{ $project->requirements }}</div>
                        </div>
                    @endif
                </div>

                <!-- ============================================================== -->
                <!-- PANEL EVALUASI PROPOSAL BIDDING KHUSUS PRODUCT OWNER (PO)       -->
                <!-- ============================================================== -->
                @if($isPrivileged && in_array($project->status, ['open_bidding', 'closed']))
                    <div id="po-tender-board" class="bg-surface rounded-xl border border-blue-200 p-6 shadow-xs space-y-6">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-4 border-b border-slate-100">
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 rounded-lg bg-accent/10 text-accent flex items-center justify-center shrink-0">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4"/></svg>
                                </div>
                                <div>
                                    <div class="flex items-center gap-2">
                                        <span class="text-[10px] font-bold text-accent uppercase tracking-wider">Tender Evaluation Board</span>
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-blue-100 text-logo-blue">
                                            {{ $proposals->count() }} Proposal Masuk
                                        </span>
                                    </div>
                                    <h3 class="font-extrabold text-base text-logo-blue">Evaluasi & Penilaian Proposal Calon Project Manager</h3>
                                </div>
                            </div>

                            <div class="flex flex-wrap items-center gap-2">
                                <button onclick="document.getElementById('po-template-setting-detail').classList.toggle('hidden')" class="px-3 py-1.5 rounded-md border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 font-bold text-xs shadow-2xs transition flex items-center gap-1.5">
                                    <svg class="w-3.5 h-3.5 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                    <span>Atur Template Proposal</span>
                                </button>
                                @if($project->status === 'open_bidding')
                                    <form method="POST" action="{{ route('projects.close_bidding', $project) }}" class="inline">
                                        @csrf
                                        <button type="submit" onclick="return confirm('Tutup bidding sekarang?')" class="px-3 py-1.5 rounded-md bg-brand-orange hover:bg-brand-orange-hover text-white font-bold text-xs shadow-xs transition">
                                            Tutup Bidding
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </div>

                        <!-- Form Setting Template Proposal PO (collapsible) -->
                        <div id="po-template-setting-detail" class="hidden bg-blue-50/70 border border-blue-200 p-4 rounded-lg space-y-3">
                            <div class="flex items-center justify-between">
                                <div>
                                    <h4 class="font-bold text-xs text-logo-blue">Pengaturan File Template Proposal Resmi</h4>
                                    <p class="text-[11px] text-slate-600">File template ini akan diunduh oleh calon PM sebagai acuan penulisan proposal.</p>
                                </div>
                                <button type="button" onclick="document.getElementById('po-template-setting-detail').classList.add('hidden')" class="text-xs text-slate-400 hover:text-slate-600">✕ Tutup</button>
                            </div>
                            <form method="POST" action="{{ route('projects.update_template', $project) }}" enctype="multipart/form-data" class="space-y-3">
                                @csrf
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                                    <div>
                                        <label class="block text-[11px] font-semibold text-text-main mb-1">Unggah Template Baru (DOCX/PDF)</label>
                                        <input type="file" name="proposal_template_file" accept=".pdf,.doc,.docx"
                                            class="w-full text-xs text-slate-500 file:mr-2 file:py-1 file:px-2.5 file:rounded-md file:border-0 file:text-xs file:font-semibold file:bg-accent file:text-white">
                                    </div>
                                    <div>
                                        <label class="block text-[11px] font-semibold text-text-main mb-1">Atau Pilih dari Repositori</label>
                                        <select name="template_id" class="w-full px-2.5 py-1.5 rounded-md border border-slate-300 text-xs bg-white outline-none">
                                            <option value="">-- Tetap Gunakan Template Saat Ini --</option>
                                            @php $allProposalTpls = \App\Models\DocumentTemplate::where('type', 'proposal')->where('is_active', true)->get(); @endphp
                                            @foreach($allProposalTpls as $apt)
                                                <option value="{{ $apt->id }}" {{ $project->template_id == $apt->id ? 'selected' : '' }}>
                                                    {{ $apt->name }} ({{ $apt->original_name }})
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                                <div class="flex justify-end">
                                    <button type="submit" class="px-3.5 py-1.5 bg-accent hover:bg-accent-hover text-white font-bold text-xs rounded-md shadow-xs transition">
                                        Simpan Perubahan Template
                                    </button>
                                </div>
                            </form>
                        </div>

                        <!-- List Proposal Calon PM -->
                        <div class="space-y-4">
                            @forelse($proposals as $prop)
                                <div class="bg-white border rounded-xl p-5 shadow-xs transition {{ $prop->status === 'accepted' ? 'border-emerald-300 ring-2 ring-emerald-100' : 'border-slate-200' }}">
                                    <div class="flex flex-col lg:flex-row lg:items-start justify-between gap-5">
                                        
                                        <!-- Rincian Penawaran Pelamar -->
                                        <div class="space-y-3 flex-1">
                                            <div class="flex flex-wrap items-center gap-2">
                                                <div class="w-8 h-8 rounded-full bg-accent/10 text-accent font-bold flex items-center justify-center text-xs">
                                                    {{ substr($prop->pm->name, 0, 2) }}
                                                </div>
                                                <div>
                                                    <h4 class="font-bold text-sm text-text-main leading-tight">{{ $prop->pm->name }}</h4>
                                                    <p class="text-[11px] text-slate-500">{{ $prop->pm->email }} • Diajukan {{ $prop->created_at->translatedFormat('d M Y, H:i') }}</p>
                                                </div>
                                                <div class="ml-auto sm:ml-2 flex items-center gap-2">
                                                    <span class="px-2.5 py-0.5 text-xs font-bold rounded-md border
                                                        @if($prop->status === 'accepted') bg-emerald-50 text-emerald-700 border-emerald-300
                                                        @elseif($prop->status === 'revision') bg-amber-50 text-amber-800 border-amber-300
                                                        @elseif($prop->status === 'rejected') bg-rose-50 text-rose-700 border-rose-200
                                                        @else bg-blue-50 text-accent border-blue-200 @endif">
                                                        Status: {{ ucfirst($prop->status) }}
                                                    </span>
                                                    @if($prop->score !== null)
                                                        <span class="px-2.5 py-0.5 text-xs font-black rounded-md bg-logo-blue text-white">
                                                            Skor: {{ $prop->score }}/100
                                                        </span>
                                                    @endif
                                                </div>
                                            </div>

                                            <!-- 3 Kartu Metrik Penawaran Calon PM -->
                                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 pt-1">
                                                <div class="bg-emerald-50/60 p-3 rounded-lg border border-emerald-200">
                                                    <span class="text-[10px] text-emerald-800 font-bold block uppercase tracking-wide">Tawaran Anggaran</span>
                                                    <span class="text-sm font-extrabold text-emerald-800">Rp {{ number_format($prop->offered_budget, 0, ',', '.') }}</span>
                                                </div>
                                                <div class="bg-slate-50 p-3 rounded-lg border border-slate-200">
                                                    <span class="text-[10px] text-slate-500 font-bold block uppercase tracking-wide">Estimasi Durasi</span>
                                                    <span class="text-sm font-extrabold text-text-main">{{ $prop->offered_duration }} Hari</span>
                                                </div>
                                                <div class="bg-slate-50 p-3 rounded-lg border border-slate-200">
                                                    <span class="text-[10px] text-slate-500 font-bold block uppercase tracking-wide">Anggota Tim Dibawa</span>
                                                    <span class="text-sm font-extrabold text-text-main">{{ $prop->team_size }} Orang</span>
                                                </div>
                                            </div>

                                            <!-- Catatan Pelamar -->
                                            @if($prop->notes)
                                                <div class="p-3 bg-page rounded-lg border border-slate-200/80 text-xs text-text-main">
                                                    <strong class="text-slate-500 block text-[10px] uppercase font-semibold mb-0.5">Catatan Penawaran:</strong>
                                                    <p class="leading-relaxed">{{ $prop->notes }}</p>
                                                </div>
                                            @endif

                                            <!-- Berkas Terlampir (Proposal & Charter) -->
                                            <div class="space-y-1.5 pt-1">
                                                <span class="text-[10px] text-slate-400 font-bold uppercase tracking-wider block">Berkas Dokumen Terlampir:</span>
                                                <div class="flex flex-wrap gap-2 text-xs">
                                                    @foreach($prop->documents as $doc)
                                                        <a href="{{ route('documents.download', $doc) }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-md bg-page border border-slate-200 hover:bg-slate-100 font-semibold text-slate-700 transition">
                                                            <span>📄 {{ ucfirst($doc->document_type) }} v{{ $doc->version }}</span>
                                                            <span class="text-[10px] text-slate-400">({{ $doc->original_name }})</span>
                                                            <span class="text-accent font-bold">&darr;</span>
                                                        </a>
                                                    @endforeach
                                                </div>
                                            </div>

                                            <!-- Draf Rencana Milestone yang Diajukan Calon PM -->
                                            @if(!empty($prop->milestones_data))
                                                <div class="space-y-1.5 pt-1">
                                                    <span class="text-[10px] text-slate-400 font-bold uppercase tracking-wider block">Rencana Tahapan Milestone Usulan Calon PM:</span>
                                                    <div class="divide-y divide-slate-100 border border-slate-200 rounded-lg overflow-hidden text-xs bg-page/50">
                                                        @foreach($prop->milestones_data as $ms)
                                                            <div class="p-2.5 flex items-center justify-between">
                                                                <div>
                                                                    <span class="font-bold text-text-main">{{ $ms['title'] }}</span>
                                                                    @if(!empty($ms['description']))
                                                                        <p class="text-[11px] text-slate-500">{{ $ms['description'] }}</p>
                                                                    @endif
                                                                </div>
                                                                <span class="text-[11px] text-slate-600 font-mono shrink-0 ml-3">
                                                                    {{ \Carbon\Carbon::parse($ms['start_date'])->translatedFormat('d M') }} — {{ \Carbon\Carbon::parse($ms['end_date'])->translatedFormat('d M Y') }}
                                                                </span>
                                                            </div>
                                                        @endforeach
                                                    </div>
                                                </div>
                                            @endif
                                        </div>

                                        <!-- Panel Aksi PO: Tetapkan Sebagai PM -->
                                        <div class="w-full lg:w-72 bg-page p-4 rounded-xl border border-slate-200 flex flex-col justify-between gap-4 shrink-0">
                                            <div class="space-y-1">
                                                <h5 class="text-xs font-bold text-logo-blue uppercase tracking-wider">Keputusan Tender</h5>
                                                <p class="text-[11px] text-slate-500 leading-relaxed">
                                                    Tinjau rincian penawaran calon PM di samping. Jika disetujui, tetapkan kandidat ini sebagai Project Manager untuk proyek ini.
                                                </p>
                                            </div>

                                            <div>
                                                @if($prop->status === 'accepted' || $project->pm_id === $prop->pm_id)
                                                    <div class="w-full py-2.5 px-3 rounded-lg bg-emerald-100 border border-emerald-300 text-emerald-800 font-bold text-xs flex items-center justify-center gap-1.5 shadow-2xs">
                                                        <span>✓ PM Pemenang Terpilih</span>
                                                    </div>
                                                @elseif(in_array($project->status, ['open_bidding', 'closed']))
                                                    <form method="POST" action="{{ route('projects.award', $project) }}">
                                                        @csrf
                                                        <input type="hidden" name="proposal_id" value="{{ $prop->id }}">
                                                        <button type="submit" onclick="return confirm('Tetapkan {{ $prop->pm->name }} sebagai Project Manager pemenang tender?\n\nAnggaran Rp {{ number_format($prop->offered_budget, 0, ',', '.') }}, durasi {{ $prop->offered_duration }} hari, Project Charter terlampir, serta {{ !empty($prop->milestones_data) ? count($prop->milestones_data) : 0 }} milestone (Baseline V1) akan otomatis diadopsi dan disetujui (Approved).')"
                                                            class="w-full py-2.5 rounded-lg bg-accent hover:bg-accent-hover text-white font-bold text-xs shadow-xs transition flex items-center justify-center gap-1.5">
                                                            <span>🏆 Tetapkan Sebagai PM</span>
                                                        </button>
                                                    </form>
                                                @else
                                                    <div class="w-full py-2 px-3 rounded-lg bg-slate-100 text-slate-500 font-medium text-xs text-center">
                                                        Tender Telah Selesai
                                                    </div>
                                                @endif
                                            </div>
                                        </div>

                                    </div>
                                </div>
                            @empty
                                <div class="p-8 text-center bg-page rounded-xl border border-dashed border-slate-300 text-slate-400 space-y-2">
                                    <div class="text-3xl">📭</div>
                                    <h4 class="font-bold text-sm text-text-main">Belum Ada Proposal yang Masuk</h4>
                                    <p class="text-xs text-slate-500 max-w-md mx-auto">
                                        Belum ada calon Project Manager yang mengajukan proposal untuk proyek ini. User dapat melihat proyek ini di daftar tender proyek terbuka.
                                    </p>
                                </div>
                            @endforelse
                        </div>
                    </div>
                @endif

                <!-- ============================================================== -->
                <!-- ALUR PENGAJUAN BIDDING OLEH CALON PM (FASE OPEN BIDDING)       -->
                <!-- ============================================================== -->
                @if($isBiddingOpen && !Auth::user()->isPO())
                    <div id="bidding-section" class="bg-surface rounded-xl border border-blue-200 p-6 shadow-xs space-y-5">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-3 border-b border-slate-100">
                            <div>
                                <span class="text-[10px] font-bold text-accent uppercase tracking-wider block">Fase 1: Bidding Calon PM</span>
                                <h3 class="font-extrabold text-base text-logo-blue">Pengajuan Proposal & Penawaran Proyek</h3>
                            </div>
                            @if($myProposal)
                                <span class="px-3 py-1 rounded-md text-xs font-bold border self-start sm:self-auto
                                    @if($myProposal->status === 'accepted') bg-emerald-50 text-emerald-700 border-emerald-300
                                    @elseif($myProposal->status === 'revision') bg-amber-50 text-amber-800 border-amber-300
                                    @elseif($myProposal->status === 'rejected') bg-rose-50 text-rose-700 border-rose-200
                                    @else bg-blue-50 text-accent border-blue-200 @endif">
                                    Status: {{ ucfirst($myProposal->status) }}
                                </span>
                            @endif
                        </div>

                        @if($myProposal)
                            <!-- STATUS DAN RINCIAN PENGAJUAN USER -->
                            <div class="p-5 bg-blue-50/60 rounded-xl border border-blue-200 space-y-4">
                                <div class="flex items-start gap-3">
                                    <span class="text-2xl">📋</span>
                                    <div class="space-y-1">
                                        <h4 class="font-bold text-sm text-logo-blue">Proposal Bidding Anda Telah Dikirimkan</h4>
                                        <p class="text-xs text-slate-600">
                                            Pengajuan Anda sedang ditinjau oleh Product Owner (PO). Jika PO memilih proposal Anda sebagai pemenang tender, peran akun Anda otomatis naik menjadi <strong>Project Manager</strong> untuk proyek ini.
                                        </p>
                                    </div>
                                </div>

                                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 pt-2">
                                    <div class="bg-white p-3 rounded-lg border border-slate-200">
                                        <span class="text-[10px] text-slate-400 font-bold block uppercase">Tawaran Anggaran</span>
                                        <span class="text-sm font-extrabold text-emerald-700">Rp {{ number_format($myProposal->offered_budget, 0, ',', '.') }}</span>
                                    </div>
                                    <div class="bg-white p-3 rounded-lg border border-slate-200">
                                        <span class="text-[10px] text-slate-400 font-bold block uppercase">Waktu Pengerjaan</span>
                                        <span class="text-sm font-extrabold text-text-main">{{ $myProposal->offered_duration }} Hari</span>
                                    </div>
                                    <div class="bg-white p-3 rounded-lg border border-slate-200">
                                        <span class="text-[10px] text-slate-400 font-bold block uppercase">Estimasi Anggota Tim</span>
                                        <span class="text-sm font-extrabold text-text-main">{{ $myProposal->team_size }} Orang</span>
                                    </div>
                                </div>

                                @if($myProposal->notes)
                                    <div class="text-xs text-slate-700 bg-white p-3 rounded-lg border border-slate-200">
                                        <strong>Catatan Penawaran:</strong> {{ $myProposal->notes }}
                                    </div>
                                @endif

                                <!-- Berkas yang diupload -->
                                <div class="pt-2 flex flex-wrap gap-2 text-xs">
                                    @foreach($myProposal->documents as $doc)
                                        <a href="{{ route('documents.download', $doc) }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-md bg-white border border-slate-200 font-semibold text-slate-700 hover:bg-slate-50 transition shadow-2xs">
                                            <span>📄 Berkas {{ ucfirst($doc->document_type) }} (v{{ $doc->version }})</span>
                                            <span class="text-accent font-bold">&darr;</span>
                                        </a>
                                    @endforeach
                                </div>

                                <!-- Rencana Milestone yang diajukan -->
                                @if(!empty($myProposal->milestones_data))
                                    <div class="pt-2">
                                        <span class="text-xs font-bold text-logo-blue block mb-2">Rencana Milestone yang Diajukan:</span>
                                        <div class="divide-y divide-slate-200 border border-slate-200 rounded-lg overflow-hidden bg-white text-xs">
                                            @foreach($myProposal->milestones_data as $msData)
                                                <div class="p-3 flex items-center justify-between">
                                                    <div>
                                                        <p class="font-bold text-text-main">{{ $msData['title'] }}</p>
                                                        @if(!empty($msData['description']))
                                                            <p class="text-[11px] text-slate-500">{{ $msData['description'] }}</p>
                                                        @endif
                                                    </div>
                                                    <span class="text-[11px] text-slate-600 font-medium">
                                                        {{ \Carbon\Carbon::parse($msData['start_date'])->translatedFormat('d M') }} s/d {{ \Carbon\Carbon::parse($msData['end_date'])->translatedFormat('d M Y') }}
                                                    </span>
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>
                                @endif

                                <!-- Form Revisi jika status == revision -->
                                @if($myProposal->status === 'revision' && !$project->isReadOnly() && $user->canSubmitBidding($project))
                                    <div class="p-4 bg-amber-50 border border-amber-300 rounded-lg space-y-3">
                                        <div class="flex items-center gap-2">
                                            <span class="text-base">⚠️</span>
                                            <h5 class="text-xs font-bold text-amber-950">Product Owner Meminta Revisi Proposal</h5>
                                        </div>
                                        <p class="text-xs text-amber-900">Catatan PO: "{{ $myProposal->notes }}"</p>

                                        <form method="POST" action="{{ route('proposals.upload_revision', $myProposal) }}" enctype="multipart/form-data" class="space-y-3">
                                            @csrf
                                            <div>
                                                <label class="block text-[11px] font-semibold text-slate-700 mb-1">Unggah Berkas Revisi Baru (PDF/DOCX) <span class="text-rose-500">*</span></label>
                                                <input type="file" name="file" required accept=".pdf,.doc,.docx"
                                                    class="w-full text-xs text-slate-500 file:mr-2 file:py-1.5 file:px-3 file:rounded-md file:border-0 file:text-xs file:font-semibold file:bg-brand-orange file:text-white">
                                            </div>
                                            <div>
                                                <label class="block text-[11px] font-semibold text-slate-700 mb-1">Catatan Perubahan</label>
                                                <textarea name="notes" rows="2" placeholder="Jelaskan penyesuaian yang telah dilakukan..." class="w-full p-2 text-xs border rounded-md bg-white outline-none"></textarea>
                                            </div>
                                            <button type="submit" class="px-4 py-2 rounded-md bg-brand-orange hover:bg-brand-orange-hover text-white font-bold text-xs transition">
                                                Unggah Revisi Proposal &rarr;
                                            </button>
                                        </form>
                                    </div>
                                @endif
                            </div>
                        @elseif(!$user->canSubmitBidding($project))
                            <!-- INFO KHUSUS USER YANG SEDANG DALAM PROYEK AKTIF (PM / ANGGOTA TIM) -->
                            <div class="p-5 bg-amber-50/70 rounded-xl border border-amber-200 flex items-start gap-3.5">
                                <div class="w-9 h-9 rounded-lg bg-amber-100 text-amber-700 flex items-center justify-center shrink-0">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                                </div>
                                <div class="space-y-1">
                                    <h4 class="font-bold text-sm text-amber-950">Pengajuan Bidding Tidak Tersedia</h4>
                                    <p class="text-xs text-amber-900 leading-relaxed">
                                        Anda saat ini sedang tergabung dalam proyek aktif sebagai <strong>{{ $user->roleLabel() }}</strong>. Anda dapat melihat detail dan kebutuhan proyek open bidding ini, namun tidak dapat mengajukan proposal bidding hingga proyek aktif Anda selesai.
                                    </p>
                                </div>
                            </div>
                        @else
                            <!-- CTA DAN FORM PENGAJUAN BIDDING (STEP-BY-STEP) -->
                            <div class="space-y-4">
                                <div class="p-5 bg-page rounded-xl border border-slate-200 flex flex-col md:flex-row md:items-center justify-between gap-4">
                                    <div class="space-y-1">
                                        <h4 class="font-bold text-sm text-logo-blue">Tertarik Memimpin Proyek Ini Sebagai Project Manager?</h4>
                                        <p class="text-xs text-slate-500 leading-relaxed">
                                            Pelajari kebutuhan proyek di atas. Lanjutkan untuk mengajukan penawaran anggaran, durasi, anggota tim, berkas proposal, berkas project charter, dan rencana milestone.
                                        </p>
                                    </div>
                                    <button type="button" onclick="document.getElementById('bidding-form-wrapper').classList.toggle('hidden'); document.getElementById('bidding-form-wrapper').scrollIntoView({behavior: 'smooth'})"
                                        class="px-5 py-2.5 rounded-md bg-accent hover:bg-accent-hover text-white font-bold text-xs shadow-xs transition shrink-0 flex items-center gap-2">
                                        <span>🚀 Lanjut ke Pengajuan Bidding</span>
                                        <span>&rarr;</span>
                                    </button>
                                </div>

                                @php
                                    $maxDaysUntilTarget = $project->target_end_date
                                        ? max(1, (int) now()->startOfDay()->diffInDays($project->target_end_date->copy()->startOfDay(), false))
                                        : null;
                                    $projectTargetDateStr = $project->target_end_date?->format('Y-m-d');
                                    $oldMilestones = old('milestones', [['title' => '', 'start_date' => '', 'end_date' => '']]);
                                @endphp
                                <div id="bidding-form-wrapper" class="{{ $errors->hasAny(['file', 'charter_file', 'offered_budget', 'offered_duration', 'team_size', 'milestones', 'milestones.*']) || old('offered_budget') ? '' : 'hidden' }} border border-blue-200 rounded-xl p-6 bg-blue-50/40 space-y-6">
                                    <div class="border-b border-blue-200 pb-3">
                                        <h4 class="font-extrabold text-sm text-logo-blue">Formulir Pengajuan Bidding Calon Project Manager</h4>
                                        <p class="text-xs text-slate-500 mt-0.5">Lengkapi seluruh rincian penawaran Anda di bawah ini untuk ditinjau oleh Product Owner.</p>
                                    </div>

                                    <form id="bidding-proposal-form" method="POST" action="{{ route('proposals.store', $project) }}" enctype="multipart/form-data" class="space-y-6">
                                        @csrf

                                        <!-- STEP 1: ANGGARAN, DURASI, & JUMLAH TIM -->
                                        <div class="space-y-3">
                                            <h5 class="text-xs font-bold text-logo-blue uppercase tracking-wider flex items-center gap-1.5">
                                                <span class="w-5 h-5 rounded-full bg-accent text-white flex items-center justify-center text-[10px]">1</span>
                                                <span>Usulan Anggaran, Waktu & Tim</span>
                                            </h5>
                                            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                                                <div>
                                                    <label class="block text-xs font-semibold text-text-main mb-1">Tawaran Anggaran (Rp) <span class="text-rose-500">*</span></label>
                                                    <input type="number" name="offered_budget" required min="100000" step="1" value="{{ old('offered_budget') }}" placeholder="Contoh: 15000000"
                                                        class="w-full px-3 py-2 rounded-md border border-slate-300 text-xs bg-white outline-none focus:border-accent">
                                                    <p class="text-[10px] text-slate-400 mt-1">Estimasi biaya yang Anda butuhkan untuk proyek ini.</p>
                                                </div>
                                                <div>
                                                    <label class="block text-xs font-semibold text-text-main mb-1">Estimasi Durasi (Hari) <span class="text-rose-500">*</span></label>
                                                    <input type="number" id="bid-offered-duration" name="offered_duration" required min="1"
                                                        @if($maxDaysUntilTarget) max="{{ $maxDaysUntilTarget }}" @endif
                                                        value="{{ old('offered_duration') }}" placeholder="Contoh: 45"
                                                        oninput="validateBiddingMilestones()"
                                                        class="w-full px-3 py-2 rounded-md border border-slate-300 text-xs bg-white outline-none focus:border-accent">
                                                    <p class="text-[10px] text-slate-400 mt-1">
                                                        @if($maxDaysUntilTarget)
                                                            Maksimal {{ $maxDaysUntilTarget }} hari (Target PO: {{ $project->target_end_date->translatedFormat('d M Y') }}).
                                                        @else
                                                            Durasi pengerjaan sampai selesai.
                                                        @endif
                                                    </p>
                                                </div>
                                                <div>
                                                    <label class="block text-xs font-semibold text-text-main mb-1">Jumlah Anggota Tim <span class="text-rose-500">*</span></label>
                                                    <input type="number" name="team_size" required min="1" value="{{ old('team_size') }}" placeholder="Contoh: 4"
                                                        class="w-full px-3 py-2 rounded-md border border-slate-300 text-xs bg-white outline-none focus:border-accent">
                                                    <p class="text-[10px] text-slate-400 mt-1">Estimasi rekan tim yang akan dibawa.</p>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- STEP 2: DOKUMEN PROPOSAL & CHARTER -->
                                        <div class="space-y-3 pt-3 border-t border-slate-200">
                                            <h5 class="text-xs font-bold text-logo-blue uppercase tracking-wider flex items-center gap-1.5">
                                                <span class="w-5 h-5 rounded-full bg-accent text-white flex items-center justify-center text-[10px]">2</span>
                                                <span>Dokumen Proposal & Project Charter</span>
                                            </h5>
                                            
                                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                                <div class="bg-white p-3.5 rounded-lg border border-slate-200 space-y-2">
                                                    <div class="flex items-center justify-between">
                                                        <label class="block text-xs font-bold text-text-main">Berkas Dokumen Proposal <span class="text-rose-500">*</span></label>
                                                        @if($project->template)
                                                            <a href="{{ route('templates.download', $project->template) }}" class="text-[11px] text-accent hover:underline font-bold">
                                                                ⬇ Unduh Template
                                                            </a>
                                                        @endif
                                                    </div>
                                                    <input type="file" name="file" required accept=".pdf,.doc,.docx"
                                                        class="w-full text-xs text-slate-500 file:mr-2 file:py-1.5 file:px-3 file:rounded-md file:border-0 file:text-xs file:font-semibold file:bg-accent file:text-white">
                                                    <p class="text-[10px] text-slate-400">Format PDF / DOCX (Maksimal 20MB).</p>
                                                </div>

                                                <div class="bg-white p-3.5 rounded-lg border border-slate-200 space-y-2">
                                                    <div class="flex items-center justify-between">
                                                        <label class="block text-xs font-bold text-text-main">Berkas Project Charter <span class="text-rose-500">*</span></label>
                                                        @if($charterTemplate)
                                                            <a href="{{ route('templates.download', $charterTemplate) }}" class="text-[11px] text-accent hover:underline font-bold">
                                                                ⬇ Unduh Template
                                                            </a>
                                                        @endif
                                                    </div>
                                                    <input type="file" name="charter_file" required accept=".pdf,.doc,.docx"
                                                        class="w-full text-xs text-slate-500 file:mr-2 file:py-1.5 file:px-3 file:rounded-md file:border-0 file:text-xs file:font-semibold file:bg-logo-blue file:text-white">
                                                    <p class="text-[10px] text-slate-400">Wajib dilampirkan saat pengajuan bidding. Format PDF / DOCX (Maksimal 20MB).</p>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- STEP 3: RENCANA TAHAPAN MILESTONE & WAKTU -->
                                        <div class="space-y-3 pt-3 border-t border-slate-200">
                                            <div class="flex items-center justify-between">
                                                <h5 class="text-xs font-bold text-logo-blue uppercase tracking-wider flex items-center gap-1.5">
                                                    <span class="w-5 h-5 rounded-full bg-accent text-white flex items-center justify-center text-[10px]">3</span>
                                                    <span>Rencana Tahapan Milestone Proyek</span>
                                                </h5>
                                                <button type="button" onclick="addMilestoneRow()"
                                                    class="px-2.5 py-1 rounded bg-accent/10 hover:bg-accent/20 text-accent font-bold text-xs transition">
                                                    + Tambah Baris Milestone
                                                </button>
                                            </div>
                                            <div class="flex flex-wrap items-center justify-between gap-2">
                                                <p class="text-[11px] text-slate-500">
                                                    Rancang tahapan capaian (milestone) sesuai estimasi durasi @if($project->target_end_date) dan paling lambat <strong class="text-logo-blue">{{ $project->target_end_date->translatedFormat('d M Y') }}</strong> @endif.
                                                </p>
                                                <span id="bidding-milestone-summary" class="hidden px-2.5 py-0.5 rounded-md text-[10px] font-extrabold border"></span>
                                            </div>

                                            <div id="milestones-container" class="space-y-3" data-target-end="{{ $projectTargetDateStr ?? '' }}">
                                                @foreach($oldMilestones as $idx => $oldMs)
                                                    <div class="milestone-row bg-white p-3.5 rounded-lg border border-slate-200 grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
                                                        <div class="sm:col-span-5">
                                                            <label class="block text-[11px] font-semibold text-slate-700 mb-1">Judul Milestone <span class="text-rose-500">*</span></label>
                                                            <input type="text" name="milestones[{{ $idx }}][title]" required value="{{ $oldMs['title'] ?? '' }}" placeholder="Contoh: Milestone {{ $idx + 1 }}: Desain UI/UX &amp; Arsitektur"
                                                                class="w-full px-2.5 py-1.5 text-xs border rounded-md outline-none">
                                                        </div>
                                                        <div class="sm:col-span-3">
                                                            <label class="block text-[11px] font-semibold text-slate-700 mb-1">Mulai <span class="text-rose-500">*</span></label>
                                                            <input type="date" name="milestones[{{ $idx }}][start_date]" required value="{{ $oldMs['start_date'] ?? '' }}"
                                                                @if($projectTargetDateStr) max="{{ $projectTargetDateStr }}" @endif
                                                                onchange="validateBiddingMilestones()"
                                                                class="milestone-start-input w-full px-2 py-1.5 text-xs border rounded-md outline-none">
                                                        </div>
                                                        <div class="sm:col-span-3">
                                                            <label class="block text-[11px] font-semibold text-slate-700 mb-1">Selesai <span class="text-rose-500">*</span></label>
                                                            <input type="date" name="milestones[{{ $idx }}][end_date]" required value="{{ $oldMs['end_date'] ?? '' }}"
                                                                @if($projectTargetDateStr) max="{{ $projectTargetDateStr }}" @endif
                                                                onchange="validateBiddingMilestones()"
                                                                class="milestone-end-input w-full px-2 py-1.5 text-xs border rounded-md outline-none">
                                                        </div>
                                                        <div class="sm:col-span-1 text-right">
                                                            <button type="button" onclick="this.closest('.milestone-row').remove(); validateBiddingMilestones();" class="p-1.5 text-rose-500 hover:text-rose-700 text-xs font-bold" title="Hapus Baris">✕</button>
                                                        </div>
                                                    </div>
                                                @endforeach
                                            </div>
                                        </div>

                                        <!-- STEP 4: CATATAN TAMBAHAN -->
                                        <div class="space-y-2 pt-3 border-t border-slate-200">
                                            <label class="block text-xs font-semibold text-text-main">Catatan / Keterangan Tambahan untuk PO</label>
                                            <textarea name="notes" rows="2" placeholder="Tuliskan catatan singkat pertimbangan penawaran proposal Anda..."
                                                class="w-full px-3 py-2 rounded-md border border-slate-300 text-xs bg-white outline-none focus:border-accent"></textarea>
                                        </div>

                                        <div class="pt-3 border-t border-slate-200 flex items-center justify-end gap-3">
                                            <button type="button" onclick="document.getElementById('bidding-form-wrapper').classList.add('hidden')"
                                                class="px-4 py-2 rounded-md border border-slate-300 text-slate-700 font-bold text-xs hover:bg-slate-100 transition">
                                                Batal
                                            </button>
                                            <button type="submit" class="px-5 py-2 rounded-md bg-accent hover:bg-accent-hover text-white font-bold text-xs shadow-xs transition flex items-center gap-1.5">
                                                <span>Kirimkan Berkas Proposal & Pengajuan Bidding</span>
                                                <span>&rarr;</span>
                                            </button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        @endif
                    </div>
                @endif

                @if($project->pm)
                    <!-- Susunan Tim Proyek -->
                    <div class="bg-surface rounded-xl border border-slate-200/80 p-6 shadow-xs space-y-4">
                        <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                            <div>
                                <h3 class="font-extrabold text-sm text-logo-blue uppercase tracking-wider">Susunan Tim Pengembang</h3>
                                <p class="text-[11px] text-slate-500">Anggota tim yang ditugaskan dalam pengerjaan proyek ini</p>
                            </div>
                            @if($showFullTabs)
                                <button onclick="switchTab('documents')" class="text-xs text-accent hover:underline font-bold">
                                    Kelola Tim & Kontrak &rarr;
                                </button>
                            @endif
                        </div>

                        <div class="divide-y divide-slate-100 border border-slate-200/80 rounded-lg overflow-hidden">
                            <!-- Project Manager Row -->
                            <div class="p-3.5 bg-slate-50/50 flex items-center justify-between">
                                <div class="flex items-center gap-3">
                                    <div class="w-9 h-9 rounded-md bg-accent text-white font-bold flex items-center justify-center text-xs">
                                        PM
                                    </div>
                                    <div>
                                        <h4 class="text-xs font-bold text-text-main">{{ $project->pm->name }}</h4>
                                        <p class="text-[11px] text-slate-500">Ketua Tim / Project Manager • {{ $project->pm->email }}</p>
                                    </div>
                                </div>
                                <span class="px-2.5 py-0.5 text-[10px] font-bold rounded-md bg-accent/10 text-accent border border-accent/20">
                                    Project Manager
                                </span>
                            </div>

                            <!-- Team Members -->
                            @forelse($project->teamMembers as $tm)
                                <div class="p-3.5 flex items-center justify-between hover:bg-slate-50 transition">
                                    <div class="flex items-center gap-3">
                                        <div class="w-9 h-9 rounded-md bg-slate-100 text-slate-700 font-bold flex items-center justify-center text-xs">
                                            {{ substr($tm->user->name, 0, 2) }}
                                        </div>
                                        <div>
                                            <h4 class="text-xs font-bold text-text-main">{{ $tm->user->name }}</h4>
                                            <p class="text-[11px] text-slate-500">{{ $tm->role_in_project }} • {{ $tm->user->email }}</p>
                                        </div>
                                    </div>
                                    <div class="flex items-center gap-2">
                                        <span class="px-2 py-0.5 text-[10px] font-semibold rounded-md border
                                            @if($tm->status === 'accepted') bg-emerald-50 text-emerald-700 border-emerald-300
                                            @elseif($tm->status === 'rejected') bg-rose-50 text-rose-700 border-rose-300
                                            @else bg-orange-50 text-brand-orange border-orange-200 @endif">
                                            {{ $tm->status === 'accepted' ? 'Kontrak Disetujui' : ($tm->status === 'rejected' ? 'Ditolak' : 'Menunggu Respons') }}
                                        </span>
                                    </div>
                                </div>
                            @empty
                                <div class="p-5 text-center text-slate-400 text-xs">
                                    Belum ada anggota tim tambahan yang terdaftar.
                                </div>
                            @endforelse
                        </div>
                    </div>

                    <!-- Milestone & Target Ringkas -->
                    <div class="bg-surface rounded-xl border border-slate-200/80 p-6 shadow-xs space-y-4">
                        <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                            <div>
                                <h3 class="font-extrabold text-sm text-logo-blue uppercase tracking-wider">Milestone & Target Pelaksanaan</h3>
                                <p class="text-[11px] text-slate-500">Tahapan penting pengerjaan proyek dari baseline jadwal</p>
                            </div>
                            @if($project->status !== 'open_bidding' && ($isPrivileged || $isProjectMemberOrPm))
                                <a href="{{ route('schedules.index', $project) }}" class="text-xs text-accent hover:underline font-bold">
                                    Lihat di Papan Kanban &rarr;
                                </a>
                            @endif
                        </div>

                        <div class="space-y-3">
                            @forelse($project->milestones as $ms)
                                <div class="p-3.5 rounded-lg border border-slate-200/80 bg-page/50 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                    <div class="space-y-1">
                                        <div class="flex items-center gap-2">
                                            <h4 class="text-xs font-bold text-text-main">{{ $ms->title }}</h4>
                                            <span class="text-[10px] text-slate-500 font-mono">
                                                ({{ $ms->tasks->count() }} task)
                                            </span>
                                        </div>
                                        <p class="text-[11px] text-slate-500">
                                            Target: {{ $ms->end_date ? $ms->end_date->translatedFormat('d F Y') : '-' }}
                                        </p>
                                    </div>
                                    <div class="flex items-center gap-3">
                                        <div class="w-32">
                                            <x-progress-bar :value="$ms->calculateProgress()" :showLabel="false" />
                                        </div>
                                        <span class="text-xs font-extrabold text-logo-blue min-w-10 text-right">{{ $ms->calculateProgress() }}%</span>
                                    </div>
                                </div>
                            @empty
                                <div class="bg-page rounded-lg border border-dashed border-slate-200">
                                    <x-empty-state
                                        icon="task"
                                        title="Belum ada milestone ditentukan"
                                        description="Susun tahapan milestone dan task proyek pada Papan Jadwal & Kanban."
                                        :actionLabel="($isPrivileged || $isProjectMemberOrPm) ? 'Susun Jadwal Sekarang' : null"
                                        :actionUrl="($isPrivileged || $isProjectMemberOrPm) ? route('schedules.index', $project) : null"
                                    />
                                </div>
                            @endforelse
                        </div>
                    </div>
                @else
                    <!-- Info jika belum ada PM -->
                    <div class="bg-surface rounded-xl border border-slate-200/80 p-5 shadow-xs space-y-1.5">
                        <h4 class="font-bold text-xs text-logo-blue uppercase tracking-wider">Susunan Tim & Jadwal Milestone Resmi</h4>
                        <p class="text-xs text-slate-500 leading-relaxed">
                            Susunan anggota tim pengembang dan jadwal milestone resmi proyek akan ditetapkan bersama Project Manager pemenang tender setelah proses bidding selesai.
                        </p>
                    </div>
                @endif

            </div>

            <!-- Side Card: Timeline, Dokumen & Status Alur (Sticky) -->
            <div class="space-y-6 lg:sticky lg:top-24 self-start">
                <div class="bg-surface rounded-xl border border-slate-200/80 p-5 shadow-xs space-y-4">
                    <h3 class="font-extrabold text-xs text-logo-blue uppercase tracking-wider pb-3 border-b border-slate-100">
                        Jadwal & Sumber Daya
                    </h3>

                    <div class="space-y-3 text-xs">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-slate-400">Kontak PO:</span>
                            <span class="font-medium text-slate-700 truncate">{{ $project->po->email }}</span>
                        </div>

                        @if($project->pm)
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-slate-400">Kontak PM:</span>
                                <span class="font-medium text-slate-700 truncate">{{ $project->pm->email }}</span>
                            </div>
                        @endif

                        @if($project->target_end_date)
                            @php
                                $projDaysLeft = now()->startOfDay()->diffInDays($project->target_end_date->startOfDay(), false);
                                $isDone = in_array($project->status, ['selesai', 'cancelled']);
                            @endphp
                            <div class="pt-2.5 border-t border-slate-100 flex items-center justify-between gap-2">
                                <span class="text-slate-400">Target Selesai:</span>
                                @if(!$isDone && $projDaysLeft < 0)
                                    <span class="px-2 py-0.5 rounded bg-rose-100 text-rose-700 font-bold text-[11px]">
                                        {{ $project->target_end_date->translatedFormat('d M Y') }} (Terlewat)
                                    </span>
                                @elseif(!$isDone && $projDaysLeft <= 7)
                                    <span class="px-2 py-0.5 rounded bg-amber-100 text-amber-800 font-bold text-[11px]">
                                        {{ $project->target_end_date->translatedFormat('d M Y') }} ({{ $projDaysLeft === 0 ? 'Hari Ini' : 'H-' . $projDaysLeft }})
                                    </span>
                                @else
                                    <span class="font-bold text-text-main">{{ $project->target_end_date->translatedFormat('d M Y') }}</span>
                                @endif
                            </div>
                        @endif

                        @if($project->bidding_deadline && $project->status === 'open_bidding')
                            <div class="pt-2.5 border-t border-slate-100 flex items-center justify-between gap-2">
                                <span class="text-slate-400">Batas Bidding:</span>
                                <span class="font-bold text-brand-orange">
                                    {{ $project->bidding_deadline->translatedFormat('d M Y, H:i') }}
                                </span>
                            </div>
                        @endif

                        @if($project->template)
                            <div class="pt-3 border-t border-slate-100 space-y-2">
                                <span class="text-slate-400 block text-[11px]">Template Proposal Resmi:</span>
                                <a href="{{ route('templates.download', $project->template) }}" class="w-full inline-flex items-center justify-center gap-2 px-3 py-2 rounded-md bg-blue-50 text-accent hover:bg-blue-100 font-bold transition text-xs border border-blue-200">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                                    <span>Unduh Template Proposal</span>
                                </a>
                            </div>
                        @endif

                        @if($showFullTabs)
                            <div class="pt-2">
                                <button onclick="switchTab('documents')" class="w-full py-2 px-3 rounded-md bg-primary hover:bg-primary-hover active:scale-[0.98] text-white font-bold text-xs shadow-xs transition flex items-center justify-center gap-1.5">
                                    <span>Buka Hub Dokumen Lengkap</span>
                                    <span>&rarr;</span>
                                </button>
                            </div>
                        @endif
                    </div>
                </div>

                @if($showFullTabs)
                    <!-- Status Workflow Dokumen Ringkas -->
                    <div class="bg-surface rounded-xl border border-slate-200/80 p-5 shadow-xs space-y-3">
                        <h4 class="font-extrabold text-xs text-logo-blue uppercase tracking-wider pb-2 border-b border-slate-100">Status Dokumen Alur</h4>

                        <div class="space-y-2 text-xs">
                            <button type="button" onclick="switchTab('documents'); document.getElementById('section-proposal')?.scrollIntoView({behavior: 'smooth'})"
                                    class="w-full flex items-center justify-between py-2 px-2 rounded-md hover:bg-slate-50 transition text-left">
                                <span class="text-slate-600 font-medium">1. Proposal Tender</span>
                                <span class="px-2 py-0.5 text-[10px] font-bold rounded-md {{ $project->pm ? 'bg-emerald-50 text-emerald-700' : 'bg-blue-50 text-accent' }}">
                                    {{ $project->pm ? 'PM Terpilih' : 'Proses Bidding' }}
                                </span>
                            </button>

                            <button type="button" onclick="switchTab('documents'); document.getElementById('section-charter')?.scrollIntoView({behavior: 'smooth'})"
                                    class="w-full flex items-center justify-between py-2 px-2 rounded-md hover:bg-slate-50 transition text-left border-t border-slate-100">
                                <span class="text-slate-600 font-medium">2. Project Charter</span>
                                @if($project->charterApproval)
                                    <span class="px-2 py-0.5 text-[10px] font-bold rounded-md border {{ $project->charterApproval->statusBadge()['class'] }}">
                                        {{ $project->charterApproval->statusBadge()['text'] }}
                                    </span>
                                @else
                                    <span class="px-2 py-0.5 text-[10px] font-medium rounded-md bg-slate-100 text-slate-500">Draft</span>
                                @endif
                            </button>

                            <button type="button" onclick="switchTab('documents'); document.getElementById('section-kontrak')?.scrollIntoView({behavior: 'smooth'})"
                                    class="w-full flex items-center justify-between py-2 px-2 rounded-md hover:bg-slate-50 transition text-left border-t border-slate-100">
                                <span class="text-slate-600 font-medium">3. Kontrak Tim</span>
                                <span class="px-2 py-0.5 text-[10px] font-bold rounded-md {{ $project->teamMembers->where('status', 'accepted')->count() > 0 ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500' }}">
                                    {{ $project->teamMembers->where('status', 'accepted')->count() }} Aktif
                                </span>
                            </button>

                            @if($project->bastApproval || in_array($project->status, ['handover', 'selesai']))
                                <button type="button" onclick="switchTab('documents'); document.getElementById('section-bast')?.scrollIntoView({behavior: 'smooth'})"
                                        class="w-full flex items-center justify-between py-2 px-2 rounded-md hover:bg-slate-50 transition text-left border-t border-slate-100">
                                    <span class="text-slate-600 font-medium">4. BAST Serah Terima</span>
                                    @if($project->bastApproval)
                                        <span class="px-2 py-0.5 text-[10px] font-bold rounded-md border {{ $project->bastApproval->statusBadge()['class'] }}">
                                            {{ $project->bastApproval->statusBadge()['text'] }}
                                        </span>
                                    @else
                                        <span class="px-2 py-0.5 text-[10px] font-medium rounded-md bg-amber-50 text-amber-700 border border-amber-200">Tahap Handover</span>
                                    @endif
                                </button>
                            @endif
                        </div>
                    </div>
                @endif
            </div>

        </div>
    </div>

    @if($showFullTabs)
    <!-- ============================================================== -->
    <!-- SECTION 2: BIDDING & DOKUMEN PROYEK (PUSAT DOKUMEN ALUR)       -->
    <!-- ============================================================== -->
    <div id="tab-documents" class="tab-content hidden space-y-6">

        <!-- Header Hub Dokumen & Navigasi Cepat -->
        <div class="p-5 rounded-xl bg-surface border border-slate-200/80 flex flex-col lg:flex-row lg:items-center justify-between gap-4 shadow-xs">
            <div>
                <h3 class="text-sm font-extrabold text-logo-blue uppercase tracking-wider">Pusat Bidding & Berkas Dokumen Proyek</h3>
                <p class="text-xs text-slate-500 mt-0.5">Kelola dan tinjau seluruh dokumen formal proyek secara berurutan.</p>
            </div>
            <!-- Quick Anchor Pills -->
            <div class="flex flex-wrap items-center gap-2 text-xs shrink-0">
                <a href="#section-proposal" class="px-3 py-1.5 rounded-md bg-page hover:bg-accent hover:text-white border border-slate-200 text-slate-700 font-bold transition">
                    1. Proposal & Bidding
                </a>
                <a href="#section-charter" class="px-3 py-1.5 rounded-md bg-page hover:bg-accent hover:text-white border border-slate-200 text-slate-700 font-bold transition">
                    2. Project Charter
                </a>
                <a href="#section-kontrak" class="px-3 py-1.5 rounded-md bg-page hover:bg-accent hover:text-white border border-slate-200 text-slate-700 font-bold transition">
                    3. Kontrak Tim
                </a>
                <a href="#section-bast" class="px-3 py-1.5 rounded-md bg-page hover:bg-accent hover:text-white border border-slate-200 text-slate-700 font-bold transition">
                    4. BAST
                </a>
            </div>
        </div>

        <!-- DOKUMEN 1: TENDER & BIDDING PROPOSAL -->
        <div id="section-proposal" class="bg-surface rounded-xl border border-slate-200/80 p-6 shadow-xs space-y-5">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-4 border-b border-slate-100">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-lg bg-accent/10 text-accent font-black flex items-center justify-center text-sm shrink-0">
                        1
                    </div>
                    <div>
                        <h3 class="font-extrabold text-base text-logo-blue">Tender & Proposal Bidding (Fase 1)</h3>
                        <p class="text-xs text-slate-500">PM mengunduh template proposal, mengisi dokumen di luar sistem, lalu mengunggah file. PO mereview dan menetapkan pemenang.</p>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    @if($project->template)
                        <a href="{{ route('templates.download', $project->template) }}" class="px-3.5 py-1.5 rounded-md bg-blue-50 text-accent hover:bg-blue-100 font-bold text-xs transition flex items-center gap-1.5 border border-blue-200">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                            <span>Unduh Template Proposal</span>
                        </a>
                    @endif
                    @if((Auth::id() === $project->po_id || Auth::user()->isSuperAdmin()) && !$project->isReadOnly())
                        <button onclick="document.getElementById('po-template-setting').classList.toggle('hidden')" class="px-3.5 py-1.5 rounded-md bg-slate-800 hover:bg-slate-900 text-white font-bold text-xs transition flex items-center gap-1">
                            Atur Template
                        </button>
                    @endif
                </div>
            </div>

            <!-- FORM SETTING TEMPLATE PROPOSAL OLEH PO -->
            @if((Auth::id() === $project->po_id || Auth::user()->isSuperAdmin()) && !$project->isReadOnly())
                <div id="po-template-setting" class="hidden bg-blue-50/70 border border-blue-200 p-5 rounded-lg space-y-3">
                    <div class="flex items-center justify-between">
                        <div>
                            <h4 class="font-bold text-sm text-logo-blue">Pengaturan File Template Proposal (Product Owner)</h4>
                            <p class="text-xs text-slate-600">Unggah file template proposal baru atau pilih dari repositori template yang ada.</p>
                        </div>
                        <button type="button" onclick="document.getElementById('po-template-setting').classList.add('hidden')" class="text-xs text-slate-500 hover:text-slate-800 font-bold">
                            ✕ Tutup
                        </button>
                    </div>

                    <form method="POST" action="{{ route('projects.update_template', $project) }}" enctype="multipart/form-data" class="space-y-3">
                        @csrf
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-semibold text-text-main mb-1">Unggah File Template Baru (DOCX/PDF)</label>
                                <input type="file" name="proposal_template_file" accept=".pdf,.doc,.docx"
                                    class="w-full text-xs text-slate-500 file:mr-2 file:py-1.5 file:px-3 file:rounded-md file:border-0 file:text-xs file:font-semibold file:bg-accent file:text-white">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-text-main mb-1">Atau Pilih dari Repositori</label>
                                <select name="template_id" class="w-full px-3 py-2 rounded-md border border-slate-300 text-xs bg-white outline-none">
                                    <option value="">-- Tetap Gunakan Template Saat Ini --</option>
                                    @php
                                        $allProposalTpls = \App\Models\DocumentTemplate::where('type', 'proposal')->where('is_active', true)->get();
                                    @endphp
                                    @foreach($allProposalTpls as $apt)
                                        <option value="{{ $apt->id }}" {{ $project->template_id == $apt->id ? 'selected' : '' }}>
                                            {{ $apt->name }} ({{ $apt->original_name }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="flex justify-end">
                            <button type="submit" class="px-4 py-2 bg-accent hover:bg-accent-hover text-white font-bold text-xs rounded-md transition shadow-xs">
                                Simpan Perubahan Template &rarr;
                            </button>
                        </div>
                    </form>
                </div>
            @endif

            <!-- INFO PENGAJUAN BIDDING CALON PM (JIKA DIBUKA OLEH USER BIASA) -->
            @if(!Auth::user()->isPO() && $project->status === 'open_bidding')
                <div class="bg-blue-50/50 p-4 rounded-lg border border-blue-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div>
                        <h4 class="font-bold text-xs text-logo-blue">Tertarik Mengajukan Diri Sebagai Project Manager?</h4>
                        <p class="text-[11px] text-slate-600">Formulir lengkap pengajuan proposal, tawaran anggaran, durasi, anggota tim, draf charter, dan milestone tersedia di tab Detail Proyek.</p>
                    </div>
                    <button type="button" onclick="switchTab('detail'); document.getElementById('bidding-form-wrapper')?.classList.remove('hidden'); document.getElementById('bidding-form-wrapper')?.scrollIntoView({behavior: 'smooth'})"
                        class="px-3.5 py-1.5 rounded-md bg-accent hover:bg-accent-hover text-white font-bold text-xs shadow-xs transition shrink-0">
                        Buka Formulir Bidding &rarr;
                    </button>
                </div>
            @endif

            <!-- DAFTAR PROPOSAL (PRIVAT UNTUK PM, SEMUA UNTUK PO/SUPERADMIN) -->
            <div class="space-y-4">
                <h4 class="font-bold text-xs text-logo-blue uppercase tracking-wider">
                    @if(Auth::user()->isPO() || Auth::user()->isSuperAdmin())
                        Daftar Proposal Peserta Tender ({{ $proposals->count() }})
                    @else
                        Status Pengajuan Proposal Anda
                    @endif
                </h4>

                @forelse($proposals as $prop)
                    <div class="bg-surface border rounded-lg p-5 shadow-xs transition {{ $prop->status === 'accepted' ? 'border-emerald-300 bg-emerald-50/20' : 'border-slate-200/80' }}">
                        <div class="flex flex-col md:flex-row md:items-start justify-between gap-4">
                            <div class="space-y-2 flex-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="font-bold text-sm text-text-main">{{ $prop->pm->name }}</span>
                                    <span class="px-2.5 py-0.5 text-xs font-bold rounded-md border
                                        @if($prop->status === 'accepted') bg-emerald-50 text-emerald-700 border-emerald-300
                                        @elseif($prop->status === 'revision') bg-amber-50 text-amber-800 border-amber-300
                                        @elseif($prop->status === 'rejected') bg-rose-50 text-rose-700 border-rose-200
                                        @else bg-blue-50 text-accent border-blue-200 @endif">
                                        {{ ucfirst($prop->status) }}
                                    </span>
                                    @if($prop->score !== null)
                                        <span class="px-2.5 py-0.5 text-xs font-black rounded-md bg-primary/10 text-primary">
                                            Skor: {{ $prop->score }}/100
                                        </span>
                                    @endif
                                </div>

                                <p class="text-[11px] text-slate-500">Diajukan: {{ $prop->created_at->translatedFormat('d M Y, H:i') }}</p>

                                <div class="grid grid-cols-1 sm:grid-cols-3 gap-2 py-1 text-xs">
                                    <div class="bg-slate-50 p-2 rounded border border-slate-200">
                                        <span class="text-[10px] text-slate-400 block uppercase font-bold">Tawaran Budget</span>
                                        <span class="font-bold text-emerald-700">Rp {{ number_format($prop->offered_budget, 0, ',', '.') }}</span>
                                    </div>
                                    <div class="bg-slate-50 p-2 rounded border border-slate-200">
                                        <span class="text-[10px] text-slate-400 block uppercase font-bold">Waktu Pengerjaan</span>
                                        <span class="font-bold text-text-main">{{ $prop->offered_duration }} Hari</span>
                                    </div>
                                    <div class="bg-slate-50 p-2 rounded border border-slate-200">
                                        <span class="text-[10px] text-slate-400 block uppercase font-bold">Estimasi Tim</span>
                                        <span class="font-bold text-text-main">{{ $prop->team_size }} Orang</span>
                                    </div>
                                </div>

                                @if(!empty($prop->milestones_data))
                                    <div class="pt-1">
                                        <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider mb-1">Rencana Milestone yang Diajukan Calon PM:</p>
                                        <div class="divide-y divide-slate-100 border border-slate-200 rounded text-[11px] bg-slate-50/50">
                                            @foreach($prop->milestones_data as $ms)
                                                <div class="p-2 flex items-center justify-between">
                                                    <span class="font-medium text-text-main">{{ $ms['title'] }}</span>
                                                    <span class="text-slate-500">{{ \Carbon\Carbon::parse($ms['start_date'])->translatedFormat('d M') }} s/d {{ \Carbon\Carbon::parse($ms['end_date'])->translatedFormat('d M Y') }}</span>
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>
                                @endif

                                @if($prop->notes)
                                    <div class="text-xs text-text-main bg-page p-2.5 rounded-md border border-slate-200/60">
                                        <strong>Catatan / Feedback:</strong> {{ $prop->notes }}
                                    </div>
                                @endif

                                <!-- Versi Dokumen Proposal & Charter -->
                                <div class="pt-2">
                                    <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider mb-1">Berkas Terlampir (Proposal & Charter):</p>
                                    <div class="flex flex-wrap gap-2">
                                        @foreach($prop->documents as $doc)
                                            <a href="{{ route('documents.download', $doc) }}" class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md text-xs font-semibold bg-slate-100 hover:bg-slate-200 text-slate-700 transition">
                                                <span>{{ ucfirst($doc->document_type) }} v{{ $doc->version }}</span>
                                                <span class="text-slate-400 text-[10px]">({{ $doc->original_name }})</span>
                                                <span>📥</span>
                                            </a>
                                        @endforeach
                                    </div>
                                </div>
                            </div>

                            <!-- AKSI PO: TETAPKAN SEBAGAI PM -->
                            @if((Auth::id() === $project->po_id || Auth::user()->isSuperAdmin()) && !$project->isReadOnly())
                                <div class="w-full md:w-72 bg-page p-4 rounded-xl border border-slate-200/80 flex flex-col justify-between gap-3 shrink-0">
                                    <div>
                                        <h5 class="text-xs font-bold text-logo-blue uppercase tracking-wider mb-1">Keputusan Tender</h5>
                                        <p class="text-[11px] text-slate-500 leading-relaxed">Tetapkan kandidat ini sebagai Project Manager terpilih untuk proyek.</p>
                                    </div>
                                    
                                    @if($prop->status === 'accepted' || $project->pm_id === $prop->pm_id)
                                        <div class="w-full py-2 px-3 rounded-lg bg-emerald-100 border border-emerald-300 text-emerald-800 font-bold text-xs flex items-center justify-center gap-1.5 shadow-2xs">
                                            <span>✓ PM Pemenang Terpilih</span>
                                        </div>
                                    @elseif(in_array($project->status, ['open_bidding', 'closed']))
                                        <form method="POST" action="{{ route('projects.award', $project) }}">
                                            @csrf
                                            <input type="hidden" name="proposal_id" value="{{ $prop->id }}">
                                            <button type="submit" onclick="return confirm('Pilih {{ $prop->pm->name }} sebagai PM pemenang tender proyek ini? Seluruh berkas terlampir (Proposal, Project Charter, & Baseline V1) akan otomatis disetujui.')"
                                                class="w-full py-2.5 rounded-lg bg-accent hover:bg-accent-hover text-white font-bold text-xs transition shadow-xs flex items-center justify-center gap-1.5">
                                                <span>🏆 Tetapkan Sebagai PM</span>
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            @endif

                            <!-- AKSI PM: UNGGAH REVISI JIKA DIMINTA -->
                            @if(Auth::id() === $prop->pm_id && $prop->status === 'revision' && !$project->isReadOnly())
                                <div class="w-full md:w-72 bg-amber-50 p-4 rounded-lg border border-amber-300 space-y-2 shrink-0">
                                    <h5 class="text-xs font-bold text-amber-900">PO Meminta Revisi Proposal</h5>
                                    <p class="text-[11px] text-amber-800">Unggah berkas revisi terbaru Anda di sini (otomatis Versi {{ ($prop->latestDocument->version ?? 1) + 1 }}):</p>
                                    
                                    <form method="POST" action="{{ route('proposals.upload_revision', $prop) }}" enctype="multipart/form-data" class="space-y-2">
                                        @csrf
                                        <input type="file" name="file" required accept=".pdf,.doc,.docx"
                                            class="w-full text-xs text-slate-500 file:mr-2 file:py-1 file:px-2.5 file:rounded-md file:border-0 file:text-xs file:font-semibold file:bg-brand-orange file:text-white">
                                        <textarea name="notes" rows="2" placeholder="Catatan perubahan yang dilakukan..." class="w-full p-1.5 text-xs border rounded-md bg-white outline-none"></textarea>
                                        <button type="submit" class="w-full py-1.5 rounded-md bg-brand-orange hover:bg-brand-orange-hover text-white font-bold text-xs transition">
                                            Unggah Dokumen Revisi &rarr;
                                        </button>
                                    </form>
                                </div>
                            @endif

                        </div>
                    </div>
                @empty
                    <div class="p-8 text-center bg-page rounded-lg text-slate-400 text-xs">
                        Belum ada proposal yang masuk untuk proyek ini.
                    </div>
                @endforelse
            </div>
        </div>

        <!-- DOKUMEN 2: PROJECT CHARTER (PIAGAM PROYEK) -->
        <div id="section-charter" class="bg-surface rounded-xl border border-slate-200/80 p-6 shadow-xs space-y-5">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-4 border-b border-slate-100">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-lg bg-primary/10 text-primary font-black flex items-center justify-center text-sm shrink-0">
                        2
                    </div>
                    <div>
                        <h3 class="font-extrabold text-base text-logo-blue">Project Charter / Piagam Proyek (Fase 2)</h3>
                        <p class="text-xs text-slate-500">PM mengunduh template charter, mengisi di luar sistem (tujuan, risiko, milestone), lalu mengunggah file. PO menyetujui untuk lanjut ke On Going.</p>
                    </div>
                </div>

                @if($charterTemplate)
                    <a href="{{ route('templates.download', $charterTemplate) }}" class="px-3.5 py-1.5 rounded-md bg-blue-50 text-accent hover:bg-blue-100 font-bold text-xs transition flex items-center gap-1.5 border border-blue-200 shrink-0">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                        <span>Unduh Template Charter</span>
                    </a>
                @endif
            </div>

            <!-- STATUS CHARTER SAAT INI -->
            <div class="bg-page p-5 rounded-lg border border-slate-200/80 flex flex-col md:flex-row md:items-center justify-between gap-4">
                <div>
                    <div class="flex items-center gap-2 mb-1">
                        <span class="text-xs font-semibold text-slate-500">Status Persetujuan Charter:</span>
                        @if($project->charterApproval)
                            <span class="px-2.5 py-0.5 text-xs font-bold rounded-md border {{ $project->charterApproval->statusBadge()['class'] }}">
                                {{ $project->charterApproval->statusBadge()['text'] }}
                            </span>
                        @else
                            <span class="px-2 py-0.5 text-xs font-medium rounded-md bg-slate-200 text-slate-600">Belum Ditetapkan</span>
                        @endif
                    </div>
                    @if($project->latestCharterDocument)
                        <p class="text-xs text-slate-700">
                            Berkas Terkini: <strong>{{ $project->latestCharterDocument->original_name }}</strong> (Versi {{ $project->latestCharterDocument->version }})
                        </p>
                        @if($project->charterApproval && $project->charterApproval->notes)
                            <p class="text-xs text-slate-500 mt-1 italic">Catatan PO: "{{ $project->charterApproval->notes }}"</p>
                        @endif
                    @endif
                </div>

                @if($project->latestCharterDocument)
                    <a href="{{ route('documents.download', $project->latestCharterDocument) }}" class="px-4 py-2 rounded-md bg-primary hover:bg-primary-hover text-white font-bold text-xs transition shrink-0 flex items-center gap-1.5">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                        <span>Unduh Berkas Charter (v{{ $project->latestCharterDocument->version }})</span>
                    </a>
                @endif
            </div>

            <!-- UNGGAH CHARTER OLEH PM -->
            @if(Auth::id() === $project->pm_id && !$project->isReadOnly())
                <div class="border border-slate-200/80 rounded-lg p-5 bg-surface">
                    <h4 class="font-bold text-sm text-logo-blue mb-1">Unggah / Perbarui Berkas Project Charter</h4>
                    <p class="text-xs text-slate-500 mb-3">Versi dokumen akan otomatis meningkat setiap kali Anda mengunggah berkas revisi baru.</p>
                    
                    <form method="POST" action="{{ route('charter.store', $project) }}" enctype="multipart/form-data" class="space-y-3">
                        @csrf
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-semibold text-text-main mb-1">File Charter (PDF / DOCX) <span class="text-rose-500">*</span></label>
                                <input type="file" name="file" required accept=".pdf,.doc,.docx"
                                    class="w-full text-xs text-slate-500 file:mr-3 file:py-2 file:px-4 file:rounded-md file:border-0 file:text-xs file:font-semibold file:bg-accent file:text-white">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-text-main mb-1">Catatan Pengajuan (Opsional)</label>
                                <input type="text" name="notes" placeholder="Catatan untuk evaluasi PO..."
                                    class="w-full px-3 py-2 rounded-md border border-slate-300 text-xs focus:border-accent outline-none">
                            </div>
                        </div>
                        <button type="submit" class="px-4 py-2 rounded-md bg-accent hover:bg-accent-hover text-white font-bold text-xs transition flex items-center gap-1.5">
                            <span>Unggah Dokumen Charter</span>
                            <span>&rarr;</span>
                        </button>
                    </form>
                </div>
            @endif

            <!-- REVIEW CHARTER OLEH PO -->
            @if((Auth::id() === $project->po_id || Auth::user()->isSuperAdmin()) && $project->latestCharterDocument && !$project->isReadOnly())
                @if($project->charterApproval?->status === 'approved')
                    <div class="border border-emerald-200 bg-emerald-50/70 rounded-lg p-4 flex items-center justify-between gap-3 text-xs">
                        <div>
                            <h4 class="font-bold text-emerald-900">✓ Project Charter Telah Disetujui (Approved)</h4>
                            <p class="text-emerald-800 mt-0.5">
                                Project Charter resmi disahkan oleh {{ $project->charterApproval->reviewer?->name ?? 'Product Owner' }}
                                @if($project->charterApproval->reviewed_at)
                                    pada {{ $project->charterApproval->reviewed_at->translatedFormat('d M Y, H:i') }}
                                @endif.
                            </p>
                        </div>
                        <span class="px-2.5 py-1 rounded-md bg-emerald-600 text-white font-bold text-[11px] shrink-0">Approved</span>
                    </div>
                @else
                    <div class="border border-blue-200 bg-blue-50/50 rounded-lg p-5">
                        <h4 class="font-bold text-sm text-logo-blue mb-1">Persetujuan Project Charter (Product Owner)</h4>
                        <p class="text-xs text-slate-600 mb-3">Tinjau piagam proyek. Jika disetujui, proyek resmi beralih ke tahap pelaksanaan (On Going).</p>

                        <form method="POST" action="{{ route('charter.review', $project) }}" class="space-y-3">
                            @csrf
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-xs font-semibold text-text-main mb-1">Keputusan Approval <span class="text-rose-500">*</span></label>
                                    <select name="status" required class="w-full px-3 py-2 rounded-md border border-slate-300 text-xs bg-white focus:border-accent outline-none">
                                        <option value="approved">Setujui Project Charter (Lanjut On Going)</option>
                                        <option value="revision">Minta Revisi Dokumen</option>
                                        <option value="rejected">Tolak Project Charter</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-text-main mb-1">Catatan Evaluasi PO</label>
                                    <input type="text" name="notes" placeholder="Catatan atau masukan untuk PM..."
                                        class="w-full px-3 py-2 rounded-md border border-slate-300 text-xs focus:border-accent outline-none">
                                </div>
                            </div>
                            <button type="submit" class="px-4 py-2 rounded-md bg-logo-blue hover:bg-logo-blue-hover text-white font-bold text-xs transition">
                                Simpan Keputusan Review Charter &rarr;
                            </button>
                        </form>
                    </div>
                @endif
            @endif

            <!-- RIWAYAT VERSI DOKUMEN CHARTER -->
            <div>
                <h4 class="font-bold text-xs text-slate-400 uppercase tracking-wider mb-2">Riwayat Versi Berkas Project Charter:</h4>
                <div class="divide-y divide-slate-100 border border-slate-200/80 rounded-lg overflow-hidden">
                    @forelse($project->charterDocuments as $cDoc)
                        <div class="p-3.5 flex items-center justify-between text-xs hover:bg-slate-50 transition">
                            <div class="flex items-center gap-2">
                                <span class="font-bold text-text-main">Versi {{ $cDoc->version }}</span>
                                <span class="text-slate-500">— {{ $cDoc->original_name }}</span>
                                <span class="text-slate-400 text-[11px]">({{ $cDoc->created_at->translatedFormat('d M Y, H:i') }})</span>
                            </div>
                            <a href="{{ route('documents.download', $cDoc) }}" class="text-accent hover:underline font-bold">
                                Unduh File &darr;
                            </a>
                        </div>
                    @empty
                        <div class="p-6 text-center text-slate-400 text-xs bg-page">Belum ada file Project Charter yang diunggah.</div>
                    @endforelse
                </div>
            </div>
        </div>

        <!-- DOKUMEN 3: KONTRAK KERJA TIM -->
        @php
            $maxTeamSize = $project->maxTeamSize();
            $acceptedTeamCount = $project->acceptedTeamCount();
            $pendingInviteCount = $project->pendingInviteCount();
            $isTeamFull = $project->isTeamFull();
        @endphp
        <div id="section-kontrak" class="bg-surface rounded-xl border border-slate-200/80 p-6 shadow-xs space-y-5">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-4 border-b border-slate-100">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-lg bg-brand-orange/10 text-brand-orange font-black flex items-center justify-center text-sm shrink-0">
                        3
                    </div>
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <h3 class="font-extrabold text-base text-logo-blue">Kontrak Kerja Anggota Tim (Fase 2)</h3>
                            @if($maxTeamSize !== null)
                                <span class="px-2.5 py-0.5 rounded-md text-[11px] font-bold border {{ $isTeamFull ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-blue-50 text-logo-blue border-blue-200' }}">
                                    Kuota Tim: {{ $acceptedTeamCount }} / {{ $maxTeamSize }} Orang
                                    @if($pendingInviteCount > 0)
                                        ({{ $pendingInviteCount }} Menunggu)
                                    @endif
                                </span>
                            @endif
                        </div>
                        <p class="text-xs text-slate-500">PM mengundang user dan melampirkan berkas kontrak. User menyetujui kontrak kerja melalui inbox mereka.</p>
                    </div>
                </div>

                @if($kontrakTemplate)
                    <a href="{{ route('templates.download', $kontrakTemplate) }}" class="px-3.5 py-1.5 rounded-md bg-blue-50 text-accent hover:bg-blue-100 font-bold text-xs transition flex items-center gap-1.5 border border-blue-200 shrink-0">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                        <span>Unduh Template Kontrak Kerja</span>
                    </a>
                @endif
            </div>

            <!-- FORM INVITE & KONTRAK KERJA OLEH PM -->
            @if(Auth::id() === $project->pm_id && !$project->isReadOnly())
                @if($isTeamFull)
                    <div class="p-4 rounded-lg border border-emerald-200 bg-emerald-50/70 text-xs text-emerald-900 space-y-1">
                        <p class="font-bold">🔒 Kuota Anggota Tim Sudah Terpenuhi ({{ $acceptedTeamCount }} / {{ $maxTeamSize }} Orang)</p>
                        <p class="text-[11px] text-emerald-800">
                            Jumlah anggota tim aktif sudah mencapai batas maksimal yang ditetapkan saat pengajuan bidding. Anda tidak dapat mengundang anggota tambahan melebihi kuota tersebut.
                        </p>
                    </div>
                @else
                    <div class="bg-page p-5 rounded-lg border border-slate-200/80 space-y-3">
                        <div>
                            <h4 class="font-bold text-sm text-logo-blue mb-1">Undang Anggota Tim & Lampirkan Kontrak Kerja</h4>
                            <p class="text-xs text-slate-600">Pilih calon anggota (user), tentukan posisinya, dan sertakan berkas kontrak kerja.</p>
                        </div>

                        @if($maxTeamSize !== null && $pendingInviteCount > 0 && ($acceptedTeamCount + $pendingInviteCount) >= $maxTeamSize)
                            <div class="p-3 rounded-md bg-amber-50 border border-amber-200 text-[11px] text-amber-900">
                                <strong>Perhatian:</strong> Tersisa <strong>{{ $maxTeamSize - $acceptedTeamCount }}</strong> slot anggota tim dan saat ini sudah ada <strong>{{ $pendingInviteCount }}</strong> undangan menunggu konfirmasi. Jika beberapa kandidat diundang bersamaan, kandidat yang menyetujui lebih dulu akan masuk ke tim dan undangan lainnya otomatis gagal karena kuota penuh.
                            </div>
                        @endif

                        <form method="POST" action="{{ route('team.invite', $project) }}" enctype="multipart/form-data" class="space-y-4">
                            @csrf
                            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                                <div>
                                    <label class="block text-xs font-semibold text-text-main mb-1">Pilih User / Calon Anggota <span class="text-rose-500">*</span></label>
                                    <select name="user_id" required class="w-full px-3 py-2 rounded-md border border-slate-300 text-xs bg-white outline-none">
                                        <option value="">-- Pilih User (Tersedia / Idle) --</option>
                                        @forelse($availableUsersForTeam as $au)
                                            <option value="{{ $au->id }}">
                                                {{ $au->name }} — [{{ $au->roleLabel() }}] ({{ $au->email }}) • Tersedia
                                            </option>
                                        @empty
                                            <option value="" disabled>-- Tidak ada user yang tersedia (semua aktif di proyek lain) --</option>
                                        @endforelse
                                    </select>
                                    @if($availableUsersForTeam->isEmpty())
                                        <p class="text-[10px] text-amber-700 bg-amber-50 p-1.5 rounded-md border border-amber-200 mt-1">
                                            ⚠️ Seluruh user saat ini sedang aktif bertugas di dalam proyek lain.
                                        </p>
                                    @else
                                        <p class="text-[10px] text-slate-500 mt-1">
                                            * Hanya user yang tidak sedang aktif di proyek lain yang dapat dipilih.
                                        </p>
                                    @endif
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-text-main mb-1">Peran dalam Proyek <span class="text-rose-500">*</span></label>
                                    <input type="text" name="role_in_project" required placeholder="Contoh: Frontend Developer"
                                        class="w-full px-3 py-2 rounded-md border border-slate-300 text-xs outline-none">
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-text-main mb-1">Lampirkan Kontrak Kerja (PDF/DOCX) <span class="text-rose-500">*</span></label>
                                    <input type="file" name="contract_file" required accept=".pdf,.doc,.docx"
                                        class="w-full text-xs text-slate-500 file:mr-2 file:py-1.5 file:px-3 file:rounded-md file:border-0 file:text-xs file:font-semibold file:bg-accent file:text-white">
                                </div>
                            </div>
                            <button type="submit" class="px-4 py-2 rounded-md bg-accent hover:bg-accent-hover text-white font-bold text-xs transition flex items-center gap-1.5">
                                <span>Kirim Undangan & Kontrak Kerja</span>
                                <span>&rarr;</span>
                            </button>
                        </form>
                    </div>
                @endif
            @endif

            <!-- DAFTAR ANGGOTA & KONTRAK -->
            <div class="divide-y divide-slate-100 border border-slate-200/80 rounded-lg overflow-hidden">
                @forelse($project->teamMembers as $tm)
                    <div class="p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-4 hover:bg-slate-50 transition">
                        <div class="flex items-center gap-3">
                            <div class="w-9 h-9 rounded-md bg-primary/10 text-primary font-bold flex items-center justify-center text-xs">
                                {{ substr($tm->user->name, 0, 2) }}
                            </div>
                            <div>
                                <h4 class="text-xs font-bold text-text-main">{{ $tm->user->name }}</h4>
                                <p class="text-[11px] text-slate-500">{{ $tm->role_in_project }} • {{ $tm->user->email }}</p>
                            </div>
                        </div>

                        <div class="flex items-center gap-3 shrink-0">
                            <span class="px-2.5 py-0.5 text-xs font-semibold rounded-md border
                                @if($tm->status === 'accepted') bg-emerald-50 text-emerald-700 border-emerald-300
                                @elseif($tm->status === 'rejected') bg-rose-50 text-rose-700 border-rose-300
                                @else bg-orange-50 text-brand-orange border-orange-200 @endif">
                                {{ $tm->status === 'accepted' ? 'Kontrak Disahkan' : ($tm->status === 'rejected' ? 'Ditolak' : 'Menunggu Konfirmasi') }}
                            </span>

                            @if($tm->contract_url)
                                <a href="{{ $tm->contract_url }}" target="_blank" class="px-3 py-1.5 rounded-md bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold text-xs transition flex items-center gap-1">
                                    <span>Unduh Kontrak</span>
                                    <span>📄</span>
                                </a>
                            @endif
                        </div>
                    </div>
                @empty
                    <div class="p-8 text-center text-slate-400 text-xs bg-page">
                        Belum ada anggota tim yang diundang ke proyek ini.
                    </div>
                @endforelse
            </div>
        </div>

        <!-- DOKUMEN 4: SERAH TERIMA & BAST (FASE 3) -->
        <div id="section-bast" class="bg-surface rounded-xl border border-slate-200/80 p-6 shadow-xs space-y-5">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-4 border-b border-slate-100">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-lg bg-emerald-600/10 text-emerald-700 font-black flex items-center justify-center text-sm shrink-0">
                        4
                    </div>
                    <div>
                        <h3 class="font-extrabold text-base text-logo-blue">Penyelesaian Proyek & Dokumen BAST (Fase 3)</h3>
                        <p class="text-xs text-slate-500">PM mengunduh template BAST lalu mengunggah file BAST bertandatangan setelah progres mencapai 100%. PO menyetujui -> Proyek selesai & diarsipkan.</p>
                    </div>
                </div>

                @if($bastTemplate)
                    <a href="{{ route('templates.download', $bastTemplate) }}" class="px-3.5 py-1.5 rounded-md bg-blue-50 text-accent hover:bg-blue-100 font-bold text-xs transition flex items-center gap-1.5 border border-blue-200 shrink-0">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                        <span>Unduh Template BAST</span>
                    </a>
                @endif
            </div>

            <!-- UNGGAH BAST OLEH PM -->
            @if(Auth::id() === $project->pm_id && !$project->isReadOnly())
                @if($project->calculateOverallProgress() < 100)
                    <div class="border border-rose-300 rounded-lg p-5 bg-rose-50/70 text-xs text-rose-900 space-y-1.5">
                        <div class="flex items-center gap-2">
                            <span class="text-base">🔒</span>
                            <h4 class="font-bold text-sm text-rose-950">Form Pengajuan BAST Terkunci</h4>
                        </div>
                        <p class="text-[11px] text-rose-800 leading-relaxed">
                            Pengajuan Berita Acara Serah Terima (BAST) dan penyelesaian proyek hanya dapat dilakukan setelah seluruh progres pengerjaan proyek mencapai <strong>100% tuntas</strong> (seluruh milestone dan task selesai dikerjakan).
                        </p>
                        <p class="text-[11px] font-bold text-rose-900 mt-1">
                            Capaian progres saat ini: <span class="text-rose-600 font-extrabold">{{ $project->calculateOverallProgress() }}%</span>
                        </p>
                    </div>
                @else
                    <div class="border border-slate-200/80 rounded-lg p-5 bg-surface">
                        <h4 class="font-bold text-sm text-logo-blue mb-1">Unggah Dokumen BAST (Berita Acara Serah Terima)</h4>
                        <p class="text-xs text-slate-500 mb-3">Unggah dokumen resmi BAST bertandatangan. Status proyek akan beralih ke Handover menunggu pengesahan PO.</p>
                        
                        <form method="POST" action="{{ route('bast.upload', $project) }}" enctype="multipart/form-data" class="space-y-3">
                            @csrf
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-xs font-semibold text-text-main mb-1">File BAST (PDF / DOCX) <span class="text-rose-500">*</span></label>
                                    <input type="file" name="file" required accept=".pdf,.doc,.docx"
                                        class="w-full text-xs text-slate-500 file:mr-3 file:py-2 file:px-4 file:rounded-md file:border-0 file:text-xs file:font-semibold file:bg-emerald-600 file:text-white">
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-text-main mb-1">Catatan Serah Terima (Opsional)</label>
                                    <input type="text" name="notes" placeholder="Catatan kelengkapan penyerahan..."
                                        class="w-full px-3 py-2 rounded-md border border-slate-300 text-xs outline-none">
                                </div>
                            </div>
                            <button type="submit" class="px-4 py-2 rounded-md bg-emerald-700 hover:bg-emerald-800 text-white font-bold text-xs transition flex items-center gap-1.5">
                                <span>Ajukan Dokumen BAST</span>
                                <span>&rarr;</span>
                            </button>
                        </form>
                    </div>
                @endif
            @endif

            <!-- REVIEW BAST OLEH PO (SELESAI / ARSIP) -->
            @if((Auth::id() === $project->po_id || Auth::user()->isSuperAdmin()) && $project->latestBastDocument && !$project->isReadOnly())
                <div class="border border-emerald-300 bg-emerald-50/50 rounded-lg p-5">
                    <div class="flex items-center gap-2 mb-1">
                        <span class="text-lg">🎓</span>
                        <h4 class="font-bold text-sm text-emerald-950">Persetujuan BAST & Penguncian Proyek Selesai (Product Owner)</h4>
                    </div>
                    <p class="text-xs text-emerald-800 mb-4">Jika Anda menyetujui BAST ini, proyek resmi dinyatakan SELESAI dan seluruh data akan dikunci permanen sebagai arsip portofolio TEFA.</p>

                    <form method="POST" action="{{ route('bast.review', $project) }}" class="space-y-3">
                        @csrf
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-semibold text-text-main mb-1">Keputusan BAST <span class="text-rose-500">*</span></label>
                                <select name="status" required class="w-full px-3 py-2 rounded-md border border-slate-300 text-xs bg-white outline-none">
                                    <option value="approved">Setujui BAST & Tutup Proyek Sebagai SELESAI (Arsip)</option>
                                    <option value="revision">Minta Revisi Dokumen BAST</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-text-main mb-1">Catatan Serah Terima</label>
                                <input type="text" name="notes" placeholder="Catatan penilaian serah terima..." class="w-full px-3 py-2 rounded-md border border-slate-300 text-xs outline-none">
                            </div>
                        </div>
                        <button type="submit" class="px-5 py-2.5 rounded-md bg-emerald-700 hover:bg-emerald-800 text-white font-bold text-xs shadow-xs transition flex items-center gap-1.5">
                            <span>Konfirmasi & Sahkan BAST</span>
                            <span>&rarr;</span>
                        </button>
                    </form>
                </div>
            @endif

            <!-- RIWAYAT DOKUMEN BAST -->
            <div>
                <h4 class="font-bold text-xs text-slate-400 uppercase tracking-wider mb-2">Riwayat Berkas BAST:</h4>
                <div class="divide-y divide-slate-100 border border-slate-200/80 rounded-lg overflow-hidden">
                    @forelse($project->bastDocuments as $bDoc)
                        <div class="p-3.5 flex items-center justify-between text-xs hover:bg-slate-50 transition">
                            <div>
                                <span class="font-bold text-text-main">Versi {{ $bDoc->version }}</span>
                                <span class="text-slate-600">— {{ $bDoc->original_name }}</span>
                                <span class="text-slate-400 text-[11px]">({{ $bDoc->created_at->translatedFormat('d M Y, H:i') }})</span>
                            </div>
                            <a href="{{ route('documents.download', $bDoc) }}" class="text-accent hover:underline font-bold">
                                Unduh File &darr;
                            </a>
                        </div>
                    @empty
                        <div class="p-6 text-center text-slate-400 text-xs bg-page">Belum ada dokumen BAST yang diunggah.</div>
                    @endforelse
                </div>
            </div>
        </div>

    </div>

    <!-- ============================================================== -->
    <!-- SECTION 3: PERMOHONAN PERUBAHAN (CHANGE REQUESTS)             -->
    <!-- ============================================================== -->
    <!-- SECTION 3: PERUBAHAN PROYEK (CHANGE REQUESTS)                  -->
    <!-- ============================================================== -->
    @php
        $activeBaseline = $project->activeBaseline();
        $hasBaseline = (bool) $activeBaseline;
        $isCrPmOrAdmin = Auth::id() === $project->pm_id || Auth::user()->isSuperAdmin();
    @endphp
    <div id="tab-changes" class="tab-content hidden space-y-6">
        <div class="bg-surface rounded-xl border border-slate-200/80 p-6 shadow-xs space-y-6">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-3 border-b border-slate-100">
                <div>
                    <h3 class="font-extrabold text-base text-logo-blue">Permohonan Perubahan Proyek (Change Requests)</h3>
                    <p class="text-xs text-slate-500">PM mengajukan permohonan penyesuaian durasi/jadwal atau penambahan/pengurangan anggaran dana. PO meninjau dan memberi persetujuan.</p>
                </div>
                <div class="flex flex-wrap items-center gap-2 shrink-0 self-start sm:self-center">
                    @if($hasBaseline)
                        <span class="px-3 py-1 rounded-md bg-blue-50 text-logo-blue border border-blue-200 text-[11px] font-bold">
                            🔒 {{ $activeBaseline->label }}
                        </span>
                    @else
                        <span class="px-3 py-1 rounded-md bg-amber-50 text-amber-800 border border-amber-200 text-[11px] font-bold">
                            ⚠️ Baseline V1 Belum Dikunci
                        </span>
                    @endif
                    <button type="button" onclick="document.getElementById('baseline-history-modal').classList.remove('hidden')"
                        class="px-3 py-1 rounded-md bg-slate-100 hover:bg-slate-200 text-slate-700 border border-slate-200 text-[11px] font-bold transition cursor-pointer">
                        📜 Riwayat Baseline ({{ $project->scheduleVersions->count() }})
                    </button>
                </div>
            </div>

            <!-- FORM AJUKAN PERUBAHAN OLEH PM & ANGGOTA TIM -->
            @if(($project->isMemberOrPm(Auth::id()) || Auth::user()->isSuperAdmin()) && !$project->isReadOnly())
                <div class="bg-page p-5 rounded-lg border border-slate-200/80 space-y-4">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                        <h4 class="font-bold text-sm text-logo-blue">Ajukan Permohonan Perubahan Baru (CR)</h4>
                        @if($project->estimated_duration > 0 || $project->target_end_date)
                            <span class="text-[11px] text-slate-500">
                                Jadwal saat ini:
                                @if($project->estimated_duration > 0)
                                    <strong class="text-text-main">{{ $project->estimated_duration }} Hari</strong>
                                @endif
                                @if($project->target_end_date)
                                    • Target Selesai: <strong class="text-text-main">{{ $project->target_end_date->translatedFormat('d M Y') }}</strong>
                                @endif
                            </span>
                        @endif
                    </div>

                    @if(!$hasBaseline)
                        <div class="p-3.5 rounded-lg bg-amber-50 border border-amber-200 text-amber-900 text-xs flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <div>
                                <p class="font-bold">Baseline V1 Belum Terkunci</p>
                                <p class="text-[11px] text-amber-800 mt-0.5">
                                    Permohonan perubahan jadwal atau durasi pengerjaan hanya dapat diajukan setelah <strong>Baseline V1</strong> dikunci (otomatis saat PO menyetujui proposal beserta milestone, atau melalui tombol <em>Kunci Baseline V1</em> di Papan Jadwal & Kanban).
                                </p>
                            </div>
                            <a href="{{ route('schedules.index', $project) }}" class="px-3 py-1.5 rounded-md bg-amber-600 hover:bg-amber-700 text-white font-bold text-[11px] shrink-0 self-start sm:self-center transition">
                                Buka Papan Jadwal &rarr;
                            </a>
                        </div>
                    @endif
                    
                    <form method="POST" action="{{ route('change_requests.store', $project) }}" enctype="multipart/form-data" class="space-y-4">
                        @csrf
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-semibold text-text-main mb-1">Jenis Perubahan <span class="text-rose-500">*</span></label>
                                <select name="type" id="cr-type-select" required onchange="toggleCRFields(this.value)"
                                    class="w-full px-3 py-2 rounded-md border border-slate-300 text-xs bg-white outline-none">
                                    <option value="schedule">Perubahan Jadwal & Durasi Pengerjaan</option>
                                    @if($isCrPmOrAdmin)
                                        <option value="budget">Perubahan Anggaran Dana (Budget)</option>
                                    @endif
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-text-main mb-1">Alasan Permohonan Perubahan <span class="text-rose-500">*</span></label>
                                <input type="text" name="reason" required value="{{ old('reason') }}" placeholder="Jelaskan dasar pertimbangan perubahan..."
                                    class="w-full px-3 py-2 rounded-md border border-slate-300 text-xs bg-white outline-none">
                            </div>
                        </div>

                        <!-- FIELD DANA -->
                        <div id="cr-budget-fields" class="hidden grid grid-cols-1 md:grid-cols-3 gap-4 p-3.5 bg-emerald-50/60 rounded-md border border-emerald-200">
                            <div>
                                <label class="block text-[11px] font-semibold text-text-main mb-1">Penyesuaian Dana</label>
                                <select name="change_kind" class="w-full px-2 py-1.5 rounded-md border text-xs bg-white">
                                    <option value="tambah">Penambahan Dana (+)</option>
                                    <option value="kurang">Pengurangan Dana (-)</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-[11px] font-semibold text-text-main mb-1">Nominal (Rp)</label>
                                <input type="number" name="amount" min="1" step="1" placeholder="1000000" class="w-full px-2 py-1.5 rounded-md border text-xs bg-white">
                            </div>
                            <div>
                                <label class="block text-[11px] font-semibold text-text-main mb-1">Lampiran Dokumen/Bukti</label>
                                <input type="file" name="attachment" class="w-full text-xs text-slate-500">
                            </div>
                        </div>

                        <!-- FIELD JADWAL & DURASI TERPADU -->
                        <div id="cr-schedule-fields" class="space-y-4 p-4 bg-blue-50/60 rounded-md border border-blue-200">
                            @if($isCrPmOrAdmin)
                                @php $projectMilestonesList = $project->milestones()->orderBy('order')->get(); @endphp

                                @if($projectMilestonesList->isNotEmpty())
                                    <div class="space-y-2">
                                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-1">
                                            <label class="block text-xs font-bold text-logo-blue">
                                                Penyesuaian Jadwal Milestone (Opsional)
                                            </label>
                                            <span class="text-[10px] text-slate-500">
                                                Ubah tanggal milestone langsung di sini &mdash; durasi & target proyek akan ikut terhitung otomatis.
                                            </span>
                                        </div>

                                        <div id="cr-milestone-rows" class="divide-y divide-slate-200 border border-blue-200/80 rounded-lg bg-white overflow-hidden">
                                            @foreach($projectMilestonesList as $ms)
                                                @php
                                                    $origStart = $ms->start_date?->format('Y-m-d') ?? '';
                                                    $origEnd = $ms->end_date?->format('Y-m-d') ?? '';
                                                    $valStart = old("milestone_changes.{$ms->id}.start_date", $origStart);
                                                    $valEnd = old("milestone_changes.{$ms->id}.end_date", $origEnd);
                                                @endphp
                                                <div class="cr-ms-row p-3 grid grid-cols-1 md:grid-cols-12 gap-3 items-center transition"
                                                     data-ms-id="{{ $ms->id }}"
                                                     data-orig-start="{{ $origStart }}"
                                                     data-orig-end="{{ $origEnd }}">
                                                    <div class="md:col-span-6 min-w-0">
                                                        <div class="flex items-center gap-2">
                                                            <span class="font-bold text-xs text-text-main truncate">{{ $ms->title }}</span>
                                                            <span class="cr-ms-changed-badge hidden px-1.5 py-0.5 rounded text-[9px] font-bold bg-blue-100 text-logo-blue border border-blue-200 shrink-0">
                                                                Diubah
                                                            </span>
                                                        </div>
                                                        <p class="text-[10px] text-slate-400 mt-0.5">
                                                            Jadwal awal: {{ $ms->start_date?->translatedFormat('d M Y') ?? '-' }} s/d {{ $ms->end_date?->translatedFormat('d M Y') ?? '-' }}
                                                        </p>
                                                    </div>
                                                    <div class="md:col-span-3">
                                                        <label class="block text-[10px] font-semibold text-slate-500 mb-0.5">Usulan Mulai</label>
                                                        <input type="date" name="milestone_changes[{{ $ms->id }}][start_date]"
                                                            value="{{ $valStart }}"
                                                            class="cr-ms-start w-full px-2 py-1 text-xs border border-slate-300 rounded bg-white outline-none focus:border-accent">
                                                    </div>
                                                    <div class="md:col-span-3">
                                                        <label class="block text-[10px] font-semibold text-slate-500 mb-0.5">Usulan Selesai</label>
                                                        <input type="date" name="milestone_changes[{{ $ms->id }}][end_date]"
                                                            value="{{ $valEnd }}"
                                                            class="cr-ms-end w-full px-2 py-1 text-xs border border-slate-300 rounded bg-white outline-none focus:border-accent">
                                                    </div>
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>
                                @endif

                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 pt-1">
                                    <div>
                                        <div class="flex items-center justify-between gap-2 mb-1">
                                            <label class="block text-[11px] font-semibold text-text-main">
                                                Usulan Durasi Pengerjaan Total (Hari)
                                                <span class="text-[10px] font-normal text-slate-500">(Saat ini: {{ (int) $project->estimated_duration }} Hari)</span>
                                            </label>
                                            <span id="cr-duration-diff-badge" class="hidden px-2 py-0.5 rounded text-[10px] font-bold bg-blue-100 text-logo-blue border border-blue-200"></span>
                                        </div>
                                        <input type="number" id="cr-proposed-duration" name="proposed_duration" min="1" max="3650"
                                            value="{{ old('proposed_duration', $project->estimated_duration > 0 ? $project->estimated_duration : '') }}"
                                            data-base-duration="{{ (int) $project->estimated_duration }}"
                                            placeholder="Contoh: {{ max(1, (int) $project->estimated_duration + 7) }}"
                                            class="w-full px-2.5 py-1.5 text-xs border border-slate-300 rounded-md bg-white outline-none focus:border-accent">
                                    </div>
                                    <div>
                                        <label class="block text-[11px] font-semibold text-text-main mb-1">
                                            Usulan Target Selesai Proyek
                                            @if($project->target_end_date)
                                                <span class="text-[10px] font-normal text-slate-500">(Saat ini: {{ $project->target_end_date->translatedFormat('d M Y') }})</span>
                                            @endif
                                        </label>
                                        <input type="date" id="cr-proposed-target-end" name="proposed_target_end_date"
                                            value="{{ old('proposed_target_end_date', $project->target_end_date?->format('Y-m-d')) }}"
                                            data-base-target-end="{{ $project->target_end_date?->format('Y-m-d') ?? '' }}"
                                            class="w-full px-2.5 py-1.5 text-xs border border-slate-300 rounded-md bg-white outline-none focus:border-accent">
                                    </div>
                                </div>
                            @endif

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-[11px] font-semibold text-text-main mb-1">Rincian Perubahan Jadwal Lama vs Baru</label>
                                    <textarea name="schedule_description" rows="2" placeholder="Rincian milestone atau durasi yang bergeser..." class="w-full p-2 text-xs border border-slate-300 rounded-md bg-white outline-none focus:border-accent">{{ old('schedule_description') }}</textarea>
                                </div>
                                <div>
                                    <label class="block text-[11px] font-semibold text-text-main mb-1">Analisis Dampak Terhadap Target</label>
                                    <textarea name="impact" rows="2" placeholder="Dampak terhadap target akhir proyek..." class="w-full p-2 text-xs border border-slate-300 rounded-md bg-white outline-none focus:border-accent">{{ old('impact') }}</textarea>
                                </div>
                            </div>
                        </div>

                        <button type="submit" id="cr-submit-btn"
                            @if(!$hasBaseline) disabled data-locked-schedule="1" @endif
                            class="px-4 py-2 rounded-md bg-accent hover:bg-accent-hover disabled:bg-slate-300 disabled:cursor-not-allowed text-white font-bold text-xs transition flex items-center gap-1.5">
                            <span>Kirim Permohonan Perubahan ke PO</span>
                            <span>&rarr;</span>
                        </button>
                    </form>
                </div>
            @endif

            <!-- DAFTAR CHANGE REQUESTS -->
            <div class="space-y-4">
                @forelse($project->changeRequests as $cr)
                    <div class="p-5 rounded-lg border border-slate-200/80 bg-surface space-y-3">
                        <div class="flex items-start justify-between gap-4">
                            <div>
                                <div class="flex items-center gap-2">
                                    <span class="px-2.5 py-0.5 text-xs font-bold rounded-md uppercase
                                        {{ $cr->type === 'budget' ? 'bg-emerald-100 text-emerald-800' : 'bg-blue-100 text-blue-800' }}">
                                        Perubahan {{ $cr->type }}
                                    </span>
                                    <span class="px-2.5 py-0.5 text-xs font-bold rounded-md border
                                        @if($cr->status === 'approved') bg-emerald-50 text-emerald-700 border-emerald-300
                                        @elseif($cr->status === 'rejected') bg-rose-50 text-rose-700 border-rose-200
                                        @else bg-orange-50 text-brand-orange border-orange-200 @endif">
                                        {{ ucfirst($cr->status) }}
                                    </span>
                                </div>
                                <h4 class="text-sm font-bold text-text-main mt-1.5">"{{ $cr->reason }}"</h4>
                                <p class="text-xs text-slate-500">Diajukan oleh: {{ $cr->requester->name }} • {{ $cr->created_at->translatedFormat('d M Y, H:i') }}</p>
                            </div>

                            @if($cr->attachment_url)
                                <a href="{{ $cr->attachment_url }}" target="_blank" class="px-3 py-1.5 text-xs font-semibold rounded-md bg-slate-100 hover:bg-slate-200 text-slate-700 transition shrink-0 flex items-center gap-1">
                                    <span>Unduh Lampiran</span>
                                    <span>📎</span>
                                </a>
                            @endif
                        </div>

                        <!-- RINCIAN PERUBAHAN ANGGARAN -->
                        @if($cr->type === 'budget')
                            <div class="p-3 bg-emerald-50/50 rounded-lg border border-emerald-200/80 text-xs grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                                <div>
                                    <span class="text-slate-400 block text-[10px] uppercase font-semibold">Penyesuaian:</span>
                                    <strong class="{{ $cr->change_kind === 'tambah' ? 'text-emerald-700' : 'text-rose-700' }}">
                                        {{ $cr->change_kind === 'tambah' ? '+' : '-' }} Rp {{ number_format((float) $cr->amount, 0, ',', '.') }}
                                    </strong>
                                </div>
                                <div>
                                    <span class="text-slate-400 block text-[10px] uppercase font-semibold">Anggaran Awal:</span>
                                    <strong>Rp {{ number_format((float) ($cr->old_value['budget'] ?? 0), 0, ',', '.') }}</strong>
                                </div>
                                <div>
                                    <span class="text-slate-400 block text-[10px] uppercase font-semibold">Usulan Anggaran Baru:</span>
                                    <strong class="text-emerald-800">Rp {{ number_format((float) ($cr->new_value['budget'] ?? 0), 0, ',', '.') }}</strong>
                                </div>
                            </div>
                        @elseif(!empty($cr->new_value['target_type']))
                            <!-- RINCIAN TARGET JIKA TERIKAT BASELINE (TASK ATAU MILESTONE) -->
                            <div class="p-3 bg-blue-50/50 rounded-lg border border-blue-200/80 text-xs space-y-2">
                                <div class="flex items-center justify-between">
                                    <div class="flex items-center gap-2">
                                        <span class="font-extrabold text-logo-blue">
                                            Target: {{ ucfirst($cr->new_value['target_type']) }} — "{{ $cr->old_value['title'] ?? ($cr->new_value['title'] ?? '-') }}"
                                        </span>
                                    </div>
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold {{ ($cr->new_value['target_action'] ?? 'edit') === 'delete' ? 'bg-rose-100 text-rose-800 border border-rose-200' : 'bg-blue-100 text-logo-blue border border-blue-200' }}">
                                        {{ ($cr->new_value['target_action'] ?? 'edit') === 'delete' ? '⚠️ Permohonan Penghapusan' : '🔄 Permohonan Revisi Rincian' }}
                                    </span>
                                </div>

                                @if(($cr->new_value['target_action'] ?? 'edit') !== 'delete')
                                    <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-2.5 pt-2 border-t border-blue-200/60 text-[11px] text-slate-700">
                                        <div>
                                            <span class="text-slate-400 block text-[10px] uppercase font-semibold">Judul Usulan:</span>
                                            <strong>{{ $cr->new_value['title'] ?? '-' }}</strong>
                                        </div>
                                        <div>
                                            <span class="text-slate-400 block text-[10px] uppercase font-semibold">Tenggat Usulan:</span>
                                            <strong>
                                                {{ !empty($cr->new_value['start_date']) ? \Carbon\Carbon::parse($cr->new_value['start_date'])->translatedFormat('d M Y') : '-' }} s/d {{ !empty($cr->new_value['end_date']) ? \Carbon\Carbon::parse($cr->new_value['end_date'])->translatedFormat('d M Y') : '-' }}
                                            </strong>
                                        </div>
                                        @if(!empty($cr->new_value['assigned_to']))
                                            @php $assigneeUser = \App\Models\User::find($cr->new_value['assigned_to']); @endphp
                                            <div>
                                                <span class="text-slate-400 block text-[10px] uppercase font-semibold">PJ Usulan:</span>
                                                <strong>{{ $assigneeUser ? $assigneeUser->name : '-' }}</strong>
                                            </div>
                                        @endif
                                    </div>
                                    @if(!empty($cr->new_value['description']))
                                        <div class="pt-1 text-[11px] text-slate-600">
                                            <span class="text-slate-400 block text-[10px] uppercase font-semibold">Deskripsi:</span>
                                            <span>{{ $cr->new_value['description'] }}</span>
                                        </div>
                                    @endif
                                @else
                                    <p class="text-rose-700 text-[11px] italic">
                                        * Jika disetujui PO, {{ $cr->new_value['target_type'] }} ini akan dihapus dari jadwal proyek dan snapshot versi jadwal baru akan otomatis disimpan.
                                    </p>
                                @endif
                            </div>
                        @else
                            <!-- RINCIAN PERUBAHAN DURASI & MILESTONE TERPADU -->
                            <div class="p-3 bg-blue-50/50 rounded-lg border border-blue-200/80 text-xs space-y-2.5">
                                @if(!empty($cr->new_value['milestone_changes']) && is_array($cr->new_value['milestone_changes']))
                                    <div class="space-y-1.5">
                                        <span class="text-slate-500 block text-[10px] uppercase font-bold">Penyesuaian Jadwal Milestone ({{ count($cr->new_value['milestone_changes']) }} Item):</span>
                                        <div class="divide-y divide-blue-100 rounded-md border border-blue-200/70 bg-white overflow-hidden">
                                            @foreach($cr->new_value['milestone_changes'] as $mc)
                                                <div class="px-3 py-2 flex flex-col sm:flex-row sm:items-center justify-between gap-1 text-[11px]">
                                                    <strong class="text-text-main">{{ $mc['title'] ?? 'Milestone' }}</strong>
                                                    <div class="text-slate-600 shrink-0">
                                                        <span>
                                                            {{ !empty($mc['old_start_date']) ? \Carbon\Carbon::parse($mc['old_start_date'])->translatedFormat('d M Y') : '-' }} s/d {{ !empty($mc['old_end_date']) ? \Carbon\Carbon::parse($mc['old_end_date'])->translatedFormat('d M Y') : '-' }}
                                                        </span>
                                                        <span class="mx-1 text-slate-400">&rarr;</span>
                                                        <strong class="text-logo-blue">
                                                            {{ !empty($mc['start_date']) ? \Carbon\Carbon::parse($mc['start_date'])->translatedFormat('d M Y') : '-' }} s/d {{ !empty($mc['end_date']) ? \Carbon\Carbon::parse($mc['end_date'])->translatedFormat('d M Y') : '-' }}
                                                        </strong>
                                                    </div>
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>
                                @endif
                                @if(!empty($cr->new_value['estimated_duration']) || !empty($cr->new_value['target_end_date']))
                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 text-[11px] text-slate-700">
                                        <div>
                                            <span class="text-slate-400 block text-[10px] uppercase font-semibold">Durasi Pengerjaan Total:</span>
                                            <strong>{{ (int) ($cr->old_value['estimated_duration'] ?? 0) }} Hari</strong>
                                            <span class="mx-1 text-slate-400">&rarr;</span>
                                            <strong class="text-logo-blue">{{ (int) ($cr->new_value['estimated_duration'] ?? 0) }} Hari</strong>
                                        </div>
                                        <div>
                                            <span class="text-slate-400 block text-[10px] uppercase font-semibold">Target Selesai Proyek:</span>
                                            <strong>{{ !empty($cr->old_value['target_end_date']) ? \Carbon\Carbon::parse($cr->old_value['target_end_date'])->translatedFormat('d M Y') : '-' }}</strong>
                                            <span class="mx-1 text-slate-400">&rarr;</span>
                                            <strong class="text-logo-blue">{{ !empty($cr->new_value['target_end_date']) ? \Carbon\Carbon::parse($cr->new_value['target_end_date'])->translatedFormat('d M Y') : '-' }}</strong>
                                        </div>
                                    </div>
                                @endif
                                @if(!empty($cr->new_value['description']))
                                    <div class="pt-1 border-t border-blue-200/60 text-[11px] text-slate-700">
                                        <span class="text-slate-400 block text-[10px] uppercase font-semibold">Rincian Perubahan:</span>
                                        <span>{{ $cr->new_value['description'] }}</span>
                                    </div>
                                @endif
                                @if(!empty($cr->new_value['impact']))
                                    <div class="text-[11px] text-slate-600">
                                        <span class="text-slate-400 block text-[10px] uppercase font-semibold">Analisis Dampak:</span>
                                        <span>{{ $cr->new_value['impact'] }}</span>
                                    </div>
                                @endif
                            </div>
                        @endif

                        @if($cr->review_notes)
                            <div class="text-xs text-text-main bg-page p-2.5 rounded-md border border-slate-200/60">
                                <strong>Catatan Review PO:</strong> {{ $cr->review_notes }}
                            </div>
                        @endif

                        <!-- FORM REVIEW PO JIKA STATUS PENDING -->
                        @if((Auth::id() === $project->po_id || Auth::user()->isSuperAdmin()) && $cr->status === 'pending')
                            <form method="POST" action="{{ route('change_requests.review', $cr) }}" class="pt-3 border-t border-slate-100 flex flex-wrap items-center gap-3">
                                @csrf
                                <input type="text" name="review_notes" placeholder="Catatan persetujuan / penolakan..." class="flex-1 px-3 py-1.5 text-xs border rounded-md bg-white outline-none">
                                <button type="submit" name="status" value="approved" class="px-4 py-1.5 rounded-md bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs transition">
                                    ✓ Setujui Perubahan
                                </button>
                                <button type="submit" name="status" value="rejected" class="px-4 py-1.5 rounded-md bg-rose-600 hover:bg-rose-700 text-white font-bold text-xs transition">
                                    ✕ Tolak
                                </button>
                            </form>
                        @endif
                    </div>
                @empty
                    <div class="bg-page rounded-lg border border-dashed border-slate-200">
                        <x-empty-state icon="task" title="Belum ada permohonan perubahan" description="Permohonan perubahan jadwal atau anggaran dari tim akan tampil di sini." />
                    </div>
                @endforelse
            </div>
        </div>
    </div>

    <!-- ============================================================== -->
    <!-- SECTION 4: DISKUSI & CATATAN PENDUKUNG                         -->
    <!-- ============================================================== -->
    <div id="tab-comments" class="tab-content hidden space-y-6">
        <div class="bg-surface rounded-xl border border-slate-200/80 p-6 shadow-xs space-y-6">
            <div>
                <h3 class="font-extrabold text-base text-logo-blue">Catatan & Forum Diskusi Proyek</h3>
                <p class="text-xs text-slate-500">Kanal koordinasi internal dan unggah file referensi pendukung.</p>
            </div>

            @if(!$project->isReadOnly())
                <form method="POST" action="{{ route('comments.store', $project) }}" enctype="multipart/form-data" class="space-y-3 bg-page p-4 rounded-lg border border-slate-200/80">
                    @csrf
                    <div>
                        <label class="block text-xs font-semibold text-text-main mb-1">Tulis Catatan / Diskusi Baru</label>
                        <textarea name="body" rows="2" required placeholder="Tuliskan catatan kemajuan atau instruksi..." class="w-full p-2.5 text-xs rounded-md border border-slate-300 bg-white outline-none focus:border-accent"></textarea>
                    </div>
                    <div class="flex items-center justify-between gap-4">
                        <input type="file" name="attachment" class="text-xs text-slate-500">
                        <button type="submit" class="px-4 py-2 bg-accent hover:bg-accent-hover text-white font-bold text-xs rounded-md transition shrink-0 flex items-center gap-1.5">
                            <span>Kirim Catatan</span>
                            <span>&rarr;</span>
                        </button>
                    </div>
                </form>
            @endif

            <div class="space-y-3">
                @forelse($project->comments as $comment)
                    <div class="p-4 rounded-lg border border-slate-200/80 bg-surface flex items-start gap-3">
                        <div class="w-8 h-8 rounded-md bg-primary/10 font-bold text-primary flex items-center justify-center text-xs shrink-0">
                            {{ substr($comment->user->name, 0, 1) }}
                        </div>
                        <div class="space-y-1 flex-1">
                            <div class="flex items-center justify-between">
                                <h4 class="text-xs font-bold text-text-main">{{ $comment->user->name }} <span class="font-normal text-slate-400">({{ $comment->user->roleLabel() }})</span></h4>
                                <span class="text-[11px] text-slate-400">{{ $comment->created_at->diffForHumans() }}</span>
                            </div>
                            <p class="text-xs text-text-main leading-relaxed">{{ $comment->body }}</p>
                            @if($comment->attachment_url)
                                <a href="{{ $comment->attachment_url }}" target="_blank" class="inline-flex items-center gap-1 text-[11px] font-semibold text-accent hover:underline pt-1">
                                    📎 {{ $comment->attachment_name ?? 'Lampiran Dokumen' }}
                                </a>
                            @endif
                        </div>
                    </div>
                @empty
                    <div class="bg-page rounded-lg border border-dashed border-slate-200">
                        <x-empty-state icon="document" title="Belum ada diskusi atau catatan" description="Mulai koordinasi tim atau unggah berkas referensi di formulir di atas." />
                    </div>
                @endforelse
            </div>
        </div>
    </div>
    @endif

</div>

@include('schedules._baseline_history_modal', ['project' => $project])

<!-- SCRIPT SWITCH TAB DENGAN SMOOTH STYLING DISVA -->
<script>
    function switchTab(tabId) {
        const activeContent = document.getElementById('tab-' + tabId);
        if (!activeContent) return false;

        document.querySelectorAll('.tab-content').forEach(el => el.classList.add('hidden'));
        document.querySelectorAll('.tab-btn').forEach(btn => {
            btn.classList.remove('border-accent', 'text-accent');
            btn.classList.add('border-transparent', 'text-slate-500');
        });

        const activeBtn = document.getElementById('btn-tab-' + tabId);
        activeContent.classList.remove('hidden');
        if (activeBtn) {
            activeBtn.classList.remove('border-transparent', 'text-slate-500');
            activeBtn.classList.add('border-accent', 'text-accent');
        }
        return true;
    }

    function toggleCRFields(type) {
        const budgetFields = document.getElementById('cr-budget-fields');
        const schedFields = document.getElementById('cr-schedule-fields');
        const submitBtn = document.getElementById('cr-submit-btn');
        if (type === 'budget') {
            budgetFields.classList.remove('hidden');
            schedFields.classList.add('hidden');
            if (submitBtn) submitBtn.disabled = false;
        } else {
            budgetFields.classList.add('hidden');
            schedFields.classList.remove('hidden');
            if (submitBtn) submitBtn.disabled = submitBtn.dataset.lockedSchedule === '1';
        }
    }

    function updateCrDurationBadge() {
        const durInput = document.getElementById('cr-proposed-duration');
        const badge = document.getElementById('cr-duration-diff-badge');
        if (!durInput || !badge) return;

        const baseDur = parseInt(durInput.dataset.baseDuration || '0', 10);
        const newDur = parseInt(durInput.value || '0', 10);

        badge.classList.add('hidden');
        if (baseDur > 0 && newDur > 0 && newDur !== baseDur) {
            const diff = newDur - baseDur;
            badge.textContent = (diff > 0 ? `+${diff}` : `${diff}`) + ' Hari';
            badge.classList.remove('hidden');
        }
    }

    function syncProposedTargetEnd() {
        const durInput = document.getElementById('cr-proposed-duration');
        const targetInput = document.getElementById('cr-proposed-target-end');
        if (!durInput || !targetInput) return;

        const baseDur = parseInt(durInput.dataset.baseDuration || '0', 10);
        const baseTarget = targetInput.dataset.baseTargetEnd || '';
        const newDur = parseInt(durInput.value || '0', 10);

        if (baseDur > 0 && baseTarget && newDur > 0 && targetInput.dataset.manualEdit !== '1') {
            const deltaDays = newDur - baseDur;
            const date = new Date(baseTarget + 'T00:00:00Z');
            if (!Number.isNaN(date.getTime())) {
                date.setUTCDate(date.getUTCDate() + deltaDays);
                targetInput.value = date.toISOString().slice(0, 10);
            }
        }
        updateCrDurationBadge();
    }

    function recalcUnifiedScheduleFromMilestones() {
        const container = document.getElementById('cr-milestone-rows');
        const durInput = document.getElementById('cr-proposed-duration');
        const targetInput = document.getElementById('cr-proposed-target-end');
        if (!container) return;

        const baseDur = parseInt(durInput?.dataset?.baseDuration || '0', 10);
        const baseTarget = targetInput?.dataset?.baseTargetEnd || '';

        let minStart = null;
        let maxEnd = null;
        let anyChanged = false;

        container.querySelectorAll('.cr-ms-row').forEach((row) => {
            const startInput = row.querySelector('.cr-ms-start');
            const endInput = row.querySelector('.cr-ms-end');
            const badge = row.querySelector('.cr-ms-changed-badge');
            if (!startInput || !endInput) return;

            endInput.setCustomValidity('');
            if (startInput.value) {
                endInput.min = startInput.value;
                if (endInput.value && endInput.value < startInput.value) {
                    endInput.setCustomValidity('Tanggal selesai milestone tidak boleh lebih awal dari tanggal mulai.');
                }
                if (!minStart || startInput.value < minStart) minStart = startInput.value;
            }
            if (endInput.value) {
                if (!maxEnd || endInput.value > maxEnd) maxEnd = endInput.value;
            }

            const changed = startInput.value !== (row.dataset.origStart || '') || endInput.value !== (row.dataset.origEnd || '');
            if (changed) anyChanged = true;
            row.classList.toggle('bg-blue-50/50', changed);
            badge?.classList.toggle('hidden', !changed);
        });

        if (anyChanged && minStart && maxEnd) {
            const spanDays = Math.round((Date.parse(maxEnd) - Date.parse(minStart)) / 86400000);
            if (durInput) {
                durInput.value = baseDur > 0 ? Math.max(baseDur, spanDays) : spanDays;
            }
            if (targetInput) {
                targetInput.value = (!baseTarget || maxEnd > baseTarget) ? maxEnd : baseTarget;
                targetInput.dataset.manualEdit = '0';
            }
        } else if (!anyChanged) {
            if (durInput && baseDur > 0) durInput.value = baseDur;
            if (targetInput && baseTarget) {
                targetInput.value = baseTarget;
                targetInput.dataset.manualEdit = '0';
            }
        }
        updateCrDurationBadge();
    }

    let milestoneIndex = {{ max(1, count(old('milestones', [[]]))) }};
    function addMilestoneRow() {
        const container = document.getElementById('milestones-container');
        if (!container) return;
        const targetEnd = container.dataset.targetEnd || '';
        const maxAttr = targetEnd ? `max="${targetEnd}"` : '';
        const row = document.createElement('div');
        row.className = 'milestone-row bg-white p-3.5 rounded-lg border border-slate-200 grid grid-cols-1 sm:grid-cols-12 gap-3 items-end';
        row.innerHTML = `
            <div class="sm:col-span-5">
                <label class="block text-[11px] font-semibold text-slate-700 mb-1">Judul Milestone <span class="text-rose-500">*</span></label>
                <input type="text" name="milestones[${milestoneIndex}][title]" required placeholder="Contoh: Milestone ${milestoneIndex + 1}: Pengerjaan Modul"
                    class="w-full px-2.5 py-1.5 text-xs border rounded-md outline-none">
            </div>
            <div class="sm:col-span-3">
                <label class="block text-[11px] font-semibold text-slate-700 mb-1">Mulai <span class="text-rose-500">*</span></label>
                <input type="date" name="milestones[${milestoneIndex}][start_date]" required ${maxAttr} onchange="validateBiddingMilestones()" class="milestone-start-input w-full px-2 py-1.5 text-xs border rounded-md outline-none">
            </div>
            <div class="sm:col-span-3">
                <label class="block text-[11px] font-semibold text-slate-700 mb-1">Selesai <span class="text-rose-500">*</span></label>
                <input type="date" name="milestones[${milestoneIndex}][end_date]" required ${maxAttr} onchange="validateBiddingMilestones()" class="milestone-end-input w-full px-2 py-1.5 text-xs border rounded-md outline-none">
            </div>
            <div class="sm:col-span-1 text-right">
                <button type="button" onclick="this.closest('.milestone-row').remove(); validateBiddingMilestones();" class="p-1.5 text-rose-500 hover:text-rose-700 text-xs font-bold" title="Hapus Baris">✕</button>
            </div>
        `;
        container.appendChild(row);
        milestoneIndex++;
        validateBiddingMilestones();
    }

    function validateBiddingMilestones() {
        const container = document.getElementById('milestones-container');
        const durationInput = document.getElementById('bid-offered-duration');
        const summaryEl = document.getElementById('bidding-milestone-summary');
        if (!container || !summaryEl) return;

        const targetEnd = container.dataset.targetEnd || '';
        const offeredDays = durationInput && durationInput.value ? Number(durationInput.value) : 0;

        let minStart = null;
        let maxEnd = null;
        let lastEndInput = null;
        let invalidTarget = false;

        container.querySelectorAll('.milestone-row').forEach((row) => {
            const startInput = row.querySelector('.milestone-start-input');
            const endInput = row.querySelector('.milestone-end-input');
            if (!startInput || !endInput) return;

            startInput.setCustomValidity('');
            endInput.setCustomValidity('');

            if (startInput.value) {
                endInput.min = startInput.value;
                if (endInput.value && endInput.value < startInput.value) {
                    endInput.setCustomValidity('Tanggal selesai milestone tidak boleh lebih awal dari tanggal mulai.');
                }
                if (!minStart || startInput.value < minStart) minStart = startInput.value;
            } else {
                endInput.removeAttribute('min');
            }

            if (endInput.value) {
                lastEndInput = endInput;
                if (!maxEnd || endInput.value > maxEnd) maxEnd = endInput.value;
            }

            if (targetEnd) {
                if (startInput.value && startInput.value > targetEnd) {
                    startInput.setCustomValidity(`Tanggal mulai tidak boleh melewati target proyek (${targetEnd}).`);
                    invalidTarget = true;
                }
                if (endInput.value && endInput.value > targetEnd) {
                    endInput.setCustomValidity(`Tanggal selesai tidak boleh melewati target proyek (${targetEnd}).`);
                    invalidTarget = true;
                }
            }
        });

        if (minStart && maxEnd) {
            const spanDays = Math.round((Date.parse(maxEnd) - Date.parse(minStart)) / 86400000);
            const exceedsDuration = offeredDays > 0 && spanDays > offeredDays;

            if (exceedsDuration && lastEndInput) {
                lastEndInput.setCustomValidity(`Rentang total milestone (${spanDays} hari) melebihi estimasi durasi (${offeredDays} hari).`);
            }

            summaryEl.classList.remove('hidden', 'bg-emerald-50', 'text-emerald-700', 'border-emerald-200', 'bg-rose-50', 'text-rose-700', 'border-rose-200');
            if (exceedsDuration || invalidTarget) {
                summaryEl.classList.add('bg-rose-50', 'text-rose-700', 'border-rose-200');
                summaryEl.textContent = invalidTarget
                    ? `Melebihi target proyek (${targetEnd})`
                    : `Rentang ${spanDays} hari > batas ${offeredDays} hari!`;
            } else {
                summaryEl.classList.add('bg-emerald-50', 'text-emerald-700', 'border-emerald-200');
                summaryEl.textContent = offeredDays > 0
                    ? `Rentang milestone: ${spanDays} / ${offeredDays} hari`
                    : `Rentang milestone: ${spanDays} hari`;
            }
        } else {
            summaryEl.classList.add('hidden');
        }
    }

    // Support direct hash loading if present
    document.addEventListener('DOMContentLoaded', () => {
        validateBiddingMilestones();
        const crDurationInput = document.getElementById('cr-proposed-duration');
        const crTargetInput = document.getElementById('cr-proposed-target-end');
        crDurationInput?.addEventListener('input', syncProposedTargetEnd);
        crTargetInput?.addEventListener('input', () => { crTargetInput.dataset.manualEdit = '1'; });
        document.querySelectorAll('#cr-milestone-rows .cr-ms-start, #cr-milestone-rows .cr-ms-end').forEach((inp) => {
            inp.addEventListener('change', recalcUnifiedScheduleFromMilestones);
        });
        recalcUnifiedScheduleFromMilestones();
        const hash = window.location.hash.replace('#', '');
        if (hash === 'documents' || hash === 'changes' || hash === 'comments' || hash === 'detail') {
            if (!switchTab(hash) && hash === 'documents') {
                document.getElementById('bidding-section')?.scrollIntoView({ behavior: 'smooth' });
            }
        } else if (hash === 'bidding-form-wrapper') {
            const formWrapper = document.getElementById('bidding-form-wrapper');
            if (formWrapper) {
                formWrapper.classList.remove('hidden');
                formWrapper.scrollIntoView({ behavior: 'smooth' });
            } else {
                document.getElementById('bidding-section')?.scrollIntoView({ behavior: 'smooth' });
            }
        } else if (hash === 'bidding-section') {
            document.getElementById('bidding-section')?.scrollIntoView({ behavior: 'smooth' });
        }
    });
</script>
@endsection
