import { Form, Head, router, usePage } from '@inertiajs/react';
import { Plus, Trash2 } from 'lucide-react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { destroy, index, store, update } from '@/routes/admin/categories';
import type { Category } from '@/types';

export default function Categories({ categories }: { categories: Category[] }) {
    const { errors } = usePage().props;

    const remove = (category: Category) => {
        if (confirm(`Categorie "${category.name}" verwijderen?`)) {
            router.delete(destroy(category.id).url, { preserveScroll: true });
        }
    };

    return (
        <>
            <Head title="Categorieën" />

            <div className="mx-auto flex w-full max-w-3xl flex-col gap-8 p-4 md:p-6">
                <div>
                    <h1 className="text-2xl font-semibold">Categorieën</h1>
                    <p className="mt-1 text-muted-foreground">
                        Berichten in een categorie met "Alleen beheerders" zijn
                        onzichtbaar voor gewone gebruikers.
                    </p>
                </div>

                <section>
                    <h2 className="mb-4 text-lg font-semibold">
                        Nieuwe categorie
                    </h2>
                    <Form
                        {...store.form()}
                        resetOnSuccess
                        options={{ preserveScroll: true }}
                        className="grid gap-4"
                    >
                        {({ processing, errors: formErrors }) => (
                            <>
                                <div className="grid gap-2">
                                    <Label htmlFor="new-name">Naam</Label>
                                    <Input
                                        id="new-name"
                                        name="name"
                                        required
                                        className="h-11 text-base"
                                    />
                                    <InputError message={formErrors.name} />
                                </div>
                                <div className="flex items-center gap-3">
                                    <Checkbox
                                        id="new-admin-only"
                                        name="admin_only"
                                        value="1"
                                    />
                                    <Label htmlFor="new-admin-only">
                                        Alleen beheerders
                                    </Label>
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
                    <h2 className="text-lg font-semibold">
                        Bestaande categorieën
                    </h2>
                    <InputError
                        message={errors.category as string | undefined}
                    />
                    <ul className="divide-y border-y">
                        {categories.map((category) => (
                            <li key={category.id} className="py-3">
                                <Form
                                    {...update.form(category.id)}
                                    options={{ preserveScroll: true }}
                                    className="flex flex-col gap-3 sm:flex-row sm:items-center"
                                >
                                    {({ processing }) => (
                                        <>
                                            <Input
                                                name="name"
                                                aria-label="Naam"
                                                defaultValue={category.name}
                                                required
                                                className="h-11 text-base sm:flex-1"
                                            />
                                            <div className="flex items-center gap-2">
                                                <Checkbox
                                                    id={`admin-only-${category.id}`}
                                                    name="admin_only"
                                                    value="1"
                                                    defaultChecked={
                                                        category.admin_only
                                                    }
                                                />
                                                <Label
                                                    htmlFor={`admin-only-${category.id}`}
                                                >
                                                    Alleen beheerders
                                                </Label>
                                            </div>
                                            <span className="text-sm text-muted-foreground">
                                                {category.is_absence &&
                                                    'Ziekmeldingen · '}
                                                {category.posts_count}{' '}
                                                {category.posts_count === 1
                                                    ? 'bericht'
                                                    : 'berichten'}
                                            </span>
                                            <div className="flex gap-2">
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
                                                    onClick={() =>
                                                        remove(category)
                                                    }
                                                    aria-label={`${category.name} verwijderen`}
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
                </section>
            </div>
        </>
    );
}

Categories.layout = {
    breadcrumbs: [{ title: 'Categorieën', href: index() }],
};
