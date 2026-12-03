import React, { useState } from 'react';
import { Head, router, usePage } from '@inertiajs/react';
import { Download, Upload } from 'lucide-react';
import AppLayout from '../../Layouts/AppLayout';

export default function TeamInvite({ teamMember }) {
    const { auth, errors = {} } = usePage().props;
    const currentUser = auth?.user;
    const [submitting, setSubmitting] = useState(false);
    const [signedContract, setSignedContract] = useState(null);
    const [clientError, setClientError] = useState('');

    const project = teamMember.project;
    const canRespond = teamMember.status === 'invited' && currentUser?.id === teamMember.user_id;

    const handleRespond = (response) => {
        if (response === 'accepted' && !signedContract) {
            setClientError('Harap unggah dokumen kontrak kerja yang sudah ditandatangani terlebih dahulu sebelum menyetujui bergabung ke tim.');
            return;
        }
        if (
            response === 'rejected' &&
            !project.is_team_full &&
            !window.confirm('Apakah Anda yakin ingin menolak undangan bergabung ke tim proyek ini?')
        ) {
            return;
        }
        setClientError('');
        setSubmitting(true);
        const payload =
            response === 'accepted'
                ? { response, signed_contract: signedContract }
                : { response };

        router.post(`/team-invites/${teamMember.id}/respond`, payload, {
            forceFormData: response === 'accepted',
            onFinish: () => setSubmitting(false),
        });
    };

    return (
        <AppLayout pageTitle="Undangan Bergabung Proyek & Kontrak Kerja">
            <Head title="Undangan Tim & Kontrak Kerja" />

            <div className="max-w-2xl mx-auto space-y-6">
                <div className="genesis-card p-8">
                    <div className="border-b border-border pb-4 mb-6">
                        <span className="inline-block px-2.5 py-0.5 rounded-full text-[11px] font-medium bg-slate-100 border border-border text-text-main">
                            Peran Ditugaskan: {teamMember.role_in_project}
                        </span>
                        <h2 className="font-display text-xl font-bold text-text-main mt-2">Undangan Tim Pengembang &amp; Kontrak Kerja</h2>
                        <p className="text-[13px] text-text-muted mt-1">
                            Anda diundang untuk bergabung dalam tim pengembangan proyek di bawah ini.
                        </p>
                    </div>

                    <div className="space-y-4 text-[13px]">
                        <div className="bg-page p-4 rounded-[8px] border border-border space-y-2.5">
                            <div>
                                <span className="text-neutral block text-[11px] uppercase tracking-wider">Nama Proyek:</span>
                                <strong className="font-display text-sm font-bold text-text-main">{project.title}</strong>
                            </div>
                            <div>
                                <span className="text-neutral block text-[11px] uppercase tracking-wider">Deskripsi Proyek:</span>
                                <p className="text-text-muted mt-0.5 leading-relaxed">{project.description}</p>
                            </div>
                            <div className="grid grid-cols-2 gap-4 pt-2 border-t border-border">
                                <div>
                                    <span className="text-neutral block text-[11px]">Project Manager:</span>
                                    <strong className="text-text-main font-medium">{project.pm_name}</strong>
                                </div>
                                <div>
                                    <span className="text-neutral block text-[11px]">Project Owner:</span>
                                    <strong className="text-text-main font-medium">{project.po_name}</strong>
                                </div>
                            </div>
                        </div>

                        <div className="p-4 rounded-[8px] border border-primary/25 bg-[#0554F2]/[0.05] flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                            <div>
                                <h4 className="font-display font-bold text-[13px] text-text-main">Berkas Perjanjian Kontrak Kerja Tim</h4>
                                <p className="text-[12px] text-text-muted mt-0.5">
                                    Silakan unduh dan pelajari hak, kewajiban, serta komitmen pengerjaan proyek:
                                </p>
                            </div>
                            {teamMember.contract_url && (
                                <a
                                    href={teamMember.contract_url}
                                    target="_blank"
                                    rel="noreferrer"
                                    className="px-3.5 py-2 rounded-[6px] border border-border bg-surface hover:border-primary text-primary font-medium text-[12px] transition shrink-0 flex items-center gap-1.5"
                                >
                                    <Download className="w-4 h-4" />
                                    <span>Unduh Berkas Kontrak</span>
                                </a>
                            )}
                        </div>

                        <div className="py-2 flex items-center justify-between">
                            <span className="text-text-muted font-medium">Status Respons Anda Saat Ini:</span>
                            <span
                                className={`px-3 py-1 text-[11px] font-medium rounded-full border ${
                                    teamMember.status === 'accepted'
                                        ? 'bg-emerald-50 text-emerald-700 border-success/30'
                                        : teamMember.status === 'rejected'
                                        ? 'bg-rose-50 text-rose-700 border-error/30'
                                        : 'bg-amber-50 text-amber-800 border-warning/30'
                                }`}
                            >
                                {teamMember.status === 'accepted'
                                    ? 'Diterima & Kontrak Disahkan'
                                    : teamMember.status === 'rejected'
                                    ? 'Ditolak'
                                    : 'Menunggu Respons Anda'}
                            </span>
                        </div>

                        {canRespond && (
                            project.is_team_full ? (
                                <div className="p-4 rounded-[8px] border border-error/30 bg-rose-50 text-[12px] text-rose-900 space-y-2">
                                    <p className="font-medium">
                                        Kuota Anggota Tim Proyek Sudah Penuh ({project.accepted_team_count}/{project.max_team_size} Orang)
                                    </p>
                                    <p className="text-[12px] text-rose-800">
                                        Anggota lain telah menyetujui undangan lebih dulu sehingga seluruh slot tim pada proyek ini telah terpenuhi.
                                        Anda tidak dapat lagi bergabung ke proyek ini.
                                    </p>
                                    <div className="pt-1">
                                        <button
                                            type="button"
                                            disabled={submitting}
                                            onClick={() => handleRespond('rejected')}
                                            className="px-4 py-2 rounded-[6px] border border-error/40 text-error hover:bg-rose-100 font-medium text-xs transition cursor-pointer"
                                        >
                                            Tutup Undangan Ini
                                        </button>
                                    </div>
                                </div>
                            ) : (
                                <div className="pt-5 border-t border-border space-y-4">
                                    <div className="p-4 rounded-[8px] border border-border bg-page space-y-2">
                                        <div className="flex items-center gap-2">
                                            <Upload className="w-4 h-4 text-primary shrink-0" />
                                            <label className="block text-[12px] font-medium text-text-main">
                                                Unggah Dokumen Kontrak Kerja yang Sudah Ditandatangani (PDF/DOCX){' '}
                                                <span className="text-error">* Wajib jika menyetujui</span>
                                            </label>
                                        </div>
                                        <p className="text-[12px] text-text-muted">
                                            Unduh berkas kontrak kerja di atas, tanda tangani, lalu unggah kembali berkas bertandatangan Anda sebelum
                                            menekan tombol <strong className="font-medium text-text-main">Terima Undangan</strong>.
                                        </p>
                                        <input
                                            type="file"
                                            accept=".pdf,.doc,.docx"
                                            onChange={(e) => {
                                                setSignedContract(e.target.files?.[0] || null);
                                                setClientError('');
                                            }}
                                            className="w-full text-xs text-text-muted file:mr-3 file:py-2 file:px-4 file:rounded-[6px] file:border-0 file:text-xs file:font-medium file:bg-primary file:text-white cursor-pointer bg-surface border border-border rounded-[6px] p-1"
                                        />
                                        {(clientError || errors.signed_contract) && (
                                            <p className="text-[12px] font-medium text-error">{clientError || errors.signed_contract}</p>
                                        )}
                                    </div>

                                    <div className="flex items-center justify-end gap-3">
                                        <button
                                            type="button"
                                            disabled={submitting}
                                            onClick={() => handleRespond('rejected')}
                                            className="px-4 py-2.5 rounded-[6px] border border-error/40 text-error hover:bg-rose-50 font-medium text-[13px] transition cursor-pointer"
                                        >
                                            ✕ Tolak Undangan
                                        </button>
                                        <button
                                            type="button"
                                            disabled={submitting}
                                            onClick={() => handleRespond('accepted')}
                                            className="genesis-btn-primary px-5 py-2.5 text-[13px] flex items-center gap-1.5 cursor-pointer disabled:opacity-50"
                                        >
                                            <span>{submitting ? 'Mengirim...' : '✓ Terima Undangan & Setujui Kontrak'}</span>
                                            {!submitting && <span>&rarr;</span>}
                                        </button>
                                    </div>
                                </div>
                            )
                        )}
                    </div>
                </div>
            </div>
        </AppLayout>
    );
}
