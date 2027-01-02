import { useEffect, useState } from 'react';
import { EditorContent, useEditor } from '@tiptap/react';
import { StarterKit } from '@tiptap/starter-kit';
import { Markdown } from '@tiptap/markdown';
import { Image } from '@tiptap/extension-image';
import {
    Bold,
    Italic,
    Heading2,
    Heading3,
    List,
    ListOrdered,
    Quote,
    Link,
    ImagePlus,
    Undo2,
    Redo2,
    Unlink,
} from 'lucide-react';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { MediaLibrary } from '@/components/media-library';

export function PostEditor({ content, pending }: { content: string; pending: boolean }) {
    const [choosing, setChoosing] = useState(false);
    const [markdown, setMarkdown] = useState(content);
    const editor = useEditor({
        extensions: [
            StarterKit.configure({
                heading: { levels: [2, 3] },
                link: { openOnClick: false, defaultProtocol: 'https' },
                underline: false,
                strike: false,
            }),
            Image,
            Markdown,
        ],
        content,
        contentType: 'markdown',
        shouldRerenderOnTransaction: true,
        editorProps: {
            attributes: {
                'aria-label': 'Content',
                role: 'textbox',
                'aria-multiline': 'true',
                class: 'min-h-64 p-3 outline-none',
            },
        },
        onUpdate: ({ editor }) => setMarkdown(editor.getMarkdown()),
    });
    useEffect(() => {
        editor?.setEditable(!pending, false);
    }, [editor, pending]);

    if (!editor) return null;

    function editLink() {
        if (!editor) return;
        const url = window.prompt('Link URL', editor.getAttributes('link').href ?? 'https://')?.trim();
        if (url === undefined) return;
        const chain = editor.chain().focus().extendMarkRange('link');
        if (!url) chain.unsetLink().run();
        else chain.setLink({ href: url }).run();
    }

    const tools = [
        {
            label: 'Heading 2',
            Icon: Heading2,
            active: editor.isActive('heading', { level: 2 }),
            run: () => editor.chain().focus().toggleHeading({ level: 2 }).run(),
        },
        {
            label: 'Heading 3',
            Icon: Heading3,
            active: editor.isActive('heading', { level: 3 }),
            run: () => editor.chain().focus().toggleHeading({ level: 3 }).run(),
        },
        {
            label: 'Bold',
            Icon: Bold,
            active: editor.isActive('bold'),
            run: () => editor.chain().focus().toggleBold().run(),
        },
        {
            label: 'Italic',
            Icon: Italic,
            active: editor.isActive('italic'),
            run: () => editor.chain().focus().toggleItalic().run(),
        },
        {
            label: 'Bulleted list',
            Icon: List,
            active: editor.isActive('bulletList'),
            run: () => editor.chain().focus().toggleBulletList().run(),
        },
        {
            label: 'Numbered list',
            Icon: ListOrdered,
            active: editor.isActive('orderedList'),
            run: () => editor.chain().focus().toggleOrderedList().run(),
        },
        {
            label: 'Quote',
            Icon: Quote,
            active: editor.isActive('blockquote'),
            run: () => editor.chain().focus().toggleBlockquote().run(),
        },
        {
            label: 'Edit link',
            Icon: Link,
            active: editor.isActive('link'),
            disabled: editor.state.selection.empty && !editor.isActive('link'),
            run: editLink,
        },
        {
            label: 'Remove link',
            Icon: Unlink,
            disabled: !editor.isActive('link'),
            run: () => editor.chain().focus().unsetLink().run(),
        },
        { label: 'Insert image', Icon: ImagePlus, run: () => setChoosing(true) },
        { label: 'Undo', Icon: Undo2, disabled: !editor.can().undo(), run: () => editor.chain().focus().undo().run() },
        { label: 'Redo', Icon: Redo2, disabled: !editor.can().redo(), run: () => editor.chain().focus().redo().run() },
    ];

    return (
        <div className="grid min-w-0 gap-2">
            Content
            <input type="hidden" name="content" value={markdown} />
            <div className="min-w-0 rounded-md border border-input shadow-xs focus-within:ring-2 focus-within:ring-ring">
                <div role="group" aria-label="Formatting" className="flex flex-wrap gap-1 border-b bg-muted/40 p-1">
                    {tools.map(({ label, Icon, active, disabled, run }) => (
                        <Button
                            key={label}
                            type="button"
                            variant={active ? 'default' : 'ghost'}
                            size="icon-sm"
                            title={label}
                            aria-label={label}
                            aria-pressed={active}
                            disabled={disabled}
                            onMouseDown={(event) => event.preventDefault()}
                            onClick={run}
                        >
                            <Icon />
                        </Button>
                    ))}
                </div>
                <EditorContent
                    editor={editor}
                    className="wrap-anywhere leading-6 [&_p]:my-2 [&_a]:text-primary [&_a]:underline [&_h2]:text-2xl [&_h2]:font-bold [&_h3]:text-xl [&_h3]:font-semibold [&_ol]:list-decimal [&_ol]:pl-6 [&_ul]:list-disc [&_ul]:pl-6 [&_blockquote]:border-l-4 [&_blockquote]:pl-4 [&_blockquote]:italic [&_pre]:overflow-auto"
                />
            </div>
            <Dialog open={choosing} onOpenChange={setChoosing}>
                <DialogContent className="max-h-[90dvh] overflow-y-auto sm:max-w-5xl">
                    <DialogHeader>
                        <DialogTitle>Insert image</DialogTitle>
                        <DialogDescription>Upload or select an image to insert into the content.</DialogDescription>
                    </DialogHeader>
                    <MediaLibrary
                        onSelect={(src) => {
                            editor.chain().focus().setImage({ src }).run();
                            setChoosing(false);
                        }}
                    />
                </DialogContent>
            </Dialog>
        </div>
    );
}
