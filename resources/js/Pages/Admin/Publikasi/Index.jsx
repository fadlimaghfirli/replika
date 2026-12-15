import ConfirmDeleteModal from '@/Components/ConfirmDeleteModal';
import Pagination from '@/Components/Pagination';
import StatusBadge from '@/Components/StatusBadge';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link, router, useForm } from '@inertiajs/react';
import { Search, Settings2 } from 'lucide-react';
import { useState } from 'react';

const statusOptions = [
    { key: 'semua', label: 'Semua Status' },
    { key: 'pending', label: 'Menunggu Validasi' },
    { key: 'revisi', label: 'Perlu Revisi' },
    { key: 'approved', label: 'Tervalidasi' },
];

export default function Index({
    publikasis,
    filters,
    summary,
    bidangIlmus,
    jenisPublikasis,
    tahunTerbit,
}) {
    const [form, setForm] = useState(filters);
    const [deletingPublication, setDeletingPublication] = useState(null);
    const deleteForm = useForm({});

    const visit = () => {
        router.get(
            route('admin.publikasi.index'),
            form,
            { preserveState: true, preserveScroll: true, replace: true },
        );
    };

    const destroyPublication = () => {
        deleteForm.delete(
            route('admin.publikasi.destroy', deletingPublication.id),
            { onSuccess: () => setDeletingPublication(null) },
        );
    };

    const rightSidebar = (
        <>
            <section className="rounded-2xl border border-[var(--border-color)] bg-[var(--bg-surface)] p-4">
                <h2 className="font-bold">Ringkasan Data Publikasi</h2>
                <dl className="mt-4 grid gap-3">
                    {[
                        ['Total publikasi', summary.total],
                        ['Menunggu validasi', summary.pending],
                        ['Perlu revisi', summary.revisi],
                        ['Tervalidasi', summary.approved],
                    ].map(([label, count]) => (
                        <div
                            className="flex items-center justify-between gap-3 rounded-xl bg-[var(--bg-subtle)] px-3 py-2.5"
                            key={label}
                        >
                            <dt className="text-xs text-[var(--text-secondary)]">
                                {label}
                            </dt>
                            <dd className="text-lg font-bold tabular-nums text-[var(--color-primary)]">
                                {count}
                            </dd>
                        </div>
                    ))}
                </dl>
            </section>
            <section className="rounded-2xl border border-[var(--border-color)] bg-[var(--bg-surface)] p-4">
                <div className="flex items-center gap-2 font-semibold">
                    <Settings2
                        aria-hidden="true"
                        className="text-[var(--color-primary)]"
                        size={18}
                    />
                    Kelola Data
                </div>
                <p className="mt-3 text-xs leading-relaxed text-[var(--text-secondary)]">
                    Perubahan metadata berlaku pada semua tampilan publikasi.
                    Penghapusan permanen juga menghapus seluruh berkas dokumen
                    yang tersimpan.
                </p>
            </section>
        </>
    );

    return (
        <AuthenticatedLayout
            breadcrumb="Kelola Publikasi"
            rightSidebar={rightSidebar}
        >
            <Head title="Kelola Data Publikasi" />

            <div className="grid gap-6">
                <header>
                    <p className="text-sm text-[var(--text-secondary)]">
                        Cari, perbarui metadata, tinjau validasi, atau hapus data
                        publikasi.
                    </p>
                    <h1 className="mt-2 text-2xl font-bold tracking-tight">
                        Kelola Data Publikasi
                    </h1>
                </header>

                <form
                    className="grid gap-3 rounded-2xl border border-[var(--border-color)] bg-[var(--bg-subtle)] p-4 md:grid-cols-2 xl:grid-cols-3"
                    onSubmit={(event) => {
                        event.preventDefault();
                        visit();
                    }}
                >
                    <label className="relative md:col-span-2 xl:col-span-1">
                        <span className="sr-only">Cari judul, DOI, atau penulis</span>
                        <Search
                            aria-hidden="true"
                            className="absolute left-3 top-1/2 -translate-y-1/2 text-[var(--text-secondary)]"
                            size={17}
                        />
                        <input
                            className="w-full rounded-xl border border-[var(--border-color)] bg-[var(--bg-surface)] py-3 pl-10 pr-3 text-sm outline-none focus:border-[var(--color-primary)]"
                            onChange={(event) =>
                                setForm({ ...form, search: event.target.value })
                            }
                            placeholder="Cari judul, DOI, atau penulis"
                            value={form.search}
                        />
                    </label>
                    <select
                        aria-label="Filter status"
                        className="rounded-xl border border-[var(--border-color)] bg-[var(--bg-surface)] px-3 py-3 text-sm"
                        onChange={(event) =>
                            setForm({ ...form, status: event.target.value })
                        }
                        value={form.status}
                    >
                        {statusOptions.map((option) => (
                            <option key={option.key} value={option.key}>
                                {option.label}
                            </option>
                        ))}
                    </select>
                    <select
                        aria-label="Filter bidang ilmu"
                        className="rounded-xl border border-[var(--border-color)] bg-[var(--bg-surface)] px-3 py-3 text-sm"
                        onChange={(event) =>
                            setForm({ ...form, bidang_ilmu_id: event.target.value })
                        }
                        value={form.bidang_ilmu_id}
                    >
                        <option value="">Semua bidang ilmu</option>
                        {bidangIlmus.map((field) => (
                            <option key={field.id} value={field.id}>
                                {field.nama_bidang}
                            </option>
                        ))}
                    </select>
                    <select
                        aria-label="Filter jenis publikasi"
                        className="rounded-xl border border-[var(--border-color)] bg-[var(--bg-surface)] px-3 py-3 text-sm"
                        onChange={(event) =>
                            setForm({
                                ...form,
                                jenis_publikasi_id: event.target.value,
                            })
                        }
                        value={form.jenis_publikasi_id}
                    >
                        <option value="">Semua jenis</option>
                        {jenisPublikasis.map((type) => (
                            <option key={type.id} value={type.id}>
                                {type.nama_jenis}
                            </option>
                        ))}
                    </select>
                    <select
                        aria-label="Filter tahun terbit"
                        className="rounded-xl border border-[var(--border-color)] bg-[var(--bg-surface)] px-3 py-3 text-sm"
                        onChange={(event) =>
                            setForm({ ...form, tahun_terbit: event.target.value })
                        }
                        value={form.tahun_terbit}
                    >
                        <option value="">Semua tahun</option>
                        {tahunTerbit.map((year) => (
                            <option key={year} value={year}>
                                {year}
                            </option>
                        ))}
                    </select>
                    <button
                        className="rounded-xl bg-[var(--color-primary)] px-5 py-3 text-sm font-semibold text-white transition hover:bg-[var(--color-primary-hover)]"
                        type="submit"
                    >
                        Terapkan Filter
                    </button>
                </form>

                {publikasis.data.length ? (
                    <div className="grid gap-4">
                        <div className="overflow-x-auto rounded-2xl border border-[var(--border-color)] bg-[var(--bg-surface)]">
                            <table className="w-full min-w-[1050px] text-left">
                                <thead className="bg-[var(--bg-subtle)] text-[11px] uppercase tracking-wider text-[var(--text-secondary)]">
                                    <tr>
                                        <th className="px-4 py-3 font-semibold">Judul & Penulis</th>
                                        <th className="px-4 py-3 font-semibold">Jenis / Bidang</th>
                                        <th className="px-4 py-3 font-semibold">Tahun</th>
                                        <th className="px-4 py-3 font-semibold">Status</th>
                                        <th className="px-4 py-3 text-right font-semibold">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-[var(--border-color)]">
                                    {publikasis.data.map((publikasi) => (
                                        <tr key={publikasi.id}>
                                            <td className="px-4 py-4">
                                                <p className="max-w-md font-semibold leading-snug">
                                                    {publikasi.judul}
                                                </p>
                                                <p className="mt-1 text-xs text-[var(--text-secondary)]">
                                                    {publikasi.penulis_pertama}
                                                </p>
                                            </td>
                                            <td className="px-4 py-4 text-sm">
                                                <p>{publikasi.jenis_publikasi}</p>
                                                <p className="mt-1 text-xs text-[var(--text-secondary)]">
                                                    {publikasi.bidang_ilmu}
                                                </p>
                                            </td>
                                            <td className="px-4 py-4 text-sm">
                                                {publikasi.tahun_terbit}
                                            </td>
                                            <td className="px-4 py-4">
                                                <StatusBadge status={publikasi.status_validasi} />
                                            </td>
                                            <td className="px-4 py-4">
                                                <div className="flex justify-end gap-2">
                                                    <Link
                                                        className="rounded-xl border border-[var(--border-color)] px-3 py-2 text-xs font-semibold transition hover:border-[var(--color-primary)] hover:text-[var(--color-primary)]"
                                                        href={route(
                                                            'admin.validasi.show',
                                                            publikasi.id,
                                                        )}
                                                    >
                                                        Detail / Validasi
                                                    </Link>
                                                    <Link
                                                        className="rounded-xl border border-[var(--border-color)] px-3 py-2 text-xs font-semibold transition hover:border-[var(--color-primary)] hover:text-[var(--color-primary)]"
                                                        href={route(
                                                            'admin.publikasi.edit',
                                                            publikasi.id,
                                                        )}
                                                    >
                                                        Edit
                                                    </Link>
                                                    <button
                                                        className="rounded-xl border border-rose-200 px-3 py-2 text-xs font-semibold text-rose-700 transition hover:bg-rose-50"
                                                        onClick={() =>
                                                            setDeletingPublication(publikasi)
                                                        }
                                                        type="button"
                                                    >
                                                        Hapus
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                        <Pagination links={publikasis.links} />
                    </div>
                ) : (
                    <div className="rounded-2xl border border-dashed border-[var(--border-color)] bg-[var(--bg-subtle)] px-6 py-12 text-center">
                        <h2 className="font-bold">Publikasi tidak ditemukan</h2>
                        <p className="mt-1 text-sm text-[var(--text-secondary)]">
                            Ubah filter atau kata kunci pencarian.
                        </p>
                    </div>
                )}
            </div>

            <ConfirmDeleteModal
                message={`Publikasi “${deletingPublication?.judul ?? ''}” dan seluruh berkas dokumennya akan dihapus permanen.`}
                onClose={() => setDeletingPublication(null)}
                onConfirm={destroyPublication}
                processing={deleteForm.processing}
                show={deletingPublication !== null}
                title="Hapus publikasi permanen?"
            />
        </AuthenticatedLayout>
    );
}
