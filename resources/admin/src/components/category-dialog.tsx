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
import type { CategoryRow } from '@/types';

type CategoryDialogProps = {
    category?: CategoryRow;
    parentId: number | null;
    rows: CategoryRow[];
    pending: boolean;
    error?: string;
    onClose: () => void;
    onSave: (changes: object) => Promise<boolean>;
};

export function CategoryDialog({ category, parentId, rows, pending, error, onClose, onSave }: CategoryDialogProps) {
    const parents = rows.filter((row) => !category || (row.id !== category.id && !row.ancestors.includes(category.id)));
    return (
        <Dialog
            open
            onOpenChange={(open) => {
                if (!open && !pending) onClose();
            }}
        >
            <DialogContent showCloseButton={!pending} className="max-h-[90dvh] overflow-y-auto">
                <DialogHeader>
                    <DialogTitle>{category ? 'Edit category' : 'Add category'}</DialogTitle>
                    <DialogDescription>
                        {category
                            ? 'Changing the parent also moves all subcategories.'
                            : 'Choose a parent to create a subcategory.'}
                    </DialogDescription>
                </DialogHeader>
                <form
                    onSubmit={async (event) => {
                        event.preventDefault();
                        const details = Object.fromEntries(new FormData(event.currentTarget));
                        if (await onSave({ ...details, parent_id: Number(details.parent_id) || null })) onClose();
                    }}
                >
                    <fieldset disabled={pending} className="grid min-w-0 gap-4 text-sm">
                        <label>
                            Name
                            <Input name="name" required maxLength={120} defaultValue={category?.name} />
                        </label>
                        <label>
                            Slug
                            <Input
                                name="slug"
                                maxLength={140}
                                defaultValue={category?.slug}
                                placeholder="Generated from the name"
                            />
                        </label>
                        <label>
                            Parent category
                            <select
                                name="parent_id"
                                defaultValue={parentId ?? ''}
                                className="block w-full rounded-md border bg-background p-2"
                            >
                                <option value="">None (top level)</option>
                                {parents.map(({ id, path }) => (
                                    <option key={id} value={id}>
                                        {path}
                                    </option>
                                ))}
                            </select>
                        </label>
                        <label>
                            Description
                            <Textarea
                                name="description"
                                rows={3}
                                maxLength={1000}
                                defaultValue={category?.description ?? ''}
                            />
                        </label>
                        <label>
                            Status
                            <select
                                name="status"
                                defaultValue={category?.status ?? 'active'}
                                className="block w-full rounded-md border bg-background p-2"
                            >
                                <option value="active">Active</option>
                                <option value="inactive">Inactive</option>
                            </select>
                        </label>
                        {error && (
                            <p role="alert" className="text-destructive">
                                {error}
                            </p>
                        )}
                        <DialogFooter>
                            <DialogClose asChild>
                                <Button type="button" variant="outline">
                                    Cancel
                                </Button>
                            </DialogClose>
                            <Button>{pending ? 'Saving…' : category ? 'Save changes' : 'Add category'}</Button>
                        </DialogFooter>
                    </fieldset>
                </form>
            </DialogContent>
        </Dialog>
    );
}
