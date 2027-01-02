import { lazy, Suspense, useState } from 'react';
import { AdminPage } from '@/components/admin-page';
import { DataTable, type Listing } from '@/components/data-table';
import { StatusBadge } from '@/components/status-badge';
import { Button } from '@/components/ui/button';
import { useAdminMutation, useResource } from '@/hooks/use-admin-api';
import { useListing } from '@/hooks/use-listing';
import { useCategories } from '@/hooks/use-categories';
import type { Post } from '@/types';

const PostDialog = lazy(() => import('@/components/post-dialog'));

function publicationStatus(post: Post) {
    if (post.status === 'published' && post.published_at && Date.parse(post.published_at) > Date.now()) {
        return 'Scheduled';
    }
    return post.status[0].toUpperCase() + post.status.slice(1);
}

export default function PostsPage({ type }: { type: Post['post_type'] }) {
    const [editing, setEditing] = useState<Post | 'new' | null>(null);
    const [status, setStatus] = useState('');
    const [category, setCategory] = useState('');
    const { params, tableProps, pagination, resetPage } = useListing();
    const filters = new URLSearchParams({ post_type: type, status, category_id: category });
    const posts = useResource<Listing<Post>>('posts', params + '&' + filters);
    const categories = useCategories();
    const { mutation, write } = useAdminMutation();

    function openEditor(post: Post | 'new') {
        mutation.reset();
        setEditing(post);
    }

    async function deletePost(post: Post) {
        if (!window.confirm('Delete “' + post.title + '”?')) return;
        if (
            (await write('posts/' + post.id, {}, 'DELETE')) &&
            posts.data?.data.length === 1 &&
            pagination.pageIndex > 0
        ) {
            tableProps.onPaginationChange({ ...pagination, pageIndex: pagination.pageIndex - 1 });
        }
    }

    return (
        <AdminPage
            title={type === 'post' ? 'Posts' : 'Pages'}
            pending={mutation.isPending}
            loading={posts.isFetching}
            error={posts.error?.message || categories.error?.message || mutation.error?.message}
            actions={<Button onClick={() => openEditor('new')}>Add {type}</Button>}
        >
            <div className="flex flex-wrap gap-2">
                <select
                    aria-label="Filter by publication status"
                    className="rounded-md border bg-background p-2"
                    value={status}
                    onChange={(event) => {
                        setStatus(event.target.value);
                        resetPage();
                    }}
                >
                    <option value="">All statuses</option>
                    <option value="published">Published and scheduled</option>
                    <option value="draft">Draft</option>
                    <option value="archived">Archived</option>
                </select>
                <select
                    aria-label="Filter by category"
                    className="rounded-md border bg-background p-2"
                    value={category}
                    onChange={(event) => {
                        setCategory(event.target.value);
                        resetPage();
                    }}
                >
                    <option value="">All categories</option>
                    {categories.rows.map(({ id, path }) => (
                        <option key={id} value={id}>
                            {path}
                        </option>
                    ))}
                </select>
            </div>
            <DataTable
                {...tableProps}
                loading={tableProps.loading || posts.isFetching}
                label={type + 's'}
                placeholder="Search title, slug or excerpt"
                result={posts.data}
                columns={[
                    {
                        header: 'Title',
                        cell: ({ row: { original: post } }) => (
                            <div className="flex items-center gap-3">
                                {post.featured_image && (
                                    <img className="size-12 rounded-md object-cover" src={post.featured_image} alt="" />
                                )}
                                <div className="grid max-w-xs gap-1 whitespace-normal wrap-anywhere">
                                    <button
                                        className="text-left font-semibold hover:underline"
                                        onClick={() => openEditor(post)}
                                    >
                                        {post.title}
                                    </button>
                                    <span className="text-xs text-muted-foreground">/{post.slug}</span>
                                </div>
                            </div>
                        ),
                    },
                    { header: 'Category', cell: ({ row }) => row.original.category?.name || '—' },
                    { header: 'Status', cell: ({ row }) => <StatusBadge status={publicationStatus(row.original)} /> },
                    {
                        header: 'Publish date',
                        cell: ({ row }) =>
                            row.original.published_at ? new Date(row.original.published_at).toLocaleString() : '—',
                    },
                    {
                        header: 'Actions',
                        cell: ({ row: { original: post } }) => (
                            <div className="flex gap-2">
                                <Button size="sm" variant="outline" onClick={() => openEditor(post)}>
                                    Edit
                                </Button>
                                {publicationStatus(post) === 'Published' && (
                                    <Button asChild size="sm" variant="outline">
                                        <a href={'/' + post.slug} target="_blank" rel="noreferrer">
                                            View
                                        </a>
                                    </Button>
                                )}
                                <Button
                                    size="sm"
                                    variant="ghost"
                                    className="text-destructive"
                                    onClick={() => void deletePost(post)}
                                >
                                    Delete
                                </Button>
                            </div>
                        ),
                    },
                ]}
            />
            {editing && (
                <Suspense fallback={<p role="status">Loading editor…</p>}>
                    <PostDialog
                        type={type}
                        post={editing === 'new' ? undefined : editing}
                        categories={categories.rows}
                        pending={mutation.isPending}
                        error={mutation.error?.message}
                        onClose={() => {
                            setEditing(null);
                            mutation.reset();
                        }}
                        onSave={(data) =>
                            editing === 'new' ? write('posts', data, 'POST') : write('posts/' + editing.id, data)
                        }
                    />
                </Suspense>
            )}
        </AdminPage>
    );
}
