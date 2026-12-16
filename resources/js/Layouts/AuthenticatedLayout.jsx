import {
    BookOpen,
    LogOut,
    MoreHorizontal,
    PanelLeft,
    Search,
    Bell,
} from 'lucide-react';
import { Link, usePage } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import CommandSearchModal from '@/Components/CommandSearchModal';
import FlashToast from '@/Components/FlashToast';
import ThemeCustomizer from '@/Components/ThemeCustomizer';

const menuByRole = {
    admin: [
        { label: 'Dashboard', routeName: 'dashboard', icon: 'dashboard' },
        { label: 'Publikasi', routeName: 'admin.publikasi.index', icon: 'publication' },
        {
            label: 'Validasi',
            routeName: 'admin.validasi.index',
            icon: 'validation',
            badgeKey: 'pending_validations_count',
        },
        { label: 'Pengguna', routeName: 'admin.users.index', icon: 'users' },
        { label: 'Data Master', routeName: 'admin.data-master.index', icon: 'master' },
        { label: 'Pengaturan', routeName: 'profile.edit', icon: 'settings' },
    ],
    mahasiswa: [
        {
            label: 'Dashboard',
            routeName: 'dashboard',
            icon: 'dashboard',
        },
        {
            label: 'Publikasi Saya',
            routeName: 'mahasiswa.publikasi.index',
            icon: 'publication',
        },
        { label: 'Unggah', routeName: 'mahasiswa.publikasi.create', icon: 'upload' },
        {
            label: 'Klaim',
            routeName: 'klaim.index',
            icon: 'claim',
            badgeKey: 'pending_claims_count',
        },
        { label: 'Katalog', routeName: 'katalog.index', icon: 'catalog' },
        { label: 'Profil', routeName: 'profile.edit', icon: 'profile' },
    ],
    dosen: [
        { label: 'Dashboard', routeName: 'dashboard', icon: 'dashboard' },
        { label: 'Publikasi', routeName: 'dosen.publikasi.index', icon: 'publication' },
        {
            label: 'Klaim',
            routeName: 'klaim.index',
            icon: 'claim',
            badgeKey: 'pending_claims_count',
        },
        { label: 'Katalog', routeName: 'katalog.index', icon: 'catalog' },
        { label: 'Profil', routeName: 'profile.edit', icon: 'profile' },
    ],
};

function SolidMenuIcon({ name }) {
    const shapes = {
        dashboard: (
            <>
                <rect height="8" rx="1.5" width="8" x="3" y="3" />
                <rect height="5" rx="1.5" width="8" x="13" y="3" />
                <rect height="5" rx="1.5" width="8" x="3" y="13" />
                <rect height="8" rx="1.5" width="8" x="13" y="10" />
            </>
        ),
        publication: (
            <>
                <path d="M6 2.75h8.2L20 8.55v12.7a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2v-16.5a2 2 0 0 1 2-2Z" />
                <path d="M14 3v6h6M8 13h8M8 17h8" fill="none" stroke="white" strokeLinecap="round" strokeLinejoin="round" strokeWidth="1.7" />
            </>
        ),
        validation: (
            <>
                <path d="M12 2.4 14.8 4l3.2-.1 1.4 2.9 2.7 1.7-.7 3.1.7 3.1-2.7 1.7-1.4 2.9-3.2-.1L12 21l-2.8-1.7-3.2.1-1.4-2.9-2.7-1.7.7-3.1-.7-3.1 2.7-1.7L6 4l3.2.1L12 2.4Z" />
                <path d="m8.3 12.2 2.2 2.2 5.2-5.2" fill="none" stroke="white" strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" />
            </>
        ),
        users: (
            <>
                <path d="M9 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8Zm0 2c-4.4 0-7 2.2-7 4.7V21h14v-2.3C16 16.2 13.4 14 9 14Zm9-3a3 3 0 1 0-2.2-5 5.8 5.8 0 0 1 0 6c.6-.6 1.3-1 2.2-1Zm0 3c-.7 0-1.3.1-1.9.2 1.3.8 2 1.9 2 3.3V21h4v-2c0-2.2-1.5-4-4.1-4Z" />
            </>
        ),
        master: (
            <>
                <path d="M3 4.5A2.5 2.5 0 0 1 5.5 2h13A2.5 2.5 0 0 1 21 4.5v3A2.5 2.5 0 0 1 18.5 10h-13A2.5 2.5 0 0 1 3 7.5v-3Zm0 8A2.5 2.5 0 0 1 5.5 10h13a2.5 2.5 0 0 1 2.5 2.5v3a2.5 2.5 0 0 1-2.5 2.5h-13A2.5 2.5 0 0 1 3 15.5v-3Zm2.5 6.5h13a2.5 2.5 0 0 1 0 5h-13a2.5 2.5 0 0 1 0-5Z" />
            </>
        ),
        settings: (
            <>
                <path d="m19.4 13.5 1.2.9a1 1 0 0 1 .2 1.4l-1.2 2.1a1 1 0 0 1-1.3.4l-1.4-.6a7.9 7.9 0 0 1-1.5.9l-.2 1.5a1 1 0 0 1-1 .9h-2.4a1 1 0 0 1-1-.9l-.2-1.5a7.9 7.9 0 0 1-1.5-.9l-1.4.6a1 1 0 0 1-1.3-.4l-1.2-2.1a1 1 0 0 1 .2-1.4l1.2-.9a7 7 0 0 1 0-1.8l-1.2-.9a1 1 0 0 1-.2-1.4l1.2-2.1a1 1 0 0 1 1.3-.4l1.4.6a7.9 7.9 0 0 1 1.5-.9l.2-1.5a1 1 0 0 1 1-.9h2.4a1 1 0 0 1 1 .9l.2 1.5a7.9 7.9 0 0 1 1.5.9l1.4-.6a1 1 0 0 1 1.3.4l1.2 2.1a1 1 0 0 1-.2 1.4l-1.2.9a7 7 0 0 1 0 1.8ZM12 15.5a2.9 2.9 0 1 0 0-5.8 2.9 2.9 0 0 0 0 5.8Z" />
            </>
        ),
        upload: (
            <>
                <path d="M12 3 5.5 9.5l2.1 2.1 2.9-2.9V17h3V8.7l2.9 2.9 2.1-2.1L12 3Z" />
                <path d="M4 17h3v3h10v-3h3v4a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2v-4Z" />
            </>
        ),
        claim: (
            <>
                <path d="M12 2 14.8 4l3.4-.2 1.3 3.1 2.7 2-1 3.2 1 3.2-2.7 2-1.3 3.1-3.4-.2L12 22l-2.8-1.8-3.4.2-1.3-3.1-2.7-2 1-3.2-1-3.2 2.7-2 1.3-3.1 3.4.2L12 2Z" />
                <path d="m8.3 12.2 2.2 2.2 5.2-5.2" fill="none" stroke="white" strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" />
            </>
        ),
        catalog: (
            <>
                <path d="M3 4.5A2.5 2.5 0 0 1 5.5 2H11v18H5.5A2.5 2.5 0 0 0 3 22.5v-18Zm18 0A2.5 2.5 0 0 0 18.5 2H13v18h5.5a2.5 2.5 0 0 1 2.5 2.5v-18Z" />
            </>
        ),
        profile: (
            <>
                <path d="M12 12a4.5 4.5 0 1 0 0-9 4.5 4.5 0 0 0 0 9Zm0 2c-5 0-8 2.5-8 5.5V22h16v-2.5c0-3-3-5.5-8-5.5Z" />
            </>
        ),
    };

    return (
        <svg
            aria-hidden="true"
            className="h-6 w-6"
            fill="currentColor"
            viewBox="0 0 24 24"
        >
            {shapes[name]}
        </svg>
    );
}

function routeExists(routeName) {
    return typeof route === 'function' && route().has(routeName);
}

function initials(name = '') {
    return name
        .trim()
        .split(/\s+/)
        .slice(0, 2)
        .map((part) => part.charAt(0).toUpperCase())
        .join('');
}

function LiveDateTime() {
    const [now, setNow] = useState(() => new Date());

    useEffect(() => {
        const timer = window.setInterval(() => setNow(new Date()), 1000);

        return () => window.clearInterval(timer);
    }, []);

    return (
        <div className="hidden text-right sm:block">
            <p className="text-[11px] text-[var(--text-secondary)]">
                {new Intl.DateTimeFormat('id-ID', {
                    weekday: 'long',
                    day: 'numeric',
                    month: 'long',
                    year: 'numeric',
                }).format(now)}
            </p>
            <p className="text-xs font-bold tabular-nums">
                {new Intl.DateTimeFormat('id-ID', {
                    hour: '2-digit',
                    minute: '2-digit',
                    second: '2-digit',
                    hour12: true,
                }).format(now)}
            </p>
        </div>
    );
}

export default function AuthenticatedLayout({
    header,
    breadcrumb,
    rightSidebar = null,
    children,
}) {
    const { auth, notifications = {} } = usePage().props;
    const user = auth?.user || { name: 'Pengguna', email: '', role: 'mahasiswa' };
    const [isCollapsed, setIsCollapsed] = useState(() => {
        const savedPreference = window.localStorage.getItem(
            'replika_sidebar_collapsed',
        );

        return savedPreference === null
            ? window.innerWidth < 1024
            : savedPreference === 'true';
    });
    const [isMenuOpen, setIsMenuOpen] = useState(false);
    const [isNotificationsOpen, setIsNotificationsOpen] = useState(false);
    const menuItems = (menuByRole[user.role] || menuByRole.mahasiswa).filter(
        ({ routeName }) => routeExists(routeName),
    );
    const notificationItems = notifications.items || [];
    const notificationsUrl = user.role === 'admin'
        ? routeExists('admin.validasi.index')
            ? route('admin.validasi.index')
            : null
        : routeExists('klaim.index')
          ? route('klaim.index')
          : null;
    const photoUrl = user.foto
        ? user.foto.startsWith('http') || user.foto.startsWith('/')
            ? user.foto
            : `/storage/${user.foto}`
        : null;
    const hasPendingNotifications =
        notifications.pending_claims_count > 0 ||
        notifications.pending_validations_count > 0;

    const toggleSidebar = () => {
        setIsCollapsed((collapsed) => {
            const nextState = !collapsed;

            window.localStorage.setItem(
                'replika_sidebar_collapsed',
                String(nextState),
            );

            return nextState;
        });
    };

    const openSearch = () => {
        window.dispatchEvent(new Event('replika:open-command-search'));
    };

    return (
        <div className="theme-canvas flex h-screen w-screen flex-col overflow-hidden bg-[var(--bg-canvas)]">
            <header className="flex h-16 w-full shrink-0 items-center gap-3 px-4 lg:h-[72px] lg:gap-6 lg:px-7">
                <Link
                    className="flex shrink-0 items-center gap-2 text-lg font-bold tracking-tight"
                    href="/"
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
                    className="hidden shrink-0 items-center gap-4 xl:flex"
                >
                    {[
                        { label: 'Beranda', routeName: 'home' },
                        { label: 'Katalog', routeName: 'katalog.index' },
                        { label: 'Tentang', routeName: 'public.tentang' },
                        { label: 'Panduan', routeName: 'public.panduan' },
                    ]
                        .filter(({ routeName }) => routeExists(routeName))
                        .map(({ label, routeName }) => {
                            const active =
                                route().current(routeName) ||
                                (routeName === 'katalog.index' &&
                                    route().current('katalog.show'));

                            return (
                                <Link
                                    aria-current={active ? 'page' : undefined}
                                    className={`text-sm font-medium transition ${
                                        active
                                            ? 'text-[var(--color-primary)]'
                                            : 'text-[var(--text-secondary)] hover:text-[var(--text-primary)]'
                                    }`}
                                    href={route(routeName)}
                                    key={routeName}
                                >
                                    {label}
                                </Link>
                            );
                        })}
                </nav>

                <button
                    className="theme-card order-last flex min-w-0 flex-1 items-center gap-3 rounded-full border px-4 py-2.5 text-left shadow-sm hover:border-[var(--color-primary)] lg:order-none lg:mx-auto lg:max-w-xl"
                    onClick={openSearch}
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
                    <span className="hidden rounded-md border border-[var(--border-color)] px-2 py-1 text-[10px] text-[var(--text-secondary)] sm:inline">
                        Ctrl + K
                    </span>
                </button>

                <div className="ml-auto flex shrink-0 items-center gap-2 lg:gap-3">
                    <LiveDateTime />
                    <ThemeCustomizer />
                    <div className="relative">
                        <button
                            aria-expanded={isNotificationsOpen}
                            aria-label={
                                hasPendingNotifications
                                    ? 'Buka notifikasi yang perlu ditinjau'
                                    : 'Buka notifikasi'
                            }
                            className="theme-card relative grid h-10 w-10 place-items-center rounded-full border shadow-sm hover:text-[var(--color-primary)]"
                            onClick={() =>
                                setIsNotificationsOpen((isOpen) => !isOpen)
                            }
                            type="button"
                        >
                            <Bell aria-hidden="true" size={18} />
                            {hasPendingNotifications && (
                                <span className="absolute right-2 top-2 h-2.5 w-2.5 rounded-full border-2 border-[var(--bg-surface)] bg-rose-500" />
                            )}
                        </button>
                        {isNotificationsOpen && (
                            <div
                                aria-label="Notifikasi terbaru"
                                className="theme-sheet absolute right-0 top-full z-40 mt-3 grid w-[min(22rem,calc(100vw-2rem))] gap-1 rounded-2xl border p-3 shadow-xl"
                                role="region"
                            >
                                <div className="flex items-center justify-between gap-3 px-2 pb-2">
                                    <h2 className="text-sm font-bold">
                                        Notifikasi Terbaru
                                    </h2>
                                    <span className="text-xs text-[var(--text-secondary)]">
                                        {notificationItems.length} item
                                    </span>
                                </div>
                                {notificationItems.length ? (
                                    <ul className="grid gap-1">
                                        {notificationItems.map((item) => (
                                            <li key={`${item.url}-${item.id}`}>
                                                <Link
                                                    className="grid gap-1 rounded-xl px-3 py-2.5 transition hover:bg-[var(--bg-subtle)]"
                                                    href={item.url}
                                                    onClick={() =>
                                                        setIsNotificationsOpen(false)
                                                    }
                                                >
                                                    <span className="line-clamp-2 text-sm font-semibold">
                                                        {item.title}
                                                    </span>
                                                    <span className="text-xs text-[var(--text-secondary)]">
                                                        {item.description}
                                                    </span>
                                                </Link>
                                            </li>
                                        ))}
                                    </ul>
                                ) : (
                                    <p className="rounded-xl bg-[var(--bg-subtle)] px-3 py-4 text-center text-sm text-[var(--text-secondary)]">
                                        Tidak ada notifikasi baru.
                                    </p>
                                )}
                                {notificationsUrl && (
                                    <Link
                                        className="mt-1 rounded-xl px-3 py-2.5 text-center text-sm font-semibold text-[var(--color-primary)] transition hover:bg-[var(--bg-subtle)]"
                                        href={notificationsUrl}
                                        onClick={() =>
                                            setIsNotificationsOpen(false)
                                        }
                                    >
                                        Lihat Semua
                                    </Link>
                                )}
                            </div>
                        )}
                    </div>
                </div>
            </header>

            <div className="flex min-h-0 flex-1 overflow-hidden gap-5 px-4 pb-4 lg:px-6 lg:pb-6">
                <aside
                    className={`scrollbar-thin h-full shrink-0 overflow-y-auto px-4 py-1 transition-[width] duration-300 ${
                        isCollapsed ? 'w-20' : 'w-[268px]'
                    }`}
                >
                    <div className="flex items-center justify-between gap-2">
                        <button
                            aria-label={
                                isCollapsed
                                    ? 'Perluas menu samping'
                                    : 'Ciutkan menu samping'
                            }
                            className="theme-card flex h-10 w-10 items-center justify-center rounded-full border bg-[var(--bg-surface)] text-slate-400 shadow-sm hover:text-slate-600"
                            onClick={toggleSidebar}
                            type="button"
                        >
                            <PanelLeft aria-hidden="true" size={18} />
                        </button>
                        {!isCollapsed && (
                            <div className="relative">
                                <button
                                    aria-expanded={isMenuOpen}
                                    aria-label="Buka menu akun"
                                    className="theme-card flex h-10 w-10 items-center justify-center rounded-full border bg-[var(--bg-surface)] text-slate-400 shadow-sm hover:text-slate-600"
                                    onClick={() =>
                                        setIsMenuOpen((isOpen) => !isOpen)
                                    }
                                    type="button"
                                >
                                    <MoreHorizontal
                                        aria-hidden="true"
                                        size={20}
                                    />
                                </button>
                                {isMenuOpen && (
                                    <div className="theme-sheet absolute right-0 top-full z-30 mt-2 grid min-w-40 gap-1 rounded-2xl border p-2 shadow-lg">
                                        <Link
                                            className="rounded-xl px-3 py-2 text-sm hover:bg-[var(--bg-subtle)]"
                                            href={route('profile.edit')}
                                        >
                                            Profil
                                        </Link>
                                        <Link
                                            as="button"
                                            className="flex w-full items-center gap-2 rounded-xl px-3 py-2 text-left text-sm hover:bg-[var(--bg-subtle)]"
                                            href={route('logout')}
                                            method="post"
                                        >
                                            <LogOut
                                                aria-hidden="true"
                                                size={16}
                                            />
                                            Keluar
                                        </Link>
                                    </div>
                                )}
                            </div>
                        )}
                    </div>

                    <div
                        className={`flex flex-col items-center ${
                            isCollapsed ? 'mt-4' : ''
                        }`}
                    >
                        {photoUrl ? (
                            <img
                                alt={`Foto profil ${user.name}`}
                                className={`rounded-full object-cover shadow-sm ${
                                    isCollapsed
                                        ? 'h-10 w-10'
                                        : 'mx-auto mt-4 h-20 w-20'
                                }`}
                                src={photoUrl}
                            />
                        ) : (
                            <div
                                aria-label={`Avatar ${user.name}`}
                                className={`grid place-items-center rounded-full bg-[var(--color-primary-soft)] font-bold text-[var(--color-primary)] shadow-sm ${
                                    isCollapsed
                                        ? 'h-10 w-10 text-sm'
                                        : 'mx-auto mt-4 h-20 w-20 text-xl'
                                }`}
                                role="img"
                            >
                                {initials(user.name)}
                            </div>
                        )}
                        {!isCollapsed && (
                            <div className="mt-4 max-w-full text-center">
                                <p className="truncate text-sm font-semibold text-slate-600 dark:text-slate-200">
                                    Hello {user.name}
                                </p>
                                <p className="mt-1 max-w-56 truncate text-xs text-slate-400">
                                    {user.email}
                                </p>
                            </div>
                        )}
                    </div>

                    <nav
                        aria-label="Menu pengguna"
                        className={`mt-6 grid gap-0 overflow-visible rounded-2xl border border-[var(--border-color)] bg-transparent ${
                            isCollapsed
                                ? 'grid-cols-1 border-0'
                                : 'grid-cols-2'
                        }`}
                    >
                        {menuItems.map(({ label, routeName, icon, badgeKey }, index) => {
                            const href = route(routeName);
                            const active =
                                route().current(routeName) ||
                                (routeName === 'mahasiswa.publikasi.index' &&
                                    (route().current('mahasiswa.publikasi.show') ||
                                        route().current('mahasiswa.publikasi.edit'))) ||
                                (routeName === 'dosen.publikasi.index' &&
                                    route().current('dosen.publikasi.show')) ||
                                (routeName === 'admin.publikasi.index' &&
                                    route().current('admin.publikasi.edit')) ||
                                (routeName === 'admin.validasi.index' &&
                                    route().current('admin.validasi.show')) ||
                                (routeName === 'katalog.index' &&
                                    route().current('katalog.show'));
                            const badgeCount = Number(
                                badgeKey ? notifications[badgeKey] || 0 : 0,
                            );
                            const hasRightBorder =
                                !isCollapsed &&
                                index % 2 === 0 &&
                                index < menuItems.length - 1;
                            const hasBottomBorder =
                                !isCollapsed && index < menuItems.length - 1;

                            return (
                                <Link
                                    key={label}
                                    aria-current={active ? 'page' : undefined}
                                    className={`group relative flex flex-col items-center justify-center gap-2.5 text-center transition-all duration-200 ${
                                        hasRightBorder
                                            ? 'border-r border-[var(--border-color)]'
                                            : ''
                                    } ${
                                        hasBottomBorder
                                            ? 'border-b border-[var(--border-color)]'
                                            : ''
                                    } ${
                                        isCollapsed
                                            ? 'h-14 rounded-2xl'
                                            : 'h-[108px] px-1'
                                    } ${
                                        active
                                            ? 'relative z-20 scale-[1.12] rounded-2xl border-0 bg-[var(--bg-surface)] text-[var(--color-primary)] shadow-[0_14px_34px_-6px_rgba(15,23,42,0.12)]'
                                            : 'text-slate-400/80 hover:bg-white/40 hover:text-slate-600'
                                    }`}
                                    href={href}
                                    title={isCollapsed ? label : undefined}
                                >
                                    <SolidMenuIcon name={icon} />
                                    {!isCollapsed && (
                                        <span
                                            className={`${
                                                active
                                                    ? 'text-[13px] font-bold text-[var(--color-primary)]'
                                                    : 'text-xs font-medium'
                                            }`}
                                        >
                                            {label}
                                        </span>
                                    )}
                                    {isCollapsed && (
                                        <span className="pointer-events-none absolute left-full z-20 ml-2 whitespace-nowrap rounded-lg bg-slate-900 px-2 py-1 text-xs text-white opacity-0 shadow transition group-hover:opacity-100">
                                            {label}
                                        </span>
                                    )}
                                    {badgeCount > 0 && (
                                        <span
                                            aria-label={`${badgeCount} item menunggu`}
                                            className={`absolute right-2 top-2 grid min-h-5 min-w-5 place-items-center rounded-full bg-rose-500 px-1 text-[10px] font-bold text-white ${
                                                isCollapsed ? 'right-1 top-1' : ''
                                            }`}
                                        >
                                            {badgeCount > 99 ? '99+' : badgeCount}
                                        </span>
                                    )}
                                </Link>
                            );
                        })}
                    </nav>
                </aside>

                <div className="flex min-h-0 min-w-0 flex-1 overflow-hidden gap-5">
                    <main className="theme-sheet scrollbar-thin h-full min-w-0 flex-1 overflow-y-auto rounded-3xl border border-[var(--border-color)] p-5 shadow-sm sm:p-6 lg:p-8">
                        {breadcrumb && (
                            <div className="mb-6">
                                <span className="inline-flex items-center gap-2 rounded-xl bg-[var(--bg-subtle)] px-3.5 py-1.5 text-xs font-medium text-[var(--text-secondary)]">
                                    <span className="h-1.5 w-1.5 rounded-full bg-[var(--color-primary)]" />
                                    {breadcrumb}
                                </span>
                            </div>
                        )}
                        {header && <div className="mb-6">{header}</div>}
                        {children}
                    </main>

                    {rightSidebar && (
                        <aside className="scrollbar-thin hidden h-full w-72 shrink-0 overflow-y-auto py-1 xl:block">
                            <div className="grid gap-4">{rightSidebar}</div>
                        </aside>
                    )}
                </div>
            </div>

            <CommandSearchModal />
            <FlashToast />
        </div>
    );
}
