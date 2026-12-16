import { cn } from '@/lib/utils';

export type DayState = {
    state:
        | 'aanwezig'
        | 'afwezig'
        | 'deels-afwezig'
        | 'elders'
        | 'deels-elders'
        | 'onbekend';
    label: string | null;
};

const texts: Record<DayState['state'], string> = {
    aanwezig: 'Aanwezig',
    afwezig: 'Afwezig',
    'deels-afwezig': 'Deels afwezig',
    elders: 'Elders aan het werk',
    'deels-elders': 'Deels elders',
    onbekend: 'Onbekend',
};

export function presenceText(day: DayState): string {
    return day.label ? `${texts[day.state]} ${day.label}` : texts[day.state];
}

/** A small coloured label: aanwezig (green), afwezig (yellow), elders (sand), onbekend (grey). */
export default function PresenceBadge({
    day,
    compact = false,
}: {
    day: DayState;
    compact?: boolean;
}) {
    const style = {
        aanwezig: 'bg-primary/15 text-foreground',
        afwezig: 'bg-sign text-sign-foreground',
        'deels-afwezig':
            'border-2 border-sign bg-sign/25 text-foreground dark:bg-sign/15',
        elders: 'bg-secondary text-secondary-foreground',
        'deels-elders': 'border-2 border-secondary text-foreground',
        onbekend: 'text-muted-foreground',
    }[day.state];

    return (
        <span
            className={cn(
                'inline-flex flex-col rounded-md px-2 py-1 text-sm leading-tight font-medium',
                style,
            )}
        >
            <span>{day.state === 'onbekend' ? '–' : texts[day.state]}</span>
            {day.label && !compact && (
                <span className="text-xs font-normal">{day.label}</span>
            )}
        </span>
    );
}
