import React from 'react';
import { Link } from '@inertiajs/react';
import { Folder, FileText, CheckSquare, Bell } from 'lucide-react';

export function formatRupiah(amount) {
    return 'Rp ' + Number(amount || 0).toLocaleString('id-ID');
}

export function ProgressBar({ value = 0, label = '', className = '' }) {
    const pct = Math.max(0, Math.min(100, Number(value || 0)));
    const barColor = pct >= 100 ? 'bg-emerald-500' : 'bg-accent';

    return (
        <div className={className}>
            {label && (
                <div className="flex items-center justify-between text-xs font-semibold mb-1.5">
                    <span className="text-slate-500">{label}</span>
                    <span className={`font-extrabold ${pct >= 100 ? 'text-emerald-700' : 'text-accent'}`}>{pct}%</span>
                </div>
            )}
            <div className="w-full bg-slate-100 rounded-full h-2 overflow-hidden">
                <div className={`${barColor} h-2 rounded-full transition-all duration-300`} style={{ width: `${pct}%` }} />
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
            <div className="w-12 h-12 rounded-xl bg-slate-100 text-slate-400 flex items-center justify-center mx-auto mb-3">
                <Icon className="w-6 h-6" />
            </div>
            <h4 className="text-sm font-extrabold text-logo-blue">{title}</h4>
            {description && <p className="text-xs text-slate-500 mt-1 max-w-md mx-auto leading-relaxed">{description}</p>}
            {actionLabel && actionUrl && (
                <div className="mt-4">
                    <Link
                        href={actionUrl}
                        className="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-accent hover:bg-accent-hover text-white font-bold text-xs shadow-xs transition"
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
    accepted: 'bg-emerald-50 text-emerald-700 border-emerald-300',
    revision: 'bg-amber-50 text-amber-800 border-amber-300',
    rejected: 'bg-rose-50 text-rose-700 border-rose-200',
    submitted: 'bg-blue-50 text-accent border-blue-200',
};
