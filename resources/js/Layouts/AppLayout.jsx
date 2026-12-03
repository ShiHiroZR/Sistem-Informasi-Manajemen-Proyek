import React, { useState } from 'react';
import { Link, usePage } from '@inertiajs/react';
import {
    LayoutDashboard,
    FolderKanban,
    FileText,
    Bell,
    Users,
    ClipboardList,
    LogOut,
    Menu,
    X,
    CheckCircle2,
    AlertCircle,
    AlertTriangle,
    Info,
} from 'lucide-react';

export default function AppLayout({ pageTitle = 'Dashboard', children }) {
    const { auth, unreadNotificationsCount = 0, flash = {}, csrf_token } = usePage().props;
    const user = auth?.user;
    const [sidebarOpen, setSidebarOpen] = useState(false);

    const currentPath = typeof window !== 'undefined' ? window.location.pathname : '';

    const navLinkClass = (active) =>
        `flex items-center gap-3 px-3 py-2 rounded-[6px] text-[14px] font-medium transition ${
            active
                ? 'bg-primary text-white'
                : 'text-white/80 hover:bg-white/10 hover:text-white'
        }`;

    return (
        <div className="bg-page text-text-main font-sans antialiased min-h-screen flex w-full">
            {sidebarOpen && (
                <div
                    className="fixed inset-0 z-30 bg-black/40 backdrop-blur-[1px] lg:hidden"
                    onClick={() => setSidebarOpen(false)}
                />
            )}

            {/* SIDEBAR NAVIGASI (DISVA BRAND NAVY) */}
            <aside
                className={`fixed lg:sticky lg:top-0 inset-y-0 left-0 z-40 w-64 h-screen bg-logo-navy text-white flex flex-col shrink-0 border-r border-white/10 select-none transition-transform duration-200 ease-in-out lg:translate-x-0 ${
                    sidebarOpen ? 'translate-x-0 shadow-lg lg:shadow-none' : '-translate-x-full'
                }`}
            >
                <div className="h-14 shrink-0 flex items-center justify-between px-5 border-b border-white/10">
                    <a href="/" className="flex items-center gap-3 hover:opacity-90 transition" title="Ke Landing Page">
                        <div className="w-8 h-8 rounded-[6px] overflow-hidden flex items-center justify-center shrink-0 bg-surface p-1">
                            <img src="/images/logo-disva.png" alt="Logo DISVA" className="w-full h-full object-contain" />
                        </div>
                        <div>
                            <span className="block font-display text-[15px] font-bold tracking-tight text-white leading-none">
                                DISVA
                            </span>
                            <span className="block text-[11px] text-white/70 font-medium mt-0.5">SIM Proyek</span>
                        </div>
                    </a>
                    <button
                        type="button"
                        onClick={() => setSidebarOpen(false)}
                        className="lg:hidden p-1.5 rounded-[6px] text-white/75 hover:text-white hover:bg-white/10 transition"
                        aria-label="Tutup Menu"
                    >
                        <X className="w-4 h-4" />
                    </button>
                </div>

                {user && (
                    <div className="p-3 mx-3 my-3 shrink-0 bg-white/10 rounded-[8px] border border-white/15">
                        <div className="flex items-center gap-3">
                            <div className="w-9 h-9 rounded-full bg-primary text-white flex items-center justify-center font-medium uppercase text-xs shrink-0">
                                {user.name.slice(0, 2)}
                            </div>
                            <div className="overflow-hidden flex-1">
                                <p className="text-[13px] font-medium text-white truncate">{user.name}</p>
                                <span className="inline-block mt-1 px-2.5 py-0.5 text-[11px] font-medium rounded-full bg-white/15 text-white/95 border border-white/20">
                                    {user.role_label}
                                </span>
                            </div>
                        </div>
                    </div>
                )}

                <nav className="flex-1 min-h-0 overflow-y-auto px-3 pb-3 space-y-1">
                    <Link href="/dashboard" className={navLinkClass(currentPath.startsWith('/dashboard'))}>
                        <LayoutDashboard className="w-4 h-4 shrink-0" />
                        <span>Dashboard</span>
                    </Link>

                    <Link href="/projects" className={navLinkClass(currentPath.startsWith('/projects'))}>
                        <FolderKanban className="w-4 h-4 shrink-0" />
                        <span>Daftar Proyek</span>
                    </Link>

                    {(user?.is_superadmin || user?.is_po || user?.is_pm) && (
                        <Link href="/templates" className={navLinkClass(currentPath.startsWith('/templates'))}>
                            <FileText className="w-4 h-4 shrink-0" />
                            <span>Template Dokumen</span>
                        </Link>
                    )}

                    <Link
                        href="/notifications"
                        className={`flex items-center justify-between px-3 py-2 rounded-[6px] text-[14px] font-medium transition ${
                            currentPath.startsWith('/notifications')
                                ? 'bg-primary text-white'
                                : 'text-white/80 hover:bg-white/10 hover:text-white'
                        }`}
                    >
                        <div className="flex items-center gap-3">
                            <Bell className="w-4 h-4 shrink-0" />
                            <span>Notifikasi</span>
                        </div>
                        {unreadNotificationsCount > 0 && (
                            <span className="px-2 py-0.5 text-[11px] font-medium bg-warning text-white rounded-full leading-none">
                                {unreadNotificationsCount}
                            </span>
                        )}
                    </Link>

                    {user?.is_superadmin && (
                        <>
                            <div className="pt-4 pb-1 px-3 text-[11px] font-medium tracking-wider text-white/50 uppercase">
                                Administrasi Sistem
                            </div>
                            <Link href="/users" className={navLinkClass(currentPath.startsWith('/users'))}>
                                <Users className="w-4 h-4 shrink-0" />
                                <span>Kelola Pengguna</span>
                            </Link>
                            <Link href="/audit-logs" className={navLinkClass(currentPath.startsWith('/audit-logs'))}>
                                <ClipboardList className="w-4 h-4 shrink-0" />
                                <span>Audit Log</span>
                            </Link>
                        </>
                    )}
                </nav>

                <div className="p-3 shrink-0 border-t border-white/10">
                    <form method="POST" action="/logout">
                        <input type="hidden" name="_token" value={csrf_token || ''} />
                        <button
                            type="submit"
                            className="w-full flex items-center justify-center gap-2 px-3 py-2 rounded-[6px] text-[13px] text-white/80 hover:text-white hover:bg-white/10 transition font-medium cursor-pointer"
                        >
                            <LogOut className="w-4 h-4" />
                            <span>Keluar (Logout)</span>
                        </button>
                    </form>
                </div>
            </aside>

            {/* CONTENT WRAPPER */}
            <div className="flex-1 flex flex-col min-w-0 min-h-screen">
                <header className="h-14 bg-surface/90 backdrop-blur-md border-b border-border px-4 lg:px-6 flex items-center justify-between sticky top-0 z-20">
                    <div className="flex items-center gap-3 min-w-0">
                        <button
                            type="button"
                            onClick={() => setSidebarOpen(true)}
                            className="lg:hidden p-2 rounded-[6px] text-text-muted hover:bg-slate-100 hover:text-primary transition"
                            aria-label="Buka Menu"
                        >
                            <Menu className="w-5 h-5" />
                        </button>
                        <h2 className="font-display text-sm lg:text-base font-bold text-text-main truncate">{pageTitle}</h2>
                    </div>

                    <div className="flex items-center gap-3 shrink-0">
                        <Link
                            href="/notifications"
                            className="relative p-2 text-text-muted hover:text-primary hover:bg-slate-100/70 rounded-[6px] transition"
                            title="Notifikasi"
                        >
                            <Bell className="w-5 h-5" />
                            {unreadNotificationsCount > 0 && (
                                <span className="absolute -top-0.5 -right-0.5 min-w-[18px] h-[18px] px-1 text-[10px] font-medium bg-warning text-white rounded-full ring-2 ring-surface flex items-center justify-center leading-none">
                                    {unreadNotificationsCount > 99 ? '99+' : unreadNotificationsCount}
                                </span>
                            )}
                        </Link>

                        {user && (
                            <div className="flex items-center gap-2.5 pl-3 border-l border-border">
                                <div className="text-right hidden sm:block">
                                    <p className="text-[13px] font-medium text-text-main leading-tight">{user.name}</p>
                                    <p className="text-[11px] text-text-muted">{user.role_label}</p>
                                </div>
                                <div className="w-8 h-8 rounded-full bg-slate-100 border border-border text-text-main font-medium flex items-center justify-center text-xs uppercase shrink-0">
                                    {user.name.slice(0, 2)}
                                </div>
                            </div>
                        )}
                    </div>
                </header>

                <main className="flex-1 w-full max-w-[1280px] mx-auto px-4 sm:px-6 py-6 sm:py-8 space-y-6">
                    {flash?.success && (
                        <div className="p-3.5 rounded-[8px] bg-emerald-50 border border-success/30 text-emerald-900 text-[13px] flex items-center gap-2.5">
                            <CheckCircle2 className="w-4 h-4 text-success shrink-0" />
                            <span className="font-medium">{flash.success}</span>
                        </div>
                    )}
                    {flash?.error && (
                        <div className="p-3.5 rounded-[8px] bg-rose-50 border border-error/30 text-rose-900 text-[13px] flex items-center gap-2.5">
                            <AlertCircle className="w-4 h-4 text-error shrink-0" />
                            <span className="font-medium">{flash.error}</span>
                        </div>
                    )}
                    {flash?.warning && (
                        <div className="p-3.5 rounded-[8px] bg-amber-50 border border-warning/30 text-amber-900 text-[13px] flex items-center gap-2.5">
                            <AlertTriangle className="w-4 h-4 text-warning shrink-0" />
                            <span className="font-medium">{flash.warning}</span>
                        </div>
                    )}
                    {flash?.info && (
                        <div className="p-3.5 rounded-[8px] bg-[#0554F2]/[0.08] border border-primary/25 text-primary text-[13px] flex items-center gap-2.5">
                            <Info className="w-4 h-4 text-primary shrink-0" />
                            <span className="font-medium">{flash.info}</span>
                        </div>
                    )}

                    {children}
                </main>
            </div>
        </div>
    );
}
