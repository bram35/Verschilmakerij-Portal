import { Head, Link, usePage } from '@inertiajs/react';
import {
    ArrowRight,
    CalendarX,
    ChevronDown,
    ExternalLink,
    FileText,
    Pin,
    Plus,
} from 'lucide-react';
import { useEffect, useState } from 'react';
import type { ReactNode } from 'react';
import PresenceBadge from '@/components/presence-badge';
import type { DayState } from '@/components/presence-badge';
import PrivateBadge from '@/components/private-badge';
import { LightLabel, TrafficLightPicker } from '@/components/traffic-light';
import type { Light } from '@/components/traffic-light';
import { Button } from '@/components/ui/button';
import { formatDate, formatDay } from '@/lib/format';
import { create as createAbsence } from '@/routes/absences';
import { index as linksIndex } from '@/routes/admin/links';
import { download, index as filesIndex } from '@/routes/files';
import { create, index as postsIndex, show } from '@/routes/posts';
import { index as presenceIndex } from '@/routes/presence';
import type { Category, StoredFile } from '@/types';

type Card = {
    id: number;
    title: string;
    excerpt: string;
    category: Category;
    is_private: boolean;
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
    calendarToday: ({ id: number; name: string } & DayState)[];
    unreadCount: number;
    quickLinks: { id: number; title: string; url: string }[];
    recentFiles: StoredFile[];
    myLight: Light | null;
    lights: { id: number; name: string; light: Light }[];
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
    calendarToday,
    unreadCount,
    quickLinks,
    recentFiles,
    myLight,
    lights,
}: Props) {
    const { auth } = usePage().props;
    // Someone with a ziekmelding is not listed a second time from their calendar.
    const absentNames = new Set(absences.map((a) => a.name.toLowerCase()));
    const calendarAway = calendarToday.filter(
        (person) => !absentNames.has(person.name.toLowerCase()),
    );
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
                        <h1 className="text-3xl font-light md:text-4xl">
                            {greeting()},{' '}
                            <strong className="font-bold">{firstName}</strong>
                        </h1>
                        <p className="mt-1 text-muted-foreground">
                            {unreadCount === 0 ? (
                                'Je bent helemaal bij.'
                            ) : (
                                <Link
                                    href={postsIndex()}
                                    className="font-medium text-primary underline underline-offset-4 hover:no-underline"
                                >
                                    Je hebt {unreadCount}{' '}
                                    {unreadCount === 1
                                        ? 'nieuw bericht'
                                        : 'nieuwe berichten'}
                                </Link>
                            )}
                        </p>
                    </div>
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
                </section>

                {pinned.length > 0 && <Important posts={pinned} />}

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
                            aria-labelledby="stoplicht"
                            className="flex flex-col gap-3"
                        >
                            <SectionHeading
                                id="stoplicht"
                                title="Stoplicht"
                                href={presenceIndex().url}
                                linkText="Wie is er?"
                            />
                            <div className="flex flex-col gap-3 rounded-lg border bg-card p-4">
                                <p className="text-sm text-muted-foreground">
                                    Laat collega's weten of ze je vandaag mogen
                                    storen:
                                </p>
                                <TrafficLightPicker current={myLight} />
                            </div>
                            {lights.length > 0 && (
                                <ul className="divide-y rounded-lg border bg-card">
                                    {lights.map((person) => (
                                        <li
                                            key={person.id}
                                            className="flex flex-wrap items-center justify-between gap-x-3 gap-y-1 px-4 py-3"
                                        >
                                            <p className="font-medium">
                                                {person.name}
                                            </p>
                                            <LightLabel light={person.light} />
                                        </li>
                                    ))}
                                </ul>
                            )}
                        </section>

                        <section
                            aria-labelledby="afwezig"
                            className="flex flex-col gap-3"
                        >
                            <SectionHeading
                                id="afwezig"
                                title="Vandaag afwezig"
                                href={presenceIndex().url}
                                linkText="Wie is er?"
                            />
                            {calendarAway.length > 0 && (
                                <ul className="divide-y rounded-lg border bg-card">
                                    {calendarAway.map((person) => (
                                        <li
                                            key={person.id}
                                            className="flex items-center justify-between gap-3 px-4 py-3"
                                        >
                                            <p className="font-medium">
                                                {person.name}
                                            </p>
                                            <PresenceBadge day={person} />
                                        </li>
                                    ))}
                                </ul>
                            )}
                            {absences.length === 0 ? (
                                calendarAway.length === 0 && (
                                    <Empty>Iedereen is er vandaag.</Empty>
                                )
                            ) : (
                                <ul className="divide-y rounded-lg border bg-card">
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
                                <ul className="divide-y rounded-lg border bg-card">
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
                                <ul className="divide-y rounded-lg border bg-card">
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

/** Pinned posts as a compact list that can be folded away; the choice is remembered. */
function Important({ posts }: { posts: Card[] }) {
    const [open, setOpen] = useState(true);
    const newCount = posts.filter((post) => post.is_new).length;

    useEffect(() => {
        setOpen(localStorage.getItem('belangrijk-ingeklapt') !== '1');
    }, []);

    const toggle = () => {
        const next = !open;
        setOpen(next);
        localStorage.setItem('belangrijk-ingeklapt', next ? '0' : '1');
    };

    return (
        <section
            aria-labelledby="belangrijk"
            className="rounded-lg border-2 border-primary bg-card"
        >
            <h2 id="belangrijk">
                <button
                    type="button"
                    onClick={toggle}
                    aria-expanded={open}
                    aria-controls="belangrijk-lijst"
                    className="flex w-full items-center gap-2 rounded-md px-4 py-2.5 text-left font-semibold hover:bg-accent"
                >
                    <Pin className="size-4 text-primary" />
                    Belangrijk
                    <span className="text-sm font-normal text-muted-foreground">
                        ({posts.length})
                    </span>
                    {!open && newCount > 0 && (
                        <span className="rounded-full bg-sign px-2 py-0.5 text-xs font-bold text-sign-foreground">
                            {newCount} nieuw
                        </span>
                    )}
                    <span className="ml-auto inline-flex items-center gap-1 text-sm font-normal text-muted-foreground">
                        {open ? 'Inklappen' : 'Uitklappen'}
                        <ChevronDown
                            className={
                                open
                                    ? 'size-4 rotate-180 transition-transform'
                                    : 'size-4 transition-transform'
                            }
                        />
                    </span>
                </button>
            </h2>
            {open && (
                <ul id="belangrijk-lijst" className="divide-y border-t">
                    {posts.map((post) => (
                        <li key={post.id}>
                            <Link
                                href={show(post.id)}
                                className="flex flex-col gap-0.5 px-4 py-2 hover:bg-accent sm:flex-row sm:items-center sm:gap-3"
                            >
                                <span
                                    className={
                                        post.is_new
                                            ? 'flex min-w-0 items-center gap-2 font-bold sm:flex-1'
                                            : 'flex min-w-0 items-center gap-2 font-medium sm:flex-1'
                                    }
                                >
                                    {post.is_new && (
                                        <span className="shrink-0 rounded-full bg-sign px-2 py-0.5 text-xs font-bold text-sign-foreground">
                                            Nieuw
                                        </span>
                                    )}
                                    <span className="sm:truncate">
                                        {post.title}
                                    </span>
                                </span>
                                {post.is_private && <PrivateBadge />}
                                <span className="text-sm text-muted-foreground">
                                    {post.category.name} ·{' '}
                                    {formatDate(post.created_at)}
                                </span>
                            </Link>
                        </li>
                    ))}
                </ul>
            )}
        </section>
    );
}

function NewsCard({ post }: { post: Card }) {
    return (
        <Link
            href={show(post.id)}
            className="flex flex-col gap-1 rounded-lg border bg-card p-4 hover:bg-accent"
        >
            <span className="flex flex-wrap items-center gap-x-3 text-sm text-muted-foreground">
                {post.is_new && (
                    <span className="rounded-full bg-sign px-2 py-0.5 text-xs font-bold text-sign-foreground">
                        Nieuw
                    </span>
                )}
                <span>{post.category.name}</span>
                <span>{formatDate(post.created_at)}</span>
                {post.is_private && <PrivateBadge />}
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
