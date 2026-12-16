import { Form, Head, Link } from '@inertiajs/react';
import { Ban, Pencil, UserPlus } from 'lucide-react';
import InputError from '@/components/input-error';
import PasswordInput from '@/components/password-input';
import RolePicker, { roleTitle } from '@/components/role-picker';
import type { Role } from '@/components/role-picker';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { edit, index, store } from '@/routes/admin/users';

type ListedUser = {
    id: number;
    name: string;
    email: string;
    role: Role;
    deactivated_at: string | null;
};

export default function Users({
    users,
    passwordRules,
}: {
    users: ListedUser[];
    passwordRules: string;
}) {
    return (
        <>
            <Head title="Gebruikers" />

            <div className="mx-auto flex w-full max-w-3xl flex-col gap-8 p-4 md:p-6">
                <h1 className="text-3xl font-light">Gebruikers</h1>

                <section>
                    <h2 className="mb-4 flex items-center gap-2 text-lg font-semibold">
                        <UserPlus className="size-5" />
                        Nieuw account aanmaken
                    </h2>
                    <Form
                        {...store.form()}
                        resetOnSuccess
                        options={{ preserveScroll: true }}
                        className="grid gap-4"
                    >
                        {({ processing, errors }) => (
                            <>
                                <div className="grid gap-2">
                                    <Label htmlFor="name">Naam</Label>
                                    <Input
                                        id="name"
                                        name="name"
                                        required
                                        autoComplete="off"
                                        className="h-11 text-base"
                                    />
                                    <InputError message={errors.name} />
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="email">E-mailadres</Label>
                                    <Input
                                        id="email"
                                        name="email"
                                        type="email"
                                        required
                                        autoComplete="off"
                                        className="h-11 text-base"
                                    />
                                    <InputError message={errors.email} />
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="password">Wachtwoord</Label>
                                    <PasswordInput
                                        id="password"
                                        name="password"
                                        required
                                        autoComplete="new-password"
                                        passwordrules={passwordRules}
                                        className="h-11 text-base"
                                    />
                                    <p className="text-sm text-muted-foreground">
                                        Geef dit wachtwoord zelf door aan de
                                        persoon. Er wordt geen e-mail verstuurd.
                                    </p>
                                    <InputError message={errors.password} />
                                </div>
                                <RolePicker />
                                <InputError message={errors.role} />
                                <Button
                                    type="submit"
                                    size="lg"
                                    className="h-12 text-base sm:self-start sm:justify-self-start"
                                    disabled={processing}
                                >
                                    {processing && <Spinner />}
                                    Account aanmaken
                                </Button>
                            </>
                        )}
                    </Form>
                </section>

                <section className="flex flex-col gap-3">
                    <h2 className="text-lg font-semibold">
                        Alle accounts ({users.length})
                    </h2>
                    <ul className="divide-y border-y">
                        {users.map((user) => (
                            <li
                                key={user.id}
                                className="flex items-center gap-3 py-3"
                            >
                                <div
                                    className={
                                        user.deactivated_at
                                            ? 'min-w-0 flex-1 opacity-60'
                                            : 'min-w-0 flex-1'
                                    }
                                >
                                    <p className="flex flex-wrap items-center gap-2 font-medium">
                                        {user.name}
                                        <span className="rounded-full bg-secondary px-2 py-0.5 text-xs font-semibold text-secondary-foreground">
                                            {roleTitle(user.role)}
                                        </span>
                                        {user.deactivated_at && (
                                            <span className="inline-flex items-center gap-1 rounded-full border px-2 py-0.5 text-xs font-semibold">
                                                <Ban className="size-3" />
                                                Gedeactiveerd
                                            </span>
                                        )}
                                    </p>
                                    <p className="truncate text-sm text-muted-foreground">
                                        {user.email}
                                    </p>
                                </div>
                                <Button asChild variant="outline">
                                    <Link href={edit(user.id)}>
                                        <Pencil />
                                        Bewerken
                                    </Link>
                                </Button>
                            </li>
                        ))}
                    </ul>
                </section>
            </div>
        </>
    );
}

Users.layout = {
    breadcrumbs: [{ title: 'Gebruikers', href: index() }],
};
