import { Head, Link, router } from '@inertiajs/react';
import {
    BookOpen,
    ChevronLeft,
    ChevronRight,
    FileText,
    GraduationCap,
    Lightbulb,
    ListChecks,
    Pencil,
    Plus,
    Search,
    Trash2,
} from 'lucide-react';
import { useState } from 'react';
import { toast } from 'sonner';
import EntryDialog, {
    type Editor,
    type Entry,
} from '@/components/admin/master-data/entry-dialog';

const base = '/admin/data-master';
const cards = {
    'bidang-keilmuan': {
        icon: GraduationCap,
        tone: 'bg-replika-surface-4 text-replika-accent-5',
    },
    'jenis-artikel': {
        icon: FileText,
        tone: 'bg-replika-accent-10 text-replika-accent-7',
    },
    'jenis-buku': {
        icon: BookOpen,
        tone: 'bg-replika-surface-3 text-replika-accent-8',
    },
    'jenis-hki': { icon: Lightbulb, tone: 'bg-violet-100 text-violet-600' },
    'indeksasi-publikasi': {
        icon: ListChecks,
        tone: 'bg-teal-100 text-teal-700',
    },
};
type GroupKey = keyof typeof cards;
type Filters = {
    group: GroupKey;
    q: string;
    status: 'all' | 'active' | 'inactive';
};
type Props = {
    groups: { key: GroupKey; label: string; count: number }[];
    filters: Filters;
    entries: {
        data: Entry[];
        current_page: number;
        last_page: number;
        prev_page_url: string | null;
        next_page_url: string | null;
        from: number | null;
        to: number | null;
        total: number;
    };
};

function FilterBar({ filters }: { filters: Filters }) {
    const [search, setSearch] = useState(filters.q);

    function apply(status: string) {
        router.get(
            base,
            { group: filters.group, q: search.trim(), status },
            { preserveScroll: true },
        );
    }

    return (
        <form
            className="flex flex-col gap-2 sm:flex-row"
            role="search"
            onSubmit={(event) => {
                event.preventDefault();
                apply(filters.status);
            }}
        >
            <div className="flex min-w-0 flex-1 items-center rounded-xl border border-replika-surface-alt bg-white focus-within:border-replika-accent-5">
                <input
                    type="search"
                    value={search}
                    onChange={(event) => setSearch(event.target.value)}
                    maxLength={150}
                    aria-label="Cari berdasarkan nama"
                    placeholder="Cari berdasarkan nama"
                    className="h-11 min-w-0 flex-1 bg-transparent px-3 text-sm font-semibold outline-none"
                />
                <button
                    type="submit"
                    aria-label="Cari"
                    className="grid size-11 place-items-center rounded-xl text-slate-500 hover:text-replika-accent-5"
                >
                    <Search size={18} />
                </button>
            </div>
            <div className="flex items-center gap-2">
                <select
                    aria-label="Filter status"
                    value={filters.status}
                    onChange={(event) => apply(event.target.value)}
                    className="h-11 min-w-0 flex-1 rounded-xl border border-replika-surface-alt bg-white px-3 text-sm font-bold sm:w-40"
                >
                    <option value="all">Semua status</option>
                    <option value="active">Aktif</option>
                    <option value="inactive">Nonaktif</option>
                </select>
                {(filters.q || filters.status !== 'all') && (
                    <Link
                        href={base + '?group=' + filters.group}
                        preserveScroll
                        className="p-2 text-sm font-bold text-replika-accent-5 hover:underline"
                    >
                        Reset
                    </Link>
                )}
            </div>
        </form>
    );
}

function PageButton({
    href,
    next = false,
}: {
    href: string | null;
    next?: boolean;
}) {
    const label = next ? 'Halaman berikutnya' : 'Halaman sebelumnya';
    const Icon = next ? ChevronRight : ChevronLeft;
    const style =
        'grid size-10 place-items-center rounded-xl border border-replika-surface-alt';
    return href ? (
        <Link
            href={href}
            preserveScroll
            aria-label={label}
            className={style + ' hover:bg-blue-50 hover:text-replika-accent-5'}
        >
            <Icon size={18} />
        </Link>
    ) : (
        <button
            type="button"
            disabled
            aria-label={label}
            className={style + ' opacity-40'}
        >
            <Icon size={18} />
        </button>
    );
}

export default function MasterDataIndex({ groups, filters, entries }: Props) {
    const [editor, setEditor] = useState<Editor | null>(null);
    const [pending, setPending] = useState<number | null>(null);
    const label =
        groups.find((item) => item.key === filters.group)?.label ?? 'Kategori';
    const url = base + '/' + filters.group;

    function toggle(entry: Entry) {
        setPending(entry.id);
        router.patch(
            url + '/' + entry.id + '/status',
            { is_active: !entry.is_active },
            {
                preserveScroll: true,
                onSuccess: () => {
                    toast.success(
                        entry.is_active
                            ? 'Kategori dinonaktifkan.'
                            : 'Kategori diaktifkan.',
                    );
                },
                onError: () => {
                    toast.error('Status gagal diperbarui.');
                },
                onFinish: () => setPending(null),
            },
        );
    }

    return (
        <>
            <Head title="Data Master" />
            <div className="space-y-6 p-4 text-replika-accent-4 [color-scheme:light] sm:p-6 xl:p-8">
                <header>
                    <h1 className="text-xl font-black sm:text-2xl">
                        Data Master
                    </h1>
                    <p className="mt-1 text-sm font-semibold text-slate-500">
                        Kelola pilihan kategori untuk pengajuan publikasi.
                    </p>
                </header>
                <nav
                    aria-label="Kelompok data master"
                    className="grid grid-cols-2 gap-2 sm:gap-4 lg:grid-cols-3 2xl:grid-cols-5"
                >
                    {groups.map((group) => {
                        const { icon: Icon, tone } = cards[group.key];
                        const selected = filters.group === group.key;
                        return (
                            <Link
                                key={group.key}
                                href={base + '?group=' + group.key}
                                aria-current={selected ? 'page' : undefined}
                                className={
                                    'flex min-w-0 flex-col-reverse justify-between gap-3 rounded-replika-15 border p-3 transition-colors sm:flex-row sm:items-start sm:p-5 ' +
                                    (selected
                                        ? 'border-replika-accent-5 bg-blue-50/60 text-replika-accent-5 ring-1 ring-replika-accent-5'
                                        : 'border-replika-surface-alt hover:border-blue-300 hover:bg-slate-50')
                                }
                            >
                                <div className="min-w-0">
                                    <span className="block text-sm leading-snug font-bold wrap-anywhere">
                                        {group.label}
                                    </span>
                                    <span className="mt-1 block text-2xl font-black tabular-nums sm:text-3xl">
                                        {group.count.toLocaleString('id-ID')}
                                    </span>
                                </div>
                                <span
                                    className={
                                        'grid size-10 shrink-0 place-items-center rounded-xl ' +
                                        tone
                                    }
                                >
                                    <Icon size={21} />
                                </span>
                            </Link>
                        );
                    })}
                </nav>

                <section aria-labelledby="group-title" className="space-y-4">
                    <div className="flex flex-wrap items-center justify-between gap-3">
                        <h2 id="group-title" className="text-lg font-black">
                            {label}
                        </h2>
                        <button
                            type="button"
                            onClick={() => setEditor({ mode: 'create' })}
                            className="inline-flex min-h-11 items-center gap-1.5 rounded-xl bg-replika-accent-5 px-4 text-sm font-bold text-white hover:bg-blue-700"
                        >
                            <Plus size={18} /> Tambah{' '}
                            <span className="hidden sm:inline">{label}</span>
                        </button>
                    </div>
                    <FilterBar
                        key={JSON.stringify(filters)}
                        filters={filters}
                    />
                    <div className="overflow-hidden rounded-replika-15 border border-replika-surface-alt">
                        <table className="w-full table-fixed text-left text-sm">
                            <caption className="sr-only">
                                Daftar {label}
                            </caption>
                            <thead className="bg-replika-background-3 text-xs font-bold">
                                <tr>
                                    <th
                                        scope="col"
                                        className="hidden w-20 p-4 text-center md:table-cell"
                                    >
                                        Urutan
                                    </th>
                                    <th
                                        scope="col"
                                        className="px-3 py-4 sm:px-4"
                                    >
                                        Nama
                                    </th>
                                    <th
                                        scope="col"
                                        className="w-24 px-1 text-center sm:w-32"
                                    >
                                        Status
                                    </th>
                                    <th
                                        scope="col"
                                        className="w-12 text-center sm:w-28"
                                    >
                                        Aksi
                                    </th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-replika-surface">
                                {entries.data.map((entry) => (
                                    <tr
                                        key={entry.id}
                                        className="hover:bg-slate-50/70"
                                    >
                                        <td className="hidden p-4 text-center font-semibold tabular-nums md:table-cell">
                                            {entry.sort_order}
                                        </td>
                                        <th
                                            scope="row"
                                            className="px-3 py-3 font-bold wrap-anywhere sm:p-4"
                                        >
                                            {entry.name}
                                            {entry.description && (
                                                <span className="mt-1 block text-xs font-semibold whitespace-pre-line text-slate-500 sm:text-sm">
                                                    {entry.description}
                                                </span>
                                            )}
                                            <span className="mt-1 block text-xs font-semibold text-slate-500 md:hidden">
                                                Urutan {entry.sort_order}
                                            </span>
                                        </th>
                                        <td className="text-center">
                                            <button
                                                type="button"
                                                role="switch"
                                                aria-checked={entry.is_active}
                                                aria-label={
                                                    'Status ' + entry.name
                                                }
                                                title={
                                                    entry.is_active
                                                        ? 'Nonaktifkan'
                                                        : 'Aktifkan'
                                                }
                                                disabled={pending !== null}
                                                onClick={() => toggle(entry)}
                                                className="inline-flex min-h-11 flex-col items-center justify-center gap-1 rounded-lg px-1 text-xs font-bold disabled:opacity-60 sm:flex-row sm:gap-2"
                                            >
                                                <span
                                                    className={
                                                        'flex h-5 w-9 items-center rounded-full p-0.5 ' +
                                                        (entry.is_active
                                                            ? 'bg-replika-accent-7'
                                                            : 'bg-slate-400')
                                                    }
                                                >
                                                    <span
                                                        className={
                                                            'size-4 rounded-full bg-white shadow-sm motion-safe:transition-transform ' +
                                                            (entry.is_active
                                                                ? 'translate-x-4'
                                                                : '')
                                                        }
                                                    />
                                                </span>
                                                {entry.is_active
                                                    ? 'Aktif'
                                                    : 'Nonaktif'}
                                            </button>
                                        </td>
                                        <td>
                                            <div className="flex flex-col items-center justify-center py-1 sm:flex-row">
                                                <button
                                                    type="button"
                                                    aria-label={
                                                        'Ubah ' + entry.name
                                                    }
                                                    title="Ubah"
                                                    className="grid size-10 place-items-center rounded-xl text-replika-accent-5 hover:bg-blue-50"
                                                    onClick={() =>
                                                        setEditor({
                                                            mode: 'edit',
                                                            entry,
                                                        })
                                                    }
                                                >
                                                    <Pencil size={17} />
                                                </button>
                                                <button
                                                    type="button"
                                                    aria-label={
                                                        'Hapus ' + entry.name
                                                    }
                                                    title="Hapus"
                                                    className="grid size-10 place-items-center rounded-xl text-rose-600 hover:bg-rose-50"
                                                    onClick={() =>
                                                        setEditor({
                                                            mode: 'delete',
                                                            entry,
                                                        })
                                                    }
                                                >
                                                    <Trash2 size={17} />
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                ))}
                                {entries.data.length === 0 && (
                                    <tr>
                                        <td
                                            colSpan={4}
                                            className="px-4 py-12 text-center font-semibold text-slate-500"
                                        >
                                            {filters.q ||
                                            filters.status !== 'all'
                                                ? 'Tidak ada data yang cocok dengan pencarian atau filter.'
                                                : 'Belum ada data. Gunakan tombol Tambah untuk memulai.'}
                                        </td>
                                    </tr>
                                )}
                            </tbody>
                        </table>
                        {entries.total > 0 && (
                            <nav
                                aria-label="Halaman tabel"
                                className="flex flex-wrap items-center justify-between gap-2 border-t border-replika-surface px-3 py-3 text-xs font-bold tabular-nums sm:px-4 sm:text-sm"
                            >
                                <span>
                                    {entries.from}–{entries.to} dari{' '}
                                    {entries.total} data
                                </span>
                                <div className="flex items-center gap-3">
                                    <PageButton href={entries.prev_page_url} />
                                    <span>
                                        {entries.current_page} /{' '}
                                        {entries.last_page}
                                    </span>
                                    <PageButton
                                        href={entries.next_page_url}
                                        next
                                    />
                                </div>
                            </nav>
                        )}
                    </div>
                </section>
            </div>
            {editor && (
                <EntryDialog
                    editor={editor}
                    url={url}
                    label={label}
                    close={() => setEditor(null)}
                />
            )}
        </>
    );
}
