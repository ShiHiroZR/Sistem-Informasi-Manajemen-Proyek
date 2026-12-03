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
            'Memimpin jalannya proyek aktif: merekrut user yang sedang available melalui kontrak digital, menyusun baseline jadwal dan task proyek, mengajukan Change Request, hingga menyerahkan BAST saat progres mencapai 100%.',
        bullets: ['Rekrut anggota tim & bagi task di papan jadwal', 'Ajukan BAST saat progres 100%'],
    },
    tim: {
        shortLabel: 'Kontrak Aktif',
        tabTitle: 'Anggota Tim',
        badge: 'TIM',
        badgeClass: 'bg-blue-50 text-accent border-blue-200',
        heading: 'Anggota Tim Pengembang',
        subheading: 'Otomatis aktif setelah menyetujui undangan & kontrak kerja PM',
        description:
            'Fokus mengeksekusi task yang ditugaskan di papan jadwal, memperbarui persentase progres beserta bukti lampiran gambar/dokumen, berdiskusi lintas tim, serta memantau tender terbuka tanpa konflik jadwal proyek aktif.',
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
            'Membuat spesifikasi kebutuhan proyek dan tenggat bidding, membandingkan penawaran pada Tender Evaluation Board, memantau progres papan jadwal secara real-time, menyetujui Change Request, hingga mengesahkan BAST akhir.',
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

    const scrollToSection = (e, sectionId) => {
        e.preventDefault();
        setMobileMenuOpen(false);
        const target = document.getElementById(sectionId);
        if (!target) return;

        const headerOffset = 76;
        const startY = window.scrollY;
        const targetY = Math.max(0, target.getBoundingClientRect().top + startY - headerOffset);
        const distance = targetY - startY;
        const duration = 500;
        const startTime = performance.now();

        const easeOutCubic = (t) => 1 - Math.pow(1 - t, 3);

        const step = (now) => {
            const elapsed = now - startTime;
            const progress = Math.min(elapsed / duration, 1);
            window.scrollTo({ top: startY + distance * easeOutCubic(progress), behavior: 'instant' });
            if (progress < 1) {
                window.requestAnimationFrame(step);
            } else {
                window.history.replaceState(null, '', `#${sectionId}`);
            }
        };

        window.requestAnimationFrame(step);
    };

    const currentRoleInfo = ROLE_TABS[activeRole];

    return (
        <div className="bg-page text-text-main font-sans antialiased selection:bg-accent selection:text-white min-h-screen">
            <Head title="DISVA — SIM Manajemen Proyek TEFA & Vokasi Unesa" />

            {/* NAVBAR PUBLIK */}
            <header className="sticky top-0 z-50 bg-surface/90 backdrop-blur-md border-b border-slate-200/80">
                <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                    <div className="h-16 flex items-center justify-between gap-4">
                        <Link href="/" className="flex items-center gap-3 group shrink-0">
                            <DisvaLogo size="w-9 h-9" rounded="rounded-[8px]" />
                            <div>
                                <span className="block font-display text-base font-bold tracking-tight text-logo-navy leading-none">
                                    SIM Proyek
                                </span>
                            </div>
                        </Link>

                        <nav className="hidden md:flex items-center gap-1 bg-page px-1.5 py-1 rounded-[8px] border border-border text-[13px] font-medium text-text-muted">
                            <a
                                href="#alur-kerja"
                                onClick={(e) => scrollToSection(e, 'alur-kerja')}
                                className="px-3 py-1.5 rounded-[6px] hover:bg-surface hover:text-primary transition"
                            >
                                Alur Kerja
                            </a>
                            <a
                                href="#proyek-terbuka"
                                onClick={(e) => scrollToSection(e, 'proyek-terbuka')}
                                className="px-3 py-1.5 rounded-[6px] hover:bg-surface hover:text-primary transition"
                            >
                                Open Bidding
                            </a>
                            <a
                                href="#peran-dinamis"
                                onClick={(e) => scrollToSection(e, 'peran-dinamis')}
                                className="px-3 py-1.5 rounded-[6px] hover:bg-surface hover:text-primary transition"
                            >
                                Peran Dinamis
                            </a>
                        </nav>

                        <div className="flex items-center gap-2.5 shrink-0">
                            {user ? (
                                <>
                                    <div className="hidden sm:inline-flex items-center gap-2 px-3 py-1.5 rounded-full bg-page border border-border text-xs font-medium text-text-main">
                                        <span className="w-5 h-5 rounded-full bg-brand text-white text-[10px] font-medium flex items-center justify-center uppercase">
                                            {user.name.slice(0, 2)}
                                        </span>
                                        <span className="max-w-[130px] truncate">{user.name}</span>
                                    </div>
                                    <Link
                                        href="/dashboard"
                                        className="genesis-btn-primary px-4 py-2 text-[13px] inline-flex items-center gap-1.5"
                                    >
                                        <span>Buka Dashboard</span>
                                        <ChevronRight className="w-3.5 h-3.5" />
                                    </Link>
                                </>
                            ) : (
                                <>
                                    <Link
                                        href="/login"
                                        className="px-3.5 py-2 rounded-[6px] border border-border bg-surface hover:bg-page text-text-main font-medium text-[13px] transition"
                                    >
                                        Masuk
                                    </Link>
                                    <Link
                                        href="/register"
                                        className="genesis-btn-primary px-4 py-2 text-[13px] hidden sm:inline-flex items-center gap-1.5"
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
                                className="md:hidden p-2 rounded-[6px] text-text-muted hover:bg-page transition cursor-pointer"
                            >
                                <Menu className="w-5 h-5" />
                            </button>
                        </div>
                    </div>

                    {mobileMenuOpen && (
                        <div className="md:hidden pb-4 pt-2 border-t border-border space-y-1 text-[13px] font-medium text-text-main">
                            <a
                                href="#alur-kerja"
                                onClick={(e) => scrollToSection(e, 'alur-kerja')}
                                className="block px-3 py-2 rounded-[6px] hover:bg-page"
                            >
                                Alur Kerja
                            </a>
                            <a
                                href="#proyek-terbuka"
                                onClick={(e) => scrollToSection(e, 'proyek-terbuka')}
                                className="block px-3 py-2 rounded-[6px] hover:bg-page"
                            >
                                Proyek Open Bidding
                            </a>
                            <a
                                href="#peran-dinamis"
                                onClick={(e) => scrollToSection(e, 'peran-dinamis')}
                                className="block px-3 py-2 rounded-[6px] hover:bg-page"
                            >
                                Peran Dinamis
                            </a>
                            {!user && (
                                <Link href="/register" className="block px-3 py-2 rounded-[6px] bg-[#0554F2]/[0.08] text-primary">
                                    Daftar Akun User &rarr;
                                </Link>
                            )}
                        </div>
                    )}
                </div>
            </header>

            {/* HERO SECTION — SOLID #151098 + DOT GRID */}
            <section className="relative overflow-hidden genesis-dot-grid text-white">
                <div className="max-w-[1280px] mx-auto px-6 py-14 md:py-20 relative z-10">
                    <div className="grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-12 items-center">
                        <div className="lg:col-span-7 space-y-6">
                            <div className="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-white/10 border border-white/20 text-xs font-medium text-white/90">
                                <span className="w-2 h-2 rounded-full bg-warning animate-pulse" />
                                <span>Digital Solution Vokasi Unesa &bull; Teaching Factory</span>
                            </div>

                            <h1 className="font-display text-3xl sm:text-5xl lg:text-[3.5rem] font-bold leading-[1.06] tracking-[-0.03em] text-white">
                                Kelola Proyek Industri Kampus dari <span className="text-warning">Open Bidding</span> hingga Serah Terima.
                            </h1>

                            <p className="text-[15px] text-white/85 leading-relaxed max-w-2xl">
                                <strong className="font-medium text-white">DISVA SIM Manajemen Proyek</strong> menyatukan tender proyek dosen &amp; mitra,
                                pengajuan proposal dan Project Charter, rekrutmen tim berbasis kontrak digital, papan jadwal milestone, hingga
                                pengesahan BAST yang terukur 100%.
                            </p>

                            <div className="flex flex-wrap items-center gap-3 pt-1">
                                {user ? (
                                    <>
                                        <Link
                                            href="/dashboard"
                                            className="genesis-btn-primary px-6 py-3 text-sm inline-flex items-center gap-2"
                                        >
                                            <span>Masuk ke Dashboard</span>
                                            <ArrowRight className="w-4 h-4" />
                                        </Link>
                                        <Link
                                            href="/projects"
                                            className="px-5 py-3 rounded-[6px] bg-transparent hover:bg-white/10 border border-white/30 text-white font-medium text-sm transition"
                                        >
                                            Jelajahi Proyek
                                        </Link>
                                    </>
                                ) : (
                                    <>
                                        <Link
                                            href="/login"
                                            className="genesis-btn-primary px-6 py-3 text-sm inline-flex items-center gap-2"
                                        >
                                            <span>Masuk ke Sistem</span>
                                            <ArrowRight className="w-4 h-4" />
                                        </Link>
                                        <Link
                                            href="/register"
                                            className="px-5 py-3 rounded-[6px] bg-transparent hover:bg-white/10 border border-white/30 text-white font-medium text-sm transition"
                                        >
                                            Daftar Sebagai User
                                        </Link>
                                    </>
                                )}
                                <a
                                    href="#proyek-terbuka"
                                    onClick={(e) => scrollToSection(e, 'proyek-terbuka')}
                                    className="px-3.5 py-3 text-[13px] font-medium text-white/80 hover:text-white transition inline-flex items-center gap-1.5"
                                >
                                    <span>Lihat Tender Aktif</span>
                                    <ChevronDown className="w-3.5 h-3.5" />
                                </a>
                            </div>

                            <div className="pt-6 border-t border-white/15 grid grid-cols-2 sm:grid-cols-4 gap-3">
                                <div className="bg-white/10 rounded-[8px] px-4 py-3 border border-white/15">
                                    <p className="font-display text-2xl font-bold text-white leading-none">{stats.total_projects ?? 0}</p>
                                    <p className="text-[12px] font-medium text-white/75 mt-1">Total Proyek</p>
                                </div>
                                <div className="bg-white/10 rounded-[8px] px-4 py-3 border border-white/15">
                                    <p className="font-display text-2xl font-bold text-warning leading-none">{stats.open_bidding ?? 0}</p>
                                    <p className="text-[12px] font-medium text-white/75 mt-1">Open Bidding</p>
                                </div>
                                <div className="bg-white/10 rounded-[8px] px-4 py-3 border border-white/15">
                                    <p className="font-display text-2xl font-bold text-emerald-300 leading-none">{stats.on_going ?? 0}</p>
                                    <p className="text-[12px] font-medium text-white/75 mt-1">Sedang Berjalan</p>
                                </div>
                                <div className="bg-white/10 rounded-[8px] px-4 py-3 border border-white/15">
                                    <p className="font-display text-2xl font-bold text-white leading-none">{stats.total_users ?? 0}</p>
                                    <p className="text-[12px] font-medium text-white/75 mt-1">Pengguna Aktif</p>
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
                                className="relative rounded-[12px] border border-white/20 shadow-lg overflow-hidden bg-brand group select-none"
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
                                                    <div className="absolute inset-x-0 bottom-0 p-4 sm:p-5 bg-black/65 border-t border-white/10">
                                                        <span className="inline-block px-2.5 py-0.5 rounded-full bg-warning text-white text-[10px] font-medium uppercase tracking-wider">
                                                            {slide.badge}
                                                        </span>
                                                        <p className="font-display text-sm sm:text-base font-bold text-white mt-1.5">
                                                            {slide.title}
                                                        </p>
                                                    </div>
                                                </div>
                                            ))}
                                        </div>
                                    ) : (
                                        <div className="w-full h-full flex flex-col items-center justify-center p-8 text-center bg-brand text-white/80">
                                            <ImageIcon className="w-12 h-12 text-white/50 mb-3" />
                                            <p className="font-display text-sm font-bold text-white">Pratinjau Sistem DISVA</p>
                                            <p className="text-xs text-white/75 mt-1">
                                                Tambahkan gambar ke <code className="font-mono px-1.5 py-0.5 rounded-[4px] bg-white/10">public/images/landing</code>
                                            </p>
                                        </div>
                                    )}

                                    {slidesCount > 1 && (
                                        <>
                                            <button
                                                type="button"
                                                onClick={() => goToSlide(slideIdx - 1)}
                                                aria-label="Gambar sebelumnya"
                                                className="absolute left-3 top-1/2 -translate-y-1/2 w-9 h-9 rounded-full bg-black/55 hover:bg-primary text-white border border-white/20 flex items-center justify-center opacity-85 sm:opacity-0 sm:group-hover:opacity-100 transition cursor-pointer"
                                            >
                                                <ChevronLeft className="w-4 h-4" />
                                            </button>
                                            <button
                                                type="button"
                                                onClick={() => goToSlide(slideIdx + 1)}
                                                aria-label="Gambar berikutnya"
                                                className="absolute right-3 top-1/2 -translate-y-1/2 w-9 h-9 rounded-full bg-black/55 hover:bg-primary text-white border border-white/20 flex items-center justify-center opacity-85 sm:opacity-0 sm:group-hover:opacity-100 transition cursor-pointer"
                                            >
                                                <ChevronRight className="w-4 h-4" />
                                            </button>
                                            <div className="absolute top-3.5 right-3.5 px-2.5 py-1 rounded-full bg-black/60 border border-white/15 text-[11px] font-medium text-white">
                                                {slideIdx + 1} / {slidesCount}
                                            </div>
                                        </>
                                    )}
                                </div>

                                {slidesCount > 1 && (
                                    <div className="px-4 py-2.5 bg-brand border-t border-white/15 flex items-center justify-between gap-3">
                                        <div className="flex items-center gap-1.5">
                                            {heroSlides.map((_, idx) => (
                                                <button
                                                    key={idx}
                                                    type="button"
                                                    onClick={() => goToSlide(idx)}
                                                    aria-label={`Lihat slide ${idx + 1}`}
                                                    className={`h-2 rounded-full transition-all duration-300 cursor-pointer ${idx === slideIdx ? 'w-6 bg-warning' : 'w-2 bg-white/35 hover:bg-white/60'
                                                        }`}
                                                />
                                            ))}
                                        </div>
                                        <span className="text-[11px] font-medium text-white/75">Geser atau klik untuk pratinjau</span>
                                    </div>
                                )}
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            {/* ALUR KERJA END-TO-END */}
            <section id="alur-kerja" className="py-12 md:py-16 scroll-mt-20">
                <div className="max-w-[1280px] mx-auto px-6">
                    <div className="flex flex-col md:flex-row md:items-end justify-between gap-4 mb-10">
                        <div className="max-w-2xl">
                            <span className="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-slate-100 border border-border text-text-muted text-[11px] font-medium uppercase tracking-wider mb-3">
                                Alur Sistem Terintegrasi
                            </span>
                            <h2 className="font-display text-2xl sm:text-[32px] font-bold text-text-main leading-tight">
                                4 Tahapan Terstruktur dari Bidding hingga BAST
                            </h2>
                            <p className="text-[15px] text-text-muted mt-2 leading-relaxed">
                                Tata kelola proyek TEFA yang transparan dan terstandar sehingga dosen pembimbing/mitra (PO), Project Manager, dan
                                anggota tim bekerja secara akuntabel.
                            </p>
                        </div>
                        <span className="text-[11px] font-medium text-neutral uppercase tracking-wider hidden md:block">End-to-End Governance</span>
                    </div>

                    <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
                        <div className="genesis-card-interactive p-6 flex flex-col justify-between">
                            <div>
                                <div className="flex items-center justify-between mb-5">
                                    <span className="w-10 h-10 rounded-[8px] bg-amber-50 border border-warning/30 text-warning font-display font-bold text-sm flex items-center justify-center">
                                        01
                                    </span>
                                    <span className="px-2.5 py-0.5 rounded-full bg-slate-100 border border-border text-[11px] font-medium uppercase tracking-wider text-text-muted">
                                        Open Bidding
                                    </span>
                                </div>
                                <h3 className="font-display text-base font-bold text-text-main mb-2">Pengajuan Proposal &amp; Charter</h3>
                                <p className="text-[13px] text-text-muted leading-relaxed">
                                    PO mempublikasikan kebutuhan &amp; target selesai. User mengajukan proposal berisi anggaran, durasi, jumlah tim,
                                    draf Charter, serta rancangan milestone awal.
                                </p>
                            </div>
                            <div className="mt-5 pt-4 border-t border-border flex items-center justify-between text-[12px] font-medium text-primary">
                                <span>User &rarr; Calon PM</span>
                                <FileText className="w-4 h-4 opacity-80" />
                            </div>
                        </div>

                        <div className="genesis-card-interactive p-6 flex flex-col justify-between">
                            <div>
                                <div className="flex items-center justify-between mb-5">
                                    <span className="w-10 h-10 rounded-[8px] bg-[#0554F2]/[0.08] border border-primary/20 text-primary font-display font-bold text-sm flex items-center justify-center">
                                        02
                                    </span>
                                    <span className="px-2.5 py-0.5 rounded-full bg-slate-100 border border-border text-[11px] font-medium uppercase tracking-wider text-text-muted">
                                        Penetapan Tim
                                    </span>
                                </div>
                                <h3 className="font-display text-base font-bold text-text-main mb-2">Penunjukan PM &amp; Rekrutmen</h3>
                                <p className="text-[13px] text-text-muted leading-relaxed">
                                    PO menetapkan PM terpilih—proyek otomatis berstatus <em>On Going</em>. PM merekrut user yang sedang{' '}
                                    <em>available</em> melalui undangan kontrak kerja resmi.
                                </p>
                            </div>
                            <div className="mt-5 pt-4 border-t border-border flex items-center justify-between text-[12px] font-medium text-primary">
                                <span>PM Rekrut Anggota Available</span>
                                <Users className="w-4 h-4 opacity-80" />
                            </div>
                        </div>

                        <div className="genesis-card-interactive p-6 flex flex-col justify-between">
                            <div>
                                <div className="flex items-center justify-between mb-5">
                                    <span className="w-10 h-10 rounded-[8px] bg-[#0554F2]/[0.08] border border-primary/20 text-primary font-display font-bold text-sm flex items-center justify-center">
                                        03
                                    </span>
                                    <span className="px-2.5 py-0.5 rounded-full bg-slate-100 border border-border text-[11px] font-medium uppercase tracking-wider text-text-muted">
                                        Eksekusi Jadwal
                                    </span>
                                </div>
                                <h3 className="font-display text-base font-bold text-text-main mb-2">Milestone, Task &amp; Bukti Progres</h3>
                                <p className="text-[13px] text-text-muted leading-relaxed">
                                    PM membagi task dan target waktu pada papan jadwal. Anggota tim memperbarui progres pengerjaan secara berkala
                                    lengkap dengan bukti dokumen atau tangkapan layar.
                                </p>
                            </div>
                            <div className="mt-5 pt-4 border-t border-border flex items-center justify-between text-[12px] font-medium text-primary">
                                <span>To Do &rarr; In Progress &rarr; Done</span>
                                <CheckSquare className="w-4 h-4 opacity-80" />
                            </div>
                        </div>

                        <div className="genesis-card-interactive p-6 flex flex-col justify-between">
                            <div>
                                <div className="flex items-center justify-between mb-5">
                                    <span className="w-10 h-10 rounded-[8px] bg-emerald-50 border border-success/30 text-emerald-700 font-display font-bold text-sm flex items-center justify-center">
                                        04
                                    </span>
                                    <span className="px-2.5 py-0.5 rounded-full bg-slate-100 border border-border text-[11px] font-medium uppercase tracking-wider text-text-muted">
                                        Closing 100%
                                    </span>
                                </div>
                                <h3 className="font-display text-base font-bold text-text-main mb-2">Pengajuan &amp; Pengesahan BAST</h3>
                                <p className="text-[13px] text-text-muted leading-relaxed">
                                    Pengajuan BAST terbuka saat task mencapai 100%. Setelah PO mengesahkan BAST, proyek selesai menjadi arsip resmi
                                    dan peran seluruh tim kembali siap untuk tender berikutnya.
                                </p>
                            </div>
                            <div className="mt-5 pt-4 border-t border-border flex items-center justify-between text-[12px] font-medium text-emerald-700">
                                <span>Proyek Selesai &amp; Arsip Terjaga</span>
                                <CheckCircle2 className="w-4 h-4 opacity-80" />
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            {/* PROYEK OPEN BIDDING AKTIF */}
            <section id="proyek-terbuka" className="py-12 md:py-16 bg-surface border-y border-border scroll-mt-20">
                <div className="max-w-[1280px] mx-auto px-6">
                    <div className="flex flex-col md:flex-row md:items-end justify-between gap-4 mb-10">
                        <div>
                            <span className="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-amber-50 text-amber-800 text-[11px] font-medium uppercase tracking-wider mb-3 border border-warning/30">
                                <span className="w-1.5 h-1.5 rounded-full bg-warning animate-pulse" />
                                Tender Proyek Tersedia
                            </span>
                            <h2 className="font-display text-2xl sm:text-[32px] font-bold text-text-main leading-tight">Proyek Open Bidding Terbaru</h2>
                            <p className="text-[15px] text-text-muted mt-1.5 max-w-2xl">
                                Ringkasan proyek yang sedang dibuka oleh Project Owner. Masuk ke sistem untuk meninjau spesifikasi lengkap atau
                                mengajukan proposal tim Anda.
                            </p>
                        </div>

                        <Link
                            href={user ? '/projects?status=open_bidding' : '/login'}
                            className="px-4 py-2 rounded-[6px] bg-surface hover:bg-page border border-border text-text-main font-medium text-[13px] transition inline-flex items-center gap-2 shrink-0 self-start md:self-auto"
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
                                    className="genesis-card-interactive bg-surface flex flex-col justify-between group"
                                >
                                    <div className="p-6 flex-1 flex flex-col justify-between">
                                        <div>
                                            <div className="flex items-center justify-between gap-2 mb-3.5">
                                                <span className="px-2.5 py-0.5 rounded-full bg-amber-50 border border-warning/30 text-amber-800 text-[11px] font-medium uppercase tracking-wider">
                                                    Open Bidding
                                                </span>
                                                {project.bidding_deadline_label && (
                                                    <span
                                                        className={`text-[12px] font-medium ${project.is_deadline_urgent ? 'text-error' : 'text-text-muted'
                                                            }`}
                                                    >
                                                        Tutup: {project.bidding_deadline_label}
                                                    </span>
                                                )}
                                            </div>

                                            <h3 className="font-display text-base font-bold text-text-main leading-snug mb-2 group-hover:text-primary transition">
                                                {project.title}
                                            </h3>
                                            <p className="text-[13px] text-text-muted leading-relaxed line-clamp-3 mb-5">{project.description}</p>
                                        </div>

                                        <div className="pt-4 border-t border-border space-y-3">
                                            <div className="flex items-center justify-between text-[12px] text-text-muted">
                                                <span>
                                                    PO: <strong className="text-text-main font-medium">{project.po_name}</strong>
                                                </span>
                                                {project.target_end_date_label && (
                                                    <span>
                                                        Target: <strong className="text-text-main font-medium">{project.target_end_date_label}</strong>
                                                    </span>
                                                )}
                                            </div>

                                            <Link
                                                href={user ? `/projects/${project.id}` : '/login'}
                                                className="genesis-btn-primary w-full py-2.5 px-4 text-[13px] flex items-center justify-center gap-2"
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
                        <div className="bg-page rounded-[12px] border border-dashed border-border p-10 text-center">
                            <div className="w-11 h-11 rounded-[8px] bg-surface text-neutral mx-auto flex items-center justify-center mb-3 border border-border">
                                <ClipboardList className="w-5 h-5" />
                            </div>
                            <h3 className="font-display text-base font-bold text-text-main">Belum Ada Proyek Open Bidding Saat Ini</h3>
                            <p className="text-[13px] text-text-muted mt-1 max-w-md mx-auto">
                                Project Owner belum membuka penawaran proyek baru. Anda tetap dapat masuk ke sistem untuk memantau proyek berjalan
                                atau meninjau portofolio arsip.
                            </p>
                            <div className="mt-4">
                                <Link
                                    href={user ? '/dashboard' : '/login'}
                                    className="genesis-btn-primary inline-flex items-center gap-2 px-5 py-2.5 text-[13px]"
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
            <section id="peran-dinamis" className="py-12 md:py-16 scroll-mt-20">
                <div className="max-w-[1280px] mx-auto px-6 space-y-12">
                    <div className="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
                        <div className="lg:col-span-5 space-y-4">
                            <span className="inline-block px-3 py-1 rounded-full bg-slate-100 text-text-muted text-[11px] font-medium uppercase tracking-wider border border-border">
                                Arsitektur Peran Dinamis
                            </span>
                            <h2 className="font-display text-2xl sm:text-[32px] font-bold text-text-main leading-tight">
                                Satu Akun User, Peran Menyesuaikan Proyek Aktif
                            </h2>
                            <p className="text-[15px] text-text-muted leading-relaxed">
                                Tidak ada peran kaku bagi mahasiswa. Sistem otomatis menaikkan peran saat Anda memenangkan tender atau menerima
                                kontrak tim, lalu mengembalikannya ke <strong className="font-medium text-text-main">User</strong> setelah BAST disahkan.
                            </p>

                            <div className="grid grid-cols-2 gap-2.5 pt-2" role="tablist" aria-label="Pilih Peran Sistem">
                                {Object.entries(ROLE_TABS).map(([key, cfg]) => {
                                    const active = activeRole === key;
                                    return (
                                        <button
                                            key={key}
                                            type="button"
                                            onClick={() => setActiveRole(key)}
                                            className={`px-3.5 py-2.5 rounded-[8px] border text-left text-[13px] font-medium transition cursor-pointer ${active
                                                    ? 'bg-primary text-white border-primary'
                                                    : 'bg-surface text-text-main border-border hover:border-primary'
                                                }`}
                                        >
                                            <span className={`block text-[10px] uppercase ${active ? 'text-white/80' : 'text-neutral'}`}>
                                                {cfg.shortLabel}
                                            </span>
                                            <span>{cfg.tabTitle}</span>
                                        </button>
                                    );
                                })}
                            </div>
                        </div>

                        <div className="lg:col-span-7 genesis-card p-6 sm:p-8 space-y-4">
                            <div className="flex items-center gap-3">
                                <span
                                    className="w-11 h-11 rounded-[8px] bg-page border border-border text-text-main font-display font-bold text-sm flex items-center justify-center"
                                >
                                    {currentRoleInfo.badge}
                                </span>
                                <div>
                                    <h3 className="font-display text-lg font-bold text-text-main">{currentRoleInfo.heading}</h3>
                                    <p className="text-[13px] text-text-muted">{currentRoleInfo.subheading}</p>
                                </div>
                            </div>
                            <p className="text-[15px] text-text-muted leading-relaxed">{currentRoleInfo.description}</p>
                            <div className="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-2 text-[13px]">
                                {currentRoleInfo.bullets.map((b, i) => (
                                    <div key={i} className="p-3 rounded-[8px] bg-page border border-border font-medium text-text-main">
                                        {b}
                                    </div>
                                ))}
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            {/* FINAL CTA BANNER — SOLID #151098 + DOT GRID */}
            <section className="pb-12 md:pb-16">
                <div className="max-w-[1280px] mx-auto px-6">
                    <div className="genesis-dot-grid rounded-[12px] p-8 md:p-12 text-white relative overflow-hidden">
                        <div className="relative z-10 flex flex-col lg:flex-row lg:items-center justify-between gap-6">
                            <div className="max-w-2xl">
                                <span className="inline-block px-3 py-1 rounded-full bg-white/10 border border-white/20 text-white/90 text-[11px] font-medium uppercase tracking-wider mb-3">
                                    Siap Mengelola Proyek?
                                </span>
                                <h2 className="font-display text-2xl sm:text-[32px] font-bold text-white leading-tight">
                                    Mulai Pengajuan Bidding atau Kelola Proyek Aktif Anda di DISVA
                                </h2>
                                <p className="text-[14px] text-white/85 mt-2 leading-relaxed">
                                    Daftar akun user untuk mengikuti tender terbuka sebagai calon Project Manager atau bergabung bersama tim
                                    pengembang proyek vokasi.
                                </p>
                            </div>

                            <div className="flex flex-wrap items-center gap-3 shrink-0">
                                {user ? (
                                    <Link
                                        href="/dashboard"
                                        className="genesis-btn-primary px-6 py-3 text-sm inline-flex items-center gap-2"
                                    >
                                        <span>Buka Dashboard Saya</span>
                                        <span>&rarr;</span>
                                    </Link>
                                ) : (
                                    <>
                                        <Link
                                            href="/login"
                                            className="genesis-btn-primary px-6 py-3 text-sm inline-flex items-center gap-2"
                                        >
                                            <span>Masuk ke Sistem</span>
                                            <span>&rarr;</span>
                                        </Link>
                                        <Link
                                            href="/register"
                                            className="px-5 py-3 rounded-[6px] bg-transparent border border-white/30 hover:bg-white/10 text-white font-medium text-sm transition"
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
            <footer className="bg-surface border-t border-border py-8">
                <div className="max-w-[1280px] mx-auto px-6 flex flex-col sm:flex-row items-center justify-between gap-4 text-[13px] text-text-muted">
                    <div className="flex items-center gap-2.5">
                        <DisvaLogo size="w-7 h-7" rounded="rounded-[6px]" padding="p-0.5" />
                        <span>
                            <strong className="font-display font-bold text-logo-navy">DISVA</strong> &mdash; Sistem Informasi Manajemen Proyek Digital Solution Vokasi
                            Unesa
                        </span>
                    </div>
                    <div className="flex items-center gap-5 font-medium">
                        <span>&copy; {new Date().getFullYear()} DISVA</span>
                    </div>
                </div>
            </footer>
        </div>
    );
}
