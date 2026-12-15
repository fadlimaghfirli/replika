import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import Pagination from '@/Components/Pagination';
import StatusBadge from '@/Components/StatusBadge';
import { Head, Link, router } from '@inertiajs/react';
import { ClipboardCheck, Search } from 'lucide-react';
import { useState } from 'react';

const tabs = [
    { key: 'pending', label: 'Menunggu Validasi' },
    { key: 'revisi', label: 'Perlu Revisi' },
    { key: 'approved', label: 'Tervalidasi' },
    { key: 'semua', label: 'Semua' },
];

export default function Index({
    publikasis,
    filters,
    summary,
    bidangIlmus,
    tahunTerbit,
}) {
    const [form, setForm] = useState(filters);

    const visit = (nextFilters = form) => {
        router.get(
            route('admin.validasi.index'),
            nextFilters,
            { preserveState: true, preserveScroll: true, replace: true },
        );
    };

    const rightSidebar = (
        <>
            <section className="rounded-2xl border border-[var(--border-color)] bg-[var(--bg-surface)] p-4">
                <h2 className="font-bold">Antrean Validasi</h2>
                <dl className="mt-4 grid gap-3">
                    {[
                        ['Pending', summary.pending, 'text-amber-700'],
                        ['Revisi', summary.revisi, 'text-rose-700'],
                        ['Approved', summary.approved, 'text-emerald-700'],
                    ].map(([label, count, color]) => (
                        <div
                            className="flex items-center justify-between rounded-xl bg-[var(--bg-subtle)] px-3 py-2.5"
                            key={label}
                        >
                            <dt className="text-sm text-[var(--text-secondary)]">
                                {label}
                            </dt>
                            <dd className={`text-lg font-bold tabular-nums ${color}`}>
                                {count}
                            </dd>
                        </div>
                    ))}
                </dl>
            </section>
            <section className="rounded-2xl border border-[var(--border-color)] bg-[var(--bg-surface)] p-4">
                <div className="flex items-center gap-2 font-semibold">
                    <ClipboardCheck
                        aria-hidden="true"
                        className="text-[var(--color-primary)]"
                        size={18}
                    />
                    Kriteria Validasi
                </div>
                <ul className="mt-3 grid gap-2 text-xs leading-relaxed text-[var(--text-secondary)]">
                    <li>Pastikan metadata dan bidang ilmu sesuai isi karya.</li>
                    <li>Periksa kelengkapan nama serta urutan seluruh penulis.</li>
                    <li>Pratinjau PDF dan pastikan dokumen dapat dibaca.</li>
                    <li>Isi catatan yang jelas ketika meminta revisi.</li>
                </ul>
            </section>
        </>
    );

    return (
        <AuthenticatedLayout
            breadcrumb="Validasi Publikasi"
            rightSidebar={rightSidebar}
        >
            <Head title="Daftar Ajuan Publikasi Mahasiswa" />

            <div className="grid gap-6">
                <header>
                    <p className="text-sm text-[var(--text-secondary)]">
                        Periksa kelengkapan metadata dan dokumen sebelum mengambil
                        keputusan.
                    </p>
                    <h1 className="mt-2 text-2xl font-bold tracking-tight">
                        Daftar Ajuan Publikasi Mahasiswa
                    </h1>
                </header>

                <div
                    aria-label="Filter status validasi"
                    className="flex flex-wrap gap-5 border-b border-[var(--border-color)]"
                    role="tablist"
                >
                    {tabs.map((tab) => (
                        <button
                            aria-selected={filters.status === tab.key}
                            className={`border-b-2 px-1 pb-3 text-sm font-semibold transition ${
                                filters.status === tab.key
                                    ? 'border-[var(--color-primary)] text-[var(--color-primary)]'
                                    : 'border-transparent text-[var(--text-secondary)] hover:text-[var(--text-primary)]'
                            }`}
                            key={tab.key}
                            onClick={() =>
                                visit({ ...form, status: tab.key })
                            }
                            role="tab"
                            type="button"
                        >
                            {tab.label}
                        </button>
                    ))}
                </div>

                <form
                    className="grid gap-3 rounded-2xl border border-[var(--border-color)] bg-[var(--bg-subtle)] p-4 md:grid-cols-[1fr_1fr_auto_auto]"
                    onSubmit={(event) => {
                        event.preventDefault();
                        visit(form);
                    }}
                >
                    <label className="relative">
                        <span className="sr-only">Cari judul atau penulis</span>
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
                            placeholder="Cari judul atau penulis"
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
                        Terapkan
                    </button>
                </form>

                {publikasis.data.length ? (
                    <div className="grid gap-4">
                        <div className="overflow-x-auto rounded-2xl border border-[var(--border-color)] bg-[var(--bg-surface)]">
                            <table className="w-full min-w-[820px] text-left">
                                <thead className="bg-[var(--bg-subtle)] text-[11px] uppercase tracking-wider text-[var(--text-secondary)]">
                                    <tr>
                                        <th className="px-4 py-3 font-semibold">Judul & Penulis Pertama</th>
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
                                            <td className="px-4 py-4 text-right">
                                                <Link
                                                    className="inline-flex items-center gap-2 rounded-xl bg-[var(--color-primary)] px-3 py-2 text-xs font-semibold text-white transition hover:bg-[var(--color-primary-hover)]"
                                                    href={route(
                                                        'admin.validasi.show',
                                                        publikasi.id,
                                                    )}
                                                >
                                                    Periksa & Validasi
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
                        <h2 className="font-bold">Tidak ada publikasi pada antrean ini</h2>
                        <p className="mt-1 text-sm text-[var(--text-secondary)]">
                            Ubah status atau filter untuk melihat ajuan lainnya.
                        </p>
                    </div>
                )}
            </div>
        </AuthenticatedLayout>
    );
}
