import { Link } from '@inertiajs/react';
import {
    ChevronLeft,
    ChevronRight,
    Mail,
    Pencil,
    Power,
    Search,
    Users,
} from 'lucide-react';
import {
    academic,
    labels,
    listUrl,
    roles,
    type Account,
    type Filters,
    type Panel,
    type UserPage,
} from './user-data';

const tones = {
    aktif: 'bg-emerald-50 text-emerald-700',
    nonaktif: 'bg-rose-50 text-rose-700',
    menunggu_aktivasi: 'bg-amber-50 text-amber-800',
};

type Open = (panel: Panel) => void;

function Actions({ user, open }: { user: Account; open: Open }) {
    const inactive = user.account_status === 'nonaktif';
    const blocked = inactive && user.academic_status === 'nonaktif';
    const toggle = inactive ? 'Aktifkan' : 'Nonaktifkan';
    const style =
        'inline-flex min-h-10 min-w-10 items-center justify-center gap-1.5 rounded-xl px-2 text-xs font-bold transition-colors hover:bg-slate-100 focus-visible:outline-replika-accent-5';
    return (
        <div className="flex flex-wrap items-center justify-start @min-[700px]:justify-center">
            <button
                type="button"
                className={style + ' text-replika-accent-5'}
                title="Ubah pengguna"
                aria-label={'Ubah ' + user.name}
                onClick={() => open({ mode: 'edit', user })}
            >
                <Pencil size={17} />
                <span className="@min-[700px]:hidden">Ubah</span>
            </button>
            {user.account_status === 'menunggu_aktivasi' && (
                <button
                    type="button"
                    className={style + ' text-amber-700'}
                    title="Kirim undangan aktivasi"
                    aria-label={'Kirim undangan aktivasi untuk ' + user.name}
                    onClick={() => open({ mode: 'invite', user })}
                >
                    <Mail size={18} />
                    <span className="@min-[700px]:hidden">Undang</span>
                </button>
            )}
            {!blocked && (
                <button
                    type="button"
                    className={
                        style +
                        (inactive ? ' text-emerald-700' : ' text-rose-600')
                    }
                    title={toggle + ' akun'}
                    aria-label={toggle + ' akun ' + user.name}
                    onClick={() => open({ mode: 'status', user })}
                >
                    <Power size={18} />
                    <span className="@min-[700px]:hidden">{toggle}</span>
                </button>
            )}
        </div>
    );
}

function UserRow({ user, open }: { user: Account; open: Open }) {
    const student = user.role === 'mahasiswa';
    const initials = user.name
        .trim()
        .split(/\s+/)
        .slice(0, 2)
        .map((part) => part.charAt(0))
        .join('')
        .toUpperCase();
    return (
        <tr className="block space-y-2 p-3 transition-colors hover:bg-slate-50/60 @min-[700px]:table-row @min-[700px]:space-y-0 @min-[700px]:p-0">
            <td className="block @min-[700px]:table-cell @min-[700px]:px-4 @min-[700px]:py-4">
                <div className="flex min-w-0 items-center gap-3">
                    <span
                        aria-hidden="true"
                        className={
                            'grid size-10 shrink-0 place-items-center rounded-full text-sm font-black ' +
                            (student
                                ? 'bg-replika-surface-4 text-blue-700'
                                : 'bg-violet-100 text-violet-700')
                        }
                    >
                        {initials}
                    </span>
                    <div className="min-w-0 space-y-1 wrap-anywhere">
                        <div className="font-bold">{user.name}</div>
                        <div className="text-xs font-semibold text-slate-500">
                            {user.email}
                        </div>
                    </div>
                </div>
            </td>
            <td className="block font-bold wrap-anywhere @min-[700px]:table-cell @min-[700px]:px-2">
                {roles[user.role]}
                <span className="ml-2 text-xs font-semibold text-slate-500 @min-[700px]:mt-1 @min-[700px]:ml-0 @min-[700px]:block">
                    {student
                        ? 'NIM ' + (user.nim ?? '—')
                        : 'NIDN ' + (user.nidn ?? '—')}
                </span>
            </td>
            <td className="block text-xs font-semibold wrap-anywhere text-slate-500 @min-[700px]:table-cell @min-[700px]:px-2">
                {student ? (
                    <>
                        {user.academic_status
                            ? academic[user.academic_status]
                            : '—'}
                        {user.cohort_year && (
                            <span className="ml-2 @min-[700px]:mt-1 @min-[700px]:ml-0 @min-[700px]:block">
                                Angkatan {user.cohort_year}
                            </span>
                        )}
                    </>
                ) : (
                    <span
                        className={user.nip ? '' : 'hidden @min-[700px]:inline'}
                    >
                        {user.nip ? 'NIP ' + user.nip : '—'}
                    </span>
                )}
            </td>
            <td className="block @min-[700px]:table-cell @min-[700px]:text-center">
                <span
                    className={
                        'inline-flex items-center gap-1.5 rounded-full px-2.5 py-1.5 text-xs font-bold ' +
                        tones[user.account_status]
                    }
                >
                    <span
                        aria-hidden="true"
                        className="size-1.5 shrink-0 rounded-full bg-current"
                    />
                    {labels[user.account_status]}
                </span>
                {user.academic_status === 'nonaktif' && (
                    <span className="mt-1 block text-xs font-semibold text-slate-500">
                        Ubah status akademik untuk mengaktifkan
                    </span>
                )}
            </td>
            <td className="block border-t border-replika-surface pt-1 @min-[700px]:table-cell @min-[700px]:border-0 @min-[700px]:pt-0">
                <Actions user={user} open={open} />
            </td>
        </tr>
    );
}

function PageButton({ href, next = false }: { href?: string; next?: boolean }) {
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

export default function UserTable({
    users,
    filters,
    open,
}: {
    users: UserPage['users'];
    filters: Filters;
    open: Open;
}) {
    const page = users.current_page;
    const filtered = Object.values(filters).some(Boolean);
    const Icon = filtered ? Search : Users;
    return (
        <div className="overflow-hidden rounded-replika-15 border border-replika-surface-alt">
            {users.data.length === 0 ? (
                <div role="status" className="space-y-2 px-4 py-12 text-center">
                    <Icon
                        className="mx-auto mb-3 text-replika-accent"
                        size={30}
                    />
                    <p className="font-black">
                        {filtered
                            ? 'Pengguna tidak ditemukan'
                            : 'Belum ada pengguna'}
                    </p>
                    <p className="text-sm font-semibold text-slate-500">
                        {filtered
                            ? 'Coba kata kunci lain atau hapus filter.'
                            : 'Pilih Tambah Pengguna untuk membuat akun pertama.'}
                    </p>
                </div>
            ) : (
                <table className="block w-full table-fixed text-left text-sm @min-[700px]:table">
                    <caption className="sr-only">
                        Daftar akun mahasiswa dan dosen
                    </caption>
                    <thead className="hidden bg-replika-background-3 text-xs font-bold @min-[700px]:table-header-group">
                        <tr>
                            <th scope="col" className="p-4">
                                Pengguna
                            </th>
                            <th scope="col" className="w-[18%] px-2">
                                Identitas
                            </th>
                            <th scope="col" className="w-[17%] px-2">
                                Akademik / NIP
                            </th>
                            <th scope="col" className="w-[146px] text-center">
                                Status akun
                            </th>
                            <th scope="col" className="w-[130px] text-center">
                                Aksi
                            </th>
                        </tr>
                    </thead>
                    <tbody className="block divide-y divide-replika-surface @min-[700px]:table-row-group">
                        {users.data.map((user) => (
                            <UserRow key={user.id} user={user} open={open} />
                        ))}
                    </tbody>
                </table>
            )}
            <footer className="flex flex-wrap items-center justify-between gap-3 border-t border-replika-surface px-4 py-3 text-sm font-bold">
                <p aria-live="polite">
                    {users.total
                        ? users.from + '–' + users.to + ' dari ' + users.total
                        : '0'}{' '}
                    pengguna
                </p>
                {users.last_page > 1 && (
                    <nav
                        aria-label="Halaman pengguna"
                        className="flex items-center gap-3"
                    >
                        <PageButton
                            href={
                                page > 1
                                    ? listUrl(filters, page - 1)
                                    : undefined
                            }
                        />
                        <span className="tabular-nums">
                            {page} / {users.last_page}
                        </span>
                        <PageButton
                            next
                            href={
                                page < users.last_page
                                    ? listUrl(filters, page + 1)
                                    : undefined
                            }
                        />
                    </nav>
                )}
            </footer>
        </div>
    );
}
