import { Head, Link, router } from '@inertiajs/react';
import {
    ArrowRight,
    CheckCircle2,
    ClipboardCheck,
    Eye,
    FileText,
    History,
    Pencil,
    Search,
    Trash2,
    XCircle,
} from 'lucide-react';
import { useState } from 'react';
import PublicationNavigation, {
    PublicationStatus,
    secondary,
    steps,
    type PublicationRow,
    type PublicationType,
} from '@/components/admin/publications/publication-navigation';

type QueueSummary = {
    total: number;
    pending_review: number;
    revision_required: number;
    approved: number;
    rejected: number;
};

type Props = {
    publicationType: PublicationType;
    tab: 'draft' | 'list';
    success?: string | null;
    filters: { q: string };
    queueSummary: QueueSummary | null;
    publications: {
        data: PublicationRow[];
        current_page: number;
        last_page: number;
        total: number;
        prev_page_url: string | null;
        next_page_url: string | null;
    };
};

function SearchBar({ url, query }: { url: string; query: string }) {
    const [search, setSearch] = useState(query);

    return (
        <form
            role="search"
            className="flex flex-wrap items-center gap-2"
            onSubmit={(event) => {
                event.preventDefault();
                router.get(url, { q: search.trim() }, { preserveScroll: true });
            }}
        >
            <div className="flex min-w-0 flex-1 items-center rounded-xl border border-replika-surface-alt bg-white px-3 focus-within:border-replika-accent-5">
                <Search size={18} className="shrink-0 text-slate-400" />
                <input
                    type="search"
                    aria-label="Cari judul publikasi"
                    placeholder="Cari judul publikasi..."
                    maxLength={150}
                    value={search}
                    onChange={(event) => setSearch(event.target.value)}
                    className="h-11 min-w-0 flex-1 bg-transparent px-3 text-sm outline-none"
                />
            </div>
            <button type="submit" className={secondary}>
                Cari
            </button>
            {query !== '' && (
                <Link href={url} className={secondary}>
                    Reset
                </Link>
            )}
        </form>
    );
}

function QueueSummaryCards({ summary }: { summary: QueueSummary }) {
    const items = [
        {
            label: 'Perlu ditinjau',
            value: summary.pending_review,
            icon: ClipboardCheck,
            tone: 'border-blue-200 bg-blue-50 text-blue-800',
        },
        {
            label: 'Perlu Revisi',
            value: summary.revision_required,
            icon: Pencil,
            tone: 'border-amber-200 bg-amber-50 text-amber-800',
        },
        {
            label: 'Disetujui',
            value: summary.approved,
            icon: CheckCircle2,
            tone: 'border-emerald-200 bg-emerald-50 text-emerald-800',
        },
        {
            label: 'Ditolak',
            value: summary.rejected,
            icon: XCircle,
            tone: 'border-rose-200 bg-rose-50 text-rose-800',
        },
    ];

    return (
        <section aria-label="Ringkasan antrian permohonan">
            <p className="mb-3 text-xs font-semibold text-slate-500">
                Total {summary.total.toLocaleString('id-ID')} permohonan
                non-draft tercatat.
            </p>
            <div className="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                {items.map((item) => {
                    const Icon = item.icon;

                    return (
                        <div
                            key={item.label}
                            className={`flex items-center justify-between gap-3 rounded-xl border p-4 ${item.tone}`}
                        >
                            <div>
                                <p className="text-xs font-bold">
                                    {item.label}
                                </p>
                                <p className="mt-1 text-2xl font-black tabular-nums">
                                    {item.value.toLocaleString('id-ID')}
                                </p>
                            </div>
                            <Icon size={23} />
                        </div>
                    );
                })}
            </div>
        </section>
    );
}

export default function PublicationIndex({
    publicationType,
    tab,
    success,
    filters,
    queueSummary,
    publications,
}: Props) {
    const draft = tab === 'draft';
    const url = draft ? publicationType.draft_url : publicationType.list_url;
    const heading = draft
        ? `Draft ${publicationType.label}`
        : `Antrian Permohonan ${publicationType.label}`;

    return (
        <>
            <Head title={heading} />
            <PublicationNavigation publicationType={publicationType} tab={tab}>
                {success && (
                    <p
                        role="status"
                        className="rounded-xl border border-emerald-200 bg-emerald-50 p-3 text-sm font-semibold text-emerald-800"
                    >
                        {success}
                    </p>
                )}

                {!draft && queueSummary && (
                    <div className="space-y-3">
                        <div>
                            <h2 className="text-lg font-black">
                                Prioritas Validasi
                            </h2>
                            <p className="mt-1 text-sm font-semibold text-slate-500">
                                Permohonan yang baru diajukan dan sedang
                                divalidasi ditampilkan lebih dahulu.
                            </p>
                        </div>
                        <QueueSummaryCards summary={queueSummary} />
                    </div>
                )}

                <section className="space-y-4 rounded-replika-20 border border-replika-surface-alt bg-white p-4 sm:p-6">
                    <div className="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <h2 className="text-lg font-black">{heading}</h2>
                            <p className="mt-1 text-sm font-semibold text-slate-500">
                                {draft
                                    ? 'Lihat draft yang tersimpan dan progres pengisiannya.'
                                    : 'Periksa detail, lakukan validasi, dan pantau riwayat setiap permohonan.'}
                            </p>
                        </div>
                    </div>

                    <SearchBar
                        key={`${url}:${filters.q}`}
                        url={url}
                        query={filters.q}
                    />

                    {publications.data.length === 0 ? (
                        <div className="flex flex-col items-center gap-2 rounded-xl border border-dashed border-replika-surface-alt bg-slate-50 px-4 py-12 text-center">
                            <FileText size={32} className="text-slate-400" />
                            <h3 className="font-bold">
                                {filters.q
                                    ? 'Publikasi tidak ditemukan'
                                    : draft
                                      ? 'Belum ada draft'
                                      : 'Belum ada permohonan'}
                            </h3>
                            <p className="max-w-sm text-sm text-slate-500">
                                {filters.q
                                    ? 'Coba kata kunci lain atau reset pencarian.'
                                    : draft
                                      ? 'Buat permohonan baru untuk mulai mengisi draft.'
                                      : 'Permohonan yang dikirim pengguna akademik akan tampil di sini.'}
                            </p>
                        </div>
                    ) : (
                        <div className="overflow-x-auto rounded-xl border border-replika-surface-alt">
                            <table className="w-full min-w-[790px] text-left text-sm">
                                <thead className="bg-slate-50 text-xs font-bold text-slate-600">
                                    <tr>
                                        <th scope="col" className="p-3">
                                            Judul / Nomor Permohonan
                                        </th>
                                        <th scope="col" className="p-3">
                                            Pemilik / Pembuat
                                        </th>
                                        <th scope="col" className="p-3">
                                            {draft
                                                ? 'Progres langkah'
                                                : 'Status'}
                                        </th>
                                        <th scope="col" className="p-3">
                                            Diperbarui
                                        </th>
                                        <th scope="col" className="p-3">
                                            Aksi
                                        </th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-replika-surface-alt">
                                    {publications.data.map((item) => {
                                        const actionUrl =
                                            item.continue_url ??
                                            item.review_url ??
                                            item.correction_url;
                                        const actionTitle = item.continue_url
                                            ? 'Tindak lanjuti revisi'
                                            : item.review_url
                                              ? 'Validasi permohonan'
                                              : item.correction_url
                                                ? 'Koreksi publikasi'
                                                : 'Tidak ada tindakan lanjutan';
                                        const ActionIcon = item.continue_url
                                            ? ArrowRight
                                            : item.review_url
                                              ? ClipboardCheck
                                              : item.correction_url
                                                ? Pencil
                                                : ClipboardCheck;

                                        return (
                                            <tr
                                                key={item.id}
                                                className="hover:bg-slate-50/70"
                                            >
                                                <th
                                                    scope="row"
                                                    className="max-w-80 p-3 text-left font-bold wrap-anywhere"
                                                >
                                                    {item.title ||
                                                        'Draft tanpa judul'}
                                                    <span className="mt-1 block text-xs font-normal text-slate-500">
                                                        {item.reference_number}
                                                    </span>
                                                </th>
                                                <td className="p-3">
                                                    <div className="font-semibold">
                                                        {item.owner ||
                                                            'Belum dipilih'}
                                                    </div>
                                                    <div className="text-xs text-slate-500">
                                                        {item.creator}
                                                    </div>
                                                </td>
                                                <td className="p-3">
                                                    {draft ? (
                                                        <div className="min-w-28">
                                                            <span className="text-xs font-bold">
                                                                Langkah{' '}
                                                                {
                                                                    item.current_step
                                                                }
                                                                /5
                                                            </span>
                                                            <div className="mt-1 h-1.5 overflow-hidden rounded-full bg-slate-100">
                                                                <div
                                                                    className="h-full rounded-full bg-replika-accent-5"
                                                                    style={{
                                                                        width: `${item.current_step * 20}%`,
                                                                    }}
                                                                />
                                                            </div>
                                                            <span className="mt-1 block text-xs text-slate-500">
                                                                {
                                                                    steps[
                                                                        item.current_step -
                                                                            1
                                                                    ]
                                                                }
                                                            </span>
                                                        </div>
                                                    ) : (
                                                        <PublicationStatus
                                                            publication={item}
                                                        />
                                                    )}
                                                </td>
                                                <td className="p-3 whitespace-nowrap text-slate-600">
                                                    {item.updated_at || '—'}
                                                </td>
                                                <td className="p-3">
                                                    <div className="flex items-center gap-2">
                                                        <Link
                                                            href={item.show_url}
                                                            className="grid size-9 place-items-center rounded-lg border border-replika-surface-alt bg-white text-replika-accent-4 transition-colors hover:bg-slate-50 hover:text-replika-accent-5"
                                                            aria-label={`Lihat detail ${item.reference_number}`}
                                                            title="Lihat detail"
                                                        >
                                                            <Eye size={17} />
                                                        </Link>

                                                        {actionUrl ? (
                                                            <Link
                                                                href={actionUrl}
                                                                className="grid size-9 place-items-center rounded-lg border border-replika-surface-alt bg-white text-replika-accent-4 transition-colors hover:bg-slate-50 hover:text-replika-accent-5"
                                                                aria-label={`${actionTitle}: ${item.reference_number}`}
                                                                title={
                                                                    actionTitle
                                                                }
                                                            >
                                                                <ActionIcon
                                                                    size={17}
                                                                />
                                                            </Link>
                                                        ) : (
                                                            <button
                                                                type="button"
                                                                disabled
                                                                className="grid size-9 place-items-center rounded-lg border border-replika-surface-alt bg-slate-50 text-slate-300"
                                                                aria-label={
                                                                    actionTitle
                                                                }
                                                                title={
                                                                    actionTitle
                                                                }
                                                            >
                                                                <ActionIcon
                                                                    size={17}
                                                                />
                                                            </button>
                                                        )}

                                                        {draft &&
                                                        item.delete_url ? (
                                                            <button
                                                                type="button"
                                                                className="grid size-9 place-items-center rounded-lg border border-rose-200 bg-white text-rose-600 transition-colors hover:bg-rose-50 disabled:opacity-50"
                                                                aria-label={`Hapus ${item.reference_number}`}
                                                                title="Hapus draft"
                                                                onClick={() => {
                                                                    if (
                                                                        window.confirm(
                                                                            'Hapus draft ini? Draft akan diarsipkan dan riwayatnya tetap tersimpan.',
                                                                        )
                                                                    ) {
                                                                        router.delete(
                                                                            item.delete_url!,
                                                                            {
                                                                                preserveScroll: true,
                                                                            },
                                                                        );
                                                                    }
                                                                }}
                                                            >
                                                                <Trash2
                                                                    size={17}
                                                                />
                                                            </button>
                                                        ) : (
                                                            <Link
                                                                href={
                                                                    item.history_url ??
                                                                    `${item.show_url}#riwayat-status`
                                                                }
                                                                className="grid size-9 place-items-center rounded-lg border border-replika-surface-alt bg-white text-replika-accent-4 transition-colors hover:bg-slate-50 hover:text-replika-accent-5"
                                                                aria-label={`Lihat riwayat ${item.reference_number}`}
                                                                title="Lihat riwayat"
                                                            >
                                                                <History
                                                                    size={17}
                                                                />
                                                            </Link>
                                                        )}
                                                    </div>
                                                </td>
                                            </tr>
                                        );
                                    })}
                                </tbody>
                            </table>
                        </div>
                    )}

                    <div className="flex flex-wrap items-center justify-between gap-3 text-sm font-semibold text-slate-500">
                        <span>
                            {publications.total} publikasi · Halaman{' '}
                            {publications.current_page} dari{' '}
                            {publications.last_page}
                        </span>
                        <nav
                            aria-label="Halaman daftar publikasi"
                            className="flex gap-2"
                        >
                            {publications.prev_page_url ? (
                                <Link
                                    href={publications.prev_page_url}
                                    className={secondary}
                                >
                                    Sebelumnya
                                </Link>
                            ) : (
                                <button
                                    type="button"
                                    disabled
                                    className={`${secondary} opacity-40`}
                                >
                                    Sebelumnya
                                </button>
                            )}
                            {publications.next_page_url ? (
                                <Link
                                    href={publications.next_page_url}
                                    className={secondary}
                                >
                                    Berikutnya
                                </Link>
                            ) : (
                                <button
                                    type="button"
                                    disabled
                                    className={`${secondary} opacity-40`}
                                >
                                    Berikutnya
                                </button>
                            )}
                        </nav>
                    </div>
                </section>
            </PublicationNavigation>
        </>
    );
}
