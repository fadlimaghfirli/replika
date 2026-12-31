import { Head, Link, router } from '@inertiajs/react';
import {
    ChevronDown,
    Clock3,
    Download,
    Plus,
    RotateCcw,
    Search,
    UserCheck,
    Users,
    UserX,
} from 'lucide-react';
import { useState } from 'react';
import AccountPanel from '@/components/admin/users/account-panel';
import ImportWizard from '@/components/admin/users/import-wizard';
import {
    academic,
    base,
    control,
    exportUrl,
    labels,
    listUrl,
    primary,
    roles,
    type Filters,
    type Panel,
    type UserPage,
} from '@/components/admin/users/user-data';
import UserTable from '@/components/admin/users/user-table';

const cards = [
    {
        key: 'all',
        label: 'Semua pengguna',
        icon: Users,
        tone: 'bg-replika-surface-4 text-replika-accent-5',
    },
    {
        key: 'aktif',
        label: labels.aktif,
        icon: UserCheck,
        tone: 'bg-replika-accent-10 text-replika-accent-7',
    },
    {
        key: 'menunggu_aktivasi',
        label: labels.menunggu_aktivasi,
        icon: Clock3,
        tone: 'bg-replika-surface-3 text-orange-700',
    },
    {
        key: 'nonaktif',
        label: labels.nonaktif,
        icon: UserX,
        tone: 'bg-rose-100 text-rose-700',
    },
] as const;

function Choice({
    label,
    value,
    options,
    choose,
}: {
    label: string;
    value: string;
    options: [string, string][];
    choose: (value: string) => void;
}) {
    return (
        <div className="relative min-w-0">
            <select
                aria-label={label}
                className={
                    control + ' cursor-pointer appearance-none truncate pr-8'
                }
                value={value}
                onChange={(event) => choose(event.target.value)}
            >
                <option value="">{label}</option>
                {options.map(([key, text]) => (
                    <option key={key} value={key}>
                        {text}
                    </option>
                ))}
            </select>
            <ChevronDown
                aria-hidden="true"
                size={15}
                className="pointer-events-none absolute top-1/2 right-3 -translate-y-1/2"
            />
        </div>
    );
}

function FilterBar({ filters, years }: Pick<UserPage, 'filters' | 'years'>) {
    const [search, setSearch] = useState(filters.q);
    const lecturer = filters.role === 'dosen';

    function apply(changes: Partial<Filters>) {
        const next = { ...filters, q: search.trim(), ...changes };
        if (next.role === 'dosen') {
            next.academic_status = '';
            next.cohort_year = '';
        }
        router.get(listUrl(next), {}, { preserveScroll: true });
    }

    return (
        <form
            role="search"
            className="flex flex-col gap-2 @min-[900px]:flex-row"
            onSubmit={(event) => {
                event.preventDefault();
                apply({});
            }}
        >
            <div className="flex min-w-0 items-center rounded-xl border border-replika-surface-alt bg-white focus-within:border-replika-accent-5 @min-[900px]:flex-1">
                <input
                    type="search"
                    aria-label="Cari nama, email, NIM, NIDN, atau NIP"
                    maxLength={150}
                    placeholder="Cari nama, email, NIM, NIDN, atau NIP"
                    className="h-11 min-w-0 flex-1 truncate bg-transparent pl-3 text-sm font-semibold outline-none placeholder:text-slate-400"
                    value={search}
                    onChange={(event) => setSearch(event.target.value)}
                />
                <button
                    type="submit"
                    aria-label="Cari pengguna"
                    className="grid size-11 place-items-center rounded-xl text-slate-500 hover:text-replika-accent-5"
                >
                    <Search size={18} />
                </button>
            </div>
            <div
                className={
                    lecturer
                        ? '@min-[900px]:w-44'
                        : 'grid gap-2 @min-[490px]:grid-cols-3 @min-[900px]:w-[525px]'
                }
            >
                <Choice
                    label="Semua peran"
                    options={Object.entries(roles)}
                    value={filters.role}
                    choose={(role) => apply({ role })}
                />
                {!lecturer && (
                    <>
                        <Choice
                            label="Status akademik"
                            options={Object.entries(academic)}
                            value={filters.academic_status}
                            choose={(value) =>
                                apply({ academic_status: value })
                            }
                        />
                        <Choice
                            label="Semua angkatan"
                            options={years.map((year) => [
                                String(year),
                                String(year),
                            ])}
                            value={filters.cohort_year}
                            choose={(value) => apply({ cohort_year: value })}
                        />
                    </>
                )}
            </div>
        </form>
    );
}

export default function UsersIndex({
    users,
    filters,
    counts,
    years,
    currentYear,
}: UserPage) {
    const [panel, setPanel] = useState<Panel | null>(null);
    const filtered = Object.values(filters).some(Boolean);
    return (
        <>
            <Head title="Pengguna" />
            <div className="@container space-y-6 p-4 text-replika-accent-4 [color-scheme:light] sm:p-6 xl:p-8">
                <header>
                    <h1 className="text-xl font-black sm:text-2xl">Pengguna</h1>
                    <p className="mt-1 text-sm font-semibold text-slate-500">
                        Kelola akun mahasiswa dan dosen Pendidikan Informatika.
                    </p>
                </header>
                <nav
                    aria-label="Status akun"
                    className="grid grid-cols-2 gap-2 @min-[500px]:gap-4 @min-[760px]:grid-cols-4"
                >
                    {cards.map(({ key, label, icon: Icon, tone }) => {
                        const status = key === 'all' ? '' : key;
                        const selected = filters.status === status;
                        return (
                            <Link
                                key={key}
                                href={listUrl({ ...filters, status })}
                                preserveScroll
                                aria-current={selected ? 'page' : undefined}
                                className={
                                    'flex min-w-0 flex-col-reverse justify-between gap-3 rounded-replika-15 border p-3 transition-colors @min-[500px]:flex-row @min-[500px]:items-start @min-[960px]:p-5 ' +
                                    (selected
                                        ? 'border-replika-accent-5 bg-blue-50/60 text-replika-accent-5 ring-1 ring-replika-accent-5'
                                        : 'border-replika-surface-alt hover:border-blue-300 hover:bg-slate-50')
                                }
                            >
                                <div className="min-w-0">
                                    <span className="block text-sm leading-snug font-bold wrap-anywhere">
                                        {label}
                                    </span>
                                    <span className="mt-1 block text-2xl font-black tabular-nums @min-[500px]:text-3xl">
                                        {counts[key].toLocaleString('id-ID')}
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
                <section aria-labelledby="users-title" className="space-y-4">
                    <div className="flex flex-wrap items-center justify-between gap-2">
                        <h2 id="users-title" className="text-lg font-black">
                            Daftar Pengguna
                        </h2>
                        <div className="flex flex-wrap items-center gap-2">
                            <ImportWizard initialRole={filters.role} />
                            <a
                                href={exportUrl(filters)}
                                className="inline-flex min-h-11 items-center justify-center gap-1.5 rounded-xl border border-replika-surface-alt bg-white px-4 text-sm font-bold text-replika-accent-4 transition-colors hover:border-replika-accent-5 hover:text-replika-accent-5"
                                aria-label="Ekspor Excel sesuai filter"
                                title="Ekspor seluruh pengguna sesuai filter"
                            >
                                <Download size={18} aria-hidden="true" /> Ekspor
                                Excel
                            </a>
                            <button
                                type="button"
                                className={primary}
                                aria-label="Tambah Pengguna"
                                onClick={() => setPanel({ mode: 'create' })}
                            >
                                <Plus size={18} /> Tambah{' '}
                                <span className="hidden @min-[500px]:inline">
                                    Pengguna
                                </span>
                            </button>
                        </div>
                    </div>
                    <FilterBar
                        key={JSON.stringify(filters)}
                        filters={filters}
                        years={years}
                    />
                    {filtered && (
                        <div className="flex flex-wrap items-center justify-between gap-2 text-xs font-bold text-slate-500">
                            <span>
                                {users.total.toLocaleString('id-ID')} pengguna
                                sesuai filter
                            </span>
                            <Link
                                href={base}
                                preserveScroll
                                className="inline-flex items-center gap-1.5 py-1 text-replika-accent-5 hover:underline"
                            >
                                <RotateCcw size={14} /> Hapus filter
                            </Link>
                        </div>
                    )}
                    <UserTable
                        users={users}
                        filters={filters}
                        open={setPanel}
                    />
                </section>
                {panel && (
                    <AccountPanel
                        panel={panel}
                        initialRole={filters.role}
                        currentYear={currentYear}
                        close={() => setPanel(null)}
                    />
                )}
            </div>
        </>
    );
}
