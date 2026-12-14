import { Form, Head, Link } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import AvgNotice from '@/components/avg-notice';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { store, update } from '@/routes/absences';
import { index, show } from '@/routes/posts';

type Absence = {
    id: number;
    name: string;
    absent_from: string;
    absent_until: string | null;
    note: string | null;
};

function today(): string {
    const now = new Date();
    const pad = (n: number) => String(n).padStart(2, '0');

    return `${now.getFullYear()}-${pad(now.getMonth() + 1)}-${pad(now.getDate())}`;
}

export default function Ziekmelding({ absence }: { absence: Absence | null }) {
    const isNew = absence === null;

    return (
        <>
            <Head title={isNew ? 'Ziekmelding' : 'Ziekmelding bewerken'} />

            <div className="mx-auto flex w-full max-w-3xl flex-col gap-6 p-4 md:p-6">
                <div>
                    <Button asChild variant="ghost" className="-ml-3">
                        <Link href={isNew ? index() : show(absence.id)}>
                            <ArrowLeft />
                            Terug
                        </Link>
                    </Button>
                </div>

                <h1 className="text-2xl font-semibold">
                    {isNew ? 'Ziekmelding doorgeven' : 'Ziekmelding bewerken'}
                </h1>

                <AvgNotice />

                <Form
                    {...(isNew ? store.form() : update.form(absence.id))}
                    className="flex flex-col gap-6"
                >
                    {({ processing, errors }) => (
                        <>
                            <div className="grid gap-2">
                                <Label htmlFor="name" className="text-base">
                                    Wie is er afwezig?
                                </Label>
                                <Input
                                    id="name"
                                    name="name"
                                    required
                                    autoFocus={isNew}
                                    defaultValue={absence?.name ?? ''}
                                    placeholder="Naam van de medewerker"
                                    className="h-11 text-base"
                                />
                                <InputError message={errors.name} />
                            </div>

                            <div className="grid gap-4 sm:grid-cols-2">
                                <div className="grid gap-2">
                                    <Label
                                        htmlFor="absent_from"
                                        className="text-base"
                                    >
                                        Eerste dag afwezig
                                    </Label>
                                    <Input
                                        id="absent_from"
                                        name="absent_from"
                                        type="date"
                                        required
                                        defaultValue={
                                            absence?.absent_from ?? today()
                                        }
                                        className="h-11 text-base"
                                    />
                                    <InputError message={errors.absent_from} />
                                </div>
                                <div className="grid gap-2">
                                    <Label
                                        htmlFor="absent_until"
                                        className="text-base"
                                    >
                                        Laatste dag afwezig
                                    </Label>
                                    <Input
                                        id="absent_until"
                                        name="absent_until"
                                        type="date"
                                        defaultValue={
                                            absence?.absent_until ?? ''
                                        }
                                        className="h-11 text-base"
                                    />
                                    <p className="text-sm text-muted-foreground">
                                        Leeg laten als dit nog niet bekend is.
                                    </p>
                                    <InputError message={errors.absent_until} />
                                </div>
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="note" className="text-base">
                                    Opmerking (mag leeg blijven)
                                </Label>
                                <Input
                                    id="note"
                                    name="note"
                                    maxLength={500}
                                    defaultValue={absence?.note ?? ''}
                                    placeholder="Bijvoorbeeld: vervanging geregeld door Anna"
                                    className="h-11 text-base"
                                />
                                <InputError message={errors.note} />
                            </div>

                            <Button
                                type="submit"
                                size="lg"
                                className="h-12 text-base sm:self-start sm:justify-self-start"
                                disabled={processing}
                            >
                                {processing && <Spinner />}
                                {isNew ? 'Ziekmelding plaatsen' : 'Opslaan'}
                            </Button>
                        </>
                    )}
                </Form>
            </div>
        </>
    );
}

Ziekmelding.layout = {
    breadcrumbs: [{ title: 'Berichten', href: index() }],
};
