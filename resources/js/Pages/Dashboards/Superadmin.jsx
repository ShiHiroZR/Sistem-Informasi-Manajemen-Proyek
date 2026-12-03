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
                    <div className="genesis-card p-5">
                        <p className="text-[11px] font-medium text-text-muted uppercase tracking-wider">Total Proyek</p>
                        <h3 className="font-display text-2xl font-bold text-text-main mt-1">{totalProjects}</h3>
                        <p className="text-[12px] text-text-muted mt-3 flex items-center gap-1">
                            <span className="text-emerald-700 font-medium">{activeProjects} Aktif</span> &bull; {completedProjects} Selesai
                        </p>
                    </div>

                    <div className="genesis-card p-5">
                        <p className="text-[11px] font-medium text-text-muted uppercase tracking-wider">Total Pengguna</p>
                        <h3 className="font-display text-2xl font-bold text-text-main mt-1">{totalUsers}</h3>
                        <p className="text-[12px] text-text-muted mt-3">
                            PO: {usersByRole.po ?? 0} | PM: {usersByRole.pm ?? 0} | Tim: {usersByRole.tim ?? 0} | User:{' '}
                            {usersByRole.user ?? 0}
                        </p>
                    </div>

                    <div className="genesis-card p-5">
                        <p className="text-[11px] font-medium text-text-muted uppercase tracking-wider">Template Dokumen</p>
                        <h3 className="font-display text-2xl font-bold text-text-main mt-1">{templatesCount}</h3>
                        <p className="text-[12px] text-text-muted mt-3">Proposal, Charter, Kontrak, BAST</p>
                    </div>

                    <div className="genesis-card p-5">
                        <p className="text-[11px] font-medium text-text-muted uppercase tracking-wider">Status Server</p>
                        <h3 className="font-display text-base font-bold text-emerald-700 mt-1">Normal &amp; Stabil</h3>
                        <p className="text-[12px] text-text-muted mt-3">Laravel + React/Inertia &bull; DISVA</p>
                    </div>
                </div>

                <div className="grid grid-cols-1 lg:grid-cols-3 gap-6">
                    <div className="lg:col-span-2 genesis-card">
                        <div className="p-5 border-b border-border flex items-center justify-between">
                            <div>
                                <h3 className="font-display font-bold text-text-main text-sm uppercase tracking-wider">Daftar Proyek Terkini</h3>
                                <p className="text-[12px] text-text-muted mt-0.5">Seluruh portofolio proyek di lingkungan TEFA</p>
                            </div>
                            <Link href="/projects" className="text-[13px] font-medium text-primary hover:underline flex items-center gap-1">
                                <span>Lihat Semua</span>
                                <span>&rarr;</span>
                            </Link>
                        </div>
                        <div className="divide-y divide-border">
                            {recentProjects.length === 0 ? (
                                <EmptyState
                                    icon="folder"
                                    title="Belum ada proyek terdaftar"
                                    description="Proyek yang dibuat oleh Project Owner akan tampil di sini."
                                />
                            ) : (
                                recentProjects.map((proj) => (
                                    <div key={proj.id} className="p-4 hover:bg-page transition flex items-center justify-between gap-4">
                                        <div className="min-w-0">
                                            <Link
                                                href={`/projects/${proj.id}`}
                                                className="font-display text-sm font-bold text-text-main hover:text-primary truncate block transition"
                                            >
                                                {proj.title}
                                            </Link>
                                            <div className="flex flex-wrap items-center gap-2.5 text-[12px] text-text-muted mt-1">
                                                <span>
                                                    PO: <strong className="text-text-main font-medium">{proj.po_name}</strong>
                                                </span>
                                                <span>&bull;</span>
                                                <span>
                                                    PM: <strong className="text-text-main font-medium">{proj.pm_name}</strong>
                                                </span>
                                                <span>&bull;</span>
                                                <span className="font-medium text-emerald-700">{formatRupiah(proj.budget)}</span>
                                            </div>
                                        </div>
                                        <span className={`shrink-0 px-2.5 py-0.5 text-[11px] rounded-full border ${proj.status_badge?.class}`}>
                                            {proj.status_badge?.text}
                                        </span>
                                    </div>
                                ))
                            )}
                        </div>
                    </div>

                    <div className="genesis-card">
                        <div className="p-5 border-b border-border flex items-center justify-between">
                            <div>
                                <h3 className="font-display font-bold text-text-main text-sm uppercase tracking-wider">Audit Log Sistem</h3>
                                <p className="text-[12px] text-text-muted mt-0.5">Catatan aktivitas penting terbaru</p>
                            </div>
                            <Link href="/audit-logs" className="text-[13px] font-medium text-primary hover:underline flex items-center gap-1">
                                <span>Detail</span>
                                <span>&rarr;</span>
                            </Link>
                        </div>
                        <div className="divide-y divide-border max-h-[380px] overflow-y-auto">
                            {recentAuditLogs.length === 0 ? (
                                <EmptyState
                                    icon="document"
                                    title="Belum ada catatan aktivitas"
                                    description="Aktivitas penting pengguna akan tercatat secara otomatis."
                                />
                            ) : (
                                recentAuditLogs.map((log) => (
                                    <div key={log.id} className="p-3.5 text-xs hover:bg-page transition">
                                        <p className="font-medium text-text-main">{log.action}</p>
                                        <div className="flex items-center justify-between text-[11px] text-neutral mt-1">
                                            <span>{log.user_name}</span>
                                            <span className="font-mono">{log.created_at_human}</span>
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
