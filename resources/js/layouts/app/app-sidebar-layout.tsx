import { AppContent } from '@/components/app-content';
import { AppShell } from '@/components/app-shell';
import { AppSidebar } from '@/components/app-sidebar';
import { AppSidebarHeader } from '@/components/app-sidebar-header';
import { Breadcrumbs } from '@/components/breadcrumbs';
import type { AppLayoutProps } from '@/types';

export default function AppSidebarLayout({
    children,
    title,
    breadcrumbs = [],
}: AppLayoutProps) {
    return (
        <AppShell variant="sidebar">
            <AppSidebar />
            <AppContent variant="sidebar" className="min-w-0 overflow-x-clip">
                <AppSidebarHeader />
                <div className="flex flex-1 flex-col gap-4 p-4 md:p-6">
                    {(breadcrumbs.length > 0 || title) && (
                        <div className="space-y-1">
                            <Breadcrumbs breadcrumbs={breadcrumbs} />
                            {title && (
                                <h1 className="text-lg font-semibold">
                                    {title}
                                </h1>
                            )}
                        </div>
                    )}
                    {children}
                </div>
            </AppContent>
        </AppShell>
    );
}
