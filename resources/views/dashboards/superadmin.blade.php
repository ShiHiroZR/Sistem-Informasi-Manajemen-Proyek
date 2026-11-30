@extends('layouts.app')

@section('page_title', 'Dashboard Super Admin')

@section('content')
<div class="space-y-8">
    <!-- STATS CARDS -->
    <div class="grid grid-cols-1 md:grid-cols-4 gap-5">
        <div class="bg-surface p-5 rounded-xl border border-slate-200/80 shadow-xs">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-bold text-slate-400 uppercase tracking-wider">Total Proyek</p>
                    <h3 class="text-2xl font-black text-logo-blue mt-1">{{ $totalProjects }}</h3>
                </div>
            </div>
            <p class="text-xs text-slate-500 mt-3 flex items-center gap-1">
                <span class="text-emerald-700 font-bold">{{ $activeProjects }} Aktif</span> • {{ $completedProjects }} Selesai
            </p>
        </div>

        <div class="bg-surface p-5 rounded-xl border border-slate-200/80 shadow-xs">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-bold text-slate-400 uppercase tracking-wider">Total Pengguna</p>
                    <h3 class="text-2xl font-black text-logo-blue mt-1">{{ $totalUsers }}</h3>
                </div>
            </div>
            <p class="text-[11px] text-slate-500 mt-3">
                PO: {{ $usersByRole['po'] ?? 0 }} | PM: {{ $usersByRole['pm'] ?? 0 }} | Tim: {{ $usersByRole['tim'] ?? 0 }} | User: {{ $usersByRole['user'] ?? 0 }}   
            </p>
        </div>

        <div class="bg-surface p-5 rounded-xl border border-slate-200/80 shadow-xs">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-bold text-slate-400 uppercase tracking-wider">Template Dokumen</p>
                    <h3 class="text-2xl font-black text-logo-blue mt-1">{{ $templatesCount }}</h3>
                </div>
            </div>
            <p class="text-[11px] text-slate-500 mt-3">Proposal, Charter, Kontrak, BAST</p>
        </div>

        <div class="bg-surface p-5 rounded-xl border border-slate-200/80 shadow-xs">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-bold text-slate-400 uppercase tracking-wider">Status Server</p>
                    <h3 class="text-base font-black text-emerald-700 mt-1">Normal & Stabil</h3>
                </div>
            </div>
            <p class="text-[11px] text-slate-500 mt-3">Laravel 12 • DISVA Theme • MySQL 8.4</p>
        </div>
    </div>

    <!-- QUICK ACTIONS & PROYEK TERBARU -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- PROYEK TERBARU -->
        <div class="lg:col-span-2 bg-surface rounded-xl border border-slate-200/80 shadow-xs overflow-hidden">
            <div class="p-5 border-b border-slate-100 flex items-center justify-between">
                <div>
                    <h3 class="font-extrabold text-logo-blue text-sm uppercase tracking-wider">Daftar Proyek Terkini</h3>
                    <p class="text-xs text-slate-500">Seluruh portofolio proyek di lingkungan TEFA</p>
                </div>
                <a href="{{ route('projects.index') }}" class="text-xs font-bold text-accent hover:underline flex items-center gap-1">
                    <span>Lihat Semua</span>
                    <span>&rarr;</span>
                </a>
            </div>
            <div class="divide-y divide-slate-100">
                @forelse($recentProjects as $proj)
                    <div class="p-4 hover:bg-slate-50/80 transition flex items-center justify-between gap-4">
                        <div class="min-w-0">
                            <a href="{{ route('projects.show', $proj) }}" class="text-sm font-extrabold text-text-main hover:text-accent truncate block">
                                {{ $proj->title }}
                            </a>
                            <div class="flex items-center gap-3 text-xs text-slate-500 mt-1">
                                <span>PO: <strong class="text-text-main">{{ $proj->po->name }}</strong></span>
                                <span>•</span>
                                <span>PM: <strong class="text-text-main">{{ $proj->pm ? $proj->pm->name : 'Belum Ada' }}</strong></span>
                                <span>•</span>
                                <span class="font-bold text-emerald-700">Rp {{ number_format($proj->budget, 0, ',', '.') }}</span>
                            </div>
                        </div>
                        <span class="shrink-0 px-2.5 py-1 text-xs font-bold rounded-md border {{ $proj->statusBadge()['class'] }}">
                            {{ $proj->statusBadge()['text'] }}
                        </span>
                    </div>
                @empty
                    <x-empty-state icon="folder" title="Belum ada proyek terdaftar" description="Proyek yang dibuat oleh Project Owner akan tampil di sini." />
                @endforelse
            </div>
        </div>

        <!-- LOG AUDIT TERBARU -->
        <div class="bg-surface rounded-xl border border-slate-200/80 shadow-xs overflow-hidden">
            <div class="p-5 border-b border-slate-100 flex items-center justify-between">
                <div>
                    <h3 class="font-extrabold text-logo-blue text-sm uppercase tracking-wider">Audit Log Sistem</h3>
                    <p class="text-xs text-slate-500">Catatan aktivitas penting terbaru</p>
                </div>
                <a href="{{ route('audit_logs.index') }}" class="text-xs font-bold text-accent hover:underline flex items-center gap-1">
                    <span>Detail</span>
                    <span>&rarr;</span>
                </a>
            </div>
            <div class="divide-y divide-slate-100 max-h-[380px] overflow-y-auto">
                @forelse($recentAuditLogs as $log)
                    <div class="p-3.5 text-xs">
                        <p class="font-semibold text-text-main">{{ $log->action }}</p>
                        <div class="flex items-center justify-between text-[11px] text-slate-400 mt-1">
                            <span>{{ $log->user ? $log->user->name : 'Sistem' }}</span>
                            <span>{{ $log->created_at->diffForHumans() }}</span>
                        </div>
                    </div>
                @empty
                    <x-empty-state icon="document" title="Belum ada catatan aktivitas" description="Aktivitas penting pengguna akan tercatat secara otomatis." />
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
