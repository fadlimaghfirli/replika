import {
    BookOpen,
    Menu,
    Search,
    X,
} from 'lucide-react';
import { Link, usePage } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import CommandSearchModal from '@/Components/CommandSearchModal';
import FlashToast from '@/Components/FlashToast';
import ThemeCustomizer from '@/Components/ThemeCustomizer';

const navigation = [
    { label: 'Beranda', routeName: 'home' },
    { label: 'Katalog', routeName: 'katalog.index' },
    { label: 'Tentang', routeName: 'public.tentang' },
    { label: 'Panduan', routeName: 'public.panduan' },
];

function openCommandSearch() {
    window.dispatchEvent(new Event('replika:open-command-search'));
}

function PublicNavigation({ onNavigate, vertical = false }) {
    return navigation.map(({ label, routeName }) => {
        const active =
            route().current(routeName) ||
            (routeName === 'katalog.index' &&
                route().current('katalog.show'));

        return (
            <Link
                aria-current={active ? 'page' : undefined}
                className={`rounded-xl px-3 py-2 text-sm font-medium transition ${
                    active
                        ? 'bg-[var(--color-primary-soft)] text-[var(--color-primary)]'
                        : 'text-[var(--text-secondary)] hover:bg-[var(--bg-subtle)] hover:text-[var(--text-primary)]'
                } ${vertical ? 'block w-full' : ''}`}
                href={route(routeName)}
                key={routeName}
                onClick={onNavigate}
            >
                {label}
            </Link>
        );
    });
}

function SearchTrigger({ className = '' }) {
    return (
        <button
            className={`theme-card flex min-w-0 items-center gap-3 rounded-full border px-4 py-2.5 text-left shadow-sm transition hover:border-[var(--color-primary)] ${className}`}
            onClick={openCommandSearch}
            type="button"
        >
            <Search
                aria-hidden="true"
                className="shrink-0 text-[var(--text-secondary)]"
                size={18}
            />
            <span className="flex-1 truncate text-sm text-[var(--text-secondary)]">
                Cari publikasi ilmiah...
            </span>
            <span className="hidden shrink-0 rounded-md border border-[var(--border-color)] px-2 py-1 text-[10px] text-[var(--text-secondary)] sm:inline">
                Ctrl + K
            </span>
        </button>
    );
}

function AccountActions({ user, onNavigate }) {
    return user ? (
        <Link
            className="inline-flex items-center justify-center rounded-full bg-[var(--color-primary)] px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-[var(--color-primary-hover)] active:scale-[0.98]"
            href={route('dashboard')}
            onClick={onNavigate}
        >
            Dashboard
        </Link>
    ) : (
        <div className="flex items-center gap-2">
            <Link
                className="rounded-full px-3 py-2 text-sm font-semibold text-[var(--text-secondary)] transition hover:bg-[var(--bg-subtle)] hover:text-[var(--text-primary)]"
                href={route('login')}
                onClick={onNavigate}
            >
                Masuk
            </Link>
            <Link
                className="inline-flex items-center justify-center rounded-full bg-[var(--color-primary)] px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-[var(--color-primary-hover)] active:scale-[0.98]"
                href={route('register')}
                onClick={onNavigate}
            >
                Daftar
            </Link>
        </div>
    );
}

export default function PublicLayout({ children }) {
    const { auth } = usePage().props;
    const user = auth?.user;
    const [isMobileMenuOpen, setIsMobileMenuOpen] = useState(false);

    useEffect(() => {
        if (!isMobileMenuOpen) {
            return undefined;
        }

        const closeOnEscape = (event) => {
            if (event.key === 'Escape') {
                setIsMobileMenuOpen(false);
            }
        };

        window.addEventListener('keydown', closeOnEscape);

        return () => window.removeEventListener('keydown', closeOnEscape);
    }, [isMobileMenuOpen]);

    const closeMobileMenu = () => setIsMobileMenuOpen(false);

    return (
        <div className="theme-canvas min-h-screen bg-[var(--bg-canvas)] text-[var(--text-primary)]">
            <header className="sticky top-0 z-40 border-b border-[var(--border-color)] bg-[var(--bg-canvas)]/95 backdrop-blur-xl">
                <div className="mx-auto flex h-16 max-w-7xl items-center gap-3 px-4 sm:px-6 lg:h-[72px] lg:px-8">
                    <Link
                        className="flex shrink-0 items-center gap-2 text-lg font-bold tracking-tight"
                        href={route('home')}
                    >
                        <BookOpen
                            aria-hidden="true"
                            className="text-[var(--color-primary)]"
                            size={25}
                        />
                        <span>REPLIKA</span>
                    </Link>

                    <nav
                        aria-label="Navigasi utama"
                        className="hidden items-center gap-1 xl:flex"
                    >
                        <PublicNavigation />
                    </nav>

                    <SearchTrigger className="ml-auto hidden max-w-md flex-1 lg:flex xl:ml-0" />

                    <div className="ml-auto flex shrink-0 items-center gap-2 lg:ml-0">
                        <ThemeCustomizer />
                        <div className="hidden sm:block">
                            <AccountActions user={user} />
                        </div>
                        <button
                            aria-expanded={isMobileMenuOpen}
                            aria-label={
                                isMobileMenuOpen
                                    ? 'Tutup menu navigasi'
                                    : 'Buka menu navigasi'
                            }
                            className="theme-card grid h-10 w-10 place-items-center rounded-full border xl:hidden"
                            onClick={() => setIsMobileMenuOpen((open) => !open)}
                            type="button"
                        >
                            {isMobileMenuOpen ? (
                                <X aria-hidden="true" size={19} />
                            ) : (
                                <Menu aria-hidden="true" size={19} />
                            )}
                        </button>
                    </div>
                </div>

                <div className="mx-auto flex max-w-7xl gap-2 px-4 pb-3 sm:px-6 lg:hidden">
                    <SearchTrigger className="w-full" />
                </div>

                {isMobileMenuOpen && (
                    <>
                        <button
                            aria-label="Tutup menu navigasi"
                            className="fixed inset-0 z-40 cursor-default bg-slate-950/30 xl:hidden"
                            onClick={closeMobileMenu}
                            type="button"
                        />
                        <nav
                            aria-label="Menu seluler"
                            className="theme-sheet fixed inset-x-3 top-20 z-50 grid gap-2 rounded-3xl border p-4 shadow-xl xl:hidden"
                        >
                            <PublicNavigation
                                onNavigate={closeMobileMenu}
                                vertical
                            />
                            <div className="border-t border-[var(--border-color)] pt-3">
                                <AccountActions
                                    onNavigate={closeMobileMenu}
                                    user={user}
                                />
                            </div>
                        </nav>
                    </>
                )}
            </header>

            <main className="mx-auto min-h-[55vh] w-full max-w-7xl px-4 py-8 sm:px-6 sm:py-10 lg:px-8 lg:py-12">
                {children}
            </main>

            <footer className="border-t border-[var(--border-color)] bg-[var(--bg-surface)]">
                <div className="mx-auto grid max-w-7xl gap-8 px-4 py-10 sm:px-6 md:grid-cols-[1.4fr_1fr] lg:px-8">
                    <div>
                        <Link
                            className="inline-flex items-center gap-2 text-base font-bold tracking-tight"
                            href={route('home')}
                        >
                            <BookOpen
                                aria-hidden="true"
                                className="text-[var(--color-primary)]"
                                size={21}
                            />
                            REPLIKA
                        </Link>
                        <p className="mt-3 max-w-xl text-sm leading-6 text-[var(--text-secondary)]">
                            Repositori Publikasi Ilmiah Mahasiswa Program Studi
                            Pendidikan Informatika.
                        </p>
                    </div>
                    <div>
                        <h2 className="text-sm font-semibold">Tautan cepat</h2>
                        <nav
                            aria-label="Tautan footer"
                            className="mt-3 flex flex-wrap gap-x-5 gap-y-2"
                        >
                            {navigation.map(({ label, routeName }) => (
                                <Link
                                    className="text-sm text-[var(--text-secondary)] transition hover:text-[var(--color-primary)]"
                                    href={route(routeName)}
                                    key={routeName}
                                >
                                    {label}
                                </Link>
                            ))}
                        </nav>
                    </div>
                    <p className="border-t border-[var(--border-color)] pt-5 text-xs text-[var(--text-secondary)] md:col-span-2">
                        © {new Date().getFullYear()} REPLIKA · Pendidikan
                        Informatika
                    </p>
                </div>
            </footer>

            <CommandSearchModal />
            <FlashToast />
        </div>
    );
}
