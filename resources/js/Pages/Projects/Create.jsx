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
                <div className="genesis-card p-8">
                    <div className="border-b border-border pb-4 mb-6">
                        <h2 className="font-display text-xl font-bold text-text-main">Form Pengadaan Proyek Baru (Fase 1: Bidding)</h2>
                        <p className="text-[13px] text-text-muted mt-1">
                            Sebagai Product Owner, buat proyek baru, tentukan spesifikasi kebutuhan, anggaran, dan buka tender proposal untuk
                            user/calon Project Manager.
                        </p>
                    </div>

                    {errorMessages.length > 0 && (
                        <div className="mb-4 p-3 rounded-[8px] bg-rose-50 border border-error/30 text-rose-900 text-[13px] space-y-1">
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
                            <label className="block text-[13px] font-medium text-text-main mb-1.5">
                                Judul Proyek <span className="text-error">*</span>
                            </label>
                            <input
                                type="text"
                                required
                                value={data.title}
                                onChange={(e) => setData('title', e.target.value)}
                                className="w-full px-3.5 py-2.5 rounded-[6px] border border-border text-[14px]"
                                placeholder="Contoh: Sistem Informasi Manajemen Proyek"
                            />
                        </div>

                        <div>
                            <label className="block text-[13px] font-medium text-text-main mb-1.5">
                                Deskripsi Singkat Proyek <span className="text-error">*</span>
                            </label>
                            <textarea
                                rows="3"
                                required
                                value={data.description}
                                onChange={(e) => setData('description', e.target.value)}
                                className="w-full px-3.5 py-2.5 rounded-[6px] border border-border text-[14px] leading-relaxed"
                                placeholder="Jelaskan latar belakang dan tujuan utama dibangunnya sistem ini..."
                            />
                        </div>

                        <div>
                            <label className="block text-[13px] font-medium text-text-main mb-1.5">
                                Spesifikasi Kebutuhan &amp; Fitur Utama (Requirements)
                            </label>
                            <textarea
                                rows="4"
                                value={data.requirements}
                                onChange={(e) => setData('requirements', e.target.value)}
                                className="w-full px-3.5 py-2.5 rounded-[6px] border border-border font-mono text-[13px] leading-relaxed"
                                placeholder={'- Modul Otentikasi & Autorisasi Role Pengguna\n- Manajemen Bidding & Approval Dokumen\n- Papan Jadwal & WBS Proyek'}
                            />
                            <p className="text-[11px] text-neutral mt-1">Gunakan poin per baris untuk mempermudah calon PM menyusun proposal.</p>
                        </div>

                        <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label className="block text-[13px] font-medium text-text-main mb-1.5">
                                    Batas Akhir Proyek Harus Selesai (Target Selesai) <span className="text-error">*</span>
                                </label>
                                <input
                                    type="date"
                                    required
                                    value={data.target_end_date}
                                    onChange={(e) => setData('target_end_date', e.target.value)}
                                    className="w-full px-3.5 py-2.5 rounded-[6px] border border-border text-[14px]"
                                />
                                <p className="text-[11px] text-neutral mt-1">
                                    Batas waktu maksimal proyek harus diselesaikan oleh PM terpilih.
                                </p>
                            </div>

                            <div>
                                <label className="block text-[13px] font-medium text-text-main mb-1.5">
                                    Batas Waktu Pengajuan Bidding Proposal
                                </label>
                                <input
                                    type="datetime-local"
                                    value={data.bidding_deadline}
                                    onChange={(e) => setData('bidding_deadline', e.target.value)}
                                    className="w-full px-3.5 py-2.5 rounded-[6px] border border-border text-[14px]"
                                />
                                <p className="text-[11px] text-neutral mt-1">
                                    Batas akhir calon PM dapat mengunggah berkas proposal penawaran.
                                </p>
                            </div>
                        </div>

                        <div className="p-3.5 bg-[#0554F2]/[0.06] border border-primary/20 rounded-[8px] text-[13px] text-text-main flex items-start gap-2.5">
                            <span className="text-base">💡</span>
                            <div>
                                <span className="font-medium">Penawaran Anggaran &amp; Durasi Ditentukan Saat Bidding:</span>
                                <p className="text-[12px] text-text-muted mt-0.5 leading-relaxed">
                                    PO tidak perlu menetapkan anggaran dan estimasi durasi hari di awal. Calon Project Manager akan mengajukan
                                    usulan anggaran, waktu pengerjaan, dan milestone yang disesuaikan dengan kebutuhan proyek.
                                </p>
                            </div>
                        </div>

                        <div className="space-y-3">
                            <div>
                                <label className="block text-[13px] font-medium text-text-main mb-1.5">
                                    Unggah Template Proposal Khusus (DOCX/PDF){' '}
                                    <span className="text-text-muted">(Wewenang PO)</span>
                                </label>
                                <input
                                    type="file"
                                    accept=".pdf,.doc,.docx"
                                    onChange={(e) => setData('proposal_template_file', e.target.files?.[0] || null)}
                                    className="w-full text-xs text-text-muted file:mr-3 file:py-2 file:px-4 file:rounded-[6px] file:border-0 file:text-xs file:font-medium file:bg-primary file:text-white border border-border rounded-[6px] p-1 bg-surface cursor-pointer"
                                />
                                <p className="text-[11px] text-neutral mt-1">
                                    Sebagai PO, Anda dapat langsung mengunggah file panduan proposal untuk proyek ini.
                                </p>
                            </div>

                            <div>
                                <label className="block text-[12px] font-medium text-text-muted mb-1">
                                    Atau Pilih dari Template Tersedia:
                                </label>
                                <select
                                    value={data.template_id}
                                    onChange={(e) => setData('template_id', e.target.value)}
                                    className="w-full px-3 py-2 rounded-[6px] border border-border text-[13px] bg-surface"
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

                        <div className="pt-5 border-t border-border flex flex-wrap items-center justify-end gap-3">
                            <Link
                                href="/projects"
                                className="px-4 py-2.5 rounded-[6px] border border-border text-text-main font-medium text-[13px] hover:bg-page transition"
                            >
                                Batal
                            </Link>

                            <button
                                type="button"
                                disabled={processing}
                                onClick={() => submitWithAction('draft')}
                                className="px-4 py-2.5 rounded-[6px] border border-border bg-surface text-text-main hover:border-primary hover:text-primary font-medium text-[13px] transition cursor-pointer"
                            >
                                Simpan Draf Saja
                            </button>

                            <button
                                type="submit"
                                disabled={processing}
                                className="genesis-btn-primary px-5 py-2.5 text-[13px] flex items-center gap-2 cursor-pointer"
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
