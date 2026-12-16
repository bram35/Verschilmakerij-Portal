import { Head, Link, usePage } from '@inertiajs/react';
import { CalendarX, Lock, Paperclip, Pin, Plus } from 'lucide-react';
import PrivateBadge from '@/components/private-badge';
import { Button } from '@/components/ui/button';
import { formatAbsence, formatDate } from '@/lib/format';
import { cn } from '@/lib/utils';
import { create as createAbsence } from '@/routes/absences';
import { create, index, show } from '@/routes/posts';
import type { Category, Paginated, PostListItem } from '@/types';

type Props = {
    posts: Paginated<PostListItem>;
    categories: Category[];
    selectedCategory: number | null;
};

export default function PostsIndex({
    posts,
    categories,
    selectedCategory,
}: Props) {
    const { auth } = usePage().props;

    return (
        <>
            <Head title="Berichten" />

            <div className="mx-auto flex w-full max-w-3xl flex-col gap-6 p-4 md:p-6">
                <div className="flex flex-wrap items-center justify-between gap-4">
                    <h1 className="text-3xl font-light">Berichten</h1>
                    {auth.user.can_post && (
                        <div className="flex flex-wrap gap-2">
                            <Button asChild size="lg">
                                <Link href={create()}>
                                    <Plus />
                                    Nieuw bericht
                                </Link>
                            </Button>
                            <Button asChild size="lg" variant="outline">
                                <Link href={createAbsence()}>
                                    <CalendarX />
                                    Ziekmelding
                                </Link>
                            </Button>
                        </div>
                    )}
                </div>

                {categories.length > 1 && (
                    <nav
                        aria-label="Categorieën"
                        className="flex flex-wrap gap-2"
                    >
                        <CategoryChip
                            href={index().url}
                            active={selectedCategory === null}
                        >
                            Alles
                        </CategoryChip>
                        {categories.map((category) => (
                            <CategoryChip
                                key={category.id}
                                href={
                                    index({
                                        query: { categorie: category.id },
                                    }).url
                                }
                                active={selectedCategory === category.id}
                            >
                                {category.admin_only && (
                                    <Lock className="size-3.5" />
                                )}
                                {category.name}
                            </CategoryChip>
                        ))}
                    </nav>
                )}

                {posts.data.length === 0 ? (
                    <p className="py-10 text-center text-muted-foreground">
                        Er zijn nog geen berichten.
                    </p>
                ) : (
                    <ul className="divide-y border-y">
                        {posts.data.map((post) => (
                            <li key={post.id}>
                                <Link
                                    href={show(post.id)}
                                    className="-mx-3 block rounded-md px-3 py-4 hover:bg-accent"
                                >
                                    <div className="mb-1 flex flex-wrap items-center gap-x-3 gap-y-1 text-sm text-muted-foreground">
                                        {post.pinned && (
                                            <span className="inline-flex items-center gap-1 font-medium text-foreground">
                                                <Pin className="size-3.5" />
                                                Vastgezet
                                            </span>
                                        )}
                                        {post.is_new && (
                                            <span className="rounded-full bg-sign px-2 py-0.5 text-xs font-bold text-sign-foreground">
                                                Nieuw
                                            </span>
                                        )}
                                        <span className="inline-flex items-center gap-1">
                                            {post.category.admin_only && (
                                                <Lock className="size-3" />
                                            )}
                                            {post.category.name}
                                        </span>
                                        <span>
                                            {formatDate(post.created_at)}
                                        </span>
                                        {post.is_private && <PrivateBadge />}
                                        {post.attachments_count > 0 && (
                                            <span className="inline-flex items-center gap-1">
                                                <Paperclip className="size-3.5" />
                                                {post.attachments_count}
                                            </span>
                                        )}
                                    </div>
                                    <h2
                                        className={cn(
                                            'text-lg',
                                            post.is_new
                                                ? 'font-bold'
                                                : 'font-semibold',
                                        )}
                                    >
                                        {post.title}
                                    </h2>
                                    {post.absent_from && (
                                        <p className="mt-1 font-medium">
                                            {formatAbsence(
                                                post.absent_from,
                                                post.absent_until,
                                            )}
                                        </p>
                                    )}
                                    {post.excerpt && (
                                        <p className="mt-1 text-muted-foreground">
                                            {post.excerpt}
                                        </p>
                                    )}
                                </Link>
                            </li>
                        ))}
                    </ul>
                )}

                {posts.last_page > 1 && (
                    <div className="flex justify-between gap-4">
                        {posts.prev_page_url ? (
                            <Button asChild variant="outline" size="lg">
                                <Link href={posts.prev_page_url}>
                                    Nieuwere berichten
                                </Link>
                            </Button>
                        ) : (
                            <span />
                        )}
                        {posts.next_page_url && (
                            <Button asChild variant="outline" size="lg">
                                <Link href={posts.next_page_url}>
                                    Oudere berichten
                                </Link>
                            </Button>
                        )}
                    </div>
                )}
            </div>
        </>
    );
}

function CategoryChip({
    href,
    active,
    children,
}: {
    href: string;
    active: boolean;
    children: React.ReactNode;
}) {
    return (
        <Link
            href={href}
            preserveScroll
            className={cn(
                'inline-flex items-center gap-1.5 rounded-full px-3.5 py-1.5 text-sm font-medium',
                active
                    ? 'bg-accent text-foreground'
                    : 'text-muted-foreground hover:text-foreground',
            )}
        >
            {children}
        </Link>
    );
}

PostsIndex.layout = {
    breadcrumbs: [{ title: 'Berichten', href: index() }],
};
