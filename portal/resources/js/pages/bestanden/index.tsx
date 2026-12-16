import { Head, router } from '@inertiajs/react';
import { HardDrive, Inbox, Share2, UsersRound, X } from 'lucide-react';
import { useState } from 'react';
import FileRow from '@/components/file-row';
import FileUploader from '@/components/file-uploader';
import SharePanel from '@/components/share-panel';
import { Button } from '@/components/ui/button';
import { formatDateTime, formatSize } from '@/lib/format';
import { destroy, download, index, leave } from '@/routes/files';
import type { Person, StoredFile } from '@/types';

type MyFile = StoredFile & { shared_with: { id: number; name: string }[] };
type SharedFile = StoredFile & { owner: string | null };

type Props = {
    files: MyFile[];
    sharedWithMe: SharedFile[];
    people: Person[];
    usage: number;
    maxUploadSize: number;
};

export default function FilesIndex({
    files,
    sharedWithMe,
    people,
    usage,
    maxUploadSize,
}: Props) {
    const [sharing, setSharing] = useState<number | null>(null);

    const remove = (file: MyFile) => {
        const extra =
            file.shared_with.length > 0
                ? ' De mensen met wie je het deelde, kunnen het dan ook niet meer downloaden.'
                : '';

        if (confirm(`"${file.name}" voorgoed verwijderen?${extra}`)) {
            router.delete(destroy(file.id).url, { preserveScroll: true });
        }
    };

    const hide = (file: SharedFile) => {
        if (confirm(`"${file.name}" weghalen uit je lijst?`)) {
            router.delete(leave(file.id).url, { preserveScroll: true });
        }
    };

    return (
        <>
            <Head title="Mijn bestanden" />

            <div className="mx-auto flex w-full max-w-3xl flex-col gap-8 p-4 md:p-6">
                <div>
                    <h1 className="text-3xl font-light">Mijn bestanden</h1>
                    <p className="mt-1 text-muted-foreground">
                        Zet hier (grote) bestanden neer, voor jezelf of om te
                        delen met collega's. Alleen jij ziet ze, tenzij je ze
                        deelt.
                    </p>
                </div>

                <FileUploader maxSize={maxUploadSize} />

                <section className="flex flex-col gap-3">
                    <div className="flex flex-wrap items-end justify-between gap-2">
                        <h2 className="text-lg font-semibold">
                            Jouw bestanden ({files.length})
                        </h2>
                        <p className="inline-flex items-center gap-1.5 text-sm text-muted-foreground">
                            <HardDrive className="size-4" />
                            Je gebruikt {formatSize(usage)}
                        </p>
                    </div>
                    {files.length === 0 ? (
                        <p className="rounded-lg border border-dashed py-8 text-center text-muted-foreground">
                            Je hebt nog geen bestanden.
                        </p>
                    ) : (
                        <>
                            <ul className="divide-y border-y">
                                {files.map((file) => (
                                    <FileRow
                                        key={file.id}
                                        file={file}
                                        extra={formatDateTime(file.created_at)}
                                        downloadUrl={download(file.id).url}
                                        onDelete={() => remove(file)}
                                        actions={
                                            <Button
                                                type="button"
                                                size="lg"
                                                variant="outline"
                                                onClick={() =>
                                                    setSharing(
                                                        sharing === file.id
                                                            ? null
                                                            : file.id,
                                                    )
                                                }
                                            >
                                                <Share2 />
                                                Delen
                                            </Button>
                                        }
                                    >
                                        {file.shared_with.length > 0 && (
                                            <p className="flex items-start gap-2 text-sm text-muted-foreground">
                                                <UsersRound className="mt-0.5 size-4 shrink-0" />
                                                Gedeeld met{' '}
                                                {file.shared_with
                                                    .map((p) => p.name)
                                                    .join(', ')}
                                            </p>
                                        )}
                                        {sharing === file.id && (
                                            <SharePanel
                                                fileId={file.id}
                                                people={people}
                                                sharedWith={file.shared_with.map(
                                                    (p) => p.id,
                                                )}
                                                onDone={() => setSharing(null)}
                                            />
                                        )}
                                    </FileRow>
                                ))}
                            </ul>
                            <p className="text-sm text-muted-foreground">
                                Ruim bestanden die je niet meer nodig hebt op
                                met de prullenbak, zodat de server niet vol
                                raakt.
                            </p>
                        </>
                    )}
                </section>

                <section className="flex flex-col gap-3">
                    <h2 className="flex items-center gap-2 text-lg font-semibold">
                        <Inbox className="size-5" />
                        Gedeeld met mij ({sharedWithMe.length})
                    </h2>
                    {sharedWithMe.length === 0 ? (
                        <p className="rounded-lg border border-dashed py-8 text-center text-muted-foreground">
                            Nog niemand heeft een bestand met je gedeeld.
                        </p>
                    ) : (
                        <ul className="divide-y border-y">
                            {sharedWithMe.map((file) => (
                                <FileRow
                                    key={file.id}
                                    file={file}
                                    extra={`van ${file.owner ?? 'onbekend'}`}
                                    downloadUrl={download(file.id).url}
                                    actions={
                                        <Button
                                            type="button"
                                            size="lg"
                                            variant="outline"
                                            onClick={() => hide(file)}
                                            aria-label={`${file.name} weghalen uit je lijst`}
                                        >
                                            <X />
                                            <span className="sm:sr-only">
                                                Weghalen
                                            </span>
                                        </Button>
                                    }
                                />
                            ))}
                        </ul>
                    )}
                </section>
            </div>
        </>
    );
}

FilesIndex.layout = {
    breadcrumbs: [{ title: 'Mijn bestanden', href: index() }],
};
