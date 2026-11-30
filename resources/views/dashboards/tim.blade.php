@extends('layouts.app')

@section('page_title', 'Dashboard Anggota Tim Pengembang')

@section('content')
<div class="space-y-8">
    <!-- WELCOME BANNER DISVA PRIMARY HERO -->
    <div class="bg-primary p-6 rounded-xl text-white shadow-xs flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <h2 class="text-xl font-black tracking-wide">Halo, {{ Auth::user()->name }} (Anggota Tim)</h2>
            <p class="text-xs text-blue-100/90 mt-1 max-w-2xl leading-relaxed">
                Kelola status kontrak kerja tim, pantau tenggat pekerjaan, dan perbarui kemajuan tugas mandiri secara langsung pada sistem.
            </p>
        </div>
        <div class="flex items-center gap-3 shrink-0">
            <a href="{{ route('projects.index', ['status' => 'open_bidding']) }}" class="px-4 py-2.5 rounded-md bg-accent hover:bg-accent-hover text-white font-bold text-xs shadow-sm transition flex items-center gap-1.5">
                <span>Lihat Proyek Bidding</span>
                <span>&rarr;</span>
            </a>
        </div>
    </div>

    <!-- UNDANGAN PROYEK & KONTRAK KERJA MENUNGGU (HIGHLIGHT FASE 2) -->
    @if($pendingInvites->count() > 0)
        <div class="bg-orange-50/70 border border-brand-orange/40 rounded-xl p-6 shadow-xs">
            <div class="flex items-center gap-2 mb-2">
                <span class="w-2.5 h-2.5 rounded-full bg-brand-orange animate-pulse"></span>
                <h3 class="font-black text-brand-orange text-base">Undangan Proyek & Kontrak Kerja Menunggu Konfirmasi! ({{ $pendingInvites->count() }})</h3>
            </div>
            <p class="text-xs text-slate-700 mb-4">Anda telah diundang untuk bergabung ke dalam tim pengerjaan proyek. Silakan tinjau berkas kontrak kerja dan konfirmasi keikutsertaan Anda:</p>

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

    <!-- PROYEK AKTIF YANG SEDANG SAYA KERJAKAN (1 TOMBOL LANGSUNG KE TAHAPAN KANBAN) -->
    @if($activeMemberships->count() > 0)
        <div class="space-y-4">
            <div class="flex items-center justify-between">
                <div>
                    <h3 class="font-extrabold text-logo-blue text-sm uppercase tracking-wider">Proyek Aktif yang Sedang Anda Kerjakan</h3>
                    <p class="text-xs text-slate-500">Akses langsung ke tahapan pengerjaan proyek dan papan kanban tim</p>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                @foreach($activeMemberships as $membership)
                    @php 
                        $proj = $membership->project;
                        $action = $proj->smartAction(Auth::user());
                    @endphp
                    <div class="bg-surface rounded-xl border border-slate-200/80 p-5 shadow-xs flex flex-col justify-between gap-4">
                        <div class="space-y-2">
                            <div class="flex items-center justify-between gap-2">
                                <span class="px-2.5 py-0.5 text-xs font-bold rounded-md border {{ $proj->statusBadge()['class'] }}">
                                    {{ $proj->statusBadge()['text'] }}
                                </span>
                                <span class="px-2 py-0.5 text-[11px] font-bold bg-primary/10 text-primary rounded-md">
                                    Peran: {{ $membership->role_in_project }}
                                </span>
                            </div>

                            <h4 class="text-base font-extrabold text-logo-blue leading-snug">
                                <a href="{{ route('projects.show', $proj) }}" class="hover:text-accent transition">{{ $proj->title }}</a>
                            </h4>

                            <p class="text-xs text-slate-500">
                                PM: <strong class="text-text-main">{{ $proj->pm ? $proj->pm->name : '-' }}</strong> • 
                                PO: <strong class="text-text-main">{{ $proj->po ? $proj->po->name : '-' }}</strong>
                            </p>

                            <!-- Progress Bar -->
                            <x-progress-bar :value="$proj->calculateOverallProgress()" label="Progres Capaian Proyek" class="pt-1" />
                        </div>

                        <!-- 1 TOMBOL AKSI PINTAR TAHAPAN AKTIF -->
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
                @endforeach
            </div>
        </div>
    @endif

    <!-- STATS TASK SAYA -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
        <div class="bg-surface p-5 rounded-xl border border-slate-200/80 shadow-xs">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-bold text-slate-400 uppercase tracking-wider">To Do (Belum Mulai)</p>
                    <h3 class="text-2xl font-black text-text-main mt-1">{{ $todoTasks->count() }}</h3>
                </div>
            </div>
        </div>

        <div class="bg-surface p-5 rounded-xl border border-slate-200/80 shadow-xs">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-bold text-accent uppercase tracking-wider">In Progress (Berjalan)</p>
                    <h3 class="text-2xl font-black text-accent mt-1">{{ $inProgressTasks->count() }}</h3>
                </div>
            </div>
        </div>

        <div class="bg-surface p-5 rounded-xl border border-slate-200/80 shadow-xs">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-bold text-emerald-700 uppercase tracking-wider">Done (Selesai)</p>
                    <h3 class="text-2xl font-black text-emerald-800 mt-1">{{ $doneTasks->count() }}</h3>
                </div>
            </div>
        </div>
    </div>

    <!-- DAFTAR TASK SAYA DENGAN STATUS SWITCHER (FASE 2) -->
    <div class="bg-surface rounded-xl border border-slate-200/80 shadow-xs overflow-hidden">
        <div class="p-5 border-b border-slate-100 flex items-center justify-between">
            <div>
                <h3 class="font-extrabold text-logo-blue text-sm uppercase tracking-wider">Daftar Pekerjaan / Task Anda</h3>
                <p class="text-xs text-slate-500">Ubah status pekerjaan; progres capaian milestone & proyek otomatis terhitung</p>
            </div>
        </div>

        <div class="divide-y divide-slate-100">
            @forelse($myTasks as $task)
                <div class="p-4 hover:bg-slate-50 transition flex flex-col md:flex-row md:items-center justify-between gap-4">
                    <div class="space-y-1">
                        <div class="flex items-center gap-2">
                            <span class="px-2 py-0.5 text-[10px] font-bold rounded-md uppercase
                                @if($task->status === 'done') bg-emerald-100 text-emerald-800
                                @elseif($task->status === 'in_progress') bg-blue-100 text-accent
                                @else bg-slate-100 text-slate-700 @endif">
                                {{ str_replace('_', ' ', $task->status) }}
                            </span>
                            <span class="text-xs font-bold text-accent">{{ $task->project?->title ?? 'Proyek' }}</span>
                            <span class="text-xs text-slate-400">• {{ $task->milestone?->title ?? '-' }}</span>
                        </div>
                        <h4 class="text-sm font-extrabold text-text-main">{{ $task->title }}</h4>
                        @if($task->description)
                            <p class="text-xs text-slate-500">{{ $task->description }}</p>
                        @endif
                        @if($task->end_date)
                            <p class="text-[11px] {{ $task->isOverdue() ? 'text-rose-600 font-bold' : 'text-slate-400' }}">
                                Tenggat: {{ $task->end_date->translatedFormat('d M Y') }}
                                @if($task->isOverdue()) (Terlambat!) @endif
                            </p>
                        @endif
                    </div>

                    <!-- Tombol Ubah Status Cepat -->
                    <div class="flex items-center gap-2 shrink-0">
                        <form method="POST" action="{{ route('tasks.update_status', $task) }}" class="inline">
                            @csrf
                            <input type="hidden" name="status" value="todo">
                            <button type="submit" class="px-3 py-1.5 rounded-md text-xs font-bold transition {{ $task->status === 'todo' ? 'bg-primary text-white shadow-xs' : 'bg-page text-slate-600 hover:bg-slate-200' }}">
                                To Do
                            </button>
                        </form>

                        <form method="POST" action="{{ route('tasks.update_status', $task) }}" class="inline">
                            @csrf
                            <input type="hidden" name="status" value="in_progress">
                            <button type="submit" class="px-3 py-1.5 rounded-md text-xs font-bold transition {{ $task->status === 'in_progress' ? 'bg-accent text-white shadow-xs' : 'bg-page text-slate-600 hover:bg-slate-200' }}">
                                In Progress
                            </button>
                        </form>

                        <form method="POST" action="{{ route('tasks.update_status', $task) }}" class="inline">
                            @csrf
                            <input type="hidden" name="status" value="done">
                            <button type="submit" class="px-3 py-1.5 rounded-md text-xs font-bold transition {{ $task->status === 'done' ? 'bg-emerald-600 text-white shadow-xs' : 'bg-page text-slate-600 hover:bg-slate-200' }}">
                                ✓ Done
                            </button>
                        </form>
                    </div>
                </div>
            @empty
                <x-empty-state icon="task" title="Belum ada task ditugaskan" description="Task yang dibagikan oleh Project Manager untuk Anda akan muncul di sini." />
            @endforelse
        </div>
    </div>
</div>
@endsection
