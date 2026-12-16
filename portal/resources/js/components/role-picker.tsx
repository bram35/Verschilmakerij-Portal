import { BookOpen, PenLine, ShieldCheck } from 'lucide-react';
import type { LucideIcon } from 'lucide-react';

export type Role = 'gebruiker' | 'poster' | 'beheerder';

export const roles: {
    value: Role;
    title: string;
    text: string;
    icon: LucideIcon;
}[] = [
    {
        value: 'gebruiker',
        title: 'Gebruiker',
        text: 'Kan berichten lezen en eigen bestanden bewaren.',
        icon: BookOpen,
    },
    {
        value: 'poster',
        title: 'Poster',
        text: 'Kan ook berichten en ziekmeldingen plaatsen.',
        icon: PenLine,
    },
    {
        value: 'beheerder',
        title: 'Beheerder',
        text: 'Kan alles, ook accounts en categorieën beheren.',
        icon: ShieldCheck,
    },
];

export function roleTitle(role: Role): string {
    return roles.find((r) => r.value === role)?.title ?? role;
}

/** Three big, clear choices for the role of an account. */
export default function RolePicker({
    defaultValue = 'gebruiker',
    disabled = false,
}: {
    defaultValue?: Role;
    disabled?: boolean;
}) {
    return (
        <fieldset className="grid gap-2">
            <legend className="mb-2 text-sm font-medium">Rol</legend>
            <div className="grid gap-2 sm:grid-cols-3">
                {roles.map((role) => (
                    <label
                        key={role.value}
                        className="flex cursor-pointer items-start gap-3 rounded-lg border bg-card p-3 has-checked:border-2 has-checked:border-primary has-disabled:cursor-not-allowed has-disabled:opacity-60"
                    >
                        <input
                            type="radio"
                            name="role"
                            value={role.value}
                            defaultChecked={role.value === defaultValue}
                            disabled={disabled}
                            className="mt-1 size-5 accent-primary"
                        />
                        <span>
                            <span className="flex items-center gap-1.5 font-semibold">
                                <role.icon className="size-4" />
                                {role.title}
                            </span>
                            <span className="text-sm text-muted-foreground">
                                {role.text}
                            </span>
                        </span>
                    </label>
                ))}
            </div>
        </fieldset>
    );
}
