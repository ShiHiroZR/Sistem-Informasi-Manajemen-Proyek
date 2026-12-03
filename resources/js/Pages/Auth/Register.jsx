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
                                Peran User Dinamis
                            </div>
                            <h2 className="font-display text-xl md:text-2xl font-bold text-white leading-tight">
                                Mulai dari User, Berkembang Menjadi PM atau Tim
                            </h2>
                            <p className="text-[13px] text-white/85 leading-relaxed">
                                Akun yang baru didaftarkan otomatis berstatus <strong className="font-medium text-white">User</strong>. Dari status ini, Anda dapat:
                            </p>
                        </div>

                        <div className="space-y-2.5 text-xs">
                            <div className="bg-white/10 p-3 rounded-[8px] border border-white/15">
                                <strong className="font-medium text-white">Mengajukan Diri Jadi PM</strong>
                                <p className="text-[11px] text-white/80 mt-0.5 leading-relaxed">
                                    Kirimkan berkas proposal pada proyek Open Bidding. Jika diterima oleh PO, peran Anda otomatis naik jadi
                                    Project Manager.
                                </p>
                            </div>

                            <div className="bg-white/10 p-3 rounded-[8px] border border-white/15">
                                <strong className="font-medium text-white">Bergabung ke Tim Pengembang</strong>
                                <p className="text-[11px] text-white/80 mt-0.5 leading-relaxed">
                                    Terima undangan dan kontrak kerja dari PM untuk menjadi Anggota Tim (Frontend, Backend, UI/UX, QA, dll).
                                </p>
                            </div>

                            <div className="bg-white/10 p-3 rounded-[8px] border border-white/15">
                                <strong className="font-medium text-white">Kembali Menjadi User</strong>
                                <p className="text-[11px] text-white/80 mt-0.5 leading-relaxed">
                                    Setelah proyek selesai (BAST resmi disetujui), peran Anda kembali menjadi User untuk siap mengikuti proyek
                                    berikutnya.
                                </p>
                            </div>
                        </div>
                    </div>

                    <div className="relative z-10 mt-6 pt-4 border-t border-white/15 text-[12px] text-white/80 text-center">
                        Sudah memiliki akun?{' '}
                        <Link href="/login" className="font-medium text-white hover:underline">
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
                                className="inline-flex items-center gap-1.5 text-[13px] font-medium text-text-muted hover:text-primary transition mb-3"
                            >
                                <span>&larr;</span>
                                <span>Kembali ke Beranda</span>
                            </Link>
                            <h3 className="font-display text-2xl font-bold text-text-main">Daftar Akun User</h3>
                            <p className="text-[13px] text-text-muted mt-1">
                                Lengkapi formulir di bawah ini untuk memulai simulasi alur proyek TEFA DISVA.
                            </p>
                        </div>

                        {errorMessages.length > 0 && (
                            <div className="mb-4 p-3 rounded-[8px] bg-rose-50 border border-error/30 text-rose-900 text-[13px] space-y-1">
                                {errorMessages.map((err, i) => (
                                    <p key={i}>• {err}</p>
                                ))}
                            </div>
                        )}

                        <form onSubmit={submit} className="space-y-4">
                            <div>
                                <label className="block text-[13px] font-medium text-text-main mb-1.5">
                                    Nama Lengkap <span className="text-error">*</span>
                                </label>
                                <input
                                    type="text"
                                    value={data.name}
                                    onChange={(e) => setData('name', e.target.value)}
                                    required
                                    autoFocus
                                    className="w-full px-3.5 py-2.5 rounded-[6px] border border-border text-[14px]"
                                    placeholder="Contoh: Dimas Aditya Pratama"
                                />
                            </div>

                            <div>
                                <label className="block text-[13px] font-medium text-text-main mb-1.5">
                                    Alamat Email Kampus / Pribadi <span className="text-error">*</span>
                                </label>
                                <input
                                    type="email"
                                    value={data.email}
                                    onChange={(e) => setData('email', e.target.value)}
                                    required
                                    className="w-full px-3.5 py-2.5 rounded-[6px] border border-border text-[14px]"
                                    placeholder="dimas@unesa.ac.id"
                                />
                            </div>

                            <div>
                                <label className="block text-[13px] font-medium text-text-main mb-1.5">
                                    Nomor WhatsApp / Telepon (Opsional)
                                </label>
                                <input
                                    type="text"
                                    value={data.phone}
                                    onChange={(e) => setData('phone', e.target.value)}
                                    className="w-full px-3.5 py-2.5 rounded-[6px] border border-border text-[14px]"
                                    placeholder="081234567890"
                                />
                            </div>

                            <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label className="block text-[13px] font-medium text-text-main mb-1.5">
                                        Kata Sandi <span className="text-error">*</span>
                                    </label>
                                    <input
                                        type="password"
                                        value={data.password}
                                        onChange={(e) => setData('password', e.target.value)}
                                        required
                                        className="w-full px-3.5 py-2.5 rounded-[6px] border border-border text-[14px]"
                                        placeholder="Min. 6 karakter"
                                    />
                                </div>
                                <div>
                                    <label className="block text-[13px] font-medium text-text-main mb-1.5">
                                        Ulangi Kata Sandi <span className="text-error">*</span>
                                    </label>
                                    <input
                                        type="password"
                                        value={data.password_confirmation}
                                        onChange={(e) => setData('password_confirmation', e.target.value)}
                                        required
                                        className="w-full px-3.5 py-2.5 rounded-[6px] border border-border text-[14px]"
                                        placeholder="Konfirmasi sandi"
                                    />
                                </div>
                            </div>

                            <div className="p-3 bg-amber-50 rounded-[8px] border border-warning/30 text-amber-900 text-[12px] leading-relaxed">
                                Peran akun otomatis diset sebagai: <strong className="font-medium">User</strong>. Peran Anda akan naik secara dinamis saat menjadi pemenang
                                bidding PM atau menerima kontrak tim.
                            </div>

                            <button
                                type="submit"
                                disabled={processing}
                                className="genesis-btn-primary w-full py-2.5 px-4 text-sm flex items-center justify-center gap-2 cursor-pointer"
                            >
                                <span>{processing ? 'Mendaftarkan...' : 'Daftarkan Akun & Masuk'}</span>
                                <ArrowRight className="w-4 h-4" />
                            </button>
                        </form>

                        <div className="mt-6 pt-4 border-t border-border flex items-center justify-between text-[12px] text-neutral">
                            <span>
                                Sudah punya akun?{' '}
                                <Link href="/login" className="font-medium text-primary hover:underline">
                                    Masuk ke Sistem
                                </Link>
                            </span>
                            <span className="font-mono">v1.0</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    );
}
