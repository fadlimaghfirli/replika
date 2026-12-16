import { Head, Link, router, useForm } from '@inertiajs/react';
import {
    BookOpen,
    Info,
    Plus,
    Search,
    Trash2,
} from 'lucide-react';
import { useState } from 'react';
import ConfirmDeleteModal from '@/Components/ConfirmDeleteModal';
import StatusBadge from '@/Components/StatusBadge';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';

const statusTabs = [
    { key: 'semua', label: 'Semua' },
    { key: 'pending', label: 'Menunggu Validasi' },
    { key: 'revisi', label: 'Perlu Revisi' },
    { key: 'approved', label: 'Tervalidasi' },
];

export default function Index({ publikasis, filters, summary }) {
    const [search, setSearch] = useState(filters.search || '');
    const [deletingPublication, setDeletingPublication] = useState(null);
    const deleteForm = useForm({});

    const searchPublications = (event) => {
        event.preventDefault();
        router.get(
            route('mahasiswa.publikasi.index'),
            { status: filters.status, search },
            { preserveState: true, replace: true },
        );
    };

    const deletePublication = () => {
        deleteForm.delete(
            route('mahasiswa.publikasi.destroy', deletingPublication.id),
            {
                onSuccess: () => setDeletingPublication(null),
            },
        );
    };

    const rightSidebar = (
        <>
            <Link
                className="flex w-full items-center justify-center gap-2 rounded-2xl bg-[var(--color-primary)] py-3.5 font-semibold text-white shadow-sm transition hover:bg-[var(--color-primary-hover)]"
                href={route('mahasiswa.publikasi.create')}
            >
                <Plus aria-hidden="true" size={19} />
                Unggah Publikasi
            </Link>

            <section className="rounded-2xl border border-[var(--border-color)] bg-[var(--bg-surface)] p-4">
                <div className="flex items-center gap-2 text-sm font-bold">
                    <BookOpen
                        aria-hidden="true"
                        className="text-[var(--color-primary)]"
                        size={18}
                    />
                    Ringkasan Publikasi
                </div>
                <dl className="mt-4 grid gap-3">
                    {[
                        ['Total', summary.total],
                        ['Menunggu Validasi', summary.pending],
                        ['Perlu Revisi', summary.revisi],
                        ['Tervalidasi', summary.approved],
                    ].map(([label, total]) => (
                        <div
                            className="flex items-center justify-between gap-3 text-sm"
                            key={label}
                        >
                            <dt className="text-[var(--text-secondary)]">
                                {label}
                            </dt>
                            <dd className="font-bold tabular-nums">{total}</dd>
                        </div>
                    ))}
                </dl>
            </section>

            <section className="rounded-2xl border border-[var(--border-color)] bg-[var(--bg-surface)] p-4">
                <div className="flex items-center gap-2 text-sm font-bold">
                    <Info
                        aria-hidden="true"
                        className="text-[var(--color-primary)]"
                        size={18}
                    />
                    Alur Validasi
                </div>
                <p className="mt-3 text-xs leading-relaxed text-[var(--text-secondary)]">
                    Setelah dikirim, admin akan meninjau metadata dan berkas.
                    Jika ada perbaikan, status berubah menjadi Perlu Revisi dan
                    catatan admin dapat dilihat pada detail publikasi.
                </p>
            </section>
        </>
    );

    return (
        <AuthenticatedLayout
            breadcrumb="Publikasi Saya"
            rightSidebar={rightSidebar}
        >
            <Head title="Daftar Publikasi Ilmiah" />

            <header className="mb-6">
                <h1 className="text-2xl font-bold tracking-tight">
                    Daftar Publikasi Ilmiah
                </h1>
                <p className="mt-1 text-sm text-[var(--text-secondary)]">
                    Kelola karya ilmiah yang mencantumkan Anda sebagai penulis.
                </p>
            </header>

            <nav
                aria-label="Filter status publikasi"
                className="flex gap-5 overflow-x-auto border-b border-[var(--border-color)]"
            >
                {statusTabs.map(({ key, label }) => (
                    <Link
                        aria-current={
                            filters.status === key ? 'page' : undefined
                        }
                        className={`-mb-px whitespace-nowrap border-b-2 px-1 pb-3 text-sm font-semibold ${
                            filters.status === key
                                ? 'border-[var(--color-primary)] text-[var(--color-primary)]'
                                : 'border-transparent text-[var(--text-secondary)]'
                        }`}
                        href={route('mahasiswa.publikasi.index', {
                            status: key,
                            search: filters.search || null,
                        })}
                        key={key}
                    >
                        {label}
                    </Link>
                ))}
            </nav>

            <form
                className="relative my-5"
                onSubmit={searchPublications}
                role="search"
            >
                <Search
                    aria-hidden="true"
                    className="absolute left-3 top-1/2 -translate-y-1/2 text-[var(--text-secondary)]"
                    size={17}
                />
                <input
                    aria-label="Cari judul atau kata kunci publikasi"
                    className="w-full rounded-xl border border-[var(--border-color)] bg-[var(--bg-surface)] py-3 pl-10 pr-4 text-sm outline-none transition focus:border-[var(--color-primary)]"
                    onChange={(event) => setSearch(event.target.value)}
                    placeholder="Cari judul atau kata kunci..."
                    type="search"
                    value={search}
                />
            </form>

            <section aria-label="Daftar publikasi" className="grid gap-4">
                {publikasis.data.length === 0 ? (
                    <div className="grid justify-items-center gap-3 rounded-2xl border border-dashed border-[var(--border-color)] bg-[var(--bg-subtle)] px-6 py-12 text-center">
                        <BookOpen
                            aria-hidden="true"
                            className="text-[var(--text-secondary)]"
                            size={30}
                        />
                        <div>
                            <h2 className="font-semibold">
                                Belum ada publikasi yang sesuai
                            </h2>
                            <p className="mt-1 text-sm text-[var(--text-secondary)]">
                                Ubah filter pencarian atau unggah karya ilmiah
                                pertama Anda.
                            </p>
                        </div>
                    </div>
                ) : (
                    publikasis.data.map((publikasi) => {
                        const editable = ['pending', 'revisi'].includes(
                            publikasi.status_validasi,
                        );

                        return (
                            <article
                                className="rounded-2xl border border-[var(--border-color)] bg-[var(--bg-surface)] p-5 transition-all duration-200 hover:-translate-y-0.5 hover:shadow-md"
                                key={publikasi.id}
                            >
                                <div className="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                                    <div className="grid min-w-0 gap-3">
                                        <div className="flex flex-wrap items-center gap-2">
                                            <StatusBadge
                                                status={
                                                    publikasi.status_validasi
                                                }
                                            />
                                            <span className="rounded-full bg-[var(--bg-subtle)] px-3 py-1 text-xs font-medium text-[var(--text-secondary)]">
                                                {publikasi.jenis_publikasi}
                                            </span>
                                        </div>
                                        <div>
                                            <h2 className="text-lg font-bold leading-snug">
                                                {publikasi.judul}
                                            </h2>
                                            <p className="mt-2 text-sm text-[var(--text-secondary)]">
                                                {publikasi.bidang_ilmu}
                                                <span aria-hidden="true">
                                                    {' '}
                                                    ·{' '}
                                                </span>
                                                Tahun {publikasi.tahun_terbit}
                                            </p>
                                            <p className="mt-2 text-sm text-[var(--text-secondary)]">
                                                {publikasi.authors
                                                    .map(
                                                        (author) =>
                                                            author.name,
                                                    )
                                                    .join(', ')}
                                            </p>
                                        </div>
                                        {publikasi.status_validasi ===
                                            'revisi' &&
                                            publikasi.catatan && (
                                                <p className="rounded-xl border border-rose-200 bg-rose-50 px-3 py-2 text-sm leading-relaxed text-rose-800">
                                                    <span className="font-semibold">
                                                        Catatan revisi:{' '}
                                                    </span>
                                                    {publikasi.catatan}
                                                </p>
                                            )}
                                    </div>

                                    <div className="flex shrink-0 flex-wrap gap-2">
                                        <Link
                                            className="rounded-xl border border-[var(--border-color)] px-3 py-2 text-sm font-semibold transition hover:border-[var(--color-primary)] hover:text-[var(--color-primary)]"
                                            href={route(
                                                'mahasiswa.publikasi.show',
                                                publikasi.id,
                                            )}
                                        >
                                            Detail
                                        </Link>
                                        {editable && (
                                            <Link
                                                className="rounded-xl border border-[var(--border-color)] px-3 py-2 text-sm font-semibold transition hover:border-[var(--color-primary)] hover:text-[var(--color-primary)]"
                                                href={route(
                                                    'mahasiswa.publikasi.edit',
                                                    publikasi.id,
                                                )}
                                            >
                                                Edit
                                            </Link>
                                        )}
                                        {editable && (
                                            <button
                                                aria-label={`Hapus ${publikasi.judul}`}
                                                className="rounded-xl border border-rose-200 px-3 py-2 text-sm font-semibold text-rose-700 transition hover:bg-rose-50"
                                                onClick={() =>
                                                    setDeletingPublication(
                                                        publikasi,
                                                    )
                                                }
                                                type="button"
                                            >
                                                <Trash2
                                                    aria-hidden="true"
                                                    size={17}
                                                />
                                            </button>
                                        )}
                                    </div>
                                </div>
                            </article>
                        );
                    })
                )}
            </section>

            {publikasis.links.length > 3 && (
                <nav
                    aria-label="Halaman daftar publikasi"
                    className="mt-6 flex flex-wrap justify-center gap-2"
                >
                    {publikasis.links.map((link, index) => {
                        const className = `rounded-lg border px-3 py-2 text-sm ${
                            link.active
                                ? 'border-[var(--color-primary)] bg-[var(--color-primary)] text-white'
                                : 'border-[var(--border-color)] text-[var(--text-secondary)]'
                        } ${!link.url ? 'pointer-events-none opacity-50' : ''}`;
                        const label = link.label
                            .replace('&laquo;', '‹')
                            .replace('&raquo;', '›');

                        return link.url ? (
                            <Link
                                aria-current={link.active ? 'page' : undefined}
                                className={className}
                                href={link.url}
                                key={`${link.label}-${index}`}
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

            <ConfirmDeleteModal
                message={`Publikasi “${deletingPublication?.judul || ''}” beserta seluruh berkasnya akan dihapus permanen.`}
                onClose={() => setDeletingPublication(null)}
                onConfirm={deletePublication}
                processing={deleteForm.processing}
                show={deletingPublication !== null}
                title="Hapus publikasi?"
            />
        </AuthenticatedLayout>
    );
}
