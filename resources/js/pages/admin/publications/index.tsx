import { Head, Link, router } from '@inertiajs/react';
import { ArrowRight, FileText, Plus, Search } from 'lucide-react';
import { useState } from 'react';
import PublicationNavigation, {
    primary,
    PublicationStatus,
    secondary,
    steps,
    type PublicationRow,
    type PublicationType,
} from '@/components/admin/publications/publication-navigation';

type Props = {
    publicationType: PublicationType;
    tab: 'draft' | 'list';
    filters: { q: string };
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

export default function PublicationIndex({
    publicationType,
    tab,
    filters,
    publications,
}: Props) {
    const draft = tab === 'draft';
    const url = draft ? publicationType.draft_url : publicationType.list_url;
    const heading = draft
        ? `Draft ${publicationType.label}`
        : `Daftar ${publicationType.label}`;

    return (
        <>
            <Head title={heading} />
            <PublicationNavigation publicationType={publicationType} tab={tab}>
                <section className="space-y-4 rounded-replika-20 border border-replika-surface-alt bg-white p-4 sm:p-6">
                    <div className="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <h2 className="text-lg font-black">{heading}</h2>
                            <p className="mt-1 text-sm font-semibold text-slate-500">
                                {draft
                                    ? 'Lihat draft yang tersimpan dan progres pengisiannya.'
                                    : 'Pantau pengajuan setelah dikirim untuk validasi.'}
                            </p>
                        </div>
                        <Link
                            href={publicationType.create_url}
                            className={primary}
                        >
                            <Plus size={17} /> Permohonan Baru
                        </Link>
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
                                      : 'Belum ada pengajuan'}
                            </h3>
                            <p className="max-w-sm text-sm text-slate-500">
                                {filters.q
                                    ? 'Coba kata kunci lain atau reset pencarian.'
                                    : draft
                                      ? 'Buat permohonan baru untuk mulai mengisi draft.'
                                      : 'Pengajuan yang sudah dikirim akan tampil di sini.'}
                            </p>
                        </div>
                    ) : (
                        <div className="overflow-x-auto rounded-xl border border-replika-surface-alt">
                            <table className="w-full min-w-[720px] text-left text-sm">
                                <thead className="bg-slate-50 text-xs font-bold text-slate-600">
                                    <tr>
                                        <th scope="col" className="p-3">
                                            Judul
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
                                    {publications.data.map((item) => (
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
                                                    #{item.id}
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
                                                            {item.current_step}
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
                                                <Link
                                                    href={item.show_url}
                                                    className="inline-flex items-center gap-1 font-bold whitespace-nowrap text-replika-accent-5 hover:underline"
                                                >
                                                    {draft
                                                        ? 'Buka draft'
                                                        : 'Detail'}{' '}
                                                    <ArrowRight size={15} />
                                                </Link>
                                            </td>
                                        </tr>
                                    ))}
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
