@extends('layouts.app')

@section('page_title', 'Dashboard Project Owner')

@section('content')
<div class="space-y-8">
    <!-- HEADER ACTION DISVA PRIMARY HERO -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 bg-primary p-6 rounded-xl text-white shadow-xs">
        <div>
            <h2 class="text-xl font-black tracking-wide">Selamat Datang, {{ Auth::user()->name }}</h2>
            <p class="text-xs text-blue-100/90 mt-1 max-w-2xl leading-relaxed">
                Anda memiliki wewenang mengelola tender proyek, menetapkan PM pemenang, menyetujui dokumen formal (Charter, Kontrak, & BAST), serta memantau perkembangan deliverables secara READ-ONLY.
            </p>
        </div>
        <a href="{{ route('projects.create') }}" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-md bg-accent hover:bg-accent-hover text-white font-bold text-xs shadow-sm transition shrink-0">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
            <span>Buat Proyek Baru</span>
            <span>&rarr;</span>
        </a>
    </div>

    <!-- STATS CARDS -->
    <div class="grid grid-cols-1 md:grid-cols-4 gap-5">
        <div class="bg-surface p-5 rounded-xl border border-slate-200/80 shadow-xs">
            <p class="text-xs font-bold text-slate-400 uppercase tracking-wider">Total Proyek Saya</p>
            <h3 class="text-2xl font-black text-logo-blue mt-1">{{ $myProjects->count() }}</h3>
            <p class="text-[11px] text-slate-500 mt-2">Dosen Pemilik Tender</p>
        </div>

        <div class="bg-surface p-5 rounded-xl border border-slate-200/80 shadow-xs">
            <p class="text-xs font-bold text-accent uppercase tracking-wider">Tahap Bidding</p>
            <h3 class="text-2xl font-black text-accent mt-1">{{ $openBiddingProjects->count() }}</h3>
            <p class="text-[11px] text-slate-500 mt-2">Tender sedang menerima proposal</p>
        </div>

        <div class="bg-surface p-5 rounded-xl border border-slate-200/80 shadow-xs">
            <p class="text-xs font-bold text-blue-600 uppercase tracking-wider">Pengerjaan Aktif</p>
            <h3 class="text-2xl font-black text-blue-800 mt-1">{{ $onGoingProjects->count() }}</h3>
            <p class="text-[11px] text-slate-500 mt-2">On Going / Planning / Handover</p>
        </div>

        <div class="bg-surface p-5 rounded-xl border border-slate-200/80 shadow-xs">
            <p class="text-xs font-bold text-emerald-700 uppercase tracking-wider">Proyek Selesai</p>
            <h3 class="text-2xl font-black text-emerald-800 mt-1">{{ $completedProjects->count() }}</h3>
            <p class="text-[11px] text-slate-500 mt-2">Arsip Portofolio & BAST Resmi</p>
        </div>
    </div>

    <!-- APPROVAL & REVIEW QUEUE (HIGHLIGHT FASE 1 & FASE 2) -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        
        <!-- PROPOSAL MASUK MENUNGGU REVIEW (FASE 1) -->
        <div class="bg-surface rounded-xl border border-slate-200/80 shadow-xs overflow-hidden">
            <div class="p-4 border-b border-slate-100 flex items-center justify-between bg-page">
                <div class="flex items-center gap-2">
                    <span class="w-2.5 h-2.5 rounded-full bg-brand-orange animate-pulse"></span>
                    <h3 class="font-extrabold text-logo-blue text-xs uppercase tracking-wider">Proposal Masuk Butuh Penilaian (Fase 1)</h3>
                </div>
                <span class="px-2 py-0.5 text-xs font-bold bg-brand-orange text-white rounded-full">{{ $pendingProposals->count() }}</span>
            </div>
            <div class="divide-y divide-slate-100 max-h-80 overflow-y-auto">
                @forelse($pendingProposals as $prop)
                    <div class="p-4 hover:bg-slate-50 transition">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <span class="text-xs font-bold text-accent">{{ $prop->project?->title ?? 'Proyek' }}</span>
                                <h4 class="text-sm font-bold text-text-main mt-0.5">PM: {{ $prop->pm?->name ?? '-' }}</h4>
                                <p class="text-xs text-slate-400 mt-1">Diajukan: {{ $prop->created_at->translatedFormat('d M Y, H:i') }}</p>
                            </div>
                            <div class="text-right shrink-0">
                                @if($prop->latestDocument)
                                    <a href="{{ route('documents.download', $prop->latestDocument) }}" class="inline-flex items-center gap-1 px-2.5 py-1 text-xs font-semibold rounded-md bg-slate-100 hover:bg-slate-200 text-slate-700 transition">
                                        Unduh Dokumen (v{{ $prop->latestDocument->version }}) 
                                    </a>
                                @endif
                                @if($prop->project)
                                    <a href="{{ route('projects.show', $prop->project) }}#documents" class="block mt-2 text-xs font-bold text-accent hover:underline">
                                        Cek Detail &rarr;
                                    </a>
                                @endif
                            </div>
                        </div>
                    </div>
                @empty
                    <x-empty-state icon="document" title="Belum ada proposal menunggu review" description="Proposal dari calon PM pada tahap Open Bidding akan muncul di sini." />
                @endforelse
            </div>
        </div>

        <!-- PERMOHONAN PERUBAHAN JADWAL & DANA MENUNGGU (FASE 2) -->
        <div class="bg-surface rounded-xl border border-slate-200/80 shadow-xs overflow-hidden">
            <div class="p-4 border-b border-slate-100 flex items-center justify-between bg-page">
                <div class="flex items-center gap-2">
                    <span class="w-2.5 h-2.5 rounded-full bg-accent"></span>
                    <h3 class="font-extrabold text-logo-blue text-xs uppercase tracking-wider">Permohonan Perubahan / CR Menunggu (Fase 2)</h3>
                </div>
                <span class="px-2 py-0.5 text-xs font-bold bg-accent text-white rounded-full">{{ $pendingChangeRequests->count() }}</span>
            </div>
            <div class="divide-y divide-slate-100 max-h-80 overflow-y-auto">
                @forelse($pendingChangeRequests as $cr)
                    <div class="p-4 hover:bg-slate-50 transition">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <span class="px-2 py-0.5 text-[10px] font-bold uppercase rounded-md {{ $cr->type === 'budget' ? 'bg-emerald-100 text-emerald-800' : 'bg-blue-100 text-blue-800' }}">
                                    Perubahan {{ $cr->type }}
                                </span>
                                <h4 class="text-xs font-bold text-text-main mt-1">{{ $cr->project?->title ?? 'Proyek' }}</h4>
                                <p class="text-xs text-slate-600 mt-1 line-clamp-2">"{{ $cr->reason }}"</p>
                                <p class="text-[11px] text-slate-400 mt-1">Diajukan oleh: {{ $cr->requester?->name ?? '-' }}</p>
                            </div>
                            @if($cr->project)
                                <a href="{{ route('projects.show', $cr->project) }}#changes" class="shrink-0 px-3 py-1.5 rounded-md border border-accent text-accent hover:bg-accent hover:text-white font-bold text-xs transition">
                                    Putuskan &rarr;
                                </a>
                            @endif
                        </div>
                    </div>
                @empty
                    <x-empty-state icon="task" title="Tidak ada permohonan CR menunggu" description="Permohonan perubahan jadwal atau dana dari PM akan muncul di sini." />
                @endforelse
            </div>
        </div>

    </div>

    <!-- PROYEK SAYA (TABEL / CARD) -->
    <div class="bg-surface rounded-xl border border-slate-200/80 shadow-xs overflow-hidden">
        <div class="p-5 border-b border-slate-100 flex items-center justify-between">
            <div>
                <h3 class="font-extrabold text-logo-blue text-sm uppercase tracking-wider">Proyek Kelolaan Saya</h3>
                <p class="text-xs text-slate-500">Pantau progres deliverables dan tonggak capaian (milestone)</p>
            </div>
        </div>
        <div class="divide-y divide-slate-100">
            @forelse($myProjects as $proj)
                <div class="p-5 hover:bg-slate-50/80 transition flex flex-col md:flex-row md:items-center justify-between gap-4">
                    <div class="space-y-1">
                        <div class="flex items-center gap-2">
                            <span class="px-2.5 py-0.5 text-xs font-bold rounded-md border {{ $proj->statusBadge()['class'] }}">
                                {{ $proj->statusBadge()['text'] }}
                            </span>
                            <span class="text-xs text-slate-400">Budget: Rp {{ number_format($proj->budget, 0, ',', '.') }}</span>
                        </div>
                        <h4 class="text-base font-extrabold text-logo-blue">
                            <a href="{{ route('projects.show', $proj) }}" class="hover:text-accent transition">{{ $proj->title }}</a>
                        </h4>
                        <p class="text-xs text-slate-500">
                            PM: <strong class="text-text-main">{{ $proj->pm ? $proj->pm->name : 'Belum Ditentukan' }}</strong> • 
                            Durasi: {{ $proj->estimated_duration }} Hari
                        </p>
                    </div>

                    <!-- Progress Bar & Actions -->
                    <div class="flex items-center gap-4 min-w-[220px]">
                        <x-progress-bar :value="$proj->calculateOverallProgress()" label="Progres Capaian" class="w-full" />
                        <div class="flex items-center gap-1.5 shrink-0">
                            @if($proj->status === 'draft')
                                <a href="{{ route('projects.edit', $proj) }}" class="p-2 rounded-md border border-blue-200 bg-blue-50 text-blue-700 hover:bg-blue-600 hover:text-white font-bold text-xs transition" title="Edit Draf">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                </a>
                                <form method="POST" action="{{ route('projects.destroy', $proj) }}" class="inline"
                                    onsubmit="return confirm('Hapus draf proyek \'{{ addslashes($proj->title) }}\'?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="p-2 rounded-md border border-rose-200 bg-rose-50 text-rose-600 hover:bg-rose-600 hover:text-white font-bold text-xs transition" title="Hapus Draf">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                    </button>
                                </form>
                            @endif
                            <a href="{{ route('projects.show', $proj) }}" class="px-3.5 py-2 rounded-md border border-accent text-accent hover:bg-accent hover:text-white active:scale-95 font-bold text-xs transition flex items-center gap-1">
                                <span>Detail</span>
                                <span>&rarr;</span>
                            </a>
                        </div>
                    </div>
                </div>
            @empty
                <x-empty-state
                    icon="folder"
                    title="Anda belum membuat proyek"
                    description="Mulai proyek baru untuk membuka tender bidding kepada calon Project Manager."
                    actionLabel="Buat Proyek Baru"
                    :actionUrl="route('projects.create')"
                />
            @endforelse
        </div>
    </div>
</div>
@endsection
