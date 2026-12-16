import { UserRound } from 'lucide-react';

/** Label for a message that only specific people can read. */
export default function PrivateBadge() {
    return (
        <span className="inline-flex items-center gap-1 rounded-full bg-secondary px-2 py-0.5 text-xs font-semibold text-secondary-foreground">
            <UserRound className="size-3" />
            Alleen voor bepaalde mensen
        </span>
    );
}
