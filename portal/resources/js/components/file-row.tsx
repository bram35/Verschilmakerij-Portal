import { Download, FileText, Trash2 } from 'lucide-react';
import type { ReactNode } from 'react';
import { Button } from '@/components/ui/button';
import { formatSize } from '@/lib/format';
import type { StoredFile } from '@/types';

type Props = {
    file: StoredFile;
    downloadUrl: string;
    onDelete?: () => void;
    extra?: string;
    actions?: ReactNode;
    children?: ReactNode;
};

export default function FileRow({
    file,
    downloadUrl,
    onDelete,
    extra,
    actions,
    children,
}: Props) {
    return (
        <li className="flex flex-col gap-3 py-3">
            <div className="flex flex-col gap-3 sm:flex-row sm:items-center">
                <div className="flex min-w-0 flex-1 items-center gap-3">
                    <FileText className="size-5 shrink-0 text-muted-foreground" />
                    <div className="min-w-0">
                        <p className="truncate font-medium">{file.name}</p>
                        <p className="text-sm text-muted-foreground">
                            {formatSize(file.size)}
                            {extra ? ` · ${extra}` : ''}
                        </p>
                    </div>
                </div>
                <div className="flex flex-wrap gap-2">
                    <Button asChild size="lg" className="flex-1 sm:flex-none">
                        <a href={downloadUrl}>
                            <Download />
                            Downloaden
                        </a>
                    </Button>
                    {actions}
                    {onDelete && (
                        <Button
                            type="button"
                            size="lg"
                            variant="outline"
                            onClick={onDelete}
                            aria-label={`${file.name} verwijderen`}
                        >
                            <Trash2 />
                            <span className="sm:sr-only">Verwijderen</span>
                        </Button>
                    )}
                </div>
            </div>
            {children}
        </li>
    );
}
