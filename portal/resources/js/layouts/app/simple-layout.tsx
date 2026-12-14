import { Link, router, usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';
import ThemeToggle from '@/components/theme-toggle';
import { useCurrentUrl } from '@/hooks/use-current-url';
import { cn } from '@/lib/utils';
import { home, logout } from '@/routes';
import { index as linksIndex } from '@/routes/admin/links';
import { index as categoriesIndex } from '@/routes/admin/categories';
import { index as usersIndex } from '@/routes/admin/users';
import { index as filesIndex } from '@/routes/files';
import { index as postsIndex } from '@/routes/posts';
import { edit as profileEdit } from '@/routes/profile';
import type { NavItem } from '@/types';

export default function SimpleLayout({ children }: { children: ReactNode }) {
    const { auth, name } = usePage().props;
    const { isCurrentUrl, isCurrentOrParentUrl } = useCurrentUrl();

    const items: NavItem[] = [
        { title: 'Start', href: home() },
        { title: 'Berichten', href: postsIndex() },
        { title: 'Mijn bestanden', href: filesIndex() },
        ...(auth.user?.is_admin
            ? [
                  { title: 'Gebruikers', href: usersIndex() },
                  { title: 'Categorieën', href: categoriesIndex() },
                  { title: 'Snelle links', href: linksIndex() },
              ]
            : []),
        { title: 'Instellingen', href: profileEdit() },
    ];

    return (
        <div className="min-h-svh bg-background">
            <header className="border-b">
                <div className="mx-auto flex max-w-5xl flex-wrap items-center gap-x-6 gap-y-2 px-4 py-3">
                    <Link href={home()} className="text-lg font-semibold">
                        {name}
                    </Link>
                    <div className="ml-auto flex items-center gap-1">
                        <ThemeToggle />
                        <Link
                            href={logout()}
                            as="button"
                            onClick={() => router.flushAll()}
                            className="rounded-md px-3 py-2 text-sm font-medium hover:bg-accent"
                            data-test="logout-button"
                        >
                            Uitloggen
                        </Link>
                    </div>
                    <nav
                        aria-label="Hoofdmenu"
                        className="-mx-3 flex w-full flex-wrap gap-1"
                    >
                        {items.map((item) => (
                            <Link
                                key={item.title}
                                href={item.href}
                                prefetch
                                className={cn(
                                    'rounded-md px-3 py-2 text-sm font-medium text-muted-foreground hover:text-foreground',
                                    (item.title === 'Start'
                                        ? isCurrentUrl(item.href)
                                        : isCurrentOrParentUrl(item.href)) &&
                                        'bg-accent text-foreground',
                                )}
                            >
                                {item.title}
                            </Link>
                        ))}
                    </nav>
                </div>
            </header>
            <main>{children}</main>
        </div>
    );
}
