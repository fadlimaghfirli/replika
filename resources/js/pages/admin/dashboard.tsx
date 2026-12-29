import { Head } from '@inertiajs/react';
import {
    CalendarDays,
    GraduationCap,
    ShieldCheck,
    TrendingUp,
    Users,
    type LucideIcon,
} from 'lucide-react';

type Statistics = {
    totalUsers: number;
    mahasiswa: number;
    dosen: number;
    admin: number;
};

type MonthlyRegistration = {
    year: number;
    month: number;
    total: number;
};

type DashboardProps = {
    statistics: Statistics;
    monthlyRegistrations: MonthlyRegistration[];
};

type StatCard = {
    label: string;
    value: number;
    description: string;
    icon: LucideIcon;
    tone: 'blue' | 'green' | 'orange' | 'neutral';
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
    neutral: {
        icon: 'bg-replika-background-3 text-replika-accent-4',
        marker: 'bg-replika-accent-4',
    },
};

function StatCardItem({ card }: { card: StatCard }) {
    const Icon = card.icon;
    const tone = toneClasses[card.tone];

    return (
        <article className="rounded-replika-15 border border-replika-surface-alt bg-white p-5 transition-shadow duration-200 hover:shadow-replika-1">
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

            <div className="mt-5 flex items-center gap-2">
                <span className={`size-2 rounded-full ${tone.marker}`} />
                <p className="text-xs font-medium text-replika-accent">
                    {card.description}
                </p>
            </div>
        </article>
    );
}

export default function Dashboard({
    statistics,
    monthlyRegistrations,
}: DashboardProps) {
    const cards: StatCard[] = [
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

    const maxTotal = Math.max(
        1,
        ...monthlyRegistrations.map((item) => item.total),
    );

    const points = monthlyRegistrations.map((item, index) => {
        const x =
            monthlyRegistrations.length <= 1
                ? 500
                : 24 + (index / (monthlyRegistrations.length - 1)) * 952;

        const y = 205 - (item.total / maxTotal) * 165;

        return {
            ...item,
            x,
            y,
        };
    });

    const linePath = points
        .map(
            (point, index) =>
                `${index === 0 ? 'M' : 'L'} ${point.x} ${point.y}`,
        )
        .join(' ');

    const areaPath =
        points.length > 0
            ? `${linePath} L ${points[points.length - 1].x} 220 L ${points[0].x} 220 Z`
            : '';

    return (
        <>
            <Head title="Dashboard Administrator" />

            <div className="space-y-7 p-4 sm:p-6 lg:p-8">
                {/* Heading */}
                <section className="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
                    <div>
                        <p className="text-xs font-bold tracking-widest text-replika-accent-5 uppercase">
                            Administrator
                        </p>

                        <h1 className="mt-2 text-2xl font-black text-replika-accent-4 sm:text-3xl">
                            Dashboard
                        </h1>

                        <p className="mt-2 text-sm text-replika-accent">
                            Ringkasan aktivitas dan pengelolaan REPLIKA.
                        </p>
                    </div>

                    <div className="flex w-fit items-center gap-2 rounded-xl border border-replika-surface-alt bg-replika-background-alt px-4 py-3 text-sm font-semibold text-replika-accent-4">
                        <CalendarDays
                            size={18}
                            className="text-replika-accent-5"
                        />

                        {new Intl.DateTimeFormat('id-ID', {
                            month: 'long',
                            year: 'numeric',
                        }).format(new Date())}
                    </div>
                </section>

                {/* Statistics */}
                <section>
                    <div className="mb-4">
                        <h2 className="text-base font-bold text-replika-accent-4">
                            Ringkasan Pengguna
                        </h2>

                        <p className="mt-1 text-sm text-replika-accent">
                            Informasi jumlah akun berdasarkan peran.
                        </p>
                    </div>

                    <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 2xl:grid-cols-4">
                        {cards.map((card) => (
                            <StatCardItem key={card.label} card={card} />
                        ))}
                    </div>
                </section>

                {/* Registration chart */}
                <section className="rounded-replika-15 border border-replika-surface-alt bg-white p-4 sm:p-6">
                    <div className="mb-6 flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
                        <div>
                            <div className="flex items-center gap-2">
                                <TrendingUp
                                    size={19}
                                    className="text-replika-accent-5"
                                />

                                <h2 className="font-bold text-replika-accent-4">
                                    Pertumbuhan Pengguna
                                </h2>
                            </div>

                            <p className="mt-1 text-sm text-replika-accent">
                                Registrasi akun selama 12 bulan terakhir.
                            </p>
                        </div>
                    </div>

                    {monthlyRegistrations.length > 0 ? (
                        <>
                            <div className="w-full overflow-hidden">
                                <svg
                                    viewBox="0 0 1000 240"
                                    preserveAspectRatio="none"
                                    role="img"
                                    aria-label="Grafik jumlah registrasi pengguna selama 12 bulan terakhir"
                                    className="h-52 w-full sm:h-64"
                                >
                                    <defs>
                                        <linearGradient
                                            id="registration-gradient"
                                            x1="0"
                                            y1="0"
                                            x2="0"
                                            y2="1"
                                        >
                                            <stop
                                                offset="0%"
                                                stopColor="#3361ff"
                                                stopOpacity="0.25"
                                            />
                                            <stop
                                                offset="100%"
                                                stopColor="#3361ff"
                                                stopOpacity="0.01"
                                            />
                                        </linearGradient>
                                    </defs>

                                    {[40, 85, 130, 175, 220].map((y) => (
                                        <line
                                            key={y}
                                            x1="24"
                                            x2="976"
                                            y1={y}
                                            y2={y}
                                            stroke="#e2e8f0"
                                            strokeDasharray="4 5"
                                            strokeWidth="1"
                                        />
                                    ))}

                                    <path
                                        d={areaPath}
                                        fill="url(#registration-gradient)"
                                    />

                                    <path
                                        d={linePath}
                                        fill="none"
                                        stroke="#3361ff"
                                        strokeWidth="4"
                                        strokeLinecap="round"
                                        strokeLinejoin="round"
                                    />

                                    {points.map((point) => (
                                        <circle
                                            key={`${point.year}-${point.month}`}
                                            cx={point.x}
                                            cy={point.y}
                                            r="5"
                                            fill="white"
                                            stroke="#3361ff"
                                            strokeWidth="3"
                                        />
                                    ))}
                                </svg>
                            </div>

                            <div className="mt-2 grid grid-cols-12 gap-1">
                                {monthlyRegistrations.map((item) => (
                                    <span
                                        key={`${item.year}-${item.month}`}
                                        className="truncate text-center text-[10px] font-semibold text-replika-accent sm:text-xs"
                                    >
                                        {new Intl.DateTimeFormat('id-ID', {
                                            month: 'short',
                                        }).format(
                                            new Date(
                                                item.year,
                                                item.month - 1,
                                                1,
                                            ),
                                        )}
                                    </span>
                                ))}
                            </div>
                        </>
                    ) : (
                        <div className="flex min-h-52 items-center justify-center text-sm text-replika-accent">
                            Belum ada data registrasi.
                        </div>
                    )}
                </section>
            </div>
        </>
    );
}
