@extends('layouts.app')

@section('page_title', 'Daftar Proyek')

@section('content')
<div class="space-y-6">
    <!-- HEADER & FILTER -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 bg-surface p-5 rounded-xl border border-slate-200/80 shadow-xs">
        <form method="GET" action="{{ route('projects.index') }}" class="flex flex-wrap items-center gap-3 flex-1">
            <!-- Search -->
            <div class="relative flex-1 min-w-[220px]">
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari judul proyek..."
                    class="w-full pl-9 pr-3 py-2 text-xs rounded-md border border-slate-300 focus:border-accent focus:ring-2 focus:ring-accent/20 outline-none">
                <svg class="w-4 h-4 text-slate-400 absolute left-3 top-2.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
            </div>

            <!-- Status Dropdown -->
            <select name="status" class="px-3 py-2 text-xs rounded-md border border-slate-300 bg-white focus:border-accent outline-none">
                <option value="">Semua Status</option>
                <option value="draft" {{ request('status') === 'draft' ? 'selected' : '' }}>Draft</option>
                <option value="open_bidding" {{ request('status') === 'open_bidding' ? 'selected' : '' }}>Open Bidding</option>
                <option value="closed" {{ request('status') === 'closed' ? 'selected' : '' }}>Bidding Closed</option>
                <option value="awarded" {{ request('status') === 'awarded' ? 'selected' : '' }}>Awarded</option>
                <option value="planning" {{ request('status') === 'planning' ? 'selected' : '' }}>Planning</option>
                <option value="on_going" {{ request('status') === 'on_going' ? 'selected' : '' }}>On Going</option>
                <option value="handover" {{ request('status') === 'handover' ? 'selected' : '' }}>Handover</option>
                <option value="selesai" {{ request('status') === 'selesai' ? 'selected' : '' }}>Selesai (Arsip)</option>
            </select>

            <button type="submit" class="px-4 py-2 bg-logo-blue hover:bg-logo-blue-hover text-white rounded-md text-xs font-bold transition">
                Filter
            </button>
            @if(request()->hasAny(['search', 'status']))
                <a href="{{ route('projects.index') }}" class="text-xs text-slate-500 hover:text-accent underline font-semibold">Reset</a>
            @endif
        </form>

        @if(Auth::user()->isPO() || Auth::user()->isSuperAdmin())
            <a href="{{ route('projects.create') }}" class="px-4 py-2 rounded-md bg-accent hover:bg-accent-hover text-white font-bold text-xs shadow-xs transition shrink-0 flex items-center gap-2">
                <span>+ Buat Proyek Baru</span>
                <span>&rarr;</span>
            </a>
        @endif
    </div>

    <!-- GRID PROYEK -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
        @forelse($projects as $proj)
            <div class="bg-surface rounded-xl border border-slate-200/80 p-5 shadow-xs flex flex-col justify-between hover:shadow-md transition">
                <div>
                    <!-- Badge Status & Budget -->
                    <div class="flex items-center justify-between gap-2 mb-3">
                        <span class="px-2.5 py-0.5 text-[11px] font-bold rounded-md border {{ $proj->statusBadge()['class'] }}">
                            {{ $proj->statusBadge()['text'] }}
                        </span>
                        <span class="text-xs font-extrabold text-emerald-700">
                            {{ $proj->budget > 0 ? 'Rp ' . number_format($proj->budget, 0, ',', '.') : 'Budget Bidding' }}
                        </span>
                    </div>

                    <h3 class="font-extrabold text-base text-logo-blue mb-1.5 leading-snug">
                        <a href="{{ route('projects.show', $proj) }}" class="hover:text-accent transition">{{ $proj->title }}</a>
                    </h3>
                    <p class="text-xs text-slate-500 line-clamp-2 mb-4 leading-relaxed">{{ $proj->description }}</p>

                    <!-- Info Meta -->
                    <div class="space-y-1.5 text-xs text-text-main bg-page p-3 rounded-lg mb-4 border border-slate-200/60">
                        <div class="flex justify-between">
                            <span class="text-slate-400">PO (Dosen):</span>
                            <span class="font-semibold text-text-main">{{ $proj->po->name }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-slate-400">Project Manager:</span>
                            <span class="font-semibold text-text-main">{{ $proj->pm ? $proj->pm->name : 'Belum Ditentukan' }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-slate-400">Durasi Pengerjaan:</span>
                            <span class="font-semibold text-text-main">{{ $proj->estimated_duration > 0 ? $proj->estimated_duration . ' Hari' : 'Ditentukan Bidding' }}</span>
                        </div>
                        @if($proj->target_end_date)
                            @php
                                $daysLeft = now()->startOfDay()->diffInDays($proj->target_end_date->startOfDay(), false);
                                $isTerminal = in_array($proj->status, ['selesai', 'cancelled']);
                            @endphp
                            <div class="flex justify-between items-center">
                                <span class="text-slate-400">Target Selesai:</span>
                                @if(!$isTerminal && $daysLeft < 0)
                                    <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded bg-rose-100 text-rose-700 font-bold text-[11px]">
                                        {{ $proj->target_end_date->translatedFormat('d M Y') }} (Terlewat {{ abs($daysLeft) }}h)
                                    </span>
                                @elseif(!$isTerminal && $daysLeft <= 7)
                                    <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded bg-amber-100 text-amber-800 font-bold text-[11px]">
                                        {{ $proj->target_end_date->translatedFormat('d M Y') }} ({{ $daysLeft === 0 ? 'Hari Ini!' : 'H-' . $daysLeft }})
                                    </span>
                                @else
                                    <span class="font-semibold text-amber-800">{{ $proj->target_end_date->translatedFormat('d M Y') }}</span>
                                @endif
                            </div>
                        @endif
                        @if($proj->status === 'open_bidding' && $proj->bidding_deadline)
                            @php $bidDaysLeft = now()->startOfDay()->diffInDays($proj->bidding_deadline->startOfDay(), false); @endphp
                            <div class="flex justify-between items-center font-bold pt-1 border-t border-slate-200/40 {{ $bidDaysLeft <= 3 ? 'text-rose-600' : 'text-brand-orange' }}">
                                <span>Batas Bidding:</span>
                                <span>
                                    {{ $proj->bidding_deadline->translatedFormat('d M Y') }}
                                    @if($bidDaysLeft >= 0 && $bidDaysLeft <= 3)
                                        ({{ $bidDaysLeft === 0 ? 'Hari Ini' : 'H-' . $bidDaysLeft }})
                                    @endif
                                </span>
                            </div>
                        @endif
                    </div>
                </div>

                <div>
                    <!-- Progres -->
                    <x-progress-bar :value="$proj->calculateOverallProgress()" label="Progres Pengerjaan" class="mb-4" />

                    @php $action = $proj->smartAction(Auth::user()); @endphp
                    <div class="flex items-center gap-2">
                        <a href="{{ $action['url'] }}" class="flex items-center justify-center gap-1.5 flex-1 py-2 text-center rounded-md font-bold text-xs active:scale-[0.98] transition {{ $action['class'] }}">
                            <span>{{ $action['label'] }}</span>
                            <span>&rarr;</span>
                        </a>
                        @if($proj->status === 'draft' && (Auth::id() === $proj->po_id || Auth::user()->isSuperAdmin()))
                            <a href="{{ route('projects.edit', $proj) }}" class="p-2 rounded-md border border-blue-200 bg-blue-50 text-blue-700 hover:bg-blue-600 hover:text-white transition" title="Edit Draf Proyek">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                            </a>
                            <form method="POST" action="{{ route('projects.destroy', $proj) }}" class="shrink-0"
                                onsubmit="return confirm('Apakah Anda yakin ingin menghapus draf proyek ini?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="p-2 rounded-md border border-rose-200 bg-rose-50 hover:bg-rose-600 text-rose-600 hover:text-white transition" title="Hapus Draf Proyek">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                </button>
                            </form>
                        @elseif(Auth::user()->isSuperAdmin())
                            <form method="POST" action="{{ route('projects.destroy', $proj) }}" class="shrink-0"
                                onsubmit="return confirm('PERINGATAN SUPER ADMIN:\nApakah Anda yakin ingin menghapus proyek ini?\nData proyek akan diarsipkan (soft delete).')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="p-2 rounded-md border border-rose-200 bg-rose-50 hover:bg-rose-600 text-rose-600 hover:text-white transition" title="Hapus Proyek (Super Admin)">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                </button>
                            </form>
                        @endif
                    </div>
                </div>
            </div>
        @empty
            <div class="col-span-full bg-surface rounded-xl border border-dashed border-slate-300">
                <x-empty-state
                    icon="folder"
                    title="Tidak ada proyek ditemukan"
                    description="Belum ada proyek yang sesuai dengan kriteria pencarian atau filter Anda saat ini."
                    :actionLabel="request()->hasAny(['search', 'status']) ? 'Reset Filter' : null"
                    :actionUrl="request()->hasAny(['search', 'status']) ? route('projects.index') : null"
                />
            </div>
        @endforelse
    </div>

    <!-- PAGINATION -->
    <div class="mt-4">
        {{ $projects->links() }}
    </div>
</div>
@endsection
