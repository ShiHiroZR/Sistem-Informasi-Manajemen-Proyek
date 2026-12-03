import React from 'react';
import { Head, Link, router, useForm } from '@inertiajs/react';
import { Trash2 } from 'lucide-react';
import AppLayout from '../../Layouts/AppLayout';

export default function ProjectsEdit({ project, templates = [] }) {
    const { data, setData, post, processing, errors, transform } = useForm({
        _method: 'PUT',
        title: project.title || '',
        description: project.description || '',
        requirements: project.requirements || '',
        target_end_date: project.target_end_date || '',
        bidding_deadline: project.bidding_deadline || '',
        proposal_template_file: null,
        template_id: project.template_id || '',
        action: 'draft',
    });

    const submitWithAction = (actionValue) => {
        transform((current) => ({ ...current, action: actionValue }));
        post(`/projects/${project.id}`, { forceFormData: true });
    };

    const handleDeleteDraft = () => {
        if (!window.confirm('Hapus draf proyek ini secara permanen?')) return;
        router.delete(`/projects/${project.id}`);
    };

    const errorMessages = Object.values(errors);

    return (
        <AppLayout pageTitle={`Edit Draf Proyek: ${project.title}`}>
            <Head title={`Edit Draf: ${project.title}`} />

            <div className="max-w-3xl mx-auto space-y-6">
                <div className="genesis-card p-8">
                    <div className="border-b border-border pb-4 mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                        <div>
                            <div className="flex items-center gap-2 mb-1.5">
                                <span className="px-2.5 py-0.5 text-[11px] font-medium rounded-full bg-slate-100 text-text-muted border border-border">
                                    Status: Draf Proyek
                                </span>
                                <span className="font-mono text-xs text-neutral">ID #{project.id}</span>
                            </div>
                            <h2 className="font-display text-xl font-bold text-text-main">Edit Draf Proyek (Fase 1: Bidding)</h2>
                            <p className="text-[13px] text-text-muted mt-1">
                                Perbarui rincian kebutuhan, anggaran, durasi, atau template proposal sebelum proyek dibuka untuk umum.
                            </p>
                        </div>
                        <Link href={`/projects/${project.id}`} className="text-[13px] font-medium text-primary hover:underline shrink-0">
                            &larr; Kembali ke Detail
                        </Link>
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
                                    Unggah Template Proposal Baru (DOCX/PDF) <span className="text-text-muted">(Opsional)</span>
                                </label>
                                <input
                                    type="file"
                                    accept=".pdf,.doc,.docx"
                                    onChange={(e) => setData('proposal_template_file', e.target.files?.[0] || null)}
                                    className="w-full text-xs text-text-muted file:mr-3 file:py-2 file:px-4 file:rounded-[6px] file:border-0 file:text-xs file:font-medium file:bg-primary file:text-white border border-border rounded-[6px] p-1 bg-surface cursor-pointer"
                                />
                                {project.template ? (
                                    <p className="text-[12px] text-emerald-700 mt-1 font-medium">
                                        ✓ Template saat ini: <strong>{project.template.name}</strong> ({project.template.original_name})
                                    </p>
                                ) : (
                                    <p className="text-[11px] text-neutral mt-1">Belum ada template proposal yang dilampirkan.</p>
                                )}
                            </div>

                            <div>
                                <label className="block text-[12px] font-medium text-text-muted mb-1">
                                    Atau Pilih dari Repositori Template:
                                </label>
                                <select
                                    value={data.template_id}
                                    onChange={(e) => setData('template_id', e.target.value)}
                                    className="w-full px-3 py-2 rounded-[6px] border border-border text-[13px] bg-surface"
                                >
                                    <option value="">-- Tetap Gunakan Template Saat Ini / Tidak Ada --</option>
                                    {templates.map((tpl) => (
                                        <option key={tpl.id} value={tpl.id}>
                                            {tpl.name} ({tpl.original_name})
                                        </option>
                                    ))}
                                </select>
                            </div>
                        </div>

                        <div className="pt-5 border-t border-border flex flex-wrap items-center justify-between gap-3">
                            <button
                                type="button"
                                onClick={handleDeleteDraft}
                                className="px-4 py-2.5 rounded-[6px] border border-error/40 text-error hover:bg-rose-50 font-medium text-[13px] transition flex items-center gap-1.5 cursor-pointer"
                            >
                                <Trash2 className="w-4 h-4" />
                                <span>Hapus Draf</span>
                            </button>

                            <div className="flex flex-wrap items-center gap-3">
                                <Link
                                    href={`/projects/${project.id}`}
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
                                    <span>{processing ? 'Menyimpan...' : 'Simpan & Buka Bidding →'}</span>
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </AppLayout>
    );
}
