import { cn } from '@/lib/utils';

/** Het beeldmerk van Waardelab Rivierenland (huisje met dak en boog). */
export function WaardelabMark({ className }: { className?: string }) {
    return (
        <svg
            viewBox="0 0 40 40"
            aria-hidden="true"
            className={cn('size-9 shrink-0', className)}
        >
            <path
                d="M14 9a6 6 0 0 1 12 0v4h-3.4V9a2.6 2.6 0 0 0-5.2 0v4H14z"
                fill="currentColor"
            />
            <path d="M4 21 11 13h25v20H24l-2.6 4-2.6-4H4z" fill="var(--sage)" />
            <path d="M4 21 11 13h8v20H4z" fill="currentColor" opacity=".9" />
        </svg>
    );
}

/** Volledig logo: beeldmerk met "waardelab Rivierenland" ernaast. */
export default function WaardelabLogo({
    className,
    size = 'md',
}: {
    className?: string;
    size?: 'md' | 'lg';
}) {
    return (
        <span
            className={cn('inline-flex items-center gap-2.5', className)}
            aria-label="Waardelab Rivierenland"
        >
            <WaardelabMark className={size === 'lg' ? 'size-12' : 'size-9'} />
            <span className="flex flex-col leading-none italic">
                <span
                    className={cn(
                        'tracking-tight',
                        size === 'lg' ? 'text-[2rem]' : 'text-[1.55rem]',
                    )}
                >
                    <b className="font-bold">waarde</b>
                    <span className="font-normal">lab</span>
                </span>
                <span
                    className={cn(
                        'font-medium text-sage',
                        size === 'lg' ? 'text-sm' : 'text-[0.72rem]',
                    )}
                >
                    Rivierenland
                </span>
            </span>
        </span>
    );
}
