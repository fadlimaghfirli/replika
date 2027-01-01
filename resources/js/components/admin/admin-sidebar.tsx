import { Link, router, usePage } from '@inertiajs/react';
import {
    BookOpen,
    ChevronLeft,
    ChevronRight,
    Database,
    FileText,
    LayoutDashboard,
    Lightbulb,
    LogOut,
    Users,
    X,
    type LucideIcon,
} from 'lucide-react';

type SharedProps = {
    auth?: {
        user?: {
            name?: string | null;
            email?: string | null;
        } | null;
    };
};

type AdminSidebarProps = {
    collapsed: boolean;
    mobileOpen: boolean;
    onToggleCollapse: () => void;
    onCloseMobile: () => void;
    onNavigate: () => void;
};

type NavigationItem = {
    label: string;
    icon: LucideIcon;
    href?: string;
    activePrefix?: string;
};

const navigationItems: NavigationItem[] = [
    {
        label: 'Dashboard',
        icon: LayoutDashboard,
        href: '/admin/dashboard',
    },
    {
        label: 'Artikel',
        icon: FileText,
        href: '/admin/artikel/daftar',
        activePrefix: '/admin/artikel',
    },
    {
        label: 'Buku',
        icon: BookOpen,
        href: '/admin/buku/daftar',
        activePrefix: '/admin/buku',
    },
    {
        label: 'HKI',
        icon: Lightbulb,
        href: '/admin/hki/daftar',
        activePrefix: '/admin/hki',
    },
    {
        label: 'Pengguna',
        icon: Users,
        href: '/admin/pengguna',
    },
    {
        label: 'Data Master',
        icon: Database,
        href: '/admin/data-master',
    },
];

const publicNavigation = [
    { label: 'Beranda', href: '/' },
    { label: 'Tentang', href: '/#tentang' },
    { label: 'Panduan', href: '/#panduan' },
];

function getTileCornerClasses(
    index: number,
    total: number,
    collapsed: boolean,
): string {
    const classes: string[] = [];

    if (index === 0) classes.push('rounded-tl-replika-20');
    if (index === 1) classes.push('rounded-tr-replika-20');
    if (index === total - 2) classes.push('rounded-bl-replika-20');
    if (index === total - 1) classes.push('rounded-br-replika-20');

    if (collapsed) {
        if (index === 0) classes.push('lg:rounded-tr-replika-20');
        if (index === 1) classes.push('lg:rounded-tr-none');
        if (index === total - 2) classes.push('lg:rounded-bl-none');
        if (index === total - 1) classes.push('lg:rounded-bl-replika-20');
    }

    return classes.join(' ');
}

export default function AdminSidebar({
    collapsed,
    mobileOpen,
    onToggleCollapse,
    onCloseMobile,
    onNavigate,
}: AdminSidebarProps) {
    const page = usePage();
    const auth = page.props as SharedProps;
    const currentPath = page.url.split('?')[0];

    const name = auth.auth?.user?.name || 'Administrator';
    const email = auth.auth?.user?.email || '';

    const initials = name
        .split(/\s+/)
        .filter(Boolean)
        .slice(0, 2)
        .map((part) => part.charAt(0))
        .join('')
        .toUpperCase();

    return (
        <aside
            className={`${
                mobileOpen
                    ? 'fixed inset-y-0 left-0 z-50 flex w-[min(86vw,320px)] flex-col overflow-x-hidden overflow-y-auto px-4 py-5 shadow-replika-2'
                    : 'hidden'
            } min-w-0 overscroll-contain bg-[#F7F8FA] lg:fixed lg:top-[80px] lg:bottom-0 lg:left-3 lg:z-20 lg:flex lg:w-[var(--admin-sidebar-width)] lg:flex-col lg:overflow-x-hidden lg:overflow-y-auto lg:px-3 lg:py-4 lg:shadow-none`}
        >
            <div className="relative flex flex-1 flex-col">
                <div className="mb-3 flex items-center justify-between lg:hidden">
                    <span className="text-sm font-bold text-replika-accent-4">
                        Menu administrator
                    </span>
                    <button
                        type="button"
                        onClick={onCloseMobile}
                        aria-label="Tutup navigasi"
                        className="rounded-full p-2 text-replika-accent-4 transition-colors hover:bg-white"
                    >
                        <X size={20} />
                    </button>
                </div>

                <button
                    type="button"
                    onClick={onToggleCollapse}
                    aria-label={
                        collapsed ? 'Perluas sidebar' : 'Ringkas sidebar'
                    }
                    aria-expanded={!collapsed}
                    className="absolute -top-1 right-1 z-20 hidden size-9 items-center justify-center rounded-full border border-replika-surface-alt bg-white text-replika-accent-4 shadow-replika-1 transition-colors hover:text-replika-accent-5 lg:flex"
                >
                    {collapsed ? (
                        <ChevronRight size={18} />
                    ) : (
                        <ChevronLeft size={18} />
                    )}
                </button>

                <div className="flex flex-col items-center px-1 py-5 text-center lg:py-5">
                    <div
                        className={`flex size-24 items-center justify-center rounded-full bg-replika-accent-5 text-2xl font-black text-white transition-all duration-200 ${
                            collapsed ? 'lg:size-14 lg:text-base' : ''
                        }`}
                    >
                        {initials}
                    </div>

                    <div className={collapsed ? 'lg:hidden' : ''}>
                        <h2 className="mt-4 text-sm font-bold text-replika-accent-4">
                            Halo, {name}
                        </h2>
                        <p className="mt-2 max-w-full truncate text-xs text-replika-accent">
                            {email}
                        </p>
                    </div>
                </div>

                <nav aria-label="Navigasi administrator" className="mt-1">
                    <div
                        className={`mx-auto grid w-full max-w-[224px] grid-cols-2 gap-0 overflow-visible rounded-replika-20 border border-replika-surface-alt bg-[#F7F8FA] ${
                            collapsed ? 'lg:max-w-[64px] lg:grid-cols-1' : ''
                        }`}
                    >
                        {navigationItems.map((item, index) => {
                            const Icon = item.icon;
                            const activePath = item.activePrefix ?? item.href;
                            const isActive = activePath
                                ? currentPath === activePath ||
                                  currentPath.startsWith(`${activePath}/`)
                                : false;

                            const cornerClasses = isActive
                                ? 'rounded-replika-14'
                                : getTileCornerClasses(
                                      index,
                                      navigationItems.length,
                                      collapsed,
                                  );

                            const tileClassName = `group relative flex aspect-square min-h-0 min-w-0 flex-col items-center justify-center gap-2 border-b border-r border-replika-surface-alt bg-[#F7F8FA] p-2 text-replika-accent transition-all duration-200 focus-visible:z-20 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-replika-accent-5 ${cornerClasses} ${
                                isActive
                                    ? 'z-10 scale-[1.035] bg-white text-replika-accent-5 shadow-replika-2'
                                    : 'hover:bg-white/80 hover:text-replika-accent-4'
                            } ${
                                collapsed ? 'lg:gap-0 lg:border-r-0 lg:p-1' : ''
                            }`;

                            const tileContent = (
                                <>
                                    <Icon
                                        size={collapsed ? 22 : 23}
                                        strokeWidth={2.4}
                                    />
                                    <span
                                        className={`text-center text-[13px] leading-tight font-bold ${
                                            collapsed ? 'lg:hidden' : ''
                                        }`}
                                    >
                                        {item.label}
                                    </span>
                                </>
                            );

                            if (item.href) {
                                return (
                                    <Link
                                        key={item.label}
                                        href={item.href}
                                        onClick={onNavigate}
                                        aria-current={
                                            isActive ? 'page' : undefined
                                        }
                                        aria-label={
                                            collapsed ? item.label : undefined
                                        }
                                        title={
                                            collapsed ? item.label : undefined
                                        }
                                        className={tileClassName}
                                    >
                                        {tileContent}
                                    </Link>
                                );
                            }

                            return (
                                <button
                                    key={item.label}
                                    type="button"
                                    aria-disabled="true"
                                    aria-label={item.label}
                                    title={collapsed ? item.label : undefined}
                                    className={`${tileClassName} cursor-not-allowed opacity-65`}
                                >
                                    {tileContent}
                                </button>
                            );
                        })}
                    </div>
                </nav>

                <nav
                    aria-label="Navigasi umum"
                    className="mt-4 border-t border-replika-surface-alt pt-3 lg:hidden"
                >
                    <p className="px-3 text-xs font-bold tracking-wide text-replika-accent">
                        Navigasi umum
                    </p>
                    <div className="mt-2 grid gap-1">
                        {publicNavigation.map((item) => (
                            <Link
                                key={item.label}
                                href={item.href}
                                onClick={onNavigate}
                                className="flex min-h-10 items-center rounded-xl px-3 text-sm font-semibold text-replika-accent-4 transition-colors hover:bg-white hover:text-replika-accent-5"
                            >
                                {item.label}
                            </Link>
                        ))}
                    </div>
                </nav>

                <div className="mt-4 border-t border-replika-surface-alt pt-3 pb-2">
                    <button
                        type="button"
                        onClick={() => {
                            onNavigate();
                            router.post('/logout');
                        }}
                        aria-label="Keluar dari akun"
                        title={collapsed ? 'Keluar' : undefined}
                        className={`group relative flex min-h-10 w-full items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-semibold text-rose-600 transition-colors hover:bg-white focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-rose-500 ${
                            collapsed ? 'lg:justify-center lg:px-2' : ''
                        }`}
                    >
                        <LogOut size={19} strokeWidth={2.2} />
                        <span className={collapsed ? 'lg:hidden' : ''}>
                            Keluar
                        </span>
                    </button>
                </div>
            </div>
        </aside>
    );
}
