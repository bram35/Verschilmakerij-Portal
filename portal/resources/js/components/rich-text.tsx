import { cn } from '@/lib/utils';

/**
 * Shows the body of a message. The HTML was cleaned by the server
 * (App\Support\RichText) before it was saved.
 */
export default function RichText({
    html,
    className,
}: {
    html: string;
    className?: string;
}) {
    return (
        <div
            className={cn('rich-text', className)}
            dangerouslySetInnerHTML={{ __html: html }}
        />
    );
}
