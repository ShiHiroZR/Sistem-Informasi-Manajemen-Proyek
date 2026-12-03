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

            <div className="w-full max-w-5xl bg-surface rounded-[12px] shadow-lg overflow-hidden border border-border flex flex-col md:flex-row">
                {/* PANEL KIRI: SOLID #151098 + DOT GRID */}
                <div className="md:w-5/12 genesis-dot-grid text-white p-8 md:p-10 flex flex-col justify-between relative overflow-hidden">
                    <div className="relative z-10">
                        <div className="flex items-center gap-3 mb-6">
                            <DisvaLogo size="w-11 h-11" rounded="rounded-[8px]" />
                            <div>
                                <h1 className="font-display text-2xl font-bold tracking-tight text-white">DISVA</h1>
                                <p className="text-xs text-white/80 font-medium">Digital Solution Vokasi Unesa</p>
                            </div>
                        </div>

                        <div className="space-y-3 mb-6">
                            <div className="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-white/10 text-white text-xs font-medium border border-white/20">
                                <span className="w-2 h-2 rounded-full bg-warning animate-pulse" />
                                SIM Manajemen Proyek
                            </div>
                            <h2 className="font-display text-xl md:text-2xl font-bold text-white leading-tight">
                                Platform Kolaborasi Proyek &amp; Portofolio Industri
                            </h2>
                            <p className="text-[13px] text-white/85 leading-relaxed">
                                Sistem informasi end-to-end terintegrasi untuk mata kuliah Manajemen Proyek &amp; Teaching Factory: mulai dari tender
                                terbuka, penyusunan jadwal WBS, kontrak kerja, hingga serah terima BAST resmi.
                            </p>
                        </div>
                    </div>

                    <div className="relative z-10 mt-6 pt-4 border-t border-white/15 text-[11px] text-white/75 text-center">
                        &copy; {new Date().getFullYear()} DISVA &bull; SIM Manajemen Proyek
                    </div>
                </div>

                {/* PANEL KANAN */}
                <div className="md:w-7/12 p-8 md:p-12 bg-surface flex flex-col justify-center">
                    <div className="max-w-md mx-auto w-full">
                        <div className="mb-6">
                            <Link
                                href="/"
                                className="inline-flex items-center gap-1.5 text-[13px] font-medium text-text-muted hover:text-primary transition mb-3"
                            >
                                <span>&larr;</span>
                                <span>Kembali ke Beranda</span>
                            </Link>
                            <h3 className="font-display text-2xl font-bold text-text-main">Masuk ke Sistem</h3>
                            <p className="text-[13px] text-text-muted mt-1">
                                Masukkan kredensial akun terdaftar Anda untuk melanjutkan ke dashboard.
                            </p>
                        </div>

                        {flash?.info && (
                            <div className="mb-4 p-3 rounded-[8px] bg-[#0554F2]/[0.08] border border-primary/25 text-primary text-[13px]">
                                {flash.info}
                            </div>
                        )}
                        {flash?.error && (
                            <div className="mb-4 p-3 rounded-[8px] bg-rose-50 border border-error/30 text-rose-900 text-[13px]">
                                {flash.error}
                            </div>
                        )}

                        <form onSubmit={submit} className="space-y-4">
                            <div>
                                <label className="block text-[13px] font-medium text-text-main mb-1.5">Alamat Email</label>
                                <input
                                    type="email"
                                    value={data.email}
                                    onChange={(e) => setData('email', e.target.value)}
                                    required
                                    autoFocus
                                    className="w-full px-3.5 py-2.5 rounded-[6px] border border-border text-[14px]"
                                    placeholder="nama@unesa.ac.id"
                                />
                                {errors.email && <p className="text-xs text-error mt-1">{errors.email}</p>}
                            </div>

                            <div>
                                <label className="block text-[13px] font-medium text-text-main mb-1.5">Kata Sandi</label>
                                <input
                                    type="password"
                                    value={data.password}
                                    onChange={(e) => setData('password', e.target.value)}
                                    required
                                    className="w-full px-3.5 py-2.5 rounded-[6px] border border-border text-[14px]"
                                    placeholder="••••••••"
                                />
                                {errors.password && <p className="text-xs text-error mt-1">{errors.password}</p>}
                            </div>

                            <div className="flex items-center justify-between text-[13px]">
                                <label className="flex items-center gap-2 cursor-pointer text-text-muted">
                                    <input
                                        type="checkbox"
                                        checked={data.remember}
                                        onChange={(e) => setData('remember', e.target.checked)}
                                        className="rounded border-border text-primary focus:ring-primary"
                                    />
                                    <span>Ingat saya di perangkat ini</span>
                                </label>
                            </div>

                            <button
                                type="submit"
                                disabled={processing}
                                className="genesis-btn-primary w-full py-2.5 px-4 text-sm flex items-center justify-center gap-2 cursor-pointer"
                            >
                                <span>{processing ? 'Memproses...' : 'Masuk Sekarang'}</span>
                                <ArrowRight className="w-4 h-4" />
                            </button>

                            <div className="pt-2 text-center">
                                <p className="text-[13px] text-text-muted">
                                    Belum memiliki akun?{' '}
                                    <Link href="/register" className="font-medium text-primary hover:underline">
                                        Daftar Akun Baru &rarr;
                                    </Link>
                                </p>
                            </div>
                        </form>

                        <div className="mt-8 pt-6 border-t border-border flex items-center justify-between text-[11px] text-neutral">
                            <span>Sistem Informasi Manajemen Proyek</span>
                            <span className="font-mono">v1.0</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    );
}
