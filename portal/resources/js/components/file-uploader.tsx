import { router } from '@inertiajs/react';
import { CircleCheck, CircleX, UploadCloud, X } from 'lucide-react';
import { useRef, useState } from 'react';
import type { DragEvent } from 'react';
import { Button } from '@/components/ui/button';
import { uploadInPieces } from '@/lib/chunked-upload';
import { formatSize } from '@/lib/format';
import { cn } from '@/lib/utils';

type Item = {
    key: string;
    name: string;
    size: number;
    sent: number;
    status: 'wachten' | 'bezig' | 'klaar' | 'fout' | 'gestopt';
    error?: string;
    controller: AbortController;
};

/**
 * Drop or pick files; each one is uploaded straight away in small pieces,
 * with a progress bar and a button to stop it.
 */
export default function FileUploader({ maxSize }: { maxSize: number }) {
    const [items, setItems] = useState<Item[]>([]);
    const [dragging, setDragging] = useState(false);
    const input = useRef<HTMLInputElement>(null);
    const queue = useRef<Promise<void>>(Promise.resolve());

    const update = (key: string, change: Partial<Item>) =>
        setItems((current) =>
            current.map((item) =>
                item.key === key ? { ...item, ...change } : item,
            ),
        );

    const add = (files: FileList | null) => {
        if (!files || files.length === 0) {
            return;
        }

        const added = Array.from(files).map((file) => {
            const item: Item = {
                key: `${file.name}-${file.size}-${Math.random()}`,
                name: file.name,
                size: file.size,
                sent: 0,
                status: file.size > maxSize ? 'fout' : 'wachten',
                error:
                    file.size > maxSize
                        ? `Te groot. Het maximum is ${formatSize(maxSize)}.`
                        : undefined,
                controller: new AbortController(),
            };

            if (item.status === 'wachten') {
                // One file at a time, so a big file does not slow the others down.
                queue.current = queue.current.then(() => upload(file, item));
            }

            return item;
        });

        setItems((current) => [...added, ...current]);

        if (input.current) {
            input.current.value = '';
        }
    };

    const upload = async (file: File, item: Item) => {
        if (item.controller.signal.aborted) {
            return;
        }

        update(item.key, { status: 'bezig' });

        try {
            await uploadInPieces(file, {
                signal: item.controller.signal,
                onProgress: (sent) => update(item.key, { sent }),
            });
            update(item.key, { status: 'klaar', sent: file.size });
            router.reload({ only: ['files', 'usage'] });
        } catch (error) {
            if (item.controller.signal.aborted) {
                update(item.key, { status: 'gestopt' });
            } else {
                update(item.key, {
                    status: 'fout',
                    error:
                        error instanceof Error
                            ? error.message
                            : 'Er ging iets mis.',
                });
            }
        }
    };

    const stop = (item: Item) => {
        item.controller.abort();
        update(item.key, { status: 'gestopt' });
    };

    const onDrop = (event: DragEvent) => {
        event.preventDefault();
        setDragging(false);
        add(event.dataTransfer.files);
    };

    const busy = items.some(
        (item) => item.status === 'bezig' || item.status === 'wachten',
    );

    return (
        <div className="flex flex-col gap-3">
            <label
                htmlFor="files"
                onDragOver={(event) => {
                    event.preventDefault();
                    setDragging(true);
                }}
                onDragLeave={() => setDragging(false)}
                onDrop={onDrop}
                className={cn(
                    'flex cursor-pointer flex-col items-center gap-2 rounded-xl border-2 border-dashed bg-card px-6 py-10 text-center transition-colors hover:border-primary',
                    dragging && 'border-primary bg-accent',
                )}
            >
                <UploadCloud className="size-10 text-primary" />
                <span className="text-lg font-semibold">
                    Sleep bestanden hierheen of klik om te kiezen
                </span>
                <span className="text-sm text-muted-foreground">
                    Ook hele grote bestanden, tot {formatSize(maxSize)} per
                    bestand. Ze worden meteen opgeslagen.
                </span>
                <input
                    ref={input}
                    id="files"
                    type="file"
                    multiple
                    className="sr-only"
                    onChange={(event) => add(event.target.files)}
                />
            </label>

            {busy && (
                <p className="text-sm font-medium">
                    Laat deze pagina open tot het uploaden klaar is.
                </p>
            )}

            {items.length > 0 && (
                <ul className="flex flex-col gap-2">
                    {items.map((item) => (
                        <li
                            key={item.key}
                            className="flex flex-col gap-2 rounded-lg border bg-card p-3"
                        >
                            <div className="flex items-center gap-3">
                                {item.status === 'klaar' && (
                                    <CircleCheck className="size-5 shrink-0 text-primary" />
                                )}
                                {(item.status === 'fout' ||
                                    item.status === 'gestopt') && (
                                    <CircleX className="size-5 shrink-0 text-destructive" />
                                )}
                                <div className="min-w-0 flex-1">
                                    <p className="truncate font-medium">
                                        {item.name}
                                    </p>
                                    <p className="text-sm text-muted-foreground">
                                        {statusText(item)}
                                    </p>
                                </div>
                                {(item.status === 'bezig' ||
                                    item.status === 'wachten') && (
                                    <Button
                                        type="button"
                                        variant="outline"
                                        onClick={() => stop(item)}
                                    >
                                        <X />
                                        Stoppen
                                    </Button>
                                )}
                            </div>
                            {(item.status === 'bezig' ||
                                item.status === 'wachten') && (
                                <div className="h-2 overflow-hidden rounded-full bg-muted">
                                    <div
                                        className="h-full rounded-full bg-primary transition-[width]"
                                        style={{
                                            width: `${percentage(item)}%`,
                                        }}
                                    />
                                </div>
                            )}
                        </li>
                    ))}
                </ul>
            )}
        </div>
    );
}

function percentage(item: Item): number {
    return item.size === 0 ? 100 : Math.round((item.sent / item.size) * 100);
}

function statusText(item: Item): string {
    switch (item.status) {
        case 'wachten':
            return `Wacht op de beurt · ${formatSize(item.size)}`;
        case 'bezig':
            return `${percentage(item)}% · ${formatSize(item.sent)} van ${formatSize(item.size)}`;
        case 'klaar':
            return `Opgeslagen · ${formatSize(item.size)}`;
        case 'gestopt':
            return 'Gestopt';
        case 'fout':
            return item.error ?? 'Er ging iets mis.';
    }
}
