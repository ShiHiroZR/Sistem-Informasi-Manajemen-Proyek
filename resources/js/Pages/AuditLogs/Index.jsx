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
                <div className="bg-surface p-6 rounded-xl border border-slate-200/80 shadow-xs flex flex-col md:flex-row md:items-center justify-between gap-4">
                    <div>
                        <h2 className="text-base font-extrabold text-logo-blue">Rekam Jejak &amp; Audit Log Sistem</h2>
                        <p className="text-xs text-slate-500 mt-0.5">
                            Mencatat riwayat login, pengajuan dokumen, perubahan jadwal/dana, dan persetujuan.
                        </p>
                    </div>

                    <form onSubmit={handleSearch} className="flex items-center gap-2">
                        <input
                            type="text"
                            value={search}
                            onChange={(e) => setSearch(e.target.value)}
                            placeholder="Cari aksi log..."
                            className="px-3 py-1.5 rounded-md border text-xs focus:border-accent outline-none"
                        />
                        <button
                            type="submit"
                            className="px-3.5 py-1.5 bg-logo-blue hover:bg-logo-blue-hover text-white rounded-md text-xs font-bold transition cursor-pointer"
                        >
                            Cari
                        </button>
                    </form>
                </div>

                <div className="bg-surface rounded-xl border border-slate-200/80 shadow-xs overflow-hidden">
                    <div className="overflow-x-auto">
                        <table className="w-full text-left text-xs">
                            <thead className="bg-page border-b border-slate-200 text-slate-600 uppercase font-extrabold text-[11px]">
                                <tr>
                                    <th className="p-3.5">Waktu</th>
                                    <th className="p-3.5">Pengguna</th>
                                    <th className="p-3.5">Aksi / Aktivitas</th>
                                    <th className="p-3.5">Model Terkait</th>
                                    <th className="p-3.5">IP Address</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100">
                                {items.length === 0 ? (
                                    <tr>
                                        <td colSpan={5} className="p-8 text-center text-slate-400">
                                            Tidak ada log aktivitas.
                                        </td>
                                    </tr>
                                ) : (
                                    items.map((log) => (
                                        <tr key={log.id} className="hover:bg-slate-50/60 transition">
                                            <td className="p-3.5 text-slate-400 whitespace-nowrap">{log.created_at_label}</td>
                                            <td className="p-3.5 font-bold text-text-main">{log.user_name}</td>
                                            <td className="p-3.5 text-slate-700 leading-relaxed">{log.action}</td>
                                            <td className="p-3.5 font-mono text-[11px] text-slate-500">{log.model_label}</td>
                                            <td className="p-3.5 text-slate-400 font-mono text-[11px]">{log.ip_address}</td>
                                        </tr>
                                    ))
                                )}
                            </tbody>
                        </table>
                    </div>
                    <div className="p-4 border-t border-slate-100">
                        <Pagination links={logs?.links} />
                    </div>
                </div>
            </div>
        </AppLayout>
    );
}
