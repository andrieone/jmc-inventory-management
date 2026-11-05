import { Link } from '@inertiajs/react';
import { Bookmark, PackagePlus, Users } from 'lucide-react';
import AppLogo from '@/components/app-logo';
import { NavMain } from '@/components/nav-main';
import {
    Sidebar,
    SidebarContent,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { index as categoriesIndex } from '@/routes/categories';
import { index as incomingGoodsIndex } from '@/routes/incoming-goods';
import { index as subCategoriesIndex } from '@/routes/sub-categories';
import { index as usersIndex } from '@/routes/users';
import type { NavItem } from '@/types';

const mainNavItems: NavItem[] = [
    {
        title: 'Barang Masuk',
        href: incomingGoodsIndex(),
        icon: PackagePlus,
    },
    {
        title: 'Master Data',
        href: categoriesIndex(),
        icon: Bookmark,
        adminOnly: true,
        children: [
            { title: 'Kategori', href: categoriesIndex() },
            { title: 'Sub Kategori', href: subCategoriesIndex() },
        ],
    },
    {
        title: 'Manajemen User',
        href: usersIndex(),
        icon: Users,
        adminOnly: true,
    },
];

export function AppSidebar() {
    return (
        <Sidebar collapsible="icon" variant="sidebar">
            <SidebarHeader className="border-b border-sidebar-border">
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton
                            size="lg"
                            asChild
                            className="hover:bg-transparent active:bg-transparent"
                        >
                            <Link href={incomingGoodsIndex()} prefetch>
                                <AppLogo />
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarHeader>

            <SidebarContent>
                <NavMain items={mainNavItems} />
            </SidebarContent>
        </Sidebar>
    );
}
