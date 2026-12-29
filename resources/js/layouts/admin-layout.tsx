import { useState, type CSSProperties, type ReactNode } from 'react';
import AdminSidebar from '@/components/admin/admin-sidebar';
import AdminTopbar from '@/components/admin/admin-topbar';

type AdminLayoutProps = {
    children: ReactNode;
};

export default function AdminLayout({ children }: AdminLayoutProps) {
    const [sidebarCollapsed, setSidebarCollapsed] = useState(false);
    const [mobileSidebarOpen, setMobileSidebarOpen] = useState(false);

    const layoutStyle = {
        '--admin-sidebar-width': sidebarCollapsed ? '88px' : '288px',
    } as CSSProperties;

    const closeMobileSidebar = () => setMobileSidebarOpen(false);

    return (
        <div className="min-h-screen w-full overflow-x-clip bg-[#F7F8FA]">
            <AdminTopbar onMenuClick={() => setMobileSidebarOpen(true)} />

            {mobileSidebarOpen && (
                <button
                    type="button"
                    aria-label="Tutup navigasi"
                    onClick={closeMobileSidebar}
                    className="fixed inset-0 z-40 bg-slate-900/30 backdrop-blur-[1px] lg:hidden"
                />
            )}

            <div style={layoutStyle} className="relative flex w-full">
                <AdminSidebar
                    collapsed={sidebarCollapsed}
                    mobileOpen={mobileSidebarOpen}
                    onToggleCollapse={() =>
                        setSidebarCollapsed((current) => !current)
                    }
                    onCloseMobile={closeMobileSidebar}
                    onNavigate={closeMobileSidebar}
                />

                {/* Spacer menjaga ruang sidebar fixed di layout desktop. */}
                <div
                    aria-hidden="true"
                    className="hidden shrink-0 lg:block"
                    style={{ width: 'calc(var(--admin-sidebar-width) + 12px)' }}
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
