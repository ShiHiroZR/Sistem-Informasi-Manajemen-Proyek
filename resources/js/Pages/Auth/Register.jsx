import React from 'react';
import { Head, Link, useForm } from '@inertiajs/react';
import { ArrowRight } from 'lucide-react';
import DisvaLogo from '../../Components/DisvaLogo';

export default function Register() {
    const { data, setData, post, processing, errors } = useForm({
        name: '',
        email: '',
        phone: '',
        password: '',
        password_confirmation: '',
    });

    const submit = (e) => {
        e.preventDefault();
        post('/register');
    };

    const errorMessages = Object.values(errors);

    return (
        <div className="bg-page min-h-screen flex items-center justify-center p-4 md:p-8 text-text-main font-sans">
            <Head title="Daftar Akun User" />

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
                            <div className="inline-flex items-center gap-2 px-3 py-1 rounded-md bg-amber-400/20 text-amber-200 text-xs font-semibold border border-amber-300/30">
                                <span className="w-2 h-2 rounded-full bg-brand-orange animate-pulse" />
                                Peran User Dinamis
                            </div>
                            <h2 className="text-xl md:text-2xl font-extrabold text-white leading-tight">
                                Mulai dari User, Berkembang Menjadi PM atau Tim
                            </h2>
                            <p className="text-xs text-blue-100/90 leading-relaxed">
                                Akun yang baru didaftarkan otomatis berstatus <strong>User</strong>. Dari status ini, Anda dapat:
                            </p>
                        </div>

                        <div className="space-y-2.5 text-xs">
                            <div className="flex items-start gap-2.5 bg-white/10 p-2.5 rounded-lg border border-white/10">
                                <span className="text-base">📋</span>
                                <div>
                                    <strong className="text-white">Mengajukan Diri Jadi PM</strong>
                                    <p className="text-[11px] text-blue-100/80">
                                        Kirimkan berkas proposal pada proyek Open Bidding. Jika diterima oleh PO, peran Anda otomatis naik jadi
                                        Project Manager.
                                    </p>
                                </div>
                            </div>

                            <div className="flex items-start gap-2.5 bg-white/10 p-2.5 rounded-lg border border-white/10">
                                <span className="text-base">🤝</span>
                                <div>
                                    <strong className="text-white">Bergabung ke Tim Pengembang</strong>
                                    <p className="text-[11px] text-blue-100/80">
                                        Terima undangan dan kontrak kerja dari PM untuk menjadi Anggota Tim (Frontend, Backend, UI/UX, QA, dll).
                                    </p>
                                </div>
                            </div>

                            <div className="flex items-start gap-2.5 bg-white/10 p-2.5 rounded-lg border border-white/10">
                                <span className="text-base">🔄</span>
                                <div>
                                    <strong className="text-white">Kembali Menjadi User</strong>
                                    <p className="text-[11px] text-blue-100/80">
                                        Setelah proyek selesai (BAST resmi disetujui), peran Anda kembali menjadi User untuk siap mengikuti proyek
                                        berikutnya.
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div className="relative z-10 mt-6 pt-4 border-t border-white/10 text-[11px] text-blue-200/80 text-center">
                        Sudah memiliki akun?{' '}
                        <Link href="/login" className="font-bold text-white hover:underline">
                            Masuk Sekarang &rarr;
                        </Link>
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
                            <h3 className="text-2xl font-extrabold text-logo-blue">Daftar Akun User</h3>
                            <p className="text-xs text-slate-500 mt-1">
                                Lengkapi formulir di bawah ini untuk memulai simulasi alur proyek TEFA DISVA.
                            </p>
                        </div>

                        {errorMessages.length > 0 && (
                            <div className="mb-4 p-3 rounded-lg bg-rose-50 border border-rose-200 text-rose-800 text-xs space-y-1">
                                {errorMessages.map((err, i) => (
                                    <p key={i}>• {err}</p>
                                ))}
                            </div>
                        )}

                        <form onSubmit={submit} className="space-y-4">
                            <div>
                                <label className="block text-xs font-semibold text-text-main mb-1.5">
                                    Nama Lengkap <span className="text-rose-500">*</span>
                                </label>
                                <input
                                    type="text"
                                    value={data.name}
                                    onChange={(e) => setData('name', e.target.value)}
                                    required
                                    autoFocus
                                    className="w-full px-3.5 py-2.5 rounded-md border border-slate-300 text-sm focus:border-accent focus:ring-2 focus:ring-accent/20 transition outline-none"
                                    placeholder="Contoh: Dimas Aditya Pratama"
                                />
                            </div>

                            <div>
                                <label className="block text-xs font-semibold text-text-main mb-1.5">
                                    Alamat Email Kampus / Pribadi <span className="text-rose-500">*</span>
                                </label>
                                <input
                                    type="email"
                                    value={data.email}
                                    onChange={(e) => setData('email', e.target.value)}
                                    required
                                    className="w-full px-3.5 py-2.5 rounded-md border border-slate-300 text-sm focus:border-accent focus:ring-2 focus:ring-accent/20 transition outline-none"
                                    placeholder="dimas@unesa.ac.id"
                                />
                            </div>

                            <div>
                                <label className="block text-xs font-semibold text-text-main mb-1.5">
                                    Nomor WhatsApp / Telepon (Opsional)
                                </label>
                                <input
                                    type="text"
                                    value={data.phone}
                                    onChange={(e) => setData('phone', e.target.value)}
                                    className="w-full px-3.5 py-2.5 rounded-md border border-slate-300 text-sm focus:border-accent focus:ring-2 focus:ring-accent/20 transition outline-none"
                                    placeholder="081234567890"
                                />
                            </div>

                            <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label className="block text-xs font-semibold text-text-main mb-1.5">
                                        Kata Sandi <span className="text-rose-500">*</span>
                                    </label>
                                    <input
                                        type="password"
                                        value={data.password}
                                        onChange={(e) => setData('password', e.target.value)}
                                        required
                                        className="w-full px-3.5 py-2.5 rounded-md border border-slate-300 text-sm focus:border-accent focus:ring-2 focus:ring-accent/20 transition outline-none"
                                        placeholder="Min. 6 karakter"
                                    />
                                </div>
                                <div>
                                    <label className="block text-xs font-semibold text-text-main mb-1.5">
                                        Ulangi Kata Sandi <span className="text-rose-500">*</span>
                                    </label>
                                    <input
                                        type="password"
                                        value={data.password_confirmation}
                                        onChange={(e) => setData('password_confirmation', e.target.value)}
                                        required
                                        className="w-full px-3.5 py-2.5 rounded-md border border-slate-300 text-sm focus:border-accent focus:ring-2 focus:ring-accent/20 transition outline-none"
                                        placeholder="Konfirmasi sandi"
                                    />
                                </div>
                            </div>

                            <div className="p-3 bg-amber-50 rounded-lg border border-amber-200 text-amber-800 text-[11px] leading-relaxed">
                                Peran akun otomatis diset sebagai: <strong>User</strong>. Peran Anda akan naik secara dinamis saat menjadi pemenang
                                bidding PM atau menerima kontrak tim.
                            </div>

                            <button
                                type="submit"
                                disabled={processing}
                                className="w-full py-2.5 px-4 rounded-md bg-accent hover:bg-accent-hover text-white font-bold text-sm shadow-sm transition flex items-center justify-center gap-2 cursor-pointer"
                            >
                                <span>{processing ? 'Mendaftarkan...' : 'Daftarkan Akun & Masuk'}</span>
                                <ArrowRight className="w-4 h-4" />
                            </button>
                        </form>

                        <div className="mt-6 pt-4 border-t border-slate-100 flex items-center justify-between text-[11px] text-slate-400">
                            <span>
                                Sudah punya akun?{' '}
                                <Link href="/login" className="font-bold text-accent hover:underline">
                                    Masuk ke Sistem
                                </Link>
                            </span>
                            <span>DISVA TEFA Prototype</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    );
}
