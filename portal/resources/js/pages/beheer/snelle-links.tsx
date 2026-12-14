import { Form, Head, router } from '@inertiajs/react';
import { ArrowDown, ArrowUp, Plus, Trash2 } from 'lucide-react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { destroy, move, store, update } from '@/routes/admin/links';

type QuickLink = { id: number; title: string; url: string };

export default function QuickLinks({ links }: { links: QuickLink[] }) {
    const remove = (link: QuickLink) => {
        if (confirm(`Link "${link.title}" verwijderen?`)) {
            router.delete(destroy(link.id).url, { preserveScroll: true });
        }
    };

    const reorder = (link: QuickLink, direction: 'up' | 'down') => {
        router.post(move(link.id).url, { direction }, { preserveScroll: true });
    };

    return (
        <>
            <Head title="Snelle links" />

            <div className="mx-auto flex w-full max-w-3xl flex-col gap-8 p-4 md:p-6">
                <div>
                    <h1 className="text-2xl font-semibold">Snelle links</h1>
                    <p className="mt-1 text-muted-foreground">
                        Deze links staan voor iedereen op de startpagina,
                        bijvoorbeeld het rooster, het handboek of de webmail.
                    </p>
                </div>

                <section>
                    <h2 className="mb-4 text-lg font-semibold">Nieuwe link</h2>
                    <Form
                        {...store.form()}
                        resetOnSuccess
                        options={{ preserveScroll: true }}
                        className="grid gap-4"
                    >
                        {({ processing, errors }) => (
                            <>
                                <div className="grid gap-2">
                                    <Label htmlFor="title">Naam</Label>
                                    <Input
                                        id="title"
                                        name="title"
                                        required
                                        placeholder="Bijvoorbeeld: Rooster"
                                        className="h-11 text-base"
                                    />
                                    <InputError message={errors.title} />
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="url">Webadres</Label>
                                    <Input
                                        id="url"
                                        name="url"
                                        required
                                        placeholder="Bijvoorbeeld: www.rooster.nl"
                                        className="h-11 text-base"
                                    />
                                    <InputError message={errors.url} />
                                </div>
                                <Button
                                    type="submit"
                                    size="lg"
                                    className="h-12 text-base sm:self-start sm:justify-self-start"
                                    disabled={processing}
                                >
                                    <Plus />
                                    Toevoegen
                                </Button>
                            </>
                        )}
                    </Form>
                </section>

                <section className="flex flex-col gap-3">
                    <h2 className="text-lg font-semibold">Huidige links</h2>
                    {links.length === 0 ? (
                        <p className="text-muted-foreground">
                            Er zijn nog geen links.
                        </p>
                    ) : (
                        <ul className="divide-y border-y">
                            {links.map((link, index) => (
                                <li key={link.id} className="py-3">
                                    <Form
                                        {...update.form(link.id)}
                                        options={{ preserveScroll: true }}
                                        className="flex flex-col gap-2 sm:flex-row sm:items-center"
                                    >
                                        {({ processing }) => (
                                            <>
                                                <Input
                                                    name="title"
                                                    aria-label="Naam"
                                                    defaultValue={link.title}
                                                    required
                                                    className="h-11 text-base sm:w-44"
                                                />
                                                <Input
                                                    name="url"
                                                    aria-label="Webadres"
                                                    defaultValue={link.url}
                                                    required
                                                    className="h-11 text-base sm:flex-1"
                                                />
                                                <div className="flex gap-1">
                                                    <Button
                                                        type="submit"
                                                        variant="outline"
                                                        disabled={processing}
                                                    >
                                                        Opslaan
                                                    </Button>
                                                    <Button
                                                        type="button"
                                                        variant="ghost"
                                                        disabled={index === 0}
                                                        onClick={() =>
                                                            reorder(link, 'up')
                                                        }
                                                        aria-label="Omhoog"
                                                        title="Omhoog"
                                                    >
                                                        <ArrowUp />
                                                    </Button>
                                                    <Button
                                                        type="button"
                                                        variant="ghost"
                                                        disabled={
                                                            index ===
                                                            links.length - 1
                                                        }
                                                        onClick={() =>
                                                            reorder(
                                                                link,
                                                                'down',
                                                            )
                                                        }
                                                        aria-label="Omlaag"
                                                        title="Omlaag"
                                                    >
                                                        <ArrowDown />
                                                    </Button>
                                                    <Button
                                                        type="button"
                                                        variant="ghost"
                                                        onClick={() =>
                                                            remove(link)
                                                        }
                                                        aria-label={`${link.title} verwijderen`}
                                                        title="Verwijderen"
                                                    >
                                                        <Trash2 />
                                                    </Button>
                                                </div>
                                            </>
                                        )}
                                    </Form>
                                </li>
                            ))}
                        </ul>
                    )}
                </section>
            </div>
        </>
    );
}
