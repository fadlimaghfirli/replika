import { router } from '@inertiajs/react';
import { CalendarRange, CheckCircle2, TrendingUp } from 'lucide-react';
import { useEffect, useState, type FormEvent } from 'react';

type TrendBucket = {
    key: string;
    label: string;
    submissions: number;
    approved: number;
};

export type PublicationTrend = {
    from: string;
    to: string;
    granularity: 'day' | 'month';
    total_submissions: number;
    total_approved: number;
    buckets: TrendBucket[];
};

type PublicationTrendChartProps = {
    trend: PublicationTrend;
    dashboardUrl: string;
    query?: Record<string, string>;
    title?: string;
    description?: string;
};

type Preset = 3 | 6 | 12 | 'year';

const numberFormatter = new Intl.NumberFormat('id-ID');

function toDateInputValue(date: Date): string {
    const year = date.getFullYear();
    const month = String(date.getMonth() + 1).padStart(2, '0');
    const day = String(date.getDate()).padStart(2, '0');

    return `${year}-${month}-${day}`;
}

function getPresetRange(preset: Preset, referenceDate = new Date()) {
    const startDate =
        preset === 'year'
            ? new Date(referenceDate.getFullYear(), 0, 1)
            : new Date(
                  referenceDate.getFullYear(),
                  referenceDate.getMonth() - preset + 1,
                  1,
              );

    return {
        from: toDateInputValue(startDate),
        to: toDateInputValue(referenceDate),
    };
}

function getBarHeight(value: number, maximum: number): number {
    return value === 0 ? 2 : Math.max(8, (value / maximum) * 100);
}

export default function PublicationTrendChart({
    trend,
    dashboardUrl,
    query = {},
    title = 'Tren Pengajuan & Persetujuan',
    description = 'Perbandingan jumlah pengajuan dan publikasi yang disetujui pada rentang waktu terpilih.',
}: PublicationTrendChartProps) {
    const [from, setFrom] = useState(trend.from);
    const [to, setTo] = useState(trend.to);
    const [hoveredKey, setHoveredKey] = useState<string | null>(null);

    useEffect(() => {
        setFrom(trend.from);
        setTo(trend.to);
        setHoveredKey(null);
    }, [trend.from, trend.to]);

    const today = toDateInputValue(new Date());
    const hoveredBucket = trend.buckets.find(
        (bucket) => bucket.key === hoveredKey,
    );
    const maximum = Math.max(
        1,
        ...trend.buckets.flatMap((bucket) => [
            bucket.submissions,
            bucket.approved,
        ]),
    );
    const minWidth =
        trend.granularity === 'day'
            ? Math.max(760, trend.buckets.length * 30)
            : Math.max(620, trend.buckets.length * 52);

    const visitDashboard = (start: string, end: string) => {
        if (!start || !end || start > end) return;

        router.get(
            dashboardUrl,
            {
                ...query,
                chart_from: start,
                chart_to: end,
            },
            {
                preserveScroll: true,
                preserveState: true,
                replace: true,
            },
        );
    };

    const applyRange = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        visitDashboard(from, to);
    };

    const applyPreset = (preset: Preset) => {
        const range = getPresetRange(preset);

        setFrom(range.from);
        setTo(range.to);
        setHoveredKey(null);
        visitDashboard(range.from, range.to);
    };

    const isPresetActive = (preset: Preset) => {
        const range = getPresetRange(preset);

        return from === range.from && to === range.to;
    };

    const displayedSubmissions = hoveredBucket
        ? hoveredBucket.submissions
        : trend.total_submissions;
    const displayedApproved = hoveredBucket
        ? hoveredBucket.approved
        : trend.total_approved;

    return (
        <section className="rounded-replika-15 border border-replika-surface-alt bg-white p-4 sm:p-6">
            <div className="flex flex-col justify-between gap-4 xl:flex-row xl:items-start">
                <div className="min-w-0">
                    <div className="flex items-center gap-2">
                        <span className="grid size-9 shrink-0 place-items-center rounded-xl bg-replika-surface-4 text-replika-accent-5">
                            <TrendingUp size={19} />
                        </span>
                        <h2 className="font-bold text-replika-accent-4">
                            {title}
                        </h2>
                    </div>
                    <p className="mt-2 text-sm text-replika-accent">
                        {description}
                    </p>
                </div>

                <div className="flex flex-wrap items-center gap-2">
                    <div
                        aria-live="polite"
                        className="min-w-32 rounded-xl bg-replika-background-alt px-3 py-2.5"
                    >
                        <p className="text-[11px] font-semibold text-replika-accent">
                            {hoveredBucket
                                ? `${hoveredBucket.label} · Pengajuan`
                                : 'Total Pengajuan'}
                        </p>
                        <p className="mt-0.5 text-xl font-black text-replika-accent-4 tabular-nums">
                            {numberFormatter.format(displayedSubmissions)}
                        </p>
                    </div>
                    <div className="min-w-32 rounded-xl bg-emerald-50 px-3 py-2.5">
                        <p className="text-[11px] font-semibold text-emerald-700">
                            {hoveredBucket
                                ? `${hoveredBucket.label} · Disetujui`
                                : 'Total Disetujui'}
                        </p>
                        <p className="mt-0.5 text-xl font-black text-emerald-800 tabular-nums">
                            {numberFormatter.format(displayedApproved)}
                        </p>
                    </div>
                </div>
            </div>

            <div className="mt-4 flex flex-col gap-3 xl:flex-row xl:items-end xl:justify-between">
                <div
                    aria-label="Pilih rentang grafik"
                    className="inline-flex w-fit flex-wrap rounded-xl border border-replika-surface-alt bg-replika-background-alt p-1"
                    role="group"
                >
                    {(
                        [
                            [3, '3 bln'],
                            [6, '6 bln'],
                            [12, '12 bln'],
                            ['year', 'Tahun ini'],
                        ] as const
                    ).map(([preset, label]) => (
                        <button
                            key={preset}
                            type="button"
                            aria-pressed={isPresetActive(preset)}
                            onClick={() => applyPreset(preset)}
                            className={`min-h-8 rounded-lg px-3 text-xs font-bold transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-replika-accent-5 ${
                                isPresetActive(preset)
                                    ? 'bg-white text-replika-accent-5 shadow-sm'
                                    : 'text-replika-accent hover:bg-white/70 hover:text-replika-accent-4'
                            }`}
                        >
                            {label}
                        </button>
                    ))}
                </div>

                <form
                    onSubmit={applyRange}
                    className="flex flex-col gap-2 sm:flex-row sm:items-end"
                >
                    <label className="grid gap-1 text-xs font-semibold text-replika-accent-4">
                        Dari tanggal
                        <input
                            type="date"
                            value={from}
                            max={to || today}
                            onChange={(event) => setFrom(event.target.value)}
                            className="h-10 rounded-lg border border-replika-surface-alt bg-white px-3 text-sm font-medium text-replika-accent-4 outline-none focus:border-replika-accent-5 focus:ring-2 focus:ring-replika-surface-4"
                        />
                    </label>
                    <label className="grid gap-1 text-xs font-semibold text-replika-accent-4">
                        Sampai tanggal
                        <input
                            type="date"
                            value={to}
                            min={from}
                            max={today}
                            onChange={(event) => setTo(event.target.value)}
                            className="h-10 rounded-lg border border-replika-surface-alt bg-white px-3 text-sm font-medium text-replika-accent-4 outline-none focus:border-replika-accent-5 focus:ring-2 focus:ring-replika-surface-4"
                        />
                    </label>
                    <button
                        type="submit"
                        disabled={!from || !to || from > to}
                        className="inline-flex h-10 items-center justify-center gap-2 rounded-lg bg-replika-accent-5 px-4 text-sm font-bold text-white transition-colors hover:bg-replika-accent-4 disabled:cursor-not-allowed disabled:opacity-50"
                    >
                        <CalendarRange size={16} />
                        Terapkan
                    </button>
                </form>
            </div>

            <div className="mt-5 flex flex-wrap items-center gap-x-5 gap-y-2 text-xs font-semibold text-replika-accent-4">
                <span className="inline-flex items-center gap-2">
                    <span className="size-2.5 rounded-full bg-[#4775FF]" />
                    Total Pengajuan
                </span>
                <span className="inline-flex items-center gap-2">
                    <span className="size-2.5 rounded-full bg-[#15966a]" />
                    Disetujui
                </span>
            </div>

            {trend.buckets.length > 0 ? (
                <div className="mt-4 overflow-x-auto pb-2">
                    <div
                        aria-label={`Grafik tren pengajuan dan persetujuan dari ${trend.from} sampai ${trend.to}`}
                        className="relative h-[250px]"
                        role="group"
                        style={{ minWidth: `${minWidth}px` }}
                    >
                        <div
                            aria-hidden="true"
                            className="pointer-events-none absolute inset-x-0 top-0 bottom-9 flex flex-col justify-between"
                        >
                            {Array.from({ length: 5 }, (_, index) => (
                                <div
                                    key={index}
                                    className="border-t border-dashed border-slate-100"
                                />
                            ))}
                        </div>

                        <div
                            className="absolute inset-x-1 top-0 bottom-9 grid gap-2"
                            style={{
                                gridTemplateColumns: `repeat(${trend.buckets.length}, minmax(0, 1fr))`,
                            }}
                        >
                            {trend.buckets.map((bucket, index) => {
                                const accessibleLabel = `${bucket.label}: ${numberFormatter.format(bucket.submissions)} pengajuan, ${numberFormatter.format(bucket.approved)} disetujui`;

                                return (
                                    <div
                                        key={bucket.key}
                                        className="group relative flex h-full min-w-0 items-end justify-center"
                                    >
                                        <div
                                            aria-label={accessibleLabel}
                                            className="relative flex h-full w-full cursor-default items-end justify-center rounded-t-xl outline-none focus-visible:ring-2 focus-visible:ring-replika-accent-5 focus-visible:ring-offset-2"
                                            onBlur={() => setHoveredKey(null)}
                                            onFocus={() =>
                                                setHoveredKey(bucket.key)
                                            }
                                            onMouseEnter={() =>
                                                setHoveredKey(bucket.key)
                                            }
                                            onMouseLeave={() =>
                                                setHoveredKey(null)
                                            }
                                            role="group"
                                            tabIndex={0}
                                            title={accessibleLabel}
                                        >
                                            <div className="flex h-full w-full max-w-12 items-end justify-center gap-1 px-0.5">
                                                <div className="relative h-full min-w-0 flex-1 overflow-hidden rounded-t-lg bg-slate-100/80">
                                                    <div
                                                        className="replika-chart-bar absolute inset-x-0 bottom-0 rounded-t-lg bg-gradient-to-t from-[#315CF5] via-[#4775FF] to-[#91B0FF] shadow-[0_-5px_18px_rgba(49,92,245,0.10)] transition-[filter,box-shadow] duration-200 group-hover:shadow-[0_-7px_22px_rgba(49,92,245,0.24)] group-hover:brightness-110"
                                                        style={{
                                                            height: `${getBarHeight(bucket.submissions, maximum)}%`,
                                                            animationDelay: `${index * 35}ms`,
                                                        }}
                                                    />
                                                </div>
                                                <div className="relative h-full min-w-0 flex-1 overflow-hidden rounded-t-lg bg-slate-100/80">
                                                    <div
                                                        className="replika-chart-bar absolute inset-x-0 bottom-0 rounded-t-lg bg-gradient-to-t from-[#087F5B] via-[#15966A] to-[#7AD8B5] shadow-[0_-5px_18px_rgba(21,150,106,0.10)] transition-[filter,box-shadow] duration-200 group-hover:shadow-[0_-7px_22px_rgba(21,150,106,0.22)] group-hover:brightness-110"
                                                        style={{
                                                            height: `${getBarHeight(bucket.approved, maximum)}%`,
                                                            animationDelay: `${index * 35 + 20}ms`,
                                                        }}
                                                    />
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                );
                            })}
                        </div>

                        <div
                            className="absolute inset-x-1 bottom-0 grid gap-2"
                            style={{
                                gridTemplateColumns: `repeat(${trend.buckets.length}, minmax(0, 1fr))`,
                            }}
                        >
                            {trend.buckets.map((bucket) => (
                                <span
                                    key={bucket.key}
                                    className="truncate text-center text-[10px] font-semibold text-replika-accent sm:text-xs"
                                    title={bucket.label}
                                >
                                    {bucket.label.split(' ')[0]}
                                </span>
                            ))}
                        </div>
                    </div>
                </div>
            ) : (
                <div className="flex min-h-52 items-center justify-center text-sm text-replika-accent">
                    Belum ada data untuk ditampilkan.
                </div>
            )}

            <p className="mt-1 text-[11px] text-replika-accent">
                Arahkan kursor atau fokuskan kelompok batang untuk melihat nilai
                pengajuan dan persetujuan setiap periode. Pada layar kecil,
                geser grafik ke samping.
            </p>

            {trend.total_submissions === 0 && trend.total_approved === 0 && (
                <div className="mt-3 flex items-center justify-center gap-2 rounded-xl bg-replika-background-alt px-4 py-3 text-sm text-replika-accent">
                    <CheckCircle2 size={16} />
                    Belum ada aktivitas publikasi pada rentang tanggal ini.
                </div>
            )}
        </section>
    );
}
