import React, { useEffect, useRef, useState } from 'react';
import { Head, Link, usePage } from '@inertiajs/react';
import {
    Menu,
    ChevronRight,
    ChevronLeft,
    ChevronDown,
    ArrowRight,
    FileText,
    Users,
    CheckSquare,
    CheckCircle2,
    Image as ImageIcon,
    ClipboardList,
} from 'lucide-react';
import DisvaLogo from '../Components/DisvaLogo';

const ROLE_TABS = {
    user: {
        shortLabel: 'Tahap Awal',
        tabTitle: 'User / Mahasiswa',
        badge: 'USR',
        badgeClass: 'bg-brand-orange-light text-brand-orange border-brand-orange/30',
        heading: 'User (Calon PM / Kandidat Tim)',
        subheading: 'Status akun awal atau setelah proyek sebelumnya selesai',
        description:
            'Dapat menelusuri seluruh proyek Open Bidding, mengajukan proposal lengkap (anggaran, durasi, berkas Charter, dan rancangan milestone), serta menerima undangan kontrak tim dari Project Manager.',
        bullets: ['Ajukan proposal bidding proyek', 'Tinjau & setujui kontrak kerja tim'],
    },
    pm: {
        shortLabel: 'Pemenang Bid',
        tabTitle: 'Project Manager',
        badge: 'PM',
        badgeClass: 'bg-emerald-50 text-emerald-700 border-emerald-200',
        heading: 'Project Manager',
        subheading: 'Otomatis aktif ketika proposal Anda dipilih sebagai pemenang oleh PO',
        description:
            'Memimpin jalannya proyek aktif: merekrut user yang sedang available melalui kontrak digital, menyusun baseline jadwal dan task Kanban, mengajukan Change Request, hingga menyerahkan BAST saat progres mencapai 100%.',
        bullets: ['Rekrut anggota tim & bagi task Kanban', 'Ajukan BAST saat progres 100%'],
    },
    tim: {
        shortLabel: 'Kontrak Aktif',
        tabTitle: 'Anggota Tim',
        badge: 'TIM',
        badgeClass: 'bg-blue-50 text-accent border-blue-200',
        heading: 'Anggota Tim Pengembang',
        subheading: 'Otomatis aktif setelah menyetujui undangan & kontrak kerja PM',
        description:
            'Fokus mengeksekusi task yang ditugaskan di papan Kanban, memperbarui persentase progres beserta bukti lampiran gambar/dokumen, berdiskusi lintas tim, serta memantau tender terbuka tanpa konflik jadwal proyek aktif.',
        bullets: ['Update status & bukti progres task', 'Ajukan permohonan perubahan jadwal'],
    },
    po: {
        shortLabel: 'Pemilik Proyek',
        tabTitle: 'Project Owner',
        badge: 'PO',
        badgeClass: 'bg-primary/10 text-primary border-primary/20',
        heading: 'Project Owner (Dosen / Mitra)',
        subheading: 'Pemilik proyek dan pengambil keputusan akhir tata kelola TEFA',
        description:
            'Membuat spesifikasi kebutuhan proyek dan tenggat bidding, membandingkan penawaran pada Tender Evaluation Board, memantau progres papan Kanban secara real-time, menyetujui Change Request, hingga mengesahkan BAST akhir.',
        bullets: ['Evaluasi proposal & pilih PM pemenang', 'Tinjau hasil akhir & sahkan BAST'],
    },
};

export default function Landing({ openProjects = [], stats = {}, heroSlides = [] }) {
    const { auth } = usePage().props;
    const user = auth?.user;

    const [mobileMenuOpen, setMobileMenuOpen] = useState(false);
    const [activeRole, setActiveRole] = useState('user');
    const [slideIdx, setSlideIdx] = useState(0);
    const [carouselPaused, setCarouselPaused] = useState(false);
    const touchStartX = useRef(null);

    const slidesCount = heroSlides.length;

    useEffect(() => {
        if (slidesCount <= 1 || carouselPaused) return undefined;
        const timer = window.setInterval(() => {
            setSlideIdx((prev) => (prev + 1) % slidesCount);
        }, 4500);
        return () => window.clearInterval(timer);
    }, [slidesCount, carouselPaused]);

    const goToSlide = (next) => {
        if (slidesCount === 0) return;
        setSlideIdx(((next % slidesCount) + slidesCount) % slidesCount);
    };

    const currentRoleInfo = ROLE_TABS[activeRole];

    return (
        <div className="bg-page text-text-main font-sans antialiased selection:bg-accent selection:text-white min-h-screen scroll-smooth">
            <Head title="DISVA — SIM Manajemen Proyek TEFA & Vokasi Unesa" />

            {/* NAVBAR PUBLIK */}
            <header className="sticky top-0 z-50 bg-surface/90 backdrop-blur-md border-b border-slate-200/80">
                <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                    <div className="h-16 flex items-center justify-between gap-4">
                        <Link href="/" className="flex items-center gap-3 group shrink-0">
                            <DisvaLogo size="w-9 h-9" rounded="rounded-lg" />
                            <div>
                                <span className="block text-base font-black tracking-wider text-logo-blue leading-none">
                                    SIM Proyek
                                </span>
                            </div>
                        </Link>

                        <nav className="hidden md:flex items-center gap-1 bg-page px-1.5 py-1 rounded-lg border border-slate-200/70 text-xs font-bold text-slate-600">
                            <a href="#alur-kerja" className="px-3 py-1.5 rounded-md hover:bg-surface hover:text-accent transition">
                                Alur Kerja
                            </a>
                            <a href="#proyek-terbuka" className="px-3 py-1.5 rounded-md hover:bg-surface hover:text-accent transition">
                                Open Bidding
                            </a>
                            <a href="#peran-dinamis" className="px-3 py-1.5 rounded-md hover:bg-surface hover:text-accent transition">
                                Peran Dinamis
                            </a>
                        </nav>

                        <div className="flex items-center gap-2.5 shrink-0">
                            {user ? (
                                <>
                                    <div className="hidden sm:inline-flex items-center gap-2 px-3 py-1.5 rounded-lg bg-page border border-slate-200/80 text-xs font-semibold text-text-main">
                                        <span className="w-5 h-5 rounded-md bg-primary text-white text-[10px] font-extrabold flex items-center justify-center uppercase">
                                            {user.name.slice(0, 2)}
                                        </span>
                                        <span className="max-w-[130px] truncate">{user.name}</span>
                                    </div>
                                    <Link
                                        href="/dashboard"
                                        className="px-4 py-2 rounded-lg bg-accent hover:bg-accent-hover active:scale-[0.98] text-white font-bold text-xs shadow-xs transition inline-flex items-center gap-1.5"
                                    >
                                        <span>Buka Dashboard</span>
                                        <ChevronRight className="w-3.5 h-3.5" />
                                    </Link>
                                </>
                            ) : (
                                <>
                                    <Link
                                        href="/login"
                                        className="px-3.5 py-2 rounded-lg border border-slate-300 bg-surface hover:bg-slate-50 text-text-main font-bold text-xs transition"
                                    >
                                        Masuk
                                    </Link>
                                    <Link
                                        href="/register"
                                        className="px-4 py-2 rounded-lg bg-accent hover:bg-accent-hover active:scale-[0.98] text-white font-bold text-xs shadow-xs transition hidden sm:inline-flex items-center gap-1.5"
                                    >
                                        <span>Daftar Akun</span>
                                        <ChevronRight className="w-3.5 h-3.5" />
                                    </Link>
                                </>
                            )}

                            <button
                                type="button"
                                onClick={() => setMobileMenuOpen((v) => !v)}
                                aria-label="Buka menu navigasi"
                                className="md:hidden p-2 rounded-lg text-slate-600 hover:bg-slate-100 transition cursor-pointer"
                            >
                                <Menu className="w-5 h-5" />
                            </button>
                        </div>
                    </div>

                    {mobileMenuOpen && (
                        <div className="md:hidden pb-4 pt-2 border-t border-slate-100 space-y-1 text-xs font-bold text-slate-700">
                            <a
                                href="#alur-kerja"
                                onClick={() => setMobileMenuOpen(false)}
                                className="block px-3 py-2 rounded-lg hover:bg-slate-50"
                            >
                                Alur Kerja
                            </a>
                            <a
                                href="#proyek-terbuka"
                                onClick={() => setMobileMenuOpen(false)}
                                className="block px-3 py-2 rounded-lg hover:bg-slate-50"
                            >
                                Proyek Open Bidding
                            </a>
                            <a
                                href="#peran-dinamis"
                                onClick={() => setMobileMenuOpen(false)}
                                className="block px-3 py-2 rounded-lg hover:bg-slate-50"
                            >
                                Peran Dinamis
                            </a>
                            {!user && (
                                <Link href="/register" className="block px-3 py-2 rounded-lg bg-accent/10 text-accent">
                                    Daftar Akun User &rarr;
                                </Link>
                            )}
                        </div>
                    )}
                </div>
            </header>

            {/* HERO SECTION */}
            <section className="relative overflow-hidden bg-gradient-to-br from-primary-dark via-primary to-primary-light text-white">
                <div
                    className="absolute inset-0 opacity-[0.07] pointer-events-none"
                    style={{
                        backgroundImage:
                            'linear-gradient(to right, #ffffff 1px, transparent 1px), linear-gradient(to bottom, #ffffff 1px, transparent 1px)',
                        backgroundSize: '40px 40px',
                    }}
                />
                <div className="absolute -top-32 right-0 w-[28rem] h-[28rem] bg-accent/30 rounded-full blur-3xl pointer-events-none" />
                <div className="absolute -bottom-32 -left-24 w-96 h-96 bg-brand-orange/20 rounded-full blur-3xl pointer-events-none" />

                <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-14 md:py-20 relative z-10">
                    <div className="grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-12 items-center">
                        <div className="lg:col-span-7 space-y-6">
                            <div className="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-white/10 border border-white/20 text-xs font-bold text-blue-100 backdrop-blur-xs">
                                <span className="w-2 h-2 rounded-full bg-brand-orange animate-pulse" />
                                <span>Digital Solution Vokasi Unesa &bull; Teaching Factory</span>
                            </div>

                            <h1 className="text-3xl sm:text-4xl lg:text-[3.25rem] font-black leading-[1.08] tracking-tight text-white">
                                Kelola Proyek Industri Kampus dari <span className="text-brand-orange">Open Bidding</span> hingga Serah Terima.
                            </h1>

                            <p className="text-sm sm:text-base text-blue-100/90 leading-relaxed max-w-2xl">
                                <strong>DISVA SIM Manajemen Proyek</strong> menyatukan tender proyek dosen &amp; mitra, pengajuan proposal dan
                                Project Charter, rekrutmen tim berbasis kontrak digital, papan Kanban milestone, hingga pengesahan BAST yang
                                terukur 100%.
                            </p>

                            <div className="flex flex-wrap items-center gap-3 pt-1">
                                {user ? (
                                    <>
                                        <Link
                                            href="/dashboard"
                                            className="px-6 py-3 rounded-xl bg-brand-orange hover:bg-brand-orange-hover active:scale-[0.98] text-white font-extrabold text-sm shadow-lg shadow-black/20 transition inline-flex items-center gap-2"
                                        >
                                            <span>Masuk ke Dashboard</span>
                                            <ArrowRight className="w-4 h-4" />
                                        </Link>
                                        <Link
                                            href="/projects"
                                            className="px-5 py-3 rounded-xl bg-white/10 hover:bg-white/20 border border-white/25 text-white font-bold text-sm transition"
                                        >
                                            Jelajahi Proyek
                                        </Link>
                                    </>
                                ) : (
                                    <>
                                        <Link
                                            href="/login"
                                            className="px-6 py-3 rounded-xl bg-brand-orange hover:bg-brand-orange-hover active:scale-[0.98] text-white font-extrabold text-sm shadow-lg shadow-black/20 transition inline-flex items-center gap-2"
                                        >
                                            <span>Masuk ke Sistem</span>
                                            <ArrowRight className="w-4 h-4" />
                                        </Link>
                                        <Link
                                            href="/register"
                                            className="px-5 py-3 rounded-xl bg-white/10 hover:bg-white/20 border border-white/25 text-white font-bold text-sm transition"
                                        >
                                            Daftar Sebagai User
                                        </Link>
                                    </>
                                )}
                                <a
                                    href="#proyek-terbuka"
                                    className="px-3.5 py-3 text-xs font-bold text-blue-200 hover:text-white transition inline-flex items-center gap-1.5"
                                >
                                    <span>Lihat Tender Aktif</span>
                                    <ChevronDown className="w-3.5 h-3.5" />
                                </a>
                            </div>

                            <div className="pt-6 border-t border-white/15 grid grid-cols-2 sm:grid-cols-4 gap-3">
                                <div className="bg-white/10 backdrop-blur-xs rounded-xl px-4 py-3 border border-white/10">
                                    <p className="text-2xl font-black text-white leading-none">{stats.total_projects ?? 0}</p>
                                    <p className="text-[11px] font-semibold text-blue-200 mt-1">Total Proyek</p>
                                </div>
                                <div className="bg-white/10 backdrop-blur-xs rounded-xl px-4 py-3 border border-white/10">
                                    <p className="text-2xl font-black text-brand-orange leading-none">{stats.open_bidding ?? 0}</p>
                                    <p className="text-[11px] font-semibold text-blue-200 mt-1">Open Bidding</p>
                                </div>
                                <div className="bg-white/10 backdrop-blur-xs rounded-xl px-4 py-3 border border-white/10">
                                    <p className="text-2xl font-black text-emerald-300 leading-none">{stats.on_going ?? 0}</p>
                                    <p className="text-[11px] font-semibold text-blue-200 mt-1">Sedang Berjalan</p>
                                </div>
                                <div className="bg-white/10 backdrop-blur-xs rounded-xl px-4 py-3 border border-white/10">
                                    <p className="text-2xl font-black text-white leading-none">{stats.total_users ?? 0}</p>
                                    <p className="text-[11px] font-semibold text-blue-200 mt-1">Pengguna Aktif</p>
                                </div>
                            </div>
                        </div>

                        {/* CAROUSEL PRATINJAU */}
                        <div className="lg:col-span-5">
                            <div
                                tabIndex={0}
                                aria-roledescription="carousel"
                                aria-label="Galeri Pratinjau Sistem DISVA"
                                onMouseEnter={() => setCarouselPaused(true)}
                                onMouseLeave={() => setCarouselPaused(false)}
                                onKeyDown={(e) => {
                                    if (e.key === 'ArrowLeft') goToSlide(slideIdx - 1);
                                    if (e.key === 'ArrowRight') goToSlide(slideIdx + 1);
                                }}
                                onTouchStart={(e) => {
                                    touchStartX.current = e.changedTouches[0]?.clientX ?? null;
                                    setCarouselPaused(true);
                                }}
                                onTouchEnd={(e) => {
                                    if (touchStartX.current !== null) {
                                        const endX = e.changedTouches[0]?.clientX ?? touchStartX.current;
                                        const diff = touchStartX.current - endX;
                                        if (Math.abs(diff) > 40) {
                                            goToSlide(diff > 0 ? slideIdx + 1 : slideIdx - 1);
                                        }
                                        touchStartX.current = null;
                                    }
                                    setCarouselPaused(false);
                                }}
                                className="relative rounded-2xl border border-white/20 shadow-2xl shadow-black/35 overflow-hidden bg-primary-dark group select-none"
                            >
                                <div className="relative aspect-[4/3] w-full overflow-hidden">
                                    {slidesCount > 0 ? (
                                        <div
                                            className="flex h-full w-full transition-transform duration-500 ease-out will-change-transform"
                                            style={{ transform: `translateX(-${slideIdx * 100}%)` }}
                                        >
                                            {heroSlides.map((slide, idx) => (
                                                <div key={idx} className="relative w-full h-full shrink-0">
                                                    <img
                                                        src={slide.src}
                                                        alt={slide.alt}
                                                        className="w-full h-full object-cover object-center"
                                                        loading={idx === 0 ? 'eager' : 'lazy'}
                                                    />
                                                    <div className="absolute inset-x-0 bottom-0 h-28 bg-gradient-to-t from-slate-950/85 via-slate-950/40 to-transparent pointer-events-none" />
                                                    <div className="absolute inset-x-0 bottom-0 p-4 sm:p-5 flex items-end justify-between gap-3">
                                                        <div>
                                                            <span className="inline-block px-2.5 py-0.5 rounded-md bg-brand-orange text-white text-[10px] font-extrabold uppercase tracking-wider shadow-xs">
                                                                {slide.badge}
                                                            </span>
                                                            <p className="text-sm sm:text-base font-extrabold text-white mt-1.5 drop-shadow-xs">
                                                                {slide.title}
                                                            </p>
                                                        </div>
                                                    </div>
                                                </div>
                                            ))}
                                        </div>
                                    ) : (
                                        <div className="w-full h-full flex flex-col items-center justify-center p-8 text-center bg-primary-dark text-blue-100">
                                            <ImageIcon className="w-12 h-12 text-blue-300/60 mb-3" />
                                            <p className="text-sm font-bold text-white">Pratinjau Sistem DISVA</p>
                                            <p className="text-xs text-blue-200/80 mt-1">
                                                Tambahkan gambar ke <code className="px-1.5 py-0.5 rounded bg-white/10">public/images/landing</code>
                                            </p>
                                        </div>
                                    )}

                                    {slidesCount > 1 && (
                                        <>
                                            <button
                                                type="button"
                                                onClick={() => goToSlide(slideIdx - 1)}
                                                aria-label="Gambar sebelumnya"
                                                className="absolute left-3 top-1/2 -translate-y-1/2 w-9 h-9 rounded-full bg-slate-950/45 hover:bg-brand-orange text-white border border-white/20 backdrop-blur-xs flex items-center justify-center opacity-85 sm:opacity-0 sm:group-hover:opacity-100 transition cursor-pointer"
                                            >
                                                <ChevronLeft className="w-4 h-4" />
                                            </button>
                                            <button
                                                type="button"
                                                onClick={() => goToSlide(slideIdx + 1)}
                                                aria-label="Gambar berikutnya"
                                                className="absolute right-3 top-1/2 -translate-y-1/2 w-9 h-9 rounded-full bg-slate-950/45 hover:bg-brand-orange text-white border border-white/20 backdrop-blur-xs flex items-center justify-center opacity-85 sm:opacity-0 sm:group-hover:opacity-100 transition cursor-pointer"
                                            >
                                                <ChevronRight className="w-4 h-4" />
                                            </button>
                                            <div className="absolute top-3.5 right-3.5 px-2.5 py-1 rounded-full bg-slate-950/50 border border-white/15 backdrop-blur-xs text-[11px] font-bold text-white">
                                                {slideIdx + 1} / {slidesCount}
                                            </div>
                                        </>
                                    )}
                                </div>

                                {slidesCount > 1 && (
                                    <div className="px-4 py-2.5 bg-primary-dark/90 border-t border-white/10 flex items-center justify-between gap-3">
                                        <div className="flex items-center gap-1.5">
                                            {heroSlides.map((_, idx) => (
                                                <button
                                                    key={idx}
                                                    type="button"
                                                    onClick={() => goToSlide(idx)}
                                                    aria-label={`Lihat slide ${idx + 1}`}
                                                    className={`h-2 rounded-full transition-all duration-300 cursor-pointer ${
                                                        idx === slideIdx ? 'w-6 bg-brand-orange' : 'w-2 bg-white/35 hover:bg-white/60'
                                                    }`}
                                                />
                                            ))}
                                        </div>
                                        <span className="text-[11px] font-medium text-blue-200/80">Geser atau klik untuk pratinjau</span>
                                    </div>
                                )}
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            {/* ALUR KERJA END-TO-END */}
            <section id="alur-kerja" className="py-16 md:py-20">
                <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                    <div className="flex flex-col md:flex-row md:items-end justify-between gap-4 mb-12">
                        <div className="max-w-2xl">
                            <span className="inline-flex items-center gap-1.5 px-3 py-1 rounded-md bg-blue-50 text-accent text-xs font-extrabold uppercase tracking-wider mb-3 border border-blue-200/70">
                                Alur Sistem Terintegrasi
                            </span>
                            <h2 className="text-2xl sm:text-3xl font-black text-logo-blue tracking-tight">
                                4 Tahapan Terstruktur dari Bidding hingga BAST
                            </h2>
                            <p className="text-sm text-slate-600 mt-2 leading-relaxed">
                                Tata kelola proyek TEFA yang transparan dan terstandar sehingga dosen pembimbing/mitra (PO), Project Manager, dan
                                anggota tim bekerja secara akuntabel.
                            </p>
                        </div>
                        <span className="text-xs font-bold text-slate-400 uppercase tracking-wider hidden md:block">End-to-End Governance</span>
                    </div>

                    <div className="relative grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-5">
                        <div className="bg-surface rounded-2xl border border-slate-200/80 p-6 shadow-xs hover:shadow-md hover:border-accent/40 transition flex flex-col justify-between">
                            <div>
                                <div className="flex items-center justify-between mb-5">
                                    <span className="w-10 h-10 rounded-xl bg-brand-orange-light border border-brand-orange/30 text-brand-orange font-black text-sm flex items-center justify-center">
                                        01
                                    </span>
                                    <span className="px-2.5 py-0.5 rounded-full bg-slate-100 text-[10px] font-bold uppercase tracking-wider text-slate-500">
                                        Open Bidding
                                    </span>
                                </div>
                                <h3 className="text-base font-extrabold text-logo-blue mb-2">Pengajuan Proposal &amp; Charter</h3>
                                <p className="text-xs text-slate-600 leading-relaxed">
                                    PO mempublikasikan kebutuhan &amp; target selesai. User mengajukan proposal berisi anggaran, durasi, jumlah tim,
                                    draf Charter, serta rancangan milestone awal.
                                </p>
                            </div>
                            <div className="mt-5 pt-4 border-t border-slate-100 flex items-center justify-between text-[11px] font-bold text-accent">
                                <span>User &rarr; Calon PM</span>
                                <FileText className="w-4 h-4 opacity-70" />
                            </div>
                        </div>

                        <div className="bg-surface rounded-2xl border border-slate-200/80 p-6 shadow-xs hover:shadow-md hover:border-accent/40 transition flex flex-col justify-between">
                            <div>
                                <div className="flex items-center justify-between mb-5">
                                    <span className="w-10 h-10 rounded-xl bg-blue-50 border border-blue-200 text-accent font-black text-sm flex items-center justify-center">
                                        02
                                    </span>
                                    <span className="px-2.5 py-0.5 rounded-full bg-slate-100 text-[10px] font-bold uppercase tracking-wider text-slate-500">
                                        Penetapan Tim
                                    </span>
                                </div>
                                <h3 className="text-base font-extrabold text-logo-blue mb-2">Penunjukan PM &amp; Rekrutmen</h3>
                                <p className="text-xs text-slate-600 leading-relaxed">
                                    PO menetapkan PM terpilih—proyek otomatis berstatus <em>On Going</em>. PM merekrut user yang sedang{' '}
                                    <em>available</em> melalui undangan kontrak kerja resmi.
                                </p>
                            </div>
                            <div className="mt-5 pt-4 border-t border-slate-100 flex items-center justify-between text-[11px] font-bold text-accent">
                                <span>PM Rekrut Anggota Available</span>
                                <Users className="w-4 h-4 opacity-70" />
                            </div>
                        </div>

                        <div className="bg-surface rounded-2xl border border-slate-200/80 p-6 shadow-xs hover:shadow-md hover:border-accent/40 transition flex flex-col justify-between">
                            <div>
                                <div className="flex items-center justify-between mb-5">
                                    <span className="w-10 h-10 rounded-xl bg-primary/10 border border-primary/20 text-primary font-black text-sm flex items-center justify-center">
                                        03
                                    </span>
                                    <span className="px-2.5 py-0.5 rounded-full bg-slate-100 text-[10px] font-bold uppercase tracking-wider text-slate-500">
                                        Eksekusi Kanban
                                    </span>
                                </div>
                                <h3 className="text-base font-extrabold text-logo-blue mb-2">Milestone, Task &amp; Bukti Progres</h3>
                                <p className="text-xs text-slate-600 leading-relaxed">
                                    PM membagi task dan target waktu pada papan Kanban. Anggota tim memperbarui progres pengerjaan secara berkala
                                    lengkap dengan bukti dokumen atau tangkapan layar.
                                </p>
                            </div>
                            <div className="mt-5 pt-4 border-t border-slate-100 flex items-center justify-between text-[11px] font-bold text-accent">
                                <span>To Do &rarr; In Progress &rarr; Done</span>
                                <CheckSquare className="w-4 h-4 opacity-70" />
                            </div>
                        </div>

                        <div className="bg-surface rounded-2xl border border-slate-200/80 p-6 shadow-xs hover:shadow-md hover:border-emerald-300 transition flex flex-col justify-between">
                            <div>
                                <div className="flex items-center justify-between mb-5">
                                    <span className="w-10 h-10 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-700 font-black text-sm flex items-center justify-center">
                                        04
                                    </span>
                                    <span className="px-2.5 py-0.5 rounded-full bg-slate-100 text-[10px] font-bold uppercase tracking-wider text-slate-500">
                                        Closing 100%
                                    </span>
                                </div>
                                <h3 className="text-base font-extrabold text-logo-blue mb-2">Pengajuan &amp; Pengesahan BAST</h3>
                                <p className="text-xs text-slate-600 leading-relaxed">
                                    Pengajuan BAST terbuka saat task mencapai 100%. Setelah PO menyahkan BAST, proyek selesai menjadi arsip resmi
                                    dan peran seluruh tim kembali siap untuk tender berikutnya.
                                </p>
                            </div>
                            <div className="mt-5 pt-4 border-t border-slate-100 flex items-center justify-between text-[11px] font-bold text-emerald-700">
                                <span>Proyek Selesai &amp; Arsip Terjaga</span>
                                <CheckCircle2 className="w-4 h-4 opacity-80" />
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            {/* PROYEK OPEN BIDDING AKTIF */}
            <section id="proyek-terbuka" className="py-16 md:py-20 bg-surface border-y border-slate-200/80">
                <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                    <div className="flex flex-col md:flex-row md:items-end justify-between gap-4 mb-10">
                        <div>
                            <span className="inline-flex items-center gap-1.5 px-3 py-1 rounded-md bg-brand-orange-light text-brand-orange text-xs font-extrabold uppercase tracking-wider mb-3 border border-brand-orange/30">
                                <span className="w-1.5 h-1.5 rounded-full bg-brand-orange animate-pulse" />
                                Tender Proyek Tersedia
                            </span>
                            <h2 className="text-2xl sm:text-3xl font-black text-logo-blue tracking-tight">Proyek Open Bidding Terbaru</h2>
                            <p className="text-sm text-slate-600 mt-1.5 max-w-2xl">
                                Ringkasan proyek yang sedang dibuka oleh Project Owner. Masuk ke sistem untuk meninjau spesifikasi lengkap atau
                                mengajukan proposal tim Anda.
                            </p>
                        </div>

                        <Link
                            href={user ? '/projects?status=open_bidding' : '/login'}
                            className="px-4 py-2.5 rounded-lg bg-page hover:bg-slate-200/80 border border-slate-200 text-logo-blue font-bold text-xs transition inline-flex items-center gap-2 shrink-0 self-start md:self-auto"
                        >
                            <span>Lihat Semua Proyek</span>
                            <ChevronRight className="w-3.5 h-3.5" />
                        </Link>
                    </div>

                    {openProjects.length > 0 ? (
                        <div className="grid grid-cols-1 md:grid-cols-3 gap-6">
                            {openProjects.map((project) => (
                                <div
                                    key={project.id}
                                    className="bg-page rounded-2xl border border-slate-200/90 overflow-hidden flex flex-col justify-between hover:border-accent/50 hover:shadow-md transition group"
                                >
                                    <div className="h-1 bg-gradient-to-r from-primary via-accent to-brand-orange" />
                                    <div className="p-6 flex-1 flex flex-col justify-between">
                                        <div>
                                            <div className="flex items-center justify-between gap-2 mb-3.5">
                                                <span className="px-2.5 py-1 rounded-md bg-blue-100 text-accent text-[11px] font-extrabold uppercase tracking-wider">
                                                    Open Bidding
                                                </span>
                                                {project.bidding_deadline_label && (
                                                    <span
                                                        className={`text-[11px] font-bold ${
                                                            project.is_deadline_urgent ? 'text-rose-600' : 'text-slate-500'
                                                        }`}
                                                    >
                                                        Tutup: {project.bidding_deadline_label}
                                                    </span>
                                                )}
                                            </div>

                                            <h3 className="text-base font-extrabold text-logo-blue leading-snug mb-2 group-hover:text-accent transition">
                                                {project.title}
                                            </h3>
                                            <p className="text-xs text-slate-600 leading-relaxed line-clamp-3 mb-5">{project.description}</p>
                                        </div>

                                        <div className="pt-4 border-t border-slate-200/80 space-y-3">
                                            <div className="flex items-center justify-between text-[11px] text-slate-500">
                                                <span>
                                                    PO: <strong className="text-text-main">{project.po_name}</strong>
                                                </span>
                                                {project.target_end_date_label && (
                                                    <span>
                                                        Target: <strong className="text-text-main">{project.target_end_date_label}</strong>
                                                    </span>
                                                )}
                                            </div>

                                            <Link
                                                href={user ? `/projects/${project.id}` : '/login'}
                                                className="w-full py-2.5 px-4 rounded-xl bg-accent hover:bg-accent-hover active:scale-[0.98] text-white font-bold text-xs transition flex items-center justify-center gap-2 shadow-xs"
                                            >
                                                <span>
                                                    {!user
                                                        ? 'Masuk untuk Mengajukan Bid'
                                                        : project.can_submit_bidding
                                                        ? 'Lihat Detail & Ajukan Bid'
                                                        : 'Lihat Detail Proyek'}
                                                </span>
                                                <ChevronRight className="w-3.5 h-3.5" />
                                            </Link>
                                        </div>
                                    </div>
                                </div>
                            ))}
                        </div>
                    ) : (
                        <div className="bg-page rounded-2xl border border-dashed border-slate-300 p-10 text-center">
                            <div className="w-12 h-12 rounded-xl bg-blue-50 text-accent mx-auto flex items-center justify-center mb-3 border border-blue-100">
                                <ClipboardList className="w-6 h-6" />
                            </div>
                            <h3 className="text-base font-extrabold text-logo-blue">Belum Ada Proyek Open Bidding Saat Ini</h3>
                            <p className="text-xs text-slate-500 mt-1 max-w-md mx-auto">
                                Project Owner belum membuka penawaran proyek baru. Anda tetap dapat masuk ke sistem untuk memantau proyek berjalan
                                atau meninjau portofolio arsip.
                            </p>
                            <div className="mt-4">
                                <Link
                                    href={user ? '/dashboard' : '/login'}
                                    className="inline-flex items-center gap-2 px-5 py-2.5 rounded-lg bg-accent hover:bg-accent-hover text-white font-bold text-xs transition"
                                >
                                    <span>{user ? 'Buka Dashboard' : 'Masuk ke Sistem'}</span>
                                    <span>&rarr;</span>
                                </Link>
                            </div>
                        </div>
                    )}
                </div>
            </section>

            {/* PERAN DINAMIS */}
            <section id="peran-dinamis" className="py-16 md:py-20">
                <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-14">
                    <div className="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
                        <div className="lg:col-span-5 space-y-4">
                            <span className="inline-block px-3 py-1 rounded-md bg-emerald-50 text-emerald-700 text-xs font-extrabold uppercase tracking-wider border border-emerald-200/70">
                                Arsitektur Peran Dinamis
                            </span>
                            <h2 className="text-2xl sm:text-3xl font-black text-logo-blue tracking-tight">
                                Satu Akun User, Peran Menyesuaikan Proyek Aktif
                            </h2>
                            <p className="text-sm text-slate-600 leading-relaxed">
                                Tidak ada peran kaku bagi mahasiswa. Sistem otomatis menaikkan peran saat Anda memenangkan tender atau menerima
                                kontrak tim, lalu mengembalikannya ke <strong>User</strong> setelah BAST disahkan.
                            </p>

                            <div className="grid grid-cols-2 gap-2.5 pt-2" role="tablist" aria-label="Pilih Peran Sistem">
                                {Object.entries(ROLE_TABS).map(([key, cfg]) => {
                                    const active = activeRole === key;
                                    return (
                                        <button
                                            key={key}
                                            type="button"
                                            onClick={() => setActiveRole(key)}
                                            className={`px-3.5 py-2.5 rounded-xl border text-left text-xs font-bold transition cursor-pointer ${
                                                active
                                                    ? 'bg-primary text-white border-primary shadow-xs'
                                                    : 'bg-surface text-logo-blue border-slate-200 hover:border-accent/50'
                                            }`}
                                        >
                                            <span className={`block text-[10px] uppercase ${active ? 'opacity-80' : 'text-slate-400'}`}>
                                                {cfg.shortLabel}
                                            </span>
                                            <span>{cfg.tabTitle}</span>
                                        </button>
                                    );
                                })}
                            </div>
                        </div>

                        <div className="lg:col-span-7 bg-surface rounded-2xl border border-slate-200/80 p-6 sm:p-8 shadow-xs space-y-4">
                            <div className="flex items-center gap-3">
                                <span
                                    className={`w-11 h-11 rounded-xl font-black text-sm flex items-center justify-center border ${currentRoleInfo.badgeClass}`}
                                >
                                    {currentRoleInfo.badge}
                                </span>
                                <div>
                                    <h3 className="text-lg font-extrabold text-logo-blue">{currentRoleInfo.heading}</h3>
                                    <p className="text-xs text-slate-500">{currentRoleInfo.subheading}</p>
                                </div>
                            </div>
                            <p className="text-sm text-slate-600 leading-relaxed">{currentRoleInfo.description}</p>
                            <div className="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-2 text-xs">
                                {currentRoleInfo.bullets.map((b, i) => (
                                    <div key={i} className="p-3 rounded-xl bg-page border border-slate-200/70 font-semibold text-text-main">
                                        {b}
                                    </div>
                                ))}
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            {/* FINAL CTA BANNER */}
            <section className="pb-16 md:pb-20">
                <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                    <div className="bg-gradient-to-r from-primary-dark via-primary to-logo-blue rounded-3xl p-8 md:p-12 text-white relative overflow-hidden shadow-xl">
                        <div className="absolute -right-16 -bottom-16 w-72 h-72 bg-accent/30 rounded-full blur-3xl pointer-events-none" />
                        <div className="relative z-10 flex flex-col lg:flex-row lg:items-center justify-between gap-6">
                            <div className="max-w-2xl">
                                <span className="inline-block px-3 py-1 rounded-md bg-white/10 text-blue-200 text-[11px] font-bold uppercase tracking-wider mb-3">
                                    Siap Mengelola Proyek TEFA?
                                </span>
                                <h2 className="text-2xl sm:text-3xl font-black text-white leading-tight">
                                    Mulai Pengajuan Bidding atau Kelola Proyek Aktif Anda di DISVA
                                </h2>
                                <p className="text-xs sm:text-sm text-blue-100/90 mt-2 leading-relaxed">
                                    Daftar akun user untuk mengikuti tender terbuka sebagai calon Project Manager atau bergabung bersama tim
                                    pengembang proyek vokasi.
                                </p>
                            </div>

                            <div className="flex flex-wrap items-center gap-3 shrink-0">
                                {user ? (
                                    <Link
                                        href="/dashboard"
                                        className="px-6 py-3 rounded-xl bg-brand-orange hover:bg-brand-orange-hover active:scale-[0.98] text-white font-extrabold text-sm shadow-md transition inline-flex items-center gap-2"
                                    >
                                        <span>Buka Dashboard Saya</span>
                                        <span>&rarr;</span>
                                    </Link>
                                ) : (
                                    <>
                                        <Link
                                            href="/login"
                                            className="px-6 py-3 rounded-xl bg-brand-orange hover:bg-brand-orange-hover active:scale-[0.98] text-white font-extrabold text-sm shadow-md transition inline-flex items-center gap-2"
                                        >
                                            <span>Masuk ke Sistem</span>
                                            <span>&rarr;</span>
                                        </Link>
                                        <Link
                                            href="/register"
                                            className="px-5 py-3 rounded-xl bg-white text-primary hover:bg-blue-50 font-extrabold text-sm transition"
                                        >
                                            Daftar Akun
                                        </Link>
                                    </>
                                )}
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            {/* FOOTER */}
            <footer className="bg-surface border-t border-slate-200/80 py-8">
                <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col sm:flex-row items-center justify-between gap-4 text-xs text-slate-500">
                    <div className="flex items-center gap-2.5">
                        <DisvaLogo size="w-7 h-7" rounded="rounded-md" padding="p-0.5" />
                        <span>
                            <strong className="text-logo-blue">DISVA</strong> &mdash; Sistem Informasi Manajemen Proyek Digital Solution Vokasi
                            Unesa
                        </span>
                    </div>
                    <div className="flex items-center gap-5 font-semibold">
                        <span>&copy; {new Date().getFullYear()} DISVA</span>
                    </div>
                </div>
            </footer>
        </div>
    );
}
