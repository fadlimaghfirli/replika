import { Link } from '@inertiajs/react';
import { BookOpen, FileText, Lightbulb, Plus } from 'lucide-react';
import type { ReactNode } from 'react';

export type PublicationType = {
    label: string;
    kind: 'artikel' | 'buku' | 'hki';
    draft_url: string;
    create_url: string;
    list_url: string;
};

export type PublicationRow = {
    id: number;
    reference_number: string;
    title: string | null;
    owner: string | null;
    creator: string;
    status: string;
    status_label: string;
    current_step: number;
    updated_at: string | null;
    show_url: string;
    continue_url?: string | null;
    delete_url?: string | null;
    review_url?: string | null;
    history_url?: string;
    correction_url?: string | null;
    can_validate?: boolean;
    can_correct?: boolean;
};

export const steps = [
    'Informasi Umum',
    'Metadata',
    'Kepenulisan',
    'Dokumen',
    'Review',
];

export const primary =
    'inline-flex min-h-10 items-center justify-center gap-2 rounded-xl bg-replika-accent-5 px-4 py-2 text-sm font-bold text-white transition-colors hover:bg-blue-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-replika-accent-5 disabled:opacity-50';
export const secondary =
    'inline-flex min-h-10 items-center justify-center gap-2 rounded-xl border border-replika-surface-alt bg-white px-4 py-2 text-sm font-bold transition-colors hover:bg-slate-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-replika-accent-5';

export function PublicationStatus({
    publication,
}: {
    publication: PublicationRow;
}) {
    const tone =
        publication.status === 'approved'
            ? 'bg-emerald-100 text-emerald-800'
            : publication.status === 'rejected'
              ? 'bg-rose-100 text-rose-800'
              : publication.status === 'revision_required'
                ? 'bg-amber-100 text-amber-900'
                : publication.status === 'draft'
                  ? 'bg-slate-100 text-slate-600'
                  : 'bg-blue-50 text-blue-800';

    return (
        <span
            className={`inline-flex rounded-full px-3 py-1 text-xs font-bold ${tone}`}
        >
            {publication.status_label}
        </span>
    );
}

export default function PublicationNavigation({
    publicationType,
    tab,
    children,
}: {
    publicationType: PublicationType;
    tab: 'draft' | 'create' | 'list';
    children: ReactNode;
}) {
    const Icon = { artikel: FileText, buku: BookOpen, hki: Lightbulb }[
        publicationType.kind
    ];
    const tabs = [
        { key: 'list', label: 'Permohonan', href: publicationType.list_url },
        { key: 'draft', label: 'Draft', href: publicationType.draft_url },
    ];

    return (
        <div className="text-replika-accent-4 [color-scheme:light]">
            <header className="flex items-center gap-3 border-b border-replika-surface-alt bg-[#FAFBFC] px-4 py-5 sm:px-6 xl:px-8">
                <div className="grid size-10 shrink-0 place-items-center rounded-xl bg-white text-replika-accent-5 shadow-replika-1">
                    <Icon size={21} />
                </div>
                <div>
                    <h1 className="text-xl font-black sm:text-2xl">
                        {publicationType.label}
                    </h1>
                    <p className="text-sm font-semibold text-slate-500">
                        Pengelolaan publikasi ilmiah
                    </p>
                </div>
            </header>
            <div className="space-y-6 p-4 sm:p-6 xl:p-8">
                <nav
                    aria-label="Navigasi pengajuan publikasi"
                    className="flex flex-wrap items-center justify-between gap-4 border-b border-replika-surface-alt"
                >
                    <div
                        role="tablist"
                        aria-label="Daftar publikasi"
                        className="flex items-center gap-6"
                    >
                        {tabs.map((item) => (
                            <Link
                                key={item.key}
                                href={item.href}
                                role="tab"
                                aria-current={
                                    item.key === tab ? 'page' : undefined
                                }
                                aria-selected={item.key === tab}
                                className={`-mb-px border-b-2 px-1 py-3 text-sm font-bold transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-replika-accent-5 ${
                                    item.key === tab
                                        ? 'border-replika-accent-5 text-replika-accent-5'
                                        : 'border-transparent text-slate-500 hover:border-slate-300 hover:text-replika-accent-4'
                                }`}
                            >
                                {item.label}
                            </Link>
                        ))}
                    </div>
                    <Link
                        href={publicationType.create_url}
                        className={`${primary} mb-2`}
                    >
                        <Plus size={16} /> Permohonan Baru
                    </Link>
                </nav>
                {children}
            </div>
        </div>
    );
}
