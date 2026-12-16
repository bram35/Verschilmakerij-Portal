import { Search, UsersRound } from 'lucide-react';
import { useMemo, useState } from 'react';
import InputError from '@/components/input-error';
import { Input } from '@/components/ui/input';
import { cn } from '@/lib/utils';
import type { Person } from '@/types';

type Props = {
    people: Person[];
    defaultSelected: number[];
    /** The post was meant for specific people (also when none of them are left). */
    defaultPrivate?: boolean;
    error?: string;
};

/**
 * "Wie mag dit lezen?": everyone, or only the people you tick.
 * You always see your own message, and beheerders can see every message.
 */
export default function RecipientPicker({
    people,
    defaultSelected,
    defaultPrivate = false,
    error,
}: Props) {
    const [onlySome, setOnlySome] = useState(
        defaultPrivate || defaultSelected.length > 0,
    );
    const [selected, setSelected] = useState<number[]>(defaultSelected);
    const [query, setQuery] = useState('');

    const visible = useMemo(() => {
        const q = query.trim().toLowerCase();

        return people.filter(
            (person) =>
                (person.is_active || selected.includes(person.id)) &&
                (q === '' || person.name.toLowerCase().includes(q)),
        );
    }, [people, query, selected]);

    const toggle = (id: number) =>
        setSelected((current) =>
            current.includes(id)
                ? current.filter((x) => x !== id)
                : [...current, id],
        );

    return (
        <fieldset className="grid gap-3">
            <legend className="mb-2 text-base font-medium">
                Wie mag dit lezen?
            </legend>
            <input
                type="hidden"
                name="audience"
                value={onlySome ? 'selectie' : 'iedereen'}
            />

            <div className="grid gap-2 sm:grid-cols-2">
                <Choice
                    checked={!onlySome}
                    onSelect={() => setOnlySome(false)}
                    title="Iedereen"
                    text="Iedereen die deze categorie mag zien."
                />
                <Choice
                    checked={onlySome}
                    onSelect={() => setOnlySome(true)}
                    title="Alleen bepaalde mensen"
                    text="Alleen de mensen die je hieronder aanvinkt."
                />
            </div>

            {onlySome && (
                <div className="grid gap-3 rounded-lg border bg-card p-4">
                    <p className="flex items-center gap-2 text-sm text-muted-foreground">
                        <UsersRound className="size-4" />
                        {selected.length === 0
                            ? 'Nog niemand gekozen.'
                            : `${selected.length} ${selected.length === 1 ? 'persoon' : 'personen'} gekozen.`}{' '}
                        Jij en de beheerders kunnen het altijd lezen.
                    </p>
                    {people.length > 8 && (
                        <div className="relative">
                            <Search className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" />
                            <Input
                                type="search"
                                value={query}
                                onChange={(event) =>
                                    setQuery(event.target.value)
                                }
                                placeholder="Zoek op naam"
                                aria-label="Zoek op naam"
                                className="h-11 pl-9 text-base"
                            />
                        </div>
                    )}
                    <ul className="grid max-h-72 gap-1 overflow-y-auto sm:grid-cols-2">
                        {visible.map((person) => (
                            <li key={person.id}>
                                <label className="flex cursor-pointer items-center gap-3 rounded-md px-2 py-2 hover:bg-accent">
                                    <input
                                        type="checkbox"
                                        name="recipients[]"
                                        value={person.id}
                                        checked={selected.includes(person.id)}
                                        onChange={() => toggle(person.id)}
                                        className="size-5 accent-primary"
                                    />
                                    <span className="text-base">
                                        {person.name}
                                        {!person.is_active && (
                                            <span className="text-sm text-muted-foreground">
                                                {' '}
                                                (gedeactiveerd)
                                            </span>
                                        )}
                                    </span>
                                </label>
                            </li>
                        ))}
                        {visible.length === 0 && (
                            <li className="px-2 py-2 text-sm text-muted-foreground">
                                Niemand gevonden.
                            </li>
                        )}
                    </ul>
                    <InputError message={error} />
                </div>
            )}
        </fieldset>
    );
}

function Choice({
    checked,
    onSelect,
    title,
    text,
}: {
    checked: boolean;
    onSelect: () => void;
    title: string;
    text: string;
}) {
    return (
        <label
            className={cn(
                'flex cursor-pointer items-start gap-3 rounded-lg border bg-card p-4',
                checked && 'border-2 border-primary',
            )}
        >
            <input
                type="radio"
                checked={checked}
                onChange={onSelect}
                className="mt-1 size-5 accent-primary"
            />
            <span>
                <span className="block font-semibold">{title}</span>
                <span className="text-sm text-muted-foreground">{text}</span>
            </span>
        </label>
    );
}
