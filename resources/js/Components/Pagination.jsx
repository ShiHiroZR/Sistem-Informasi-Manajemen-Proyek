import React from 'react';
import { Link } from '@inertiajs/react';

export default function Pagination({ links = [] }) {
    if (!Array.isArray(links) || links.length <= 3) return null;

    return (
        <nav className="flex flex-wrap items-center justify-end gap-1" aria-label="Pagination">
            {links.map((link, idx) => {
                const label = (link.label || '')
                    .replace(/&laquo;/g, '«')
                    .replace(/&raquo;/g, '»')
                    .replace(/<[^>]+>/g, '');

                if (!link.url) {
                    return (
                        <span
                            key={idx}
                            className="px-2.5 py-1.5 rounded-md border border-slate-200 bg-slate-50 text-slate-400 text-xs font-semibold cursor-not-allowed"
                        >
                            {label}
                        </span>
                    );
                }

                return (
                    <Link
                        key={idx}
                        href={link.url}
                        preserveScroll
                        className={`px-2.5 py-1.5 rounded-md border text-xs font-bold transition ${
                            link.active
                                ? 'bg-accent border-accent text-white shadow-2xs'
                                : 'bg-surface border-slate-200 text-slate-600 hover:bg-slate-50 hover:text-accent'
                        }`}
                    >
                        {label}
                    </Link>
                );
            })}
        </nav>
    );
}
