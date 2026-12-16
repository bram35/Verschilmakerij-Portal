import { Head, Link } from '@inertiajs/react';
import { CalendarOff, Clock } from 'lucide-react';
import PresenceBadge from '@/components/presence-badge';
import type { DayState } from '@/components/presence-badge';
import { LightLabel, TrafficLightPicker } from '@/components/traffic-light';
import type { Light } from '@/components/traffic-light';
import { Button } from '@/components/ui/button';
import { cn } from '@/lib/utils';
import { edit as calendarEdit } from '@/routes/calendar';
import { index } from '@/routes/presence';

type Person = {
    id: number;
    name: string;
    linked: boolean;
    days: DayState[];
    now: string | null;
    light: Light | null;
};

type Props = {
    days: { date: string; is_today: boolean }[];
    people: Person[];
    configured: boolean;
    myCalendarHidden: boolean;
    myLight: Light | null;
};

function dayName(date: string, isToday: boolean): string {
    if (isToday) {
        return 'Vandaag';
    }

    return new Date(`${date}T12:00:00`).toLocaleDateString('nl-NL', {
        weekday: 'short',
        day: 'numeric',
        month: 'short',
    });
}

export default function Presence({
    days,
    people,
    configured,
    myCalendarHidden,
    myLight,
}: Props) {
    const linked = people.filter((p) => p.linked || p.light);
    const notLinked = people.filter((p) => !p.linked && !p.light);

    return (
        <>
            <Head title="Wie is er?" />

            <div className="mx-auto flex w-full max-w-5xl flex-col gap-6 p-4 md:p-6">
                <div>
                    <h1 className="text-3xl font-light">Wie is er?</h1>
                    <p className="mt-1 text-muted-foreground">
                        Op basis van de Outlook-agenda's van collega's. Je ziet
                        alleen of iemand er is, niet wat iemand doet.
                    </p>
                </div>

                <section
                    aria-labelledby="stoplicht"
                    className="flex flex-col gap-3 rounded-lg border bg-card p-4"
                >
                    <h2 id="stoplicht" className="font-semibold">
                        Jouw stoplicht vandaag
                    </h2>
                    <TrafficLightPicker current={myLight} />
                    <p className="text-sm text-muted-foreground">
                        Iedereen ziet dit tot het einde van de dag. Klik
                        nogmaals om het weer uit te zetten.
                    </p>
                </section>

                {myCalendarHidden && (
                    <div className="flex flex-col gap-3 rounded-lg border-2 border-primary bg-card p-4 sm:flex-row sm:items-center">
                        <CalendarOff className="size-6 shrink-0 text-primary" />
                        <p className="flex-1">
                            Je hebt gekozen om je eigen agenda niet te tonen.
                        </p>
                        <Button asChild size="lg" variant="outline">
                            <Link href={calendarEdit()}>Wijzigen</Link>
                        </Button>
                    </div>
                )}

                {linked.length === 0 ? (
                    <p className="rounded-lg border border-dashed bg-card py-10 text-center text-muted-foreground">
                        {configured
                            ? "De agenda's worden opgehaald. Kijk over een paar minuten nog eens."
                            : 'De koppeling met Microsoft 365 is nog niet ingesteld door de beheerder.'}
                    </p>
                ) : (
                    <div className="overflow-x-auto rounded-lg border bg-card">
                        <table className="w-full min-w-[40rem] text-left">
                            <thead>
                                <tr className="border-b">
                                    <th className="px-4 py-3 font-semibold">
                                        Naam
                                    </th>
                                    {days.map((day) => (
                                        <th
                                            key={day.date}
                                            className={cn(
                                                'px-2 py-3 font-semibold first-letter:uppercase',
                                                day.is_today && 'text-primary',
                                            )}
                                        >
                                            {dayName(day.date, day.is_today)}
                                        </th>
                                    ))}
                                </tr>
                            </thead>
                            <tbody className="divide-y">
                                {linked.map((person) => (
                                    <tr key={person.id}>
                                        <td className="px-4 py-3 align-top">
                                            <p className="font-medium">
                                                {person.name}
                                            </p>
                                            {person.light && (
                                                <p>
                                                    <LightLabel
                                                        light={person.light}
                                                    />
                                                </p>
                                            )}
                                            {person.now && (
                                                <p className="inline-flex items-center gap-1 text-sm text-muted-foreground">
                                                    <Clock className="size-3.5" />
                                                    {person.now}
                                                </p>
                                            )}
                                        </td>
                                        {person.days.map((day, i) => (
                                            <td
                                                key={days[i].date}
                                                className="px-2 py-3 align-top"
                                            >
                                                <PresenceBadge day={day} />
                                            </td>
                                        ))}
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                )}

                {notLinked.length > 0 && (
                    <p className="flex items-start gap-2 text-sm text-muted-foreground">
                        <CalendarOff className="mt-0.5 size-4 shrink-0" />
                        Onbekend: {notLinked.map((p) => p.name).join(', ')}.
                    </p>
                )}
            </div>
        </>
    );
}

Presence.layout = {
    breadcrumbs: [{ title: 'Wie is er?', href: index() }],
};
