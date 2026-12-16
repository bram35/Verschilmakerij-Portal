import { Head } from '@inertiajs/react';
import WaardelabLogo from '@/components/waardelab-logo';
import { Button } from '@/components/ui/button';

const texts: Record<number, { title: string; text: string }> = {
    403: {
        title: 'Hier mag je niet komen',
        text: 'Deze pagina is alleen voor collega’s met een andere rol. Denk je dat dit niet klopt? Vraag het een beheerder.',
    },
    404: {
        title: 'Deze pagina bestaat niet (meer)',
        text: 'Misschien is het bericht of bestand verwijderd, of is de link niet goed.',
    },
    500: {
        title: 'Er ging iets mis',
        text: 'Dat ligt niet aan jou. Probeer het over een paar minuten nog eens. Blijft het misgaan? Laat het een beheerder weten.',
    },
    503: {
        title: 'Even onderhoud',
        text: 'Het portaal wordt bijgewerkt. Probeer het over een paar minuten nog eens.',
    },
};

export default function Fout({ status }: { status: number }) {
    const { title, text } = texts[status] ?? texts[500];

    return (
        <>
            <Head title={title} />
            <div className="relative isolate flex min-h-svh flex-col items-center justify-center gap-6 bg-background p-6 text-center">
                <div className="page-backdrop" aria-hidden="true" />
                <WaardelabLogo />
                <div className="max-w-md space-y-3">
                    <h1 className="text-3xl font-light">{title}</h1>
                    <p className="text-muted-foreground">{text}</p>
                </div>
                <div className="flex flex-wrap justify-center gap-2">
                    <Button asChild size="lg">
                        <a href="/">Naar de startpagina</a>
                    </Button>
                    <Button
                        size="lg"
                        variant="outline"
                        onClick={() => window.history.back()}
                    >
                        Terug
                    </Button>
                </div>
                <p className="text-sm text-muted-foreground">
                    Foutcode {status}
                </p>
            </div>
        </>
    );
}
