import { ArrowRight, BookOpen, GraduationCap, Library, Search, Users } from 'lucide-react';
import { Link, router } from '@inertiajs/react';
import { gsap } from 'gsap';
import { useEffect, useRef, useState } from 'react';
import PublicationCard from '@/Components/PublicationCard';
import PublicLayout from '@/Layouts/PublicLayout';
import { useTheme } from '@/Contexts/ThemeContext';

const statisticCards = [
    { key: 'publications', label: 'Publikasi Terbit', Icon: BookOpen },
    { key: 'authors', label: 'Mahasiswa & Dosen Penulis', Icon: Users },
    { key: 'fields', label: 'Bidang Ilmu', Icon: GraduationCap },
    { key: 'publishers', label: 'Penerbit Jurnal', Icon: Library },
];

function StatisticCard({ label, value, Icon, reduceMotion }) {
    const counterRef = useRef(null);

    useEffect(() => {
        const counter = counterRef.current;

        if (!counter) {
            return undefined;
        }

        if (reduceMotion) {
            counter.textContent = new Intl.NumberFormat('id-ID').format(value);

            return undefined;
        }

        const progress = { count: 0 };
        const animation = gsap.to(progress, {
            count: value,
            duration: 1.1,
            ease: 'power2.out',
            onUpdate: () => {
                counter.textContent = new Intl.NumberFormat('id-ID').format(
                    Math.round(progress.count),
                );
            },
        });

        return () => animation.kill();
    }, [reduceMotion, value]);

    return (
        <article className="theme-card rounded-2xl border p-5 shadow-sm">
            <div className="flex items-center justify-between gap-3">
                <span className="grid h-11 w-11 place-items-center rounded-2xl bg-[var(--color-primary-soft)] text-[var(--color-primary)]">
                    <Icon aria-hidden="true" size={21} />
                </span>
                <span
                    className="text-3xl font-bold tabular-nums"
                    ref={counterRef}
                >
                    {reduceMotion
                        ? new Intl.NumberFormat('id-ID').format(value)
                        : '0'}
                </span>
            </div>
            <p className="mt-4 text-sm font-medium text-[var(--text-secondary)]">
                {label}
            </p>
        </article>
    );
}

export default function Home({ statistics, latestPublications, fields }) {
    const { preferences } = useTheme();
    const [query, setQuery] = useState('');
    const featuredFields = fields.slice(0, 5);

    function searchCatalog(event) {
        event.preventDefault();
        const search = query.trim();

        router.get(
            route('katalog.index'),
            search ? { q: search } : {},
            { preserveScroll: true },
        );
    }

    return (
        <div className="grid gap-14 sm:gap-16">
            <section className="relative isolate overflow-hidden rounded-[2rem] bg-[var(--color-primary)] px-6 py-12 text-white shadow-xl sm:px-10 sm:py-16 lg:px-16 lg:py-20">
                <div
                    aria-hidden="true"
                    className="absolute -right-20 -top-32 -z-10 h-96 w-96 rounded-full bg-white/10 blur-3xl"
                />
                <div className="relative max-w-3xl">
                    <span className="inline-flex items-center gap-2 rounded-full border border-white/25 bg-white/10 px-4 py-2 text-xs font-semibold tracking-wide text-white/90">
                        <BookOpen aria-hidden="true" size={15} />
                        REPOSITORI PENDIDIKAN INFORMATIKA
                    </span>
                    <h1 className="mt-6 max-w-2xl text-4xl font-bold leading-tight tracking-tight sm:text-5xl lg:text-6xl">
                        Temukan karya ilmiah, mulai inspirasi baru.
                    </h1>
                    <p className="mt-5 max-w-2xl text-base leading-7 text-white/80 sm:text-lg">
                        Jelajahi publikasi mahasiswa dan dosen Program Studi
                        Pendidikan Informatika dalam satu repositori terbuka,
                        terkurasi, dan mudah ditelusuri.
                    </p>
                    <form
                        className="mt-8 flex max-w-2xl flex-col gap-2 rounded-2xl bg-white p-2 shadow-lg sm:flex-row"
                        onSubmit={searchCatalog}
                    >
                        <label className="flex min-w-0 flex-1 items-center gap-3 px-3">
                            <Search
                                aria-hidden="true"
                                className="shrink-0 text-slate-400"
                                size={20}
                            />
                            <input
                                aria-label="Cari publikasi"
                                className="min-w-0 flex-1 border-0 bg-transparent py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:ring-0"
                                onChange={(event) => setQuery(event.target.value)}
                                placeholder="Cari judul, penulis, atau kata kunci..."
                                value={query}
                            />
                        </label>
                        <button
                            className="inline-flex items-center justify-center gap-2 rounded-xl bg-[var(--color-primary)] px-6 py-3 text-sm font-semibold text-white transition hover:bg-[var(--color-primary-hover)] active:scale-[0.98]"
                            type="submit"
                        >
                            Cari publikasi
                            <ArrowRight aria-hidden="true" size={17} />
                        </button>
                    </form>
                    {featuredFields.length > 0 && (
                        <div className="mt-5 flex flex-wrap items-center gap-2">
                            <span className="mr-1 text-xs font-medium text-white/75">
                                Jelajahi:
                            </span>
                            {featuredFields.map((field) => (
                                <Link
                                    className="rounded-full border border-white/25 bg-white/10 px-3 py-1.5 text-xs font-medium text-white transition hover:bg-white/20"
                                    href={route('katalog.index', {
                                        bidang_ilmu_id: field.id,
                                    })}
                                    key={field.id}
                                >
                                    {field.nama_bidang}
                                </Link>
                            ))}
                        </div>
                    )}
                </div>
            </section>

            <section
                aria-label="Statistik repositori"
                className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4"
            >
                {statisticCards.map(({ key, label, Icon }) => (
                    <StatisticCard
                        Icon={Icon}
                        key={key}
                        label={label}
                        reduceMotion={preferences.reduceMotion}
                        value={statistics[key]}
                    />
                ))}
            </section>

            <section>
                <div className="mb-6 flex flex-wrap items-end justify-between gap-4">
                    <div>
                        <p className="text-sm font-semibold text-[var(--color-primary)]">
                            Karya terbaru
                        </p>
                        <h2 className="mt-2 text-2xl font-bold tracking-tight sm:text-3xl">
                            Publikasi Terbaru
                        </h2>
                    </div>
                    <Link
                        className="inline-flex items-center gap-2 rounded-xl px-3 py-2 text-sm font-semibold text-[var(--color-primary)] transition hover:bg-[var(--color-primary-soft)]"
                        href={route('katalog.index')}
                    >
                        Lihat semua
                        <ArrowRight aria-hidden="true" size={17} />
                    </Link>
                </div>
                {latestPublications.length > 0 ? (
                    <div className="grid gap-5 md:grid-cols-2 xl:grid-cols-3">
                        {latestPublications.map((publication) => (
                            <div data-aos="fade-up" key={publication.id}>
                                <PublicationCard publication={publication} />
                            </div>
                        ))}
                    </div>
                ) : (
                    <div className="theme-card rounded-3xl border border-dashed p-10 text-center">
                        <BookOpen
                            aria-hidden="true"
                            className="mx-auto text-[var(--text-secondary)]"
                            size={30}
                        />
                        <h3 className="mt-4 font-semibold">
                            Publikasi belum tersedia
                        </h3>
                        <p className="mt-2 text-sm text-[var(--text-secondary)]">
                            Karya yang telah tervalidasi akan tampil di sini.
                        </p>
                    </div>
                )}
            </section>

            <section>
                <div className="mb-6">
                    <p className="text-sm font-semibold text-[var(--color-primary)]">
                        Temukan topik
                    </p>
                    <h2 className="mt-2 text-2xl font-bold tracking-tight sm:text-3xl">
                        Jelajahi Berdasarkan Bidang Ilmu
                    </h2>
                </div>
                {fields.length > 0 ? (
                    <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                        {fields.map((field) => (
                            <Link
                                className="theme-card group flex items-center justify-between gap-4 rounded-2xl border p-5 transition-all duration-200 hover:-translate-y-0.5 hover:border-[var(--color-primary)] hover:shadow-md"
                                data-aos="fade-up"
                                href={route('katalog.index', {
                                    bidang_ilmu_id: field.id,
                                })}
                                key={field.id}
                            >
                                <span>
                                    <span className="block font-semibold">
                                        {field.nama_bidang}
                                    </span>
                                    <span className="mt-1 block text-sm text-[var(--text-secondary)]">
                                        {field.publikasi_approved_count}{' '}
                                        publikasi tervalidasi
                                    </span>
                                </span>
                                <ArrowRight
                                    aria-hidden="true"
                                    className="shrink-0 text-[var(--color-primary)] transition group-hover:translate-x-1"
                                    size={18}
                                />
                            </Link>
                        ))}
                    </div>
                ) : (
                    <p className="theme-card rounded-2xl border p-6 text-sm text-[var(--text-secondary)]">
                        Bidang ilmu akan ditampilkan setelah tersedia.
                    </p>
                )}
            </section>
        </div>
    );
}

Home.layout = (page) => <PublicLayout>{page}</PublicLayout>;
