import { useState, type CSSProperties, type ReactNode } from 'react';
import { usePage } from '@inertiajs/react';
import AcademicSidebar from '@/components/academic/academic-sidebar';
import AcademicTopbar from '@/components/academic/academic-topbar';

type SharedProps = {
    auth?: {
        user?: {
            role?: 'mahasiswa' | 'dosen' | 'admin' | null;
        } | null;
    };
};

type AcademicLayoutProps = {
    children: ReactNode;
};

export default function AcademicLayout({ children }: AcademicLayoutProps) {
    const [sidebarCollapsed, setSidebarCollapsed] = useState(false);
    const [mobileSidebarOpen, setMobileSidebarOpen] = useState(false);
    const page = usePage();
    const shared = page.props as SharedProps;

    const dashboardHref =
        shared.auth?.user?.role === 'dosen'
            ? '/dosen/dashboard'
            : '/mahasiswa/dashboard';

    const layoutStyle = {
        '--academic-sidebar-width': sidebarCollapsed ? '88px' : '288px',
    } as CSSProperties;

    const closeMobileSidebar = () => setMobileSidebarOpen(false);

    return (
        <div className="min-h-screen w-full overflow-x-clip bg-[#F7F8FA]">
            <AcademicTopbar
                dashboardHref={dashboardHref}
                onMenuClick={() => setMobileSidebarOpen(true)}
            />

            {mobileSidebarOpen && (
                <button
                    type="button"
                    aria-label="Tutup navigasi"
                    onClick={closeMobileSidebar}
                    className="fixed inset-0 z-40 bg-slate-900/30 backdrop-blur-[1px] lg:hidden"
                />
            )}

            <div style={layoutStyle} className="relative flex w-full">
                <AcademicSidebar
                    dashboardHref={dashboardHref}
                    collapsed={sidebarCollapsed}
                    mobileOpen={mobileSidebarOpen}
                    onToggleCollapse={() =>
                        setSidebarCollapsed((current) => !current)
                    }
                    onCloseMobile={closeMobileSidebar}
                    onNavigate={closeMobileSidebar}
                />

                <div
                    aria-hidden="true"
                    className="hidden shrink-0 lg:block"
                    style={{
                        width: 'calc(var(--academic-sidebar-width) + 12px)',
                    }}
                />

                <main className="w-full min-w-0 flex-1 px-4 pt-4 pb-6 sm:px-6 lg:px-6 lg:pt-4 xl:px-8">
                    <div className="min-h-[calc(100dvh-112px)] w-full overflow-hidden rounded-replika-20 border border-replika-surface-alt bg-white shadow-replika-1">
                        {children}
                    </div>
                </main>
            </div>
        </div>
    );
}
