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
            className="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4"
            onClick={(e) => {
                if (e.target === e.currentTarget) onClose();
            }}
        >
            <div className="bg-surface rounded-2xl max-w-md w-full border border-slate-200 shadow-2xl overflow-hidden">
                <div className="bg-primary text-white p-4 flex items-center justify-between">
                    <div>
                        <span className="text-[10px] font-bold uppercase tracking-wider text-blue-200">Lampirkan Bukti Selesai</span>
                        <h4 className="text-sm font-extrabold mt-0.5">{task.title}</h4>
                    </div>
                    <button
                        type="button"
                        onClick={onClose}
                        className="w-8 h-8 rounded-full bg-white/10 hover:bg-white/20 flex items-center justify-center cursor-pointer"
                    >
                        <X className="w-4 h-4" />
                    </button>
                </div>

                <form onSubmit={submit} className="p-5 space-y-3 text-xs">
                    <div className="p-3 rounded-lg bg-amber-50 border border-amber-200 text-amber-900 flex items-start gap-2">
                        <AlertTriangle className="w-4 h-4 text-amber-600 shrink-0 mt-0.5" />
                        <p className="text-[11px] leading-relaxed">
                            Unggah file bukti pengerjaan (screenshot/dokumen) sebelum menandai task selesai (100%).
                        </p>
                    </div>

                    {(localError || Object.keys(errors).length > 0) && (
                        <div className="p-2.5 rounded-lg bg-rose-50 border border-rose-200 text-rose-800 text-[11px] font-semibold">
                            {localError || Object.values(errors).join(', ')}
                        </div>
                    )}

                    <div>
                        <label className="block font-semibold text-text-main mb-1">
                            File Bukti Pengerjaan <span className="text-rose-500">*</span>
                        </label>
                        <input
                            type="file"
                            required
                            accept="image/*,.pdf,.doc,.docx,.zip,.rar"
                            onChange={(e) => {
                                setData('attachment', e.target.files?.[0] || null);
                                setLocalError('');
                            }}
                            className="w-full text-xs text-slate-600 file:mr-3 file:py-1.5 file:px-3 file:rounded-md file:border-0 file:text-xs file:font-bold file:bg-primary file:text-white cursor-pointer border rounded-md bg-white p-1"
                        />
                    </div>

                    <div>
                        <label className="block font-semibold text-text-main mb-1">Catatan Penyelesaian (Opsional)</label>
                        <textarea
                            rows="2"
                            value={data.progress_notes}
                            onChange={(e) => setData('progress_notes', e.target.value)}
                            placeholder="Ringkasan hasil pekerjaan..."
                            className="w-full px-3 py-1.5 rounded-md border text-xs outline-none focus:border-accent"
                        />
                    </div>

                    <div className="flex justify-end gap-2 pt-2 border-t border-slate-100">
                        <button
                            type="button"
                            onClick={onClose}
                            className="px-3.5 py-1.5 rounded-md border text-xs font-bold text-slate-600 hover:bg-slate-50 cursor-pointer"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            disabled={processing}
                            className="px-4 py-1.5 rounded-md bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs cursor-pointer"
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
                <div className="bg-primary p-6 rounded-xl text-white shadow-xs flex flex-col md:flex-row md:items-center justify-between gap-4">
                    <div>
                        <h2 className="text-xl font-black tracking-wide">Halo, {user?.name} (Anggota Tim)</h2>
                        <p className="text-xs text-blue-100/90 mt-1 max-w-2xl leading-relaxed">
                            Kelola status kontrak kerja tim, pantau tenggat pekerjaan, dan perbarui kemajuan tugas mandiri secara langsung pada
                            sistem.
                        </p>
                    </div>
                    <div className="flex items-center gap-3 shrink-0">
                        <Link
                            href="/projects?status=open_bidding"
                            className="px-4 py-2.5 rounded-md bg-accent hover:bg-accent-hover text-white font-bold text-xs shadow-sm transition flex items-center gap-1.5"
                        >
                            <span>Lihat Proyek Bidding &rarr;</span>
                        </Link>
                    </div>
                </div>

                {pendingInvites.length > 0 && (
                    <div className="bg-orange-50/70 border border-brand-orange/40 rounded-xl p-6 shadow-xs">
                        <div className="flex items-center gap-2 mb-2">
                            <span className="w-2.5 h-2.5 rounded-full bg-brand-orange animate-pulse" />
                            <h3 className="font-black text-brand-orange text-base">
                                Undangan Proyek &amp; Kontrak Kerja Menunggu Konfirmasi! ({pendingInvites.length})
                            </h3>
                        </div>
                        <p className="text-xs text-slate-700 mb-4">
                            Anda telah diundang untuk bergabung ke dalam tim pengerjaan proyek. Silakan tinjau berkas kontrak kerja dan konfirmasi
                            keikutsertaan Anda:
                        </p>

                        <div className="space-y-3">
                            {pendingInvites.map((inv) => (
                                <div
                                    key={inv.id}
                                    className="bg-surface p-4 rounded-lg border border-brand-orange/30 shadow-xs flex flex-col sm:flex-row sm:items-center justify-between gap-4"
                                >
                                    <div>
                                        <span className="px-2 py-0.5 text-[11px] font-bold bg-primary/10 text-primary rounded-md">
                                            Peran: {inv.role_in_project}
                                        </span>
                                        <h4 className="text-sm font-extrabold text-logo-blue mt-1">{inv.project_title}</h4>
                                        <p className="text-xs text-slate-500">
                                            PM: <strong className="text-text-main">{inv.pm_name}</strong> &bull; PO:{' '}
                                            <strong className="text-text-main">{inv.po_name}</strong>
                                        </p>
                                    </div>
                                    <div className="flex items-center gap-2 shrink-0">
                                        {inv.contract_url && (
                                            <a
                                                href={inv.contract_url}
                                                target="_blank"
                                                rel="noreferrer"
                                                className="px-3 py-1.5 rounded-md bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs transition"
                                            >
                                                Unduh Kontrak
                                            </a>
                                        )}
                                        <Link
                                            href={`/team-invites/${inv.id}`}
                                            className="px-4 py-1.5 rounded-md bg-accent hover:bg-accent-hover text-white font-bold text-xs shadow-xs transition flex items-center gap-1"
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
                            <h3 className="font-extrabold text-logo-blue text-sm uppercase tracking-wider">
                                Proyek Aktif yang Sedang Anda Kerjakan
                            </h3>
                            <p className="text-xs text-slate-500">Akses langsung ke tahapan pengerjaan proyek dan papan kanban tim</p>
                        </div>

                        <div className="grid grid-cols-1 md:grid-cols-2 gap-5">
                            {activeMemberships.map((m) => (
                                <div
                                    key={m.id}
                                    className="bg-surface rounded-xl border border-slate-200/80 p-5 shadow-xs flex flex-col justify-between gap-4"
                                >
                                    <div className="space-y-2">
                                        <div className="flex items-center justify-between gap-2">
                                            <span
                                                className={`px-2.5 py-0.5 text-xs font-bold rounded-md border ${m.project.status_badge?.class}`}
                                            >
                                                {m.project.status_badge?.text}
                                            </span>
                                            <span className="px-2 py-0.5 text-[11px] font-bold bg-primary/10 text-primary rounded-md">
                                                Peran: {m.role_in_project}
                                            </span>
                                        </div>

                                        <h4 className="text-base font-extrabold text-logo-blue leading-snug">
                                            <Link href={`/projects/${m.project.id}`} className="hover:text-accent transition">
                                                {m.project.title}
                                            </Link>
                                        </h4>
                                        <p className="text-xs text-slate-500">
                                            PM: <strong className="text-text-main">{m.project.pm_name}</strong> &bull; PO:{' '}
                                            <strong className="text-text-main">{m.project.po_name}</strong>
                                        </p>
                                        <ProgressBar value={m.project.overall_progress} label="Progres Capaian Proyek" className="pt-1" />
                                    </div>

                                    {m.project.smart_action && (
                                        <div className="pt-3 border-t border-slate-100 space-y-1">
                                            <Link
                                                href={m.project.smart_action.url}
                                                className={`w-full py-2.5 px-4 text-center rounded-lg font-bold text-xs active:scale-[0.98] transition flex items-center justify-center gap-2 ${m.project.smart_action.class}`}
                                            >
                                                <span>{m.project.smart_action.label}</span>
                                                <span>&rarr;</span>
                                            </Link>
                                            {m.project.smart_action.hint && (
                                                <p className="text-[10px] text-slate-400 text-center">{m.project.smart_action.hint}</p>
                                            )}
                                        </div>
                                    )}
                                </div>
                            ))}
                        </div>
                    </div>
                )}

                <div className="grid grid-cols-1 md:grid-cols-3 gap-5">
                    <div className="bg-surface p-5 rounded-xl border border-slate-200/80 shadow-xs">
                        <p className="text-xs font-bold text-slate-400 uppercase tracking-wider">To Do (Belum Mulai)</p>
                        <h3 className="text-2xl font-black text-text-main mt-1">{todoCount}</h3>
                    </div>
                    <div className="bg-surface p-5 rounded-xl border border-slate-200/80 shadow-xs">
                        <p className="text-xs font-bold text-accent uppercase tracking-wider">In Progress (Berjalan)</p>
                        <h3 className="text-2xl font-black text-accent mt-1">{inProgressCount}</h3>
                    </div>
                    <div className="bg-surface p-5 rounded-xl border border-slate-200/80 shadow-xs">
                        <p className="text-xs font-bold text-emerald-700 uppercase tracking-wider">Done (Selesai)</p>
                        <h3 className="text-2xl font-black text-emerald-800 mt-1">{doneCount}</h3>
                    </div>
                </div>

                <div className="bg-surface rounded-xl border border-slate-200/80 shadow-xs overflow-hidden">
                    <div className="p-5 border-b border-slate-100 flex items-center justify-between">
                        <div>
                            <h3 className="font-extrabold text-logo-blue text-sm uppercase tracking-wider">Daftar Pekerjaan / Task Anda</h3>
                            <p className="text-xs text-slate-500">
                                Ubah status pekerjaan; progres capaian milestone &amp; proyek otomatis terhitung
                            </p>
                        </div>
                    </div>

                    <div className="divide-y divide-slate-100">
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
                                    className="p-4 hover:bg-slate-50 transition flex flex-col md:flex-row md:items-center justify-between gap-4"
                                >
                                    <div className="space-y-1">
                                        <div className="flex flex-wrap items-center gap-2">
                                            <span
                                                className={`px-2 py-0.5 text-[10px] font-bold rounded-md uppercase ${
                                                    task.status === 'done'
                                                        ? 'bg-emerald-100 text-emerald-800'
                                                        : task.status === 'in_progress'
                                                        ? 'bg-blue-100 text-accent'
                                                        : 'bg-slate-100 text-slate-700'
                                                }`}
                                            >
                                                {task.status.replace('_', ' ')}
                                            </span>
                                            <Link href={`/projects/${task.project_id}/schedules`} className="text-xs font-bold text-accent hover:underline">
                                                {task.project_title}
                                            </Link>
                                            <span className="text-xs text-slate-400">&bull; {task.milestone_title}</span>
                                            {task.has_attachment && (
                                                <span className="px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-800 text-[10px] font-bold inline-flex items-center gap-1">
                                                    <Paperclip className="w-3 h-3" />
                                                    <span>Bukti</span>
                                                </span>
                                            )}
                                        </div>
                                        <h4 className="text-sm font-extrabold text-text-main">{task.title}</h4>
                                        {task.description && <p className="text-xs text-slate-500">{task.description}</p>}
                                        {(task.end_date_label || (task.status === 'done' && task.completed_at_label)) && (
                                            <p className="text-[11px] text-slate-400">
                                                {task.end_date_label && (
                                                    <span className={task.is_overdue ? 'text-rose-600 font-bold' : ''}>
                                                        Tenggat: {task.end_date_label} {task.is_overdue && '(Terlambat!)'}
                                                    </span>
                                                )}
                                                {task.status === 'done' && task.completed_at_label && (
                                                    <span className="text-emerald-700 font-semibold">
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
                                            className={`px-3 py-1.5 rounded-md text-xs font-bold transition cursor-pointer ${
                                                task.status === 'todo'
                                                    ? 'bg-primary text-white shadow-xs'
                                                    : 'bg-page text-slate-600 hover:bg-slate-200'
                                            }`}
                                        >
                                            To Do
                                        </button>
                                        <button
                                            type="button"
                                            onClick={() => handleStatusChange(task, 'in_progress')}
                                            className={`px-3 py-1.5 rounded-md text-xs font-bold transition cursor-pointer ${
                                                task.status === 'in_progress'
                                                    ? 'bg-accent text-white shadow-xs'
                                                    : 'bg-page text-slate-600 hover:bg-slate-200'
                                            }`}
                                        >
                                            In Progress
                                        </button>
                                        <button
                                            type="button"
                                            onClick={() => handleStatusChange(task, 'done')}
                                            className={`px-3 py-1.5 rounded-md text-xs font-bold transition cursor-pointer ${
                                                task.status === 'done'
                                                    ? 'bg-emerald-600 text-white shadow-xs'
                                                    : 'bg-page text-slate-600 hover:bg-slate-200'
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
