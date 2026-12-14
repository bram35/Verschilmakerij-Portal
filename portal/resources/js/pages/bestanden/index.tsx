import { Form, Head, router } from '@inertiajs/react';
import { Upload } from 'lucide-react';
import FileRow from '@/components/file-row';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { formatDateTime } from '@/lib/format';
import { destroy, download, index, store } from '@/routes/files';
import type { StoredFile } from '@/types';

export default function FilesIndex({ files }: { files: StoredFile[] }) {
    const remove = (file: StoredFile) => {
        if (confirm(`"${file.name}" verwijderen?`)) {
            router.delete(destroy(file.id).url, { preserveScroll: true });
        }
    };

    return (
        <>
            <Head title="Mijn bestanden" />

            <div className="mx-auto flex w-full max-w-3xl flex-col gap-6 p-4 md:p-6">
                <div>
                    <h1 className="text-2xl font-semibold">Mijn bestanden</h1>
                    <p className="mt-1 text-muted-foreground">
                        Alleen jij kunt deze bestanden zien. Handig om iets naar
                        jezelf te sturen, bijvoorbeeld van je telefoon naar je
                        computer.
                    </p>
                </div>

                <Form
                    {...store.form()}
                    resetOnSuccess
                    options={{ preserveScroll: true }}
                    className="flex flex-col gap-3"
                >
                    {({ processing, errors, progress }) => (
                        <>
                            <label
                                htmlFor="files"
                                className="text-base font-medium"
                            >
                                1. Kies een of meer bestanden
                            </label>
                            <input
                                id="files"
                                name="files[]"
                                type="file"
                                multiple
                                required
                                className="block w-full rounded-md border border-dashed p-4 text-base file:mr-4 file:rounded-md file:border-0 file:bg-secondary file:px-4 file:py-2 file:font-medium"
                            />
                            <InputError
                                message={
                                    errors.files ??
                                    Object.entries(errors).find(([key]) =>
                                        key.startsWith('files.'),
                                    )?.[1]
                                }
                            />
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
                                {processing ? <Spinner /> : <Upload />}
                                2. Opslaan
                            </Button>
                        </>
                    )}
                </Form>

                {files.length === 0 ? (
                    <p className="py-10 text-center text-muted-foreground">
                        Je hebt nog geen bestanden.
                    </p>
                ) : (
                    <ul className="divide-y border-y">
                        {files.map((file) => (
                            <FileRow
                                key={file.id}
                                file={file}
                                extra={formatDateTime(file.created_at)}
                                downloadUrl={download(file.id).url}
                                onDelete={() => remove(file)}
                            />
                        ))}
                    </ul>
                )}
            </div>
        </>
    );
}

FilesIndex.layout = {
    breadcrumbs: [{ title: 'Mijn bestanden', href: index() }],
};
