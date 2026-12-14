import { Link, usePage } from '@inertiajs/react';
import { FolderOpen, Megaphone, Tags, Users } from 'lucide-react';
import AppLogo from '@/components/app-logo';
import { NavMain } from '@/components/nav-main';
import { NavUser } from '@/components/nav-user';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { index as categoriesIndex } from '@/routes/admin/categories';
import { index as usersIndex } from '@/routes/admin/users';
import { index as filesIndex } from '@/routes/files';
import { index as postsIndex } from '@/routes/posts';
import type { NavItem } from '@/types';

export const mainNavItems: NavItem[] = [
    {
        title: 'Berichten',
        href: postsIndex(),
        icon: Megaphone,
    },
    {
        title: 'Mijn bestanden',
        href: filesIndex(),
        icon: FolderOpen,
    },
];

export const adminNavItems: NavItem[] = [
    {
        title: 'Gebruikers',
        href: usersIndex(),
        icon: Users,
    },
    {
        title: 'Categorieën',
        href: categoriesIndex(),
        icon: Tags,
    },
];

export function AppSidebar() {
    const { auth } = usePage().props;

    return (
        <Sidebar collapsible="icon" variant="inset">
            <SidebarHeader>
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton size="lg" asChild>
                            <Link href={postsIndex()} prefetch>
                                <AppLogo />
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarHeader>

            <SidebarContent>
                <NavMain items={mainNavItems} label="Portal" />
                {auth.user?.is_admin && (
                    <NavMain items={adminNavItems} label="Beheer" />
                )}
            </SidebarContent>

            <SidebarFooter>
                <NavUser />
            </SidebarFooter>
        </Sidebar>
    );
}
