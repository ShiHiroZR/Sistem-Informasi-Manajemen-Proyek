import React, { useEffect, useMemo, useRef, useState } from 'react';
import { Head, Link, router, useForm, usePage } from '@inertiajs/react';
import {
    Plus,
    History,
    ArrowLeft,
    Camera,
    Pin,
    Clock,
    Paperclip,
    Edit3,
    Trash2,
    GripVertical,
    CheckCircle2,
    LayoutGrid,
    X,
    Download,
    AlertTriangle,
    ArrowUpDown,
    ChevronDown,
    ChevronRight,
} from 'lucide-react';
import AppLayout from '../../Layouts/AppLayout';
import BaselineHistoryModal from '../../Components/BaselineHistoryModal';

function formatStatusLabel(status) {
    return (status || '').replace('_', ' ').toUpperCase();
}

function diffDays(startStr, endStr) {
    if (!startStr || !endStr) return null;
    const s = Date.parse(`${startStr}T00:00:00Z`);
    const e = Date.parse(`${endStr}T00:00:00Z`);
    if (Number.isNaN(s) || Number.isNaN(e)) return null;
    return Math.round((e - s) / 86400000);
}

export default function SchedulesIndex({
    project,
    milestones = [],
    tasks = [],
    teamOptions = [],
    baseline = null,
    baselineMilestones = {},
    baselineTasks = {},
    scheduleVersions = [],
    permissions = {},
}) {
    const { auth } = usePage().props;
    const currentUser = auth?.user;

    const [historyOpen, setHistoryOpen] = useState(false);

    // Modals state (single reusable modal instances)
    const [milestoneModal, setMilestoneModal] = useState({ open: false, mode: 'create', item: null });
    const [taskFormModal, setTaskFormModal] = useState({ open: false, mode: 'create', item: null });
    const [detailTaskId, setDetailTaskId] = useState(null);
    const [detailPromptProof, setDetailPromptProof] = useState(false);

    // Drag and drop state for Kanban
    const [draggingTaskId, setDraggingTaskId] = useState(null);
    const [dragOverCol, setDragOverCol] = useState(null);
    const [optimisticStatuses, setOptimisticStatuses] = useState({});

    // Drag and drop state for WBS Milestones
    const [draggingMilestoneId, setDraggingMilestoneId] = useState(null);
    const [dragOverMilestoneId, setDragOverMilestoneId] = useState(null);
    const [optimisticMilestoneIds, setOptimisticMilestoneIds] = useState(null);
    const [collapsedMilestones, setCollapsedMilestones] = useState({});

    const effectiveMilestones = useMemo(() => {
        if (!optimisticMilestoneIds) return milestones;
        const byId = new Map(milestones.map((m) => [m.id, m]));
        return optimisticMilestoneIds.map((id) => byId.get(id)).filter(Boolean);
    }, [milestones, optimisticMilestoneIds]);

    const effectiveTasks = useMemo(
        () =>
            tasks.map((t) =>
                optimisticStatuses[t.id]
                    ? {
                          ...t,
                          status: optimisticStatuses[t.id],
                          progress_percent:
                              optimisticStatuses[t.id] === 'done'
                                  ? 100
                                  : optimisticStatuses[t.id] === 'todo'
                                  ? 0
                                  : t.progress_percent === 0
                                  ? 10
                                  : t.progress_percent,
                      }
                    : t
            ),
        [tasks, optimisticStatuses]
    );

    const kanban = useMemo(
        () => ({
            todo: effectiveTasks.filter((t) => t.status === 'todo'),
            in_progress: effectiveTasks.filter((t) => t.status === 'in_progress'),
            done: effectiveTasks.filter((t) => t.status === 'done'),
        }),
        [effectiveTasks]
    );

    const detailTask = useMemo(
        () => effectiveTasks.find((t) => t.id === detailTaskId) || null,
        [effectiveTasks, detailTaskId]
    );

    const canUpdateTaskStatus = (task) =>
        !project.is_read_only &&
        !permissions.is_po &&
        (currentUser?.id === task.assigned_to || permissions.is_superadmin);

    const canManageTask = (task) =>
        !project.is_read_only &&
        !permissions.is_po &&
        (currentUser?.id === task.assigned_to || permissions.is_pm || permissions.is_superadmin);

    const handleTaskStatusChange = (task, newStatus) => {
        if (!canUpdateTaskStatus(task) || task.status === newStatus) return;

        if (newStatus === 'done' && !task.has_attachment) {
            setDetailPromptProof(true);
            setDetailTaskId(task.id);
            return;
        }

        setOptimisticStatuses((prev) => ({ ...prev, [task.id]: newStatus }));
        router.post(
            `/tasks/${task.id}/status`,
            { status: newStatus },
            {
                preserveScroll: true,
                onFinish: () => {
                    setOptimisticStatuses((prev) => {
                        const copy = { ...prev };
                        delete copy[task.id];
                        return copy;
                    });
                },
            }
        );
    };

    const handleSaveBaseline = () => {
        const nextVer = (scheduleVersions[0]?.version || 0) + 1;
        const label = baseline ? `Snapshot Jadwal V${nextVer}` : 'Baseline V1';
        const msg = baseline
            ? 'Simpan konfigurasi jadwal saat ini sebagai snapshot versi baru?'
            : 'Simpan konfigurasi jadwal saat ini sebagai Baseline V1?';
        if (!window.confirm(msg)) return;

        router.post(`/projects/${project.id}/baseline`, { label }, { preserveScroll: true });
    };

    const handleDeleteMilestone = (m) => {
        if (
            !window.confirm(
                `PERINGATAN:\nApakah Anda yakin ingin menghapus milestone '${m.title}'?\nSeluruh task di dalam milestone ini juga akan terhapus.`
            )
        ) {
            return;
        }
        router.delete(`/milestones/${m.id}`, { preserveScroll: true });
    };

    const handleDeleteTask = (task, closeDetail = false) => {
        if (!window.confirm(`Hapus task '${task.title}'? Tindakan ini tidak dapat dibatalkan.`)) {
            return;
        }
        router.delete(`/tasks/${task.id}`, {
            preserveScroll: true,
            onSuccess: () => {
                if (closeDetail) setDetailTaskId(null);
            },
        });
    };

    const handleMilestoneDrop = (targetMilestoneId) => {
        setDragOverMilestoneId(null);
        if (!permissions.can_manage_tasks || !draggingMilestoneId || draggingMilestoneId === targetMilestoneId) {
            setDraggingMilestoneId(null);
            return;
        }

        const currentIds = effectiveMilestones.map((m) => m.id);
        const fromIdx = currentIds.indexOf(draggingMilestoneId);
        const toIdx = currentIds.indexOf(targetMilestoneId);
        setDraggingMilestoneId(null);
        if (fromIdx === -1 || toIdx === -1) return;

        const reordered = [...currentIds];
        const [moved] = reordered.splice(fromIdx, 1);
        reordered.splice(toIdx, 0, moved);

        setOptimisticMilestoneIds(reordered);
        router.post(
            `/projects/${project.id}/milestones/reorder`,
            { milestone_ids: reordered },
            {
                preserveScroll: true,
                onFinish: () => setOptimisticMilestoneIds(null),
            }
        );
    };

    const handleSortMilestonesByDate = () => {
        if (!permissions.can_manage_tasks || effectiveMilestones.length < 2) return;
        router.post(`/projects/${project.id}/milestones/reorder`, { mode: 'chronological' }, { preserveScroll: true });
    };

    const toggleMilestoneCollapse = (milestoneId) => {
        setCollapsedMilestones((prev) => ({
            ...prev,
            [milestoneId]: !prev[milestoneId],
        }));
    };

    const areAllMilestonesCollapsed =
        effectiveMilestones.length > 0 && effectiveMilestones.every((m) => Boolean(collapsedMilestones[m.id]));

    const handleToggleAllMilestones = () => {
        if (areAllMilestonesCollapsed) {
            setCollapsedMilestones({});
        } else {
            const next = {};
            effectiveMilestones.forEach((m) => {
                next[m.id] = true;
            });
            setCollapsedMilestones(next);
        }
    };

    const columnMeta = [
        { key: 'todo', title: 'To Do', dotClass: 'bg-slate-400', ringClass: 'ring-slate-300' },
        { key: 'in_progress', title: 'In Progress', dotClass: 'bg-accent animate-pulse', ringClass: 'ring-accent/40' },
        { key: 'done', title: 'Done (Selesai)', dotClass: 'bg-emerald-500', ringClass: 'ring-emerald-400/50' },
    ];

    return (
        <AppLayout pageTitle={`Papan Jadwal: ${project.title}`}>
            <Head title={`Papan Jadwal: ${project.title}`} />

            <div className="space-y-6">
                {/* HEADER PROYEK & NAVIGASI KEMBALI */}
                <div className="genesis-card p-6 flex flex-col md:flex-row md:items-center justify-between gap-4">
                    <div>
                        <div className="flex items-center gap-2 mb-1.5">
                            <Link
                                href={`/projects/${project.id}`}
                                className="text-[12px] font-medium text-primary hover:underline flex items-center gap-1"
                            >
                                <ArrowLeft className="w-3.5 h-3.5" />
                                <span>Kembali ke Detail Dokumen Proyek</span>
                            </Link>
                            <span className="text-border">&bull;</span>
                            <span className={`px-2.5 py-0.5 text-[11px] rounded-full border ${project.status_badge?.class || ''}`}>
                                {project.status_badge?.text}
                            </span>
                        </div>
                        <h1 className="font-display text-xl font-bold text-text-main">{project.title}</h1>
                        <p className="text-[13px] text-text-muted mt-0.5">
                            PM: <strong className="text-text-main font-medium">{project.pm?.name || '-'}</strong> &bull; PO (Dosen):{' '}
                            <strong className="text-text-main font-medium">{project.po?.name || '-'}</strong>
                        </p>
                    </div>

                    <div className="flex flex-wrap items-center gap-3 shrink-0">
                        <div className="bg-page px-4 py-2 rounded-[8px] border border-border text-right">
                            <span className="text-[10px] font-medium text-text-muted uppercase tracking-wider block">Total Progres</span>
                            <span className="font-display text-base font-bold text-text-main">{project.overall_progress}%</span>
                        </div>

                        {permissions.is_pm && !project.is_read_only && (
                            <button
                                type="button"
                                onClick={handleSaveBaseline}
                                className="genesis-btn-primary px-3.5 py-2 text-[12px] flex items-center gap-1.5 cursor-pointer"
                            >
                                {baseline ? <Camera className="w-4 h-4" /> : <Pin className="w-4 h-4" />}
                                <span>{baseline ? 'Simpan Snapshot Jadwal' : 'Simpan Baseline V1'}</span>
                            </button>
                        )}
                    </div>
                </div>

                {/* PEMBERITAHUAN HAK AKSES PO (READ-ONLY) */}
                {permissions.is_po && (
                    <div className="p-3.5 rounded-[8px] bg-[#0554F2]/[0.06] border border-primary/20 text-text-main text-[13px]">
                        Anda masuk sebagai <strong className="font-medium">Project Owner</strong>: Tampilan jadwal &amp; task bersifat{' '}
                        <strong className="font-medium">READ-ONLY</strong> (Anda dapat memantau tonggak capaian dan task terlambat, namun tidak dapat mengubah status task).
                    </div>
                )}

                {/* BASELINE INFO BAR */}
                {baseline ? (
                    <div className="p-4 genesis-card text-[13px] space-y-2">
                        <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-2 border-b border-border pb-2.5">
                            <div className="flex items-center gap-2">
                                <span className="w-2 h-2 rounded-full bg-primary" />
                                <span className="text-text-muted">
                                    Baseline Aktif: <strong className="text-text-main font-medium">{baseline.label}</strong> (Disimpan:{' '}
                                    {baseline.created_at_label})
                                </span>
                            </div>
                            <div className="flex flex-wrap items-center gap-2 text-[12px]">
                                <button
                                    type="button"
                                    onClick={() => setHistoryOpen(true)}
                                    className="px-3 py-1 rounded-[6px] bg-surface hover:bg-page text-text-main font-medium border border-border transition cursor-pointer flex items-center gap-1.5"
                                >
                                    <History className="w-3.5 h-3.5" />
                                    <span>Riwayat Baseline ({scheduleVersions.length} Versi)</span>
                                </button>
                                {(permissions.is_pm || permissions.is_superadmin) && !project.is_read_only && (
                                    <Link
                                        href={`/projects/${project.id}#changes`}
                                        className="px-3 py-1 rounded-[6px] border border-border bg-surface hover:border-primary text-primary font-medium transition"
                                    >
                                        Ajukan Penambahan Waktu / Durasi &rarr;
                                    </Link>
                                )}
                            </div>
                        </div>
                        <p className="text-[12px] text-text-muted leading-relaxed">
                            <strong className="font-medium text-text-main">Catatan Jadwal &amp; Baseline:</strong> Milestone dan task dapat diedit atau dihapus langsung selama masih berada dalam batas waktu &amp; durasi proyek. Pengajuan <strong className="font-medium text-text-main">Change Request (CR)</strong> ke PO hanya diperlukan jika ingin memperpanjang batas target selesai, durasi total pengerjaan, atau anggaran proyek.
                        </p>
                    </div>
                ) : (
                    <div className="p-3.5 bg-[#0554F2]/[0.05] rounded-[8px] border border-primary/20 text-text-main text-[13px] flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div className="flex items-center gap-2">
                            <Pin className="w-4 h-4 text-primary shrink-0" />
                            <span>
                                Belum ada snapshot <strong className="font-medium">Baseline V1</strong> tersimpan. PM dapat langsung mengelola milestone &amp; task dalam batas waktu proyek, atau menyimpan snapshot jadwal kapan saja.
                            </span>
                        </div>
                        {scheduleVersions.length > 0 && (
                            <button
                                type="button"
                                onClick={() => setHistoryOpen(true)}
                                className="px-3 py-1 rounded-[6px] bg-surface hover:bg-page text-text-main font-medium border border-border text-[12px] shrink-0 transition cursor-pointer flex items-center gap-1.5"
                            >
                                <History className="w-3.5 h-3.5" />
                                <span>Riwayat ({scheduleVersions.length})</span>
                            </button>
                        )}
                    </div>
                )}

                {/* ACTION BAR WBS */}
                <div className="genesis-card p-4 sm:p-5 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                    <div className="flex items-start sm:items-center gap-3.5">
                        <div className="w-10 h-10 rounded-[8px] bg-page text-text-main flex items-center justify-center shrink-0 border border-border">
                            <LayoutGrid className="w-5 h-5" />
                        </div>
                        <div>
                            <div className="flex flex-wrap items-center gap-2">
                                <h3 className="font-display font-bold text-sm text-text-main">Penyusunan Jadwal &amp; WBS</h3>
                                <span className="px-2.5 py-0.5 rounded-full bg-page border border-border text-[11px] font-medium text-text-muted">
                                    {milestones.length} Milestone &bull; {effectiveTasks.length} Task
                                </span>
                            </div>
                            <p className="text-[12px] text-text-muted mt-0.5">
                                Seret kartu task antar kolom papan jadwal untuk memperbarui status, atau kelola milestone &amp; rincian task di bawah.
                            </p>
                        </div>
                    </div>

                    <div className="flex flex-wrap items-center gap-2 shrink-0">
                        {permissions.can_manage_tasks && (
                            <>
                                <button
                                    type="button"
                                    onClick={() => setMilestoneModal({ open: true, mode: 'create', item: null })}
                                    className="px-3.5 py-2 rounded-[6px] border border-border bg-surface hover:border-primary text-text-main hover:text-primary font-medium text-[12px] transition flex items-center gap-1.5 cursor-pointer"
                                >
                                    <Plus className="w-4 h-4" />
                                    <span>Tambah Milestone</span>
                                </button>
                                <button
                                    type="button"
                                    disabled={milestones.length === 0}
                                    onClick={() =>
                                        setTaskFormModal({
                                            open: true,
                                            mode: 'create',
                                            item: { milestone_id: milestones[0]?.id || '' },
                                        })
                                    }
                                    className="genesis-btn-primary px-3.5 py-2 disabled:opacity-50 disabled:cursor-not-allowed text-[12px] flex items-center gap-1.5 cursor-pointer"
                                >
                                    <Plus className="w-4 h-4" />
                                    <span>Tambah Task</span>
                                </button>
                            </>
                        )}
                    </div>
                </div>

                {/* PAPAN JADWAL DRAG & DROP */}
                <div className="space-y-3">
                        <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-1">
                            <h3 className="font-display font-bold text-base text-text-main uppercase tracking-wider">
                                Papan Jadwal Pengerjaan Task
                            </h3>
                            <span className="text-[12px] text-text-muted">
                                Penanggung jawab dapat menyeret (drag &amp; drop) kartu task antar kolom; progres milestone otomatis terbarui.
                            </span>
                        </div>

                        <div className="grid grid-cols-1 md:grid-cols-3 gap-5">
                            {columnMeta.map((col) => {
                                const colTasks = kanban[col.key] || [];
                                const isDropActive = dragOverCol === col.key;

                                return (
                                    <div
                                        key={col.key}
                                        onDragOver={(e) => {
                                            if (draggingTaskId) {
                                                e.preventDefault();
                                                setDragOverCol(col.key);
                                            }
                                        }}
                                        onDragLeave={() => {
                                            if (dragOverCol === col.key) setDragOverCol(null);
                                        }}
                                        onDrop={(e) => {
                                            e.preventDefault();
                                            setDragOverCol(null);
                                            const droppedId = Number(e.dataTransfer.getData('text/plain') || draggingTaskId);
                                            setDraggingTaskId(null);
                                            const draggedTask = effectiveTasks.find((t) => t.id === droppedId);
                                            if (draggedTask) {
                                                handleTaskStatusChange(draggedTask, col.key);
                                            }
                                        }}
                                        className={`bg-page rounded-[12px] p-4 border flex flex-col min-h-[260px] max-h-[540px] transition ${
                                            isDropActive
                                                ? `border-primary ring-2 ${col.ringClass} bg-primary/5`
                                                : 'border-border'
                                        }`}
                                    >
                                        <div className="flex items-center justify-between mb-3 px-1 shrink-0">
                                            <div className="flex items-center gap-2">
                                                <span className={`w-2.5 h-2.5 rounded-full ${col.dotClass}`} />
                                                <h4
                                                    className={`font-display font-bold text-xs uppercase tracking-wider ${
                                                        col.key === 'done'
                                                            ? 'text-emerald-700'
                                                            : col.key === 'in_progress'
                                                            ? 'text-primary'
                                                            : 'text-text-main'
                                                    }`}
                                                >
                                                    {col.title}
                                                </h4>
                                            </div>
                                            <span
                                                className={`px-2.5 py-0.5 text-xs font-mono font-medium rounded-full border ${
                                                    col.key === 'done'
                                                        ? 'bg-emerald-50 text-emerald-700 border-emerald-200'
                                                        : col.key === 'in_progress'
                                                        ? 'bg-primary/10 text-primary border-primary/20'
                                                        : 'bg-surface text-text-muted border-border'
                                                }`}
                                            >
                                                {colTasks.length}
                                            </span>
                                        </div>

                                        <div className="space-y-3 flex-1 min-h-0 overflow-y-auto pr-1">
                                            {colTasks.length === 0 ? (
                                                <div className="p-8 text-center text-neutral text-xs border border-dashed border-border rounded-[10px]">
                                                    Tidak ada task di kolom {col.title}.
                                                </div>
                                            ) : (
                                                colTasks.map((task) => {
                                                    const draggable = canUpdateTaskStatus(task);
                                                    return (
                                                        <div
                                                            key={task.id}
                                                            draggable={draggable}
                                                            onDragStart={(e) => {
                                                                if (!draggable) return;
                                                                setDraggingTaskId(task.id);
                                                                e.dataTransfer.setData('text/plain', String(task.id));
                                                            }}
                                                            onDragEnd={() => {
                                                                setDraggingTaskId(null);
                                                                setDragOverCol(null);
                                                            }}
                                                            className={`bg-surface p-4 rounded-[12px] border transition space-y-2.5 ${
                                                                draggingTaskId === task.id
                                                                    ? 'opacity-50 scale-[0.98]'
                                                                    : col.key === 'in_progress'
                                                                    ? 'border-primary/40 hover:-translate-y-0.5 hover:shadow-md'
                                                                    : col.key === 'done'
                                                                    ? 'border-emerald-200 hover:-translate-y-0.5 hover:shadow-md'
                                                                    : 'border-border hover:-translate-y-0.5 hover:shadow-md'
                                                            } ${draggable ? 'cursor-grab active:cursor-grabbing' : ''}`}
                                                        >
                                                            <div className="flex items-center justify-between gap-2">
                                                                <span className="text-[11px] font-medium text-text-muted uppercase tracking-wider truncate flex items-center gap-1">
                                                                    {draggable && <GripVertical className="w-3 h-3 text-neutral shrink-0" />}
                                                                    <span className="truncate">{task.milestone_title || '-'}</span>
                                                                </span>
                                                                <div className="flex items-center gap-1 shrink-0">
                                                                    {baselineTasks[task.id] && (
                                                                        <span className="text-[10px] font-medium px-2 py-0.5 rounded-full bg-slate-100 text-text-main border border-border">
                                                                            Baseline
                                                                        </span>
                                                                    )}
                                                                    {task.has_attachment && (
                                                                        <span className="text-[10px] font-medium px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 inline-flex items-center gap-0.5">
                                                                            <Paperclip className="w-2.5 h-2.5" /> Bukti
                                                                        </span>
                                                                    )}
                                                                </div>
                                                            </div>

                                                            <h5
                                                                className={`text-xs font-semibold leading-snug ${
                                                                    col.key === 'done' ? 'text-text-muted line-through' : 'text-text-main'
                                                                }`}
                                                            >
                                                                {task.title}
                                                            </h5>

                                                            {/* Progress bar */}
                                                            <div>
                                                                <div className="flex items-center justify-between text-[11px] text-text-muted mb-1">
                                                                    <span>Progres</span>
                                                                    <span
                                                                        className={`font-mono font-semibold ${
                                                                            col.key === 'done' ? 'text-emerald-700' : 'text-text-main'
                                                                        }`}
                                                                    >
                                                                        {task.progress_percent}%
                                                                    </span>
                                                                </div>
                                                                <div className="w-full bg-slate-100 rounded-full h-1.5 overflow-hidden">
                                                                    <div
                                                                        className={`h-1.5 rounded-full transition-all ${
                                                                            col.key === 'done' ? 'bg-emerald-500' : 'bg-primary'
                                                                        }`}
                                                                        style={{ width: `${task.progress_percent}%` }}
                                                                    />
                                                                </div>
                                                            </div>

                                                            <div className="flex items-center justify-between text-[11px] text-text-muted pt-1">
                                                                <span className="truncate">
                                                                    PJ: <strong className="text-text-main font-medium">{task.assignee?.name || 'Unassigned'}</strong>
                                                                </span>
                                                                {task.end_date_label && (
                                                                    <span
                                                                        className={`shrink-0 ${
                                                                            task.is_overdue && col.key !== 'done'
                                                                                ? 'text-error font-semibold'
                                                                                : 'text-neutral'
                                                                        }`}
                                                                    >
                                                                        {task.end_date_label}
                                                                    </span>
                                                                )}
                                                            </div>

                                                            {task.status === 'done' && task.completed_at_label && (
                                                                <div className="flex items-center gap-1.5 text-[11px] font-medium text-emerald-700 bg-emerald-50 border border-emerald-200 rounded-[6px] px-2 py-1">
                                                                    <CheckCircle2 className="w-3 h-3 shrink-0" />
                                                                    <span>Selesai: {task.completed_at_label}</span>
                                                                </div>
                                                            )}

                                                            <div className="pt-2 border-t border-border flex items-center justify-between gap-2">
                                                                <button
                                                                    type="button"
                                                                    onClick={() => {
                                                                        setDetailPromptProof(false);
                                                                        setDetailTaskId(task.id);
                                                                    }}
                                                                    className="px-2.5 py-1 rounded-[6px] bg-page hover:bg-slate-100 text-text-main border border-border text-[11px] font-medium transition cursor-pointer"
                                                                >
                                                                    Detail &amp; Bukti
                                                                </button>

                                                                {canUpdateTaskStatus(task) && (
                                                                    <div className="flex items-center gap-1">
                                                                        {col.key === 'todo' && (
                                                                            <button
                                                                                type="button"
                                                                                onClick={() => handleTaskStatusChange(task, 'in_progress')}
                                                                                className="px-2.5 py-1 rounded-[6px] bg-primary/10 hover:bg-primary text-primary hover:text-white text-[11px] font-medium transition cursor-pointer"
                                                                            >
                                                                                Kerjakan &rarr;
                                                                            </button>
                                                                        )}
                                                                        {col.key === 'in_progress' && (
                                                                            <>
                                                                                <button
                                                                                    type="button"
                                                                                    onClick={() => handleTaskStatusChange(task, 'todo')}
                                                                                    className="px-2 py-1 rounded-[6px] bg-page hover:bg-slate-100 text-text-muted border border-border text-[11px] font-medium transition cursor-pointer"
                                                                                >
                                                                                    &larr; To Do
                                                                                </button>
                                                                                <button
                                                                                    type="button"
                                                                                    onClick={() => handleTaskStatusChange(task, 'done')}
                                                                                    className="px-2.5 py-1 rounded-[6px] bg-emerald-600 hover:bg-emerald-700 text-white text-[11px] font-medium transition cursor-pointer"
                                                                                >
                                                                                    Selesai ✓
                                                                                </button>
                                                                            </>
                                                                        )}
                                                                        {col.key === 'done' && (
                                                                            <button
                                                                                type="button"
                                                                                onClick={() => handleTaskStatusChange(task, 'in_progress')}
                                                                                className="px-2 py-1 rounded-[6px] bg-page hover:bg-slate-100 text-text-muted border border-border text-[11px] font-medium transition cursor-pointer"
                                                                            >
                                                                                &larr; Kembalikan
                                                                            </button>
                                                                        )}
                                                                    </div>
                                                                )}
                                                            </div>
                                                        </div>
                                                    );
                                                })
                                            )}
                                        </div>
                                    </div>
                                );
                            })}
                        </div>
                    </div>

                {/* DAFTAR HIERARKI MILESTONE & TASK */}
                <div className="genesis-card p-6">
                    <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-4">
                        <div>
                            <h3 className="font-display font-bold text-base text-text-main mb-1 tracking-tight">
                                Struktur Rincian Jadwal (WBS Milestone &amp; Task)
                            </h3>
                            <p className="text-xs text-text-muted">
                                Hierarki pekerjaan, tanggal mulai/selesai, dan bobot kemajuan tiap tonggak capaian.
                                {permissions.can_manage_tasks && effectiveMilestones.length > 1 && (
                                    <> Milestone otomatis tersusun sesuai tanggal mulai atau dapat diseret (drag &amp; drop) untuk mengatur urutan.</>
                                )}
                            </p>
                        </div>
                        <div className="flex flex-wrap items-center gap-2 shrink-0">
                            {effectiveMilestones.length > 0 && (
                                <button
                                    type="button"
                                    onClick={handleToggleAllMilestones}
                                    className="px-3 py-1.5 rounded-[6px] bg-surface hover:bg-page text-text-main border border-border text-xs font-medium transition inline-flex items-center gap-1.5 cursor-pointer"
                                >
                                    {areAllMilestonesCollapsed ? (
                                        <>
                                            <ChevronDown className="w-3.5 h-3.5 text-text-muted" />
                                            <span>Buka Semua</span>
                                        </>
                                    ) : (
                                        <>
                                            <ChevronRight className="w-3.5 h-3.5 text-text-muted" />
                                            <span>Minimize Semua</span>
                                        </>
                                    )}
                                </button>
                            )}
                            {permissions.can_manage_tasks && effectiveMilestones.length > 1 && (
                                <button
                                    type="button"
                                    onClick={handleSortMilestonesByDate}
                                    className="px-3 py-1.5 rounded-[6px] bg-surface hover:bg-primary/5 text-primary border border-border text-xs font-medium transition inline-flex items-center gap-1.5 cursor-pointer"
                                >
                                    <ArrowUpDown className="w-3.5 h-3.5 text-primary" />
                                    <span>Urutkan Sesuai Tanggal</span>
                                </button>
                            )}
                        </div>
                    </div>

                    {effectiveMilestones.length === 0 ? (
                        <div className="p-8 text-center text-text-muted text-xs bg-page rounded-[12px] border border-dashed border-border space-y-3">
                            <p>Belum ada milestone yang disusun untuk proyek ini.</p>
                            {permissions.can_manage_tasks && (
                                <button
                                    type="button"
                                    onClick={() => setMilestoneModal({ open: true, mode: 'create', item: null })}
                                    className="genesis-btn-primary px-4 py-2 text-xs inline-flex items-center gap-1.5 cursor-pointer"
                                >
                                    <Plus className="w-3.5 h-3.5" />
                                    <span>Buat Milestone Pertama</span>
                                </button>
                            )}
                        </div>
                    ) : (
                        <div className="space-y-4">
                            {effectiveMilestones.map((m, idx) => {
                                const mTasks = effectiveTasks.filter((t) => t.milestone_id === m.id);
                                const doneTasksCount = mTasks.filter((t) => t.status === 'done').length;
                                const isCollapsed = Boolean(collapsedMilestones[m.id]);
                                const bm = baselineMilestones[m.id];
                                const isDraggingThis = draggingMilestoneId === m.id;
                                const isDragOverThis = dragOverMilestoneId === m.id && draggingMilestoneId && draggingMilestoneId !== m.id;

                                return (
                                    <div
                                        key={m.id}
                                        onDragOver={(e) => {
                                            if (!permissions.can_manage_tasks || !draggingMilestoneId) return;
                                            e.preventDefault();
                                            setDragOverMilestoneId(m.id);
                                        }}
                                        onDragLeave={() => {
                                            if (dragOverMilestoneId === m.id) setDragOverMilestoneId(null);
                                        }}
                                        onDrop={(e) => {
                                            if (!draggingMilestoneId) return;
                                            e.preventDefault();
                                            handleMilestoneDrop(m.id);
                                        }}
                                        className={`border rounded-[12px] overflow-hidden transition ${
                                            isDragOverThis
                                                ? 'border-primary ring-2 ring-primary/20 bg-primary/5'
                                                : isDraggingThis
                                                ? 'opacity-50 border-border'
                                                : 'border-border'
                                        }`}
                                    >
                                        <div
                                            draggable={permissions.can_manage_tasks}
                                            onDragStart={(e) => {
                                                if (!permissions.can_manage_tasks) return;
                                                setDraggingMilestoneId(m.id);
                                                e.dataTransfer.effectAllowed = 'move';
                                                e.dataTransfer.setData('text/plain', String(m.id));
                                            }}
                                            onDragEnd={() => {
                                                setDraggingMilestoneId(null);
                                                setDragOverMilestoneId(null);
                                            }}
                                            className={`bg-page p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 ${
                                                isCollapsed ? '' : 'border-b border-border'
                                            } ${permissions.can_manage_tasks ? 'cursor-grab active:cursor-grabbing' : ''}`}
                                        >
                                            <div className="flex items-start gap-2.5 min-w-0">
                                                {permissions.can_manage_tasks && (
                                                    <GripVertical
                                                        className="w-4 h-4 text-neutral mt-1 shrink-0"
                                                        title="Seret untuk mengubah urutan milestone"
                                                    />
                                                )}
                                                <button
                                                    type="button"
                                                    onClick={(e) => {
                                                        e.stopPropagation();
                                                        toggleMilestoneCollapse(m.id);
                                                    }}
                                                    aria-expanded={!isCollapsed}
                                                    title={isCollapsed ? 'Tampilkan daftar task' : 'Minimize milestone'}
                                                    className="w-6 h-6 rounded-[6px] bg-surface hover:bg-slate-100 border border-border text-text-muted flex items-center justify-center shrink-0 transition cursor-pointer"
                                                >
                                                    {isCollapsed ? (
                                                        <ChevronRight className="w-3.5 h-3.5" />
                                                    ) : (
                                                        <ChevronDown className="w-3.5 h-3.5" />
                                                    )}
                                                </button>
                                                <div className="min-w-0">
                                                    <div className="flex flex-wrap items-center gap-2">
                                                        <span className="px-2 py-0.5 rounded-full bg-slate-200/80 text-text-main text-[11px] font-mono font-medium">
                                                            #{idx + 1}
                                                        </span>
                                                        <button
                                                            type="button"
                                                            onClick={(e) => {
                                                                e.stopPropagation();
                                                                toggleMilestoneCollapse(m.id);
                                                            }}
                                                            className="font-display font-bold text-sm text-text-main hover:text-primary transition text-left cursor-pointer"
                                                        >
                                                            {m.title}
                                                        </button>
                                                        <span className="text-xs text-text-muted">
                                                            ({m.start_date_label} s/d {m.end_date_label})
                                                        </span>
                                                        <span className="px-2.5 py-0.5 rounded-full text-[11px] font-mono font-medium bg-surface text-text-muted border border-border">
                                                            {doneTasksCount}/{mTasks.length} Task
                                                        </span>
                                                        {bm && (
                                                            <span className="px-2.5 py-0.5 rounded-full text-[11px] font-medium bg-slate-100 text-text-main border border-border">
                                                                Baseline Target: {bm.end_date_label}
                                                            </span>
                                                        )}
                                                        {bm && m.end_date && bm.end_date && m.end_date > bm.end_date && (
                                                            <span className="px-2.5 py-0.5 rounded-full text-[11px] font-medium bg-amber-50 text-amber-800 border border-amber-200">
                                                                ⚠️ Bergeser
                                                            </span>
                                                        )}
                                                    </div>
                                                    {!isCollapsed && m.description && (
                                                        <p className="text-xs text-text-muted mt-0.5">{m.description}</p>
                                                    )}
                                                </div>
                                            </div>

                                            <div className="flex items-center gap-4 shrink-0">
                                                <div className="w-36 sm:w-44">
                                                    <div className="flex justify-between text-xs font-medium mb-1">
                                                        <span className="text-text-muted">Kemajuan</span>
                                                        <span className="text-text-main font-mono font-semibold">{m.progress}%</span>
                                                    </div>
                                                    <div className="w-full bg-slate-200 rounded-full h-1.5 overflow-hidden">
                                                        <div className="bg-primary h-1.5 rounded-full" style={{ width: `${m.progress}%` }} />
                                                    </div>
                                                </div>

                                                {permissions.can_manage_tasks && (
                                                    <div className="flex items-center gap-1.5 border-l border-border pl-3">
                                                        <button
                                                            type="button"
                                                            onClick={() =>
                                                                setTaskFormModal({
                                                                    open: true,
                                                                    mode: 'create',
                                                                    item: { milestone_id: m.id },
                                                                })
                                                            }
                                                            className="px-2.5 py-1 rounded-[6px] bg-primary/10 border border-primary/25 text-primary hover:bg-primary hover:text-white text-[11px] font-medium transition flex items-center gap-1 cursor-pointer"
                                                        >
                                                            <Plus className="w-3.5 h-3.5" />
                                                            <span>Task</span>
                                                        </button>
                                                        <button
                                                            type="button"
                                                            onClick={() => setMilestoneModal({ open: true, mode: 'edit', item: m })}
                                                            className="px-2.5 py-1 rounded-[6px] bg-surface border border-border text-text-main hover:bg-page text-[11px] font-medium transition flex items-center gap-1 cursor-pointer"
                                                        >
                                                            <Edit3 className="w-3.5 h-3.5" />
                                                            <span>Edit</span>
                                                        </button>
                                                        <button
                                                            type="button"
                                                            onClick={() => handleDeleteMilestone(m)}
                                                            className="px-2.5 py-1 rounded-[6px] bg-surface border border-error/40 text-error hover:bg-error hover:text-white text-[11px] font-medium transition flex items-center gap-1 cursor-pointer"
                                                        >
                                                            <Trash2 className="w-3.5 h-3.5" />
                                                            <span>Hapus</span>
                                                        </button>
                                                    </div>
                                                )}
                                            </div>
                                        </div>

                                        {!isCollapsed && (
                                            <div className="divide-y divide-border bg-surface">
                                                {mTasks.length === 0 ? (
                                                    <div className="p-4 text-center text-neutral text-xs">
                                                        Belum ada task pada milestone ini.
                                                    </div>
                                                ) : (
                                                    mTasks.map((t) => {
                                                        const bt = baselineTasks[t.id];
                                                        return (
                                                            <div
                                                                key={t.id}
                                                                className="p-3.5 pl-6 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs hover:bg-page transition"
                                                            >
                                                                <div className="flex items-center gap-3 min-w-0">
                                                                    <span
                                                                        className={`w-2 h-2 rounded-full shrink-0 ${
                                                                            t.status === 'done'
                                                                                ? 'bg-emerald-500'
                                                                                : t.status === 'in_progress'
                                                                                ? 'bg-primary'
                                                                                : 'bg-slate-400'
                                                                        }`}
                                                                    />
                                                                    <div className="min-w-0">
                                                                        <p
                                                                            className={`font-semibold ${
                                                                                t.status === 'done' ? 'line-through text-neutral' : 'text-text-main'
                                                                            }`}
                                                                        >
                                                                            {t.title}
                                                                        </p>
                                                                        <p className="text-[11px] text-text-muted mt-0.5">
                                                                            PJ: <strong className="font-medium text-text-main">{t.assignee?.name || 'Belum Ditugaskan'}</strong>
                                                                            {t.end_date_label && (
                                                                                <>
                                                                                    {' '}&bull; Tenggat: {t.end_date_label}
                                                                                    {t.is_overdue && (
                                                                                        <span className="text-error font-semibold"> (Terlambat!)</span>
                                                                                    )}
                                                                                </>
                                                                            )}
                                                                            {t.status === 'done' && t.completed_at_label && (
                                                                                <>
                                                                                    {' '}&bull;{' '}
                                                                                    <span className="text-emerald-700 font-medium">
                                                                                        Selesai: {t.completed_at_label}
                                                                                    </span>
                                                                                </>
                                                                            )}
                                                                            {t.dependency_title && (
                                                                                <>
                                                                                    {' '}&bull; Tergantung pada: <em>{t.dependency_title}</em>
                                                                                </>
                                                                            )}
                                                                        </p>
                                                                    </div>
                                                                </div>

                                                                <div className="flex flex-wrap items-center gap-1.5 shrink-0">
                                                                    {bt && (
                                                                        <span className="text-[11px] font-medium px-2 py-0.5 rounded-full bg-slate-100 text-text-main border border-border">
                                                                            Baseline
                                                                        </span>
                                                                    )}
                                                                    {t.has_attachment && (
                                                                        <span className="text-[11px] font-medium px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 inline-flex items-center">
                                                                            <Paperclip className="w-3 h-3" />
                                                                        </span>
                                                                    )}
                                                                    <span
                                                                        className={`px-2.5 py-0.5 text-[11px] font-medium rounded-full border ${
                                                                            t.status === 'done'
                                                                                ? 'bg-emerald-50 text-emerald-700 border-emerald-200'
                                                                                : t.status === 'in_progress'
                                                                                ? 'bg-primary/10 text-primary border-primary/20'
                                                                                : 'bg-slate-100 text-text-muted border-border'
                                                                        }`}
                                                                    >
                                                                        {formatStatusLabel(t.status)} ({t.progress_percent}%)
                                                                    </span>
                                                                    <button
                                                                        type="button"
                                                                        onClick={() => {
                                                                            setDetailPromptProof(false);
                                                                            setDetailTaskId(t.id);
                                                                        }}
                                                                        className="px-2.5 py-1 rounded-[6px] bg-page hover:bg-slate-100 text-text-main border border-border text-[11px] font-medium transition cursor-pointer"
                                                                    >
                                                                        Detail &amp; Bukti
                                                                    </button>

                                                                    {canManageTask(t) && (
                                                                        <>
                                                                            <button
                                                                                type="button"
                                                                                onClick={() =>
                                                                                    setTaskFormModal({ open: true, mode: 'edit', item: t })
                                                                                }
                                                                                className="px-2.5 py-1 rounded-[6px] bg-surface hover:bg-page text-text-main border border-border text-[11px] font-medium transition cursor-pointer"
                                                                            >
                                                                                Edit
                                                                            </button>
                                                                            <button
                                                                                type="button"
                                                                                onClick={() => handleDeleteTask(t)}
                                                                                className="px-2.5 py-1 rounded-[6px] bg-surface hover:bg-error text-error hover:text-white border border-error/40 text-[11px] font-medium transition cursor-pointer"
                                                                            >
                                                                                Hapus
                                                                            </button>
                                                                        </>
                                                                    )}
                                                                </div>
                                                            </div>
                                                        );
                                                    })
                                                )}
                                            </div>
                                        )}
                                    </div>
                                );
                            })}
                        </div>
                    )}
                </div>
            </div>

            {/* MODALS */}
            <BaselineHistoryModal
                open={historyOpen}
                onClose={() => setHistoryOpen(false)}
                projectTitle={project.title}
                versions={scheduleVersions}
            />

            {milestoneModal.open && (
                <MilestoneFormModal
                    project={project}
                    mode={milestoneModal.mode}
                    milestone={milestoneModal.item}
                    baselineMilestone={milestoneModal.item ? baselineMilestones[milestoneModal.item.id] : null}
                    baselineLabel={baseline?.label}
                    onClose={() => setMilestoneModal({ open: false, mode: 'create', item: null })}
                />
            )}

            {taskFormModal.open && (
                <TaskFormModal
                    project={project}
                    mode={taskFormModal.mode}
                    task={taskFormModal.item}
                    milestones={milestones}
                    allTasks={effectiveTasks}
                    teamOptions={teamOptions}
                    permissions={permissions}
                    baselineTask={taskFormModal.item?.id ? baselineTasks[taskFormModal.item.id] : null}
                    baselineLabel={baseline?.label}
                    onClose={() => setTaskFormModal({ open: false, mode: 'create', item: null })}
                />
            )}

            {detailTask && (
                <TaskDetailModal
                    task={detailTask}
                    project={project}
                    baselineTask={baselineTasks[detailTask.id]}
                    baselineLabel={baseline?.label}
                    requireProof={detailPromptProof}
                    canEditProgress={canManageTask(detailTask)}
                    canManageTask={canManageTask(detailTask)}
                    onEdit={() => {
                        const t = detailTask;
                        setDetailPromptProof(false);
                        setDetailTaskId(null);
                        setTaskFormModal({ open: true, mode: 'edit', item: t });
                    }}
                    onDelete={() => handleDeleteTask(detailTask, true)}
                    onClose={() => {
                        setDetailPromptProof(false);
                        setDetailTaskId(null);
                    }}
                />
            )}
        </AppLayout>
    );
}

function MilestoneFormModal({ project, mode, milestone, baselineMilestone, baselineLabel, onClose }) {
    const isEdit = mode === 'edit' && milestone;
    const today = new Date().toISOString().slice(0, 10);

    const { data, setData, post, put, processing, errors } = useForm({
        title: milestone?.title || '',
        description: milestone?.description || '',
        start_date: milestone?.start_date || today,
        end_date: milestone?.end_date || project.target_end_date || today,
    });

    const spanDays = diffDays(data.start_date, data.end_date);
    const exceedsProjectDuration =
        project.estimated_duration > 0 && spanDays !== null && spanDays > project.estimated_duration;
    const exceedsTargetEnd = project.target_end_date && data.end_date && data.end_date > project.target_end_date;

    const handleSubmit = (e) => {
        e.preventDefault();
        if (isEdit) {
            put(`/milestones/${milestone.id}`, { preserveScroll: true, onSuccess: onClose });
        } else {
            post(`/projects/${project.id}/milestones`, { preserveScroll: true, onSuccess: onClose });
        }
    };

    return (
        <div
            className="fixed inset-0 z-50 overflow-y-auto bg-black/45 backdrop-blur-xs flex items-center justify-center p-4"
            onClick={(e) => {
                if (e.target === e.currentTarget) onClose();
            }}
        >
            <div className="bg-surface rounded-[12px] max-w-lg w-full border border-border shadow-lg overflow-hidden my-8">
                <div className="bg-surface border-b border-border p-5 flex items-center justify-between">
                    <div>
                        <span className="text-[11px] font-medium uppercase tracking-wider text-text-muted">Perencanaan Tahapan WBS</span>
                        <h3 className="font-display text-base font-bold text-text-main mt-0.5">
                            {isEdit ? 'Edit Milestone' : 'Tambah Milestone Baru'}
                        </h3>
                    </div>
                    <button
                        type="button"
                        onClick={onClose}
                        className="w-8 h-8 rounded-[6px] border border-border hover:bg-page text-text-muted hover:text-text-main flex items-center justify-center cursor-pointer"
                    >
                        <X className="w-4 h-4" />
                    </button>
                </div>

                <form onSubmit={handleSubmit} className="p-6 space-y-4 text-xs">
                    {Object.keys(errors).length > 0 && (
                        <div className="p-3 rounded-[10px] bg-rose-50 border border-rose-200 text-rose-800 space-y-1">
                            <p className="font-semibold">Periksa kembali isian milestone:</p>
                            <ul className="list-disc list-inside text-[11px]">
                                {Object.values(errors).map((err, i) => (
                                    <li key={i}>{err}</li>
                                ))}
                            </ul>
                        </div>
                    )}

                    {isEdit && baselineMilestone && (
                        <div className="p-3 bg-page rounded-[10px] border border-border text-text-main space-y-1">
                            <p className="font-semibold text-text-main">📌 Acuan Baseline ({baselineLabel})</p>
                            <p className="text-[11px] text-text-muted">
                                Target awal: <strong className="text-text-main">{baselineMilestone.start_date}</strong> s/d{' '}
                                <strong className="text-text-main">{baselineMilestone.end_date}</strong>. Perubahan masih dalam batas proyek dapat disimpan langsung.
                            </p>
                        </div>
                    )}

                    <div>
                        <label className="block text-xs font-medium text-text-main mb-1.5">
                            Judul Milestone <span className="text-error">*</span>
                        </label>
                        <input
                            type="text"
                            required
                            value={data.title}
                            onChange={(e) => setData('title', e.target.value)}
                            placeholder="Contoh: Milestone 1 — Desain Arsitektur & Wireframe"
                            className="w-full px-3.5 py-2 rounded-[6px] border border-border bg-surface text-xs font-medium outline-none"
                        />
                    </div>

                    <div>
                        <label className="block text-xs font-medium text-text-main mb-1.5">Deskripsi &amp; Target Output</label>
                        <textarea
                            rows="2"
                            value={data.description}
                            onChange={(e) => setData('description', e.target.value)}
                            placeholder="Jelaskan capaian utama atau deliverable pada milestone ini..."
                            className="w-full px-3.5 py-2 rounded-[6px] border border-border bg-surface text-xs outline-none resize-none"
                        />
                    </div>

                    <div className="p-4 rounded-[12px] bg-page border border-border space-y-3">
                        <div className="flex items-center justify-between gap-2">
                            <span className="font-display text-[11px] font-bold text-text-main uppercase tracking-wider">Rentang Jadwal Milestone</span>
                            {spanDays !== null && spanDays >= 0 && (
                                <span
                                    className={`px-2.5 py-0.5 rounded-full border text-[11px] font-mono font-medium ${
                                        exceedsProjectDuration || exceedsTargetEnd
                                            ? 'bg-rose-50 text-rose-700 border-rose-200'
                                            : 'bg-primary/10 text-primary border-primary/20'
                                    }`}
                                >
                                    Durasi: {spanDays + 1} hari
                                </span>
                            )}
                        </div>

                        <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label className="block text-[11px] font-medium text-text-muted mb-1">
                                    Tanggal Mulai <span className="text-error">*</span>
                                </label>
                                <input
                                    type="date"
                                    required
                                    value={data.start_date}
                                    onChange={(e) => setData('start_date', e.target.value)}
                                    className="w-full px-3 py-2 rounded-[6px] border border-border bg-surface text-xs font-medium outline-none"
                                />
                            </div>
                            <div>
                                <label className="block text-[11px] font-medium text-text-muted mb-1">
                                    Tanggal Selesai <span className="text-error">*</span>
                                </label>
                                <input
                                    type="date"
                                    required
                                    value={data.end_date}
                                    onChange={(e) => setData('end_date', e.target.value)}
                                    className="w-full px-3 py-2 rounded-[6px] border border-border bg-surface text-xs font-medium outline-none"
                                />
                            </div>
                        </div>

                        {(project.target_end_date_label || project.estimated_duration > 0) && (
                            <p className="text-[11px] text-text-muted flex flex-wrap items-center gap-x-3 gap-y-1">
                                {project.target_end_date_label && (
                                    <span>
                                        Batas target proyek: <strong className="text-text-main font-medium">{project.target_end_date_label}</strong>
                                    </span>
                                )}
                                {project.estimated_duration > 0 && (
                                    <span>
                                        Durasi kontrak: <strong className="text-text-main font-medium">{project.estimated_duration} hari</strong>
                                    </span>
                                )}
                            </p>
                        )}
                    </div>

                    {(exceedsProjectDuration || exceedsTargetEnd || errors.end_date) && (
                        <div className="p-3 rounded-[10px] bg-amber-50 border border-amber-200 text-amber-900 space-y-1.5">
                            <p className="font-semibold text-xs flex items-center gap-1.5">
                                <Clock className="w-3.5 h-3.5 text-amber-700" />
                                <span>Butuh tambahan waktu pengerjaan?</span>
                            </p>
                            <p className="text-[11px] text-amber-800">
                                Jika jadwal melewati batas durasi atau target selesai proyek saat ini, ajukan penambahan waktu ke Product Owner lewat Permohonan Perubahan.
                            </p>
                            <a
                                href={`/projects/${project.id}#changes`}
                                className="inline-flex items-center gap-1.5 genesis-btn-primary px-3 py-1.5 text-[11px]"
                            >
                                Ajukan Penambahan Waktu ke PO &rarr;
                            </a>
                        </div>
                    )}

                    <div className="pt-3 border-t border-border flex items-center justify-end gap-2">
                        <button
                            type="button"
                            onClick={onClose}
                            className="px-4 py-2 rounded-[6px] border border-border text-xs font-medium text-text-main hover:bg-page transition cursor-pointer"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            disabled={processing}
                            className="genesis-btn-primary px-5 py-2 text-xs cursor-pointer"
                        >
                            {processing ? 'Menyimpan...' : isEdit ? 'Simpan Perubahan Milestone' : 'Simpan Milestone →'}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    );
}

function TaskFormModal({ project, mode, task, milestones, allTasks, teamOptions, permissions, baselineTask, baselineLabel, onClose }) {
    const isEdit = mode === 'edit' && task?.id;

    const { data, setData, post, put, processing, errors } = useForm({
        milestone_id: task?.milestone_id || milestones[0]?.id || '',
        title: task?.title || '',
        description: task?.description || '',
        assigned_to: task?.assigned_to || '',
        start_date: task?.start_date || '',
        end_date: task?.end_date || '',
        depends_on: task?.depends_on || '',
    });

    const selectedMilestone = milestones.find((m) => Number(m.id) === Number(data.milestone_id));
    const minDate = selectedMilestone?.start_date || undefined;
    const maxDate =
        selectedMilestone?.end_date && project.target_end_date
            ? selectedMilestone.end_date < project.target_end_date
                ? selectedMilestone.end_date
                : project.target_end_date
            : selectedMilestone?.end_date || project.target_end_date || undefined;

    const handleSubmit = (e) => {
        e.preventDefault();
        if (isEdit) {
            put(`/tasks/${task.id}`, { preserveScroll: true, onSuccess: onClose });
        } else {
            post(`/projects/${project.id}/tasks`, { preserveScroll: true, onSuccess: onClose });
        }
    };

    return (
        <div
            className="fixed inset-0 z-50 overflow-y-auto bg-black/45 backdrop-blur-xs flex items-center justify-center p-4"
            onClick={(e) => {
                if (e.target === e.currentTarget) onClose();
            }}
        >
            <div className="bg-surface rounded-[12px] max-w-2xl w-full border border-border shadow-lg overflow-hidden my-8">
                <div className="bg-surface border-b border-border p-5 flex items-center justify-between">
                    <div>
                        <span className="text-[11px] font-medium uppercase tracking-wider text-text-muted">Manajemen Task</span>
                        <h3 className="font-display text-base font-bold text-text-main mt-0.5">
                            {isEdit ? 'Edit Rincian Task' : 'Tambah Task Pekerjaan'}
                        </h3>
                    </div>
                    <button
                        type="button"
                        onClick={onClose}
                        className="w-8 h-8 rounded-[6px] border border-border hover:bg-page text-text-muted hover:text-text-main flex items-center justify-center cursor-pointer"
                    >
                        <X className="w-4 h-4" />
                    </button>
                </div>

                <form onSubmit={handleSubmit} className="p-6 space-y-4 text-xs">
                    {Object.keys(errors).length > 0 && (
                        <div className="p-3 rounded-[10px] bg-rose-50 border border-rose-200 text-rose-800 space-y-1">
                            <p className="font-semibold">Periksa kembali isian task:</p>
                            <ul className="list-disc list-inside text-[11px]">
                                {Object.values(errors).map((err, i) => (
                                    <li key={i}>{err}</li>
                                ))}
                            </ul>
                        </div>
                    )}

                    {isEdit && baselineTask && (
                        <div className="p-3 bg-page rounded-[10px] border border-border text-text-main space-y-1">
                            <p className="font-semibold text-text-main">📌 Acuan Baseline ({baselineLabel})</p>
                            <p className="text-[11px] text-text-muted">
                                Target awal: <strong className="text-text-main">{baselineTask.start_date || '-'}</strong> s/d{' '}
                                <strong className="text-text-main">{baselineTask.end_date || '-'}</strong>. Perubahan dalam batas milestone dapat disimpan langsung.
                            </p>
                        </div>
                    )}

                    <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label className="block text-xs font-medium text-text-main mb-1.5">
                                Pilih Milestone <span className="text-error">*</span>
                            </label>
                            <select
                                required
                                value={data.milestone_id}
                                onChange={(e) => setData('milestone_id', e.target.value)}
                                className="w-full px-3 py-2 rounded-[6px] border border-border bg-surface text-xs font-medium outline-none"
                            >
                                {milestones.map((m) => (
                                    <option key={m.id} value={m.id}>
                                        {m.title}
                                    </option>
                                ))}
                            </select>
                        </div>

                        <div>
                            <label className="block text-xs font-medium text-text-main mb-1.5">Penanggung Jawab</label>
                            {permissions.is_pm || permissions.is_superadmin ? (
                                <select
                                    value={data.assigned_to}
                                    onChange={(e) => setData('assigned_to', e.target.value)}
                                    className="w-full px-3 py-2 rounded-[6px] border border-border bg-surface text-xs font-medium outline-none"
                                >
                                    <option value="">-- Otomatis (Saya / PM) --</option>
                                    {teamOptions.map((opt) => (
                                        <option key={opt.id} value={opt.id}>
                                            {opt.label}
                                        </option>
                                    ))}
                                </select>
                            ) : (
                                <div className="px-3 py-2 rounded-[6px] border border-border bg-page text-xs font-medium text-text-main">
                                    {task?.assignee?.name || 'Belum Ditugaskan'} (Hanya PM)
                                </div>
                            )}
                        </div>
                    </div>

                    <div>
                        <label className="block text-xs font-medium text-text-main mb-1.5">
                            Judul Task <span className="text-error">*</span>
                        </label>
                        <input
                            type="text"
                            required
                            value={data.title}
                            onChange={(e) => setData('title', e.target.value)}
                            placeholder="Contoh: Implementasi API Login & Dashboard"
                            className="w-full px-3.5 py-2 rounded-[6px] border border-border bg-surface text-xs font-medium outline-none"
                        />
                    </div>

                    <div>
                        <label className="block text-xs font-medium text-text-main mb-1.5">Deskripsi Pengerjaan</label>
                        <textarea
                            rows="2"
                            value={data.description}
                            onChange={(e) => setData('description', e.target.value)}
                            placeholder="Uraikan spesifikasi singkat atau checklist task..."
                            className="w-full px-3.5 py-2 rounded-[6px] border border-border bg-surface text-xs outline-none resize-none"
                        />
                    </div>

                    <div className="p-4 rounded-[12px] bg-page border border-border space-y-3">
                        <div className="flex items-center justify-between gap-2">
                            <span className="font-display text-[11px] font-bold text-text-main uppercase tracking-wider">Jadwal Pengerjaan Task</span>
                            {selectedMilestone && (
                                <span className="text-[11px] text-text-muted">
                                    Rentang milestone: {selectedMilestone.start_date_label} &ndash; {selectedMilestone.end_date_label}
                                </span>
                            )}
                        </div>
                        <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label className="block text-[11px] font-medium text-text-muted mb-1">Tanggal Mulai</label>
                                <input
                                    type="date"
                                    min={minDate}
                                    max={maxDate}
                                    value={data.start_date}
                                    onChange={(e) => setData('start_date', e.target.value)}
                                    className="w-full px-3 py-2 rounded-[6px] border border-border bg-surface text-xs font-medium outline-none"
                                />
                            </div>
                            <div>
                                <label className="block text-[11px] font-medium text-text-muted mb-1">Tenggat Selesai</label>
                                <input
                                    type="date"
                                    min={data.start_date || minDate}
                                    max={maxDate}
                                    value={data.end_date}
                                    onChange={(e) => setData('end_date', e.target.value)}
                                    className="w-full px-3 py-2 rounded-[6px] border border-border bg-surface text-xs font-medium outline-none"
                                />
                            </div>
                        </div>
                    </div>

                    <div>
                        <label className="block text-xs font-medium text-text-main mb-1.5">Tergantung pada Task (Dependency)</label>
                        <select
                            value={data.depends_on}
                            onChange={(e) => setData('depends_on', e.target.value)}
                            className="w-full px-3 py-2 rounded-[6px] border border-border bg-surface text-xs outline-none"
                        >
                            <option value="">-- Tidak Ada Dependensi --</option>
                            {allTasks
                                .filter((dep) => dep.id !== task?.id)
                                .map((dep) => (
                                    <option key={dep.id} value={dep.id}>
                                        {dep.title} ({dep.milestone_title || '-'})
                                    </option>
                                ))}
                        </select>
                    </div>

                    <div className="pt-3 border-t border-border flex items-center justify-end gap-2">
                        <button
                            type="button"
                            onClick={onClose}
                            className="px-4 py-2 rounded-[6px] border border-border text-xs font-medium text-text-main hover:bg-page transition cursor-pointer"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            disabled={processing}
                            className="genesis-btn-primary px-5 py-2 text-xs cursor-pointer"
                        >
                            {processing ? 'Menyimpan...' : isEdit ? 'Simpan Perubahan Task' : 'Simpan Task →'}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    );
}

function TaskDetailModal({
    task,
    project,
    baselineTask,
    baselineLabel,
    requireProof = false,
    canEditProgress,
    canManageTask,
    onEdit,
    onDelete,
    onClose,
}) {
    const uploadSectionRef = useRef(null);
    const [proofError, setProofError] = useState('');
    const { data, setData, post, processing, progress, errors } = useForm({
        progress_percent: requireProof ? 100 : task.progress_percent ?? 0,
        progress_notes: task.progress_notes || '',
        attachment: null,
    });

    useEffect(() => {
        if (requireProof && uploadSectionRef.current) {
            uploadSectionRef.current.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
    }, [requireProof]);

    const handleProgressSubmit = (e) => {
        e.preventDefault();
        if (Number(data.progress_percent) >= 100 && !task.has_attachment && !data.attachment) {
            setProofError('Lampirkan file bukti pengerjaan terlebih dahulu sebelum menandai task selesai (100%).');
            return;
        }
        setProofError('');
        post(`/tasks/${task.id}/progress`, {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                setData('attachment', null);
                if (requireProof) {
                    onClose();
                }
            },
        });
    };

    return (
        <div
            className="fixed inset-0 z-50 overflow-y-auto bg-black/45 backdrop-blur-xs flex items-center justify-center p-4"
            onClick={(e) => {
                if (e.target === e.currentTarget) onClose();
            }}
        >
            <div className="bg-surface rounded-[12px] max-w-2xl w-full border border-border shadow-lg overflow-hidden my-8">
                <div className="bg-surface border-b border-border p-5 flex items-center justify-between">
                    <div>
                        <span className="text-[11px] font-medium uppercase tracking-wider text-text-muted bg-page px-2.5 py-0.5 rounded-full border border-border">
                            {task.milestone_title || '-'}
                        </span>
                        <h3 className="font-display text-base font-bold text-text-main mt-1.5">{task.title}</h3>
                    </div>
                    <button
                        type="button"
                        onClick={onClose}
                        className="w-8 h-8 rounded-[6px] border border-border hover:bg-page text-text-muted hover:text-text-main flex items-center justify-center cursor-pointer"
                    >
                        <X className="w-4 h-4" />
                    </button>
                </div>

                <div className="p-6 space-y-5 max-h-[75vh] overflow-y-auto text-xs">
                    <div className="grid grid-cols-2 sm:grid-cols-4 gap-3 bg-page p-3.5 rounded-[12px] border border-border">
                        <div>
                            <span className="text-[10px] font-medium text-text-muted block uppercase">Status</span>
                            <span
                                className={`inline-block px-2.5 py-0.5 font-medium rounded-full border text-[11px] mt-1 ${
                                    task.status === 'done'
                                        ? 'bg-emerald-50 text-emerald-700 border-emerald-200'
                                        : task.status === 'in_progress'
                                        ? 'bg-primary/10 text-primary border-primary/20'
                                        : 'bg-slate-100 text-text-muted border-border'
                                }`}
                            >
                                {formatStatusLabel(task.status)}
                            </span>
                        </div>
                        <div>
                            <span className="text-[10px] font-medium text-text-muted block uppercase">Penanggung Jawab</span>
                            <p className="font-semibold text-text-main mt-1 truncate">{task.assignee?.name || 'Unassigned'}</p>
                        </div>
                        <div>
                            <span className="text-[10px] font-medium text-text-muted block uppercase">Mulai</span>
                            <p className="font-medium text-text-main mt-1">{task.start_date_label || '-'}</p>
                        </div>
                        <div>
                            <span className="text-[10px] font-medium text-text-muted block uppercase">Tenggat Selesai</span>
                            <p className={`font-medium mt-1 ${task.is_overdue ? 'text-error' : 'text-text-main'}`}>
                                {task.end_date_label || '-'}
                            </p>
                        </div>
                    </div>

                    {task.status === 'done' && task.completed_at_label && (
                        <div className="flex items-center gap-2 bg-emerald-50 border border-emerald-200 rounded-[10px] px-3.5 py-2.5 text-emerald-800">
                            <CheckCircle2 className="w-4 h-4 text-emerald-600 shrink-0" />
                            <span>
                                Task diselesaikan pada <strong className="font-semibold">{task.completed_at_label}</strong>
                            </span>
                        </div>
                    )}

                    {baselineTask && (
                        <div className="p-3 bg-page rounded-[10px] border border-border text-xs flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                            <div>
                                <span className="font-semibold text-text-main">📌 Acuan Baseline ({baselineLabel}):</span>
                                <p className="text-text-muted text-[11px] mt-0.5">
                                    Target awal: <strong className="text-text-main">{baselineTask.start_date_label || '-'}</strong> s/d{' '}
                                    <strong className="text-text-main">{baselineTask.end_date_label || '-'}</strong>
                                </p>
                            </div>
                            <span className="px-2.5 py-0.5 text-[11px] font-medium rounded-full bg-slate-100 text-text-main border border-border shrink-0">
                                Tercatat di Baseline
                            </span>
                        </div>
                    )}

                    <div>
                        <div className="flex items-center justify-between mb-1.5">
                            <span className="font-semibold text-text-main">Capaian Progres Pengerjaan</span>
                            <span className={`font-mono font-semibold text-sm ${task.status === 'done' ? 'text-emerald-700' : 'text-text-main'}`}>
                                {task.progress_percent}%
                            </span>
                        </div>
                        <div className="w-full bg-slate-100 rounded-full h-2 overflow-hidden">
                            <div
                                className={`h-2 rounded-full transition-all ${task.status === 'done' ? 'bg-emerald-500' : 'bg-primary'}`}
                                style={{ width: `${task.progress_percent}%` }}
                            />
                        </div>
                    </div>

                    {task.description && (
                        <div>
                            <span className="text-[11px] font-display font-bold text-text-muted uppercase tracking-wider block mb-1.5">
                                Deskripsi / Lingkup Task
                            </span>
                            <div className="p-3 bg-page rounded-[8px] border border-border text-text-main whitespace-pre-line leading-relaxed">
                                {task.description}
                            </div>
                        </div>
                    )}

                    <div>
                        <span className="text-[11px] font-display font-bold text-text-muted uppercase tracking-wider block mb-1.5">
                            Catatan Progres Saat Ini
                        </span>
                        {task.progress_notes ? (
                            <div className="p-3 bg-page rounded-[8px] border border-border text-text-main whitespace-pre-line leading-relaxed">
                                {task.progress_notes}
                            </div>
                        ) : (
                            <p className="text-neutral">Belum ada catatan progres yang dituliskan.</p>
                        )}
                    </div>

                    <div>
                        <span className="text-[11px] font-display font-bold text-text-muted uppercase tracking-wider block mb-1.5">
                            Lampiran Bukti Pengerjaan
                        </span>
                        {task.has_attachment ? (
                            <div className="p-4 bg-emerald-50/40 rounded-[12px] border border-emerald-200 space-y-3">
                                <div className="flex items-center justify-between gap-3">
                                    <div className="flex items-center gap-2 overflow-hidden">
                                        <Paperclip className="w-4 h-4 text-emerald-700 shrink-0" />
                                        <div className="truncate">
                                            <p className="font-semibold text-emerald-900 truncate">{task.attachment_name}</p>
                                            <p className="text-[11px] text-text-muted">
                                                Diunggah: {task.attachment_uploaded_at_label || '-'}
                                            </p>
                                        </div>
                                    </div>
                                    <a
                                        href={`/tasks/${task.id}/attachment`}
                                        className="px-3 py-1.5 rounded-[6px] bg-emerald-600 hover:bg-emerald-700 text-white font-medium text-xs transition shrink-0 flex items-center gap-1"
                                    >
                                        <Download className="w-3.5 h-3.5" />
                                        <span>Unduh Bukti</span>
                                    </a>
                                </div>
                                {task.is_attachment_image && task.attachment_url && (
                                    <div className="pt-2 border-t border-emerald-200/60">
                                        <p className="text-[11px] font-medium text-text-muted mb-1.5">Preview Lampiran Gambar:</p>
                                        <div className="rounded-[8px] overflow-hidden border border-border max-h-60 bg-black/5 flex items-center justify-center">
                                            <img src={task.attachment_url} alt="Bukti Progres" className="max-h-60 w-auto object-contain" />
                                        </div>
                                    </div>
                                )}
                            </div>
                        ) : (
                            <div className="p-3 bg-page rounded-[8px] border border-border text-neutral">
                                Belum ada dokumen atau gambar bukti pengerjaan yang dilampirkan.
                            </div>
                        )}
                    </div>

                    {canEditProgress && (
                        <div ref={uploadSectionRef} className="pt-4 border-t border-border">
                            {requireProof && !task.has_attachment && (
                                <div className="mb-3 p-3.5 rounded-[10px] bg-amber-50 border border-amber-300 text-amber-900 flex items-start gap-2.5">
                                    <AlertTriangle className="w-4 h-4 text-amber-600 shrink-0 mt-0.5" />
                                    <div className="space-y-0.5">
                                        <p className="font-semibold text-xs text-amber-900">
                                            Lampirkan Bukti Pengerjaan Terlebih Dahulu
                                        </p>
                                        <p className="text-[11px] text-amber-800 leading-relaxed">
                                            Task belum dapat dipindahkan ke <strong>Done (Selesai)</strong> sebelum ada bukti pengerjaan. Unggah file bukti (gambar/dokumen) di bawah, lalu klik tombol simpan untuk menyelesaikan task.
                                        </p>
                                    </div>
                                </div>
                            )}

                            <h4 className="font-display font-bold text-xs text-text-main uppercase tracking-wider mb-3">
                                Perbarui Progres &amp; Unggah Bukti
                            </h4>
                            <form onSubmit={handleProgressSubmit} className="space-y-3 bg-page p-4 rounded-[12px] border border-border">
                                {(proofError || Object.keys(errors).length > 0) && (
                                    <div className="p-2.5 rounded-[8px] bg-rose-50 border border-rose-200 text-rose-800 text-[11px] font-medium">
                                        {proofError || Object.values(errors).join(', ')}
                                    </div>
                                )}
                                <div>
                                    <div className="flex items-center justify-between mb-1">
                                        <label className="font-medium text-text-main text-xs">
                                            Persentase Capaian (%) <span className="text-error">*</span>
                                        </label>
                                        <span className="font-mono font-semibold text-text-main text-xs">{data.progress_percent}%</span>
                                    </div>
                                    <input
                                        type="range"
                                        min="0"
                                        max="100"
                                        step="5"
                                        value={data.progress_percent}
                                        onChange={(e) => {
                                            const val = Number(e.target.value);
                                            setData('progress_percent', val);
                                            if (val < 100) setProofError('');
                                        }}
                                        className="w-full accent-primary cursor-pointer"
                                    />
                                </div>

                                <div>
                                    <label className="block font-medium text-text-main text-xs mb-1">Catatan Capaian Progres</label>
                                    <textarea
                                        rows="2"
                                        value={data.progress_notes}
                                        onChange={(e) => setData('progress_notes', e.target.value)}
                                        placeholder="Tuliskan sampai sejauh mana tahap pengerjaan telah diselesaikan..."
                                        className="w-full px-3 py-1.5 rounded-[6px] border border-border text-xs outline-none bg-surface resize-none"
                                    />
                                </div>

                                <div>
                                    <label className="block font-medium text-text-main text-xs mb-1">
                                        Unggah Lampiran Bukti (Gambar / Dokumen){' '}
                                        {Number(data.progress_percent) >= 100 && !task.has_attachment && (
                                            <span className="text-error font-semibold">* Wajib untuk status selesai</span>
                                        )}
                                    </label>
                                    <input
                                        type="file"
                                        accept="image/*,.pdf,.doc,.docx,.zip,.rar"
                                        onChange={(e) => {
                                            setData('attachment', e.target.files?.[0] || null);
                                            if (e.target.files?.[0]) setProofError('');
                                        }}
                                        className={`w-full text-xs text-text-muted file:mr-3 file:py-1.5 file:px-3 file:rounded-[6px] file:border-0 file:text-xs file:font-medium file:bg-primary file:text-white cursor-pointer border rounded-[6px] bg-surface p-1 ${
                                            (requireProof || proofError) && !task.has_attachment && !data.attachment
                                                ? 'border-amber-400 ring-2 ring-amber-200/70'
                                                : 'border-border'
                                        }`}
                                    />
                                    {progress && (
                                        <div className="mt-1.5 w-full bg-slate-200 rounded-full h-1.5 overflow-hidden">
                                            <div className="bg-primary h-1.5 transition-all" style={{ width: `${progress.percentage}%` }} />
                                        </div>
                                    )}
                                </div>

                                <div className="flex justify-end pt-1">
                                    <button
                                        type="submit"
                                        disabled={processing}
                                        className={`px-4 py-2 rounded-[6px] text-white font-medium text-xs transition cursor-pointer ${
                                            Number(data.progress_percent) >= 100 && (task.has_attachment || data.attachment)
                                                ? 'bg-emerald-600 hover:bg-emerald-700'
                                                : 'genesis-btn-primary'
                                        }`}
                                    >
                                        {processing
                                            ? 'Menyimpan...'
                                            : Number(data.progress_percent) >= 100
                                            ? 'Unggah Bukti & Tandai Selesai →'
                                            : 'Simpan & Perbarui Progres →'}
                                    </button>
                                </div>
                            </form>
                        </div>
                    )}
                </div>

                <div className="bg-page px-6 py-3 border-t border-border flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div>
                        {canManageTask && (
                            <button
                                type="button"
                                onClick={onDelete}
                                className="px-3 py-1.5 rounded-[6px] bg-surface border border-error/40 text-error hover:bg-error hover:text-white text-xs font-medium transition flex items-center gap-1.5 cursor-pointer"
                            >
                                <Trash2 className="w-3.5 h-3.5" />
                                <span>Hapus Task</span>
                            </button>
                        )}
                    </div>
                    <div className="flex items-center gap-2 justify-end">
                        {canManageTask && (
                            <button
                                type="button"
                                onClick={onEdit}
                                className="px-3.5 py-1.5 rounded-[6px] bg-surface border border-border text-text-main hover:bg-slate-100 text-xs font-medium transition flex items-center gap-1.5 cursor-pointer"
                            >
                                <Edit3 className="w-3.5 h-3.5" />
                                <span>Edit Rincian Task</span>
                            </button>
                        )}
                        <button
                            type="button"
                            onClick={onClose}
                            className="px-4 py-1.5 rounded-[6px] border border-border bg-surface text-xs font-medium text-text-main hover:bg-page transition cursor-pointer"
                        >
                            Tutup
                        </button>
                    </div>
                </div>
            </div>
        </div>
    );
}
