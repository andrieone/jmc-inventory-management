import { Link, router, usePage } from '@inertiajs/react';
import { Bell, ChevronDown, LogOut } from 'lucide-react';
import { Avatar, AvatarFallback } from '@/components/ui/avatar';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { SidebarTrigger } from '@/components/ui/sidebar';
import { useInitials } from '@/hooks/use-initials';
import { useMobileNavigation } from '@/hooks/use-mobile-navigation';
import { logout } from '@/routes';

const roleLabels = {
    admin: 'Administrator',
    operator: 'Operator',
} as const;

export function AppSidebarHeader() {
    const { auth } = usePage().props;
    const getInitials = useInitials();
    const cleanup = useMobileNavigation();

    const handleLogout = () => {
        cleanup();
        router.flushAll();
    };

    return (
        <header className="flex h-14 shrink-0 items-center justify-between gap-2 border-b bg-white px-4">
            <SidebarTrigger className="-ml-1 text-primary" />

            <div className="flex items-center gap-4">
                <span className="relative text-muted-foreground">
                    <Bell className="size-5" />
                    <span className="absolute -top-0.5 -right-0.5 size-2 rounded-full bg-red-500" />
                </span>

                <DropdownMenu>
                    <DropdownMenuTrigger
                        className="flex items-center gap-2 rounded-md px-1 py-1 outline-none hover:bg-accent"
                        data-test="user-menu-button"
                    >
                        <Avatar className="size-8">
                            <AvatarFallback className="bg-primary text-xs text-primary-foreground">
                                {getInitials(auth.user.name)}
                            </AvatarFallback>
                        </Avatar>
                        <div className="hidden text-left leading-tight sm:block">
                            <div className="text-sm font-medium">
                                {auth.user.name}
                            </div>
                            <div className="text-xs text-muted-foreground">
                                {roleLabels[auth.user.role]}
                            </div>
                        </div>
                        <ChevronDown className="size-4 text-muted-foreground" />
                    </DropdownMenuTrigger>
                    <DropdownMenuContent align="end" className="w-44">
                        <DropdownMenuItem asChild>
                            <Link
                                className="block w-full cursor-pointer text-red-600"
                                href={logout()}
                                as="button"
                                onClick={handleLogout}
                                data-test="logout-button"
                            >
                                <LogOut className="mr-2 text-red-600" />
                                Logout
                            </Link>
                        </DropdownMenuItem>
                    </DropdownMenuContent>
                </DropdownMenu>
            </div>
        </header>
    );
}
