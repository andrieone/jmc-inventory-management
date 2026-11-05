import AppLayoutTemplate from '@/layouts/app/app-sidebar-layout';
import type { AppLayoutProps } from '@/types';

export default function AppLayout({
    title,
    breadcrumbs = [],
    children,
}: AppLayoutProps) {
    return (
        <AppLayoutTemplate title={title} breadcrumbs={breadcrumbs}>
            {children}
        </AppLayoutTemplate>
    );
}
