import React from 'react';
import { Head, Link } from '@inertiajs/react';
import AppLayout from '../../Layouts/AppLayout';
import { EmptyState, formatRupiah } from '../../Components/DashboardUI';

export default function SuperadminDashboard({
    totalProjects = 0,
    activeProjects = 0,
    completedProjects = 0,
    totalUsers = 0,
    usersByRole = {},
    recentProjects = [],
    recentAuditLogs = [],
    templatesCount = 0,
}) {
    return (
        <AppLayout pageTitle="Dashboard Super Admin">
            <Head title="Dashboard Super Admin" />

            <div className="space-y-8">
                <div className="grid grid-cols-1 md:grid-cols-4 gap-5">
                    <div className="bg-surface p-5 rounded-xl border border-slate-200/80 shadow-xs">
                        <p className="text-xs font-bold text-slate-400 uppercase tracking-wider">Total Proyek</p>
                        <h3 className="text-2xl font-black text-logo-blue mt-1">{totalProjects}</h3>
                        <p className="text-xs text-slate-500 mt-3 flex items-center gap-1">
                            <span className="text-emerald-700 font-bold">{activeProjects} Aktif</span> &bull; {completedProjects} Selesai
                        </p>
                    </div>

                    <div className="bg-surface p-5 rounded-xl border border-slate-200/80 shadow-xs">
                        <p className="text-xs font-bold text-slate-400 uppercase tracking-wider">Total Pengguna</p>
                        <h3 className="text-2xl font-black text-logo-blue mt-1">{totalUsers}</h3>
                        <p className="text-[11px] text-slate-500 mt-3">
                            PO: {usersByRole.po ?? 0} | PM: {usersByRole.pm ?? 0} | Tim: {usersByRole.tim ?? 0} | User:{' '}
                            {usersByRole.user ?? 0}
                        </p>
                    </div>

                    <div className="bg-surface p-5 rounded-xl border border-slate-200/80 shadow-xs">
                        <p className="text-xs font-bold text-slate-400 uppercase tracking-wider">Template Dokumen</p>
                        <h3 className="text-2xl font-black text-logo-blue mt-1">{templatesCount}</h3>
                        <p className="text-[11px] text-slate-500 mt-3">Proposal, Charter, Kontrak, BAST</p>
                    </div>

                    <div className="bg-surface p-5 rounded-xl border border-slate-200/80 shadow-xs">
                        <p className="text-xs font-bold text-slate-400 uppercase tracking-wider">Status Server</p>
                        <h3 className="text-base font-black text-emerald-700 mt-1">Normal &amp; Stabil</h3>
                        <p className="text-[11px] text-slate-500 mt-3">Laravel + React/Inertia • DISVA Theme</p>
                    </div>
                </div>

                <div className="grid grid-cols-1 lg:grid-cols-3 gap-6">
                    <div className="lg:col-span-2 bg-surface rounded-xl border border-slate-200/80 shadow-xs overflow-hidden">
                        <div className="p-5 border-b border-slate-100 flex items-center justify-between">
                            <div>
                                <h3 className="font-extrabold text-logo-blue text-sm uppercase tracking-wider">Daftar Proyek Terkini</h3>
                                <p className="text-xs text-slate-500">Seluruh portofolio proyek di lingkungan TEFA</p>
                            </div>
                            <Link href="/projects" className="text-xs font-bold text-accent hover:underline flex items-center gap-1">
                                <span>Lihat Semua</span>
                                <span>&rarr;</span>
                            </Link>
                        </div>
                        <div className="divide-y divide-slate-100">
                            {recentProjects.length === 0 ? (
                                <EmptyState
                                    icon="folder"
                                    title="Belum ada proyek terdaftar"
                                    description="Proyek yang dibuat oleh Project Owner akan tampil di sini."
                                />
                            ) : (
                                recentProjects.map((proj) => (
                                    <div key={proj.id} className="p-4 hover:bg-slate-50/80 transition flex items-center justify-between gap-4">
                                        <div className="min-w-0">
                                            <Link
                                                href={`/projects/${proj.id}`}
                                                className="text-sm font-extrabold text-text-main hover:text-accent truncate block"
                                            >
                                                {proj.title}
                                            </Link>
                                            <div className="flex items-center gap-3 text-xs text-slate-500 mt-1">
                                                <span>
                                                    PO: <strong className="text-text-main">{proj.po_name}</strong>
                                                </span>
                                                <span>&bull;</span>
                                                <span>
                                                    PM: <strong className="text-text-main">{proj.pm_name}</strong>
                                                </span>
                                                <span>&bull;</span>
                                                <span className="font-bold text-emerald-700">{formatRupiah(proj.budget)}</span>
                                            </div>
                                        </div>
                                        <span className={`shrink-0 px-2.5 py-1 text-xs font-bold rounded-md border ${proj.status_badge?.class}`}>
                                            {proj.status_badge?.text}
                                        </span>
                                    </div>
                                ))
                            )}
                        </div>
                    </div>

                    <div className="bg-surface rounded-xl border border-slate-200/80 shadow-xs overflow-hidden">
                        <div className="p-5 border-b border-slate-100 flex items-center justify-between">
                            <div>
                                <h3 className="font-extrabold text-logo-blue text-sm uppercase tracking-wider">Audit Log Sistem</h3>
                                <p className="text-xs text-slate-500">Catatan aktivitas penting terbaru</p>
                            </div>
                            <Link href="/audit-logs" className="text-xs font-bold text-accent hover:underline flex items-center gap-1">
                                <span>Detail</span>
                                <span>&rarr;</span>
                            </Link>
                        </div>
                        <div className="divide-y divide-slate-100 max-h-[380px] overflow-y-auto">
                            {recentAuditLogs.length === 0 ? (
                                <EmptyState
                                    icon="document"
                                    title="Belum ada catatan aktivitas"
                                    description="Aktivitas penting pengguna akan tercatat secara otomatis."
                                />
                            ) : (
                                recentAuditLogs.map((log) => (
                                    <div key={log.id} className="p-3.5 text-xs">
                                        <p className="font-semibold text-text-main">{log.action}</p>
                                        <div className="flex items-center justify-between text-[11px] text-slate-400 mt-1">
                                            <span>{log.user_name}</span>
                                            <span>{log.created_at_human}</span>
                                        </div>
                                    </div>
                                ))
                            )}
                        </div>
                    </div>
                </div>
            </div>
        </AppLayout>
    );
}
