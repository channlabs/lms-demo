import { Placeholder } from '@tiptap/extensions';
import type { Editor } from '@tiptap/react';
import { EditorContent, useEditor, useEditorState } from '@tiptap/react';
import StarterKit from '@tiptap/starter-kit';
import type { LucideIcon } from 'lucide-react';
import {
    Bold,
    Code,
    Heading2,
    Heading3,
    Italic,
    List,
    ListOrdered,
    Quote,
    Redo2,
    Strikethrough,
    Underline,
    Undo2,
} from 'lucide-react';
import { useState } from 'react';
import { richTextContentClassName } from '@/components/lms/rich-text-content';
import { Separator } from '@/components/ui/separator';
import { Toggle } from '@/components/ui/toggle';
import { cn } from '@/lib/utils';

type RichTextEditorProps = {
    id?: string;
    /** Submitted through a hidden input, so it works inside Inertia's `<Form>`. */
    name?: string;
    defaultValue?: string | null;
    onChange?: (html: string) => void;
    placeholder?: string;
    invalid?: boolean;
    className?: string;
};

export function RichTextEditor({
    id,
    name,
    defaultValue,
    onChange,
    placeholder = 'Write content here...',
    invalid = false,
    className,
}: RichTextEditorProps) {
    const [html, setHtml] = useState(defaultValue ?? '');

    const editor = useEditor({
        immediatelyRender: false,
        extensions: [
            StarterKit.configure({
                heading: { levels: [2, 3] },
                link: { openOnClick: false },
            }),
            Placeholder.configure({ placeholder }),
        ],
        content: defaultValue ?? '',
        editorProps: {
            attributes: {
                ...(id ? { id } : {}),
                'aria-invalid': invalid ? 'true' : 'false',
                class: cn(
                    richTextContentClassName,
                    'min-h-40 px-3 py-2 focus:outline-none',
                ),
            },
        },
        onUpdate: ({ editor: current }) => {
            const next = current.isEmpty ? '' : current.getHTML();
            setHtml(next);
            onChange?.(next);
        },
    });

    return (
        <div
            className={cn(
                'border border-input bg-transparent shadow-xs focus-within:border-ring focus-within:ring-[3px] focus-within:ring-ring/50',
                invalid && 'border-destructive ring-destructive/20',
                className,
            )}
        >
            {editor && <Toolbar editor={editor} />}
            <EditorContent
                editor={editor}
                className="[&_.is-editor-empty:first-child::before]:pointer-events-none [&_.is-editor-empty:first-child::before]:float-left [&_.is-editor-empty:first-child::before]:h-0 [&_.is-editor-empty:first-child::before]:text-muted-foreground [&_.is-editor-empty:first-child::before]:content-[attr(data-placeholder)]"
            />
            {name && <input type="hidden" name={name} value={html} />}
        </div>
    );
}

type ToolbarItem = {
    label: string;
    icon: LucideIcon;
    isActive: boolean;
    run: () => void;
};

function Toolbar({ editor }: { editor: Editor }) {
    const state = useEditorState({
        editor,
        selector: ({ editor: current }) => ({
            bold: current.isActive('bold'),
            italic: current.isActive('italic'),
            underline: current.isActive('underline'),
            strike: current.isActive('strike'),
            heading2: current.isActive('heading', { level: 2 }),
            heading3: current.isActive('heading', { level: 3 }),
            bulletList: current.isActive('bulletList'),
            orderedList: current.isActive('orderedList'),
            blockquote: current.isActive('blockquote'),
            codeBlock: current.isActive('codeBlock'),
            canUndo: current.can().undo(),
            canRedo: current.can().redo(),
        }),
    });

    const chain = () => editor.chain().focus();

    const groups: ToolbarItem[][] = [
        [
            {
                label: 'Bold',
                icon: Bold,
                isActive: state.bold,
                run: () => chain().toggleBold().run(),
            },
            {
                label: 'Italic',
                icon: Italic,
                isActive: state.italic,
                run: () => chain().toggleItalic().run(),
            },
            {
                label: 'Underline',
                icon: Underline,
                isActive: state.underline,
                run: () => chain().toggleUnderline().run(),
            },
            {
                label: 'Strikethrough',
                icon: Strikethrough,
                isActive: state.strike,
                run: () => chain().toggleStrike().run(),
            },
        ],
        [
            {
                label: 'Heading 2',
                icon: Heading2,
                isActive: state.heading2,
                run: () => chain().toggleHeading({ level: 2 }).run(),
            },
            {
                label: 'Heading 3',
                icon: Heading3,
                isActive: state.heading3,
                run: () => chain().toggleHeading({ level: 3 }).run(),
            },
        ],
        [
            {
                label: 'Bullet list',
                icon: List,
                isActive: state.bulletList,
                run: () => chain().toggleBulletList().run(),
            },
            {
                label: 'Numbered list',
                icon: ListOrdered,
                isActive: state.orderedList,
                run: () => chain().toggleOrderedList().run(),
            },
            {
                label: 'Quote',
                icon: Quote,
                isActive: state.blockquote,
                run: () => chain().toggleBlockquote().run(),
            },
            {
                label: 'Code block',
                icon: Code,
                isActive: state.codeBlock,
                run: () => chain().toggleCodeBlock().run(),
            },
        ],
    ];

    return (
        <div className="flex flex-wrap items-center gap-1 border-b p-1">
            {groups.map((items, index) => (
                <div key={index} className="flex items-center gap-1">
                    {index > 0 && (
                        <Separator
                            orientation="vertical"
                            className="mx-1 h-6"
                        />
                    )}
                    {items.map((item) => (
                        <Toggle
                            key={item.label}
                            size="sm"
                            type="button"
                            aria-label={item.label}
                            title={item.label}
                            pressed={item.isActive}
                            onPressedChange={item.run}
                        >
                            <item.icon />
                        </Toggle>
                    ))}
                </div>
            ))}
            <div className="ml-auto flex items-center gap-1">
                <Toggle
                    size="sm"
                    type="button"
                    aria-label="Undo"
                    title="Undo"
                    pressed={false}
                    disabled={!state.canUndo}
                    onPressedChange={() => chain().undo().run()}
                >
                    <Undo2 />
                </Toggle>
                <Toggle
                    size="sm"
                    type="button"
                    aria-label="Redo"
                    title="Redo"
                    pressed={false}
                    disabled={!state.canRedo}
                    onPressedChange={() => chain().redo().run()}
                >
                    <Redo2 />
                </Toggle>
            </div>
        </div>
    );
}
