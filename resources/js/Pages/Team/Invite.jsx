import React, { useState } from 'react';
import { Head, router, usePage } from '@inertiajs/react';
import { Download } from 'lucide-react';
import AppLayout from '../../Layouts/AppLayout';

export default function TeamInvite({ teamMember }) {
    const { auth } = usePage().props;
    const currentUser = auth?.user;
    const [submitting, setSubmitting] = useState(false);

    const project = teamMember.project;
    const canRespond = teamMember.status === 'invited' && currentUser?.id === teamMember.user_id;

    const handleRespond = (response) => {
        if (
            response === 'rejected' &&
            !project.is_team_full &&
            !window.confirm('Apakah Anda yakin ingin menolak undangan bergabung ke tim proyek ini?')
        ) {
            return;
        }
        setSubmitting(true);
        router.post(
            `/team-invites/${teamMember.id}/respond`,
            { response },
            { onFinish: () => setSubmitting(false) }
        );
    };

    return (
        <AppLayout pageTitle="Undangan Bergabung Proyek & Kontrak Kerja">
            <Head title="Undangan Tim & Kontrak Kerja" />

            <div className="max-w-2xl mx-auto space-y-6">
                <div className="bg-surface rounded-xl border border-slate-200/80 p-8 shadow-xs">
                    <div className="border-b border-slate-100 pb-4 mb-6">
                        <span className="px-2.5 py-1 rounded-md text-xs font-bold bg-primary/10 text-primary">
                            Peran Ditugaskan: {teamMember.role_in_project}
                        </span>
                        <h2 className="text-xl font-black text-logo-blue mt-2">Undangan Tim Pengembang &amp; Kontrak Kerja</h2>
                        <p className="text-xs text-slate-500 mt-1">
                            Anda diundang untuk bergabung dalam tim pengembangan proyek di bawah ini.
                        </p>
                    </div>

                    <div className="space-y-4 text-xs">
                        <div className="bg-page p-4 rounded-lg border border-slate-200/60 space-y-2">
                            <div>
                                <span className="text-slate-400 block text-[11px]">Nama Proyek:</span>
                                <strong className="text-sm font-extrabold text-logo-blue">{project.title}</strong>
                            </div>
                            <div>
                                <span className="text-slate-400 block text-[11px]">Deskripsi Proyek:</span>
                                <p className="text-text-main mt-0.5 leading-relaxed">{project.description}</p>
                            </div>
                            <div className="grid grid-cols-2 gap-4 pt-2 border-t border-slate-200/80">
                                <div>
                                    <span className="text-slate-400 block text-[11px]">Project Manager:</span>
                                    <strong className="text-text-main font-bold">{project.pm_name}</strong>
                                </div>
                                <div>
                                    <span className="text-slate-400 block text-[11px]">Project Owner:</span>
                                    <strong className="text-text-main font-bold">{project.po_name}</strong>
                                </div>
                            </div>
                        </div>

                        <div className="p-4 rounded-lg border border-blue-200 bg-blue-50/50 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                            <div>
                                <h4 className="font-bold text-xs text-logo-blue">Berkas Perjanjian Kontrak Kerja Tim</h4>
                                <p className="text-[11px] text-slate-600 mt-0.5">
                                    Silakan unduh dan pelajari hak, kewajiban, serta komitmen pengerjaan proyek:
                                </p>
                            </div>
                            {teamMember.contract_url && (
                                <a
                                    href={teamMember.contract_url}
                                    target="_blank"
                                    rel="noreferrer"
                                    className="px-3.5 py-2 rounded-md bg-accent hover:bg-accent-hover text-white font-bold text-xs shadow-xs transition shrink-0 flex items-center gap-1.5"
                                >
                                    <Download className="w-4 h-4" />
                                    <span>Unduh Berkas Kontrak</span>
                                </a>
                            )}
                        </div>

                        <div className="py-2 flex items-center justify-between">
                            <span className="text-slate-500 font-semibold">Status Respons Anda Saat Ini:</span>
                            <span
                                className={`px-3 py-1 text-xs font-bold rounded-md border ${
                                    teamMember.status === 'accepted'
                                        ? 'bg-emerald-50 text-emerald-700 border-emerald-300'
                                        : teamMember.status === 'rejected'
                                        ? 'bg-rose-50 text-rose-700 border-rose-200'
                                        : 'bg-orange-50 text-brand-orange border-orange-200'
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
                                <div className="p-4 rounded-lg border border-rose-200 bg-rose-50 text-xs text-rose-900 space-y-2">
                                    <p className="font-bold">
                                        Kuota Anggota Tim Proyek Sudah Penuh ({project.accepted_team_count}/{project.max_team_size} Orang)
                                    </p>
                                    <p className="text-[11px] text-rose-800">
                                        Anggota lain telah menyetujui undangan lebih dulu sehingga seluruh slot tim pada proyek ini telah terpenuhi.
                                        Anda tidak dapat lagi bergabung ke proyek ini.
                                    </p>
                                    <div className="pt-1">
                                        <button
                                            type="button"
                                            disabled={submitting}
                                            onClick={() => handleRespond('rejected')}
                                            className="px-4 py-2 rounded-md bg-rose-600 hover:bg-rose-700 text-white font-bold text-xs transition cursor-pointer"
                                        >
                                            Tutup Undangan Ini
                                        </button>
                                    </div>
                                </div>
                            ) : (
                                <div className="pt-6 border-t border-slate-100 flex items-center justify-end gap-3">
                                    <button
                                        type="button"
                                        disabled={submitting}
                                        onClick={() => handleRespond('rejected')}
                                        className="px-4 py-2.5 rounded-md border border-rose-300 text-rose-700 hover:bg-rose-50 font-bold text-xs transition cursor-pointer"
                                    >
                                        ✕ Tolak Undangan
                                    </button>
                                    <button
                                        type="button"
                                        disabled={submitting}
                                        onClick={() => handleRespond('accepted')}
                                        className="px-5 py-2.5 rounded-md bg-accent hover:bg-accent-hover text-white font-bold text-xs shadow-xs transition flex items-center gap-1.5 cursor-pointer"
                                    >
                                        <span>✓ Terima Undangan &amp; Setujui Kontrak</span>
                                        <span>&rarr;</span>
                                    </button>
                                </div>
                            )
                        )}
                    </div>
                </div>
            </div>
        </AppLayout>
    );
}
