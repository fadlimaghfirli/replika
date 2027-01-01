import { Link } from '@inertiajs/react';
import { Bell, BookOpen, Menu, Search, X } from 'lucide-react';
import { useEffect, useState } from 'react';

type AcademicTopbarProps = {
    dashboardHref: string;
    onMenuClick: () => void;
};

const publicNavigation = [
    { label: 'Beranda', href: '/' },
    { label: 'Tentang', href: '/#tentang' },
    { label: 'Panduan', href: '/#panduan' },
];

export default function AcademicTopbar({
    dashboardHref,
    onMenuClick,
}: AcademicTopbarProps) {
    const [now, setNow] = useState(() => new Date());
    const [mobileSearchOpen, setMobileSearchOpen] = useState(false);

    useEffect(() => {
        const interval = window.setInterval(() => setNow(new Date()), 60_000);

        return () => window.clearInterval(interval);
    }, []);

    const dateLabel = new Intl.DateTimeFormat('id-ID', {
        weekday: 'long',
        day: '2-digit',
        month: 'long',
        year: 'numeric',
    }).format(now);

    const timeLabel = new Intl.DateTimeFormat('id-ID', {
        hour: '2-digit',
        minute: '2-digit',
        hour12: false,
    }).format(now);

    return (
        <header className="sticky top-0 z-30 w-full bg-[#F7F8FA]">
            <div className="flex h-[76px] w-full items-center gap-3 px-4 sm:h-[80px] sm:px-6 lg:gap-6 lg:px-8 xl:px-10">
                <Link
                    href={dashboardHref}
                    className="flex shrink-0 items-center gap-2 text-replika-accent-4"
                >
                    <BookOpen size={27} strokeWidth={2.8} />
                    <span className="text-lg font-black tracking-wide">
                        REPLIKA
                    </span>
                </Link>

                <nav
                    aria-label="Navigasi utama"
                    className="hidden shrink-0 items-center gap-6 lg:flex xl:gap-7"
                >
                    {publicNavigation.map((item) => (
                        <Link
                            key={item.label}
                            href={item.href}
                            className="text-sm font-semibold text-replika-accent-4 transition-colors hover:text-replika-accent-5"
                        >
                            {item.label}
                        </Link>
                    ))}
                </nav>

                <div className="hidden min-w-0 flex-1 justify-center px-2 md:flex">
                    <div className="flex w-full max-w-[440px] items-center gap-3 rounded-full border border-replika-surface-alt bg-white px-4 py-3">
                        <Search
                            size={19}
                            className="shrink-0 text-replika-accent"
                        />
                        <input
                            type="search"
                            disabled
                            aria-label="Pencarian publikasi"
                            placeholder="Cari publikasi ilmiah ..."
                            className="min-w-0 flex-1 bg-transparent text-sm outline-none placeholder:text-replika-accent disabled:cursor-not-allowed"
                        />
                        <span className="hidden rounded bg-replika-background-3 px-2 py-1 text-xs text-replika-accent-4 xl:block">
                            Ctrl + K
                        </span>
                    </div>
                </div>

                <div className="ml-auto flex shrink-0 items-center gap-1.5 sm:gap-4">
                    <button
                        type="button"
                        onClick={() => setMobileSearchOpen((isOpen) => !isOpen)}
                        aria-label={
                            mobileSearchOpen
                                ? 'Tutup pencarian'
                                : 'Buka pencarian'
                        }
                        aria-expanded={mobileSearchOpen}
                        aria-controls="academic-mobile-search"
                        className="flex size-10 items-center justify-center rounded-full text-replika-accent-4 transition-colors hover:bg-white md:hidden"
                    >
                        {mobileSearchOpen ? (
                            <X size={21} />
                        ) : (
                            <Search size={21} />
                        )}
                    </button>

                    <div className="hidden text-right sm:block">
                        <p className="text-xs font-semibold text-replika-accent-4 capitalize">
                            {dateLabel}
                        </p>
                        <p className="text-sm font-bold text-replika-accent-4 tabular-nums">
                            {timeLabel}
                        </p>
                    </div>

                    <button
                        type="button"
                        disabled
                        aria-label="Notifikasi belum tersedia"
                        title="Notifikasi belum tersedia"
                        className="relative flex size-10 items-center justify-center rounded-full text-replika-accent-4 opacity-80 transition-colors hover:bg-white sm:size-11"
                    >
                        <Bell size={21} />
                        <span className="absolute top-2 right-2 size-1.5 rounded-full bg-replika-accent-5" />
                    </button>

                    <button
                        type="button"
                        onClick={onMenuClick}
                        aria-label="Buka navigasi"
                        className="flex size-10 items-center justify-center rounded-full text-replika-accent-4 transition-colors hover:bg-white lg:hidden"
                    >
                        <Menu size={23} />
                    </button>
                </div>
            </div>

            <div
                id="academic-mobile-search"
                className={`${mobileSearchOpen ? 'block' : 'hidden'} px-4 pb-4 sm:px-6 md:hidden`}
            >
                <div className="flex w-full items-center gap-3 rounded-2xl border border-replika-surface-alt bg-white px-4 py-3 shadow-replika-1">
                    <Search
                        size={19}
                        className="shrink-0 text-replika-accent"
                    />
                    <input
                        type="search"
                        disabled
                        aria-label="Pencarian publikasi"
                        placeholder="Cari publikasi ilmiah ..."
                        className="min-w-0 flex-1 bg-transparent text-sm outline-none placeholder:text-replika-accent disabled:cursor-not-allowed"
                    />
                </div>
            </div>
        </header>
    );
}
