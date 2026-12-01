import React from 'react';
import { Head, Link, router } from '@inertiajs/react';
import { Bell, Trash2 } from 'lucide-react';
import AppLayout from '../../Layouts/AppLayout';
import Pagination from '../../Components/Pagination';

export default function NotificationsIndex({ notifications }) {
    const items = notifications?.data || [];
    const total = notifications?.total ?? items.length;

    const markAllAsRead = () => {
        router.post('/notifications/read-all', {}, { preserveScroll: true });
    };

    const clearAll = () => {
        if (!window.confirm('Apakah Anda yakin ingin membersihkan/menghapus semua notifikasi?')) return;
        router.delete('/notifications/clear-all', { preserveScroll: true });
    };

    const markAsRead = (notif) => {
        router.post(`/notifications/${notif.id}/read`, {}, { preserveScroll: true });
    };

    const destroyNotif = (notif) => {
        if (!window.confirm('Hapus notifikasi ini?')) return;
        router.delete(`/notifications/${notif.id}`, { preserveScroll: true });
    };

    return (
        <AppLayout pageTitle="Inbox Notifikasi">
            <Head title="Inbox Notifikasi" />

            <div className="max-w-3xl mx-auto space-y-6">
                <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-4 bg-surface p-6 rounded-xl border border-slate-200/80 shadow-xs">
                    <div>
                        <h2 className="text-base font-extrabold text-logo-blue">Pemberitahuan Sistem (In-app Notifications)</h2>
                        <p className="text-xs text-slate-500 mt-0.5">
                            Notifikasi terkait tender, pengajuan dokumen, perubahan jadwal, dan tugas Anda.
                        </p>
                    </div>

                    {total > 0 && (
                        <div className="flex items-center gap-2 shrink-0">
                            <button
                                type="button"
                                onClick={markAllAsRead}
                                className="px-3 py-1.5 rounded-md border border-slate-300 hover:bg-slate-50 text-slate-700 font-bold text-xs transition cursor-pointer"
                            >
                                Tandai Semua Dibaca
                            </button>
                            <button
                                type="button"
                                onClick={clearAll}
                                className="px-3 py-1.5 rounded-md bg-rose-50 border border-rose-200 hover:bg-rose-100 text-rose-700 font-bold text-xs transition flex items-center gap-1.5 cursor-pointer"
                            >
                                <Trash2 className="w-3.5 h-3.5" />
                                <span>Bersihkan Semua</span>
                            </button>
                        </div>
                    )}
                </div>

                <div className="bg-surface rounded-xl border border-slate-200/80 shadow-xs overflow-hidden divide-y divide-slate-100">
                    {items.length === 0 ? (
                        <div className="p-12 text-center">
                            <div className="w-12 h-12 rounded-xl bg-slate-100 text-slate-400 flex items-center justify-center mx-auto mb-3">
                                <Bell className="w-6 h-6" />
                            </div>
                            <h3 className="text-sm font-extrabold text-logo-blue">Inbox notifikasi kosong</h3>
                            <p className="text-xs text-slate-500 mt-1">
                                Belum ada pemberitahuan sistem terkait tender, dokumen, atau task Anda.
                            </p>
                        </div>
                    ) : (
                        items.map((notif) => (
                            <div
                                key={notif.id}
                                className={`p-4 hover:bg-slate-50 transition flex items-start justify-between gap-4 ${
                                    !notif.is_read ? 'bg-blue-50/20' : ''
                                }`}
                            >
                                <div className="space-y-1 flex-1">
                                    <div className="flex items-center gap-2">
                                        {!notif.is_read && <span className="w-2 h-2 rounded-full bg-brand-orange shrink-0" />}
                                        <h4 className="text-xs font-bold text-text-main">{notif.title}</h4>
                                        <span className="text-[10px] text-slate-400 shrink-0">&bull; {notif.created_at_human}</span>
                                    </div>
                                    <p className="text-xs text-slate-600 pl-4 leading-relaxed">{notif.message}</p>
                                </div>

                                <div className="shrink-0 flex items-center gap-2">
                                    {notif.link && (
                                        <Link
                                            href={notif.link}
                                            className="px-3 py-1 rounded-md border border-accent text-accent hover:bg-accent hover:text-white font-bold text-xs transition flex items-center gap-1"
                                        >
                                            <span>Buka</span>
                                            <span>&rarr;</span>
                                        </Link>
                                    )}
                                    {!notif.is_read && (
                                        <button
                                            type="button"
                                            onClick={() => markAsRead(notif)}
                                            className="px-2 py-1 text-[11px] text-slate-500 hover:text-slate-800 font-medium rounded hover:bg-slate-100 transition cursor-pointer"
                                        >
                                            Tandai dibaca
                                        </button>
                                    )}
                                    <button
                                        type="button"
                                        onClick={() => destroyNotif(notif)}
                                        className="p-1 rounded text-slate-400 hover:text-rose-600 hover:bg-rose-50 transition cursor-pointer"
                                        title="Hapus notifikasi"
                                    >
                                        <Trash2 className="w-4 h-4" />
                                    </button>
                                </div>
                            </div>
                        ))
                    )}
                </div>

                <Pagination links={notifications?.links} />
            </div>
        </AppLayout>
    );
}
