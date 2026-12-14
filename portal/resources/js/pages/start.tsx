import { Head, Link, usePage } from '@inertiajs/react';
import {
    ArrowRight,
    CalendarX,
    ExternalLink,
    FileText,
    Pin,
    Plus,
} from 'lucide-react';
import type { ReactNode } from 'react';
import { Button } from '@/components/ui/button';
import { formatDate, formatDay } from '@/lib/format';
import { create as createAbsence } from '@/routes/absences';
import { index as linksIndex } from '@/routes/admin/links';
import { download, index as filesIndex } from '@/routes/files';
import { create, index as postsIndex, show } from '@/routes/posts';
import type { Category, StoredFile } from '@/types';

type Card = {
    id: number;
    title: string;
    excerpt: string;
    category: Category;
    is_new: boolean;
    created_at: string;
};

type Absence = {
    id: number;
    name: string;
    absent_from: string;
    absent_until: string | null;
};

type Props = {
    pinned: Card[];
    latest: Card[];
    absences: Absence[];
    unreadCount: number;
    quickLinks: { id: number; title: string; url: string }[];
    recentFiles: StoredFile[];
};

function greeting(): string {
    const hour = new Date().getHours();

    if (hour < 12) {
        return 'Goedemorgen';
    }

    if (hour < 18) {
        return 'Goedemiddag';
    }

    return 'Goedenavond';
}

export default function Start({
    pinned,
    latest,
    absences,
    unreadCount,
    quickLinks,
    recentFiles,
}: Props) {
    const { auth } = usePage().props;
    const firstName = auth.user.name.split(' ')[0];
    const today = new Date().toLocaleDateString('nl-NL', {
        weekday: 'long',
        day: 'numeric',
        month: 'long',
    });

    return (
        <>
            <Head title="Start" />

            <div className="mx-auto flex w-full max-w-5xl flex-col gap-8 p-4 md:p-6">
                <section className="flex flex-wrap items-end justify-between gap-4">
                    <div>
                        <p className="text-sm text-muted-foreground first-letter:uppercase">
                            {today}
                        </p>
                        <h1 className="text-3xl font-semibold">
                            {greeting()}, {firstName}
                        </h1>
                        <p className="mt-1 text-muted-foreground">
                            {unreadCount === 0 ? (
                                'Je bent helemaal bij.'
                            ) : (
                                <Link
                                    href={postsIndex()}
                                    className="font-medium text-blue-600 underline-offset-4 hover:underline dark:text-blue-400"
                                >
                                    Je hebt {unreadCount}{' '}
                                    {unreadCount === 1
                                        ? 'nieuw bericht'
                                        : 'nieuwe berichten'}
                                </Link>
                            )}
                        </p>
                    </div>
                    {auth.user.is_admin && (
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
                </section>

                {pinned.length > 0 && (
                    <section
                        aria-labelledby="belangrijk"
                        className="grid gap-3"
                    >
                        <h2
                            id="belangrijk"
                            className="flex items-center gap-2 text-lg font-semibold"
                        >
                            <Pin className="size-4" />
                            Belangrijk
                        </h2>
                        <div className="grid gap-3 md:grid-cols-2">
                            {pinned.map((post) => (
                                <NewsCard key={post.id} post={post} highlight />
                            ))}
                        </div>
                    </section>
                )}

                <div className="grid gap-8 lg:grid-cols-3">
                    <section
                        aria-labelledby="nieuws"
                        className="flex flex-col gap-3 lg:col-span-2"
                    >
                        <SectionHeading
                            id="nieuws"
                            title="Laatste nieuws"
                            href={postsIndex().url}
                            linkText="Alle berichten"
                        />
                        {latest.length === 0 ? (
                            <Empty>Er is nog geen nieuws.</Empty>
                        ) : (
                            <div className="grid gap-3 sm:grid-cols-2">
                                {latest.map((post) => (
                                    <NewsCard key={post.id} post={post} />
                                ))}
                            </div>
                        )}
                    </section>

                    <div className="flex flex-col gap-8">
                        <section
                            aria-labelledby="afwezig"
                            className="flex flex-col gap-3"
                        >
                            <h2 id="afwezig" className="text-lg font-semibold">
                                Vandaag afwezig
                            </h2>
                            {absences.length === 0 ? (
                                <Empty>Iedereen is er vandaag.</Empty>
                            ) : (
                                <ul className="divide-y rounded-lg border">
                                    {absences.map((absence) => (
                                        <li key={absence.id}>
                                            <Link
                                                href={show(absence.id)}
                                                className="block px-4 py-3 hover:bg-accent"
                                            >
                                                <p className="font-medium">
                                                    {absence.name}
                                                </p>
                                                <p className="text-sm text-muted-foreground">
                                                    {absence.absent_until
                                                        ? `Tot en met ${formatDay(absence.absent_until)}`
                                                        : 'Terugkeer nog niet bekend'}
                                                </p>
                                            </Link>
                                        </li>
                                    ))}
                                </ul>
                            )}
                        </section>

                        <section
                            aria-labelledby="links"
                            className="flex flex-col gap-3"
                        >
                            <SectionHeading
                                id="links"
                                title="Snelle links"
                                href={
                                    auth.user.is_admin
                                        ? linksIndex().url
                                        : undefined
                                }
                                linkText="Beheren"
                            />
                            {quickLinks.length === 0 ? (
                                <Empty>
                                    {auth.user.is_admin
                                        ? 'Voeg links toe via "Beheren".'
                                        : 'Er zijn nog geen links.'}
                                </Empty>
                            ) : (
                                <ul className="divide-y rounded-lg border">
                                    {quickLinks.map((link) => (
                                        <li key={link.id}>
                                            <a
                                                href={link.url}
                                                target="_blank"
                                                rel="noopener noreferrer"
                                                className="flex items-center justify-between gap-3 px-4 py-3 font-medium hover:bg-accent"
                                            >
                                                {link.title}
                                                <ExternalLink className="size-4 shrink-0 text-muted-foreground" />
                                            </a>
                                        </li>
                                    ))}
                                </ul>
                            )}
                        </section>

                        <section
                            aria-labelledby="bestanden"
                            className="flex flex-col gap-3"
                        >
                            <SectionHeading
                                id="bestanden"
                                title="Mijn bestanden"
                                href={filesIndex().url}
                                linkText="Alles"
                            />
                            {recentFiles.length === 0 ? (
                                <Empty>
                                    <Link
                                        href={filesIndex()}
                                        className="underline underline-offset-4"
                                    >
                                        Zet hier je eerste bestand neer
                                    </Link>
                                </Empty>
                            ) : (
                                <ul className="divide-y rounded-lg border">
                                    {recentFiles.map((file) => (
                                        <li key={file.id}>
                                            <a
                                                href={download(file.id).url}
                                                className="flex items-center gap-3 px-4 py-3 hover:bg-accent"
                                            >
                                                <FileText className="size-4 shrink-0 text-muted-foreground" />
                                                <span className="truncate">
                                                    {file.name}
                                                </span>
                                            </a>
                                        </li>
                                    ))}
                                </ul>
                            )}
                        </section>
                    </div>
                </div>
            </div>
        </>
    );
}

function NewsCard({
    post,
    highlight = false,
}: {
    post: Card;
    highlight?: boolean;
}) {
    return (
        <Link
            href={show(post.id)}
            className={
                highlight
                    ? 'flex flex-col gap-1 rounded-lg border-2 border-primary p-4 hover:bg-accent'
                    : 'flex flex-col gap-1 rounded-lg border p-4 hover:bg-accent'
            }
        >
            <span className="flex flex-wrap items-center gap-x-3 text-sm text-muted-foreground">
                {post.is_new && (
                    <span className="font-semibold text-blue-600 dark:text-blue-400">
                        Nieuw
                    </span>
                )}
                <span>{post.category.name}</span>
                <span>{formatDate(post.created_at)}</span>
            </span>
            <span
                className={
                    post.is_new ? 'text-lg font-bold' : 'text-lg font-semibold'
                }
            >
                {post.title}
            </span>
            {post.excerpt && (
                <span className="line-clamp-3 text-muted-foreground">
                    {post.excerpt}
                </span>
            )}
        </Link>
    );
}

function SectionHeading({
    id,
    title,
    href,
    linkText,
}: {
    id: string;
    title: string;
    href?: string;
    linkText: string;
}) {
    return (
        <div className="flex items-center justify-between gap-4">
            <h2 id={id} className="text-lg font-semibold">
                {title}
            </h2>
            {href && (
                <Link
                    href={href}
                    className="inline-flex items-center gap-1 text-sm font-medium text-muted-foreground hover:text-foreground"
                >
                    {linkText}
                    <ArrowRight className="size-4" />
                </Link>
            )}
        </div>
    );
}

function Empty({ children }: { children: ReactNode }) {
    return (
        <p className="rounded-lg border border-dashed px-4 py-6 text-center text-sm text-muted-foreground">
            {children}
        </p>
    );
}
