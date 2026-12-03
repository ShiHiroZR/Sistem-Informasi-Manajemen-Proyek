import React, { useState } from 'react';
import { Head, router } from '@inertiajs/react';
import AppLayout from '../../Layouts/AppLayout';
import Pagination from '../../Components/Pagination';

export default function AuditLogsIndex({ logs, filters = {} }) {
    const [search, setSearch] = useState(filters.search || '');
    const items = logs?.data || [];

    const handleSearch = (e) => {
        e.preventDefault();
        router.get('/audit-logs', search ? { search } : {}, { preserveState: true });
    };

    return (
        <AppLayout pageTitle="Audit Log Sistem">
            <Head title="Audit Log Sistem" />

            <div className="space-y-6">
                <div className="genesis-card p-6 flex flex-col md:flex-row md:items-center justify-between gap-4">
                    <div>
                        <h2 className="font-display text-base font-bold text-text-main">Rekam Jejak &amp; Audit Log Sistem</h2>
                        <p className="text-[13px] text-text-muted mt-0.5">
                            Mencatat riwayat login, pengajuan dokumen, perubahan jadwal/dana, dan persetujuan.
                        </p>
                    </div>

                    <form onSubmit={handleSearch} className="flex items-center gap-2">
                        <input
                            type="text"
                            value={search}
                            onChange={(e) => setSearch(e.target.value)}
                            placeholder="Cari aksi log..."
                            className="px-3 py-1.5 rounded-[6px] border border-border text-[13px] bg-surface"
                        />
                        <button
                            type="submit"
                            className="genesis-btn-primary px-4 py-1.5 text-[13px] cursor-pointer"
                        >
                            Cari
                        </button>
                    </form>
                </div>

                <div className="genesis-card">
                    <div className="overflow-x-auto">
                        <table className="w-full text-left text-[13px]">
                            <thead className="bg-page border-b border-border text-text-muted uppercase font-medium text-[11px] tracking-wider">
                                <tr>
                                    <th className="px-4 py-3">Waktu</th>
                                    <th className="px-4 py-3">Pengguna</th>
                                    <th className="px-4 py-3">Aksi / Aktivitas</th>
                                    <th className="px-4 py-3">Model Terkait</th>
                                    <th className="px-4 py-3">IP Address</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-border">
                                {items.length === 0 ? (
                                    <tr>
                                        <td colSpan={5} className="p-8 text-center text-text-muted">
                                            Tidak ada log aktivitas.
                                        </td>
                                    </tr>
                                ) : (
                                    items.map((log) => (
                                        <tr key={log.id} className="hover:bg-page transition">
                                            <td className="px-4 py-3 text-neutral font-mono text-[12px] whitespace-nowrap">{log.created_at_label}</td>
                                            <td className="px-4 py-3 font-medium text-text-main">{log.user_name}</td>
                                            <td className="px-4 py-3 text-text-main leading-relaxed">{log.action}</td>
                                            <td className="px-4 py-3 font-mono text-[11px] text-text-muted">{log.model_label}</td>
                                            <td className="px-4 py-3 text-neutral font-mono text-[11px]">{log.ip_address}</td>
                                        </tr>
                                    ))
                                )}
                            </tbody>
                        </table>
                    </div>
                    <div className="p-4 border-t border-border">
                        <Pagination links={logs?.links} />
                    </div>
                </div>
            </div>
        </AppLayout>
    );
}
