import React, { useState } from 'react';
import { X, History, ChevronDown } from 'lucide-react';

export default function BaselineHistoryModal({ open, onClose, projectTitle, versions = [] }) {
    const [expandedIds, setExpandedIds] = useState(() => (versions.length > 0 ? { [versions[0].id]: true } : {}));

    if (!open) return null;

    const toggleVersion = (id) => {
        setExpandedIds((prev) => ({ ...prev, [id]: !prev[id] }));
    };

    return (
        <div
            className="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4"
            onClick={(e) => {
                if (e.target === e.currentTarget) onClose();
            }}
        >
            <div className="bg-surface rounded-2xl max-w-3xl w-full border border-slate-200 shadow-2xl overflow-hidden my-8">
                <div className="bg-primary text-white p-5 flex items-center justify-between gap-4">
                    <div className="flex items-center gap-3">
                        <div className="w-10 h-10 rounded-xl bg-white/15 border border-white/20 flex items-center justify-center shrink-0">
                            <History className="w-5 h-5 text-brand-orange" />
                        </div>
                        <div>
                            <span className="text-[10px] font-bold uppercase tracking-wider text-blue-200">
                                Jejak Versi Jadwal Proyek
                            </span>
                            <h3 className="text-base font-extrabold text-white mt-0.5">
                                Riwayat Baseline &amp; Snapshot Jadwal
                            </h3>
                        </div>
                    </div>
                    <button
                        type="button"
                        onClick={onClose}
                        className="w-8 h-8 rounded-full bg-white/10 hover:bg-white/20 text-white flex items-center justify-center transition cursor-pointer"
                    >
                        <X className="w-4 h-4" />
                    </button>
                </div>

                <div className="p-6 max-h-[75vh] overflow-y-auto space-y-4 text-xs">
                    <p className="text-slate-600 leading-relaxed">
                        Setiap kali permohonan perubahan jadwal (CR) diajukan ke PO, sistem menyimpan snapshot jadwal sebelum pengajuan secara otomatis.
                        Saat perubahan disetujui PO, snapshot terbaru ditetapkan sebagai <strong>Baseline Aktif</strong> sementara baseline lama tetap tersimpan di riwayat ini.
                    </p>

                    {versions.length === 0 ? (
                        <div className="p-8 text-center rounded-xl border border-dashed border-slate-200 bg-page text-slate-400">
                            Belum ada riwayat snapshot atau baseline jadwal pada proyek <strong>{projectTitle}</strong>.
                        </div>
                    ) : (
                        versions.map((ver) => {
                            const isOpen = !!expandedIds[ver.id];
                            const snapshot = Array.isArray(ver.snapshot) ? ver.snapshot : [];
                            return (
                                <div
                                    key={ver.id}
                                    className={`rounded-xl border overflow-hidden ${
                                        ver.is_baseline ? 'border-accent/50 bg-blue-50/30 ring-1 ring-accent/20' : 'border-slate-200/80 bg-surface'
                                    }`}
                                >
                                    <div className="p-4 flex flex-col sm:flex-row sm:items-start justify-between gap-3">
                                        <div className="space-y-1.5 min-w-0">
                                            <div className="flex flex-wrap items-center gap-2">
                                                <span className="px-2 py-0.5 rounded bg-slate-800 text-white font-mono text-[10px] font-bold">
                                                    v{ver.version}
                                                </span>
                                                <span className={`px-2 py-0.5 rounded border text-[10px] font-bold ${ver.status_badge?.class || ''}`}>
                                                    {ver.status_badge?.text}
                                                </span>
                                                <h4 className="font-extrabold text-sm text-logo-blue truncate">{ver.label}</h4>
                                            </div>
                                            <p className="text-[11px] text-slate-500">
                                                Disimpan oleh <strong className="text-text-main">{ver.creator_name || 'Sistem'}</strong> &bull;{' '}
                                                {ver.created_at_label} &bull;{' '}
                                                <span className="font-semibold text-slate-600">
                                                    {ver.milestones_count} Milestone, {ver.tasks_count} Task
                                                </span>
                                            </p>
                                            {ver.notes && (
                                                <p className="text-[11px] text-slate-600 bg-page px-3 py-2 rounded-lg border border-slate-200/70">
                                                    {ver.notes}
                                                </p>
                                            )}
                                        </div>

                                        <button
                                            type="button"
                                            onClick={() => toggleVersion(ver.id)}
                                            className="px-3 py-1.5 rounded-md border border-slate-200 bg-white hover:bg-slate-50 text-[11px] font-bold text-slate-700 shrink-0 self-start transition flex items-center gap-1 cursor-pointer"
                                        >
                                            <span>{isOpen ? 'Tutup Rincian' : 'Lihat Rincian'}</span>
                                            <ChevronDown className={`w-3.5 h-3.5 transition-transform ${isOpen ? 'rotate-180' : ''}`} />
                                        </button>
                                    </div>

                                    {isOpen && (
                                        <div className="px-4 pb-4 pt-2 border-t border-slate-200/70 space-y-2.5 bg-white/70">
                                            {snapshot.length === 0 ? (
                                                <p className="text-[11px] text-slate-400 italic py-2">Snapshot ini tidak memiliki data milestone.</p>
                                            ) : (
                                                snapshot.map((bm, idx) => (
                                                    <div key={bm.id ?? idx} className="rounded-lg border border-slate-200/80 bg-white overflow-hidden">
                                                        <div className="px-3 py-2 bg-page flex flex-wrap items-center justify-between gap-2">
                                                            <span className="font-bold text-xs text-text-main">{bm.title || 'Milestone'}</span>
                                                            <span className="text-[11px] font-mono text-slate-600">
                                                                {bm.start_date || '-'} s/d {bm.end_date || '-'}
                                                            </span>
                                                        </div>
                                                        {Array.isArray(bm.tasks) && bm.tasks.length > 0 && (
                                                            <div className="divide-y divide-slate-100">
                                                                {bm.tasks.map((bt, tIdx) => (
                                                                    <div key={bt.id ?? tIdx} className="px-3 py-1.5 flex flex-wrap items-center justify-between gap-2 text-[11px] text-slate-600">
                                                                        <span>&bull; {bt.title || 'Task'}</span>
                                                                        <span className="font-mono text-[10px] text-slate-500">
                                                                            {bt.start_date || '-'} s/d {bt.end_date || '-'}
                                                                        </span>
                                                                    </div>
                                                                ))}
                                                            </div>
                                                        )}
                                                    </div>
                                                ))
                                            )}
                                        </div>
                                    )}
                                </div>
                            );
                        })
                    )}
                </div>

                <div className="px-6 py-3 bg-page border-t border-slate-200 flex justify-end">
                    <button
                        type="button"
                        onClick={onClose}
                        className="px-4 py-1.5 rounded-lg border border-slate-300 text-xs font-bold text-slate-700 hover:bg-slate-100 transition cursor-pointer"
                    >
                        Tutup
                    </button>
                </div>
            </div>
        </div>
    );
}
