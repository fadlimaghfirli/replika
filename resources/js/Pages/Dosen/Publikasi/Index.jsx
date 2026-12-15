import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import Pagination from '@/Components/Pagination';
import StatusBadge from '@/Components/StatusBadge';
import { Head, Link, router } from '@inertiajs/react';
import { BookOpenCheck, Search } from 'lucide-react';
import { useState } from 'react';

const tabs = [
    { key: 'saya', label: 'Publikasi Bimbingan / Saya' },
    { key: 'semua', label: 'Semua Publikasi Tervalidasi' },
];

export default function Index({
    publikasis,
    tab,
    filters,
    summary,
    bidangIlmus,
    jenisPublikasis,
    tahunTerbit,
}) {
    const [form, setForm] = useState(filters);

    const visit = (nextTab = tab) => {
        router.get(
            route('dosen.publikasi.index'),
            { ...form, tab: nextTab },
            { preserveState: true, preserveScroll: true, replace: true },
        );
    };

    const rightSidebar = (
        <>
            <section className="rounded-2xl border border-[var(--border-color)] bg-[var(--bg-surface)] p-4">
                <h2 className="font-bold">Ringkasan Dosen</h2>
                <dl className="mt-4 grid gap-3">
                    {[
                        ['Publikasi terklaim', summary.claimed],
                        ['Klaim menunggu', summary.pending],
                        ['Publikasi tervalidasi prodi', summary.approved],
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
            {summary.pending > 0 && (
                <Link
                    className="flex w-full items-center justify-center gap-2 rounded-2xl bg-[var(--color-primary)] py-3.5 font-semibold text-white shadow-sm transition hover:bg-[var(--color-primary-hover)]"
                    href={route('klaim.index')}
                >
                    <BookOpenCheck aria-hidden="true" size={18} />
                    Tinjau {summary.pending} Klaim
                </Link>
            )}
            <section className="rounded-2xl border border-[var(--border-color)] bg-[var(--bg-surface)] p-4">
                <h2 className="font-semibold">Tentang Daftar Publikasi</h2>
                <p className="mt-3 text-xs leading-relaxed text-[var(--text-secondary)]">
                    Publikasi pada tab pertama telah Anda klaim sebagai penulis.
                    Tab kedua memuat karya yang disetujui Admin dan tersedia di
                    repositori program studi.
                </p>
            </section>
        </>
    );

    return (
        <AuthenticatedLayout
            breadcrumb="Publikasi Dosen"
            rightSidebar={rightSidebar}
        >
            <Head title="Publikasi Dosen" />

            <div className="grid gap-6">
                <header>
                    <p className="text-sm text-[var(--text-secondary)]">
                        Telusuri karya yang Anda klaim dan repositori terverifikasi.
                    </p>
                    <h1 className="mt-2 text-2xl font-bold tracking-tight">
                        Publikasi Dosen
                    </h1>
                </header>

                <div
                    aria-label="Kategori publikasi"
                    className="flex flex-wrap gap-5 border-b border-[var(--border-color)]"
                    role="tablist"
                >
                    {tabs.map((item) => (
                        <button
                            aria-selected={tab === item.key}
                            className={`border-b-2 px-1 pb-3 text-sm font-semibold transition ${
                                tab === item.key
                                    ? 'border-[var(--color-primary)] text-[var(--color-primary)]'
                                    : 'border-transparent text-[var(--text-secondary)] hover:text-[var(--text-primary)]'
                            }`}
                            key={item.key}
                            onClick={() => visit(item.key)}
                            role="tab"
                            type="button"
                        >
                            {item.label}
                        </button>
                    ))}
                </div>

                <form
                    className="grid gap-3 rounded-2xl border border-[var(--border-color)] bg-[var(--bg-subtle)] p-4 md:grid-cols-2 xl:grid-cols-5"
                    onSubmit={(event) => {
                        event.preventDefault();
                        visit();
                    }}
                >
                    <label className="relative md:col-span-2 xl:col-span-2">
                        <span className="sr-only">Cari publikasi</span>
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
                            placeholder="Cari judul, kata kunci, atau penulis"
                            value={form.search}
                        />
                    </label>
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
                    <div className="flex gap-2 md:col-span-2 xl:col-span-5">
                        <select
                            aria-label="Filter tahun terbit"
                            className="min-w-0 flex-1 rounded-xl border border-[var(--border-color)] bg-[var(--bg-surface)] px-3 py-3 text-sm sm:flex-none"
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
                    </div>
                </form>

                {publikasis.data.length ? (
                    <div className="grid gap-4">
                        <div className="overflow-x-auto rounded-2xl border border-[var(--border-color)] bg-[var(--bg-surface)]">
                            <table className="w-full min-w-[760px] text-left">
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
                                                    {publikasi.authors
                                                        .map((author) => author.name)
                                                        .join(', ')}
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
                                                <StatusBadge
                                                    status={publikasi.status_validasi}
                                                />
                                            </td>
                                            <td className="px-4 py-4 text-right">
                                                <Link
                                                    className="inline-flex rounded-xl border border-[var(--border-color)] px-3 py-2 text-xs font-semibold transition hover:border-[var(--color-primary)] hover:text-[var(--color-primary)]"
                                                    href={route(
                                                        'dosen.publikasi.show',
                                                        publikasi.id,
                                                    )}
                                                >
                                                    Lihat Detail
                                                </Link>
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
                            Coba ubah kata kunci atau filter pencarian.
                        </p>
                    </div>
                )}
            </div>
        </AuthenticatedLayout>
    );
}
