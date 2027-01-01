import { useState } from 'react';
import { TrendingUp } from 'lucide-react';

export type MonthlyActivityPoint = {
    year: number;
    month: number;
    total: number;
};

type Period = 3 | 6 | 12;

type MonthlyActivityChartProps = {
    title: string;
    description: string;
    data?: MonthlyActivityPoint[] | null;
    metricLabel: string;
};

const numberFormatter = new Intl.NumberFormat('id-ID');
const monthShortFormatter = new Intl.DateTimeFormat('id-ID', {
    month: 'short',
});
const monthLongFormatter = new Intl.DateTimeFormat('id-ID', {
    month: 'long',
    year: 'numeric',
});

function getMonthDate(point: MonthlyActivityPoint): Date {
    return new Date(point.year, point.month - 1, 1);
}

export default function MonthlyActivityChart({
    title,
    description,
    data = [],
    metricLabel,
}: MonthlyActivityChartProps) {
    const [period, setPeriod] = useState<Period>(12);
    const [hoveredKey, setHoveredKey] = useState<string | null>(null);

    const safeData = Array.isArray(data) ? data : [];
    const visibleData = safeData.slice(-period);
    const total = visibleData.reduce((sum, point) => sum + point.total, 0);
    const maxTotal = Math.max(1, ...visibleData.map((point) => point.total));
    const hoveredPoint = visibleData.find(
        (point) => `${point.year}-${point.month}` === hoveredKey,
    );
    const columnsStyle = {
        minWidth:
            visibleData.length === 12
                ? '620px'
                : visibleData.length === 6
                  ? '480px'
                  : '340px',
    };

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

                <div className="flex flex-wrap items-center gap-3">
                    <div
                        aria-live="polite"
                        className="min-w-36 rounded-xl bg-replika-background-alt px-4 py-2.5"
                    >
                        <p className="text-[11px] font-semibold text-replika-accent">
                            {hoveredPoint
                                ? monthLongFormatter.format(
                                      getMonthDate(hoveredPoint),
                                  )
                                : `Total ${period} bulan`}
                        </p>
                        <p className="mt-0.5 text-xl font-black text-replika-accent-4 tabular-nums">
                            {numberFormatter.format(
                                hoveredPoint?.total ?? total,
                            )}
                            <span className="ml-1 text-xs font-semibold text-replika-accent">
                                {metricLabel}
                            </span>
                        </p>
                    </div>

                    <div
                        aria-label="Pilih rentang grafik"
                        className="inline-flex rounded-xl border border-replika-surface-alt bg-replika-background-alt p-1"
                        role="group"
                    >
                        {([3, 6, 12] as const).map((option) => (
                            <button
                                key={option}
                                type="button"
                                aria-pressed={period === option}
                                onClick={() => {
                                    setPeriod(option);
                                    setHoveredKey(null);
                                }}
                                className={`min-h-8 rounded-lg px-3 text-xs font-bold transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-replika-accent-5 ${
                                    period === option
                                        ? 'bg-white text-replika-accent-5 shadow-sm'
                                        : 'text-replika-accent hover:bg-white/70 hover:text-replika-accent-4'
                                }`}
                            >
                                {option} bln
                            </button>
                        ))}
                    </div>
                </div>
            </div>

            {visibleData.length > 0 ? (
                <div className="mt-5 overflow-x-auto pb-2">
                    <div
                        aria-label={`${title}, ${period} bulan terakhir`}
                        className="relative h-[250px]"
                        role="group"
                        style={columnsStyle}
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
                                gridTemplateColumns: `repeat(${visibleData.length}, minmax(0, 1fr))`,
                            }}
                        >
                            {visibleData.map((point, index) => {
                                const key = `${point.year}-${point.month}`;
                                const barHeight =
                                    point.total === 0
                                        ? 2
                                        : Math.max(
                                              8,
                                              (point.total / maxTotal) * 100,
                                          );
                                const monthDate = getMonthDate(point);
                                const accessibleLabel = `${monthLongFormatter.format(monthDate)}: ${numberFormatter.format(point.total)} ${metricLabel}`;

                                return (
                                    <div
                                        key={key}
                                        className="group relative flex h-full min-w-0 items-end justify-center"
                                    >
                                        <div
                                            aria-label={accessibleLabel}
                                            aria-roledescription="batang grafik"
                                            className="relative flex h-full w-full cursor-default items-end justify-center rounded-t-xl outline-none focus-visible:ring-2 focus-visible:ring-replika-accent-5 focus-visible:ring-offset-2"
                                            onBlur={() => setHoveredKey(null)}
                                            onFocus={() => setHoveredKey(key)}
                                            onMouseEnter={() =>
                                                setHoveredKey(key)
                                            }
                                            onMouseLeave={() =>
                                                setHoveredKey(null)
                                            }
                                            role="img"
                                            tabIndex={0}
                                            title={accessibleLabel}
                                        >
                                            <div className="relative h-full w-full max-w-10 overflow-hidden rounded-t-xl bg-slate-100/80">
                                                <div
                                                    className="replika-chart-bar absolute inset-x-0 bottom-0 rounded-t-xl bg-gradient-to-t from-[#315CF5] via-[#4775FF] to-[#91B0FF] shadow-[0_-5px_18px_rgba(49,92,245,0.10)] transition-[filter,box-shadow] duration-200 group-focus-within:brightness-110 group-hover:shadow-[0_-7px_22px_rgba(49,92,245,0.24)] group-hover:brightness-110"
                                                    style={{
                                                        height: `${barHeight}%`,
                                                        animationDelay: `${index * 45}ms`,
                                                    }}
                                                />
                                            </div>
                                        </div>
                                    </div>
                                );
                            })}
                        </div>

                        <div
                            className="absolute inset-x-1 bottom-0 grid gap-2"
                            style={{
                                gridTemplateColumns: `repeat(${visibleData.length}, minmax(0, 1fr))`,
                            }}
                        >
                            {visibleData.map((point) => (
                                <span
                                    key={`${point.year}-${point.month}`}
                                    className="truncate text-center text-[10px] font-semibold text-replika-accent sm:text-xs"
                                >
                                    {monthShortFormatter.format(
                                        getMonthDate(point),
                                    )}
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
                Arahkan kursor atau fokuskan batang grafik untuk melihat nilai
                setiap bulan. Pada layar kecil, geser grafik ke samping.
            </p>
        </section>
    );
}
