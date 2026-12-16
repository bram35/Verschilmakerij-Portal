import { router } from '@inertiajs/react';
import { cn } from '@/lib/utils';
import { update } from '@/routes/light';

export type Light = 'groen' | 'oranje' | 'rood';

export const lights: Light[] = ['groen', 'oranje', 'rood'];

export const lightTexts: Record<Light, string> = {
    groen: 'Kom maar langs',
    oranje: 'Druk, liever even niet',
    rood: 'Niet storen',
};

const dotColors: Record<Light, string> = {
    groen: 'bg-green-600 dark:bg-green-500',
    oranje: 'bg-amber-500 dark:bg-amber-400',
    rood: 'bg-red-600 dark:bg-red-500',
};

export function LightDot({
    light,
    className,
}: {
    light: Light;
    className?: string;
}) {
    return (
        <span
            aria-hidden="true"
            className={cn(
                'inline-block size-3 shrink-0 rounded-full ring-2 ring-background',
                dotColors[light],
                className,
            )}
        />
    );
}

/** A coloured dot with its meaning, e.g. "● Niet storen". */
export function LightLabel({ light }: { light: Light }) {
    return (
        <span className="inline-flex items-center gap-1.5 text-sm font-medium">
            <LightDot light={light} />
            {lightTexts[light]}
        </span>
    );
}

/** Three big buttons to pick your own stoplicht for today. Clicking the chosen one again turns it off. */
export function TrafficLightPicker({ current }: { current: Light | null }) {
    const pick = (light: Light) => {
        router.put(
            update().url,
            { light: current === light ? null : light },
            { preserveScroll: true },
        );
    };

    return (
        <div
            className="flex flex-wrap gap-2"
            role="group"
            aria-label="Jouw stoplicht"
        >
            {lights.map((light) => (
                <button
                    key={light}
                    type="button"
                    aria-pressed={current === light}
                    onClick={() => pick(light)}
                    className={cn(
                        'inline-flex min-h-11 items-center gap-2 rounded-full border-2 bg-card px-4 py-2 text-sm font-medium transition-colors hover:bg-accent',
                        current === light
                            ? 'border-foreground'
                            : 'border-input text-muted-foreground',
                    )}
                >
                    <LightDot light={light} className="size-4" />
                    {lightTexts[light]}
                </button>
            ))}
        </div>
    );
}
