export function formatDate(value: string): string {
    return new Date(value).toLocaleDateString('nl-NL', {
        day: 'numeric',
        month: 'long',
        year: 'numeric',
    });
}

export function formatDateTime(value: string): string {
    return new Date(value).toLocaleString('nl-NL', {
        day: 'numeric',
        month: 'long',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
    });
}

export function formatSize(bytes: number): string {
    if (bytes < 1024) {
        return `${bytes} B`;
    }

    if (bytes < 1024 * 1024) {
        return `${Math.round(bytes / 1024)} KB`;
    }

    if (bytes < 1024 * 1024 * 1024) {
        return `${(bytes / (1024 * 1024)).toFixed(1).replace('.', ',')} MB`;
    }

    return `${(bytes / (1024 * 1024 * 1024))
        .toFixed(1)
        .replace(/\.0$/, '')
        .replace('.', ',')} GB`;
}

export function formatDay(value: string): string {
    return new Date(`${value}T00:00:00`).toLocaleDateString('nl-NL', {
        weekday: 'long',
        day: 'numeric',
        month: 'long',
    });
}

export function formatAbsence(from: string, until: string | null): string {
    if (until === null) {
        return `Afwezig vanaf ${formatDay(from)}`;
    }

    if (until === from) {
        return `Afwezig op ${formatDay(from)}`;
    }

    return `Afwezig van ${formatDay(from)} tot en met ${formatDay(until)}`;
}
