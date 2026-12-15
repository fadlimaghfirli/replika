import { BookOpen, LayoutDashboard, Search, UserRound, X } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import { Link } from '@inertiajs/react';

const shortcuts = [
    {
        label: 'Dashboard',
        description: 'Ringkasan aktivitas REPLIKA',
        href: '/dashboard',
        Icon: LayoutDashboard,
    },
    {
        label: 'Beranda',
        description: 'Halaman utama repositori',
        href: '/',
        Icon: BookOpen,
    },
    {
        label: 'Profil saya',
        description: 'Kelola informasi akun',
        href: '/profile',
        Icon: UserRound,
    },
];

export default function CommandSearchModal() {
    const [isOpen, setIsOpen] = useState(false);
    const [query, setQuery] = useState('');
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
        }
    }, [isOpen]);

    if (!isOpen) {
        return null;
    }

    const filteredShortcuts = shortcuts.filter((shortcut) =>
        shortcut.label.toLowerCase().includes(query.trim().toLowerCase()),
    );

    return (
        <div
            className="fixed inset-0 z-[60] flex items-start justify-center bg-slate-950/40 px-4 pt-[12vh] backdrop-blur-sm"
            onClick={() => setIsOpen(false)}
        >
            <section
                aria-label="Pencarian cepat"
                aria-modal="true"
                className="theme-sheet w-full max-w-xl overflow-hidden rounded-3xl border shadow-2xl"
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
                        className="min-w-0 flex-1 border-0 bg-transparent py-5 text-sm outline-none focus:ring-0"
                        onChange={(event) => setQuery(event.target.value)}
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
                <div className="p-3">
                    <p className="px-3 py-2 text-xs font-semibold uppercase tracking-wide text-[var(--text-secondary)]">
                        Pintasan navigasi
                    </p>
                    <div className="grid gap-1">
                        {filteredShortcuts.length ? (
                            filteredShortcuts.map(({ label, description, href, Icon }) => (
                                <Link
                                    key={label}
                                    className="flex items-center gap-3 rounded-2xl px-3 py-3 hover:bg-[var(--bg-subtle)]"
                                    href={href}
                                    onClick={() => setIsOpen(false)}
                                >
                                    <span className="grid h-10 w-10 place-items-center rounded-xl bg-[var(--color-primary-soft)] text-[var(--color-primary)]">
                                        <Icon aria-hidden="true" size={19} />
                                    </span>
                                    <span className="min-w-0">
                                        <span className="block text-sm font-semibold">
                                            {label}
                                        </span>
                                        <span className="block truncate text-xs text-[var(--text-secondary)]">
                                            {description}
                                        </span>
                                    </span>
                                    <span className="ml-auto hidden rounded-md border border-[var(--border-color)] px-2 py-1 text-[10px] text-[var(--text-secondary)] sm:inline">
                                        Buka
                                    </span>
                                </Link>
                            ))
                        ) : (
                            <p className="px-3 py-6 text-center text-sm text-[var(--text-secondary)]">
                                Belum ada hasil pencarian. Pencarian publikasi
                                akan tersedia pada fase berikutnya.
                            </p>
                        )}
                    </div>
                </div>
                <div className="flex justify-end border-t border-[var(--border-color)] px-5 py-3 text-xs text-[var(--text-secondary)]">
                    Tekan Esc untuk menutup
                </div>
            </section>
        </div>
    );
}
