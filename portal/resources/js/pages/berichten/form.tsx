import { Form, Head, Link, router, usePage } from '@inertiajs/react';
import { ArrowLeft, Paperclip } from 'lucide-react';
import { useState } from 'react';
import FileRow from '@/components/file-row';
import InputError from '@/components/input-error';
import NativeSelect from '@/components/native-select';
import RecipientPicker from '@/components/recipient-picker';
import RichTextEditor from '@/components/rich-text-editor';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { create as createAbsence } from '@/routes/absences';
import { destroy as destroyAttachment, download } from '@/routes/attachments';
import { index, show, store, update } from '@/routes/posts';
import type { Category, Person, Post } from '@/types';

type Props = {
    post: Post | null;
    categories: Category[];
    people: Person[];
};

export default function PostForm({ post, categories, people }: Props) {
    const { auth } = usePage().props;
    const isNew = post === null;
    const formProps = isNew ? store.form() : update.form(post.id);
    const [categoryId, setCategoryId] = useState<number | undefined>(
        post?.category_id ??
            categories.find((c) => !c.admin_only)?.id ??
            categories[0]?.id,
    );

    const [chosenFiles, setChosenFiles] = useState<string[]>([]);

    const removeAttachment = (id: number, name: string) => {
        if (confirm(`Bijlage "${name}" verwijderen?`)) {
            router.delete(destroyAttachment(id).url, { preserveScroll: true });
        }
    };

    return (
        <>
            <Head title={isNew ? 'Nieuw bericht' : 'Bericht bewerken'} />

            <div className="mx-auto flex w-full max-w-3xl flex-col gap-6 p-4 md:p-6">
                <div>
                    <Button asChild variant="ghost" className="-ml-3">
                        <Link href={isNew ? index() : show(post.id)}>
                            <ArrowLeft />
                            Terug
                        </Link>
                    </Button>
                </div>

                <h1 className="text-3xl font-light">
                    {isNew ? 'Nieuw bericht' : 'Bericht bewerken'}
                </h1>

                <Form
                    {...formProps}
                    className="flex flex-col gap-6"
                    resetOnSuccess={['attachments[]']}
                >
                    {({ processing, errors, progress }) => (
                        <>
                            <div className="grid gap-2">
                                <Label htmlFor="title" className="text-base">
                                    Titel
                                </Label>
                                <Input
                                    id="title"
                                    name="title"
                                    required
                                    autoFocus={isNew}
                                    defaultValue={post?.title ?? ''}
                                    className="h-11 text-base"
                                />
                                <InputError message={errors.title} />
                            </div>

                            <div className="grid gap-2">
                                <Label
                                    htmlFor="category_id"
                                    className="text-base"
                                >
                                    Categorie
                                </Label>
                                <NativeSelect
                                    id="category_id"
                                    name="category_id"
                                    required
                                    value={categoryId}
                                    onChange={(event) =>
                                        setCategoryId(
                                            Number(event.target.value),
                                        )
                                    }
                                >
                                    {categories.map((category) => (
                                        <option
                                            key={category.id}
                                            value={category.id}
                                        >
                                            {category.name}
                                            {category.admin_only
                                                ? ' (alleen beheerders)'
                                                : ''}
                                        </option>
                                    ))}
                                </NativeSelect>
                                <InputError message={errors.category_id} />
                                <p className="text-sm text-muted-foreground">
                                    Iemand ziek melden? Gebruik{' '}
                                    <Link
                                        href={createAbsence()}
                                        className="font-medium text-foreground underline underline-offset-4"
                                    >
                                        Ziekmelding
                                    </Link>
                                    .
                                </p>
                            </div>

                            <RecipientPicker
                                people={people}
                                defaultSelected={post?.recipient_ids ?? []}
                                defaultPrivate={post?.is_private ?? false}
                                error={errors.recipients}
                            />

                            <div className="grid gap-2">
                                <Label htmlFor="body" className="text-base">
                                    Tekst
                                </Label>
                                <RichTextEditor
                                    id="body"
                                    name="body"
                                    defaultValue={post?.body}
                                />
                                <InputError message={errors.body} />
                            </div>

                            <div className="grid gap-2">
                                <Label
                                    htmlFor="attachments"
                                    className="text-base"
                                >
                                    {isNew
                                        ? 'Bijlagen (mag leeg blijven)'
                                        : 'Bijlagen toevoegen (mag leeg blijven)'}
                                </Label>
                                <input
                                    id="attachments"
                                    name="attachments[]"
                                    type="file"
                                    multiple
                                    className="peer sr-only"
                                    onChange={(event) =>
                                        setChosenFiles(
                                            Array.from(
                                                event.target.files ?? [],
                                            ).map((file) => file.name),
                                        )
                                    }
                                />
                                <label
                                    htmlFor="attachments"
                                    className="flex cursor-pointer flex-col gap-1 rounded-md border border-dashed bg-card p-4 peer-focus-visible:ring-2 peer-focus-visible:ring-ring hover:bg-accent"
                                >
                                    <span className="inline-flex items-center gap-2 font-medium">
                                        <Paperclip className="size-4" />
                                        {chosenFiles.length === 0
                                            ? 'Klik om bestanden te kiezen'
                                            : `${chosenFiles.length} ${chosenFiles.length === 1 ? 'bestand' : 'bestanden'} gekozen (klik om te wijzigen)`}
                                    </span>
                                    {chosenFiles.length > 0 && (
                                        <span className="text-sm break-all text-muted-foreground">
                                            {chosenFiles.join(', ')}
                                        </span>
                                    )}
                                </label>
                                <p className="text-sm text-muted-foreground">
                                    Maximaal 50 MB per bestand.
                                </p>
                                <InputError
                                    message={
                                        errors.attachments ??
                                        Object.entries(errors).find(([key]) =>
                                            key.startsWith('attachments.'),
                                        )?.[1]
                                    }
                                />
                            </div>

                            {auth.user.is_admin && (
                                <div className="flex items-center gap-3">
                                    <Checkbox
                                        id="pinned"
                                        name="pinned"
                                        value="1"
                                        defaultChecked={post?.pinned ?? false}
                                    />
                                    <Label
                                        htmlFor="pinned"
                                        className="text-base"
                                    >
                                        Vastzetten bovenaan (voor belangrijke
                                        mededelingen)
                                    </Label>
                                </div>
                            )}

                            {progress && (
                                <progress
                                    value={progress.percentage}
                                    max="100"
                                    className="w-full"
                                />
                            )}

                            <Button
                                type="submit"
                                size="lg"
                                className="h-12 text-base sm:self-start sm:justify-self-start"
                                disabled={processing}
                            >
                                {processing && <Spinner />}
                                {isNew ? 'Bericht plaatsen' : 'Opslaan'}
                            </Button>
                        </>
                    )}
                </Form>

                {!isNew && post.attachments.length > 0 && (
                    <section className="flex flex-col gap-3 border-t pt-6">
                        <h2 className="text-lg font-semibold">
                            Huidige bijlagen
                        </h2>
                        <ul className="divide-y border-y">
                            {post.attachments.map((attachment) => (
                                <FileRow
                                    key={attachment.id}
                                    file={attachment}
                                    downloadUrl={download(attachment.id).url}
                                    onDelete={() =>
                                        removeAttachment(
                                            attachment.id,
                                            attachment.name,
                                        )
                                    }
                                />
                            ))}
                        </ul>
                    </section>
                )}
            </div>
        </>
    );
}

PostForm.layout = {
    breadcrumbs: [{ title: 'Berichten', href: index() }],
};
