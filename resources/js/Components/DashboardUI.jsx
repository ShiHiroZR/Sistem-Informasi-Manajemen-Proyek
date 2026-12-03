import React from 'react';
import { Link } from '@inertiajs/react';
import { Folder, FileText, CheckSquare, Bell } from 'lucide-react';

export function formatRupiah(amount) {
    return 'Rp ' + Number(amount || 0).toLocaleString('id-ID');
}

export function ProgressBar({ value = 0, label = '', className = '' }) {
    const pct = Math.max(0, Math.min(100, Number(value || 0)));

    return (
        <div className={className}>
            {label && (
                <div className="flex items-center justify-between text-[12px] font-medium mb-1.5">
                    <span className="text-text-muted">{label}</span>
                    <span className={pct >= 100 ? 'text-emerald-700 font-bold' : 'text-primary font-bold'}>{pct}%</span>
                </div>
            )}
            <div className="w-full bg-slate-100 rounded-full h-2 overflow-hidden">
                <div className="bg-primary h-2 rounded-full transition-all duration-300" style={{ width: `${pct}%` }} />
            </div>
        </div>
    );
}

const ICONS = {
    folder: Folder,
    document: FileText,
    task: CheckSquare,
    bell: Bell,
};

export function EmptyState({ icon = 'folder', title, description = '', actionLabel = '', actionUrl = '' }) {
    const Icon = ICONS[icon] || Folder;

    return (
        <div className="p-10 text-center">
            <div className="w-11 h-11 rounded-[8px] bg-page border border-border text-neutral flex items-center justify-center mx-auto mb-3">
                <Icon className="w-5 h-5" />
            </div>
            <h4 className="font-display text-[15px] font-bold text-text-main">{title}</h4>
            {description && <p className="text-[13px] text-text-muted mt-1 max-w-md mx-auto leading-relaxed">{description}</p>}
            {actionLabel && actionUrl && (
                <div className="mt-4">
                    <Link
                        href={actionUrl}
                        className="genesis-btn-primary inline-flex items-center gap-1.5 px-4 py-2 text-[13px]"
                    >
                        <span>{actionLabel}</span>
                        <span>&rarr;</span>
                    </Link>
                </div>
            )}
        </div>
    );
}

export const PROPOSAL_STATUS_BADGE = {
    accepted: 'bg-emerald-50 text-emerald-700 border-emerald-200 rounded-full',
    revision: 'bg-amber-50 text-amber-800 border-amber-200 rounded-full',
    rejected: 'bg-rose-50 text-rose-700 border-rose-200 rounded-full',
    submitted: 'bg-[#0554F2]/[0.08] text-primary border-primary/20 rounded-full',
};
