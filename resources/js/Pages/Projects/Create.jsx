import React from 'react';
import { Head, Link, useForm } from '@inertiajs/react';
import AppLayout from '../../Layouts/AppLayout';

export default function ProjectsCreate({ templates = [] }) {
    const { data, setData, post, processing, errors, transform } = useForm({
        title: '',
        description: '',
        requirements: '',
        target_end_date: '',
        bidding_deadline: '',
        proposal_template_file: null,
        template_id: '',
        action: 'open_bidding',
    });

    const submitWithAction = (actionValue) => {
        transform((current) => ({ ...current, action: actionValue }));
        post('/projects', { forceFormData: true });
    };

    const errorMessages = Object.values(errors);

    return (
        <AppLayout pageTitle="Buat Proyek Baru">
            <Head title="Buat Proyek Baru" />

            <div className="max-w-3xl mx-auto space-y-6">
                <div className="bg-surface p-8 rounded-xl border border-slate-200/80 shadow-xs">
                    <div className="border-b border-slate-100 pb-4 mb-6">
                        <h2 className="text-xl font-extrabold text-logo-blue">Form Pengadaan Proyek Baru (Fase 1: Bidding)</h2>
                        <p className="text-xs text-slate-500 mt-1">
                            Sebagai Product Owner, buat proyek baru, tentukan spesifikasi kebutuhan, anggaran, dan buka tender proposal untuk
                            user/calon Project Manager.
                        </p>
                    </div>

                    {errorMessages.length > 0 && (
                        <div className="mb-4 p-3 rounded-lg bg-rose-50 border border-rose-200 text-rose-800 text-xs space-y-1">
                            {errorMessages.map((err, i) => (
                                <p key={i}>• {err}</p>
                            ))}
                        </div>
                    )}

                    <form
                        onSubmit={(e) => {
                            e.preventDefault();
                            submitWithAction('open_bidding');
                        }}
                        className="space-y-5"
                    >
                        <div>
                            <label className="block text-xs font-semibold text-text-main mb-1.5">
                                Judul Proyek <span className="text-rose-500">*</span>
                            </label>
                            <input
                                type="text"
                                required
                                value={data.title}
                                onChange={(e) => setData('title', e.target.value)}
                                className="w-full px-3.5 py-2.5 rounded-md border border-slate-300 text-sm focus:border-accent focus:ring-2 focus:ring-accent/20 outline-none"
                                placeholder="Contoh: Sistem Informasi Manajemen Proyek"
                            />
                        </div>

                        <div>
                            <label className="block text-xs font-semibold text-text-main mb-1.5">
                                Deskripsi Singkat Proyek <span className="text-rose-500">*</span>
                            </label>
                            <textarea
                                rows="3"
                                required
                                value={data.description}
                                onChange={(e) => setData('description', e.target.value)}
                                className="w-full px-3.5 py-2.5 rounded-md border border-slate-300 text-sm focus:border-accent focus:ring-2 focus:ring-accent/20 outline-none leading-relaxed"
                                placeholder="Jelaskan latar belakang dan tujuan utama dibangunnya sistem ini..."
                            />
                        </div>

                        <div>
                            <label className="block text-xs font-semibold text-text-main mb-1.5">
                                Spesifikasi Kebutuhan &amp; Fitur Utama (Requirements)
                            </label>
                            <textarea
                                rows="4"
                                value={data.requirements}
                                onChange={(e) => setData('requirements', e.target.value)}
                                className="w-full px-3.5 py-2.5 rounded-md border border-slate-300 text-sm focus:border-accent focus:ring-2 focus:ring-accent/20 outline-none font-mono text-xs leading-relaxed"
                                placeholder={'- Modul Otentikasi & Autorisasi Role Pengguna\n- Manajemen Bidding & Approval Dokumen\n- Papan Penjadwalan WBS / Kanban Board'}
                            />
                            <p className="text-[11px] text-slate-400 mt-1">Gunakan poin per baris untuk mempermudah calon PM menyusun proposal.</p>
                        </div>

                        <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label className="block text-xs font-semibold text-text-main mb-1.5">
                                    Batas Akhir Proyek Harus Selesai (Target Selesai) <span className="text-rose-500">*</span>
                                </label>
                                <input
                                    type="date"
                                    required
                                    value={data.target_end_date}
                                    onChange={(e) => setData('target_end_date', e.target.value)}
                                    className="w-full px-3.5 py-2.5 rounded-md border border-slate-300 text-sm focus:border-accent focus:ring-2 focus:ring-accent/20 outline-none"
                                />
                                <p className="text-[11px] text-slate-400 mt-1">
                                    Batas waktu maksimal proyek harus diselesaikan oleh PM terpilih.
                                </p>
                            </div>

                            <div>
                                <label className="block text-xs font-semibold text-text-main mb-1.5">
                                    Batas Waktu Pengajuan Bidding Proposal
                                </label>
                                <input
                                    type="datetime-local"
                                    value={data.bidding_deadline}
                                    onChange={(e) => setData('bidding_deadline', e.target.value)}
                                    className="w-full px-3.5 py-2.5 rounded-md border border-slate-300 text-sm focus:border-accent focus:ring-2 focus:ring-accent/20 outline-none"
                                />
                                <p className="text-[11px] text-slate-400 mt-1">
                                    Batas akhir calon PM dapat mengunggah berkas proposal penawaran.
                                </p>
                            </div>
                        </div>

                        <div className="p-3.5 bg-blue-50/70 border border-blue-200 rounded-lg text-xs text-blue-900 flex items-start gap-2.5">
                            <span className="text-base">💡</span>
                            <div>
                                <span className="font-bold">Penawaran Anggaran &amp; Durasi Ditentukan Saat Bidding:</span>
                                <p className="text-[11px] text-blue-800 mt-0.5 leading-relaxed">
                                    PO tidak perlu menetapkan anggaran dan estimasi durasi hari di awal. Calon Project Manager akan mengajukan
                                    usulan anggaran, waktu pengerjaan, dan milestone yang disesuaikan dengan kebutuhan proyek.
                                </p>
                            </div>
                        </div>

                        <div className="space-y-3">
                            <div>
                                <label className="block text-xs font-semibold text-text-main mb-1.5">
                                    Unggah Template Proposal Khusus (DOCX/PDF){' '}
                                    <span className="text-accent font-semibold">(Wewenang PO)</span>
                                </label>
                                <input
                                    type="file"
                                    accept=".pdf,.doc,.docx"
                                    onChange={(e) => setData('proposal_template_file', e.target.files?.[0] || null)}
                                    className="w-full text-xs text-slate-500 file:mr-3 file:py-2 file:px-4 file:rounded-md file:border-0 file:text-xs file:font-semibold file:bg-accent file:text-white hover:file:bg-accent-hover"
                                />
                                <p className="text-[11px] text-slate-400 mt-1">
                                    Sebagai PO, Anda dapat langsung mengunggah file panduan proposal untuk proyek ini.
                                </p>
                            </div>

                            <div>
                                <label className="block text-[11px] font-semibold text-slate-500 mb-1">
                                    Atau Pilih dari Template Tersedia:
                                </label>
                                <select
                                    value={data.template_id}
                                    onChange={(e) => setData('template_id', e.target.value)}
                                    className="w-full px-3 py-2 rounded-md border border-slate-300 text-xs bg-white focus:border-accent outline-none"
                                >
                                    <option value="">-- Pilih dari Repositori Template --</option>
                                    {templates.map((tpl) => (
                                        <option key={tpl.id} value={tpl.id}>
                                            {tpl.name} ({tpl.original_name})
                                        </option>
                                    ))}
                                </select>
                            </div>
                        </div>

                        <div className="pt-5 border-t border-slate-100 flex flex-wrap items-center justify-end gap-3">
                            <Link
                                href="/projects"
                                className="px-4 py-2.5 rounded-md border border-slate-300 text-slate-700 font-bold text-xs hover:bg-slate-50 transition"
                            >
                                Batal
                            </Link>

                            <button
                                type="button"
                                disabled={processing}
                                onClick={() => submitWithAction('draft')}
                                className="px-4 py-2.5 rounded-md border border-accent text-accent hover:bg-accent/10 font-bold text-xs transition cursor-pointer"
                            >
                                Simpan Draf Saja
                            </button>

                            <button
                                type="submit"
                                disabled={processing}
                                className="px-5 py-2.5 rounded-md bg-accent hover:bg-accent-hover text-white font-bold text-xs shadow-xs transition flex items-center gap-2 cursor-pointer"
                            >
                                <span>{processing ? 'Menyimpan...' : 'Simpan & Langsung Buka Bidding →'}</span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </AppLayout>
    );
}
