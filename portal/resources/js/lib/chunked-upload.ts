import { cancel, chunk, finish, start } from '@/routes/uploads';

export class UploadError extends Error {}

type Options = {
    onProgress: (sentBytes: number) => void;
    signal: AbortSignal;
};

function xsrfToken(): string {
    const match = document.cookie.match(/(?:^|;\s*)XSRF-TOKEN=([^;]*)/);

    return match ? decodeURIComponent(match[1]) : '';
}

async function send(
    url: string,
    method: string,
    signal: AbortSignal,
    body?: BodyInit,
): Promise<Response> {
    const headers: Record<string, string> = {
        Accept: 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
        'X-XSRF-TOKEN': xsrfToken(),
    };

    if (typeof body === 'string') {
        headers['Content-Type'] = 'application/json';
    }

    return fetch(url, {
        method,
        body,
        headers,
        credentials: 'same-origin',
        signal,
    });
}

async function errorMessage(response: Response): Promise<string> {
    try {
        const data = await response.json();
        const first = data.errors
            ? (Object.values(data.errors)[0] as string[])[0]
            : null;

        return first ?? data.message ?? 'Er ging iets mis.';
    } catch {
        return 'Er ging iets mis.';
    }
}

const wait = (ms: number) => new Promise((resolve) => setTimeout(resolve, ms));

/**
 * Upload one file in small pieces. A piece that fails is tried again a few times,
 * so a short hiccup in the wifi does not ruin a big upload.
 */
export async function uploadInPieces(
    file: File,
    { onProgress, signal }: Options,
): Promise<void> {
    const started = await send(
        start().url,
        'POST',
        signal,
        JSON.stringify({
            name: file.name,
            size: file.size,
            mime_type: file.type || null,
        }),
    );

    if (!started.ok) {
        throw new UploadError(await errorMessage(started));
    }

    const { id, chunk_size: pieceSize } = (await started.json()) as {
        id: string;
        chunk_size: number;
    };

    const stop = () => {
        void fetch(cancel(id).url, {
            method: 'DELETE',
            headers: {
                Accept: 'application/json',
                'X-XSRF-TOKEN': xsrfToken(),
            },
            credentials: 'same-origin',
            keepalive: true,
        });
    };

    try {
        let offset = 0;
        let failures = 0;

        while (offset < file.size) {
            const form = new FormData();
            form.append('offset', String(offset));
            form.append(
                'chunk',
                file.slice(offset, offset + pieceSize),
                'stukje',
            );

            let response: Response;

            try {
                response = await send(chunk(id).url, 'POST', signal, form);
            } catch (error) {
                if (signal.aborted) {
                    throw error;
                }

                response = new Response(null, { status: 0 });
            }

            if (response.ok || response.status === 409) {
                // 409: the server already had (part of) this piece; continue from where it is.
                offset = ((await response.json()) as { received: number })
                    .received;
                failures = 0;
                onProgress(offset);
                continue;
            }

            failures++;

            if (failures > 4 || response.status === 422) {
                throw new UploadError(
                    response.status === 0
                        ? 'De verbinding viel weg. Probeer het opnieuw.'
                        : await errorMessage(response),
                );
            }

            await wait(1000 * failures);
        }

        const finished = await send(finish(id).url, 'POST', signal);

        if (!finished.ok) {
            throw new UploadError(await errorMessage(finished));
        }
    } catch (error) {
        stop();
        throw error;
    }
}
