import { Form, Head, Link, router, usePage } from '@inertiajs/react';
import { ArrowLeft, Ban, CircleCheck, Trash2 } from 'lucide-react';
import InputError from '@/components/input-error';
import PasswordInput from '@/components/password-input';
import RolePicker from '@/components/role-picker';
import type { Role } from '@/components/role-picker';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import {
    activate,
    deactivate,
    destroy,
    index,
    update,
} from '@/routes/admin/users';

type EditableUser = {
    id: number;
    name: string;
    email: string;
    role: Role;
    is_active: boolean;
};

export default function EditUser({
    user,
    passwordRules,
}: {
    user: EditableUser;
    passwordRules: string;
}) {
    const { auth, errors } = usePage().props;
    const isSelf = auth.user.id === user.id;

    const remove = () => {
        if (
            confirm(
                `Weet je zeker dat je het account van ${user.name} wilt verwijderen? Ook de eigen bestanden van dit account worden verwijderd.`,
            )
        ) {
            router.delete(destroy(user.id).url);
        }
    };

    const toggleActive = () => {
        if (user.is_active) {
            if (
                confirm(
                    `${user.name} kan dan niet meer inloggen. Berichten en bestanden blijven bewaard. Doorgaan?`,
                )
            ) {
                router.post(
                    deactivate(user.id).url,
                    {},
                    { preserveScroll: true },
                );
            }
        } else {
            router.post(activate(user.id).url, {}, { preserveScroll: true });
        }
    };

    return (
        <>
            <Head title={`${user.name} bewerken`} />

            <div className="mx-auto flex w-full max-w-3xl flex-col gap-6 p-4 md:p-6">
                <div>
                    <Button asChild variant="ghost" className="-ml-3">
                        <Link href={index()}>
                            <ArrowLeft />
                            Terug naar gebruikers
                        </Link>
                    </Button>
                </div>

                <h1 className="text-3xl font-light">{user.name} bewerken</h1>

                {!user.is_active && (
                    <p className="flex items-center gap-2 rounded-lg border-2 border-dashed px-4 py-3 font-medium">
                        <Ban className="size-5 shrink-0" />
                        Dit account is gedeactiveerd en kan niet inloggen.
                    </p>
                )}

                <Form
                    {...update.form(user.id)}
                    className="grid gap-4"
                    resetOnSuccess={['password']}
                >
                    {({ processing, errors: formErrors }) => (
                        <>
                            <div className="grid gap-2">
                                <Label htmlFor="name">Naam</Label>
                                <Input
                                    id="name"
                                    name="name"
                                    required
                                    defaultValue={user.name}
                                    className="h-11 text-base"
                                />
                                <InputError message={formErrors.name} />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="email">E-mailadres</Label>
                                <Input
                                    id="email"
                                    name="email"
                                    type="email"
                                    required
                                    defaultValue={user.email}
                                    className="h-11 text-base"
                                />
                                <InputError message={formErrors.email} />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="password">
                                    Nieuw wachtwoord
                                </Label>
                                <PasswordInput
                                    id="password"
                                    name="password"
                                    autoComplete="new-password"
                                    passwordrules={passwordRules}
                                    className="h-11 text-base"
                                />
                                <p className="text-sm text-muted-foreground">
                                    Laat leeg om het wachtwoord niet te
                                    veranderen.
                                </p>
                                <InputError message={formErrors.password} />
                            </div>
                            <RolePicker
                                defaultValue={user.role}
                                disabled={isSelf}
                            />
                            {isSelf && (
                                <>
                                    <input
                                        type="hidden"
                                        name="role"
                                        value="beheerder"
                                    />
                                    <p className="text-sm text-muted-foreground">
                                        Je kunt je eigen rol niet veranderen.
                                    </p>
                                </>
                            )}
                            <InputError message={formErrors.role} />
                            <Button
                                type="submit"
                                size="lg"
                                className="h-12 text-base sm:self-start sm:justify-self-start"
                                disabled={processing}
                            >
                                {processing && <Spinner />}
                                Opslaan
                            </Button>
                        </>
                    )}
                </Form>

                {!isSelf && (
                    <section className="flex flex-col gap-4 border-t pt-6">
                        <h2 className="text-lg font-semibold">Account</h2>
                        <div className="grid gap-3 sm:grid-cols-2">
                            <div className="flex flex-col gap-2 rounded-lg border bg-card p-4">
                                <p className="font-semibold">
                                    {user.is_active
                                        ? 'Tijdelijk blokkeren'
                                        : 'Weer toegang geven'}
                                </p>
                                <p className="text-sm text-muted-foreground">
                                    {user.is_active
                                        ? 'Deze persoon kan dan niet meer inloggen. Alles blijft bewaard en je kunt het later weer activeren.'
                                        : 'Deze persoon kan dan weer inloggen met het bestaande wachtwoord.'}
                                </p>
                                <Button
                                    variant="outline"
                                    size="lg"
                                    className="mt-auto self-start"
                                    onClick={toggleActive}
                                >
                                    {user.is_active ? <Ban /> : <CircleCheck />}
                                    {user.is_active
                                        ? 'Account deactiveren'
                                        : 'Account activeren'}
                                </Button>
                            </div>
                            <div className="flex flex-col gap-2 rounded-lg border bg-card p-4">
                                <p className="font-semibold">
                                    Voorgoed verwijderen
                                </p>
                                <p className="text-sm text-muted-foreground">
                                    Het account en de eigen bestanden worden
                                    gewist. Dit kan niet ongedaan worden
                                    gemaakt.
                                </p>
                                <Button
                                    variant="destructive"
                                    size="lg"
                                    className="mt-auto self-start"
                                    onClick={remove}
                                >
                                    <Trash2 />
                                    Account verwijderen
                                </Button>
                            </div>
                        </div>
                        <InputError
                            className="mt-2"
                            message={errors.user as string | undefined}
                        />
                    </section>
                )}
            </div>
        </>
    );
}

EditUser.layout = {
    breadcrumbs: [{ title: 'Gebruikers', href: index() }],
};
