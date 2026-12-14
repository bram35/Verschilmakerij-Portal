import { Form, Head, Link, router, usePage } from '@inertiajs/react';
import { ArrowLeft, Trash2 } from 'lucide-react';
import InputError from '@/components/input-error';
import PasswordInput from '@/components/password-input';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { destroy, index, update } from '@/routes/admin/users';

type EditableUser = {
    id: number;
    name: string;
    email: string;
    is_admin: boolean;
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

                <h1 className="text-2xl font-semibold">{user.name} bewerken</h1>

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
                            <div className="flex items-center gap-3">
                                <Checkbox
                                    id="is_admin"
                                    name="is_admin"
                                    value="1"
                                    defaultChecked={user.is_admin}
                                    disabled={isSelf}
                                />
                                <Label htmlFor="is_admin">
                                    Beheerder (mag berichten plaatsen en
                                    accounts beheren)
                                </Label>
                            </div>
                            {isSelf && (
                                <>
                                    <input
                                        type="hidden"
                                        name="is_admin"
                                        value="1"
                                    />
                                    <p className="text-sm text-muted-foreground">
                                        Je kunt jezelf geen gewone gebruiker
                                        maken.
                                    </p>
                                </>
                            )}
                            <InputError message={formErrors.is_admin} />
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
                    <div className="border-t pt-6">
                        <Button
                            variant="destructive"
                            size="lg"
                            onClick={remove}
                        >
                            <Trash2 />
                            Account verwijderen
                        </Button>
                        <InputError
                            className="mt-2"
                            message={errors.user as string | undefined}
                        />
                    </div>
                )}
            </div>
        </>
    );
}

EditUser.layout = {
    breadcrumbs: [{ title: 'Gebruikers', href: index() }],
};
