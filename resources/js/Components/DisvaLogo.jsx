import React from 'react';

export default function DisvaLogo({
    size = 'w-10 h-10',
    rounded = 'rounded-lg',
    padding = 'p-1',
    className = '',
}) {
    return (
        <div
            className={`${size} ${rounded} overflow-hidden flex items-center justify-center shrink-0 bg-white ${padding} shadow-sm ${className}`.trim()}
        >
            <img src="/images/logo-disva.png" alt="Logo DISVA" className="w-full h-full object-contain" />
        </div>
    );
}
