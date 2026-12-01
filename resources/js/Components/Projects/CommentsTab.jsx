import React from 'react';
import { useForm } from '@inertiajs/react';
import { EmptyState } from '../DashboardUI';

export default function CommentsTab({ projectId, comments = [], isReadOnly = false }) {
    const { data, setData, post, processing, reset } = useForm({
        body: '',
        attachment: null,
    });

    const submit = (e) => {
        e.preventDefault();
        post(`/projects/${projectId}/comments`, {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => reset(),
        });
    };

    return (
        <div className="bg-surface rounded-xl border border-slate-200/80 p-6 shadow-xs space-y-6">
            <div>
                <h3 className="font-extrabold text-base text-logo-blue">Catatan &amp; Forum Diskusi Proyek</h3>
                <p className="text-xs text-slate-500">Kanal koordinasi internal dan unggah file referensi pendukung.</p>
            </div>

            {!isReadOnly && (
                <form onSubmit={submit} className="space-y-3 bg-page p-4 rounded-lg border border-slate-200/80">
                    <div>
                        <label className="block text-xs font-semibold text-text-main mb-1">Tulis Catatan / Diskusi Baru</label>
                        <textarea
                            rows="2"
                            required
                            value={data.body}
                            onChange={(e) => setData('body', e.target.value)}
                            placeholder="Tuliskan catatan kemajuan atau instruksi..."
                            className="w-full p-2.5 text-xs rounded-md border border-slate-300 bg-white outline-none focus:border-accent"
                        />
                    </div>
                    <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                        <input
                            type="file"
                            onChange={(e) => setData('attachment', e.target.files?.[0] || null)}
                            className="text-xs text-slate-500"
                        />
                        <button
                            type="submit"
                            disabled={processing}
                            className="px-4 py-2 bg-accent hover:bg-accent-hover text-white font-bold text-xs rounded-md transition shrink-0 cursor-pointer"
                        >
                            {processing ? 'Mengirim...' : 'Kirim Catatan →'}
                        </button>
                    </div>
                </form>
            )}

            <div className="space-y-3">
                {comments.length === 0 ? (
                    <div className="bg-page rounded-lg border border-dashed border-slate-200">
                        <EmptyState
                            icon="document"
                            title="Belum ada diskusi atau catatan"
                            description="Mulai koordinasi tim atau unggah berkas referensi di formulir di atas."
                        />
                    </div>
                ) : (
                    comments.map((comment) => (
                        <div key={comment.id} className="p-4 rounded-lg border border-slate-200/80 bg-surface flex items-start gap-3">
                            <div className="w-8 h-8 rounded-md bg-primary/10 font-bold text-primary flex items-center justify-center text-xs shrink-0 uppercase">
                                {comment.user_name.slice(0, 1)}
                            </div>
                            <div className="space-y-1 flex-1">
                                <div className="flex items-center justify-between">
                                    <h4 className="text-xs font-bold text-text-main">
                                        {comment.user_name}{' '}
                                        <span className="font-normal text-slate-400">({comment.user_role_label})</span>
                                    </h4>
                                    <span className="text-[11px] text-slate-400">{comment.created_at_human}</span>
                                </div>
                                <p className="text-xs text-text-main leading-relaxed">{comment.body}</p>
                                {comment.attachment_url && (
                                    <a
                                        href={comment.attachment_url}
                                        target="_blank"
                                        rel="noreferrer"
                                        className="inline-flex items-center gap-1 text-[11px] font-semibold text-accent hover:underline pt-1"
                                    >
                                        📎 {comment.attachment_name || 'Lampiran Dokumen'}
                                    </a>
                                )}
                            </div>
                        </div>
                    ))
                )}
            </div>
        </div>
    );
}
