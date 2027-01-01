import { Head, Link } from '@inertiajs/react';
import MonthlyActivityChart, {
    type MonthlyActivityPoint,
} from '@/components/shared/monthly-activity-chart';
import {
    ArrowRight,
    BookOpen,
    CalendarDays,
    CheckCircle2,
    Clock3,
    Eye,
    FileText,
    Files,
    RefreshCw,
    UserRound,
    XCircle,
    type LucideIcon,
} from 'lucide-react';

type IdentityItem = {
    label: string;
    value: string;
};

type Statistics = {
    total: number;
    draft: number;
    in_review: number;
    revision_required: number;
    approved: number;
    rejected: number;
};

type DashboardFilter =
    | 'all'
    | 'draft'
    | 'in_review'
    | 'revision_required'
    | 'approved'
    | 'rejected';

type PublicationRow = {
    id: number;
    reference_number: string;
    title: string;
    type: string;
    type_label: string;
    status: string;
    status_label: string;
    current_step: number;
    role_label: string;
    updated_at: string | null;
    show_url: string;
    continue_url: string | null;
};

type PaginatedPublications = {
    data: PublicationRow[];
    current_page: number;
    last_page: number;
    total: number;
    prev_page_url: string | null;
    next_page_url: string | null;
};

type PublicationFrequency = {
    year: number;
    months: MonthlyActivityPoint[];
};

type DashboardProps = {
    userName: string;
    roleLabel: 'Mahasiswa' | 'Dosen';
    identity: IdentityItem[];
    statistics: Statistics;
    filters: { status: DashboardFilter };
    dashboardUrl: string;
    publications: PaginatedPublications;
    publicationFrequency: PublicationFrequency;
};

type StatCard = {
    key: DashboardFilter;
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
    draft: 'bg-slate-100 text-slate-700',
    submitted: 'bg-blue-50 text-blue-700',
    under_review: 'bg-sky-50 text-sky-700',
    revision_required: 'bg-amber-50 text-amber-800',
    approved: 'bg-emerald-50 text-emerald-700',
    rejected: 'bg-rose-50 text-rose-700',
};

const filterLabels: Record<DashboardFilter, string> = {
    all: 'Semua publikasi',
    draft: 'Draft',
    in_review: 'Dalam Proses',
    revision_required: 'Perlu Revisi',
    approved: 'Disetujui',
    rejected: 'Ditolak',
};

function StatCardItem({
    card,
    href,
    active,
}: {
    card: StatCard;
    href: string;
    active: boolean;
}) {
    const Icon = card.icon;
    const tone = toneClasses[card.tone];

    return (
        <Link
            href={href}
            preserveScroll
            aria-current={active ? 'page' : undefined}
            aria-label={`${card.label}: ${numberFormatter.format(card.value)}. Tampilkan daftar ${card.label.toLowerCase()}.`}
            className={`group block rounded-replika-15 border bg-white p-5 text-left transition-all duration-200 hover:-translate-y-0.5 hover:shadow-replika-1 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-replika-accent-5 ${
                active
                    ? 'border-replika-accent-5 ring-2 ring-replika-surface-4'
                    : 'border-replika-surface-alt'
            }`}
        >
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
            <div className="mt-5 flex items-center justify-between gap-2">
                <span className="flex min-w-0 items-center gap-2">
                    <span
                        className={`size-2 shrink-0 rounded-full ${tone.marker}`}
                    />
                    <span className="truncate text-xs font-medium text-replika-accent">
                        {card.description}
                    </span>
                </span>
                <ArrowRight
                    size={15}
                    className="shrink-0 text-replika-accent-5 transition-transform group-hover:translate-x-1"
                />
            </div>
        </Link>
    );
}

function formatDate(value: string | null): string {
    if (!value) return '—';

    const date = new Date(value);

    if (Number.isNaN(date.getTime())) return '—';

    return new Intl.DateTimeFormat('id-ID', {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
    }).format(date);
}

function PublicationStatus({ publication }: { publication: PublicationRow }) {
    return (
        <div className="flex flex-col items-start gap-1.5">
            <span
                className={`inline-flex rounded-full px-2.5 py-1 text-xs font-bold ${
                    statusClasses[publication.status] ??
                    'bg-slate-100 text-slate-700'
                }`}
            >
                {publication.status_label}
            </span>
            {(publication.status === 'draft' ||
                publication.status === 'revision_required') && (
                <span className="text-[11px] font-medium text-replika-accent">
                    Langkah {publication.current_step} dari 5
                </span>
            )}
        </div>
    );
}

export default function AcademicDashboard({
    userName,
    roleLabel,
    identity,
    statistics,
    filters,
    dashboardUrl,
    publications,
    publicationFrequency,
}: DashboardProps) {
    const cards: StatCard[] = [
        {
            key: 'all',
            label: 'Total Publikasi',
            value: statistics.total,
            description: 'Publikasi yang dapat Anda akses',
            icon: Files,
            tone: 'blue',
        },
        {
            key: 'draft',
            label: 'Draft',
            value: statistics.draft,
            description: 'Belum dikirim untuk validasi',
            icon: FileText,
            tone: 'neutral',
        },
        {
            key: 'in_review',
            label: 'Dalam Proses',
            value: statistics.in_review,
            description: 'Menunggu atau sedang divalidasi',
            icon: Clock3,
            tone: 'orange',
        },
        {
            key: 'revision_required',
            label: 'Perlu Revisi',
            value: statistics.revision_required,
            description: 'Memerlukan perbaikan',
            icon: RefreshCw,
            tone: 'purple',
        },
        {
            key: 'approved',
            label: 'Disetujui',
            value: statistics.approved,
            description: 'Telah disetujui administrator',
            icon: CheckCircle2,
            tone: 'green',
        },
        {
            key: 'rejected',
            label: 'Ditolak',
            value: statistics.rejected,
            description: 'Pengajuan tidak disetujui',
            icon: XCircle,
            tone: 'red',
        },
    ];

    const currentDate = new Intl.DateTimeFormat('id-ID', {
        month: 'long',
        year: 'numeric',
    }).format(new Date());

    const selectedFilterLabel = filterLabels[filters.status];
    const listTitle =
        filters.status === 'all'
            ? 'Publikasi Terbaru'
            : `Publikasi: ${selectedFilterLabel}`;

    return (
        <>
            <Head title={`Dashboard ${roleLabel}`} />

            <div className="space-y-7 p-4 sm:p-6 lg:p-8">
                <section className="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
                    <div>
                        <p className="text-xs font-bold tracking-widest text-replika-accent-5 uppercase">
                            {roleLabel}
                        </p>
                        <h1 className="mt-2 text-2xl font-black text-replika-accent-4 sm:text-3xl">
                            Dashboard
                        </h1>
                        <p className="mt-2 text-sm text-replika-accent">
                            Selamat datang, {userName}. Pantau perkembangan
                            publikasi ilmiah Anda di REPLIKA.
                        </p>
                    </div>

                    <div className="flex w-fit items-center gap-2 rounded-xl border border-replika-surface-alt bg-replika-background-alt px-4 py-3 text-sm font-semibold text-replika-accent-4">
                        <CalendarDays
                            size={18}
                            className="text-replika-accent-5"
                        />
                        {currentDate}
                    </div>
                </section>

                <section className="overflow-hidden rounded-replika-20 border border-replika-surface-alt bg-white">
                    <div className="flex flex-col gap-4 bg-gradient-to-r from-replika-background-alt via-white to-replika-surface-4/40 p-5 sm:flex-row sm:items-center sm:p-6">
                        <div className="grid size-14 shrink-0 place-items-center rounded-2xl bg-replika-accent-5 text-white shadow-replika-1">
                            <UserRound size={27} />
                        </div>
                        <div className="min-w-0 flex-1">
                            <p className="text-xs font-bold tracking-widest text-replika-accent-5 uppercase">
                                Identitas Akademik
                            </p>
                            <h2 className="mt-1 truncate text-xl font-black text-replika-accent-4">
                                {userName}
                            </h2>
                            <span className="mt-2 inline-flex rounded-full bg-replika-surface-4 px-3 py-1 text-xs font-bold text-replika-accent-5">
                                {roleLabel}
                            </span>
                        </div>
                        <div className="hidden items-center gap-2 text-xs font-semibold text-replika-accent sm:flex">
                            <BookOpen size={17} />
                            Program Pendidikan Informatika
                        </div>
                    </div>
                    <div className="grid gap-px border-t border-replika-surface-alt bg-replika-surface-alt sm:grid-cols-2 lg:grid-cols-3">
                        {identity.map((item) => (
                            <div
                                key={item.label}
                                className="min-w-0 bg-white px-5 py-4"
                            >
                                <p className="text-xs font-semibold tracking-wide text-replika-accent uppercase">
                                    {item.label}
                                </p>
                                <p className="mt-1.5 truncate text-base font-extrabold text-replika-accent-4">
                                    {item.value}
                                </p>
                            </div>
                        ))}
                    </div>
                </section>

                <section>
                    <div className="mb-4">
                        <h2 className="text-base font-bold text-replika-accent-4">
                            Ringkasan Publikasi
                        </h2>
                        <p className="mt-1 text-sm text-replika-accent">
                            Pilih salah satu ringkasan untuk menampilkan daftar
                            publikasi sesuai statusnya.
                        </p>
                    </div>
                    <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-6">
                        {cards.map((card) => (
                            <StatCardItem
                                key={card.key}
                                card={card}
                                href={
                                    card.key === 'all'
                                        ? dashboardUrl
                                        : `${dashboardUrl}?filter=${card.key}`
                                }
                                active={filters.status === card.key}
                            />
                        ))}
                    </div>
                </section>

                <MonthlyActivityChart
                    title="Frekuensi Pengajuan Publikasi"
                    description="Pantau tren jumlah pengajuan publikasi dari waktu ke waktu."
                    data={publicationFrequency.months}
                    metricLabel="pengajuan"
                />

                <section className="overflow-hidden rounded-replika-15 border border-replika-surface-alt bg-white">
                    <div className="flex flex-col justify-between gap-2 border-b border-replika-surface-alt px-4 py-4 sm:flex-row sm:items-center sm:px-6">
                        <div>
                            <h2 className="font-bold text-replika-accent-4">
                                {listTitle}
                            </h2>
                            <p className="mt-1 text-sm text-replika-accent">
                                {filters.status === 'all'
                                    ? 'Enam publikasi terakhir yang Anda miliki atau ikuti sebagai penulis.'
                                    : `Menampilkan publikasi dengan status ${selectedFilterLabel.toLowerCase()}.`}
                            </p>
                        </div>
                        <span className="text-xs font-semibold text-replika-accent">
                            {numberFormatter.format(publications.total)} data
                        </span>
                    </div>

                    {publications.data.length === 0 ? (
                        <div className="flex min-h-56 flex-col items-center justify-center px-5 py-10 text-center">
                            <div className="flex size-12 items-center justify-center rounded-full bg-replika-background-3 text-replika-accent-4">
                                <FileText size={23} />
                            </div>
                            <h3 className="mt-3 font-bold text-replika-accent-4">
                                Belum ada publikasi
                            </h3>
                            <p className="mt-1 max-w-md text-sm text-replika-accent">
                                Belum ada publikasi pada kategori{' '}
                                {selectedFilterLabel.toLowerCase()}.
                            </p>
                        </div>
                    ) : (
                        <div className="overflow-x-auto">
                            <table className="w-full min-w-[850px] text-left text-sm">
                                <thead className="bg-replika-background-alt text-xs tracking-wide text-replika-accent-4 uppercase">
                                    <tr>
                                        <th
                                            scope="col"
                                            className="px-6 py-3 font-bold"
                                        >
                                            Publikasi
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
                                            Peran
                                        </th>
                                        <th
                                            scope="col"
                                            className="px-6 py-3 font-bold"
                                        >
                                            Terakhir diperbarui
                                        </th>
                                        <th
                                            scope="col"
                                            className="px-6 py-3 font-bold"
                                        >
                                            Aksi
                                        </th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-replika-surface-alt">
                                    {publications.data.map((publication) => (
                                        <tr
                                            key={publication.id}
                                            className="align-middle transition-colors hover:bg-replika-background-alt/70"
                                        >
                                            <td className="max-w-[340px] px-6 py-4">
                                                <p className="truncate font-bold text-replika-accent-4">
                                                    {publication.title}
                                                </p>
                                                <p className="mt-1 text-xs text-replika-accent">
                                                    Nomor permohonan{' '}
                                                    {
                                                        publication.reference_number
                                                    }
                                                </p>
                                            </td>
                                            <td className="px-4 py-4 font-semibold text-replika-accent-4">
                                                {publication.type_label}
                                            </td>
                                            <td className="px-4 py-4">
                                                <PublicationStatus
                                                    publication={publication}
                                                />
                                            </td>
                                            <td className="px-4 py-4 text-xs font-semibold text-replika-accent-4">
                                                {publication.role_label}
                                            </td>
                                            <td className="px-6 py-4 text-xs text-replika-accent">
                                                {formatDate(
                                                    publication.updated_at,
                                                )}
                                            </td>
                                            <td className="px-6 py-4">
                                                <div className="flex items-center gap-2">
                                                    <Link
                                                        href={
                                                            publication.show_url
                                                        }
                                                        aria-label={`Lihat detail ${publication.reference_number}`}
                                                        title="Lihat detail"
                                                        className="grid size-9 place-items-center rounded-lg border border-replika-surface-alt bg-white text-replika-accent-4 transition-colors hover:bg-replika-background-alt hover:text-replika-accent-5"
                                                    >
                                                        <Eye size={16} />
                                                    </Link>
                                                    {publication.continue_url && (
                                                        <Link
                                                            href={
                                                                publication.continue_url
                                                            }
                                                            aria-label={`Lanjutkan ${publication.reference_number}`}
                                                            title="Lanjutkan pengisian"
                                                            className="grid size-9 place-items-center rounded-lg border border-replika-surface-alt bg-white text-replika-accent-4 transition-colors hover:bg-replika-background-alt hover:text-replika-accent-5"
                                                        >
                                                            <ArrowRight
                                                                size={16}
                                                            />
                                                        </Link>
                                                    )}
                                                </div>
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    )}

                    <div className="flex flex-wrap items-center justify-between gap-3 border-t border-replika-surface-alt px-4 py-4 text-sm font-semibold text-slate-500 sm:px-6">
                        <span>
                            Halaman {publications.current_page} dari{' '}
                            {publications.last_page}
                        </span>
                        <nav
                            aria-label="Halaman daftar publikasi"
                            className="flex gap-2"
                        >
                            {publications.prev_page_url ? (
                                <Link
                                    href={publications.prev_page_url}
                                    preserveScroll
                                    className="inline-flex min-h-9 items-center rounded-lg border border-replika-surface-alt px-3 text-xs font-bold text-replika-accent-4 hover:bg-replika-background-alt"
                                >
                                    Sebelumnya
                                </Link>
                            ) : (
                                <span className="inline-flex min-h-9 items-center rounded-lg border border-replika-surface-alt px-3 text-xs font-bold opacity-40">
                                    Sebelumnya
                                </span>
                            )}
                            {publications.next_page_url ? (
                                <Link
                                    href={publications.next_page_url}
                                    preserveScroll
                                    className="inline-flex min-h-9 items-center rounded-lg border border-replika-surface-alt px-3 text-xs font-bold text-replika-accent-4 hover:bg-replika-background-alt"
                                >
                                    Berikutnya
                                </Link>
                            ) : (
                                <span className="inline-flex min-h-9 items-center rounded-lg border border-replika-surface-alt px-3 text-xs font-bold opacity-40">
                                    Berikutnya
                                </span>
                            )}
                        </nav>
                    </div>
                </section>
            </div>
        </>
    );
}
