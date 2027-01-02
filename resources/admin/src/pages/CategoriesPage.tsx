import { useState } from 'react';
import { ChevronDown, ChevronRight, FolderPlus } from 'lucide-react';
import { AdminPage } from '@/components/admin-page';
import { CategoryDialog } from '@/components/category-dialog';
import { StatusBadge } from '@/components/status-badge';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { useAdminMutation } from '@/hooks/use-admin-api';
import { useCategories } from '@/hooks/use-categories';
import type { CategoryRow } from '@/types';

type Editor = { category?: CategoryRow; parentId: number | null };

export default function CategoriesPage() {
    const { rows, error, loading } = useCategories();
    const { mutation, write } = useAdminMutation();
    const [editing, setEditing] = useState<Editor | null>(null);
    const [search, setSearch] = useState('');
    const [collapsed, setCollapsed] = useState<number[]>([]);
    const term = search.trim().toLowerCase();
    const visible = rows.filter((row) =>
        term
            ? [row.path, row.slug, row.description].some((field) => field?.toLowerCase().includes(term))
            : !row.ancestors.some((id) => collapsed.includes(id)),
    );

    function openEditor(editor: Editor) {
        mutation.reset();
        setEditing(editor);
    }

    function remove(category: CategoryRow) {
        const warning = [
            'Delete “' + category.path + '”?',
            category.hasChildren && 'Direct subcategories will move to the top level.',
            category.posts_count > 0 && 'Assigned posts and pages will become uncategorized.',
        ]
            .filter(Boolean)
            .join(' ');
        if (window.confirm(warning)) void write('categories/' + category.id, {}, 'DELETE');
    }

    return (
        <AdminPage
            title="Categories"
            pending={mutation.isPending}
            loading={loading}
            error={error?.message || (!editing ? mutation.error?.message : undefined)}
            actions={
                <Button disabled={loading || !!error} onClick={() => openEditor({ parentId: null })}>
                    Add category
                </Button>
            }
        >
            <Card className="min-w-0 overflow-hidden">
                <div className="flex items-center justify-between gap-3 border-b p-4">
                    <Input
                        type="search"
                        aria-label="Search categories"
                        placeholder="Search categories"
                        className="max-w-sm"
                        value={search}
                        onChange={(event) => setSearch(event.target.value)}
                    />
                    {!term && collapsed.length > 0 && (
                        <Button variant="outline" size="sm" onClick={() => setCollapsed([])}>
                            Expand all
                        </Button>
                    )}
                </div>
                <Table>
                    <TableHeader>
                        <TableRow>
                            <TableHead>Category</TableHead>
                            <TableHead>Status</TableHead>
                            <TableHead>Posts and pages</TableHead>
                            <TableHead className="text-right">Actions</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        {visible.map((row) => {
                            const closed = collapsed.includes(row.id);
                            return (
                                <TableRow key={row.id}>
                                    <TableCell>
                                        <div
                                            className="flex items-center gap-2"
                                            style={{ paddingLeft: term ? 0 : row.ancestors.length * 20 }}
                                        >
                                            {row.hasChildren && !term ? (
                                                <Button
                                                    variant="ghost"
                                                    size="icon-sm"
                                                    aria-label={'Toggle ' + row.name}
                                                    aria-expanded={!closed}
                                                    onClick={() =>
                                                        setCollapsed(
                                                            closed
                                                                ? collapsed.filter((id) => id !== row.id)
                                                                : [...collapsed, row.id],
                                                        )
                                                    }
                                                >
                                                    {closed ? <ChevronRight /> : <ChevronDown />}
                                                </Button>
                                            ) : (
                                                <span className="w-8 shrink-0" />
                                            )}
                                            <div className="grid min-w-32 max-w-sm gap-1 whitespace-normal wrap-anywhere">
                                                <strong>{term ? row.path : row.name}</strong>
                                                <span className="text-xs text-muted-foreground">{row.slug}</span>
                                                {row.description && (
                                                    <p className="line-clamp-2 text-xs text-muted-foreground">
                                                        {row.description}
                                                    </p>
                                                )}
                                            </div>
                                        </div>
                                    </TableCell>
                                    <TableCell>
                                        <StatusBadge status={row.status === 'active' ? 'Active' : 'Inactive'} />
                                    </TableCell>
                                    <TableCell>{row.posts_count}</TableCell>
                                    <TableCell>
                                        <div className="flex justify-end gap-2">
                                            <Button
                                                size="sm"
                                                variant="outline"
                                                onClick={() => openEditor({ parentId: row.id })}
                                            >
                                                <FolderPlus />
                                                Add child
                                            </Button>
                                            <Button
                                                size="sm"
                                                variant="outline"
                                                onClick={() => openEditor({ category: row, parentId: row.parent_id })}
                                            >
                                                Edit
                                            </Button>
                                            <Button
                                                size="sm"
                                                variant="ghost"
                                                className="text-destructive"
                                                onClick={() => remove(row)}
                                            >
                                                Delete
                                            </Button>
                                        </div>
                                    </TableCell>
                                </TableRow>
                            );
                        })}
                        {!visible.length && (
                            <TableRow>
                                <TableCell colSpan={4} className="py-10 text-center text-muted-foreground">
                                    {loading
                                        ? 'Loading categories…'
                                        : term
                                          ? 'No matching categories.'
                                          : 'No categories yet.'}
                                </TableCell>
                            </TableRow>
                        )}
                    </TableBody>
                </Table>
            </Card>
            {editing && (
                <CategoryDialog
                    {...editing}
                    rows={rows}
                    pending={mutation.isPending}
                    error={mutation.error?.message}
                    onClose={() => {
                        setEditing(null);
                        mutation.reset();
                    }}
                    onSave={async (changes) => {
                        const saved = editing.category
                            ? await write('categories/' + editing.category.id, changes)
                            : await write('categories', changes, 'POST');
                        if (saved) {
                            setSearch('');
                            setCollapsed([]);
                        }
                        return saved;
                    }}
                />
            )}
        </AdminPage>
    );
}
