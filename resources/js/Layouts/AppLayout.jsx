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

    const roleBadgeClass =
        user?.role === 'superadmin'
            ? 'bg-rose-500/30 text-rose-200 border border-rose-400/40'
            : user?.role === 'po'
            ? 'bg-blue-400/30 text-blue-100 border border-blue-300/40'
            : user?.role === 'pm'
            ? 'bg-emerald-400/30 text-emerald-100 border border-emerald-300/40'
            : user?.role === 'tim'
            ? 'bg-purple-400/30 text-purple-100 border border-purple-300/40'
            : 'bg-amber-400/30 text-amber-100 border border-amber-300/40';

    const avatarColors = [
        'bg-primary/10 text-primary',
        'bg-emerald-100 text-emerald-700',
        'bg-purple-100 text-purple-700',
        'bg-amber-100 text-amber-700',
    ];
    const avatarHash = (user?.name || '').split('').reduce((acc, ch) => acc + ch.charCodeAt(0), 0);
    const topbarAvatarClass = avatarColors[avatarHash % avatarColors.length];

    const currentPath = typeof window !== 'undefined' ? window.location.pathname : '';

    const navLinkClass = (active) =>
        `flex items-center gap-3 px-3 py-2.5 rounded-md transition ${
            active ? 'bg-accent text-white font-semibold shadow-xs' : 'text-white/80 hover:bg-white/10 hover:text-white'
        }`;

    return (
        <div className="bg-page text-text-main font-sans antialiased min-h-screen flex w-full">
            {sidebarOpen && (
                <div
                    className="fixed inset-0 z-30 bg-black/40 backdrop-blur-[1px] lg:hidden"
                    onClick={() => setSidebarOpen(false)}
                />
            )}

            {/* SIDEBAR NAVIGASI DISVA */}
            <aside
                className={`fixed lg:sticky lg:top-0 inset-y-0 left-0 z-40 w-64 h-screen bg-primary text-white flex flex-col shrink-0 border-r border-primary-dark select-none shadow-md transition-transform duration-200 ease-in-out lg:translate-x-0 ${
                    sidebarOpen ? 'translate-x-0' : '-translate-x-full'
                }`}
            >
                <div className="h-16 shrink-0 flex items-center justify-between px-6 bg-primary-dark border-b border-white/10">
                    <a href="/" className="flex items-center gap-3 hover:opacity-90 transition" title="Ke Landing Page">
                        <div className="w-9 h-9 rounded-md overflow-hidden flex items-center justify-center shrink-0 bg-white p-1 shadow-sm">
                            <img src="/images/logo-disva.png" alt="Logo DISVA" className="w-full h-full object-contain" />
                        </div>
                        <div>
                            <h1 className="text-base font-extrabold tracking-wider text-white">DISVA</h1>
                            <p className="text-[11px] text-blue-200 font-medium">SIM Proyek</p>
                        </div>
                    </a>
                    <button
                        type="button"
                        onClick={() => setSidebarOpen(false)}
                        className="lg:hidden p-1.5 rounded-md text-white/70 hover:text-white hover:bg-white/10 transition"
                        aria-label="Tutup Menu"
                    >
                        <X className="w-4 h-4" />
                    </button>
                </div>

                {user && (
                    <div className="p-3.5 mx-3 my-3 shrink-0 bg-white/10 rounded-lg border border-white/15">
                        <div className="flex items-center gap-3">
                            <div className="w-9 h-9 rounded-md bg-accent text-white flex items-center justify-center font-bold uppercase text-xs shadow-xs shrink-0">
                                {user.name.slice(0, 2)}
                            </div>
                            <div className="overflow-hidden flex-1">
                                <p className="text-xs font-semibold text-white truncate">{user.name}</p>
                                <div className="flex items-center gap-1.5 mt-0.5">
                                    <span className={`inline-block px-2 py-0.5 text-[10px] font-bold rounded-md uppercase tracking-wider ${roleBadgeClass}`}>
                                        {user.role_label}
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                )}

                <nav className="flex-1 min-h-0 overflow-y-auto px-3 pb-3 space-y-1.5 text-xs font-medium">
                    <Link href="/dashboard" className={navLinkClass(currentPath.startsWith('/dashboard'))}>
                        <LayoutDashboard className="w-4 h-4 opacity-90" />
                        <span>Dashboard</span>
                    </Link>

                    <Link href="/projects" className={navLinkClass(currentPath.startsWith('/projects'))}>
                        <FolderKanban className="w-4 h-4 opacity-90" />
                        <span>Daftar Proyek</span>
                    </Link>

                    {(user?.is_superadmin || user?.is_po || user?.is_pm) && (
                        <Link href="/templates" className={navLinkClass(currentPath.startsWith('/templates'))}>
                            <FileText className="w-4 h-4 opacity-90" />
                            <span>Template Dokumen</span>
                        </Link>
                    )}

                    <Link
                        href="/notifications"
                        className={`flex items-center justify-between px-3 py-2.5 rounded-md transition ${
                            currentPath.startsWith('/notifications')
                                ? 'bg-accent text-white font-semibold shadow-xs'
                                : 'text-white/80 hover:bg-white/10 hover:text-white'
                        }`}
                    >
                        <div className="flex items-center gap-3">
                            <Bell className="w-4 h-4 opacity-90" />
                            <span>Notifikasi</span>
                        </div>
                        {unreadNotificationsCount > 0 && (
                            <span className="px-2 py-0.5 text-[10px] font-bold bg-brand-orange text-white rounded-full">
                                {unreadNotificationsCount}
                            </span>
                        )}
                    </Link>

                    {user?.is_superadmin && (
                        <>
                            <div className="pt-4 pb-1 px-3 text-[10px] font-bold tracking-wider text-blue-200/70 uppercase">
                                Administrasi Sistem
                            </div>
                            <Link href="/users" className={navLinkClass(currentPath.startsWith('/users'))}>
                                <Users className="w-4 h-4 opacity-90" />
                                <span>Kelola Pengguna</span>
                            </Link>
                            <Link href="/audit-logs" className={navLinkClass(currentPath.startsWith('/audit-logs'))}>
                                <ClipboardList className="w-4 h-4 opacity-90" />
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
                            className="w-full flex items-center justify-center gap-2 px-3 py-2 rounded-md text-xs text-white/70 hover:bg-rose-500/20 hover:text-white transition font-medium cursor-pointer"
                        >
                            <LogOut className="w-4 h-4" />
                            <span>Keluar (Logout)</span>
                        </button>
                    </form>
                </div>
            </aside>

            {/* CONTENT WRAPPER */}
            <div className="flex-1 flex flex-col min-w-0 min-h-screen">
                <header className="h-16 bg-surface border-b border-slate-200/80 px-4 lg:px-8 flex items-center justify-between sticky top-0 z-20 shadow-xs">
                    <div className="flex items-center gap-3 min-w-0">
                        <button
                            type="button"
                            onClick={() => setSidebarOpen(true)}
                            className="lg:hidden p-2 rounded-md text-slate-500 hover:bg-slate-100 hover:text-accent active:scale-95 transition"
                            aria-label="Buka Menu"
                        >
                            <Menu className="w-5 h-5" />
                        </button>
                        <h2 className="text-sm lg:text-base font-bold text-logo-blue truncate">{pageTitle}</h2>
                    </div>

                    <div className="flex items-center gap-3 shrink-0">
                        <Link
                            href="/notifications"
                            className="relative p-2 text-slate-500 hover:text-accent hover:bg-slate-100 rounded-md transition"
                            title="Notifikasi"
                        >
                            <Bell className="w-5 h-5" />
                            {unreadNotificationsCount > 0 && (
                                <span className="absolute -top-0.5 -right-0.5 min-w-[18px] h-[18px] px-1 text-[10px] font-black bg-brand-orange text-white rounded-full ring-2 ring-white flex items-center justify-center leading-none">
                                    {unreadNotificationsCount > 99 ? '99+' : unreadNotificationsCount}
                                </span>
                            )}
                        </Link>

                        {user && (
                            <div className="flex items-center gap-2.5 pl-3 border-l border-slate-200">
                                <div className="text-right hidden sm:block">
                                    <p className="text-xs font-semibold text-text-main">{user.name}</p>
                                    <p className="text-[10px] text-slate-400 font-medium">{user.role_label}</p>
                                </div>
                                <div className={`w-8 h-8 rounded-md ${topbarAvatarClass} font-bold flex items-center justify-center text-xs uppercase shrink-0`}>
                                    {user.name.slice(0, 2)}
                                </div>
                            </div>
                        )}
                    </div>
                </header>

                <main className="flex-1 p-4 sm:p-6 lg:p-8 space-y-5">
                    {flash?.success && (
                        <div className="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-900 text-xs flex items-center gap-2.5 shadow-xs">
                            <CheckCircle2 className="w-4 h-4 text-emerald-600 shrink-0" />
                            <span className="font-semibold">{flash.success}</span>
                        </div>
                    )}
                    {flash?.error && (
                        <div className="p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-900 text-xs flex items-center gap-2.5 shadow-xs">
                            <AlertCircle className="w-4 h-4 text-rose-600 shrink-0" />
                            <span className="font-semibold">{flash.error}</span>
                        </div>
                    )}
                    {flash?.warning && (
                        <div className="p-4 rounded-xl bg-amber-50 border border-amber-200 text-amber-900 text-xs flex items-center gap-2.5 shadow-xs">
                            <AlertTriangle className="w-4 h-4 text-amber-600 shrink-0" />
                            <span className="font-semibold">{flash.warning}</span>
                        </div>
                    )}
                    {flash?.info && (
                        <div className="p-4 rounded-xl bg-blue-50 border border-blue-200 text-blue-900 text-xs flex items-center gap-2.5 shadow-xs">
                            <Info className="w-4 h-4 text-blue-600 shrink-0" />
                            <span className="font-semibold">{flash.info}</span>
                        </div>
                    )}

                    {children}
                </main>
            </div>
        </div>
    );
}
