import React from 'react';
import { Head, Link, useForm, usePage } from '@inertiajs/react';
import { ArrowRight } from 'lucide-react';
import DisvaLogo from '../../Components/DisvaLogo';

export default function Login() {
    const { flash = {} } = usePage().props;
    const { data, setData, post, processing, errors } = useForm({
        email: '',
        password: '',
        remember: false,
    });

    const submit = (e) => {
        e.preventDefault();
        post('/login');
    };

    return (
        <div className="bg-page min-h-screen flex items-center justify-center p-4 md:p-8 text-text-main font-sans">
            <Head title="Login" />

            <div className="w-full max-w-5xl bg-surface rounded-2xl shadow-xl overflow-hidden border border-slate-200/80 flex flex-col md:flex-row">
                {/* PANEL KIRI */}
                <div className="md:w-5/12 bg-primary text-white p-8 md:p-10 flex flex-col justify-between relative overflow-hidden">
                    <div className="absolute -top-16 -left-16 w-48 h-48 bg-white/5 rounded-full blur-2xl pointer-events-none" />
                    <div className="absolute -bottom-20 -right-20 w-56 h-56 bg-accent/20 rounded-full blur-3xl pointer-events-none" />

                    <div className="relative z-10">
                        <div className="flex items-center gap-3 mb-6">
                            <DisvaLogo size="w-11 h-11" rounded="rounded-lg" />
                            <div>
                                <h1 className="text-2xl font-black tracking-wider text-white">DISVA</h1>
                                <p className="text-xs text-blue-200 font-medium">Digital Solution Vokasi Unesa</p>
                            </div>
                        </div>

                        <div className="space-y-3 mb-6">
                            <div className="inline-flex items-center gap-2 px-3 py-1 rounded-md bg-white/10 text-white text-xs font-semibold border border-white/15">
                                <span className="w-2 h-2 rounded-full bg-brand-orange animate-pulse" />
                                SIM Manajemen Proyek TEFA
                            </div>
                            <h2 className="text-xl md:text-2xl font-extrabold text-white leading-tight">
                                Platform Kolaborasi Proyek &amp; Portofolio Industri
                            </h2>
                            <p className="text-xs text-blue-100/90 leading-relaxed">
                                Sistem informasi end-to-end terintegrasi untuk mata kuliah Manajemen Proyek &amp; Teaching Factory: mulai dari tender
                                terbuka, penyusunan jadwal WBS, kontrak kerja, hingga serah terima BAST resmi.
                            </p>
                        </div>
                    </div>

                    <div className="relative z-10 mt-6 pt-4 border-t border-white/10 text-[11px] text-blue-200/70 text-center">
                        &copy; {new Date().getFullYear()} DISVA &bull; SIM Manajemen Proyek TEFA
                    </div>
                </div>

                {/* PANEL KANAN */}
                <div className="md:w-7/12 p-8 md:p-12 bg-surface flex flex-col justify-center">
                    <div className="max-w-md mx-auto w-full">
                        <div className="mb-6">
                            <Link
                                href="/"
                                className="inline-flex items-center gap-1.5 text-xs font-bold text-slate-500 hover:text-accent transition mb-3"
                            >
                                <span>&larr;</span>
                                <span>Kembali ke Beranda</span>
                            </Link>
                            <h3 className="text-2xl font-extrabold text-logo-blue">Masuk ke Sistem</h3>
                            <p className="text-xs text-slate-500 mt-1">
                                Masukkan kredensial akun terdaftar Anda untuk melanjutkan ke dashboard.
                            </p>
                        </div>

                        {flash?.info && (
                            <div className="mb-4 p-3 rounded-lg bg-blue-50 border border-blue-200 text-blue-800 text-xs">
                                {flash.info}
                            </div>
                        )}
                        {flash?.error && (
                            <div className="mb-4 p-3 rounded-lg bg-rose-50 border border-rose-200 text-rose-800 text-xs">
                                {flash.error}
                            </div>
                        )}

                        <form onSubmit={submit} className="space-y-4">
                            <div>
                                <label className="block text-xs font-semibold text-text-main mb-1.5">Alamat Email</label>
                                <input
                                    type="email"
                                    value={data.email}
                                    onChange={(e) => setData('email', e.target.value)}
                                    required
                                    autoFocus
                                    className="w-full px-3.5 py-2.5 rounded-md border border-slate-300 text-sm focus:border-accent focus:ring-2 focus:ring-accent/20 transition outline-none"
                                    placeholder="nama@unesa.ac.id"
                                />
                                {errors.email && <p className="text-xs text-rose-600 mt-1">{errors.email}</p>}
                            </div>

                            <div>
                                <label className="block text-xs font-semibold text-text-main mb-1.5">Kata Sandi</label>
                                <input
                                    type="password"
                                    value={data.password}
                                    onChange={(e) => setData('password', e.target.value)}
                                    required
                                    className="w-full px-3.5 py-2.5 rounded-md border border-slate-300 text-sm focus:border-accent focus:ring-2 focus:ring-accent/20 transition outline-none"
                                    placeholder="••••••••"
                                />
                                {errors.password && <p className="text-xs text-rose-600 mt-1">{errors.password}</p>}
                            </div>

                            <div className="flex items-center justify-between text-xs">
                                <label className="flex items-center gap-2 cursor-pointer text-slate-600">
                                    <input
                                        type="checkbox"
                                        checked={data.remember}
                                        onChange={(e) => setData('remember', e.target.checked)}
                                        className="rounded border-slate-300 text-accent focus:ring-accent"
                                    />
                                    <span>Ingat saya di perangkat ini</span>
                                </label>
                            </div>

                            <button
                                type="submit"
                                disabled={processing}
                                className="w-full py-2.5 px-4 rounded-md bg-accent hover:bg-accent-hover text-white font-bold text-sm shadow-sm transition flex items-center justify-center gap-2 cursor-pointer"
                            >
                                <span>{processing ? 'Memproses...' : 'Masuk Sekarang'}</span>
                                <ArrowRight className="w-4 h-4" />
                            </button>

                            <div className="pt-2 text-center">
                                <p className="text-xs text-slate-500">
                                    Belum memiliki akun?{' '}
                                    <Link href="/register" className="font-bold text-accent hover:underline">
                                        Daftar Akun Baru &rarr;
                                    </Link>
                                </p>
                            </div>
                        </form>

                        <div className="mt-8 pt-6 border-t border-slate-100 flex items-center justify-between text-[11px] text-slate-400">
                            <span>Sistem Informasi Manajemen Proyek</span>
                            <span>Versi Prototype 1.0</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    );
}
