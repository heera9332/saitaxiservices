import { useRef, useState } from 'react';
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { FileText, LayoutGrid, List, Upload } from 'lucide-react';
import { DataTable, type Listing } from '@/components/data-table';
import { RowActions } from '@/components/row-actions';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Textarea } from '@/components/ui/textarea';
import { Dialog, DialogHeader, DialogTitle, DialogContent, DialogDescription } from '@/components/ui/dialog';
import { DropdownMenuItem } from '@/components/ui/dropdown-menu';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { apiRequest } from '@/lib/api';
import { useListing } from '@/hooks/use-listing';

type Media = {
    id: number;
    title: string;
    url: string;
    file_name: string;
    mime_type: string;
    size: number;
    width: number | null;
    height: number | null;
    alt_text: string | null;
    caption: string | null;
    description: string | null;
    uploader: string | null;
    created_at: string;
};

function Preview({ item }: { item: Media }) {
    return item.mime_type.startsWith('image/') ? (
        <img src={item.url} loading="lazy" className="size-full object-contain" alt={item.alt_text ?? ''} />
    ) : (
        <FileText className="size-1/3 text-muted-foreground" />
    );
}

function fileSize(bytes: number) {
    return bytes < 1048576 ? Math.ceil(bytes / 1024) + ' KB' : (bytes / 1048576).toFixed(1) + ' MB';
}

type Change = { files: File[] } | { item: Media; method: 'PATCH' | 'DELETE'; body?: FormData };

export function MediaLibrary({ onSelect }: { onSelect?: (url: string) => void }) {
    const client = useQueryClient();
    const input = useRef<HTMLInputElement>(null);
    const [grid, setGrid] = useState(true);
    const [type, setType] = useState(onSelect ? 'image' : 'all');
    const [selected, setSelected] = useState<Media | null>(null);
    const [notice, setNotice] = useState('');
    const { params, tableProps, resetPage } = useListing();
    const query = useQuery({
        queryKey: ['admin', 'media', params, type],
        queryFn: ({ signal }) => apiRequest<Listing<Media>>('/admin/media' + params + '&type=' + type, { signal }),
    });
    const mutation = useMutation({
        mutationFn: async (change: Change) => {
            if ('files' in change) {
                for (const file of change.files) {
                    const body = new FormData();
                    body.append('file', file);
                    await apiRequest('/admin/media', { method: 'POST', body });
                }
                return;
            }
            await apiRequest('/admin/media/' + change.item.id, {
                method: change.method,
                body: change.body && JSON.stringify(Object.fromEntries(change.body)),
            });
        },
        onMutate: () => setNotice(''),
        onSuccess: (_, change) => {
            setSelected(null);
            if ('files' in change) {
                setType(onSelect ? 'image' : 'all');
                tableProps.onSearch('');
                resetPage();
                setNotice('Upload complete.');
            } else if (change.method === 'DELETE' && query.data?.data.length === 1) resetPage();
        },
        onSettled: () => client.invalidateQueries({ queryKey: ['admin', 'media'] }),
    });
    function upload(files: FileList | null) {
        if (!files?.length || mutation.isPending) return;
        const batch = Array.from(files);
        if (onSelect && batch.some((file) => !file.type.startsWith('image/') && !/\.(avif|webp)$/i.test(file.name))) {
            setNotice('Choose an image file.');
            return;
        }
        mutation.mutate({ files: batch });
    }
    function open(item: Media) {
        if (onSelect) return onSelect(item.url);
        mutation.reset();
        setNotice('');
        setSelected(item);
    }
    function remove(item: Media) {
        if (window.confirm('Permanently delete ' + item.file_name + '?')) mutation.mutate({ item, method: 'DELETE' });
    }
    async function copy(item: Media) {
        const url = new URL(item.url, window.location.origin).href;
        try {
            await navigator.clipboard.writeText(url);
            setNotice('File URL copied.');
        } catch {
            window.prompt('Copy file URL', url);
        }
    }
    function actions(item: Media) {
        return onSelect ? (
            <Button size="sm" onClick={() => open(item)}>
                Select
            </Button>
        ) : (
            <RowActions label={item.title}>
                <DropdownMenuItem onSelect={() => open(item)}>Edit details</DropdownMenuItem>
                <DropdownMenuItem onSelect={() => void copy(item)}>Copy URL</DropdownMenuItem>
                <DropdownMenuItem variant="destructive" onSelect={() => remove(item)}>
                    Delete permanently
                </DropdownMenuItem>
            </RowActions>
        );
    }
    function tile(item: Media) {
        return (
            <div className="overflow-hidden rounded-lg border bg-card">
                <button
                    type="button"
                    className="flex aspect-square w-full items-center justify-center bg-muted p-2 hover:bg-accent focus-visible:outline-ring"
                    aria-label={(onSelect ? 'Select ' : 'Edit ') + item.title}
                    onClick={() => open(item)}
                >
                    <Preview item={item} />
                </button>
                <div className="flex items-center gap-1 px-2 py-1.5">
                    <span className="min-w-0 flex-1 truncate font-medium" title={item.title}>
                        {item.title}
                    </span>
                    {actions(item)}
                </div>
            </div>
        );
    }
    return (
        <div className="grid min-w-0 grid-cols-1 gap-4 text-sm">
            <div
                className="flex flex-wrap items-center justify-center gap-3 rounded-xl border border-dashed bg-muted/30 p-5"
                onDragOver={(event) => event.preventDefault()}
                onDrop={(event) => {
                    event.preventDefault();
                    upload(event.dataTransfer.files);
                }}
            >
                <input
                    hidden
                    ref={input}
                    type="file"
                    multiple
                    accept={'image/jpeg,image/png,image/webp,image/avif,image/gif,.avif,.webp' + (onSelect ? '' : ',application/pdf')}
                    onChange={(event) => {
                        upload(event.target.files);
                        event.target.value = '';
                    }}
                />
                <Button type="button" disabled={mutation.isPending} onClick={() => input.current?.click()}>
                    <Upload />
                    {mutation.isPending ? 'Working…' : 'Upload files'}
                </Button>
                <div>
                    <p className="font-medium">or drop files here</p>
                    <p className="text-xs text-muted-foreground">
                        JPG, PNG, GIF, WebP, AVIF{!onSelect && ', PDF'} · 2 MB each · Public files
                    </p>
                </div>
            </div>
            <div className="flex flex-wrap items-center gap-2">
                <Button
                    size="icon-sm"
                    variant={grid ? 'secondary' : 'ghost'}
                    aria-label="Grid view"
                    aria-pressed={grid}
                    onClick={() => setGrid(true)}
                >
                    <LayoutGrid />
                </Button>
                <Button
                    size="icon-sm"
                    variant={!grid ? 'secondary' : 'ghost'}
                    aria-label="List view"
                    aria-pressed={!grid}
                    onClick={() => setGrid(false)}
                >
                    <List />
                </Button>
                {!onSelect && (
                    <Select
                        value={type}
                        onValueChange={(value) => {
                            setType(value);
                            resetPage();
                        }}
                    >
                        <SelectTrigger aria-label="File type">
                            <SelectValue />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value="all">All media</SelectItem>
                            <SelectItem value="image">Images</SelectItem>
                            <SelectItem value="pdf">PDFs</SelectItem>
                        </SelectContent>
                    </Select>
                )}
                <span role="status">{notice}</span>
            </div>
            {(query.error || (!selected && mutation.error)) && (
                <p role="alert" className="text-destructive">
                    {query.error?.message ?? mutation.error?.message}
                </p>
            )}
            <DataTable
                {...tableProps}
                loading={query.isFetching || tableProps.loading}
                result={query.data}
                label="files"
                placeholder="Search media"
                renderTile={grid ? tile : undefined}
                columns={[
                    {
                        header: 'File',
                        cell: ({ row: { original: item } }) => (
                            <button className="flex items-center gap-3 text-left" onClick={() => open(item)}>
                                <span className="flex size-12 items-center justify-center bg-muted">
                                    <Preview item={item} />
                                </span>
                                <span className="max-w-56 truncate font-medium">
                                    {item.title}
                                    <span className="block truncate text-xs text-muted-foreground">
                                        {item.file_name}
                                    </span>
                                </span>
                            </button>
                        ),
                    },
                    { header: 'Uploaded by', accessorKey: 'uploader' },
                    { header: 'Size', cell: ({ row }) => fileSize(row.original.size) },
                    { header: 'Date', cell: ({ row }) => new Date(row.original.created_at).toLocaleDateString() },
                    { header: 'Actions', cell: ({ row }) => actions(row.original) },
                ]}
            />
            {selected && (
                <Dialog
                    open
                    onOpenChange={(open) => {
                        if (!open && !mutation.isPending) {
                            setSelected(null);
                            mutation.reset();
                        }
                    }}
                >
                    <DialogContent className="max-h-[90dvh] overflow-y-auto sm:max-w-4xl">
                        <DialogHeader>
                            <DialogTitle>Attachment details</DialogTitle>
                            <DialogDescription className="wrap-anywhere">
                                {selected.file_name} · {selected.mime_type} · {fileSize(selected.size)}{' '}
                                {selected.width && ' · ' + selected.width + ' × ' + selected.height}
                            </DialogDescription>
                        </DialogHeader>
                        <div className="grid gap-5 md:grid-cols-2">
                            <div className="min-w-0 space-y-3">
                                <div className="flex h-52 items-center justify-center rounded-lg bg-muted md:h-80">
                                    <Preview item={selected} />
                                </div>
                                <p>
                                    {selected.uploader} · {new Date(selected.created_at).toLocaleString()}
                                </p>
                                <label>
                                    File URL
                                    <Input
                                        readOnly
                                        value={new URL(selected.url, location.origin).href}
                                        onFocus={(event) => event.target.select()}
                                    />
                                </label>
                                <div className="flex items-center gap-2">
                                    <Button variant="outline" onClick={() => void copy(selected)}>
                                        Copy URL
                                    </Button>
                                    <Button asChild variant="ghost">
                                        <a target="_blank" rel="noopener noreferrer" href={selected.url}>
                                            Open file
                                        </a>
                                    </Button>
                                </div>
                                <span role="status">{notice}</span>
                            </div>
                            <form
                                className="grid gap-3"
                                onSubmit={(event) => {
                                    event.preventDefault();
                                    mutation.mutate({
                                        item: selected,
                                        method: 'PATCH',
                                        body: new FormData(event.currentTarget),
                                    });
                                }}
                            >
                                <label>
                                    Title
                                    <Input required name="title" maxLength={255} defaultValue={selected.title} />
                                </label>
                                {selected.width && (
                                    <label>
                                        Alternative text
                                        <Input name="alt_text" maxLength={255} defaultValue={selected.alt_text ?? ''} />
                                    </label>
                                )}
                                <label>
                                    Caption
                                    <Textarea name="caption" maxLength={2000} defaultValue={selected.caption ?? ''} />
                                </label>
                                <label>
                                    Description
                                    <Textarea
                                        name="description"
                                        maxLength={10000}
                                        defaultValue={selected.description ?? ''}
                                    />
                                </label>
                                {mutation.error && (
                                    <p role="alert" className="text-destructive">
                                        {mutation.error.message}
                                    </p>
                                )}
                                <div className="flex flex-wrap justify-between gap-2">
                                    <Button
                                        variant="ghost"
                                        type="button"
                                        className="text-destructive"
                                        disabled={mutation.isPending}
                                        onClick={() => remove(selected)}
                                    >
                                        Delete permanently
                                    </Button>
                                    <Button disabled={mutation.isPending}>Save changes</Button>
                                </div>
                            </form>
                        </div>
                    </DialogContent>
                </Dialog>
            )}
        </div>
    );
}
