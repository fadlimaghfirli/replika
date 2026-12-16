import { Filter, RotateCcw, Search } from 'lucide-react';
import { router } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import Pagination from '@/Components/Pagination';
import PublicationCard from '@/Components/PublicationCard';
import PublicLayout from '@/Layouts/PublicLayout';

function FilterField({ label, children }) {
    return (
        <label className="grid gap-2">
            <span className="text-sm font-semibold">{label}</span>
            {children}
        </label>
    );
}

function FilterControls({ filters, options, onChange, onSubmit, onReset }) {
    const inputClass =
        'w-full rounded-xl border border-[var(--border-color)] bg-[var(--bg-surface)] px-3 py-2.5 text-sm text-[var(--text-primary)] focus:border-[var(--color-primary)] focus:ring-[var(--color-primary)]';

    return (
        <form className="grid gap-5" onSubmit={onSubmit}>
            <FilterField label="Kata kunci">
                <div className="relative">
                    <Search
                        aria-hidden="true"
                        className="absolute left-3 top-1/2 -translate-y-1/2 text-[var(--text-secondary)]"
                        size={17}
                    />
                    <input
                        className={`${inputClass} pl-10`}
                        onChange={(event) => onChange('q', event.target.value)}
                        placeholder="Judul, penulis, kata kunci"
                        type="search"
                        value={filters.q}
                    />
                </div>
            </FilterField>

            <FilterField label="Bidang Ilmu">
                <select
                    className={inputClass}
                    onChange={(event) =>
                        onChange('bidang_ilmu_id', event.target.value)
                    }
                    value={filters.bidang_ilmu_id}
                >
                    <option value="">Semua bidang ilmu</option>
                    {options.bidangIlmus.map((field) => (
                        <option key={field.id} value={field.id}>
                            {field.nama_bidang}
                        </option>
                    ))}
                </select>
            </FilterField>

            <FilterField label="Jenis Publikasi">
                <select
                    className={inputClass}
                    onChange={(event) =>
                        onChange('jenis_publikasi_id', event.target.value)
                    }
                    value={filters.jenis_publikasi_id}
                >
                    <option value="">Semua jenis publikasi</option>
                    {options.jenisPublikasis.map((type) => (
                        <option key={type.id} value={type.id}>
                            {type.nama_jenis}
                        </option>
                    ))}
                </select>
            </FilterField>

            <FilterField label="Tahun Terbit">
                <select
                    className={inputClass}
                    onChange={(event) =>
                        onChange('tahun_terbit', event.target.value)
                    }
                    value={filters.tahun_terbit}
                >
                    <option value="">Semua tahun</option>
                    {options.tahunTerbit.map((year) => (
                        <option key={year} value={year}>
                            {year}
                        </option>
                    ))}
                </select>
            </FilterField>

            <FilterField label="Akreditasi Jurnal">
                <select
                    className={inputClass}
                    onChange={(event) =>
                        onChange('akreditasi', event.target.value)
                    }
                    value={filters.akreditasi}
                >
                    <option value="">Semua akreditasi</option>
                    {options.akreditasi.map((accreditation) => (
                        <option key={accreditation} value={accreditation}>
                            {accreditation}
                        </option>
                    ))}
                </select>
            </FilterField>

            <FilterField label="Urutkan">
                <select
                    className={inputClass}
                    onChange={(event) => onChange('sort', event.target.value)}
                    value={filters.sort}
                >
                    <option value="terbaru">Terbaru</option>
                    <option value="terlama">Terlama</option>
                    <option value="judul">Judul A-Z</option>
                </select>
            </FilterField>

            <div className="grid grid-cols-2 gap-2 border-t border-[var(--border-color)] pt-4">
                <button
                    className="inline-flex items-center justify-center gap-2 rounded-xl bg-[var(--color-primary)] px-3 py-2.5 text-sm font-semibold text-white transition hover:bg-[var(--color-primary-hover)] active:scale-[0.98]"
                    type="submit"
                >
                    <Filter aria-hidden="true" size={16} />
                    Terapkan
                </button>
                <button
                    className="inline-flex items-center justify-center gap-2 rounded-xl border border-[var(--border-color)] px-3 py-2.5 text-sm font-semibold text-[var(--text-secondary)] transition hover:bg-[var(--bg-subtle)]"
                    onClick={onReset}
                    type="button"
                >
                    <RotateCcw aria-hidden="true" size={15} />
                    Reset Filter
                </button>
            </div>
        </form>
    );
}

export default function Katalog({ publikasis, filters, filterOptions }) {
    const [form, setForm] = useState(filters);

    useEffect(() => {
        setForm(filters);
    }, [filters]);

    function updateFilter(key, value) {
        setForm((current) => ({ ...current, [key]: value }));
    }

    function applyFilters(event) {
        event.preventDefault();
        const query = Object.fromEntries(
            Object.entries(form).filter(([, value]) => value !== ''),
        );

        router.get(route('katalog.index'), query, {
            preserveScroll: true,
            preserveState: true,
            replace: true,
        });
    }

    function resetFilters() {
        const reset = {
            q: '',
            bidang_ilmu_id: '',
            jenis_publikasi_id: '',
            tahun_terbit: '',
            akreditasi: '',
            sort: 'terbaru',
        };
        setForm(reset);
        router.get(route('katalog.index'), {}, {
            preserveScroll: true,
            preserveState: true,
            replace: true,
        });
    }

    return (
        <div className="grid gap-8">
            <header>
                <p className="text-sm font-semibold text-[var(--color-primary)]">
                    Repositori REPLIKA
                </p>
                <h1 className="mt-2 text-3xl font-bold tracking-tight sm:text-4xl">
                    Katalog Publikasi
                </h1>
                <p className="mt-3 max-w-2xl text-sm leading-6 text-[var(--text-secondary)] sm:text-base">
                    Telusuri karya ilmiah tervalidasi berdasarkan topik,
                    penulis, jenis publikasi, dan tahun terbit.
                </p>
            </header>

            <div className="grid items-start gap-7 lg:grid-cols-[280px_minmax(0,1fr)]">
                <aside className="theme-card rounded-3xl border p-5 shadow-sm lg:sticky lg:top-28">
                    <h2 className="mb-5 text-lg font-bold">Filter Publikasi</h2>
                    <FilterControls
                        filters={form}
                        onChange={updateFilter}
                        onReset={resetFilters}
                        onSubmit={applyFilters}
                        options={filterOptions}
                    />
                </aside>

                <section aria-label="Hasil katalog" className="min-w-0">
                    <div className="mb-5 flex flex-wrap items-center justify-between gap-3">
                        <p
                            aria-live="polite"
                            className="text-sm text-[var(--text-secondary)]"
                        >
                            Menampilkan{' '}
                            <span className="font-semibold text-[var(--text-primary)]">
                                {publikasis.total}
                            </span>{' '}
                            publikasi tervalidasi
                        </p>
                        {filters.q && (
                            <span className="rounded-full bg-[var(--color-primary-soft)] px-3 py-1 text-xs font-medium text-[var(--color-primary)]">
                                Kata kunci: “{filters.q}”
                            </span>
                        )}
                    </div>

                    {publikasis.data.length > 0 ? (
                        <>
                            <div className="grid gap-5 md:grid-cols-2">
                                {publikasis.data.map((publication) => (
                                    <div data-aos="fade-up" key={publication.id}>
                                        <PublicationCard
                                            publication={publication}
                                        />
                                    </div>
                                ))}
                            </div>
                            <div className="mt-8">
                                <Pagination
                                    links={publikasis.links}
                                    preserveState
                                />
                            </div>
                        </>
                    ) : (
                        <div className="theme-card rounded-3xl border border-dashed px-6 py-14 text-center">
                            <Search
                                aria-hidden="true"
                                className="mx-auto text-[var(--text-secondary)]"
                                size={32}
                            />
                            <h2 className="mt-4 text-lg font-bold">
                                Publikasi tidak ditemukan
                            </h2>
                            <p className="mx-auto mt-2 max-w-md text-sm leading-6 text-[var(--text-secondary)]">
                                Coba ubah kata kunci atau sesuaikan filter.
                                Pilihan pencarian Anda tetap tersimpan agar
                                mudah diperbarui.
                            </p>
                            <button
                                className="mt-5 rounded-xl border border-[var(--border-color)] px-4 py-2.5 text-sm font-semibold transition hover:border-[var(--color-primary)] hover:text-[var(--color-primary)]"
                                onClick={resetFilters}
                                type="button"
                            >
                                Hapus semua filter
                            </button>
                        </div>
                    )}
                </section>
            </div>
        </div>
    );
}

Katalog.layout = (page) => <PublicLayout>{page}</PublicLayout>;
