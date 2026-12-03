import React, { useState } from 'react';
import { Head, router, useForm } from '@inertiajs/react';
import { Download, Plus, Trash2 } from 'lucide-react';
import AppLayout from '../../Layouts/AppLayout';
import Pagination from '../../Components/Pagination';

const TYPE_BADGE = {
    proposal: 'bg-[#0554F2]/[0.08] text-primary border-primary/20',
    charter: 'bg-slate-100 text-text-main border-border',
    kontrak: 'bg-amber-50 text-amber-800 border-warning/30',
    bast: 'bg-emerald-50 text-emerald-700 border-success/30',
    other: 'bg-slate-100 text-text-muted border-border',
};

export default function TemplatesIndex({ templates, canUpload = false }) {
    const [showUpload, setShowUpload] = useState(false);
    const { data, setData, post, processing, reset, errors } = useForm({
        name: '',
        type: 'proposal',
        file: null,
        description: '',
    });

    const items = templates?.data || [];

    const handleSubmit = (e) => {
        e.preventDefault();
        post('/templates', {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                reset();
                setShowUpload(false);
            },
        });
    };

    const handleDelete = (tpl) => {
        if (!window.confirm(`Hapus template '${tpl.name}'?`)) return;
        router.delete(`/templates/${tpl.id}`, { preserveScroll: true });
    };

    return (
        <AppLayout pageTitle="Template Dokumen Proyek">
            <Head title="Template Dokumen Proyek" />

            <div className="space-y-6">
                <div className="flex flex-col md:flex-row md:items-center justify-between gap-4 genesis-card p-6">
                    <div>
                        <h2 className="font-display text-base font-bold text-text-main">Repositori Template Dokumen Resmi</h2>
                        <p className="text-[13px] text-text-muted mt-0.5">
                            Template dokumen standar untuk Proposal, Project Charter, Kontrak Kerja Tim, dan BAST. Bebas diedit di luar sistem
                            (Word/Docs).
                        </p>
                    </div>

                    {canUpload && (
                        <button
                            type="button"
                            onClick={() => setShowUpload((v) => !v)}
                            className="genesis-btn-primary px-4 py-2 text-[13px] shrink-0 flex items-center gap-1.5 cursor-pointer"
                        >
                            <Plus className="w-4 h-4" />
                            <span>Unggah Template Baru</span>
                        </button>
                    )}
                </div>

                {showUpload && canUpload && (
                    <div className="genesis-card p-6 border-primary/30 shadow-lg">
                        <h3 className="font-display font-bold text-sm text-text-main mb-4">Unggah Template Dokumen Baru</h3>
                        <form onSubmit={handleSubmit} className="space-y-4">
                            {Object.keys(errors).length > 0 && (
                                <div className="p-3 rounded-[8px] bg-rose-50 border border-error/30 text-rose-900 text-[12px]">
                                    {Object.values(errors).join(', ')}
                                </div>
                            )}
                            <div className="grid grid-cols-1 md:grid-cols-3 gap-4">
                                <div>
                                    <label className="block text-[12px] font-medium text-text-main mb-1">
                                        Nama Template <span className="text-error">*</span>
                                    </label>
                                    <input
                                        type="text"
                                        required
                                        value={data.name}
                                        onChange={(e) => setData('name', e.target.value)}
                                        placeholder="Contoh: Template Proposal TEFA 2026"
                                        className="w-full px-3 py-2 rounded-[6px] border border-border text-[13px]"
                                    />
                                </div>
                                <div>
                                    <label className="block text-[12px] font-medium text-text-main mb-1">
                                        Jenis Dokumen <span className="text-error">*</span>
                                    </label>
                                    <select
                                        required
                                        value={data.type}
                                        onChange={(e) => setData('type', e.target.value)}
                                        className="w-full px-3 py-2 rounded-[6px] border border-border text-[13px] bg-surface"
                                    >
                                        <option value="proposal">Proposal Proyek</option>
                                        <option value="charter">Project Charter</option>
                                        <option value="kontrak">Kontrak Kerja Tim</option>
                                        <option value="bast">Berita Acara Serah Terima (BAST)</option>
                                        <option value="other">Dokumen Lainnya</option>
                                    </select>
                                </div>
                                <div>
                                    <label className="block text-[12px] font-medium text-text-main mb-1">
                                        File Berkas (DOCX/PDF) <span className="text-error">*</span>
                                    </label>
                                    <input
                                        type="file"
                                        required
                                        onChange={(e) => setData('file', e.target.files?.[0] || null)}
                                        className="w-full text-xs text-text-muted file:mr-2 file:py-1.5 file:px-3 file:rounded-[6px] file:border-0 file:text-xs file:font-medium file:bg-primary file:text-white border border-border rounded-[6px] p-1 bg-surface cursor-pointer"
                                    />
                                </div>
                            </div>
                            <div>
                                <label className="block text-[12px] font-medium text-text-main mb-1">Deskripsi &amp; Petunjuk Pengisian</label>
                                <input
                                    type="text"
                                    value={data.description}
                                    onChange={(e) => setData('description', e.target.value)}
                                    placeholder="Keterangan singkat bagi pengembang..."
                                    className="w-full px-3 py-2 rounded-[6px] border border-border text-[13px]"
                                />
                            </div>
                            <div className="flex justify-end gap-2 pt-3 border-t border-border">
                                <button
                                    type="button"
                                    onClick={() => setShowUpload(false)}
                                    className="px-3.5 py-2 rounded-[6px] border border-border text-[12px] text-text-main hover:bg-page font-medium cursor-pointer"
                                >
                                    Batal
                                </button>
                                <button
                                    type="submit"
                                    disabled={processing}
                                    className="genesis-btn-primary px-4 py-2 text-[12px] flex items-center gap-1 cursor-pointer"
                                >
                                    <span>{processing ? 'Mengunggah...' : 'Simpan Template →'}</span>
                                </button>
                            </div>
                        </form>
                    </div>
                )}

                <div className="grid grid-cols-1 md:grid-cols-2 gap-5">
                    {items.length === 0 ? (
                        <div className="col-span-2 p-12 text-center genesis-card text-text-muted text-[13px]">
                            Belum ada template dokumen yang diunggah.
                        </div>
                    ) : (
                        items.map((tpl) => (
                            <div
                                key={tpl.id}
                                className="genesis-card-interactive p-5 flex flex-col justify-between"
                            >
                                <div>
                                    <div className="flex items-center justify-between gap-2 mb-2.5">
                                        <span
                                            className={`px-2.5 py-0.5 text-[11px] font-medium rounded-full border uppercase tracking-wider ${
                                                TYPE_BADGE[tpl.type] || TYPE_BADGE.other
                                            }`}
                                        >
                                            {tpl.type_label}
                                        </span>
                                        <span className="font-mono text-[11px] text-neutral">{tpl.file_size_kb} KB</span>
                                    </div>
                                    <h3 className="font-display font-bold text-sm text-text-main mb-1">{tpl.name}</h3>
                                    <p className="text-[13px] text-text-muted mb-4 line-clamp-2 leading-relaxed">
                                        {tpl.description || 'Tidak ada petunjuk khusus.'}
                                    </p>
                                </div>

                                <div className="pt-3 border-t border-border flex items-center justify-between text-[12px]">
                                    <span className="text-neutral text-[11px]">Oleh: {tpl.uploader_name}</span>

                                    <div className="flex items-center gap-2">
                                        {tpl.can_delete && (
                                            <button
                                                type="button"
                                                onClick={() => handleDelete(tpl)}
                                                className="px-2.5 py-1.5 rounded-[6px] border border-error/40 text-error hover:bg-rose-50 font-medium text-[12px] inline-flex items-center gap-1 cursor-pointer transition"
                                            >
                                                <Trash2 className="w-3.5 h-3.5" />
                                                <span>Hapus</span>
                                            </button>
                                        )}
                                        <a
                                            href={`/templates/${tpl.id}/download`}
                                            className="px-3 py-1.5 rounded-[6px] border border-border bg-surface hover:border-primary text-primary font-medium text-[12px] transition flex items-center gap-1.5"
                                        >
                                            <Download className="w-3.5 h-3.5" />
                                            <span>Unduh File</span>
                                        </a>
                                    </div>
                                </div>
                            </div>
                        ))
                    )}
                </div>

                <Pagination links={templates?.links} />
            </div>
        </AppLayout>
    );
}
