import { Head, Link } from '@inertiajs/react';
import type { ReactNode } from 'react';
import {
    ArrowRight,
    CheckCircle2,
    Clock3,
    Database,
    Eye,
    FileText,
    GraduationCap,
    History,
    Plus,
    ShieldCheck,
    Users,
    XCircle,
    type LucideIcon,
} from 'lucide-react';
import PublicationTrendChart, {
    type PublicationTrend,
} from '@/components/shared/publication-trend-chart';

type UserStatistics = {
    totalUsers: number;
    mahasiswa: number;
    dosen: number;
    admin: number;
};

type PublicationStatistics = {
    total: number;
    draft: number;
    pending_validation: number;
    revision_required: number;
    approved: number;
    rejected: number;
};

type ValidationQueueItem = {
    id: number;
    reference_number: string;
    title: string;
    kind: 'artikel' | 'buku' | 'hki';
    type_label: string;
    owner: string;
    status: string;
    status_label: string;
    submitted_at: string | null;
    show_url: string;
    review_url: string | null;
    history_url: string;
};

type DashboardProps = {
    statistics: UserStatistics;
    publicationStatistics: PublicationStatistics;
    validationQueue: ValidationQueueItem[];
    publicationTrend: PublicationTrend;
    createUrls: Record<'artikel' | 'buku' | 'hki', string>;
    listUrls: Record<'artikel' | 'buku' | 'hki', string>;
};

type SummaryCard = {
    label: string;
    value: number;
    description: string;
    icon: LucideIcon;
    tone: 'blue' | 'green' | 'orange' | 'purple' | 'red' | 'neutral';
};

const numberFormatter = new Intl.NumberFormat('id-ID');

const toneClasses = {
    blue: {
        icon: 'bg-replika-surface-4 text-replika-accent-5',
        marker: 'bg-replika-accent-5',
    },
    green: {
        icon: 'bg-replika-accent-10 text-replika-accent-7',
        marker: 'bg-replika-accent-7',
    },
    orange: {
        icon: 'bg-replika-surface-3 text-replika-accent-8',
        marker: 'bg-replika-accent-8',
    },
    purple: {
        icon: 'bg-violet-50 text-violet-700',
        marker: 'bg-violet-600',
    },
    red: {
        icon: 'bg-rose-50 text-rose-700',
        marker: 'bg-rose-600',
    },
    neutral: {
        icon: 'bg-replika-background-3 text-replika-accent-4',
        marker: 'bg-replika-accent-4',
    },
};

const statusClasses: Record<string, string> = {
    submitted: 'bg-blue-50 text-blue-700',
    under_review: 'bg-amber-50 text-amber-800',
};

function SummaryCardItem({ card }: { card: SummaryCard }) {
    const Icon = card.icon;
    const tone = toneClasses[card.tone];

    return (
        <article className="rounded-replika-15 border border-replika-surface-alt bg-white p-4 transition-shadow duration-200 hover:shadow-replika-1 sm:p-5">
            <div className="flex items-start justify-between gap-3">
                <div className="min-w-0">
                    <p className="text-sm font-semibold text-replika-accent-4">
                        {card.label}
                    </p>
                    <p className="mt-3 text-2xl font-black text-replika-accent-4 tabular-nums sm:text-3xl">
                        {numberFormatter.format(card.value)}
                    </p>
                </div>
                <div
                    className={`flex size-11 shrink-0 items-center justify-center rounded-xl ${tone.icon}`}
                >
                    <Icon size={22} />
                </div>
            </div>
            <div className="mt-4 flex items-center gap-2">
                <span
                    className={`size-2 shrink-0 rounded-full ${tone.marker}`}
                />
                <p className="text-xs font-medium text-replika-accent">
                    {card.description}
                </p>
            </div>
        </article>
    );
}

function ActionLink({
    href,
    label,
    children,
    disabled = false,
}: {
    href: string | null;
    label: string;
    children: ReactNode;
    disabled?: boolean;
}) {
    if (!href || disabled) {
        return (
            <span
                aria-label={label}
                title={label}
                className="grid size-9 place-items-center rounded-lg border border-replika-surface-alt bg-replika-background-alt text-replika-accent opacity-40"
            >
                {children}
            </span>
        );
    }

    return (
        <Link
            href={href}
            aria-label={label}
            title={label}
            className="grid size-9 place-items-center rounded-lg border border-replika-surface-alt bg-white text-replika-accent-4 transition-colors hover:border-replika-accent-5 hover:bg-replika-background-alt hover:text-replika-accent-5"
        >
            {children}
        </Link>
    );
}

export default function AdminDashboard({
    statistics,
    publicationStatistics,
    validationQueue,
    publicationTrend,
    createUrls,
    listUrls,
}: DashboardProps) {
    const publicationCards: SummaryCard[] = [
        {
            label: 'Total Permohonan',
            value: publicationStatistics.total,
            description: 'Seluruh publikasi terdaftar',
            icon: FileText,
            tone: 'blue',
        },
        {
            label: 'Menunggu Validasi',
            value: publicationStatistics.pending_validation,
            description: 'Perlu ditinjau administrator',
            icon: Clock3,
            tone: 'orange',
        },
        {
            label: 'Draft',
            value: publicationStatistics.draft,
            description: 'Belum dikirim untuk validasi',
            icon: FileText,
            tone: 'neutral',
        },
        {
            label: 'Perlu Revisi',
            value: publicationStatistics.revision_required,
            description: 'Menunggu perbaikan pengaju',
            icon: Database,
            tone: 'purple',
        },
        {
            label: 'Disetujui',
            value: publicationStatistics.approved,
            description: 'Lolos validasi administrator',
            icon: CheckCircle2,
            tone: 'green',
        },
        {
            label: 'Ditolak',
            value: publicationStatistics.rejected,
            description: 'Tidak disetujui',
            icon: XCircle,
            tone: 'red',
        },
    ];

    const userCards: SummaryCard[] = [
        {
            label: 'Total Pengguna',
            value: statistics.totalUsers,
            description: 'Seluruh akun terdaftar',
            icon: Users,
            tone: 'blue',
        },
        {
            label: 'Mahasiswa',
            value: statistics.mahasiswa,
            description: 'Akun mahasiswa',
            icon: GraduationCap,
            tone: 'green',
        },
        {
            label: 'Dosen',
            value: statistics.dosen,
            description: 'Akun dosen',
            icon: Users,
            tone: 'orange',
        },
        {
            label: 'Administrator',
            value: statistics.admin,
            description: 'Akun administrator',
            icon: ShieldCheck,
            tone: 'neutral',
        },
    ];

    const createActions = [
        { label: 'Artikel', href: createUrls.artikel },
        { label: 'Buku', href: createUrls.buku },
        { label: 'HKI', href: createUrls.hki },
    ];

    const listActions = [
        { label: 'Artikel', href: listUrls.artikel },
        { label: 'Buku', href: listUrls.buku },
        { label: 'HKI', href: listUrls.hki },
    ];

    return (
        <>
            <Head title="Dashboard Administrator" />

            <div className="space-y-7 p-4 sm:p-6 lg:p-8">
                <section className="flex flex-col justify-between gap-4 xl:flex-row xl:items-center">
                    <div>
                        <p className="text-xs font-bold tracking-widest text-replika-accent-5 uppercase">
                            Administrator
                        </p>
                        <h1 className="mt-2 text-2xl font-black text-replika-accent-4 sm:text-3xl">
                            Dashboard
                        </h1>
                        <p className="mt-2 text-sm text-replika-accent">
                            Pantau antrean validasi dan aktivitas pengelolaan
                            publikasi REPLIKA.
                        </p>
                    </div>

                    <div className="flex flex-wrap items-center gap-2">
                        <div className="mr-1 flex items-center gap-2 rounded-xl border border-replika-surface-alt bg-replika-background-alt px-3 py-2.5 text-sm font-semibold text-replika-accent-4">
                            <Clock3
                                size={17}
                                className="text-replika-accent-5"
                            />
                            <span>
                                {new Intl.DateTimeFormat('id-ID', {
                                    day: '2-digit',
                                    month: 'long',
                                    year: 'numeric',
                                }).format(new Date())}
                            </span>
                        </div>
                        <details className="relative">
                            <summary className="inline-flex h-10 cursor-pointer list-none items-center gap-2 rounded-xl bg-replika-accent-5 px-4 text-sm font-bold text-white shadow-replika-1 transition-colors hover:bg-replika-accent-4">
                                <Plus size={17} />
                                Permohonan Baru
                            </summary>
                            <div className="absolute right-0 z-30 mt-2 grid w-44 gap-1 rounded-xl border border-replika-surface-alt bg-white p-2 shadow-replika-2">
                                {createActions.map((action) => (
                                    <Link
                                        key={action.label}
                                        href={action.href}
                                        className="rounded-lg px-3 py-2 text-sm font-semibold text-replika-accent-4 hover:bg-replika-background-alt hover:text-replika-accent-5"
                                    >
                                        {action.label}
                                    </Link>
                                ))}
                            </div>
                        </details>
                    </div>
                </section>

                <section>
                    <div className="mb-4">
                        <h2 className="text-base font-bold text-replika-accent-4">
                            Ringkasan Permohonan
                        </h2>
                        <p className="mt-1 text-sm text-replika-accent">
                            Status seluruh pengajuan Artikel, Buku, dan HKI.
                        </p>
                    </div>
                    <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-6">
                        {publicationCards.map((card) => (
                            <SummaryCardItem key={card.label} card={card} />
                        ))}
                    </div>
                </section>

                <PublicationTrendChart
                    trend={publicationTrend}
                    dashboardUrl="/admin/dashboard"
                    title="Tren Pengajuan & Persetujuan"
                    description="Perbandingan jumlah permohonan yang dikirim dan disetujui pada rentang tanggal terpilih."
                />

                <section className="overflow-hidden rounded-replika-20 border border-replika-surface-alt bg-white">
                    <div className="flex flex-col justify-between gap-3 border-b border-replika-surface-alt px-4 py-4 sm:flex-row sm:items-center sm:px-6">
                        <div>
                            <div className="flex items-center gap-2">
                                <Clock3
                                    size={19}
                                    className="text-replika-accent-5"
                                />
                                <h2 className="font-bold text-replika-accent-4">
                                    Antrean Validasi
                                </h2>
                            </div>
                            <p className="mt-1 text-sm text-replika-accent">
                                Permohonan yang membutuhkan pemeriksaan
                                administrator.
                            </p>
                        </div>
                        <div className="flex flex-wrap gap-2">
                            {listActions.map((action) => (
                                <Link
                                    key={action.label}
                                    href={action.href}
                                    className="rounded-lg border border-replika-surface-alt px-3 py-2 text-xs font-bold text-replika-accent-4 transition-colors hover:border-replika-accent-5 hover:text-replika-accent-5"
                                >
                                    {action.label}
                                </Link>
                            ))}
                        </div>
                    </div>

                    {validationQueue.length === 0 ? (
                        <div className="flex min-h-52 flex-col items-center justify-center px-5 py-10 text-center">
                            <div className="grid size-12 place-items-center rounded-full bg-emerald-50 text-emerald-700">
                                <CheckCircle2 size={24} />
                            </div>
                            <h3 className="mt-3 font-bold text-replika-accent-4">
                                Tidak ada antrean validasi
                            </h3>
                            <p className="mt-1 max-w-md text-sm text-replika-accent">
                                Semua permohonan sudah ditinjau. Permohonan baru
                                akan muncul di bagian ini.
                            </p>
                        </div>
                    ) : (
                        <div className="overflow-x-auto">
                            <table className="w-full min-w-[900px] text-left text-sm">
                                <thead className="bg-replika-background-alt text-xs tracking-wide text-replika-accent-4 uppercase">
                                    <tr>
                                        <th
                                            scope="col"
                                            className="px-5 py-3 font-bold"
                                        >
                                            Permohonan
                                        </th>
                                        <th
                                            scope="col"
                                            className="px-4 py-3 font-bold"
                                        >
                                            Pemohon
                                        </th>
                                        <th
                                            scope="col"
                                            className="px-4 py-3 font-bold"
                                        >
                                            Jenis
                                        </th>
                                        <th
                                            scope="col"
                                            className="px-4 py-3 font-bold"
                                        >
                                            Status
                                        </th>
                                        <th
                                            scope="col"
                                            className="px-4 py-3 font-bold"
                                        >
                                            Diajukan
                                        </th>
                                        <th
                                            scope="col"
                                            className="px-5 py-3 text-right font-bold"
                                        >
                                            Aksi
                                        </th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-replika-surface-alt">
                                    {validationQueue.map((publication) => (
                                        <tr
                                            key={publication.id}
                                            className="transition-colors hover:bg-replika-background-alt/70"
                                        >
                                            <td className="max-w-[360px] px-5 py-4">
                                                <p className="truncate font-bold text-replika-accent-4">
                                                    {publication.title}
                                                </p>
                                                <p className="mt-1 text-xs text-replika-accent">
                                                    {
                                                        publication.reference_number
                                                    }
                                                </p>
                                            </td>
                                            <td className="px-4 py-4 text-sm text-replika-accent-4">
                                                {publication.owner}
                                            </td>
                                            <td className="px-4 py-4 text-sm font-semibold text-replika-accent-4">
                                                {publication.type_label}
                                            </td>
                                            <td className="px-4 py-4">
                                                <span
                                                    className={`inline-flex rounded-full px-2.5 py-1 text-xs font-bold ${
                                                        statusClasses[
                                                            publication.status
                                                        ] ??
                                                        'bg-slate-100 text-slate-700'
                                                    }`}
                                                >
                                                    {publication.status_label}
                                                </span>
                                            </td>
                                            <td className="px-4 py-4 text-xs text-replika-accent">
                                                {publication.submitted_at ??
                                                    '—'}
                                            </td>
                                            <td className="px-5 py-4">
                                                <div className="flex justify-end gap-2">
                                                    <ActionLink
                                                        href={
                                                            publication.show_url
                                                        }
                                                        label={`Lihat detail ${publication.reference_number}`}
                                                    >
                                                        <Eye size={16} />
                                                    </ActionLink>
                                                    <ActionLink
                                                        href={
                                                            publication.review_url
                                                        }
                                                        label={`Tinjau ${publication.reference_number}`}
                                                        disabled={
                                                            !publication.review_url
                                                        }
                                                    >
                                                        <ArrowRight size={16} />
                                                    </ActionLink>
                                                    <ActionLink
                                                        href={
                                                            publication.history_url
                                                        }
                                                        label={`Riwayat ${publication.reference_number}`}
                                                    >
                                                        <History size={16} />
                                                    </ActionLink>
                                                </div>
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    )}

                    <div className="flex flex-wrap items-center justify-between gap-2 border-t border-replika-surface-alt px-4 py-3 text-xs font-semibold text-replika-accent sm:px-6">
                        <span>
                            Menampilkan {validationQueue.length} permohonan yang
                            paling perlu ditinjau.
                        </span>
                        <span>
                            Total menunggu validasi:{' '}
                            {numberFormatter.format(
                                publicationStatistics.pending_validation,
                            )}
                        </span>
                    </div>
                </section>

                <section>
                    <div className="mb-4">
                        <h2 className="text-base font-bold text-replika-accent-4">
                            Ringkasan Pengguna
                        </h2>
                        <p className="mt-1 text-sm text-replika-accent">
                            Informasi jumlah akun berdasarkan peran.
                        </p>
                    </div>
                    <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                        {userCards.map((card) => (
                            <SummaryCardItem key={card.label} card={card} />
                        ))}
                    </div>
                </section>
            </div>
        </>
    );
}
