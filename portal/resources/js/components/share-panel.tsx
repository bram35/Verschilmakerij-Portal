import { router } from '@inertiajs/react';
import { Search } from 'lucide-react';
import { useMemo, useState } from 'react';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Spinner } from '@/components/ui/spinner';
import { share } from '@/routes/files';
import type { Person } from '@/types';

/**
 * Tick the colleagues who may download this file.
 */
export default function SharePanel({
    fileId,
    people,
    sharedWith,
    onDone,
}: {
    fileId: number;
    people: Person[];
    sharedWith: number[];
    onDone: () => void;
}) {
    const [selected, setSelected] = useState<number[]>(sharedWith);
    const [query, setQuery] = useState('');
    const [saving, setSaving] = useState(false);

    const visible = useMemo(() => {
        const q = query.trim().toLowerCase();

        return people.filter(
            (person) => q === '' || person.name.toLowerCase().includes(q),
        );
    }, [people, query]);

    const toggle = (id: number) =>
        setSelected((current) =>
            current.includes(id)
                ? current.filter((x) => x !== id)
                : [...current, id],
        );

    const save = () => {
        setSaving(true);
        router.put(
            share(fileId).url,
            { users: selected },
            {
                preserveScroll: true,
                onFinish: () => setSaving(false),
                onSuccess: onDone,
            },
        );
    };

    return (
        <div className="flex flex-col gap-3 rounded-lg border bg-card p-4">
            <p className="font-semibold">Wie mag dit bestand downloaden?</p>
            {people.length > 8 && (
                <div className="relative">
                    <Search className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" />
                    <Input
                        type="search"
                        value={query}
                        onChange={(event) => setQuery(event.target.value)}
                        placeholder="Zoek op naam"
                        aria-label="Zoek op naam"
                        className="h-11 pl-9 text-base"
                    />
                </div>
            )}
            <ul className="grid max-h-64 gap-1 overflow-y-auto sm:grid-cols-2">
                {visible.map((person) => (
                    <li key={person.id}>
                        <label className="flex cursor-pointer items-center gap-3 rounded-md px-2 py-2 hover:bg-accent">
                            <input
                                type="checkbox"
                                checked={selected.includes(person.id)}
                                onChange={() => toggle(person.id)}
                                className="size-5 accent-primary"
                            />
                            <span className="text-base">{person.name}</span>
                        </label>
                    </li>
                ))}
                {visible.length === 0 && (
                    <li className="px-2 py-2 text-sm text-muted-foreground">
                        Niemand gevonden.
                    </li>
                )}
            </ul>
            <p className="text-sm text-muted-foreground">
                {selected.length === 0
                    ? 'Niemand aangevinkt: alleen jij kunt het bestand zien.'
                    : selected.length === 1
                      ? '1 persoon kan het bestand downloaden.'
                      : `${selected.length} personen kunnen het bestand downloaden.`}
            </p>
            <div className="flex flex-wrap gap-2">
                <Button
                    type="button"
                    size="lg"
                    onClick={save}
                    disabled={saving}
                >
                    {saving && <Spinner />}
                    Opslaan
                </Button>
                <Button
                    type="button"
                    size="lg"
                    variant="ghost"
                    onClick={onDone}
                >
                    Annuleren
                </Button>
            </div>
        </div>
    );
}
