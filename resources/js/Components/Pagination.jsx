import { Link } from '@inertiajs/react';

function labelForLink(label) {
    if (label.includes('Previous')) {
        return 'Sebelumnya';
    }

    if (label.includes('Next')) {
        return 'Berikutnya';
    }

    return label.replace(/&laquo;|&raquo;/g, '');
}

export default function Pagination({ links = [], preserveState = false }) {
    if (links.length < 2) {
        return null;
    }

    return (
        <nav aria-label="Navigasi halaman" className="flex flex-wrap gap-2">
            {links.map((link, index) => {
                const className = `grid min-h-10 min-w-10 place-items-center rounded-xl border px-3 text-sm font-medium transition ${
                    link.active
                        ? 'border-[var(--color-primary)] bg-[var(--color-primary)] text-white'
                        : 'border-[var(--border-color)] bg-[var(--bg-surface)] text-[var(--text-secondary)] hover:border-[var(--color-primary)] hover:text-[var(--color-primary)]'
                } ${link.url ? '' : 'cursor-not-allowed opacity-50'}`;
                const label = labelForLink(link.label);

                return link.url ? (
                    <Link
                        aria-current={link.active ? 'page' : undefined}
                        className={className}
                        href={link.url}
                        key={`${link.label}-${index}`}
                        preserveScroll
                        preserveState={preserveState}
                    >
                        {label}
                    </Link>
                ) : (
                    <span
                        aria-disabled="true"
                        className={className}
                        key={`${link.label}-${index}`}
                    >
                        {label}
                    </span>
                );
            })}
        </nav>
    );
}
