import React, { useState } from 'react';
import { Head, Link, router, useForm, usePage } from '@inertiajs/react';
import { Paperclip, X, AlertTriangle } from 'lucide-react';
import AppLayout from '../../Layouts/AppLayout';
import { EmptyState, ProgressBar } from '../../Components/DashboardUI';

function QuickProofModal({ task, onClose }) {
    const [localError, setLocalError] = useState('');
    const { data, setData, post, processing, errors } = useForm({
        progress_percent: 100,
        progress_notes: '',
        attachment: null,
    });

    const submit = (e) => {
        e.preventDefault();
        if (!data.attachment) {
            setLocalError('Lampirkan file bukti pengerjaan (gambar/dokumen) terlebih dahulu.');
            return;
        }
        setLocalError('');
        post(`/tasks/${task.id}/progress`, {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => onClose(),
        });
    };

    return (
        <div
            className="fixed inset-0 z-50 bg-black/45 backdrop-blur-xs flex items-center justify-center p-4"
            onClick={(e) => {
                if (e.target === e.currentTarget) onClose();
            }}
        >
            <div className="bg-surface rounded-[12px] max-w-md w-full border border-border shadow-lg overflow-hidden">
                <div className="bg-surface border-b border-border p-4 flex items-center justify-between">
                    <div>
                        <span className="text-[11px] font-medium uppercase tracking-wider text-text-muted">Lampirkan Bukti Selesai</span>
                        <h4 className="font-display text-sm font-bold text-text-main mt-0.5">{task.title}</h4>
                    </div>
                    <button
                        type="button"
                        onClick={onClose}
                        className="w-8 h-8 rounded-[6px] border border-border hover:bg-page text-text-muted hover:text-text-main flex items-center justify-center cursor-pointer"
                    >
                        <X className="w-4 h-4" />
                    </button>
                </div>

                <form onSubmit={submit} className="p-5 space-y-3 text-[13px]">
                    <div className="p-3 rounded-[8px] bg-amber-50 border border-warning/30 text-amber-900 flex items-start gap-2">
                        <AlertTriangle className="w-4 h-4 text-warning shrink-0 mt-0.5" />
                        <p className="text-[12px] leading-relaxed">
                            Unggah file bukti pengerjaan (screenshot/dokumen) sebelum menandai task selesai (100%).
                        </p>
                    </div>

                    {(localError || Object.keys(errors).length > 0) && (
                        <div className="p-2.5 rounded-[8px] bg-rose-50 border border-error/30 text-rose-900 text-[12px] font-medium">
                            {localError || Object.values(errors).join(', ')}
                        </div>
                    )}

                    <div>
                        <label className="block font-medium text-text-main text-[12px] mb-1">
                            File Bukti Pengerjaan <span className="text-error">*</span>
                        </label>
                        <input
                            type="file"
                            required
                            accept="image/*,.pdf,.doc,.docx,.zip,.rar"
                            onChange={(e) => {
                                setData('attachment', e.target.files?.[0] || null);
                                setLocalError('');
                            }}
                            className="w-full text-xs text-text-muted file:mr-3 file:py-1.5 file:px-3 file:rounded-[6px] file:border-0 file:text-xs file:font-medium file:bg-primary file:text-white cursor-pointer border border-border rounded-[6px] bg-surface p-1"
                        />
                    </div>

                    <div>
                        <label className="block font-medium text-text-main text-[12px] mb-1">Catatan Penyelesaian (Opsional)</label>
                        <textarea
                            rows="2"
                            value={data.progress_notes}
                            onChange={(e) => setData('progress_notes', e.target.value)}
                            placeholder="Ringkasan hasil pekerjaan..."
                            className="w-full px-3 py-2 rounded-[6px] border border-border text-[13px]"
                        />
                    </div>

                    <div className="flex justify-end gap-2 pt-3 border-t border-border">
                        <button
                            type="button"
                            onClick={onClose}
                            className="px-3.5 py-2 rounded-[6px] border border-border text-[12px] font-medium text-text-main hover:bg-page cursor-pointer"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            disabled={processing}
                            className="genesis-btn-primary px-4 py-2 text-[12px] cursor-pointer"
                        >
                            {processing ? 'Menyimpan...' : 'Unggah Bukti & Selesai →'}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    );
}

export default function TimDashboard({ pendingInvites = [], activeMemberships = [], myTasks = [] }) {
    const { auth } = usePage().props;
    const user = auth?.user;
    const [proofTask, setProofTask] = useState(null);

    const todoCount = myTasks.filter((t) => t.status === 'todo').length;
    const inProgressCount = myTasks.filter((t) => t.status === 'in_progress').length;
    const doneCount = myTasks.filter((t) => t.status === 'done').length;

    const handleStatusChange = (task, status) => {
        if (task.status === status) return;
        if (status === 'done' && !task.has_attachment) {
            setProofTask(task);
            return;
        }
        router.post(`/tasks/${task.id}/status`, { status }, { preserveScroll: true });
    };

    return (
        <AppLayout pageTitle="Dashboard Anggota Tim Pengembang">
            <Head title="Dashboard Anggota Tim" />

            <div className="space-y-8">
                <div className="genesis-dot-grid p-6 rounded-[12px] text-white flex flex-col md:flex-row md:items-center justify-between gap-4">
                    <div>
                        <h2 className="font-display text-xl font-bold text-white">Halo, {user?.name} (Anggota Tim)</h2>
                        <p className="text-[13px] text-white/85 mt-1 max-w-2xl leading-relaxed">
                            Kelola status kontrak kerja tim, pantau tenggat pekerjaan, dan perbarui kemajuan tugas mandiri secara langsung pada
                            sistem.
                        </p>
                    </div>
                    <div className="flex items-center gap-3 shrink-0">
                        <Link
                            href="/projects?status=open_bidding"
                            className="genesis-btn-primary px-4 py-2.5 text-[13px] flex items-center gap-1.5"
                        >
                            <span>Lihat Proyek Bidding &rarr;</span>
                        </Link>
                    </div>
                </div>

                {pendingInvites.length > 0 && (
                    <div className="bg-amber-50/70 border border-warning/35 rounded-[12px] p-6">
                        <div className="flex items-center gap-2 mb-2">
                            <span className="w-2 h-2 rounded-full bg-warning animate-pulse" />
                            <h3 className="font-display font-bold text-amber-900 text-base">
                                Undangan Proyek &amp; Kontrak Kerja Menunggu Konfirmasi! ({pendingInvites.length})
                            </h3>
                        </div>
                        <p className="text-[13px] text-amber-900/90 mb-4">
                            Anda telah diundang untuk bergabung ke dalam tim pengerjaan proyek. Silakan tinjau berkas kontrak kerja dan konfirmasi
                            keikutsertaan Anda:
                        </p>

                        <div className="space-y-3">
                            {pendingInvites.map((inv) => (
                                <div
                                    key={inv.id}
                                    className="genesis-card p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-4"
                                >
                                    <div>
                                        <span className="px-2.5 py-0.5 text-[11px] font-medium bg-slate-100 border border-border text-text-main rounded-full">
                                            Peran: {inv.role_in_project}
                                        </span>
                                        <h4 className="font-display text-sm font-bold text-text-main mt-1.5">{inv.project_title}</h4>
                                        <p className="text-[12px] text-text-muted">
                                            PM: <strong className="text-text-main font-medium">{inv.pm_name}</strong> &bull; PO:{' '}
                                            <strong className="text-text-main font-medium">{inv.po_name}</strong>
                                        </p>
                                    </div>
                                    <div className="flex items-center gap-2 shrink-0">
                                        {inv.contract_url && (
                                            <a
                                                href={inv.contract_url}
                                                target="_blank"
                                                rel="noreferrer"
                                                className="px-3 py-1.5 rounded-[6px] border border-border bg-surface hover:bg-page text-text-main font-medium text-[12px] transition"
                                            >
                                                Unduh Kontrak
                                            </a>
                                        )}
                                        <Link
                                            href={`/team-invites/${inv.id}`}
                                            className="genesis-btn-primary px-4 py-1.5 text-[12px] flex items-center gap-1"
                                        >
                                            <span>Tinjau &amp; Putuskan &rarr;</span>
                                        </Link>
                                    </div>
                                </div>
                            ))}
                        </div>
                    </div>
                )}

                {activeMemberships.length > 0 && (
                    <div className="space-y-4">
                        <div>
                            <h3 className="font-display font-bold text-text-main text-sm uppercase tracking-wider">
                                Proyek Aktif yang Sedang Anda Kerjakan
                            </h3>
                            <p className="text-[12px] text-text-muted mt-0.5">Akses langsung ke tahapan pengerjaan proyek dan papan jadwal tim</p>
                        </div>

                        <div className="grid grid-cols-1 md:grid-cols-2 gap-5">
                            {activeMemberships.map((m) => (
                                <div
                                    key={m.id}
                                    className="genesis-card-interactive p-5 flex flex-col justify-between gap-4"
                                >
                                    <div className="space-y-2">
                                        <div className="flex items-center justify-between gap-2">
                                            <span
                                                className={`px-2.5 py-0.5 text-[11px] rounded-full border ${m.project.status_badge?.class}`}
                                            >
                                                {m.project.status_badge?.text}
                                            </span>
                                            <span className="px-2.5 py-0.5 text-[11px] font-medium bg-slate-100 border border-border text-text-muted rounded-full">
                                                Peran: {m.role_in_project}
                                            </span>
                                        </div>

                                        <h4 className="font-display text-base font-bold text-text-main leading-snug">
                                            <Link href={`/projects/${m.project.id}`} className="hover:text-primary transition">
                                                {m.project.title}
                                            </Link>
                                        </h4>
                                        <p className="text-[12px] text-text-muted">
                                            PM: <strong className="text-text-main font-medium">{m.project.pm_name}</strong> &bull; PO:{' '}
                                            <strong className="text-text-main font-medium">{m.project.po_name}</strong>
                                        </p>
                                        <ProgressBar value={m.project.overall_progress} label="Progres Capaian Proyek" className="pt-1" />
                                    </div>

                                    {m.project.smart_action && (
                                        <div className="pt-3 border-t border-border space-y-1.5">
                                            <Link
                                                href={m.project.smart_action.url}
                                                className={`w-full py-2.5 px-4 text-center text-[13px] transition flex items-center justify-center gap-2 ${m.project.smart_action.class}`}
                                            >
                                                <span>{m.project.smart_action.label}</span>
                                                <span>&rarr;</span>
                                            </Link>
                                            {m.project.smart_action.hint && (
                                                <p className="text-[11px] text-neutral text-center">{m.project.smart_action.hint}</p>
                                            )}
                                        </div>
                                    )}
                                </div>
                            ))}
                        </div>
                    </div>
                )}

                <div className="grid grid-cols-1 md:grid-cols-3 gap-5">
                    <div className="genesis-card p-5">
                        <p className="text-[11px] font-medium text-text-muted uppercase tracking-wider">To Do (Belum Mulai)</p>
                        <h3 className="font-display text-2xl font-bold text-text-main mt-1">{todoCount}</h3>
                    </div>
                    <div className="genesis-card p-5">
                        <p className="text-[11px] font-medium text-text-muted uppercase tracking-wider">In Progress (Berjalan)</p>
                        <h3 className="font-display text-2xl font-bold text-text-main mt-1">{inProgressCount}</h3>
                    </div>
                    <div className="genesis-card p-5">
                        <p className="text-[11px] font-medium text-text-muted uppercase tracking-wider">Done (Selesai)</p>
                        <h3 className="font-display text-2xl font-bold text-emerald-700 mt-1">{doneCount}</h3>
                    </div>
                </div>

                <div className="genesis-card">
                    <div className="p-5 border-b border-border flex items-center justify-between">
                        <div>
                            <h3 className="font-display font-bold text-text-main text-sm uppercase tracking-wider">Daftar Pekerjaan / Task Anda</h3>
                            <p className="text-[12px] text-text-muted mt-0.5">
                                Ubah status pekerjaan; progres capaian milestone &amp; proyek otomatis terhitung
                            </p>
                        </div>
                    </div>

                    <div className="divide-y divide-border">
                        {myTasks.length === 0 ? (
                            <EmptyState
                                icon="task"
                                title="Belum ada task ditugaskan"
                                description="Task yang dibagikan oleh Project Manager untuk Anda akan muncul di sini."
                            />
                        ) : (
                            myTasks.map((task) => (
                                <div
                                    key={task.id}
                                    className="p-4 hover:bg-page transition flex flex-col md:flex-row md:items-center justify-between gap-4"
                                >
                                    <div className="space-y-1">
                                        <div className="flex flex-wrap items-center gap-2">
                                            <span
                                                className={`px-2.5 py-0.5 text-[10px] font-medium rounded-full border uppercase ${
                                                    task.status === 'done'
                                                        ? 'bg-emerald-50 text-emerald-700 border-success/30'
                                                        : task.status === 'in_progress'
                                                        ? 'bg-[#0554F2]/[0.08] text-primary border-primary/25'
                                                        : 'bg-slate-100 text-text-muted border-border'
                                                }`}
                                            >
                                                {task.status.replace('_', ' ')}
                                            </span>
                                            <Link href={`/projects/${task.project_id}/schedules`} className="text-[12px] font-medium text-primary hover:underline">
                                                {task.project_title}
                                            </Link>
                                            <span className="text-[12px] text-neutral">&bull; {task.milestone_title}</span>
                                            {task.has_attachment && (
                                                <span className="px-2 py-0.5 rounded-full bg-emerald-50 border border-success/30 text-emerald-700 text-[10px] font-medium inline-flex items-center gap-1">
                                                    <Paperclip className="w-3 h-3" />
                                                    <span>Bukti</span>
                                                </span>
                                            )}
                                        </div>
                                        <h4 className="font-display text-sm font-bold text-text-main">{task.title}</h4>
                                        {task.description && <p className="text-[12px] text-text-muted">{task.description}</p>}
                                        {(task.end_date_label || (task.status === 'done' && task.completed_at_label)) && (
                                            <p className="text-[11px] text-neutral">
                                                {task.end_date_label && (
                                                    <span className={task.is_overdue ? 'text-error font-medium' : ''}>
                                                        Tenggat: {task.end_date_label} {task.is_overdue && '(Terlambat!)'}
                                                    </span>
                                                )}
                                                {task.status === 'done' && task.completed_at_label && (
                                                    <span className="text-emerald-700 font-medium">
                                                        {task.end_date_label ? ' • ' : ''}
                                                        Selesai: {task.completed_at_label}
                                                    </span>
                                                )}
                                            </p>
                                        )}
                                    </div>

                                    <div className="flex items-center gap-2 shrink-0">
                                        <button
                                            type="button"
                                            onClick={() => handleStatusChange(task, 'todo')}
                                            className={`px-3 py-1.5 rounded-[6px] text-[12px] font-medium transition cursor-pointer border ${
                                                task.status === 'todo'
                                                    ? 'bg-primary text-white border-primary'
                                                    : 'bg-surface border-border text-text-muted hover:bg-page hover:text-text-main'
                                            }`}
                                        >
                                            To Do
                                        </button>
                                        <button
                                            type="button"
                                            onClick={() => handleStatusChange(task, 'in_progress')}
                                            className={`px-3 py-1.5 rounded-[6px] text-[12px] font-medium transition cursor-pointer border ${
                                                task.status === 'in_progress'
                                                    ? 'bg-primary text-white border-primary'
                                                    : 'bg-surface border-border text-text-muted hover:bg-page hover:text-text-main'
                                            }`}
                                        >
                                            In Progress
                                        </button>
                                        <button
                                            type="button"
                                            onClick={() => handleStatusChange(task, 'done')}
                                            className={`px-3 py-1.5 rounded-[6px] text-[12px] font-medium transition cursor-pointer border ${
                                                task.status === 'done'
                                                    ? 'bg-success text-white border-success'
                                                    : 'bg-surface border-border text-text-muted hover:bg-page hover:text-text-main'
                                            }`}
                                        >
                                            ✓ Done
                                        </button>
                                    </div>
                                </div>
                            ))
                        )}
                    </div>
                </div>
            </div>

            {proofTask && <QuickProofModal task={proofTask} onClose={() => setProofTask(null)} />}
        </AppLayout>
    );
}
