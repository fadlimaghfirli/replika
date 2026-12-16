import {
    ArrowRight,
    BookOpen,
    LayoutDashboard,
    Search,
    UserRound,
    X,
} from 'lucide-react';
import { Link, router, usePage } from '@inertiajs/react';
import { useEffect, useMemo, useRef, useState } from 'react';

const publicShortcuts = [
    {
        label: 'Beranda',
        description: 'Halaman utama repositori',
        routeName: 'home',
        Icon: BookOpen,
    },
    {
        label: 'Katalog',
        description: 'Telusuri publikasi tervalidasi',
        routeName: 'katalog.index',
        Icon: Search,
    },
    {
        label: 'Tentang',
        description: 'Kenali repositori REPLIKA',
        routeName: 'public.tentang',
        Icon: BookOpen,
    },
    {
        label: 'Panduan',
        description: 'Panduan menggunakan REPLIKA',
        routeName: 'public.panduan',
        Icon: BookOpen,
    },
];

export default function CommandSearchModal() {
    const { auth } = usePage().props;
    const [isOpen, setIsOpen] = useState(false);
    const [query, setQuery] = useState('');
    const [results, setResults] = useState([]);
    const [isLoading, setIsLoading] = useState(false);
    const [searchError, setSearchError] = useState('');
    const [activeIndex, setActiveIndex] = useState(0);
    const inputRef = useRef(null);

    useEffect(() => {
        const openModal = () => setIsOpen(true);
        const handleKeyDown = (event) => {
            if (
                (event.ctrlKey || event.metaKey) &&
                event.key.toLowerCase() === 'k'
            ) {
                event.preventDefault();
                setIsOpen(true);
            }

            if (event.key === 'Escape') {
                setIsOpen(false);
            }
        };

        window.addEventListener('keydown', handleKeyDown);
        window.addEventListener('replika:open-command-search', openModal);

        return () => {
            window.removeEventListener('keydown', handleKeyDown);
            window.removeEventListener(
                'replika:open-command-search',
                openModal,
            );
        };
    }, []);

    useEffect(() => {
        if (isOpen) {
            inputRef.current?.focus();
        } else {
            setQuery('');
            setResults([]);
            setSearchError('');
        }
    }, [isOpen]);

    useEffect(() => {
        const search = query.trim();

        setActiveIndex(0);

        if (!isOpen || search.length < 2) {
            setResults([]);
            setIsLoading(false);
            setSearchError('');

            return undefined;
        }

        const controller = new AbortController();
        const timeout = window.setTimeout(async () => {
            setIsLoading(true);
            setSearchError('');

            try {
                const response = await fetch(
                    route('search.quick', { q: search }),
                    {
                        credentials: 'same-origin',
                        headers: { Accept: 'application/json' },
                        signal: controller.signal,
                    },
                );

                if (!response.ok) {
                    throw new Error(
                        `Pencarian gagal dengan status ${response.status}.`,
                    );
                }

                setResults(await response.json());
            } catch (error) {
                if (error.name !== 'AbortError') {
                    console.error('Pencarian publikasi gagal.', error);
                    setSearchError(
                        'Pencarian belum dapat dimuat. Silakan coba kembali.',
                    );
                }
            } finally {
                if (!controller.signal.aborted) {
                    setIsLoading(false);
                }
            }
        }, 300);

        return () => {
            window.clearTimeout(timeout);
            controller.abort();
        };
    }, [isOpen, query]);

    const shortcuts = useMemo(() => {
        const available = [...publicShortcuts];

        if (auth?.user) {
            available.unshift({
                label: 'Dashboard',
                description: 'Ringkasan aktivitas REPLIKA',
                routeName: 'dashboard',
                Icon: LayoutDashboard,
            });
            available.push({
                label: 'Profil saya',
                description: 'Kelola informasi akun',
                routeName: 'profile.edit',
                Icon: UserRound,
            });
        }

        const normalizedQuery = query.trim().toLocaleLowerCase('id-ID');

        return available.filter(
            (shortcut) =>
                normalizedQuery === '' ||
                shortcut.label.toLocaleLowerCase('id-ID').includes(normalizedQuery),
        );
    }, [auth?.user, query]);

    const items = useMemo(() => {
        const search = query.trim();

        if (search.length < 2) {
            return shortcuts.map((shortcut) => ({
                type: 'shortcut',
                item: shortcut,
            }));
        }

        return [
            ...results.map((publication) => ({
                type: 'publication',
                item: publication,
            })),
            { type: 'all', item: { query: search } },
        ];
    }, [query, results, shortcuts]);

    useEffect(() => {
        if (activeIndex >= items.length) {
            setActiveIndex(Math.max(items.length - 1, 0));
        }
    }, [activeIndex, items.length]);

    if (!isOpen) {
        return null;
    }

    function activateItem(item) {
        if (item.type === 'shortcut') {
            router.visit(route(item.item.routeName));
            setIsOpen(false);

            return;
        }

        if (item.type === 'publication') {
            router.visit(route('katalog.show', item.item.id));
            setIsOpen(false);

            return;
        }

        if (item.type === 'all') {
            router.visit(
                route('katalog.index', { q: item.item.query }),
            );
            setIsOpen(false);
        }
    }

    function handleInputKeyDown(event) {
        if (event.key === 'ArrowDown' && items.length > 0) {
            event.preventDefault();
            setActiveIndex((index) => (index + 1) % items.length);
        }

        if (event.key === 'ArrowUp' && items.length > 0) {
            event.preventDefault();
            setActiveIndex(
                (index) => (index - 1 + items.length) % items.length,
            );
        }

        if (event.key === 'Enter' && items[activeIndex]) {
            event.preventDefault();
            activateItem(items[activeIndex]);
        }
    }

    return (
        <div
            className="fixed inset-0 z-[60] flex items-start justify-center bg-slate-950/40 px-4 pt-[12vh] backdrop-blur-sm"
            onClick={() => setIsOpen(false)}
        >
            <section
                aria-label="Pencarian cepat"
                aria-modal="true"
                className="theme-sheet w-full max-w-2xl overflow-hidden rounded-3xl border shadow-2xl"
                onClick={(event) => event.stopPropagation()}
                role="dialog"
            >
                <div className="flex items-center gap-3 border-b border-[var(--border-color)] px-5">
                    <Search
                        aria-hidden="true"
                        className="shrink-0 text-[var(--text-secondary)]"
                        size={20}
                    />
                    <input
                        ref={inputRef}
                        aria-label="Cari publikasi atau menu"
                        aria-controls="command-search-results"
                        aria-expanded={items.length > 0}
                        className="min-w-0 flex-1 border-0 bg-transparent py-5 text-sm outline-none focus:ring-0"
                        onChange={(event) => setQuery(event.target.value)}
                        onKeyDown={handleInputKeyDown}
                        placeholder="Cari publikasi atau menu..."
                        value={query}
                    />
                    <button
                        aria-label="Tutup pencarian"
                        className="rounded-lg p-2 text-[var(--text-secondary)] hover:bg-[var(--bg-subtle)]"
                        onClick={() => setIsOpen(false)}
                        type="button"
                    >
                        <X aria-hidden="true" size={18} />
                    </button>
                </div>

                <div
                    className="max-h-[min(60vh,34rem)] overflow-y-auto p-3"
                    id="command-search-results"
                    role="listbox"
                >
                    {query.trim().length < 2 ? (
                        <>
                            <p className="px-3 py-2 text-xs font-semibold uppercase tracking-wide text-[var(--text-secondary)]">
                                Pintasan navigasi
                            </p>
                            <div className="grid gap-1">
                                {items.map(({ item: shortcut }, index) => {
                                    const Icon = shortcut.Icon;

                                    return (
                                        <Link
                                            aria-selected={activeIndex === index}
                                            className={`flex items-center gap-3 rounded-2xl px-3 py-3 ${
                                                activeIndex === index
                                                    ? 'bg-[var(--bg-subtle)]'
                                                    : 'hover:bg-[var(--bg-subtle)]'
                                            }`}
                                            href={route(shortcut.routeName)}
                                            key={shortcut.routeName}
                                            onClick={() => setIsOpen(false)}
                                            role="option"
                                        >
                                            <span className="grid h-10 w-10 place-items-center rounded-xl bg-[var(--color-primary-soft)] text-[var(--color-primary)]">
                                                <Icon
                                                    aria-hidden="true"
                                                    size={19}
                                                />
                                            </span>
                                            <span className="min-w-0">
                                                <span className="block text-sm font-semibold">
                                                    {shortcut.label}
                                                </span>
                                                <span className="block truncate text-xs text-[var(--text-secondary)]">
                                                    {shortcut.description}
                                                </span>
                                            </span>
                                            <span className="ml-auto hidden rounded-md border border-[var(--border-color)] px-2 py-1 text-[10px] text-[var(--text-secondary)] sm:inline">
                                                Buka
                                            </span>
                                        </Link>
                                    );
                                })}
                            </div>
                        </>
                    ) : (
                        <>
                            <p className="px-3 py-2 text-xs font-semibold uppercase tracking-wide text-[var(--text-secondary)]">
                                Hasil publikasi
                            </p>
                            {isLoading && (
                                <p className="px-3 py-5 text-center text-sm text-[var(--text-secondary)]">
                                    Mencari publikasi...
                                </p>
                            )}
                            {searchError && (
                                <p
                                    className="px-3 py-5 text-center text-sm text-rose-600"
                                    role="alert"
                                >
                                    {searchError}
                                </p>
                            )}
                            {!isLoading &&
                                !searchError &&
                                results.length === 0 && (
                                    <p className="px-3 py-5 text-center text-sm text-[var(--text-secondary)]">
                                        Publikasi tidak ditemukan.
                                    </p>
                                )}
                            <div className="grid gap-1">
                                {items.map((entry, index) => (
                                    <button
                                        aria-selected={activeIndex === index}
                                        className={`flex w-full items-center gap-3 rounded-2xl px-3 py-3 text-left ${
                                            activeIndex === index
                                                ? 'bg-[var(--bg-subtle)]'
                                                : 'hover:bg-[var(--bg-subtle)]'
                                        }`}
                                        key={`${entry.type}-${entry.item.id || entry.item.query}`}
                                        onClick={() => activateItem(entry)}
                                        role="option"
                                        type="button"
                                    >
                                        {entry.type === 'publication' ? (
                                            <>
                                                <span className="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-[var(--color-primary-soft)] text-[var(--color-primary)]">
                                                    <BookOpen
                                                        aria-hidden="true"
                                                        size={18}
                                                    />
                                                </span>
                                                <span className="min-w-0 flex-1">
                                                    <span className="block truncate text-sm font-semibold">
                                                        {entry.item.judul}
                                                    </span>
                                                    <span className="mt-1 block truncate text-xs text-[var(--text-secondary)]">
                                                        {entry.item.authors
                                                            .map((author) => author.name)
                                                            .join(', ')}{' '}
                                                        · {entry.item.tahun_terbit}{' '}
                                                        · {entry.item.bidang_ilmu}
                                                    </span>
                                                </span>
                                            </>
                                        ) : (
                                            <>
                                                <span className="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-[var(--bg-subtle)] text-[var(--text-secondary)]">
                                                    <ArrowRight
                                                        aria-hidden="true"
                                                        size={18}
                                                    />
                                                </span>
                                                <span className="min-w-0 flex-1 text-sm font-semibold">
                                                    Lihat semua hasil untuk
                                                    <span className="text-[var(--color-primary)]">
                                                        {' '}
                                                        “{entry.item.query}”
                                                    </span>{' '}
                                                    di Katalog
                                                </span>
                                            </>
                                        )}
                                    </button>
                                ))}
                            </div>
                        </>
                    )}
                </div>
                <div className="flex justify-end border-t border-[var(--border-color)] px-5 py-3 text-xs text-[var(--text-secondary)]">
                    Gunakan tombol panah untuk memilih · Esc untuk menutup
                </div>
            </section>
        </div>
    );
}
