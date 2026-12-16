import { Head, Link, router } from '@inertiajs/react';
import {
    ArrowLeft,
    CalendarX,
    Lock,
    Pencil,
    Pin,
    Trash2,
    UsersRound,
} from 'lucide-react';
import FileRow from '@/components/file-row';
import RichText from '@/components/rich-text';
import { Button } from '@/components/ui/button';
import { formatAbsence, formatDateTime } from '@/lib/format';
import { download } from '@/routes/attachments';
import { destroy, edit, index } from '@/routes/posts';
import type { Post } from '@/types';

export default function PostShow({
    post,
    canManage,
}: {
    post: Post;
    canManage: boolean;
}) {
    const remove = () => {
        if (confirm('Weet je zeker dat je dit bericht wilt verwijderen?')) {
            router.delete(destroy(post.id).url);
        }
    };

    return (
        <>
            <Head title={post.title} />

            <article className="mx-auto flex w-full max-w-3xl flex-col gap-6 p-4 md:p-6">
                <div>
                    <Button asChild variant="ghost" className="-ml-3">
                        <Link href={index()}>
                            <ArrowLeft />
                            Terug naar berichten
                        </Link>
                    </Button>
                </div>

                <header className="flex flex-col gap-2">
                    <p className="flex flex-wrap items-center gap-2 text-sm text-muted-foreground">
                        <span className="inline-flex items-center gap-1 font-medium">
                            {post.category?.admin_only && (
                                <Lock className="size-3.5" />
                            )}
                            {post.category?.name}
                        </span>
                        <span>·</span>
                        <span>{formatDateTime(post.created_at)}</span>
                        {post.author && (
                            <>
                                <span>·</span>
                                <span>{post.author.name}</span>
                            </>
                        )}
                    </p>
                    <h1 className="text-3xl font-light md:text-4xl">
                        {post.title}
                    </h1>
                    {post.is_private && (
                        <p className="flex items-start gap-2 rounded-lg bg-secondary px-3 py-2 text-sm text-secondary-foreground">
                            <UsersRound className="mt-0.5 size-4 shrink-0" />
                            <span>
                                <span className="font-semibold">
                                    Alleen te lezen door:{' '}
                                </span>
                                {[
                                    ...(post.recipients ?? []).map(
                                        (r) => r.name,
                                    ),
                                    ...(post.author ? [post.author.name] : []),
                                ].join(', ')}{' '}
                                en de beheerders
                            </span>
                        </p>
                    )}
                    {post.pinned && (
                        <p className="inline-flex items-center gap-1 text-sm font-medium">
                            <Pin className="size-4" />
                            Vastgezet bovenaan
                        </p>
                    )}
                </header>

                {post.absent_from && (
                    <p className="flex items-center gap-3 text-lg font-medium">
                        <CalendarX className="size-6 shrink-0" />
                        {formatAbsence(post.absent_from, post.absent_until)}
                    </p>
                )}

                {post.body && (
                    <RichText
                        html={post.body}
                        className="text-lg leading-relaxed"
                    />
                )}

                {post.attachments.length > 0 && (
                    <section className="flex flex-col gap-3">
                        <h2 className="text-lg font-semibold">Bijlagen</h2>
                        <ul className="divide-y border-y">
                            {post.attachments.map((attachment) => (
                                <FileRow
                                    key={attachment.id}
                                    file={attachment}
                                    downloadUrl={download(attachment.id).url}
                                />
                            ))}
                        </ul>
                    </section>
                )}

                {canManage && (
                    <div className="flex flex-wrap gap-3 border-t pt-6">
                        <Button asChild size="lg" variant="outline">
                            <Link href={edit(post.id)}>
                                <Pencil />
                                Bewerken
                            </Link>
                        </Button>
                        <Button
                            size="lg"
                            variant="destructive"
                            onClick={remove}
                        >
                            <Trash2 />
                            Verwijderen
                        </Button>
                    </div>
                )}
            </article>
        </>
    );
}

PostShow.layout = {
    breadcrumbs: [{ title: 'Berichten', href: index() }],
};
