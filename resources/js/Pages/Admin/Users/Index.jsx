import AppModal from '@/Components/AppModal';
import ConfirmDeleteModal from '@/Components/ConfirmDeleteModal';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import InputError from '@/Components/InputError';
import { Head, Link, router, useForm, usePage } from '@inertiajs/react';
import { Pencil, Plus, Search, Trash2, UsersRound } from 'lucide-react';
import { useState } from 'react';

const roleTabs = [
    { key: 'semua', label: 'Semua' },
    { key: 'admin', label: 'Admin' },
    { key: 'dosen', label: 'Dosen' },
    { key: 'mahasiswa', label: 'Mahasiswa' },
];

const roleLabels = {
    admin: 'Admin',
    dosen: 'Dosen',
    mahasiswa: 'Mahasiswa',
};

const inputClassName =
    'mt-1 w-full rounded-xl border border-[var(--border-color)] bg-[var(--bg-surface)] px-4 py-3 text-sm outline-none focus:border-[var(--color-primary)] focus:ring-2 focus:ring-[var(--color-primary)]/15';

function UserFormModal({ show, user, onClose }) {
    const form = useForm({
        name: user?.name ?? '',
        email: user?.email ?? '',
        role: user?.role ?? 'mahasiswa',
        password: '',
        password_confirmation: '',
        nip: user?.nip ?? '',
        nidn: user?.nidn ?? '',
        bidang_riset: user?.bidang_riset ?? '',
        nim: user?.nim ?? '',
        angkatan: user?.angkatan ?? '',
    });

    const submit = (event) => {
        event.preventDefault();
        const options = {
            onSuccess: () => {
                form.reset();
                onClose();
            },
            preserveScroll: true,
        };

        if (user) {
            form.patch(route('admin.users.update', user.id), options);
        } else {
            form.post(route('admin.users.store'), options);
        }
    };

    const field = (name, label, options = {}) => (
        <label
            className="block text-sm font-semibold"
            htmlFor={`user-${name}`}
            key={name}
        >
            {label}
            <input
                className={inputClassName}
                id={`user-${name}`}
                onChange={(event) => form.setData(name, event.target.value)}
                required={options.required}
                type={options.type || 'text'}
                value={form.data[name]}
                {...options.attributes}
            />
            <InputError className="mt-1.5" message={form.errors[name]} />
        </label>
    );

    return (
        <AppModal
            maxWidth="xl"
            onClose={onClose}
            show={show}
            title={`${user ? 'Ubah' : 'Tambah'} Pengguna`}
        >
            <form className="space-y-4" onSubmit={submit}>
                <div className="grid gap-4 sm:grid-cols-2">
                    {field('name', 'Nama Lengkap', { required: true })}
                    {field('email', 'Alamat Email', {
                        required: true,
                        type: 'email',
                    })}
                    <label className="block text-sm font-semibold" htmlFor="user-role">
                        Peran
                        <select
                            className={inputClassName}
                            id="user-role"
                            onChange={(event) =>
                                form.setData('role', event.target.value)
                            }
                            value={form.data.role}
                        >
                            <option value="admin">Admin</option>
                            <option value="dosen">Dosen</option>
                            <option value="mahasiswa">Mahasiswa</option>
                        </select>
                        <InputError className="mt-1.5" message={form.errors.role} />
                    </label>
                    {form.data.role === 'admin' &&
                        field('nip', 'NIP', { required: true })}
                    {form.data.role === 'dosen' && (
                        <>
                            {field('nidn', 'NIDN', { required: true })}
                            {field('bidang_riset', 'Bidang Riset')}
                        </>
                    )}
                    {form.data.role === 'mahasiswa' && (
                        <>
                            {field('nim', 'NIM', { required: true })}
                            {field('angkatan', 'Angkatan', {
                                required: true,
                                attributes: {
                                    inputMode: 'numeric',
                                    maxLength: 4,
                                },
                            })}
                        </>
                    )}
                    {field('password', user ? 'Kata Sandi Baru (Opsional)' : 'Kata Sandi', {
                        required: !user,
                        type: 'password',
                    })}
                    {field('password_confirmation', 'Konfirmasi Kata Sandi', {
                        required: !user,
                        type: 'password',
                    })}
                </div>

                <div className="flex justify-end gap-3 pt-2">
                    <button
                        className="rounded-xl border border-[var(--border-color)] px-4 py-2.5 text-sm font-semibold"
                        onClick={onClose}
                        type="button"
                    >
                        Batal
                    </button>
                    <button
                        className="rounded-xl bg-[var(--color-primary)] px-4 py-2.5 text-sm font-semibold text-white hover:bg-[var(--color-primary-hover)] disabled:opacity-60"
                        disabled={form.processing}
                        type="submit"
                    >
                        {form.processing ? 'Menyimpan...' : 'Simpan Pengguna'}
                    </button>
                </div>
            </form>
        </AppModal>
    );
}

function roleIdentity(user) {
    if (user.role === 'mahasiswa') {
        return user.nim ? `NIM ${user.nim}` : 'NIM belum diisi';
    }

    if (user.role === 'dosen') {
        return user.nidn ? `NIDN ${user.nidn}` : 'NIDN belum diisi';
    }

    return user.nip ? `NIP ${user.nip}` : 'NIP belum diisi';
}

export default function Index({ users, filters, summary }) {
    const { auth } = usePage().props;
    const [search, setSearch] = useState(filters.search);
    const [isFormOpen, setIsFormOpen] = useState(false);
    const [editingUser, setEditingUser] = useState(null);
    const [deletingUser, setDeletingUser] = useState(null);
    const deleteForm = useForm({});

    const closeForm = () => {
        setIsFormOpen(false);
        setEditingUser(null);
    };

    const searchUsers = (event) => {
        event.preventDefault();
        router.get(
            route('admin.users.index'),
            { role: filters.role, search },
            { preserveState: true, replace: true },
        );
    };

    const destroyUser = () => {
        deleteForm.delete(route('admin.users.destroy', deletingUser.id), {
            onSuccess: () => setDeletingUser(null),
        });
    };

    const rightSidebar = (
        <>
            <button
                className="flex w-full items-center justify-center gap-2 rounded-2xl bg-[var(--color-primary)] py-3.5 font-semibold text-white shadow-sm transition hover:bg-[var(--color-primary-hover)]"
                onClick={() => setIsFormOpen(true)}
                type="button"
            >
                <Plus aria-hidden="true" size={19} />
                Tambah Pengguna
            </button>
            <section className="rounded-2xl border border-[var(--border-color)] bg-[var(--bg-surface)] p-4">
                <div className="flex items-center gap-2 text-sm font-bold">
                    <UsersRound
                        aria-hidden="true"
                        className="text-[var(--color-primary)]"
                        size={18}
                    />
                    Ringkasan Pengguna
                </div>
                <dl className="mt-4 grid gap-3">
                    {roleTabs.slice(1).map(({ key, label }) => (
                        <div
                            className="flex items-center justify-between text-sm"
                            key={key}
                        >
                            <dt className="text-[var(--text-secondary)]">{label}</dt>
                            <dd className="font-bold tabular-nums">{summary[key]}</dd>
                        </div>
                    ))}
                </dl>
            </section>
        </>
    );

    return (
        <AuthenticatedLayout breadcrumb="Pengguna" rightSidebar={rightSidebar}>
            <Head title="Kelola Data Pengguna" />
            <header className="mb-6">
                <h1 className="text-2xl font-bold tracking-tight">
                    Kelola Data Pengguna
                </h1>
                <p className="mt-1 text-sm text-[var(--text-secondary)]">
                    Kelola akun dan data profil setiap peran pengguna.
                </p>
            </header>

            <div className="flex flex-col gap-4 border-b border-[var(--border-color)] sm:flex-row sm:items-center sm:justify-between">
                <nav aria-label="Filter peran" className="flex gap-5 overflow-x-auto">
                    {roleTabs.map(({ key, label }) => (
                        <Link
                            aria-current={filters.role === key ? 'page' : undefined}
                            className={`-mb-px border-b-2 px-1 pb-3 text-sm font-semibold ${
                                filters.role === key
                                    ? 'border-[var(--color-primary)] text-[var(--color-primary)]'
                                    : 'border-transparent text-[var(--text-secondary)]'
                            }`}
                            href={route('admin.users.index', {
                                role: key,
                                search: filters.search || null,
                            })}
                            key={key}
                        >
                            {label}
                        </Link>
                    ))}
                </nav>
                <form className="relative mb-3 sm:w-72" onSubmit={searchUsers}>
                    <Search
                        aria-hidden="true"
                        className="absolute left-3 top-1/2 -translate-y-1/2 text-[var(--text-secondary)]"
                        size={17}
                    />
                    <input
                        aria-label="Cari nama, email, NIM, NIDN, atau NIP"
                        className="w-full rounded-xl border border-[var(--border-color)] bg-[var(--bg-surface)] py-2.5 pl-10 pr-3 text-sm outline-none focus:border-[var(--color-primary)]"
                        onChange={(event) => setSearch(event.target.value)}
                        placeholder="Cari nama, email, NIM..."
                        value={search}
                    />
                </form>
            </div>

            <div className="mt-5 overflow-x-auto rounded-2xl bg-[var(--bg-subtle)] p-2">
                <table className="w-full min-w-[680px] border-collapse text-left">
                    <thead>
                        <tr>
                            {['PENGGUNA', 'PERAN', 'IDENTITAS', 'AKSI'].map((column) => (
                                <th
                                    className="px-4 py-3 text-[11px] font-semibold tracking-wider text-[var(--text-secondary)]"
                                    key={column}
                                >
                                    {column}
                                </th>
                            ))}
                        </tr>
                    </thead>
                    <tbody>
                        {users.data.map((user) => (
                            <tr
                                className="border-t border-[var(--border-color)]/70"
                                key={user.id}
                            >
                                <td className="px-4 py-4">
                                    <p className="text-sm font-semibold">{user.name}</p>
                                    <p className="mt-1 text-xs text-[var(--text-secondary)]">
                                        {user.email}
                                    </p>
                                </td>
                                <td className="px-4 py-4">
                                    <span className="rounded-full bg-[var(--color-primary-soft)] px-3 py-1 text-xs font-semibold text-[var(--color-primary)]">
                                        {roleLabels[user.role]}
                                    </span>
                                </td>
                                <td className="px-4 py-4 text-sm text-[var(--text-secondary)]">
                                    {roleIdentity(user)}
                                </td>
                                <td className="px-4 py-4">
                                    <div className="flex items-center gap-2">
                                        <button
                                            aria-label={`Ubah pengguna ${user.name}`}
                                            className="rounded-lg p-2 text-[var(--text-secondary)] hover:bg-white hover:text-[var(--color-primary)]"
                                            onClick={() => {
                                                setEditingUser(user);
                                                setIsFormOpen(true);
                                            }}
                                            type="button"
                                        >
                                            <Pencil aria-hidden="true" size={16} />
                                        </button>
                                        <button
                                            aria-label={`Hapus pengguna ${user.name}`}
                                            className="rounded-lg p-2 text-[var(--text-secondary)] hover:bg-rose-50 hover:text-rose-600 disabled:cursor-not-allowed disabled:opacity-40"
                                            disabled={user.id === auth.user.id}
                                            onClick={() => setDeletingUser(user)}
                                            title={
                                                user.id === auth.user.id
                                                    ? 'Akun yang sedang digunakan tidak dapat dihapus'
                                                    : undefined
                                            }
                                            type="button"
                                        >
                                            <Trash2 aria-hidden="true" size={16} />
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        ))}
                        {users.data.length === 0 && (
                            <tr>
                                <td
                                    className="px-4 py-10 text-center text-sm text-[var(--text-secondary)]"
                                    colSpan="4"
                                >
                                    Pengguna tidak ditemukan.
                                </td>
                            </tr>
                        )}
                    </tbody>
                </table>
            </div>

            {users.links.length > 3 && (
                <nav
                    aria-label="Halaman daftar pengguna"
                    className="mt-5 flex flex-wrap justify-end gap-2"
                >
                    {users.links.map((link, index) => {
                        const className = `rounded-lg border px-3 py-2 text-xs ${
                            link.active
                                ? 'border-[var(--color-primary)] bg-[var(--color-primary)] text-white'
                                : 'border-[var(--border-color)] text-[var(--text-secondary)]'
                        } ${!link.url ? 'pointer-events-none opacity-40' : ''}`;
                        const label = link.label
                            .replace('&laquo;', '‹')
                            .replace('&raquo;', '›')
                            .replace('Previous', 'Sebelumnya')
                            .replace('Next', 'Berikutnya');

                        return link.url ? (
                            <Link
                                aria-current={link.active ? 'page' : undefined}
                                className={className}
                                href={link.url}
                                key={`${link.label}-${index}`}
                                preserveScroll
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
            )}

            <UserFormModal
                key={editingUser?.id ?? 'baru'}
                onClose={closeForm}
                show={isFormOpen}
                user={editingUser}
            />
            <ConfirmDeleteModal
                message={`Pengguna ${deletingUser?.name ?? ''} dan profilnya akan dihapus.`}
                onClose={() => setDeletingUser(null)}
                onConfirm={destroyUser}
                processing={deleteForm.processing}
                show={deletingUser !== null}
                title="Hapus pengguna?"
            />
        </AuthenticatedLayout>
    );
}
