@extends('layouts.app')

@section('page_title', 'Jadwal & Kanban: ' . $project->title)

@section('content')
<div class="space-y-6">

    <!-- HEADER PROYEK & NAVIGASI KEMBALI -->
    <div class="bg-surface rounded-xl border border-slate-200/80 p-6 shadow-xs flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 mb-1.5">
                <a href="{{ route('projects.show', $project) }}" class="text-xs font-bold text-accent hover:underline flex items-center gap-1">
                    &larr; Kembali ke Detail Dokumen Proyek
                </a>
                <span class="text-slate-300">•</span>
                <span class="px-2 py-0.5 text-[10px] font-bold rounded-md border {{ $project->statusBadge()['class'] }}">
                    {{ $project->statusBadge()['text'] }}
                </span>
            </div>
            <h1 class="text-xl font-black text-logo-blue">{{ $project->title }}</h1>
            <p class="text-xs text-slate-500 mt-0.5">PM: <strong class="text-text-main">{{ $project->pm ? $project->pm->name : '-' }}</strong> • PO (Dosen): <strong class="text-text-main">{{ $project->po->name }}</strong></p>
        </div>

        <div class="flex flex-wrap items-center gap-3 shrink-0">
            <!-- Progres Keseluruhan -->
            <div class="bg-page px-4 py-2 rounded-lg border border-slate-200/80 text-right">
                <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Total Progres</span>
                <span class="text-base font-black text-accent">{{ $project->calculateOverallProgress() }}%</span>
            </div>

            <!-- Simpan Baseline / Snapshot Jadwal (PM Only) -->
            @if(Auth::id() === $project->pm_id && !$project->isReadOnly())
                <form method="POST" action="{{ route('schedules.save_baseline', $project) }}" class="inline">
                    @csrf
                    <input type="hidden" name="label" value="{{ $baseline ? 'Snapshot Jadwal V' . (($project->scheduleVersions()->max('version') ?? 0) + 1) : 'Baseline V1' }}">
                    <button type="submit" onclick="return confirm('{{ $baseline ? 'Simpan konfigurasi jadwal saat ini sebagai snapshot versi baru?' : 'Kunci konfigurasi jadwal saat ini sebagai Baseline V1?' }}')"
                        class="px-3.5 py-2 rounded-md bg-primary hover:bg-primary-hover text-white font-bold text-xs shadow-xs transition flex items-center gap-1.5">
                        <span>{{ $baseline ? '📸 Simpan Snapshot Jadwal' : '🔒 Kunci Baseline V1' }}</span>
                    </button>
                </form>
            @endif
        </div>
    </div>

    <!-- PEMBERITAHUAN HAK AKSES PO (READ-ONLY) -->
    @if(Auth::user()->isPO())
        <div class="p-3.5 rounded-lg bg-blue-50 border border-blue-200 text-blue-900 text-xs flex items-center gap-2">
            <span>Anda masuk sebagai <strong>Project Owner</strong>: Tampilan jadwal & task bersifat <strong>READ-ONLY</strong> (Anda dapat memantau tonggak capaian dan task terlambat, namun tidak dapat mengubah status task).</span>
        </div>
    @endif

    <!-- BASELINE INFO BAR & ATURAN ACUAN -->
    @if($baseline)
        <div class="p-4 bg-surface rounded-xl border border-blue-200 shadow-xs text-xs space-y-2">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 border-b border-slate-100 pb-2">
                <div class="flex items-center gap-2">
                    <span class="w-2.5 h-2.5 rounded-full bg-accent animate-pulse"></span>
                    <span class="text-slate-600">
                        Baseline Aktif: <strong class="text-logo-blue font-extrabold">{{ $baseline->label }}</strong> (Disahkan: {{ $baseline->created_at->translatedFormat('d M Y, H:i') }})
                    </span>
                </div>
                <div class="flex flex-wrap items-center gap-2 text-slate-500 text-[11px]">
                    <button type="button" onclick="document.getElementById('baseline-history-modal').classList.remove('hidden')"
                        class="px-2.5 py-1 rounded bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold border border-slate-200 transition cursor-pointer flex items-center gap-1">
                        <span>📜 Riwayat Baseline ({{ $project->scheduleVersions->count() }} Versi)</span>
                    </button>
                    @if((Auth::id() === $project->pm_id || Auth::user()->isSuperAdmin()) && !$project->isReadOnly())
                        <a href="{{ route('projects.show', $project) }}#changes"
                            class="px-2.5 py-1 rounded bg-blue-50 hover:bg-accent hover:text-white text-accent font-bold border border-blue-200 transition">
                            Ajukan Perubahan Jadwal & Durasi &rarr;
                        </a>
                    @endif
                </div>
            </div>
            <p class="text-[11px] text-slate-500 leading-relaxed">
                <strong>Aturan Acuan Baseline:</strong> Komponen milestone dan task yang bertanda <span class="text-logo-blue font-bold">[Baseline]</span> telah terkunci pada rencana kerja awal. Perubahan atau penghapusan pada item Baseline serta penyesuaian durasi pengerjaan proyek wajib diajukan sebagai <strong>Change Request (CR)</strong> melalui tombol <strong>🔒 Ajukan Edit / Hapus</strong> atau tab <strong>Perubahan Proyek</strong> untuk disetujui Product Owner (PO).
            </p>
        </div>
    @else
        <div class="p-3.5 bg-amber-50/60 rounded-xl border border-amber-200 text-amber-900 text-xs flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="flex items-center gap-2">
                <span>⚠️</span>
                <span>Proyek ini belum memiliki <strong>Baseline V1</strong>. Saat PO menyetujui proposal beserta milestone, Baseline V1 akan terkunci otomatis. Jika belum ada baseline, PM dapat menyusun milestone awal lalu menekan tombol <strong>"🔒 Kunci Baseline V1"</strong> agar Change Request dapat diajukan ke PO.</span>
            </div>
            @if($project->scheduleVersions->count() > 0)
                <button type="button" onclick="document.getElementById('baseline-history-modal').classList.remove('hidden')"
                    class="px-2.5 py-1 rounded bg-white hover:bg-amber-100 text-amber-900 font-bold border border-amber-300 text-[11px] shrink-0 transition cursor-pointer">
                    📜 Riwayat ({{ $project->scheduleVersions->count() }})
                </button>
            @endif
        </div>
    @endif

    @php
        $canManageTasks = !$project->isReadOnly() && (Auth::id() === $project->pm_id || Auth::user()->isSuperAdmin());
    @endphp

    <!-- ACTION BAR TAMBAH MILESTONE & TASK (HANYA PM / SUPERADMIN) -->
    @if($canManageTasks)
        <div class="bg-surface rounded-xl border border-slate-200/80 p-4 sm:p-5 shadow-xs flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div class="flex items-start sm:items-center gap-3.5">
                <div class="w-10 h-10 rounded-xl bg-primary/10 text-primary flex items-center justify-center shrink-0 border border-primary/15">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"/>
                    </svg>
                </div>
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <h3 class="font-extrabold text-sm text-logo-blue">Penyusunan Jadwal &amp; WBS</h3>
                        <span class="px-2 py-0.5 rounded-full bg-page border border-slate-200 text-[10px] font-bold text-slate-600">
                            {{ $milestones->count() }} Milestone &bull; {{ $allTasks->count() }} Task
                        </span>
                    </div>
                    <p class="text-xs text-slate-500 mt-0.5">
                        @if($milestones->isEmpty())
                            Belum ada milestone. Buat milestone pertama untuk mulai menyusun daftar task pekerjaan tim.
                        @else
                            Kelola tahapan milestone dan delegasikan task pekerjaan kepada anggota tim proyek.
                        @endif
                    </p>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                <button type="button" onclick="openCreateMilestoneModal()"
                    class="px-4 py-2.5 rounded-lg bg-primary hover:bg-primary-hover text-white font-bold text-xs shadow-xs transition flex items-center gap-2 cursor-pointer">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/></svg>
                    <span>Tambah Milestone</span>
                </button>

                @if($milestones->isNotEmpty())
                    <button type="button" onclick="openCreateTaskModal()"
                        class="px-4 py-2.5 rounded-lg bg-accent hover:bg-accent-hover text-white font-bold text-xs shadow-xs transition flex items-center gap-2 cursor-pointer">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/></svg>
                        <span>Tambah Task</span>
                    </button>
                @else
                    <button type="button" disabled title="Buat minimal 1 milestone terlebih dahulu"
                        class="px-4 py-2.5 rounded-lg bg-slate-100 text-slate-400 border border-slate-200 font-bold text-xs flex items-center gap-2 cursor-not-allowed">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/></svg>
                        <span>Tambah Task</span>
                    </button>
                @endif
            </div>
        </div>
    @endif

    <!-- PAPAN KANBAN SEDERHANA (3 KOLOM: TO DO, IN PROGRESS, DONE) -->
    <div class="space-y-3">
        <div class="flex items-center justify-between">
            <h3 class="font-extrabold text-base text-logo-blue uppercase tracking-wider">Papan Kanban Pengerjaan Task</h3>
            <span class="text-xs text-slate-500">Anggota tim & PM dapat mengubah status; progres milestone otomatis terbarui</span>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
            
            <!-- KOLOM 1: TO DO -->
            <div class="bg-page rounded-xl p-4 border border-slate-200/80 flex flex-col min-h-[260px] max-h-[540px]">
                <div class="flex items-center justify-between mb-3 px-1 shrink-0">
                    <div class="flex items-center gap-2">
                        <span class="w-2.5 h-2.5 rounded-full bg-slate-400"></span>
                        <h4 class="font-extrabold text-xs text-text-main uppercase tracking-wider">To Do</h4>
                    </div>
                    <span class="px-2 py-0.5 text-xs font-bold rounded-md bg-white text-slate-700 shadow-xs border">
                        {{ $kanban['todo']->count() }}
                    </span>
                </div>

                <div class="space-y-3 flex-1 min-h-0 overflow-y-auto pr-1">
                    @forelse($kanban['todo'] as $task)
                        <div class="bg-surface p-4 rounded-lg border border-slate-200/80 shadow-xs hover:shadow-md transition space-y-2">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-[10px] font-extrabold text-accent uppercase tracking-wider truncate">{{ $task->milestone?->title ?? '-' }}</span>
                                <div class="flex items-center gap-1 shrink-0">
                                    @if(isset($baselineTasks[$task->id]))
                                        <span class="text-[9px] font-bold px-1.5 py-0.2 rounded bg-blue-50 text-logo-blue border border-blue-200" title="Tercatat dalam baseline aktif">
                                            Baseline
                                        </span>
                                    @endif
                                    @if(isset($pendingTaskCRs[$task->id]))
                                        <span class="text-[9px] font-bold px-1.5 py-0.2 rounded bg-amber-100 text-amber-800 border border-amber-300" title="Permohonan perubahan sedang menunggu persetujuan PO">
                                            ⏳ Review PO
                                        </span>
                                    @endif
                                    @if($task->hasAttachment())
                                        <span class="text-[10px] font-bold px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-800 flex items-center gap-0.5" title="Ada lampiran bukti progres">
                                            Bukti
                                        </span>
                                    @endif
                                </div>
                            </div>

                            <h5 class="text-xs font-bold text-text-main leading-snug">{{ $task->title }}</h5>

                            <!-- Bar Progres Task -->
                            <div>
                                <div class="flex items-center justify-between text-[10px] text-slate-500 mb-0.5">
                                    <span>Progres</span>
                                    <span class="font-bold text-accent">{{ $task->progress_percent }}%</span>
                                </div>
                                <div class="w-full bg-slate-100 rounded-full h-1.5 overflow-hidden">
                                    <div class="h-1.5 rounded-full bg-accent" style="width: {{ $task->progress_percent }}%"></div>
                                </div>
                            </div>
                            
                            <div class="flex items-center justify-between text-[11px] text-slate-400 pt-1">
                                <span class="truncate">{{ $task->assignee ? $task->assignee->name : 'Unassigned' }}</span>
                                @if($task->end_date)
                                    <span class="{{ $task->isOverdue() ? 'text-rose-600 font-bold' : '' }} shrink-0">
                                        📅 {{ $task->end_date->translatedFormat('d M') }}
                                    </span>
                                @endif
                            </div>

                            <div class="pt-2 border-t border-slate-100 flex items-center justify-between gap-1.5">
                                @php
                                    $canManageThisTask = !$project->isReadOnly() && (
                                        Auth::id() === $task->assigned_to ||
                                        Auth::id() === $project->pm_id ||
                                        Auth::user()->isSuperAdmin()
                                    );
                                @endphp
                                <div class="flex items-center gap-1">
                                    <button type="button" onclick="document.getElementById('task-modal-{{ $task->id }}').classList.remove('hidden')"
                                        class="px-2 py-1 rounded-md bg-slate-100 hover:bg-slate-200 text-slate-700 text-[11px] font-bold transition flex items-center gap-1">
                                        <span>Detail</span>
                                    </button>
                                    @if($canManageThisTask)
                                        <button type="button" onclick="document.getElementById('edit-task-modal-{{ $task->id }}').classList.remove('hidden')"
                                            class="p-1 rounded-md bg-blue-50 hover:bg-blue-600 text-blue-700 hover:text-white border border-blue-200 text-[11px] transition flex items-center justify-center"
                                            title="{{ isset($baselineTasks[$task->id]) && !Auth::user()->isSuperAdmin() ? 'Ajukan Edit ke PO (Change Request)' : 'Edit Rincian Task' }}">
                                            @if(isset($baselineTasks[$task->id]) && !Auth::user()->isSuperAdmin())
                                                <span class="text-[10px]">🔒</span>
                                            @else
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                            @endif
                                        </button>
                                    @endif
                                </div>

                                @if(Auth::id() === $task->assigned_to && !$project->isReadOnly())
                                    <div class="flex items-center gap-1">
                                        <form method="POST" action="{{ route('tasks.update_status', $task) }}" class="inline">
                                            @csrf
                                            <input type="hidden" name="status" value="in_progress">
                                            <button type="submit" class="px-2 py-1 rounded-md bg-blue-50 hover:bg-accent hover:text-white text-accent text-[11px] font-bold transition">
                                                Mulai &rarr;
                                            </button>
                                        </form>
                                        <form method="POST" action="{{ route('tasks.update_status', $task) }}" class="inline">
                                            @csrf
                                            <input type="hidden" name="status" value="done">
                                            <button type="submit" class="px-2 py-1 rounded-md bg-emerald-50 hover:bg-emerald-600 hover:text-white text-emerald-700 text-[11px] font-bold transition">
                                                ✓ Selesai
                                            </button>
                                        </form>
                                    </div>
                                @endif
                            </div>
                        </div>
                    @empty
                        <div class="p-6 text-center text-slate-400 text-xs">Kosong</div>
                    @endforelse
                </div>
            </div>

            <!-- KOLOM 2: IN PROGRESS -->
            <div class="bg-blue-50/40 rounded-xl p-4 border border-blue-200 flex flex-col min-h-[260px] max-h-[540px]">
                <div class="flex items-center justify-between mb-3 px-1 shrink-0">
                    <div class="flex items-center gap-2">
                        <span class="w-2.5 h-2.5 rounded-full bg-accent"></span>
                        <h4 class="font-extrabold text-xs text-logo-blue uppercase tracking-wider">In Progress</h4>
                    </div>
                    <span class="px-2 py-0.5 text-xs font-bold rounded-md bg-white text-accent shadow-xs border border-blue-200">
                        {{ $kanban['in_progress']->count() }}
                    </span>
                </div>

                <div class="space-y-3 flex-1 min-h-0 overflow-y-auto pr-1">
                    @forelse($kanban['in_progress'] as $task)
                        <div class="bg-surface p-4 rounded-lg border border-blue-200/80 shadow-xs hover:shadow-md transition space-y-2">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-[10px] font-extrabold text-accent uppercase tracking-wider truncate">{{ $task->milestone?->title ?? '-' }}</span>
                                <div class="flex items-center gap-1 shrink-0">
                                    @if(isset($baselineTasks[$task->id]))
                                        <span class="text-[9px] font-bold px-1.5 py-0.2 rounded bg-blue-50 text-logo-blue border border-blue-200" title="Tercatat dalam baseline aktif">
                                            Baseline
                                        </span>
                                    @endif
                                    @if(isset($pendingTaskCRs[$task->id]))
                                        <span class="text-[9px] font-bold px-1.5 py-0.2 rounded bg-amber-100 text-amber-800 border border-amber-300" title="Permohonan perubahan sedang menunggu persetujuan PO">
                                            ⏳ Review PO
                                        </span>
                                    @endif
                                    @if($task->hasAttachment())
                                        <span class="text-[10px] font-bold px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-800 flex items-center gap-0.5" title="Ada lampiran bukti progres">
                                            Bukti
                                        </span>
                                    @endif
                                </div>
                            </div>

                            <h5 class="text-xs font-bold text-text-main leading-snug">{{ $task->title }}</h5>

                            <!-- Bar Progres Task -->
                            <div>
                                <div class="flex items-center justify-between text-[10px] text-slate-500 mb-0.5">
                                    <span>Progres</span>
                                    <span class="font-bold text-accent">{{ $task->progress_percent }}%</span>
                                </div>
                                <div class="w-full bg-slate-100 rounded-full h-1.5 overflow-hidden">
                                    <div class="h-1.5 rounded-full bg-accent" style="width: {{ $task->progress_percent }}%"></div>
                                </div>
                            </div>
                            
                            <div class="flex items-center justify-between text-[11px] text-slate-400 pt-1">
                                <span class="truncate">{{ $task->assignee ? $task->assignee->name : 'Unassigned' }}</span>
                                @if($task->end_date)
                                    <span class="{{ $task->isOverdue() ? 'text-rose-600 font-bold' : '' }} shrink-0">
                                        📅 {{ $task->end_date->translatedFormat('d M') }}
                                    </span>
                                @endif
                            </div>

                            <div class="pt-2 border-t border-slate-100 flex items-center justify-between gap-1.5">
                                @php
                                    $canManageThisTask = !$project->isReadOnly() && (
                                        Auth::id() === $task->assigned_to ||
                                        Auth::id() === $project->pm_id ||
                                        Auth::user()->isSuperAdmin()
                                    );
                                @endphp
                                <div class="flex items-center gap-1">
                                    <button type="button" onclick="document.getElementById('task-modal-{{ $task->id }}').classList.remove('hidden')"
                                        class="px-2 py-1 rounded-md bg-slate-100 hover:bg-slate-200 text-slate-700 text-[11px] font-bold transition flex items-center gap-1">
                                        <span>Detail</span>
                                    </button>
                                    @if($canManageThisTask)
                                        <button type="button" onclick="document.getElementById('edit-task-modal-{{ $task->id }}').classList.remove('hidden')"
                                            class="p-1 rounded-md bg-blue-50 hover:bg-blue-600 text-blue-700 hover:text-white border border-blue-200 text-[11px] transition flex items-center justify-center"
                                            title="{{ isset($baselineTasks[$task->id]) && !Auth::user()->isSuperAdmin() ? 'Ajukan Edit ke PO (Change Request)' : 'Edit Rincian Task' }}">
                                            @if(isset($baselineTasks[$task->id]) && !Auth::user()->isSuperAdmin())
                                                <span class="text-[10px]">🔒</span>
                                            @else
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                            @endif
                                        </button>
                                    @endif
                                </div>

                                @if(Auth::id() === $task->assigned_to && !$project->isReadOnly())
                                    <div class="flex items-center gap-1">
                                        <form method="POST" action="{{ route('tasks.update_status', $task) }}" class="inline">
                                            @csrf
                                            <input type="hidden" name="status" value="todo">
                                            <button type="submit" class="px-2 py-1 rounded-md bg-slate-100 hover:bg-slate-200 text-slate-600 text-[11px] font-bold transition">
                                                &larr; Todo
                                            </button>
                                        </form>
                                        <form method="POST" action="{{ route('tasks.update_status', $task) }}" class="inline">
                                            @csrf
                                            <input type="hidden" name="status" value="done">
                                            <button type="submit" class="px-2.5 py-1 rounded-md bg-emerald-600 hover:bg-emerald-700 text-white text-[11px] font-bold transition">
                                                ✓ Selesai
                                            </button>
                                        </form>
                                    </div>
                                @endif
                            </div>
                        </div>
                    @empty
                        <div class="p-6 text-center text-slate-400 text-xs">Kosong</div>
                    @endforelse
                </div>
            </div>

            <!-- KOLOM 3: DONE -->
            <div class="bg-emerald-50/40 rounded-xl p-4 border border-emerald-200 flex flex-col min-h-[260px] max-h-[540px]">
                <div class="flex items-center justify-between mb-3 px-1 shrink-0">
                    <div class="flex items-center gap-2">
                        <span class="w-2.5 h-2.5 rounded-full bg-emerald-600"></span>
                        <h4 class="font-extrabold text-xs text-emerald-900 uppercase tracking-wider">Done (Selesai)</h4>
                    </div>
                    <span class="px-2 py-0.5 text-xs font-bold rounded-md bg-white text-emerald-700 shadow-xs border border-emerald-200">
                        {{ $kanban['done']->count() }}
                    </span>
                </div>

                <div class="space-y-3 flex-1 min-h-0 overflow-y-auto pr-1">
                    @forelse($kanban['done'] as $task)
                        <div class="bg-surface p-4 rounded-lg border border-emerald-200/80 shadow-xs hover:shadow-md transition space-y-2 opacity-95">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-[10px] font-extrabold text-emerald-700 uppercase tracking-wider truncate">{{ $task->milestone?->title ?? '-' }}</span>
                                <div class="flex items-center gap-1 shrink-0">
                                    @if(isset($baselineTasks[$task->id]))
                                        <span class="text-[9px] font-bold px-1.5 py-0.2 rounded bg-blue-50 text-logo-blue border border-blue-200" title="Tercatat dalam baseline aktif">
                                            Baseline
                                        </span>
                                    @endif
                                    @if(isset($pendingTaskCRs[$task->id]))
                                        <span class="text-[9px] font-bold px-1.5 py-0.2 rounded bg-amber-100 text-amber-800 border border-amber-300" title="Permohonan perubahan sedang menunggu persetujuan PO">
                                            ⏳ Review PO
                                        </span>
                                    @endif
                                    @if($task->hasAttachment())
                                        <span class="text-[10px] font-bold px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-800 flex items-center gap-0.5" title="Ada lampiran bukti progres">
                                            📎 Bukti
                                        </span>
                                    @endif
                                </div>
                            </div>

                            <h5 class="text-xs font-bold text-slate-600 line-through leading-snug">{{ $task->title }}</h5>

                            <!-- Bar Progres Task -->
                            <div>
                                <div class="flex items-center justify-between text-[10px] text-slate-500 mb-0.5">
                                    <span>Progres</span>
                                    <span class="font-bold text-emerald-700">{{ $task->progress_percent }}%</span>
                                </div>
                                <div class="w-full bg-slate-100 rounded-full h-1.5 overflow-hidden">
                                    <div class="h-1.5 rounded-full bg-emerald-500" style="width: {{ $task->progress_percent }}%"></div>
                                </div>
                            </div>
                            
                            <div class="flex items-center justify-between text-[11px] text-slate-400 pt-1">
                                <span class="truncate">{{ $task->assignee ? $task->assignee->name : 'Unassigned' }}</span>
                                <span class="text-emerald-700 font-bold shrink-0">✓ Tuntas</span>
                            </div>

                            <div class="pt-2 border-t border-slate-100 flex items-center justify-between gap-1.5">
                                @php
                                    $canManageThisTask = !$project->isReadOnly() && (
                                        Auth::id() === $task->assigned_to ||
                                        Auth::id() === $project->pm_id ||
                                        Auth::user()->isSuperAdmin()
                                    );
                                @endphp
                                <div class="flex items-center gap-1">
                                    <button type="button" onclick="document.getElementById('task-modal-{{ $task->id }}').classList.remove('hidden')"
                                        class="px-2 py-1 rounded-md bg-slate-100 hover:bg-slate-200 text-slate-700 text-[11px] font-bold transition flex items-center gap-1">
                                        <span>Detail</span>
                                    </button>
                                    @if($canManageThisTask)
                                        <button type="button" onclick="document.getElementById('edit-task-modal-{{ $task->id }}').classList.remove('hidden')"
                                            class="p-1 rounded-md bg-blue-50 hover:bg-blue-600 text-blue-700 hover:text-white border border-blue-200 text-[11px] transition flex items-center justify-center"
                                            title="{{ isset($baselineTasks[$task->id]) && !Auth::user()->isSuperAdmin() ? 'Ajukan Edit ke PO (Change Request)' : 'Edit Rincian Task' }}">
                                            @if(isset($baselineTasks[$task->id]) && !Auth::user()->isSuperAdmin())
                                                <span class="text-[10px]">🔒</span>
                                            @else
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                            @endif
                                        </button>
                                    @endif
                                </div>

                                @if(Auth::id() === $task->assigned_to && !$project->isReadOnly())
                                    <form method="POST" action="{{ route('tasks.update_status', $task) }}" class="inline">
                                        @csrf
                                        <input type="hidden" name="status" value="in_progress">
                                        <button type="submit" class="px-2 py-1 rounded-md bg-slate-100 hover:bg-slate-200 text-slate-600 text-[10px] font-semibold transition">
                                            Kembalikan ke Progress
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    @empty
                        <div class="p-6 text-center text-slate-400 text-xs">Kosong</div>
                    @endforelse
                </div>
            </div>

        </div>
    </div>

    <!-- STRUKTUR MILESTONE & TASK (WBS HIERARCHY) -->
    <div class="bg-surface rounded-xl border border-slate-200/80 p-6 shadow-xs">
        <h3 class="font-extrabold text-base text-logo-blue mb-1">Daftar Milestone & Rincian Task (Work Breakdown Structure)</h3>
        <p class="text-xs text-slate-500 mb-4">Hierarki pekerjaan, tanggal mulai/selesai, dan bobot kemajuan tiap tonggak capaian.</p>

        <div class="space-y-4">
            @forelse($milestones as $m)
                <div class="border border-slate-200/80 rounded-lg overflow-hidden">
                    <div class="bg-page p-4 border-b border-slate-200/80 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="font-extrabold text-sm text-text-main">{{ $m->title }}</span>
                                <span class="text-xs text-slate-500">({{ $m->start_date->translatedFormat('d M Y') }} s/d {{ $m->end_date->translatedFormat('d M Y') }})</span>
                                @if(isset($baselineMilestones[$m->id]))
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-blue-100 text-logo-blue border border-blue-200" title="Milestone tercatat dalam baseline aktif">
                                        Baseline Target: {{ \Carbon\Carbon::parse($baselineMilestones[$m->id]['end_date'])->translatedFormat('d M Y') }}
                                    </span>
                                    @if($m->end_date->format('Y-m-d') > $baselineMilestones[$m->id]['end_date'])
                                        <span class="px-1.5 py-0.5 rounded text-[10px] font-bold bg-amber-100 text-amber-800" title="Melebihi target baseline awal">
                                            ⚠️ Bergeser
                                        </span>
                                    @endif
                                @endif
                            </div>
                            @if($m->description)
                                <p class="text-xs text-slate-500 mt-0.5">{{ $m->description }}</p>
                            @endif
                        </div>

                        <div class="flex items-center gap-4 shrink-0">
                            <!-- Progress Bar Milestone -->
                            <div class="w-40 sm:w-48">
                                <div class="flex justify-between text-xs font-semibold mb-1">
                                    <span class="text-slate-500">Kemajuan</span>
                                    <span class="text-accent font-extrabold">{{ $m->progress }}%</span>
                                </div>
                                <div class="w-full bg-slate-200 rounded-full h-1.5 overflow-hidden">
                                    <div class="bg-accent h-1.5 rounded-full" style="width: {{ $m->progress }}%"></div>
                                </div>
                            </div>

                            <!-- Tombol Tambah Task, Edit & Hapus Milestone (PM & Super Admin) -->
                            @if((Auth::id() === $project->pm_id || Auth::user()->isSuperAdmin()) && !$project->isReadOnly())
                                <div class="flex items-center gap-1.5 border-l border-slate-200 pl-3">
                                    <button type="button" onclick="openCreateTaskModal({{ $m->id }})"
                                        class="px-2.5 py-1 rounded-md bg-accent/10 border border-accent/25 text-accent hover:bg-accent hover:text-white text-[11px] font-bold transition flex items-center gap-1 cursor-pointer"
                                        title="Tambah task baru langsung ke milestone ini">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/></svg>
                                        <span>Task</span>
                                    </button>
                                    @if(isset($pendingMilestoneCRs[$m->id]))
                                        <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-amber-100 text-amber-800 border border-amber-300" title="Permohonan perubahan milestone sedang ditinjau PO">
                                            ⏳ Review PO
                                        </span>
                                    @endif
                                    <button type="button" onclick="document.getElementById('edit-milestone-modal-{{ $m->id }}').classList.remove('hidden')"
                                        class="px-2.5 py-1 rounded-md bg-blue-50 border border-blue-200 text-blue-700 hover:bg-blue-600 hover:text-white text-[11px] font-bold transition flex items-center gap-1"
                                        title="{{ isset($baselineMilestones[$m->id]) && !Auth::user()->isSuperAdmin() ? 'Ajukan Edit ke PO (Change Request)' : 'Edit Milestone' }}">
                                        @if(isset($baselineMilestones[$m->id]) && !Auth::user()->isSuperAdmin())
                                            <span>🔒</span>
                                            <span>Ajukan Edit</span>
                                        @else
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                            <span>Edit</span>
                                        @endif
                                    </button>

                                    @if(isset($baselineMilestones[$m->id]) && !Auth::user()->isSuperAdmin())
                                        <button type="button" onclick="document.getElementById('cr-delete-milestone-modal-{{ $m->id }}').classList.remove('hidden')"
                                            class="px-2.5 py-1 rounded-md bg-rose-50 border border-rose-200 text-rose-700 hover:bg-rose-600 hover:text-white text-[11px] font-bold transition flex items-center gap-1"
                                            title="Ajukan Hapus ke PO (Change Request)">
                                            <span>🔒</span>
                                            <span>Ajukan Hapus</span>
                                        </button>
                                    @else
                                        <form method="POST" action="{{ route('milestones.destroy', $m) }}" class="inline"
                                            onsubmit="return confirm('PERINGATAN:\nApakah Anda yakin ingin menghapus milestone \'{{ addslashes($m->title) }}\'?\nSeluruh task di dalam milestone ini juga akan terhapus.')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="px-2.5 py-1 rounded-md bg-rose-50 border border-rose-200 text-rose-700 hover:bg-rose-600 hover:text-white text-[11px] font-bold transition flex items-center gap-1" title="Hapus Milestone">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                                <span>Hapus</span>
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            @endif
                        </div>
                    </div>

                    <div class="divide-y divide-slate-100">
                        @forelse($m->tasks as $t)
                            <div class="p-3.5 pl-6 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs hover:bg-slate-50 transition">
                                <div class="flex items-center gap-3">
                                    <span class="w-2 h-2 rounded-full shrink-0
                                        @if($t->status === 'done') bg-emerald-500
                                        @elseif($t->status === 'in_progress') bg-accent
                                        @else bg-slate-400 @endif">
                                    </span>
                                    <div>
                                        <p class="font-bold text-text-main {{ $t->status === 'done' ? 'line-through text-slate-400' : '' }}">{{ $t->title }}</p>
                                        <p class="text-[11px] text-slate-400 mt-0.5">
                                            PJ: <strong>{{ $t->assignee ? $t->assignee->name : 'Belum Ditugaskan' }}</strong>
                                            @if($t->end_date)
                                                • Tenggat: {{ $t->end_date->translatedFormat('d M Y') }}
                                                @if($t->isOverdue()) <span class="text-rose-600 font-bold">(Terlambat!)</span> @endif
                                            @endif
                                            @if($t->dependency)
                                                • Tergantung pada: <em>{{ $t->dependency->title }}</em>
                                            @endif
                                        </p>
                                    </div>
                                </div>

                                <div class="flex flex-wrap items-center gap-1.5 shrink-0">
                                    @if(isset($baselineTasks[$t->id]))
                                        <span class="text-[10px] font-bold px-1.5 py-0.5 rounded bg-blue-50 text-blue-700 border border-blue-200" title="Task tercatat dalam baseline">
                                            Baseline
                                        </span>
                                        @if($t->end_date && !empty($baselineTasks[$t->id]['end_date']) && $t->end_date->format('Y-m-d') > $baselineTasks[$t->id]['end_date'])
                                            <span class="text-[9px] font-bold px-1 py-0.5 rounded bg-amber-100 text-amber-800" title="Tenggat bergeser melewati target baseline">
                                                ⚠️ Lewat Baseline
                                            </span>
                                        @endif
                                    @endif

                                    @if($t->hasAttachment())
                                        <span class="text-[10px] font-bold px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-800 flex items-center gap-0.5" title="Ada bukti lampiran">
                                            📎
                                        </span>
                                    @endif
                                    <span class="px-2 py-0.5 text-[10px] font-bold rounded-md uppercase
                                        @if($t->status === 'done') bg-emerald-50 text-emerald-700 border border-emerald-300
                                        @elseif($t->status === 'in_progress') bg-blue-50 text-accent border border-blue-200
                                        @else bg-slate-100 text-slate-600 @endif">
                                        {{ str_replace('_', ' ', $t->status) }} ({{ $t->progress_percent }}%)
                                    </span>
                                    <button type="button" onclick="document.getElementById('task-modal-{{ $t->id }}').classList.remove('hidden')"
                                        class="px-2 py-1 rounded bg-slate-100 hover:bg-slate-200 text-slate-700 text-[10px] font-bold transition">
                                        Detail & Bukti
                                    </button>

                                    @php
                                        $canManageThisTask = !$project->isReadOnly() && (
                                            Auth::id() === $t->assigned_to ||
                                            Auth::id() === $project->pm_id ||
                                            Auth::user()->isSuperAdmin()
                                        );
                                    @endphp
                                    @if($canManageThisTask)
                                        @if(isset($pendingTaskCRs[$t->id]))
                                            <span class="text-[10px] font-bold px-1.5 py-0.5 rounded bg-amber-100 text-amber-800 border border-amber-300" title="Permohonan perubahan sedang menunggu persetujuan PO">
                                                ⏳ Review PO
                                            </span>
                                        @endif
                                        <button type="button" onclick="document.getElementById('edit-task-modal-{{ $t->id }}').classList.remove('hidden')"
                                            class="px-2 py-1 rounded bg-blue-50 hover:bg-blue-600 text-blue-700 hover:text-white border border-blue-200 text-[10px] font-bold transition flex items-center gap-1"
                                            title="{{ isset($baselineTasks[$t->id]) && !Auth::user()->isSuperAdmin() ? 'Ajukan Edit ke PO (Change Request)' : 'Edit Rincian Task' }}">
                                            @if(isset($baselineTasks[$t->id]) && !Auth::user()->isSuperAdmin())
                                                <span>🔒 Ajukan Edit</span>
                                            @else
                                                <span>Edit</span>
                                            @endif
                                        </button>

                                        @if(isset($baselineTasks[$t->id]) && !Auth::user()->isSuperAdmin())
                                            <button type="button" onclick="document.getElementById('cr-delete-task-modal-{{ $t->id }}').classList.remove('hidden')"
                                                class="px-2 py-1 rounded bg-rose-50 hover:bg-rose-600 text-rose-600 hover:text-white border border-rose-200 text-[10px] font-bold transition flex items-center gap-1"
                                                title="Ajukan Hapus ke PO (Change Request)">
                                                <span>🔒 Ajukan Hapus</span>
                                            </button>
                                        @else
                                            <form method="POST" action="{{ route('tasks.destroy', $t) }}" class="inline"
                                                onsubmit="return confirm('Hapus task \'{{ addslashes($t->title) }}\'? Tindakan ini tidak dapat dibatalkan.')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="px-2 py-1 rounded bg-rose-50 hover:bg-rose-600 text-rose-600 hover:text-white border border-rose-200 text-[10px] font-bold transition" title="Hapus Task">
                                                    Hapus
                                                </button>
                                            </form>
                                        @endif
                                    @endif
                                </div>
                            </div>
                        @empty
                            <div class="p-4 text-center text-slate-400 text-xs">Belum ada task pada milestone ini.</div>
                        @endforelse
                    </div>
                </div>
            @empty
                <div class="p-8 text-center text-slate-400 text-xs bg-page rounded-lg border border-dashed border-slate-300 space-y-3">
                    <p>Belum ada milestone yang disusun untuk proyek ini.</p>
                    @if($canManageTasks)
                        <button type="button" onclick="openCreateMilestoneModal()"
                            class="px-4 py-2 rounded-lg bg-primary hover:bg-primary-hover text-white font-bold text-xs shadow-xs transition inline-flex items-center gap-1.5 cursor-pointer">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/></svg>
                            <span>Buat Milestone Pertama</span>
                        </button>
                    @endif
                </div>
            @endforelse
        </div>
    </div>

</div>

@include('schedules._baseline_history_modal', ['project' => $project])

<!-- MODAL DETAIL TASK & PROGRESS (UNTUK SETIAP TASK) -->
@foreach($allTasks as $task)
    <div id="task-modal-{{ $task->id }}" class="hidden fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4">
        <div class="bg-surface rounded-2xl max-w-2xl w-full border border-slate-200 shadow-2xl overflow-hidden my-8 animate-in fade-in zoom-in-95 duration-150">
            <!-- Modal Header -->
            <div class="bg-primary text-white p-5 flex items-center justify-between">
                <div>
                    <span class="text-[10px] font-bold uppercase tracking-wider text-blue-200 bg-white/10 px-2 py-0.5 rounded border border-white/15">
                        {{ $task->milestone?->title ?? '-' }}
                    </span>
                    <h3 class="text-base font-extrabold text-white mt-1">{{ $task->title }}</h3>
                </div>
                <button type="button" onclick="document.getElementById('task-modal-{{ $task->id }}').classList.add('hidden')"
                    class="w-8 h-8 rounded-full bg-white/10 hover:bg-white/20 text-white flex items-center justify-center text-base font-bold transition">
                    &times;
                </button>
            </div>

            <div class="p-6 space-y-5 max-h-[75vh] overflow-y-auto text-xs">
                <!-- Info Status, Penanggung Jawab & Tenggat -->
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 bg-page p-3.5 rounded-xl border border-slate-200/80">
                    <div>
                        <span class="text-[10px] font-semibold text-slate-400 block uppercase">Status</span>
                        <span class="inline-block px-2 py-0.5 font-bold rounded text-[11px] mt-0.5
                            @if($task->status === 'done') bg-emerald-100 text-emerald-800
                            @elseif($task->status === 'in_progress') bg-blue-100 text-accent
                            @else bg-slate-200 text-slate-700 @endif">
                            {{ strtoupper(str_replace('_', ' ', $task->status)) }}
                        </span>
                    </div>
                    <div>
                        <span class="text-[10px] font-semibold text-slate-400 block uppercase">Penanggung Jawab</span>
                        <p class="font-extrabold text-text-main mt-0.5 truncate">{{ $task->assignee ? $task->assignee->name : 'Unassigned' }}</p>
                    </div>
                    <div>
                        <span class="text-[10px] font-semibold text-slate-400 block uppercase">Mulai</span>
                        <p class="font-bold text-text-main mt-0.5">{{ $task->start_date ? $task->start_date->translatedFormat('d M Y') : '-' }}</p>
                    </div>
                    <div>
                        <span class="text-[10px] font-semibold text-slate-400 block uppercase">Tenggat Selesai</span>
                        <p class="font-bold mt-0.5 {{ $task->isOverdue() ? 'text-rose-600' : 'text-text-main' }}">
                            {{ $task->end_date ? $task->end_date->translatedFormat('d M Y') : '-' }}
                        </p>
                    </div>
                </div>

                <!-- Info Acuan Baseline jika terdaftar -->
                @if(isset($baselineTasks[$task->id]))
                    <div class="p-3 bg-blue-50/60 rounded-xl border border-blue-200 text-xs flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                        <div class="flex items-center gap-2">
                            <span class="text-base">📌</span>
                            <div>
                                <span class="font-bold text-logo-blue">Target Acuan Baseline ({{ $baseline->label }}):</span>
                                <p class="text-slate-600 text-[11px] mt-0.5">
                                    Target asli: <strong>{{ !empty($baselineTasks[$task->id]['start_date']) ? \Carbon\Carbon::parse($baselineTasks[$task->id]['start_date'])->translatedFormat('d M Y') : '-' }}</strong> s/d <strong>{{ !empty($baselineTasks[$task->id]['end_date']) ? \Carbon\Carbon::parse($baselineTasks[$task->id]['end_date'])->translatedFormat('d M Y') : '-' }}</strong>
                                    @if($task->end_date && !empty($baselineTasks[$task->id]['end_date']) && $task->end_date->format('Y-m-d') > $baselineTasks[$task->id]['end_date'])
                                        <span class="text-rose-600 font-bold ml-1">(Mengalami pergeseran jadwal)</span>
                                    @endif
                                </p>
                            </div>
                        </div>
                        <span class="px-2 py-0.5 text-[10px] font-bold rounded bg-blue-100 text-blue-800 shrink-0">Tercatat di Baseline</span>
                    </div>
                @endif

                <!-- Info Permohonan Perubahan Pending -->
                @if(isset($pendingTaskCRs[$task->id]))
                    <div class="p-3 bg-amber-50 rounded-xl border border-amber-300 text-xs flex items-center gap-2.5">
                        <span class="text-lg">⏳</span>
                        <div>
                            <span class="font-bold text-amber-900">Permohonan Perubahan Sedang Menunggu Review PO:</span>
                            <p class="text-amber-800 text-[11px] mt-0.5">
                                Alasan: "{{ $pendingTaskCRs[$task->id]->reason }}" (Diajukan oleh: {{ $pendingTaskCRs[$task->id]->requester?->name }})
                            </p>
                        </div>
                    </div>
                @endif

                <!-- Bar Progres Task -->
                <div>
                    <div class="flex items-center justify-between mb-1">
                        <span class="font-bold text-text-main">Capaian Progres Pengerjaan</span>
                        <span class="font-extrabold {{ $task->status === 'done' ? 'text-emerald-700' : 'text-accent' }} text-sm">{{ $task->progress_percent }}%</span>
                    </div>
                    <div class="w-full bg-slate-100 rounded-full h-2.5 overflow-hidden">
                        <div class="h-2.5 rounded-full {{ $task->status === 'done' ? 'bg-emerald-500' : 'bg-accent' }} transition-all"
                            style="width: {{ $task->progress_percent }}%"></div>
                    </div>
                </div>

                @if($task->description)
                    <div>
                        <span class="text-[11px] font-bold text-slate-500 uppercase tracking-wider block mb-1">Deskripsi / Lingkup Task</span>
                        <div class="p-3 bg-slate-50 rounded-lg border border-slate-200/80 text-text-main whitespace-pre-line leading-relaxed">
                            {{ $task->description }}
                        </div>
                    </div>
                @endif

                <!-- Catatan Progres Terakhir -->
                <div>
                    <span class="text-[11px] font-bold text-slate-500 uppercase tracking-wider block mb-1">Catatan Progres Saat Ini</span>
                    @if($task->progress_notes)
                        <div class="p-3 bg-blue-50/50 rounded-lg border border-blue-200/60 text-slate-700 whitespace-pre-line leading-relaxed">
                            {{ $task->progress_notes }}
                        </div>
                    @else
                        <p class="text-slate-400 italic">Belum ada catatan progres yang dituliskan.</p>
                    @endif
                </div>

                <!-- Bukti Dokumen / Gambar Lampiran -->
                <div>
                    <span class="text-[11px] font-bold text-slate-500 uppercase tracking-wider block mb-1">Lampiran Bukti Pengerjaan</span>
                    @if($task->hasAttachment())
                        <div class="p-4 bg-emerald-50/40 rounded-xl border border-emerald-200 space-y-3">
                            <div class="flex items-center justify-between gap-3">
                                <div class="flex items-center gap-2 overflow-hidden">
                                    <span class="text-lg">📎</span>
                                    <div class="truncate">
                                        <p class="font-bold text-emerald-900 truncate">{{ $task->attachment_name }}</p>
                                        <p class="text-[10px] text-slate-400">
                                            Diunggah: {{ $task->attachment_uploaded_at ? $task->attachment_uploaded_at->translatedFormat('d M Y, H:i') : '-' }}
                                        </p>
                                    </div>
                                </div>
                                <a href="{{ route('tasks.download_attachment', $task) }}"
                                    class="px-3 py-1.5 rounded-md bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs transition shrink-0 flex items-center gap-1 shadow-xs">
                                    <span>⬇ Unduh Bukti</span>
                                </a>
                            </div>

                            <!-- Preview jika file gambar -->
                            @if($task->isAttachmentImage())
                                <div class="pt-2 border-t border-emerald-200/60">
                                    <p class="text-[10px] font-semibold text-slate-500 mb-1.5">Preview Lampiran Gambar:</p>
                                    <div class="rounded-lg overflow-hidden border border-slate-200 max-h-60 bg-black/5 flex items-center justify-center">
                                        <img src="{{ $task->attachmentUrl() }}" alt="Bukti Progres" class="max-h-60 w-auto object-contain">
                                    </div>
                                </div>
                            @endif
                        </div>
                    @else
                        <div class="p-3 bg-slate-50 rounded-lg border border-slate-200/80 text-slate-400 italic">
                            Belum ada dokumen atau gambar bukti pengerjaan yang dilampirkan.
                        </div>
                    @endif
                </div>

                <!-- Form Update Progres & Unggah Bukti -->
                @php
                    $canEditProgress = !$project->isReadOnly() && (
                        Auth::id() === $task->assigned_to ||
                        Auth::id() === $project->pm_id ||
                        Auth::user()->isSuperAdmin()
                    );
                @endphp

                @if($canEditProgress)
                    <div class="pt-4 border-t border-slate-200">
                        <div class="flex items-center justify-between mb-3">
                            <h4 class="font-extrabold text-xs text-logo-blue uppercase tracking-wider">Perbarui Progres & Unggah Bukti</h4>
                            @if(Auth::id() === $task->assigned_to)
                                <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-blue-100 text-accent">Anda Penanggung Jawab</span>
                            @endif
                        </div>

                        <form method="POST" action="{{ route('tasks.update_progress', $task) }}" enctype="multipart/form-data" class="space-y-3 bg-slate-50 p-4 rounded-xl border border-slate-200">
                            @csrf
                            <div>
                                <div class="flex items-center justify-between mb-1">
                                    <label class="font-semibold text-text-main text-[11px]">Persentase Capaian (%) <span class="text-rose-500">*</span></label>
                                    <span id="slider-val-{{ $task->id }}" class="font-extrabold text-accent text-xs">{{ $task->progress_percent }}%</span>
                                </div>
                                <input type="range" name="progress_percent" min="0" max="100" step="5" value="{{ $task->progress_percent }}"
                                    oninput="document.getElementById('slider-val-{{ $task->id }}').innerText = this.value + '%'"
                                    class="w-full accent-accent cursor-pointer">
                                <div class="flex justify-between text-[10px] text-slate-400 mt-0.5">
                                    <span>0% (Belum Mulai)</span>
                                    <span>50% (Sedang Pengerjaan)</span>
                                    <span>100% (Selesai Tuntas)</span>
                                </div>
                            </div>

                            <div>
                                <label class="block font-semibold text-text-main text-[11px] mb-1">Catatan Capaian Progres</label>
                                <textarea name="progress_notes" rows="2" placeholder="Tuliskan sampai sejauh mana tahap pengerjaan telah diselesaikan..."
                                    class="w-full px-3 py-1.5 rounded-md border text-xs focus:border-accent outline-none bg-white resize-none">{{ $task->progress_notes }}</textarea>
                            </div>

                            <div>
                                <label class="block font-semibold text-text-main text-[11px] mb-1">Unggah Lampiran Bukti (Gambar / Dokumen)</label>
                                <input type="file" name="attachment" accept="image/*,.pdf,.doc,.docx,.zip,.rar"
                                    class="w-full text-xs text-slate-600 file:mr-3 file:py-1.5 file:px-3 file:rounded-md file:border-0 file:text-xs file:font-bold file:bg-primary file:text-white hover:file:bg-primary-hover cursor-pointer border rounded-md bg-white p-1">
                                <p class="text-[10px] text-slate-400 mt-1">Mendukung file Gambar (JPG/PNG), Dokumen PDF/Word, atau Arsip ZIP (Maksimal 25MB).</p>
                            </div>

                            <div class="flex justify-end pt-1">
                                <button type="submit" class="px-4 py-2 rounded-md bg-accent hover:bg-accent-hover text-white font-bold text-xs shadow-xs transition flex items-center gap-1.5">
                                    <span>Simpan & Perbarui Progres</span>
                                    <span>&rarr;</span>
                                </button>
                            </div>
                        </form>
                    </div>
                @endif
            </div>

            <!-- Modal Footer -->
            <div class="bg-page px-6 py-3 border-t border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    @php
                        $canManageThisTask = !$project->isReadOnly() && (
                            Auth::id() === $task->assigned_to ||
                            Auth::id() === $project->pm_id ||
                            Auth::user()->isSuperAdmin()
                        );
                    @endphp
                    @if($canManageThisTask)
                        @if(isset($baselineTasks[$task->id]) && !Auth::user()->isSuperAdmin())
                            <button type="button" onclick="document.getElementById('task-modal-{{ $task->id }}').classList.add('hidden'); document.getElementById('cr-delete-task-modal-{{ $task->id }}').classList.remove('hidden');"
                                class="px-3 py-1.5 rounded-md bg-rose-50 border border-rose-200 text-rose-700 hover:bg-rose-600 hover:text-white text-xs font-bold transition flex items-center gap-1.5"
                                title="Ajukan Hapus ke PO (Change Request)">
                                <span>🔒</span>
                                <span>Ajukan Hapus ke PO</span>
                            </button>
                        @else
                            <form method="POST" action="{{ route('tasks.destroy', $task) }}" class="inline"
                                onsubmit="return confirm('PERINGATAN:\nHapus task \'{{ addslashes($task->title) }}\'? Tindakan ini tidak dapat dibatalkan.')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="px-3 py-1.5 rounded-md bg-rose-50 border border-rose-200 text-rose-700 hover:bg-rose-600 hover:text-white text-xs font-bold transition flex items-center gap-1.5">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                    <span>Hapus Task</span>
                                </button>
                            </form>
                        @endif
                    @endif
                </div>

                <div class="flex items-center gap-2 justify-end">
                    @if($canManageThisTask)
                        <button type="button" onclick="document.getElementById('task-modal-{{ $task->id }}').classList.add('hidden'); document.getElementById('edit-task-modal-{{ $task->id }}').classList.remove('hidden');"
                            class="px-3.5 py-1.5 rounded-md bg-blue-50 border border-blue-200 text-blue-700 hover:bg-blue-600 hover:text-white text-xs font-bold transition flex items-center gap-1.5">
                            @if(isset($baselineTasks[$task->id]) && !Auth::user()->isSuperAdmin())
                                <span>🔒</span>
                                <span>Ajukan Edit ke PO</span>
                            @else
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                <span>Edit Rincian Task</span>
                            @endif
                        </button>
                    @endif
                    <button type="button" onclick="document.getElementById('task-modal-{{ $task->id }}').classList.add('hidden')"
                        class="px-4 py-1.5 rounded-md border border-slate-300 text-xs font-bold text-slate-700 hover:bg-slate-100 transition">
                        Tutup
                    </button>
                </div>
            </div>
        </div>
    </div>
@endforeach

<!-- MODAL EDIT MILESTONE (PM & SUPER ADMIN) -->
@foreach($milestones as $m)
    @if((Auth::id() === $project->pm_id || Auth::user()->isSuperAdmin()) && !$project->isReadOnly())
        <div id="edit-milestone-modal-{{ $m->id }}" class="hidden fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4">
            <div class="bg-surface rounded-2xl max-w-lg w-full border border-slate-200 shadow-2xl overflow-hidden my-8 animate-in fade-in zoom-in-95 duration-150">
                <div class="bg-primary text-white p-5 flex items-center justify-between">
                    <div>
                        <span class="text-[10px] font-bold uppercase tracking-wider text-blue-200">WBS Milestone</span>
                        <h3 class="text-base font-extrabold text-white mt-0.5">Edit Milestone</h3>
                    </div>
                    <button type="button" onclick="document.getElementById('edit-milestone-modal-{{ $m->id }}').classList.add('hidden')"
                        class="w-8 h-8 rounded-full bg-white/10 hover:bg-white/20 text-white flex items-center justify-center text-base font-bold transition">
                        &times;
                    </button>
                </div>

                @if(isset($baselineMilestones[$m->id]) && !Auth::user()->isSuperAdmin())
                    <form method="POST" action="{{ route('change_requests.store', $project) }}" class="p-6 space-y-4 text-xs">
                        @csrf
                        <input type="hidden" name="type" value="schedule">
                        <input type="hidden" name="target_type" value="milestone">
                        <input type="hidden" name="target_id" value="{{ $m->id }}">
                        <input type="hidden" name="target_action" value="edit">

                        <div class="p-3 bg-amber-50 rounded-xl border border-amber-200 text-amber-900 space-y-1.5">
                            <p class="font-bold flex items-center gap-1.5 text-xs text-amber-900">
                                <span>🔒 Terikat Baseline Aktif ({{ $baseline->label ?? 'Baseline V1' }})</span>
                            </p>
                            <p class="text-[11px] text-amber-800">
                                Milestone ini telah menjadi bagian dari Baseline resmi. Jika jadwal selesai melewati target proyek, durasi & target selesai proyek akan otomatis ikut bertambah saat disetujui PO (cukup 1x approval).
                            </p>
                            <a href="{{ route('projects.show', $project) }}#changes" class="inline-block text-[11px] font-bold text-accent hover:underline">
                                Ingin ubah beberapa milestone & durasi sekaligus? Ajukan di tab Perubahan Proyek &rarr;
                            </a>
                        </div>

                        <div>
                            <label class="block text-[11px] font-semibold text-text-main mb-1">Alasan Permohonan Perubahan <span class="text-rose-500">*</span></label>
                            <input type="text" name="reason" required placeholder="Jelaskan alasan mengapa jadwal milestone perlu diubah..." class="w-full px-3 py-2 rounded-md border text-xs focus:border-accent outline-none">
                        </div>

                        <div>
                            <label class="block text-[11px] font-semibold text-text-main mb-1">Usulan Judul Milestone <span class="text-rose-500">*</span></label>
                            <input type="text" name="target_title" value="{{ $m->title }}" required class="w-full px-3 py-2 rounded-md border text-xs focus:border-accent outline-none">
                        </div>

                        <div>
                            <label class="block text-[11px] font-semibold text-text-main mb-1">Usulan Deskripsi Milestone</label>
                            <textarea name="target_description" rows="2" class="w-full px-3 py-2 rounded-md border text-xs focus:border-accent outline-none">{{ $m->description }}</textarea>
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-[11px] font-semibold text-text-main mb-1">Usulan Tanggal Mulai <span class="text-rose-500">*</span></label>
                                <input type="date" name="target_start_date" value="{{ $m->start_date->format('Y-m-d') }}" required class="w-full px-2 py-1.5 rounded-md border text-xs outline-none">
                            </div>
                            <div>
                                <label class="block text-[11px] font-semibold text-text-main mb-1">Usulan Tanggal Selesai <span class="text-rose-500">*</span></label>
                                <input type="date" name="target_end_date" value="{{ $m->end_date->format('Y-m-d') }}" required class="w-full px-2 py-1.5 rounded-md border text-xs outline-none">
                            </div>
                        </div>

                        <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2">
                            <button type="button" onclick="document.getElementById('edit-milestone-modal-{{ $m->id }}').classList.add('hidden')"
                                class="px-3.5 py-1.5 rounded-md border border-slate-300 text-xs font-bold text-slate-700 hover:bg-slate-100 transition">
                                Batal
                            </button>
                            <button type="submit" class="px-4 py-1.5 rounded-md bg-accent hover:bg-accent-hover text-white font-bold text-xs shadow-xs transition flex items-center gap-1.5">
                                <span>Kirim Permohonan ke PO (CR)</span>
                                <span>&rarr;</span>
                            </button>
                        </div>
                    </form>
                @else
                    <form method="POST" action="{{ route('milestones.update', $m) }}" class="p-6 space-y-4 text-xs">
                        @csrf
                        @method('PUT')

                        @if(isset($baselineMilestones[$m->id]))
                            <div class="p-3 bg-blue-50/70 rounded-xl border border-blue-200 text-slate-700 space-y-1">
                                <p class="font-bold text-logo-blue flex items-center gap-1.5">
                                    <span>Terikat Baseline Aktif ({{ $baseline->label }}):</span>
                                </p>
                                <p class="text-[11px] text-slate-600">
                                    Target awal: <strong>{{ \Carbon\Carbon::parse($baselineMilestones[$m->id]['start_date'])->translatedFormat('d M Y') }}</strong> s/d <strong>{{ \Carbon\Carbon::parse($baselineMilestones[$m->id]['end_date'])->translatedFormat('d M Y') }}</strong>
                                </p>
                                <p class="text-[10px] text-slate-500 italic mt-0.5">
                                    Anda memiliki hak akses Super Admin untuk langsung memperbarui milestone ini.
                                </p>
                            </div>
                        @endif

                        <div>
                            <label class="block text-[11px] font-semibold text-text-main mb-1">Judul Milestone <span class="text-rose-500">*</span></label>
                            <input type="text" name="title" value="{{ $m->title }}" required class="w-full px-3 py-2 rounded-md border text-xs focus:border-accent outline-none">
                        </div>

                        <div>
                            <label class="block text-[11px] font-semibold text-text-main mb-1">Deskripsi Milestone</label>
                            <textarea name="description" rows="2" class="w-full px-3 py-2 rounded-md border text-xs focus:border-accent outline-none">{{ $m->description }}</textarea>
                        </div>

                        @php $projectTargetMax = $project->target_end_date?->format('Y-m-d'); @endphp
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-[11px] font-semibold text-text-main mb-1">Tanggal Mulai <span class="text-rose-500">*</span></label>
                                <input type="date" name="start_date" value="{{ $m->start_date->format('Y-m-d') }}" @if($projectTargetMax) max="{{ $projectTargetMax }}" @endif required class="w-full px-2 py-1.5 rounded-md border text-xs outline-none">
                            </div>
                            <div>
                                <label class="block text-[11px] font-semibold text-text-main mb-1">Tanggal Selesai <span class="text-rose-500">*</span></label>
                                <input type="date" name="end_date" value="{{ $m->end_date->format('Y-m-d') }}" @if($projectTargetMax) max="{{ $projectTargetMax }}" @endif required class="w-full px-2 py-1.5 rounded-md border text-xs outline-none">
                            </div>
                        </div>

                        <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2">
                            <button type="button" onclick="document.getElementById('edit-milestone-modal-{{ $m->id }}').classList.add('hidden')"
                                class="px-3.5 py-1.5 rounded-md border border-slate-300 text-xs font-bold text-slate-700 hover:bg-slate-100 transition">
                                Batal
                            </button>
                            <button type="submit" class="px-4 py-1.5 rounded-md bg-accent hover:bg-accent-hover text-white font-bold text-xs shadow-xs transition">
                                Simpan Perubahan Milestone
                            </button>
                        </div>
                    </form>
                @endif
            </div>
        </div>
    @endif
@endforeach

<!-- MODAL EDIT TASK (ASSIGNEE, PM & SUPER ADMIN) -->
@foreach($allTasks as $task)
    @php
        $canManageThisTask = !$project->isReadOnly() && (
            Auth::id() === $task->assigned_to ||
            Auth::id() === $project->pm_id ||
            Auth::user()->isSuperAdmin()
        );
    @endphp
    @if($canManageThisTask)
        <div id="edit-task-modal-{{ $task->id }}" class="hidden fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4">
            <div class="bg-surface rounded-2xl max-w-lg w-full border border-slate-200 shadow-2xl overflow-hidden my-8 animate-in fade-in zoom-in-95 duration-150">
                <div class="bg-primary text-white p-5 flex items-center justify-between">
                    <div>
                        <span class="text-[10px] font-bold uppercase tracking-wider text-blue-200">Manajemen Task</span>
                        <h3 class="text-base font-extrabold text-white mt-0.5">Edit Rincian Task</h3>
                    </div>
                    <button type="button" onclick="document.getElementById('edit-task-modal-{{ $task->id }}').classList.add('hidden')"
                        class="w-8 h-8 rounded-full bg-white/10 hover:bg-white/20 text-white flex items-center justify-center text-base font-bold transition">
                        &times;
                    </button>
                </div>

                @if(isset($baselineTasks[$task->id]) && !Auth::user()->isSuperAdmin())
                    {{-- CR FORM: Task terikat Baseline, ajukan Change Request ke PO --}}
                    <form method="POST" action="{{ route('change_requests.store', $project) }}" class="p-6 space-y-4 text-xs">
                        @csrf
                        <input type="hidden" name="type" value="schedule">
                        <input type="hidden" name="target_type" value="task">
                        <input type="hidden" name="target_id" value="{{ $task->id }}">
                        <input type="hidden" name="target_action" value="edit">

                        <div class="p-3 bg-amber-50 rounded-xl border border-amber-200 text-amber-900 space-y-1">
                            <p class="font-bold flex items-center gap-1.5 text-xs text-amber-900">
                                <span>🔒 Terikat Baseline Aktif ({{ $baseline->label ?? 'Baseline V1' }})</span>
                            </p>
                            <p class="text-[11px] text-amber-800">
                                Task ini telah menjadi bagian dari Baseline resmi. Setiap perubahan rincian wajib diajukan sebagai <strong>Permohonan Perubahan (Change Request)</strong> untuk disetujui Product Owner (PO).
                            </p>
                            <p class="text-[11px] text-slate-600 mt-1">
                                Target awal: <strong>{{ !empty($baselineTasks[$task->id]['start_date']) ? \Carbon\Carbon::parse($baselineTasks[$task->id]['start_date'])->translatedFormat('d M Y') : '-' }}</strong> s/d <strong>{{ !empty($baselineTasks[$task->id]['end_date']) ? \Carbon\Carbon::parse($baselineTasks[$task->id]['end_date'])->translatedFormat('d M Y') : '-' }}</strong>
                            </p>
                        </div>

                        <div>
                            <label class="block text-[11px] font-semibold text-text-main mb-1">Alasan Permohonan Perubahan <span class="text-rose-500">*</span></label>
                            <input type="text" name="reason" required placeholder="Jelaskan alasan mengapa task ini perlu diubah..." class="w-full px-3 py-2 rounded-md border text-xs focus:border-accent outline-none">
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-[11px] font-semibold text-text-main mb-1">Usulan Milestone <span class="text-rose-500">*</span></label>
                                <select name="target_milestone_id" required class="w-full px-2.5 py-1.5 rounded-md border text-xs bg-white focus:border-accent outline-none">
                                    @foreach($milestones as $m)
                                        <option value="{{ $m->id }}" {{ $task->milestone_id === $m->id ? 'selected' : '' }}>
                                            {{ $m->title }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-[11px] font-semibold text-text-main mb-1">Usulan Penanggung Jawab</label>
                                @if(Auth::id() === $project->pm_id || Auth::user()->isSuperAdmin())
                                    <select name="target_assigned_to" class="w-full px-2.5 py-1.5 rounded-md border text-xs bg-white focus:border-accent outline-none">
                                        @if($project->pm)
                                            <option value="{{ $project->pm->id }}" {{ $task->assigned_to === $project->pm->id ? 'selected' : '' }}>
                                                {{ $project->pm->name }} (Project Manager)
                                            </option>
                                        @endif
                                        @foreach($project->teamMembers->where('status', 'accepted') as $tm)
                                            @if($tm->user)
                                                <option value="{{ $tm->user_id }}" {{ $task->assigned_to === $tm->user_id ? 'selected' : '' }}>
                                                    {{ $tm->user->name }} ({{ $tm->role_in_project }})
                                                </option>
                                            @endif
                                        @endforeach
                                    </select>
                                @else
                                    <div class="px-2.5 py-1.5 rounded-md border border-slate-200 bg-slate-50 text-xs flex items-center justify-between" title="Hanya PM yang dapat mengubah penanggung jawab task">
                                        <span class="font-bold text-text-main truncate">{{ $task->assignee?->name ?? 'Belum Ditugaskan' }}</span>
                                        <span class="text-[10px] text-slate-400 font-semibold shrink-0">Hanya PM</span>
                                    </div>
                                @endif
                            </div>
                        </div>

                        <div>
                            <label class="block text-[11px] font-semibold text-text-main mb-1">Usulan Judul Task <span class="text-rose-500">*</span></label>
                            <input type="text" name="target_title" value="{{ $task->title }}" required class="w-full px-3 py-1.5 rounded-md border text-xs focus:border-accent outline-none">
                        </div>

                        <div>
                            <label class="block text-[11px] font-semibold text-text-main mb-1">Usulan Deskripsi Pengerjaan</label>
                            <textarea name="target_description" rows="2" class="w-full px-3 py-1.5 rounded-md border text-xs focus:border-accent outline-none">{{ $task->description }}</textarea>
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-[11px] font-semibold text-text-main mb-1">Usulan Tanggal Mulai</label>
                                <input type="date" name="target_start_date" value="{{ $task->start_date?->format('Y-m-d') }}" class="w-full px-2 py-1.5 rounded-md border text-xs outline-none">
                            </div>
                            <div>
                                <label class="block text-[11px] font-semibold text-text-main mb-1">Usulan Tenggat Selesai</label>
                                <input type="date" name="target_end_date" value="{{ $task->end_date?->format('Y-m-d') }}" class="w-full px-2 py-1.5 rounded-md border text-xs outline-none">
                            </div>
                        </div>

                        <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2">
                            <button type="button" onclick="document.getElementById('edit-task-modal-{{ $task->id }}').classList.add('hidden')"
                                class="px-3.5 py-1.5 rounded-md border border-slate-300 text-xs font-bold text-slate-700 hover:bg-slate-100 transition">
                                Batal
                            </button>
                            <button type="submit" class="px-4 py-1.5 rounded-md bg-accent hover:bg-accent-hover text-white font-bold text-xs shadow-xs transition flex items-center gap-1.5">
                                <span>Kirim Permohonan ke PO (CR)</span>
                                <span>&rarr;</span>
                            </button>
                        </div>
                    </form>
                @else
                    {{-- DIRECT EDIT FORM: SuperAdmin atau task belum terikat Baseline --}}
                    <form method="POST" action="{{ route('tasks.update', $task) }}" class="p-6 space-y-4 text-xs">
                        @csrf
                        @method('PUT')

                        @if(isset($baselineTasks[$task->id]))
                            <div class="p-3 bg-blue-50/70 rounded-xl border border-blue-200 text-slate-700 space-y-1">
                                <p class="font-bold text-logo-blue flex items-center gap-1.5">
                                    <span>Terikat Baseline Aktif ({{ $baseline->label }}):</span>
                                </p>
                                <p class="text-[11px] text-slate-600">
                                    Target awal: <strong>{{ !empty($baselineTasks[$task->id]['start_date']) ? \Carbon\Carbon::parse($baselineTasks[$task->id]['start_date'])->translatedFormat('d M Y') : '-' }}</strong> s/d <strong>{{ !empty($baselineTasks[$task->id]['end_date']) ? \Carbon\Carbon::parse($baselineTasks[$task->id]['end_date'])->translatedFormat('d M Y') : '-' }}</strong>
                                </p>
                                <p class="text-[10px] text-slate-500 italic mt-0.5">
                                    Anda memiliki hak akses Super Admin untuk langsung memperbarui task ini.
                                </p>
                            </div>
                        @endif

                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-[11px] font-semibold text-text-main mb-1">Pilih Milestone <span class="text-rose-500">*</span></label>
                                <select name="milestone_id" required class="w-full px-2.5 py-1.5 rounded-md border text-xs bg-white focus:border-accent outline-none">
                                    @foreach($milestones as $m)
                                        <option value="{{ $m->id }}" {{ $task->milestone_id === $m->id ? 'selected' : '' }}>
                                            {{ $m->title }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-[11px] font-semibold text-text-main mb-1">Penanggung Jawab</label>
                                @if(Auth::id() === $project->pm_id || Auth::user()->isSuperAdmin())
                                    <select name="assigned_to" class="w-full px-2.5 py-1.5 rounded-md border text-xs bg-white focus:border-accent outline-none">
                                        @if($project->pm)
                                            <option value="{{ $project->pm->id }}" {{ $task->assigned_to === $project->pm->id ? 'selected' : '' }}>
                                                {{ $project->pm->name }} (Project Manager)
                                            </option>
                                        @endif
                                        @foreach($project->teamMembers->where('status', 'accepted') as $tm)
                                            @if($tm->user)
                                                <option value="{{ $tm->user_id }}" {{ $task->assigned_to === $tm->user_id ? 'selected' : '' }}>
                                                    {{ $tm->user->name }} ({{ $tm->role_in_project }})
                                                </option>
                                            @endif
                                        @endforeach
                                    </select>
                                @else
                                    <div class="px-2.5 py-1.5 rounded-md border border-slate-200 bg-slate-50 text-xs flex items-center justify-between" title="Hanya PM yang dapat mengatur penanggung jawab task">
                                        <span class="font-bold text-text-main truncate">{{ $task->assignee?->name ?? 'Belum Ditugaskan' }}</span>
                                        <span class="text-[10px] text-slate-400 font-semibold shrink-0">Hanya PM</span>
                                    </div>
                                @endif
                            </div>
                        </div>

                        <div>
                            <label class="block text-[11px] font-semibold text-text-main mb-1">Judul Task <span class="text-rose-500">*</span></label>
                            <input type="text" name="title" value="{{ $task->title }}" required class="w-full px-3 py-1.5 rounded-md border text-xs focus:border-accent outline-none">
                        </div>

                        <div>
                            <label class="block text-[11px] font-semibold text-text-main mb-1">Deskripsi Pengerjaan</label>
                            <textarea name="description" rows="2" class="w-full px-3 py-1.5 rounded-md border text-xs focus:border-accent outline-none">{{ $task->description }}</textarea>
                        </div>

                        @php
                            $taskMsMin = $task->milestone?->start_date?->format('Y-m-d');
                            $taskMsEnd = $task->milestone?->end_date?->format('Y-m-d');
                            $projTarget = $project->target_end_date?->format('Y-m-d');
                            $taskMaxDate = ($taskMsEnd && $projTarget) ? min($taskMsEnd, $projTarget) : ($taskMsEnd ?: $projTarget);
                        @endphp
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-[11px] font-semibold text-text-main mb-1">Tanggal Mulai</label>
                                <input type="date" name="start_date" value="{{ $task->start_date?->format('Y-m-d') }}"
                                    @if($taskMsMin) min="{{ $taskMsMin }}" @endif
                                    @if($taskMaxDate) max="{{ $taskMaxDate }}" @endif
                                    class="w-full px-2 py-1.5 rounded-md border text-xs outline-none">
                            </div>
                            <div>
                                <label class="block text-[11px] font-semibold text-text-main mb-1">Tenggat Selesai</label>
                                <input type="date" name="end_date" value="{{ $task->end_date?->format('Y-m-d') }}"
                                    @if($taskMsMin) min="{{ $taskMsMin }}" @endif
                                    @if($taskMaxDate) max="{{ $taskMaxDate }}" @endif
                                    class="w-full px-2 py-1.5 rounded-md border text-xs outline-none">
                            </div>
                        </div>

                        <div>
                            <label class="block text-[11px] font-semibold text-text-main mb-1">Tergantung pada Task (Dependency)</label>
                            <select name="depends_on" class="w-full px-2.5 py-1.5 rounded-md border text-xs bg-white focus:border-accent outline-none">
                                <option value="">-- Tidak Ada Dependensi --</option>
                                @foreach($allTasks->where('id', '!=', $task->id) as $dep)
                                    <option value="{{ $dep->id }}" {{ $task->depends_on === $dep->id ? 'selected' : '' }}>
                                        {{ $dep->title }} ({{ $dep->milestone?->title ?? '-' }})
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2">
                            <button type="button" onclick="document.getElementById('edit-task-modal-{{ $task->id }}').classList.add('hidden')"
                                class="px-3.5 py-1.5 rounded-md border border-slate-300 text-xs font-bold text-slate-700 hover:bg-slate-100 transition">
                                Batal
                            </button>
                            <button type="submit" class="px-4 py-1.5 rounded-md bg-accent hover:bg-accent-hover text-white font-bold text-xs shadow-xs transition">
                                Simpan Perubahan Task
                            </button>
                        </div>
                    </form>
                @endif
            </div>
        </div>
    @endif
@endforeach

{{-- MODAL CR DELETE TASK (Ajukan Hapus Task ke PO via Change Request) --}}
@foreach($allTasks as $task)
    @if(isset($baselineTasks[$task->id]) && !Auth::user()->isSuperAdmin() && !$project->isReadOnly())
        @php
            $canManageCRDelete = Auth::id() === $task->assigned_to || Auth::id() === $project->pm_id;
        @endphp
        @if($canManageCRDelete)
            <div id="cr-delete-task-modal-{{ $task->id }}" class="hidden fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4">
                <div class="bg-surface rounded-2xl max-w-md w-full border border-slate-200 shadow-2xl overflow-hidden my-8 animate-in fade-in zoom-in-95 duration-150">
                    <div class="bg-rose-600 text-white p-5 flex items-center justify-between">
                        <div>
                            <span class="text-[10px] font-bold uppercase tracking-wider text-rose-200">Permohonan Penghapusan</span>
                            <h3 class="text-base font-extrabold text-white mt-0.5">🔒 Ajukan Hapus Task ke PO</h3>
                        </div>
                        <button type="button" onclick="document.getElementById('cr-delete-task-modal-{{ $task->id }}').classList.add('hidden')"
                            class="w-8 h-8 rounded-full bg-white/10 hover:bg-white/20 text-white flex items-center justify-center text-base font-bold transition">
                            &times;
                        </button>
                    </div>

                    <form method="POST" action="{{ route('change_requests.store', $project) }}" class="p-6 space-y-4 text-xs">
                        @csrf
                        <input type="hidden" name="type" value="schedule">
                        <input type="hidden" name="target_type" value="task">
                        <input type="hidden" name="target_id" value="{{ $task->id }}">
                        <input type="hidden" name="target_action" value="delete">

                        <div class="p-3 bg-rose-50 rounded-xl border border-rose-200 text-rose-900 space-y-1">
                            <p class="font-bold text-xs">Task yang akan diajukan untuk dihapus:</p>
                            <p class="text-[11px]">
                                <strong>{{ $task->title }}</strong> (Milestone: {{ $task->milestone?->title ?? '-' }})
                            </p>
                            <p class="text-[10px] text-rose-700 italic mt-1">
                                Task ini terikat Baseline Aktif. Penghapusan wajib melalui persetujuan PO.
                            </p>
                        </div>

                        <div>
                            <label class="block text-[11px] font-semibold text-text-main mb-1">Alasan Penghapusan <span class="text-rose-500">*</span></label>
                            <textarea name="reason" rows="3" required placeholder="Jelaskan alasan mengapa task ini perlu dihapus dari jadwal proyek..."
                                class="w-full px-3 py-2 rounded-md border text-xs focus:border-rose-400 outline-none"></textarea>
                        </div>

                        <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2">
                            <button type="button" onclick="document.getElementById('cr-delete-task-modal-{{ $task->id }}').classList.add('hidden')"
                                class="px-3.5 py-1.5 rounded-md border border-slate-300 text-xs font-bold text-slate-700 hover:bg-slate-100 transition">
                                Batal
                            </button>
                            <button type="submit" class="px-4 py-1.5 rounded-md bg-rose-600 hover:bg-rose-700 text-white font-bold text-xs shadow-xs transition flex items-center gap-1.5">
                                <span>Kirim Permohonan Hapus ke PO</span>
                                <span>&rarr;</span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        @endif
    @endif
@endforeach

{{-- MODAL CR DELETE MILESTONE (Ajukan Hapus Milestone ke PO via Change Request) --}}
@foreach($milestones as $m)
    @if(isset($baselineMilestones[$m->id]) && !Auth::user()->isSuperAdmin() && !$project->isReadOnly())
        @if(Auth::id() === $project->pm_id)
            <div id="cr-delete-milestone-modal-{{ $m->id }}" class="hidden fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4">
                <div class="bg-surface rounded-2xl max-w-md w-full border border-slate-200 shadow-2xl overflow-hidden my-8 animate-in fade-in zoom-in-95 duration-150">
                    <div class="bg-rose-600 text-white p-5 flex items-center justify-between">
                        <div>
                            <span class="text-[10px] font-bold uppercase tracking-wider text-rose-200">Permohonan Penghapusan</span>
                            <h3 class="text-base font-extrabold text-white mt-0.5">🔒 Ajukan Hapus Milestone ke PO</h3>
                        </div>
                        <button type="button" onclick="document.getElementById('cr-delete-milestone-modal-{{ $m->id }}').classList.add('hidden')"
                            class="w-8 h-8 rounded-full bg-white/10 hover:bg-white/20 text-white flex items-center justify-center text-base font-bold transition">
                            &times;
                        </button>
                    </div>

                    <form method="POST" action="{{ route('change_requests.store', $project) }}" class="p-6 space-y-4 text-xs">
                        @csrf
                        <input type="hidden" name="type" value="schedule">
                        <input type="hidden" name="target_type" value="milestone">
                        <input type="hidden" name="target_id" value="{{ $m->id }}">
                        <input type="hidden" name="target_action" value="delete">

                        <div class="p-3 bg-rose-50 rounded-xl border border-rose-200 text-rose-900 space-y-1">
                            <p class="font-bold text-xs">Milestone yang akan diajukan untuk dihapus:</p>
                            <p class="text-[11px]">
                                <strong>{{ $m->title }}</strong> ({{ $m->tasks->count() }} task terkait)
                            </p>
                            <p class="text-[10px] text-rose-700 italic mt-1">
                                Milestone ini terikat Baseline Aktif. Penghapusan (beserta seluruh task-nya) wajib melalui persetujuan PO.
                            </p>
                        </div>

                        <div>
                            <label class="block text-[11px] font-semibold text-text-main mb-1">Alasan Penghapusan <span class="text-rose-500">*</span></label>
                            <textarea name="reason" rows="3" required placeholder="Jelaskan alasan mengapa milestone ini perlu dihapus dari jadwal proyek..."
                                class="w-full px-3 py-2 rounded-md border text-xs focus:border-rose-400 outline-none"></textarea>
                        </div>

                        <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2">
                            <button type="button" onclick="document.getElementById('cr-delete-milestone-modal-{{ $m->id }}').classList.add('hidden')"
                                class="px-3.5 py-1.5 rounded-md border border-slate-300 text-xs font-bold text-slate-700 hover:bg-slate-100 transition">
                                Batal
                            </button>
                            <button type="submit" class="px-4 py-1.5 rounded-md bg-rose-600 hover:bg-rose-700 text-white font-bold text-xs shadow-xs transition flex items-center gap-1.5">
                                <span>Kirim Permohonan Hapus ke PO</span>
                                <span>&rarr;</span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        @endif
    @endif
@endforeach

@if($canManageTasks)
    {{-- MODAL TAMBAH MILESTONE --}}
    <div id="create-milestone-modal" class="hidden fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4" onclick="if (event.target === this) closeCreateMilestoneModal()">
        <div class="bg-surface rounded-2xl max-w-lg w-full border border-slate-200 shadow-2xl overflow-hidden my-8 animate-in fade-in zoom-in-95 duration-150">
            <div class="bg-primary text-white p-5 flex items-center justify-between gap-4">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-white/15 border border-white/20 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5 text-brand-orange" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 21v-4m0 0V5a2 2 0 012-2h6.5l1 1H21l-3 6 3 6h-8.5l-1-1H5a2 2 0 00-2 2zm9-13.5V9"/>
                        </svg>
                    </div>
                    <div>
                        <span class="text-[10px] font-bold uppercase tracking-wider text-blue-200">Perencanaan Tahapan WBS</span>
                        <h3 class="text-base font-extrabold text-white mt-0.5">Tambah Milestone Baru</h3>
                    </div>
                </div>
                <button type="button" onclick="closeCreateMilestoneModal()"
                    class="w-8 h-8 rounded-full bg-white/10 hover:bg-white/20 text-white flex items-center justify-center text-base font-bold transition cursor-pointer">
                    &times;
                </button>
            </div>

            <form method="POST" action="{{ route('milestones.store', $project) }}" class="p-6 space-y-4 text-xs">
                @csrf
                <input type="hidden" name="_form_type" value="create_milestone">

                @if(old('_form_type') === 'create_milestone' && $errors->any())
                    <div class="p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 space-y-1">
                        <p class="font-bold">Periksa kembali isian milestone:</p>
                        <ul class="list-disc list-inside text-[11px]">
                            @foreach($errors->all() as $err)
                                <li>{{ $err }}</li>
                            @endforeach
                        </ul>
                        @if($errors->has('end_date') && $project->hasBaseline() && Auth::id() === $project->pm_id)
                            <div class="mt-2 pt-2 border-t border-rose-200 flex items-center gap-2">
                                <span class="text-[11px]">💡 Butuh waktu lebih?</span>
                                <a href="{{ route('projects.show', $project) }}#changes"
                                    class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md bg-accent hover:bg-accent-hover text-white text-[11px] font-bold transition">
                                    Ajukan Penambahan Waktu ke PO &rarr;
                                </a>
                            </div>
                        @endif
                    </div>
                @endif

                <div>
                    <label class="block text-[11px] font-bold text-text-main mb-1.5">Judul Milestone <span class="text-rose-500">*</span></label>
                    <input type="text" id="create-milestone-title" name="title" required
                        value="{{ old('_form_type') === 'create_milestone' ? old('title') : '' }}"
                        placeholder="Contoh: Milestone {{ $milestones->count() + 1 }} — Desain Arsitektur &amp; Wireframe"
                        class="w-full px-3.5 py-2.5 rounded-lg border border-slate-200 bg-white text-xs font-medium text-text-main placeholder:text-slate-400 focus:border-accent focus:ring-2 focus:ring-accent/15 outline-none transition">
                </div>

                <div>
                    <label class="block text-[11px] font-bold text-text-main mb-1.5">Deskripsi &amp; Target Output <span class="text-slate-400 font-normal">(Opsional)</span></label>
                    <textarea name="description" rows="2"
                        placeholder="Jelaskan capaian utama atau deliverable yang harus selesai pada milestone ini..."
                        class="w-full px-3.5 py-2 rounded-lg border border-slate-200 bg-white text-xs text-text-main placeholder:text-slate-400 focus:border-accent focus:ring-2 focus:ring-accent/15 outline-none resize-none transition">{{ old('_form_type') === 'create_milestone' ? old('description') : '' }}</textarea>
                </div>

                @php
                    $projectTargetMax = $project->target_end_date?->format('Y-m-d');
                    $defaultMsStart = now();
                    if ($project->target_end_date && $defaultMsStart->gt($project->target_end_date)) {
                        $defaultMsStart = $project->target_end_date->copy();
                    }
                    $defaultMsEnd = now()->addDays(14);
                    if ($project->target_end_date && $defaultMsEnd->gt($project->target_end_date)) {
                        $defaultMsEnd = $project->target_end_date->copy();
                    }
                    if ($defaultMsEnd->lt($defaultMsStart)) {
                        $defaultMsEnd = $defaultMsStart->copy();
                    }
                @endphp
                <div class="p-4 rounded-xl bg-page border border-slate-200/80 space-y-3">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-[11px] font-bold text-logo-blue uppercase tracking-wider">Rentang Jadwal Milestone</span>
                        <span id="create-milestone-duration" class="px-2 py-0.5 rounded-md bg-blue-50 text-accent border border-blue-200 text-[10px] font-extrabold hidden"></span>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-600 mb-1">Tanggal Mulai <span class="text-rose-500">*</span></label>
                            <input type="date" id="create-milestone-start" name="start_date" required
                                @if($projectTargetMax) max="{{ $projectTargetMax }}" @endif
                                value="{{ old('_form_type') === 'create_milestone' ? old('start_date') : $defaultMsStart->format('Y-m-d') }}"
                                class="w-full px-3 py-2 rounded-lg border border-slate-200 bg-white text-xs font-medium focus:border-accent focus:ring-2 focus:ring-accent/15 outline-none transition">
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-600 mb-1">Tanggal Selesai <span class="text-rose-500">*</span></label>
                            <input type="date" id="create-milestone-end" name="end_date" required
                                @if($projectTargetMax) max="{{ $projectTargetMax }}" @endif
                                value="{{ old('_form_type') === 'create_milestone' ? old('end_date') : $defaultMsEnd->format('Y-m-d') }}"
                                class="w-full px-3 py-2 rounded-lg border border-slate-200 bg-white text-xs font-medium focus:border-accent focus:ring-2 focus:ring-accent/15 outline-none transition">
                        </div>
                    </div>

                    @if($project->target_end_date || $project->estimated_duration > 0)
                        <p class="text-[11px] text-slate-500 flex flex-wrap items-center gap-x-3 gap-y-1">
                            @if($project->target_end_date)
                                <span class="inline-flex items-center gap-1.5">
                                    <span class="w-1.5 h-1.5 rounded-full bg-brand-orange shrink-0"></span>
                                    <span>Batas target proyek: <strong class="text-text-main">{{ $project->target_end_date->translatedFormat('d M Y') }}</strong></span>
                                </span>
                            @endif
                            @if($project->estimated_duration > 0)
                                <span class="inline-flex items-center gap-1.5">
                                    <span class="w-1.5 h-1.5 rounded-full bg-accent shrink-0"></span>
                                    <span>Durasi kontrak: <strong class="text-text-main">{{ $project->estimated_duration }} hari</strong></span>
                                </span>
                            @endif
                        </p>
                    @endif
                </div>

                {{-- Banner dinamis: muncul saat durasi milestone melebihi durasi proyek --}}
                @if($project->hasBaseline() && Auth::id() === $project->pm_id)
                    <div id="create-milestone-duration-exceeded" class="hidden p-3 rounded-xl bg-amber-50 border border-amber-200 text-amber-900 space-y-1.5">
                        <p class="font-bold text-xs flex items-center gap-1.5">⏱️ Durasi proyek tidak mencukupi</p>
                        <p class="text-[11px] text-amber-800">
                            Milestone ini membutuhkan waktu lebih dari durasi proyek saat ini (<strong>{{ $project->estimated_duration }} hari</strong>).
                            Anda dapat mengajukan penambahan waktu pengerjaan ke Product Owner melalui fitur Permohonan Perubahan.
                        </p>
                        <a href="{{ route('projects.show', $project) }}#changes"
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-md bg-accent hover:bg-accent-hover text-white text-[11px] font-bold transition mt-1">
                            📋 Ajukan Penambahan Waktu ke PO &rarr;
                        </a>
                    </div>
                @endif

                <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2">
                    <button type="button" onclick="closeCreateMilestoneModal()"
                        class="px-4 py-2 rounded-lg border border-slate-200 text-xs font-bold text-slate-600 hover:bg-slate-100 transition cursor-pointer">
                        Batal
                    </button>
                    <button type="submit"
                        class="px-5 py-2 rounded-lg bg-accent hover:bg-accent-hover text-white font-bold text-xs shadow-xs transition flex items-center gap-1.5 cursor-pointer">
                        <span>Simpan Milestone</span>
                        <span>&rarr;</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- MODAL TAMBAH TASK PEKERJAAN --}}
    <div id="create-task-modal" class="hidden fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4" onclick="if (event.target === this) closeCreateTaskModal()">
        <div class="bg-surface rounded-2xl max-w-2xl w-full border border-slate-200 shadow-2xl overflow-hidden my-8 animate-in fade-in zoom-in-95 duration-150">
            <div class="bg-primary text-white p-5 flex items-center justify-between gap-4">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-white/15 border border-white/20 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5 text-brand-orange" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </div>
                    <div>
                        <span class="text-[10px] font-bold uppercase tracking-wider text-blue-200">Delegasi &amp; Kanban WBS</span>
                        <h3 class="text-base font-extrabold text-white mt-0.5">Tambah Task Pekerjaan</h3>
                    </div>
                </div>
                <button type="button" onclick="closeCreateTaskModal()"
                    class="w-8 h-8 rounded-full bg-white/10 hover:bg-white/20 text-white flex items-center justify-center text-base font-bold transition cursor-pointer">
                    &times;
                </button>
            </div>

            <form method="POST" action="{{ route('tasks.store', $project) }}" class="p-6 space-y-4 text-xs max-h-[80vh] overflow-y-auto">
                @csrf
                <input type="hidden" name="_form_type" value="create_task">

                @if(old('_form_type') === 'create_task' && $errors->any())
                    <div class="p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 space-y-1">
                        <p class="font-bold">Periksa kembali isian task:</p>
                        <ul class="list-disc list-inside text-[11px]">
                            @foreach($errors->all() as $err)
                                <li>{{ $err }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                    <div>
                        <label class="block text-[11px] font-bold text-text-main mb-1.5">Pilih Milestone <span class="text-rose-500">*</span></label>
                        <select id="create-task-milestone" name="milestone_id" required
                            class="w-full px-3 py-2.5 rounded-lg border border-slate-200 bg-white text-xs font-medium text-text-main focus:border-accent focus:ring-2 focus:ring-accent/15 outline-none transition">
                            @forelse($milestones as $m)
                                <option value="{{ $m->id }}"
                                    data-start="{{ $m->start_date->format('Y-m-d') }}"
                                    data-end="{{ $m->end_date->format('Y-m-d') }}"
                                    data-range="{{ $m->start_date->translatedFormat('d M Y') }} s/d {{ $m->end_date->translatedFormat('d M Y') }}"
                                    {{ old('_form_type') === 'create_task' && (int)old('milestone_id') === $m->id ? 'selected' : '' }}>
                                    {{ $m->title }}
                                </option>
                            @empty
                                <option value="" disabled>Silakan tambah milestone terlebih dahulu</option>
                            @endforelse
                        </select>
                    </div>

                    <div>
                        <label class="block text-[11px] font-bold text-text-main mb-1.5">Penanggung Jawab (Assignee)</label>
                        <select name="assigned_to"
                            class="w-full px-3 py-2.5 rounded-lg border border-slate-200 bg-white text-xs font-medium text-text-main focus:border-accent focus:ring-2 focus:ring-accent/15 outline-none transition">
                            @if($project->pm)
                                <option value="{{ $project->pm->id }}"
                                    {{ (old('_form_type') === 'create_task' ? (int)old('assigned_to') === $project->pm->id : Auth::id() === $project->pm->id) ? 'selected' : '' }}>
                                    {{ $project->pm->name }} (Project Manager)
                                </option>
                            @endif
                            @foreach($project->teamMembers->where('status', 'accepted') as $tm)
                                @if($tm->user)
                                    <option value="{{ $tm->user_id }}"
                                        {{ old('_form_type') === 'create_task' && (int)old('assigned_to') === $tm->user_id ? 'selected' : '' }}>
                                        {{ $tm->user->name }} ({{ $tm->role_in_project }})
                                    </option>
                                @endif
                            @endforeach
                        </select>
                    </div>
                </div>

                @if($milestones->isNotEmpty())
                    <div class="px-3.5 py-2.5 rounded-xl bg-blue-50/70 border border-blue-200/80 flex flex-wrap items-center justify-between gap-2 text-[11px]">
                        <span class="text-slate-600">
                            Rentang Milestone: <strong id="create-task-milestone-range" class="text-logo-blue">-</strong>
                        </span>
                        <button type="button" onclick="syncTaskDatesToMilestone()"
                            class="px-2.5 py-1 rounded-md bg-white hover:bg-accent hover:text-white border border-blue-200 text-accent font-bold transition cursor-pointer">
                            Ikuti Tanggal Milestone
                        </button>
                    </div>
                @endif

                <div>
                    <label class="block text-[11px] font-bold text-text-main mb-1.5">Judul Task <span class="text-rose-500">*</span></label>
                    <input type="text" id="create-task-title" name="title" required
                        value="{{ old('_form_type') === 'create_task' ? old('title') : '' }}"
                        placeholder="Contoh: Implementasi API Autentikasi &amp; Manajemen Sesi"
                        class="w-full px-3.5 py-2.5 rounded-lg border border-slate-200 bg-white text-xs font-medium text-text-main placeholder:text-slate-400 focus:border-accent focus:ring-2 focus:ring-accent/15 outline-none transition">
                </div>

                <div>
                    <label class="block text-[11px] font-bold text-text-main mb-1.5">Deskripsi Pengerjaan <span class="text-slate-400 font-normal">(Opsional)</span></label>
                    <textarea name="description" rows="2"
                        placeholder="Tuliskan detail ruang lingkup, kriteria selesai (acceptance criteria), atau referensi teknis..."
                        class="w-full px-3.5 py-2 rounded-lg border border-slate-200 bg-white text-xs text-text-main placeholder:text-slate-400 focus:border-accent focus:ring-2 focus:ring-accent/15 outline-none resize-none transition">{{ old('_form_type') === 'create_task' ? old('description') : '' }}</textarea>
                </div>

                <div class="p-4 rounded-xl bg-page border border-slate-200/80 space-y-3">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-[11px] font-bold text-logo-blue uppercase tracking-wider">Jadwal &amp; Ketergantungan</span>
                        <span id="create-task-duration" class="px-2 py-0.5 rounded-md bg-blue-50 text-accent border border-blue-200 text-[10px] font-extrabold hidden"></span>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-600 mb-1">Tanggal Mulai</label>
                            <input type="date" id="create-task-start" name="start_date"
                                value="{{ old('_form_type') === 'create_task' ? old('start_date') : '' }}"
                                class="w-full px-3 py-2 rounded-lg border border-slate-200 bg-white text-xs font-medium focus:border-accent focus:ring-2 focus:ring-accent/15 outline-none transition">
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-600 mb-1">Deadline Selesai</label>
                            <input type="date" id="create-task-end" name="end_date"
                                value="{{ old('_form_type') === 'create_task' ? old('end_date') : '' }}"
                                class="w-full px-3 py-2 rounded-lg border border-slate-200 bg-white text-xs font-medium focus:border-accent focus:ring-2 focus:ring-accent/15 outline-none transition">
                        </div>
                    </div>

                    <div>
                        <label class="block text-[11px] font-semibold text-slate-600 mb-1">Ketergantungan Task <span class="text-slate-400 font-normal">(Opsional &mdash; dikerjakan setelah task berikut)</span></label>
                        <select name="depends_on"
                            class="w-full px-3 py-2 rounded-lg border border-slate-200 bg-white text-xs font-medium text-text-main focus:border-accent focus:ring-2 focus:ring-accent/15 outline-none transition">
                            <option value="">-- Tidak Ada Ketergantungan --</option>
                            @foreach($allTasks as $dep)
                                <option value="{{ $dep->id }}" {{ old('_form_type') === 'create_task' && (int)old('depends_on') === $dep->id ? 'selected' : '' }}>
                                    {{ $dep->title }} ({{ $dep->milestone?->title ?? '-' }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="pt-3 border-t border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <span class="text-[11px] text-slate-500 flex items-center gap-1.5">
                        <span class="w-2 h-2 rounded-full bg-slate-400 shrink-0"></span>
                        <span>Task baru masuk ke kolom <strong>To Do (0%)</strong></span>
                    </span>
                    <div class="flex items-center justify-end gap-2">
                        <button type="button" onclick="closeCreateTaskModal()"
                            class="px-4 py-2 rounded-lg border border-slate-200 text-xs font-bold text-slate-600 hover:bg-slate-100 transition cursor-pointer">
                            Batal
                        </button>
                        <button type="submit"
                            class="px-5 py-2 rounded-lg bg-accent hover:bg-accent-hover text-white font-bold text-xs shadow-xs transition flex items-center gap-1.5 cursor-pointer">
                            <span>Simpan Task Baru</span>
                            <span>&rarr;</span>
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <script>
        const PROJECT_TARGET_END = @json($project->target_end_date?->format('Y-m-d'));
        const PROJECT_ESTIMATED_DURATION = {{ (int) $project->estimated_duration }};

        function bindDateDuration(startId, endId, badgeId, options = {}) {
            const startInput = document.getElementById(startId);
            const endInput = document.getElementById(endId);
            const badgeEl = document.getElementById(badgeId);
            if (!startInput || !endInput || !badgeEl) return () => {};

            const update = () => {
                startInput.setCustomValidity('');
                endInput.setCustomValidity('');

                const baseMin = startInput.dataset.boundMin || '';
                const baseMax = startInput.dataset.boundMax || options.maxDate || '';

                if (baseMin) {
                    startInput.min = baseMin;
                } else {
                    startInput.removeAttribute('min');
                }
                if (baseMax) {
                    startInput.max = baseMax;
                    endInput.max = baseMax;
                } else {
                    startInput.removeAttribute('max');
                    endInput.removeAttribute('max');
                }

                if (startInput.value) {
                    endInput.min = baseMin && baseMin > startInput.value ? baseMin : startInput.value;
                    if (endInput.value && endInput.value < startInput.value) {
                        endInput.value = startInput.value;
                    }
                } else if (baseMin) {
                    endInput.min = baseMin;
                } else {
                    endInput.removeAttribute('min');
                }

                if (baseMax) {
                    if (startInput.value && startInput.value > baseMax) {
                        startInput.setCustomValidity(`Tanggal mulai tidak boleh melewati batas (${baseMax}).`);
                    }
                    if (endInput.value && endInput.value > baseMax) {
                        endInput.setCustomValidity(`Tanggal selesai tidak boleh melewati batas (${baseMax}).`);
                    }
                }

                if (baseMin) {
                    if (startInput.value && startInput.value < baseMin) {
                        startInput.setCustomValidity(`Tanggal mulai tidak boleh lebih awal dari (${baseMin}).`);
                    }
                    if (endInput.value && endInput.value < baseMin) {
                        endInput.setCustomValidity(`Tanggal selesai tidak boleh lebih awal dari (${baseMin}).`);
                    }
                }

                if (startInput.value && endInput.value) {
                    const startMs = Date.parse(startInput.value);
                    const endMs = Date.parse(endInput.value);
                    const days = Math.round((endMs - startMs) / 86400000);
                    const maxSpan = options.maxDurationDays || 0;

                    badgeEl.classList.remove('hidden', 'bg-blue-50', 'text-accent', 'border-blue-200', 'bg-rose-50', 'text-rose-700', 'border-rose-200');
                    if (maxSpan > 0 && days > maxSpan) {
                        endInput.setCustomValidity(`Durasi milestone (${days} hari) melebihi durasi proyek (${maxSpan} hari). Ajukan penambahan waktu ke PO jika diperlukan.`);
                        badgeEl.classList.add('bg-rose-50', 'text-rose-700', 'border-rose-200');
                        badgeEl.textContent = `Durasi: ${days} hari (> batas ${maxSpan} hari)`;
                        // Tampilkan banner ajukan penambahan waktu
                        if (options.exceedBannerId) {
                            const banner = document.getElementById(options.exceedBannerId);
                            if (banner) banner.classList.remove('hidden');
                        }
                        return;
                    }
                    // Sembunyikan banner jika durasi kembali valid
                    if (options.exceedBannerId) {
                        const banner = document.getElementById(options.exceedBannerId);
                        if (banner) banner.classList.add('hidden');
                    }
                    if (days >= 0) {
                        badgeEl.classList.add('bg-blue-50', 'text-accent', 'border-blue-200');
                        badgeEl.textContent = `Durasi: ${days + 1} hari`;
                        return;
                    }
                }
                badgeEl.classList.add('hidden');
                // Sembunyikan banner jika input kosong
                if (options.exceedBannerId) {
                    const banner = document.getElementById(options.exceedBannerId);
                    if (banner) banner.classList.add('hidden');
                }
            };

            startInput.addEventListener('change', update);
            endInput.addEventListener('change', update);
            update();
            return update;
        }

        const updateMilestoneDuration = bindDateDuration('create-milestone-start', 'create-milestone-end', 'create-milestone-duration', {
            maxDate: PROJECT_TARGET_END,
            maxDurationDays: PROJECT_ESTIMATED_DURATION,
            exceedBannerId: 'create-milestone-duration-exceeded',
        });
        const updateTaskDuration = bindDateDuration('create-task-start', 'create-task-end', 'create-task-duration');

        function refreshTaskMilestoneMeta() {
            const select = document.getElementById('create-task-milestone');
            const rangeEl = document.getElementById('create-task-milestone-range');
            const startInput = document.getElementById('create-task-start');
            const endInput = document.getElementById('create-task-end');
            if (!select || !rangeEl) return;

            const opt = select.options[select.selectedIndex];
            rangeEl.textContent = opt?.dataset?.range || '-';

            const msStart = opt?.dataset?.start || '';
            const msEnd = opt?.dataset?.end || '';
            const effectiveMax = (msEnd && PROJECT_TARGET_END)
                ? (msEnd < PROJECT_TARGET_END ? msEnd : PROJECT_TARGET_END)
                : (msEnd || PROJECT_TARGET_END || '');

            if (startInput && endInput) {
                startInput.dataset.boundMin = msStart;
                startInput.dataset.boundMax = effectiveMax;
                endInput.dataset.boundMin = msStart;
                endInput.dataset.boundMax = effectiveMax;
                updateTaskDuration();
            }
        }

        function syncTaskDatesToMilestone() {
            const select = document.getElementById('create-task-milestone');
            const startInput = document.getElementById('create-task-start');
            const endInput = document.getElementById('create-task-end');
            if (!select || !startInput || !endInput) return;
            const opt = select.options[select.selectedIndex];
            if (opt?.dataset?.start) startInput.value = opt.dataset.start;
            if (opt?.dataset?.end) endInput.value = opt.dataset.end;
            updateTaskDuration();
        }

        document.getElementById('create-task-milestone')?.addEventListener('change', refreshTaskMilestoneMeta);

        function openCreateMilestoneModal() {
            const modal = document.getElementById('create-milestone-modal');
            if (!modal) return;
            modal.classList.remove('hidden');
            updateMilestoneDuration();
            window.setTimeout(() => document.getElementById('create-milestone-title')?.focus(), 50);
        }

        function closeCreateMilestoneModal() {
            document.getElementById('create-milestone-modal')?.classList.add('hidden');
        }

        function openCreateTaskModal(milestoneId = null) {
            const modal = document.getElementById('create-task-modal');
            if (!modal) return;
            const select = document.getElementById('create-task-milestone');
            if (milestoneId && select) {
                select.value = String(milestoneId);
            }
            refreshTaskMilestoneMeta();
            updateTaskDuration();
            modal.classList.remove('hidden');
            window.setTimeout(() => document.getElementById('create-task-title')?.focus(), 50);
        }

        function closeCreateTaskModal() {
            document.getElementById('create-task-modal')?.classList.add('hidden');
        }

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                closeCreateMilestoneModal();
                closeCreateTaskModal();
            }
        });

        @if(old('_form_type') === 'create_milestone' && $errors->any())
            openCreateMilestoneModal();
        @elseif(old('_form_type') === 'create_task' && $errors->any())
            openCreateTaskModal();
        @endif
    </script>
@endif
@endsection
