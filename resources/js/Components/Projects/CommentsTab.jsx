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
        <div className="genesis-card p-6 space-y-6">
            <div>
                <h3 className="font-display font-bold text-base text-text-main">Catatan &amp; Forum Diskusi Proyek</h3>
                <p className="text-[13px] text-text-muted mt-0.5">Kanal koordinasi internal dan unggah file referensi pendukung.</p>
            </div>

            {!isReadOnly && (
                <form onSubmit={submit} className="space-y-3 bg-page p-4 rounded-[8px] border border-border">
                    <div>
                        <label className="block text-[12px] font-medium text-text-main mb-1">Tulis Catatan / Diskusi Baru</label>
                        <textarea
                            rows="2"
                            required
                            value={data.body}
                            onChange={(e) => setData('body', e.target.value)}
                            placeholder="Tuliskan catatan kemajuan atau instruksi..."
                            className="w-full p-2.5 text-[13px] rounded-[6px] border border-border bg-surface"
                        />
                    </div>
                    <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                        <input
                            type="file"
                            onChange={(e) => setData('attachment', e.target.files?.[0] || null)}
                            className="text-xs text-text-muted file:mr-3 file:py-1.5 file:px-3 file:rounded-[6px] file:border file:border-border file:bg-surface file:text-text-main file:text-xs file:font-medium cursor-pointer"
                        />
                        <button
                            type="submit"
                            disabled={processing}
                            className="genesis-btn-primary px-4 py-2 text-[12px] shrink-0 cursor-pointer"
                        >
                            {processing ? 'Mengirim...' : 'Kirim Catatan →'}
                        </button>
                    </div>
                </form>
            )}

            <div className="space-y-3">
                {comments.length === 0 ? (
                    <div className="bg-page rounded-[8px] border border-dashed border-border">
                        <EmptyState
                            icon="document"
                            title="Belum ada diskusi atau catatan"
                            description="Mulai koordinasi tim atau unggah berkas referensi di formulir di atas."
                        />
                    </div>
                ) : (
                    comments.map((comment) => (
                        <div key={comment.id} className="p-4 rounded-[8px] border border-border bg-surface flex items-start gap-3">
                            <div className="w-8 h-8 rounded-full bg-page border border-border font-medium text-text-main flex items-center justify-center text-xs shrink-0 uppercase">
                                {comment.user_name.slice(0, 1)}
                            </div>
                            <div className="space-y-1 flex-1">
                                <div className="flex items-center justify-between gap-2">
                                    <h4 className="font-display text-[13px] font-bold text-text-main">
                                        {comment.user_name}{' '}
                                        <span className="font-sans font-normal text-text-muted">({comment.user_role_label})</span>
                                    </h4>
                                    <span className="text-[11px] text-neutral shrink-0">{comment.created_at_human}</span>
                                </div>
                                <p className="text-[13px] text-text-main leading-relaxed">{comment.body}</p>
                                {comment.attachment_url && (
                                    <a
                                        href={comment.attachment_url}
                                        target="_blank"
                                        rel="noreferrer"
                                        className="inline-flex items-center gap-1 text-[12px] font-medium text-primary hover:underline pt-1"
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
