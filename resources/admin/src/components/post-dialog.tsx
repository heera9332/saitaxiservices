import { useRef, useState } from 'react';
import { MediaLibrary } from '@/components/media-library';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Textarea } from '@/components/ui/textarea';
import type { Post, PostCategory } from '@/types';

type PostDialogProps = {
    type: Post['post_type'];
    post?: Post;
    categories: PostCategory[];
    pending: boolean;
    error?: string;
    onClose: () => void;
    onSave: (data: object) => Promise<boolean>;
};

function localDateTime(value?: string | null) {
    if (!value) return '';
    const date = new Date(value);
    return new Date(date.getTime() - date.getTimezoneOffset() * 60000).toISOString().slice(0, 19);
}

export function PostDialog({ type, post, categories, pending, error, onClose, onSave }: PostDialogProps) {
    const [image, setImage] = useState(post?.featured_image ?? '');
    const [choosing, setChoosing] = useState(false);
    const content = useRef<HTMLTextAreaElement>(null);

    function formatSelection(prefix: string, suffix = '') {
        const editor = content.current;
        if (!editor) return;
        const start = editor.selectionStart;
        const selected = editor.value.slice(start, editor.selectionEnd) || 'Text';
        editor.setRangeText(prefix + selected + suffix);
        editor.focus();
        editor.setSelectionRange(start + prefix.length, start + prefix.length + selected.length);
    }

    return (
        <Dialog
            open
            onOpenChange={(open) => {
                if (!open && !pending) onClose();
            }}
        >
            <DialogContent showCloseButton={!pending} className="max-h-[90dvh] overflow-y-auto sm:max-w-4xl">
                <DialogHeader>
                    <DialogTitle>
                        {post ? 'Edit' : 'Add'} {type}
                    </DialogTitle>
                    <DialogDescription>
                        {type === 'page'
                            ? 'Published pages appear in the website footer.'
                            : 'Recent posts appear in the homepage guides.'}
                    </DialogDescription>
                </DialogHeader>
                <form
                    onSubmit={async (event) => {
                        event.preventDefault();
                        const details = Object.fromEntries(new FormData(event.currentTarget));
                        const saved = await onSave({
                            ...details,
                            post_type: type,
                            featured_image: image || null,
                            published_at: details.published_at
                                ? new Date(String(details.published_at)).toISOString()
                                : null,
                        });
                        if (saved) onClose();
                    }}
                >
                    <fieldset disabled={pending} className="grid min-w-0 gap-5 text-sm sm:grid-cols-3">
                        <div className="grid content-start gap-4 sm:col-span-2">
                            <label>
                                Title
                                <Input required name="title" maxLength={200} defaultValue={post?.title} />
                            </label>
                            <label>
                                URL slug
                                <Input
                                    name="slug"
                                    maxLength={220}
                                    defaultValue={post?.slug}
                                    placeholder="Generated from the title"
                                />
                            </label>
                            <label>
                                Excerpt
                                <Textarea name="excerpt" rows={2} maxLength={1000} defaultValue={post?.excerpt ?? ''} />
                            </label>
                            <div className="grid gap-2">
                                <label htmlFor="post-content">Content (Markdown)</label>
                                <div className="flex flex-wrap gap-1">
                                    <Button
                                        type="button"
                                        size="xs"
                                        variant="outline"
                                        onClick={() => formatSelection('## ')}
                                    >
                                        Heading
                                    </Button>
                                    <Button
                                        type="button"
                                        size="xs"
                                        variant="outline"
                                        onClick={() => formatSelection('**', '**')}
                                    >
                                        Bold
                                    </Button>
                                    <Button
                                        type="button"
                                        size="xs"
                                        variant="outline"
                                        onClick={() => formatSelection('*', '*')}
                                    >
                                        Italic
                                    </Button>
                                    <Button
                                        type="button"
                                        size="xs"
                                        variant="outline"
                                        onClick={() => formatSelection('- ')}
                                    >
                                        List
                                    </Button>
                                    <Button
                                        type="button"
                                        size="xs"
                                        variant="outline"
                                        onClick={() => formatSelection('[', '](https://)')}
                                    >
                                        Link
                                    </Button>
                                </div>
                                <Textarea
                                    className="min-h-60"
                                    ref={content}
                                    id="post-content"
                                    name="content"
                                    rows={10}
                                    defaultValue={post?.content ?? ''}
                                />
                            </div>
                        </div>
                        <div className="grid min-w-0 content-start gap-4">
                            <label>
                                Status
                                <select
                                    name="status"
                                    className="block w-full rounded-md border bg-background p-2"
                                    defaultValue={post?.status ?? 'draft'}
                                >
                                    <option value="draft">Draft</option>
                                    <option value="published">Published</option>
                                    <option value="archived">Archived</option>
                                </select>
                            </label>
                            <label>
                                Publish date (local time)
                                <Input
                                    type="datetime-local"
                                    step="1"
                                    name="published_at"
                                    defaultValue={localDateTime(post?.published_at)}
                                />
                                <span className="text-xs text-muted-foreground">
                                    Choose Published and a future date to schedule.
                                </span>
                            </label>
                            <label>
                                Category
                                <select
                                    name="category_id"
                                    className="block w-full rounded-md border bg-background p-2"
                                    defaultValue={post?.category?.id ?? ''}
                                >
                                    <option value="">Uncategorized</option>
                                    {post?.category && !categories.some(({ id }) => id === post.category?.id) && (
                                        <option value={post.category.id}>{post.category.name}</option>
                                    )}
                                    {categories
                                        .filter(({ status, id }) => status === 'active' || id === post?.category?.id)
                                        .map(({ id, name }) => (
                                            <option key={id} value={id}>
                                                {name}
                                            </option>
                                        ))}
                                </select>
                            </label>
                            <div className="grid gap-2">
                                Featured image
                                {image && (
                                    <img className="max-h-40 rounded-md object-contain" src={image} alt="Featured" />
                                )}
                                <Button type="button" variant="outline" onClick={() => setChoosing(true)}>
                                    {image ? 'Change image' : 'Choose image'}
                                </Button>
                                {image && (
                                    <Button type="button" variant="ghost" onClick={() => setImage('')}>
                                        Remove image
                                    </Button>
                                )}
                            </div>
                            <label>
                                SEO title
                                <Input name="meta_title" maxLength={200} defaultValue={post?.meta_title ?? ''} />
                            </label>
                            <label>
                                Meta description
                                <Textarea
                                    name="meta_description"
                                    maxLength={500}
                                    defaultValue={post?.meta_description ?? ''}
                                />
                            </label>
                        </div>
                        {error && (
                            <p role="alert" className="text-destructive sm:col-span-3">
                                {error}
                            </p>
                        )}
                        <DialogFooter className="sm:col-span-3">
                            <DialogClose asChild>
                                <Button type="button" variant="outline">
                                    Cancel
                                </Button>
                            </DialogClose>
                            <Button>{pending ? 'Saving…' : 'Save ' + type}</Button>
                        </DialogFooter>
                    </fieldset>
                </form>
                <Dialog open={choosing} onOpenChange={setChoosing}>
                    <DialogContent className="max-h-[90dvh] overflow-y-auto sm:max-w-5xl">
                        <DialogHeader>
                            <DialogTitle>Featured image</DialogTitle>
                            <DialogDescription>Upload an image or select one from the media library.</DialogDescription>
                        </DialogHeader>
                        <MediaLibrary
                            onSelect={(url) => {
                                setImage(url);
                                setChoosing(false);
                            }}
                        />
                    </DialogContent>
                </Dialog>
            </DialogContent>
        </Dialog>
    );
}
