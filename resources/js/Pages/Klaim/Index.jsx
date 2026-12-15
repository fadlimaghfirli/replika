import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import Pagination from '@/Components/Pagination';
import StatusBadge from '@/Components/StatusBadge';
import { Head, Link, router } from '@inertiajs/react';
import { ArrowRight, Info, MailCheck } from 'lucide-react';

const tabs = [
    { key: 'pending', label: 'Menunggu Konfirmasi' },
    { key: 'claimed', label: 'Terklaim' },
    { key: 'rejected', label: 'Ditolak' },
];

export default function Index({ klaims, filters, summary }) {
    const changeStatus = (status) => {
        router.get(
            route('klaim.index'),
            { status },
            { preserveState: true, preserveScroll: true, replace: true },
        );
    };

    const rightSidebar = (
        <>
            <section className="rounded-2xl border border-[var(--border-color)] bg-[var(--bg-surface)] p-4">
                <h2 className="font-bold">Ringkasan Klaim</h2>
                <dl className="mt-4 grid gap-3">
                    {[
                        ['Menunggu', summary.pending, 'text-amber-700'],
                        ['Terklaim', summary.claimed, 'text-emerald-700'],
                        ['Ditolak', summary.rejected, 'text-slate-600'],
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
                    <Info
                        aria-hidden="true"
                        className="text-[var(--color-primary)]"
                        size={18}
                    />
                    Klaim Kolaborator
                </div>
                <p className="mt-3 text-xs leading-relaxed text-[var(--text-secondary)]">
                    Periksa judul, daftar penulis, serta dokumen publikasi sebelum
                    mengambil keputusan. Klaim yang diterima akan masuk ke
                    portofolio publikasi pada profil Anda.
                </p>
            </section>
        </>
    );

    return (
        <AuthenticatedLayout
            breadcrumb="Pesan Masuk & Klaim"
            rightSidebar={rightSidebar}
        >
            <Head title="Permintaan Klaim Publikasi" />

            <div className="grid gap-6">
                <header>
                    <p className="text-sm text-[var(--text-secondary)]">
                        Tinjau permintaan pengakuan sebagai rekan penulis.
                    </p>
                    <h1 className="mt-2 text-2xl font-bold tracking-tight">
                        Permintaan Klaim Publikasi
                    </h1>
                </header>

                <div
                    aria-label="Filter status klaim"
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
                            onClick={() => changeStatus(tab.key)}
                            role="tab"
                            type="button"
                        >
                            {tab.label}
                            <span className="ml-2 rounded-full bg-[var(--bg-subtle)] px-2 py-0.5 text-xs">
                                {summary[tab.key]}
                            </span>
                        </button>
                    ))}
                </div>

                {klaims.data.length ? (
                    <div className="grid gap-4">
                        {klaims.data.map((claim) => (
                            <article
                                className="grid gap-4 rounded-2xl border border-[var(--border-color)] bg-[var(--bg-surface)] p-5 transition hover:-translate-y-0.5 hover:shadow-md sm:grid-cols-[1fr_auto] sm:items-center"
                                key={claim.id}
                            >
                                <div className="grid gap-3">
                                    <div className="flex flex-wrap items-center gap-2">
                                        <StatusBadge
                                            status={claim.status_klaim}
                                            type="status_klaim"
                                        />
                                        <span className="text-xs text-[var(--text-secondary)]">
                                            {claim.publikasi.jenis_publikasi} ·{' '}
                                            {claim.publikasi.tahun_terbit}
                                        </span>
                                    </div>
                                    <h2 className="text-lg font-bold leading-snug">
                                        {claim.publikasi.judul}
                                    </h2>
                                    <div className="flex flex-wrap gap-x-5 gap-y-1 text-sm text-[var(--text-secondary)]">
                                        <span>
                                            Pengunggah / penulis pertama:{' '}
                                            <strong className="text-[var(--text-primary)]">
                                                {claim.publikasi.penulis_pertama || '—'}
                                            </strong>
                                        </span>
                                        <span>
                                            Posisi Anda: penulis ke-
                                            {claim.urutan_author}
                                        </span>
                                    </div>
                                </div>
                                <Link
                                    className="inline-flex items-center justify-center gap-2 rounded-xl bg-[var(--color-primary)] px-4 py-3 text-sm font-semibold text-white transition hover:bg-[var(--color-primary-hover)]"
                                    href={route('klaim.show', claim.id)}
                                >
                                    Tinjau Detail
                                    <ArrowRight aria-hidden="true" size={16} />
                                </Link>
                            </article>
                        ))}
                        <Pagination links={klaims.links} />
                    </div>
                ) : (
                    <div className="grid justify-items-center gap-3 rounded-2xl border border-dashed border-[var(--border-color)] bg-[var(--bg-subtle)] px-6 py-12 text-center">
                        <MailCheck
                            aria-hidden="true"
                            className="text-[var(--color-primary)]"
                            size={32}
                        />
                        <div>
                            <h2 className="font-bold">Belum ada permintaan klaim</h2>
                            <p className="mt-1 text-sm text-[var(--text-secondary)]">
                                Permintaan dengan status ini akan muncul di sini.
                            </p>
                        </div>
                    </div>
                )}
            </div>
        </AuthenticatedLayout>
    );
}
