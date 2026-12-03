import React from 'react';
import { Link } from '@inertiajs/react';

export default function Pagination({ links = [] }) {
    if (!Array.isArray(links) || links.length <= 3) return null;

    return (
        <nav className="flex flex-wrap items-center justify-end gap-1.5" aria-label="Pagination">
            {links.map((link, idx) => {
                const label = (link.label || '')
                    .replace(/&laquo;/g, '«')
                    .replace(/&raquo;/g, '»')
                    .replace(/<[^>]+>/g, '');

                if (!link.url) {
                    return (
                        <span
                            key={idx}
                            className="px-2.5 py-1.5 rounded-[6px] border border-border bg-page text-neutral text-[12px] font-medium cursor-not-allowed"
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
                        className={`px-2.5 py-1.5 rounded-[6px] border text-[12px] font-medium transition ${
                            link.active
                                ? 'bg-primary border-primary text-white'
                                : 'bg-surface border-border text-text-muted hover:bg-page hover:text-primary'
                        }`}
                    >
                        {label}
                    </Link>
                );
            })}
        </nav>
    );
}
