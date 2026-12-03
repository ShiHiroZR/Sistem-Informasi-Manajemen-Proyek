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
                <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-4 genesis-card p-6">
                    <div>
                        <h2 className="font-display text-base font-bold text-text-main">Pemberitahuan Sistem (In-app Notifications)</h2>
                        <p className="text-[13px] text-text-muted mt-0.5">
                            Notifikasi terkait tender, pengajuan dokumen, perubahan jadwal, dan tugas Anda.
                        </p>
                    </div>

                    {total > 0 && (
                        <div className="flex items-center gap-2 shrink-0">
                            <button
                                type="button"
                                onClick={markAllAsRead}
                                className="px-3 py-1.5 rounded-[6px] border border-border bg-surface hover:bg-page text-text-main font-medium text-[12px] transition cursor-pointer"
                            >
                                Tandai Semua Dibaca
                            </button>
                            <button
                                type="button"
                                onClick={clearAll}
                                className="px-3 py-1.5 rounded-[6px] border border-error/40 hover:bg-rose-50 text-error font-medium text-[12px] transition flex items-center gap-1.5 cursor-pointer"
                            >
                                <Trash2 className="w-3.5 h-3.5" />
                                <span>Bersihkan Semua</span>
                            </button>
                        </div>
                    )}
                </div>

                <div className="genesis-card divide-y divide-border">
                    {items.length === 0 ? (
                        <div className="p-12 text-center">
                            <div className="w-11 h-11 rounded-[8px] bg-page border border-border text-neutral flex items-center justify-center mx-auto mb-3">
                                <Bell className="w-5 h-5" />
                            </div>
                            <h3 className="font-display text-sm font-bold text-text-main">Inbox notifikasi kosong</h3>
                            <p className="text-[13px] text-text-muted mt-1">
                                Belum ada pemberitahuan sistem terkait tender, dokumen, atau task Anda.
                            </p>
                        </div>
                    ) : (
                        items.map((notif) => (
                            <div
                                key={notif.id}
                                className={`p-4 hover:bg-page transition flex items-start justify-between gap-4 ${
                                    !notif.is_read ? 'bg-[#0554F2]/[0.03]' : ''
                                }`}
                            >
                                <div className="space-y-1 flex-1">
                                    <div className="flex items-center gap-2">
                                        {!notif.is_read && <span className="w-2 h-2 rounded-full bg-warning shrink-0" />}
                                        <h4 className="font-display text-[13px] font-bold text-text-main">{notif.title}</h4>
                                        <span className="text-[11px] text-neutral shrink-0">&bull; {notif.created_at_human}</span>
                                    </div>
                                    <p className="text-[13px] text-text-muted pl-4 leading-relaxed">{notif.message}</p>
                                </div>

                                <div className="shrink-0 flex items-center gap-2">
                                    {notif.link && (
                                        <Link
                                            href={notif.link}
                                            className="px-3 py-1.5 rounded-[6px] border border-border bg-surface hover:border-primary text-primary font-medium text-[12px] transition flex items-center gap-1"
                                        >
                                            <span>Buka</span>
                                            <span>&rarr;</span>
                                        </Link>
                                    )}
                                    {!notif.is_read && (
                                        <button
                                            type="button"
                                            onClick={() => markAsRead(notif)}
                                            className="px-2 py-1 text-[11px] text-text-muted hover:text-text-main font-medium rounded-[6px] hover:bg-page transition cursor-pointer"
                                        >
                                            Tandai dibaca
                                        </button>
                                    )}
                                    <button
                                        type="button"
                                        onClick={() => destroyNotif(notif)}
                                        className="p-1.5 rounded-[6px] text-neutral hover:text-error hover:bg-rose-50 transition cursor-pointer"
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
