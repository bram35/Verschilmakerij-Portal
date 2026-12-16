import { Head, router } from '@inertiajs/react';
import { CalendarCheck, CalendarOff, CircleAlert, Info } from 'lucide-react';
import { useState } from 'react';
import Heading from '@/components/heading';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { formatDateTime } from '@/lib/format';
import { edit, update } from '@/routes/calendar';

type Props = {
    configured: boolean;
    hidden: boolean;
    syncedAt: string | null;
    error: string | null;
};

export default function Agenda({ configured, hidden, syncedAt, error }: Props) {
    const [processing, setProcessing] = useState(false);

    const setHidden = (value: boolean) => {
        router.put(
            update().url,
            { hidden: value },
            {
                preserveScroll: true,
                onStart: () => setProcessing(true),
                onFinish: () => setProcessing(false),
            },
        );
    };

    return (
        <>
            <Head title="Agenda" />

            <h1 className="sr-only">Agenda</h1>

            <div className="space-y-6">
                <Heading
                    variant="small"
                    title="Agenda"
                    description="Laat collega's onder 'Wie is er?' zien wanneer je er bent"
                />

                {!configured && (
                    <div className="flex items-start gap-3 rounded-lg border bg-card p-4">
                        <Info className="mt-0.5 size-5 shrink-0 text-muted-foreground" />
                        <p className="text-sm">
                            De koppeling met Microsoft 365 is nog niet ingesteld
                            door de beheerder. Je hoeft zelf niets te doen.
                        </p>
                    </div>
                )}

                {hidden ? (
                    <div className="flex flex-col gap-3 rounded-lg border bg-card p-4">
                        <p className="flex items-center gap-2 font-semibold">
                            <CalendarOff className="size-5 text-muted-foreground" />
                            Je agenda wordt niet getoond
                        </p>
                        <p className="text-sm text-muted-foreground">
                            Collega's zien bij jou "onbekend". Er wordt niets
                            uit je agenda bewaard.
                        </p>
                        <div>
                            <Button
                                size="lg"
                                disabled={processing}
                                onClick={() => setHidden(false)}
                            >
                                {processing && <Spinner />}
                                Wel tonen
                            </Button>
                        </div>
                    </div>
                ) : (
                    <div className="flex flex-col gap-3 rounded-lg border-2 border-primary bg-card p-4">
                        <p className="flex items-center gap-2 font-semibold">
                            <CalendarCheck className="size-5 text-primary" />
                            Je agenda wordt getoond
                        </p>
                        {error ? (
                            <p className="flex items-start gap-2 text-sm text-destructive">
                                <CircleAlert className="mt-0.5 size-4 shrink-0" />
                                {error}
                            </p>
                        ) : (
                            configured && (
                                <p className="text-sm text-muted-foreground">
                                    {syncedAt
                                        ? `Laatst bijgewerkt: ${formatDateTime(syncedAt)}. Dit gebeurt vanzelf.`
                                        : 'Wordt binnen een kwartier vanzelf opgehaald.'}
                                </p>
                            )
                        )}
                        <div>
                            <Button
                                variant="outline"
                                disabled={processing}
                                onClick={() => setHidden(true)}
                            >
                                {processing && <Spinner />}
                                Niet tonen
                            </Button>
                        </div>
                    </div>
                )}

                <p className="text-sm text-muted-foreground">
                    Het portaal leest uit je Outlook-agenda alleen of je bezet,
                    afwezig of ergens anders aan het werk bent. Onderwerpen,
                    plaatsen en deelnemers van afspraken worden nooit gelezen of
                    bewaard.
                </p>
            </div>
        </>
    );
}

Agenda.layout = {
    breadcrumbs: [{ title: 'Agenda', href: edit() }],
};
