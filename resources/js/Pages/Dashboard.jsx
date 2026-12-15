import { Head, Link } from '@inertiajs/react';
import { ArrowUpRight, BookOpen, Clock3, GraduationCap, RotateCcw, Upload } from 'lucide-react';
import { useEffect, useRef } from 'react';
import { gsap } from 'gsap';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { useTheme } from '@/Contexts/ThemeContext';

const monthLabels = [
    'Jan',
    'Feb',
    'Mar',
    'Apr',
    'Mei',
    'Jun',
    'Jul',
    'Agu',
    'Sep',
    'Okt',
    'Nov',
    'Des',
];

function createChartPaths(values) {
    const chartWidth = 680;
    const chartLeft = 20;
    const baseline = 190;
    const chartHeight = 150;
    const maximum = Math.max(...values, 1);
    const points = values.map((value, index) => ({
        x: chartLeft + (index * chartWidth) / (values.length - 1),
        y: baseline - (value / maximum) * chartHeight,
    }));

    const linePath = points.reduce((path, point, index) => {
        if (index === 0) {
            return `M ${point.x} ${point.y}`;
        }

        const previousPoint = points[index - 1];
        const handle = (point.x - previousPoint.x) / 2;

        return `${path} C ${previousPoint.x + handle} ${previousPoint.y}, ${point.x - handle} ${point.y}, ${point.x} ${point.y}`;
    }, '');

    return {
        linePath,
        areaPath: `${linePath} L ${points[points.length - 1].x} ${baseline} L ${points[0].x} ${baseline} Z`,
        points,
    };
}

function PublicationChart({ values, isMahasiswa, isDosen }) {
    const { linePath, areaPath, points } = createChartPaths(values);

    return (
        <section className="theme-card rounded-3xl border p-5 sm:p-6">
            <div className="mb-6 flex flex-wrap items-start justify-between gap-4">
                <div>
                    <h2 className="text-base font-bold">
                        {isMahasiswa
                            ? 'Aktivitas Publikasi Saya Tahun Ini'
                            : isDosen
                              ? 'Publikasi Prodi Tahun Ini'
                              : 'Publikasi Tahun Ini'}
                    </h2>
                    <p className="mt-1 text-sm text-[var(--text-secondary)]">
                        Jumlah publikasi berdasarkan bulan pencatatan.
                    </p>
                </div>
                <span className="rounded-full bg-[var(--color-primary-soft)] px-3 py-1 text-xs font-semibold text-[var(--color-primary)]">
                    {new Date().getFullYear()}
                </span>
            </div>

            <div className="w-full overflow-hidden">
                <svg
                    aria-label="Grafik jumlah publikasi tahun ini per bulan"
                    className="h-auto w-full overflow-visible"
                    preserveAspectRatio="none"
                    role="img"
                    viewBox="0 0 720 235"
                >
                    <defs>
                        <linearGradient
                            id="publicationGradient"
                            x1="0"
                            x2="0"
                            y1="0"
                            y2="1"
                        >
                            <stop
                                offset="0%"
                                stopColor="var(--color-primary)"
                                stopOpacity="0.28"
                            />
                            <stop
                                offset="100%"
                                stopColor="var(--color-primary)"
                                stopOpacity="0.01"
                            />
                        </linearGradient>
                    </defs>
                    {[40, 90, 140, 190].map((y) => (
                        <line
                            key={y}
                            stroke="var(--border-color)"
                            strokeDasharray="4 6"
                            strokeWidth="1"
                            x1="20"
                            x2="700"
                            y1={y}
                            y2={y}
                        />
                    ))}
                    <path d={areaPath} fill="url(#publicationGradient)" />
                    <path
                        d={linePath}
                        fill="none"
                        stroke="var(--color-primary)"
                        strokeLinecap="round"
                        strokeLinejoin="round"
                        strokeWidth="3"
                    />
                    {points.map((point, index) => (
                        <circle
                            key={monthLabels[index]}
                            cx={point.x}
                            cy={point.y}
                            fill="var(--bg-surface)"
                            r="4"
                            stroke="var(--color-primary)"
                            strokeWidth="2"
                        />
                    ))}
                    {monthLabels.map((month, index) => (
                        <text
                            key={month}
                            fill="var(--text-secondary)"
                            fontSize="10"
                            textAnchor="middle"
                            x={points[index].x}
                            y="220"
                        >
                            {month}
                        </text>
                    ))}
                </svg>
            </div>
        </section>
    );
}

export default function Dashboard({
    isMahasiswa = false,
    isDosen = false,
    totalPublikasi = 0,
    menungguValidasi = 0,
    perluRevisi = 0,
    totalMahasiswa = 0,
    totalPublikasiProdi = 0,
    monthlyPublications = [],
}) {
    const { preferences } = useTheme();
    const rootRef = useRef(null);
    const cardRefs = useRef([]);
    const counterRefs = useRef([]);
    const chartValues = Array.from(
        { length: 12 },
        (_, index) => monthlyPublications[index] || 0,
    );

    const metrics = isMahasiswa
        ? [
              {
                  label: 'Publikasi Saya',
                  value: totalPublikasi,
                  note: 'Karya yang mencantumkan Anda sebagai penulis',
                  Icon: BookOpen,
                  iconClass: 'bg-blue-50 text-blue-600',
              },
              {
                  label: 'Menunggu Validasi',
                  value: menungguValidasi,
                  note: 'Ajuan yang sedang ditinjau admin',
                  Icon: Clock3,
                  iconClass: 'bg-amber-50 text-amber-600',
              },
              {
                  label: 'Perlu Revisi',
                  value: perluRevisi,
                  note: 'Publikasi yang perlu diperbaiki',
                  Icon: RotateCcw,
                  iconClass: 'bg-rose-50 text-rose-600',
              },
          ]
        : isDosen
          ? [
                {
                    label: 'Publikasi Terklaim',
                    value: totalPublikasi,
                    note: 'Karya yang telah Anda konfirmasi sebagai penulis',
                    Icon: BookOpen,
                    iconClass: 'bg-emerald-50 text-emerald-600',
                },
                {
                    label: 'Menunggu Klaim',
                    value: menungguValidasi,
                    note: 'Permintaan kolaborasi yang perlu ditinjau',
                    Icon: Clock3,
                    iconClass: 'bg-amber-50 text-amber-600',
                },
                {
                    label: 'Total Publikasi Prodi',
                    value: totalPublikasiProdi,
                    note: 'Seluruh rekam karya ilmiah program studi',
                    Icon: GraduationCap,
                    iconClass: 'bg-blue-50 text-blue-600',
                },
            ]
          : [
              {
                  label: 'Total Publikasi',
                  value: totalPublikasi,
                  note: 'Seluruh rekam karya ilmiah',
                  Icon: BookOpen,
                  iconClass: 'bg-blue-50 text-blue-600',
              },
              {
                  label: 'Menunggu Persetujuan',
                  value: menungguValidasi,
                  note: 'Ajuan menunggu validasi admin',
                  Icon: Clock3,
                  iconClass: 'bg-amber-50 text-amber-600',
              },
              {
                  label: 'Mahasiswa Aktif',
                  value: totalMahasiswa,
                  note: 'Akun mahasiswa terdaftar',
                  Icon: GraduationCap,
                  iconClass: 'bg-emerald-50 text-emerald-600',
              },
          ];

    useEffect(() => {
        const cards = cardRefs.current.filter(Boolean);
        const counters = counterRefs.current.filter(Boolean);

        if (preferences.reduceMotion) {
            counters.forEach((element, index) => {
                element.textContent = Number(
                    element.dataset.value,
                ).toLocaleString('id-ID');
            });

            return undefined;
        }

        const animationContext = gsap.context(() => {
            gsap.from(cards, {
                y: 18,
                opacity: 0,
                duration: 0.55,
                stagger: 0.13,
                ease: 'power2.out',
            });

            counters.forEach((element, index) => {
                const counter = { value: 0 };

                gsap.to(counter, {
                    value: Number(element.dataset.value),
                    duration: 1.15,
                    delay: index * 0.12,
                    snap: { value: 1 },
                    ease: 'power1.out',
                    onUpdate: () => {
                        element.textContent = Math.round(
                            counter.value,
                        ).toLocaleString('id-ID');
                    },
                });
            });
        }, rootRef);

        return () => animationContext.revert();
    }, [
        preferences.reduceMotion,
        totalPublikasi,
        menungguValidasi,
        perluRevisi,
        totalMahasiswa,
    ]);

    return (
        <AuthenticatedLayout breadcrumb="Dashboard">
            <Head title="Dashboard" />

            <div ref={rootRef} className="grid gap-6">
                {isMahasiswa && (
                    <section className="flex flex-col gap-3 rounded-2xl border border-[var(--border-color)] bg-[var(--bg-subtle)] p-5 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <h1 className="text-xl font-bold tracking-tight">
                                Ringkasan Publikasi Saya
                            </h1>
                            <p className="mt-1 text-sm text-[var(--text-secondary)]">
                                Pantau status karya ilmiah dan kirim publikasi baru.
                            </p>
                        </div>
                        <Link
                            className="inline-flex items-center justify-center gap-2 rounded-xl bg-[var(--color-primary)] px-4 py-3 text-sm font-semibold text-white transition hover:bg-[var(--color-primary-hover)]"
                            href={route('mahasiswa.publikasi.create')}
                        >
                            <Upload aria-hidden="true" size={17} />
                            Unggah Publikasi
                        </Link>
                    </section>
                )}
                <section
                    aria-label="Ringkasan statistik"
                    className="grid grid-cols-1 gap-5 md:grid-cols-3"
                >
                    {metrics.map(({ label, value, note, Icon, iconClass }, index) => (
                        <article
                            key={label}
                            ref={(element) => {
                                cardRefs.current[index] = element;
                            }}
                            className="theme-card rounded-2xl border p-5"
                        >
                            <div className="flex items-start justify-between gap-3">
                                <div>
                                    <p className="text-sm font-medium text-[var(--text-secondary)]">
                                        {label}
                                    </p>
                                    <p
                                        ref={(element) => {
                                            counterRefs.current[index] = element;
                                        }}
                                        className="mt-3 text-3xl font-bold tabular-nums"
                                        data-value={value}
                                    >
                                        {preferences.reduceMotion
                                            ? Number(value).toLocaleString('id-ID')
                                            : '0'}
                                    </p>
                                </div>
                                <span
                                    className={`grid h-11 w-11 place-items-center rounded-2xl ${iconClass}`}
                                >
                                    <Icon aria-hidden="true" size={21} />
                                </span>
                            </div>
                            <div className="mt-4 flex items-center justify-between gap-3">
                                <p className="text-xs text-[var(--text-secondary)]">
                                    {note}
                                </p>
                                <ArrowUpRight
                                    aria-hidden="true"
                                    className="text-[var(--color-primary)]"
                                    size={16}
                                />
                            </div>
                        </article>
                    ))}
                </section>

                <PublicationChart
                    isDosen={isDosen}
                    isMahasiswa={isMahasiswa}
                    values={chartValues}
                />
            </div>
        </AuthenticatedLayout>
    );
}
