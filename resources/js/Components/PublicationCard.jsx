import { ArrowUpRight, BookOpenText } from 'lucide-react';
import { Link } from '@inertiajs/react';

export default function PublicationCard({ publication }) {
    const authors = publication.authors || [];

    return (
        <article className="theme-card flex h-full flex-col rounded-3xl border p-5 shadow-sm transition-all duration-200 hover:-translate-y-0.5 hover:shadow-md sm:p-6">
            <div className="flex items-center justify-between gap-3">
                <span className="inline-flex items-center gap-2 rounded-full bg-[var(--color-primary-soft)] px-3 py-1 text-xs font-semibold text-[var(--color-primary)]">
                    <BookOpenText aria-hidden="true" size={14} />
                    {publication.bidang_ilmu}
                </span>
                <span className="shrink-0 text-xs font-medium text-[var(--text-secondary)]">
                    {publication.tahun_terbit}
                </span>
            </div>
            <h3 className="mt-4 line-clamp-2 text-lg font-bold leading-snug">
                <Link
                    className="transition hover:text-[var(--color-primary)]"
                    href={route('katalog.show', publication.id)}
                >
                    {publication.judul}
                </Link>
            </h3>
            <p className="mt-2 line-clamp-3 flex-1 text-sm leading-6 text-[var(--text-secondary)]">
                {publication.abstrak}
            </p>
            <p className="mt-4 line-clamp-1 text-xs font-medium text-[var(--text-secondary)]">
                {authors.map((author) => author.name).join(', ') || 'Penulis REPLIKA'}
            </p>
            <div className="mt-4 flex items-center justify-between gap-3 border-t border-[var(--border-color)] pt-4">
                <span className="truncate text-xs text-[var(--text-secondary)]">
                    {publication.jenis_publikasi}
                    {publication.akreditasi
                        ? ` · ${publication.akreditasi}`
                        : ''}
                </span>
                <Link
                    aria-label={`Baca detail ${publication.judul}`}
                    className="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-[var(--color-primary-soft)] text-[var(--color-primary)] transition hover:bg-[var(--color-primary)] hover:text-white"
                    href={route('katalog.show', publication.id)}
                >
                    <ArrowUpRight aria-hidden="true" size={17} />
                </Link>
            </div>
        </article>
    );
}
