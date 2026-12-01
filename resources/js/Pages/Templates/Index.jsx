import React, { useState } from 'react';
import { Head, router, useForm } from '@inertiajs/react';
import { Download, Plus, Trash2 } from 'lucide-react';
import AppLayout from '../../Layouts/AppLayout';
import Pagination from '../../Components/Pagination';

const TYPE_BADGE = {
    proposal: 'bg-blue-100 text-accent',
    charter: 'bg-primary/10 text-primary',
    kontrak: 'bg-orange-100 text-brand-orange',
    bast: 'bg-emerald-100 text-emerald-800',
    other: 'bg-slate-100 text-slate-700',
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
                <div className="flex flex-col md:flex-row md:items-center justify-between gap-4 bg-surface p-6 rounded-xl border border-slate-200/80 shadow-xs">
                    <div>
                        <h2 className="text-base font-extrabold text-logo-blue">Repositori Template Dokumen Resmi</h2>
                        <p className="text-xs text-slate-500 mt-0.5">
                            Template dokumen standar untuk Proposal, Project Charter, Kontrak Kerja Tim, dan BAST. Bebas diedit di luar sistem
                            (Word/Docs).
                        </p>
                    </div>

                    {canUpload && (
                        <button
                            type="button"
                            onClick={() => setShowUpload((v) => !v)}
                            className="px-4 py-2 rounded-md bg-accent hover:bg-accent-hover text-white font-bold text-xs shadow-xs transition shrink-0 flex items-center gap-1.5 cursor-pointer"
                        >
                            <Plus className="w-4 h-4" />
                            <span>Unggah Template Baru</span>
                        </button>
                    )}
                </div>

                {showUpload && canUpload && (
                    <div className="bg-surface p-6 rounded-xl border border-blue-200 shadow-md">
                        <h3 className="font-extrabold text-sm text-logo-blue mb-4">Unggah Template Dokumen Baru</h3>
                        <form onSubmit={handleSubmit} className="space-y-4">
                            {Object.keys(errors).length > 0 && (
                                <div className="p-3 rounded-lg bg-rose-50 border border-rose-200 text-rose-800 text-xs">
                                    {Object.values(errors).join(', ')}
                                </div>
                            )}
                            <div className="grid grid-cols-1 md:grid-cols-3 gap-4">
                                <div>
                                    <label className="block text-xs font-semibold text-text-main mb-1">
                                        Nama Template <span className="text-rose-500">*</span>
                                    </label>
                                    <input
                                        type="text"
                                        required
                                        value={data.name}
                                        onChange={(e) => setData('name', e.target.value)}
                                        placeholder="Contoh: Template Proposal TEFA 2026"
                                        className="w-full px-3 py-2 rounded-md border text-xs focus:border-accent outline-none"
                                    />
                                </div>
                                <div>
                                    <label className="block text-xs font-semibold text-text-main mb-1">
                                        Jenis Dokumen <span className="text-rose-500">*</span>
                                    </label>
                                    <select
                                        required
                                        value={data.type}
                                        onChange={(e) => setData('type', e.target.value)}
                                        className="w-full px-3 py-2 rounded-md border text-xs bg-white focus:border-accent outline-none"
                                    >
                                        <option value="proposal">Proposal Proyek</option>
                                        <option value="charter">Project Charter</option>
                                        <option value="kontrak">Kontrak Kerja Tim</option>
                                        <option value="bast">Berita Acara Serah Terima (BAST)</option>
                                        <option value="other">Dokumen Lainnya</option>
                                    </select>
                                </div>
                                <div>
                                    <label className="block text-xs font-semibold text-text-main mb-1">
                                        File Berkas (DOCX/PDF) <span className="text-rose-500">*</span>
                                    </label>
                                    <input
                                        type="file"
                                        required
                                        onChange={(e) => setData('file', e.target.files?.[0] || null)}
                                        className="w-full text-xs text-slate-500 file:mr-2 file:py-1.5 file:px-3 file:rounded-md file:border-0 file:text-xs file:font-semibold file:bg-accent file:text-white"
                                    />
                                </div>
                            </div>
                            <div>
                                <label className="block text-xs font-semibold text-text-main mb-1">Deskripsi &amp; Petunjuk Pengisian</label>
                                <input
                                    type="text"
                                    value={data.description}
                                    onChange={(e) => setData('description', e.target.value)}
                                    placeholder="Keterangan singkat bagi pengembang..."
                                    className="w-full px-3 py-2 rounded-md border text-xs focus:border-accent outline-none"
                                />
                            </div>
                            <div className="flex justify-end gap-2 pt-2 border-t border-slate-100">
                                <button
                                    type="button"
                                    onClick={() => setShowUpload(false)}
                                    className="px-3.5 py-1.5 rounded-md border text-xs text-slate-600 hover:bg-slate-50 font-bold cursor-pointer"
                                >
                                    Batal
                                </button>
                                <button
                                    type="submit"
                                    disabled={processing}
                                    className="px-4 py-1.5 rounded-md bg-accent text-white font-bold text-xs hover:bg-accent-hover transition flex items-center gap-1 cursor-pointer"
                                >
                                    <span>{processing ? 'Mengunggah...' : 'Simpan Template →'}</span>
                                </button>
                            </div>
                        </form>
                    </div>
                )}

                <div className="grid grid-cols-1 md:grid-cols-2 gap-5">
                    {items.length === 0 ? (
                        <div className="col-span-2 p-12 text-center bg-surface rounded-xl border border-slate-200/80 text-slate-400 text-xs">
                            Belum ada template dokumen yang diunggah.
                        </div>
                    ) : (
                        items.map((tpl) => (
                            <div
                                key={tpl.id}
                                className="bg-surface rounded-xl border border-slate-200/80 p-5 shadow-xs flex flex-col justify-between"
                            >
                                <div>
                                    <div className="flex items-center justify-between gap-2 mb-2">
                                        <span
                                            className={`px-2.5 py-0.5 text-[10px] font-bold rounded-md uppercase tracking-wider ${
                                                TYPE_BADGE[tpl.type] || TYPE_BADGE.other
                                            }`}
                                        >
                                            {tpl.type_label}
                                        </span>
                                        <span className="text-[11px] text-slate-400">{tpl.file_size_kb} KB</span>
                                    </div>
                                    <h3 className="font-extrabold text-sm text-logo-blue mb-1">{tpl.name}</h3>
                                    <p className="text-xs text-slate-500 mb-4 line-clamp-2 leading-relaxed">
                                        {tpl.description || 'Tidak ada petunjuk khusus.'}
                                    </p>
                                </div>

                                <div className="pt-3 border-t border-slate-100 flex items-center justify-between text-xs">
                                    <span className="text-slate-400 text-[11px]">Oleh: {tpl.uploader_name}</span>

                                    <div className="flex items-center gap-2">
                                        {tpl.can_delete && (
                                            <button
                                                type="button"
                                                onClick={() => handleDelete(tpl)}
                                                className="text-rose-600 hover:text-rose-800 font-bold text-xs mr-2 inline-flex items-center gap-1 cursor-pointer"
                                            >
                                                <Trash2 className="w-3.5 h-3.5" />
                                                <span>Hapus</span>
                                            </button>
                                        )}
                                        <a
                                            href={`/templates/${tpl.id}/download`}
                                            className="px-3 py-1.5 rounded-md border border-accent text-accent hover:bg-accent hover:text-white font-bold text-xs transition flex items-center gap-1.5"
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
