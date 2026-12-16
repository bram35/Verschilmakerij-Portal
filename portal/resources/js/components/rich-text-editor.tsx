import { EditorContent, useEditor, useEditorState } from '@tiptap/react';
import StarterKit from '@tiptap/starter-kit';
import {
    Bold,
    Heading2,
    Italic,
    Link as LinkIcon,
    List,
    ListOrdered,
    Quote,
    Redo,
    Underline,
    Undo,
} from 'lucide-react';
import type { ReactNode } from 'react';
import { useState } from 'react';
import { cn } from '@/lib/utils';

type Props = {
    id?: string;
    name: string;
    defaultValue?: string | null;
};

/**
 * A deliberately small editor: bold, italic, underline, a heading, lists,
 * a quote and links. The HTML is cleaned again on the server.
 */
export default function RichTextEditor({ id, name, defaultValue }: Props) {
    const [html, setHtml] = useState(defaultValue ?? '');

    const editor = useEditor({
        extensions: [
            StarterKit.configure({
                heading: { levels: [2, 3] },
                code: false,
                codeBlock: false,
                horizontalRule: false,
                strike: false,
                link: {
                    openOnClick: false,
                    autolink: true,
                    protocols: ['mailto'],
                    defaultProtocol: 'https',
                },
            }),
        ],
        content: defaultValue ?? '',
        immediatelyRender: false,
        editorProps: {
            attributes: {
                ...(id ? { id } : {}),
                class: 'rich-text min-h-48 px-3 py-2 text-base outline-none',
            },
        },
        onUpdate: ({ editor }) => setHtml(editor.getHTML()),
    });

    const state = useEditorState({
        editor,
        selector: ({ editor }) => ({
            bold: editor?.isActive('bold') ?? false,
            italic: editor?.isActive('italic') ?? false,
            underline: editor?.isActive('underline') ?? false,
            heading: editor?.isActive('heading', { level: 2 }) ?? false,
            bulletList: editor?.isActive('bulletList') ?? false,
            orderedList: editor?.isActive('orderedList') ?? false,
            blockquote: editor?.isActive('blockquote') ?? false,
            link: editor?.isActive('link') ?? false,
        }),
    });

    const setLink = () => {
        if (!editor) {
            return;
        }

        if (editor.isActive('link')) {
            editor.chain().focus().unsetLink().run();

            return;
        }

        const url = window.prompt('Plak het webadres (bijv. https://...)');

        if (url) {
            editor
                .chain()
                .focus()
                .extendMarkRange('link')
                .setLink({ href: url })
                .run();
        }
    };

    return (
        <div className="rounded-md border border-input bg-card shadow-xs focus-within:border-ring focus-within:ring-[3px] focus-within:ring-ring/50">
            <div
                role="toolbar"
                aria-label="Opmaak"
                className="flex flex-wrap gap-0.5 border-b p-1"
            >
                <ToolbarButton
                    label="Vet"
                    active={state?.bold}
                    onClick={() => editor?.chain().focus().toggleBold().run()}
                >
                    <Bold />
                </ToolbarButton>
                <ToolbarButton
                    label="Schuin"
                    active={state?.italic}
                    onClick={() => editor?.chain().focus().toggleItalic().run()}
                >
                    <Italic />
                </ToolbarButton>
                <ToolbarButton
                    label="Onderstreept"
                    active={state?.underline}
                    onClick={() =>
                        editor?.chain().focus().toggleUnderline().run()
                    }
                >
                    <Underline />
                </ToolbarButton>
                <ToolbarButton
                    label="Kopje"
                    active={state?.heading}
                    onClick={() =>
                        editor
                            ?.chain()
                            .focus()
                            .toggleHeading({ level: 2 })
                            .run()
                    }
                >
                    <Heading2 />
                </ToolbarButton>
                <ToolbarButton
                    label="Opsomming"
                    active={state?.bulletList}
                    onClick={() =>
                        editor?.chain().focus().toggleBulletList().run()
                    }
                >
                    <List />
                </ToolbarButton>
                <ToolbarButton
                    label="Genummerde lijst"
                    active={state?.orderedList}
                    onClick={() =>
                        editor?.chain().focus().toggleOrderedList().run()
                    }
                >
                    <ListOrdered />
                </ToolbarButton>
                <ToolbarButton
                    label="Citaat"
                    active={state?.blockquote}
                    onClick={() =>
                        editor?.chain().focus().toggleBlockquote().run()
                    }
                >
                    <Quote />
                </ToolbarButton>
                <ToolbarButton
                    label={state?.link ? 'Link weghalen' : 'Link toevoegen'}
                    active={state?.link}
                    onClick={setLink}
                >
                    <LinkIcon />
                </ToolbarButton>
                <span className="mx-1 w-px bg-border" />
                <ToolbarButton
                    label="Ongedaan maken"
                    onClick={() => editor?.chain().focus().undo().run()}
                >
                    <Undo />
                </ToolbarButton>
                <ToolbarButton
                    label="Opnieuw"
                    onClick={() => editor?.chain().focus().redo().run()}
                >
                    <Redo />
                </ToolbarButton>
            </div>
            <EditorContent editor={editor} />
            <input type="hidden" name={name} value={html} />
        </div>
    );
}

function ToolbarButton({
    label,
    active = false,
    onClick,
    children,
}: {
    label: string;
    active?: boolean;
    onClick: () => void;
    children: ReactNode;
}) {
    return (
        <button
            type="button"
            title={label}
            aria-label={label}
            aria-pressed={active}
            // Keep the cursor in the editor when a button is clicked.
            onMouseDown={(event) => event.preventDefault()}
            onClick={onClick}
            className={cn(
                'inline-flex size-9 items-center justify-center rounded-md text-muted-foreground hover:bg-accent hover:text-foreground [&_svg]:size-4',
                active && 'bg-accent text-foreground',
            )}
        >
            {children}
        </button>
    );
}
