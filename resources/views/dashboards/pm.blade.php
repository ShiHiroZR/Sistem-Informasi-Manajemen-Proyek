@extends('layouts.app')

@section('page_title', 'Dashboard Project Manager')

@section('content')
<div class="space-y-8">
    <!-- WELCOME CARD DISVA PRIMARY HERO -->
    <div class="bg-primary p-6 rounded-xl text-white shadow-xs flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <h2 class="text-xl font-black tracking-wide">Halo, {{ Auth::user()->name }} (Project Manager)</h2>
            <p class="text-xs text-blue-100/90 mt-1 max-w-2xl leading-relaxed">
                Kelola seluruh siklus proyek pengerjaan: dari pengajuan tender proposal, penyusunan charter, pembagian peran anggota tim, manajemen baseline jadwal & Kanban, hingga serah terima BAST resmi.
            </p>
        </div>
        <div class="flex items-center gap-3 shrink-0">
            <a href="{{ route('projects.index', ['status' => 'open_bidding']) }}" class="px-4 py-2.5 rounded-md bg-accent hover:bg-accent-hover text-white font-bold text-xs shadow-sm transition flex items-center gap-1.5">
                <span>Lihat Proyek Bidding</span>
                <span>&rarr;</span>
            </a>
        </div>
    </div>

    <!-- PROYEK YANG DIPIMPIN SAAT INI -->
    <div>
        <div class="flex items-center justify-between mb-4">
            <div>
                <h3 class="text-base font-extrabold text-logo-blue uppercase tracking-wider">Proyek yang Anda Pimpin</h3>
                <p class="text-xs text-slate-500">Proyek aktif di mana Anda dipercaya sebagai Project Manager</p>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            @forelse($myLedProjects as $proj)
                <div class="bg-surface rounded-xl border border-slate-200/80 p-6 shadow-xs flex flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between gap-2 mb-2">
                            <span class="px-2.5 py-0.5 text-xs font-bold rounded-md border {{ $proj->statusBadge()['class'] }}">
                                {{ $proj->statusBadge()['text'] }}
                            </span>
                            <span class="text-xs font-extrabold text-emerald-700">Rp {{ number_format($proj->budget, 0, ',', '.') }}</span>
                        </div>

                        <h4 class="text-lg font-extrabold text-logo-blue mb-1">
                            <a href="{{ route('projects.show', $proj) }}" class="hover:text-accent transition">{{ $proj->title }}</a>
                        </h4>
                        <p class="text-xs text-slate-500 mb-4">Product Owner (Dosen): <strong class="text-text-main">{{ $proj->po->name }}</strong></p>

                        <!-- Progres Task -->
                        <x-progress-bar :value="$proj->calculateOverallProgress()" label="Progres Capaian Task" class="mb-5" />

                        <!-- Mini checklist alur (SVG semantik) -->
                        @php
                            $charterOk = $proj->charterApproval && $proj->charterApproval->status === 'approved';
                            $teamCount = $proj->teamMembers()->where('status', 'accepted')->count();
                            $teamOk = $teamCount > 0;
                            $baselineOk = $proj->scheduleVersions()->count() > 0;
                            $bastOk = $proj->status === 'selesai';
                            $checkItems = [
                                ['ok' => $charterOk, 'label' => 'Charter'],
                                ['ok' => $teamOk, 'label' => 'Tim: ' . $teamCount . ' orang'],
                                ['ok' => $baselineOk, 'label' => 'Jadwal Baseline'],
                                ['ok' => $bastOk, 'label' => 'BAST Selesai'],
                            ];
                        @endphp
                        <div class="grid grid-cols-2 gap-2 text-xs text-text-main mb-4 bg-page p-3 rounded-lg border border-slate-200/60">
                            @foreach($checkItems as $item)
                                <div class="flex items-center gap-1.5">
                                    @if($item['ok'])
                                        <span class="w-4 h-4 rounded-full bg-emerald-100 text-emerald-600 flex items-center justify-center shrink-0">
                                            <svg class="w-2.5 h-2.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"/></svg>
                                        </span>
                                        <span class="text-emerald-700 font-bold">{{ $item['label'] }}</span>
                                    @else
                                        <span class="w-4 h-4 rounded-full bg-amber-100 text-amber-600 flex items-center justify-center shrink-0">
                                            <svg class="w-2.5 h-2.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 8v4l2.5 1.5"/></svg>
                                        </span>
                                        <span class="text-slate-600">{{ $item['label'] }}</span>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </div>

                    @php $action = $proj->smartAction(Auth::user()); @endphp
                    <div class="pt-3 border-t border-slate-100 space-y-1">
                        <a href="{{ $action['url'] }}" class="w-full py-2.5 px-4 text-center rounded-lg font-bold text-xs active:scale-[0.98] transition flex items-center justify-center gap-2 {{ $action['class'] }}">
                            <span>{{ $action['label'] }}</span>
                            <span>&rarr;</span>
                        </a>
                        @if(!empty($action['hint']))
                            <p class="text-[10px] text-slate-400 text-center">{{ $action['hint'] }}</p>
                        @endif
                    </div>
                </div>
            @empty
                <div class="col-span-2 bg-surface rounded-xl border border-dashed border-slate-300">
                    <x-empty-state
                        icon="folder"
                        title="Belum ada proyek aktif yang Anda pimpin"
                        description="Silakan ajukan proposal pada proyek yang sedang membuka tender (Open Bidding)."
                        actionLabel="Cari Proyek Bidding"
                        :actionUrl="route('projects.index', ['status' => 'open_bidding'])"
                    />
                </div>
            @endforelse
        </div>
    </div>

    <!-- PROPOSAL SAYA & TENDER TERBUKA -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        
        <!-- PROPOSAL YANG SAYA AJUKAN -->
        <div class="bg-surface rounded-xl border border-slate-200/80 shadow-xs overflow-hidden">
            <div class="p-5 border-b border-slate-100 flex items-center justify-between">
                <div>
                    <h3 class="font-extrabold text-logo-blue text-sm uppercase tracking-wider">Riwayat Proposal Bidding Saya</h3>
                    <p class="text-xs text-slate-500">Proposal yang Anda ajukan ke PO Dosen</p>
                </div>
                <span class="px-2.5 py-0.5 text-xs font-bold bg-page text-slate-700 rounded-full border">{{ $myProposals->count() }}</span>
            </div>
            <div class="divide-y divide-slate-100">
                @forelse($myProposals as $prop)
                    <div class="p-4 hover:bg-slate-50 transition">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <h4 class="text-sm font-bold text-text-main">{{ $prop->project?->title ?? 'Proyek' }}</h4>
                                <p class="text-xs text-slate-500 mt-0.5">PO: {{ $prop->project?->po?->name ?? '-' }}</p>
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
                                        Buka Dokumen &rarr;
                                    </a>
                                @endif
                            </div>
                        </div>
                    </div>
                @empty
                    <x-empty-state icon="document" title="Belum ada proposal diajukan" description="Riwayat pengajuan proposal bidding Anda akan tampil di sini." />
                @endforelse
            </div>
        </div>

        <!-- TENDER OPEN BIDDING TERSEDIA -->
        <div class="bg-surface rounded-xl border border-slate-200/80 shadow-xs overflow-hidden">
            <div class="p-5 border-b border-slate-100 flex items-center justify-between bg-page">
                <div>
                    <h3 class="font-extrabold text-logo-blue text-sm uppercase tracking-wider">Proyek Open Bidding Tersedia</h3>
                    <p class="text-xs text-slate-500">
                        {{ Auth::user()->canSubmitBidding() ? 'Unduh template proposal dan ajukan tawaran' : 'Daftar tender terbuka (hanya lihat — Anda sedang aktif di proyek)' }}
                    </p>
                </div>
            </div>
            <div class="divide-y divide-slate-100">
                @forelse($availableBiddings as $bidding)
                    <div class="p-4 hover:bg-slate-50 transition flex items-center justify-between gap-4">
                        <div>
                            <h4 class="text-sm font-bold text-text-main">{{ $bidding->title }}</h4>
                            <p class="text-xs text-slate-500 mt-0.5">PO: {{ $bidding->po->name }} • Budget: <strong class="text-emerald-700">{{ $bidding->budget > 0 ? 'Rp ' . number_format($bidding->budget, 0, ',', '.') : 'Budget Bidding' }}</strong></p>
                            @if($bidding->bidding_deadline)
                                @php $bidDays = now()->startOfDay()->diffInDays($bidding->bidding_deadline->startOfDay(), false); @endphp
                                <p class="text-[11px] font-bold mt-1 {{ $bidDays <= 3 ? 'text-rose-600' : 'text-brand-orange' }}">
                                    Batas Bidding: {{ $bidding->bidding_deadline->translatedFormat('d M Y') }}
                                    @if($bidDays >= 0 && $bidDays <= 3) ({{ $bidDays === 0 ? 'Hari Ini' : 'H-' . $bidDays }}) @endif
                                </p>
                            @endif
                        </div>
                        @if(Auth::user()->canSubmitBidding($bidding))
                            <a href="{{ route('projects.show', $bidding) }}#bidding-form-wrapper" class="px-3.5 py-2 rounded-md bg-accent hover:bg-accent-hover active:scale-95 text-white font-bold text-xs shadow-xs transition shrink-0 flex items-center gap-1">
                                <span>Kirim Proposal</span>
                                <span>&rarr;</span>
                            </a>
                        @else
                            <a href="{{ route('projects.show', $bidding) }}" class="px-3.5 py-2 rounded-md border border-accent text-accent hover:bg-accent hover:text-white active:scale-95 font-bold text-xs shadow-xs transition shrink-0 flex items-center gap-1">
                                <span>Lihat Detail</span>
                                <span>&rarr;</span>
                            </a>
                        @endif
                    </div>
                @empty
                    <x-empty-state icon="folder" title="Tidak ada proyek open bidding baru" description="Saat ini belum ada tender proyek baru yang terbuka." />
                @endforelse
            </div>
        </div>

    </div>
</div>
@endsection
